<?php

namespace App\Http\Controllers;

use App\Payments\PaymentGateway;
use App\Payments\PaymentResult;
use App\Support\Memberships;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Online payment (FPX / DuitNow QR / e-wallet / card) through Billplz.
 *  start()    customer clicks "Pay online"  -> create the bill, send them to Billplz
 *  returned() customer's browser comes back -> show the result
 *  callback() Billplz's server tells us     -> the trusted confirmation
 * Both returned() and callback() can mark the order paid; whichever arrives first wins, the other does nothing.
 */
class BillplzController extends Controller
{
    public function start(Request $r, string $orderNo, PaymentGateway $gateway)
    {
        return $this->goToPayment($orderNo, $r->user(), $gateway);
    }

    /**
     * Send the customer to the Billplz payment page for their order (also used right after checkout).
     * On a problem they land on the order page with the message, where bank transfer is still possible.
     */
    public function goToPayment(string $orderNo, object $user, PaymentGateway $gateway)
    {
        $error = null;

        $url = DB::transaction(function () use ($orderNo, $user, $gateway, &$error) {
            // lock the order so a double click cannot create two bills
            $order = DB::table('orders')
                ->where('order_no', $orderNo)->where('user_id', $user->id)
                ->lockForUpdate()->first();
            abort_if(!$order, 404);

            $expired = $order->expires_at && Carbon::parse($order->expires_at)->isPast();
            if (!in_array($order->status, ['pending', 'rejected'], true) || $expired) {
                $error = __('This order can no longer be paid. Please contact the gym: :phone', ['phone' => config('gym.contact_phone')]);
                return null;
            }

            // An unpaid bill for this order already exists: reuse it instead of making another.
            $open = DB::table('payments')
                ->where('order_id', $order->id)->where('method', 'billplz')->where('status', 'initiated')
                ->where('amount_sen', $order->amount_sen)->whereNotNull('checkout_url')
                ->orderByDesc('id')->first();
            if ($open) {
                return $open->checkout_url;
            }

            $planName = DB::table('plans')->where('id', $order->plan_id)->value('name');
            try {
                $bill = $gateway->createBill($order, $user, $planName . ' (' . $order->order_no . ')');
            } catch (\Throwable $e) {
                report($e);
                $error = __('Online payment is not available right now. Please try again later or pay by bank transfer.');
                return null;
            }

            DB::table('orders')->where('id', $order->id)->update(['pay_method' => 'billplz', 'updated_at' => now()]);
            DB::table('payments')->insert([
                'order_id'     => $order->id,
                'method'       => 'billplz',
                'gateway_ref'  => $bill['ref'],
                'checkout_url' => $bill['url'],
                'amount_sen'   => $order->amount_sen,
                'status'       => 'initiated',
                'created_at'   => now(),
            ]);
            return $bill['url'];
        });

        if ($error) {
            return redirect()->route('orders.show', $orderNo)->with('error', $error);
        }
        return redirect()->away($url);
    }

    /** The customer's browser, sent back by Billplz. Not behind 'auth': the order page asks them to log in if needed. */
    public function returned(Request $r, PaymentGateway $gateway)
    {
        $result = $gateway->verifyRedirect((string) $r->server('QUERY_STRING'));
        if (!$result) {
            return redirect()->route('account')
                ->with('error', __('We could not check this payment. If you paid, your plan will be activated automatically in a few minutes.'));
        }

        $orderNo = $this->settle($result);
        if (!$orderNo) {
            return redirect()->route('account');
        }

        return $result->paid
            ? redirect()->route('orders.show', $orderNo)->with('notice', __('Payment successful. Your plan is active.'))
            : redirect()->route('orders.show', $orderNo)->with('error', __('The payment was not completed. You can try again.'));
    }

    /** Billplz's server. Must answer 200 within 20 seconds or Billplz retries (and lowers our callback priority). */
    public function callback(Request $r, PaymentGateway $gateway)
    {
        $result = $gateway->verifyCallback($r->getContent());
        if (!$result) {
            Log::warning('Billplz callback with a bad signature', ['ip' => $r->ip()]);
            return response('Invalid signature', 403);
        }

        if (!$this->settle($result)) {
            // e.g. a test bill made by hand in the Billplz dashboard; answer 200 so Billplz stops retrying
            Log::info('Billplz callback for a bill we do not know', ['bill' => $result->ref]);
        }
        return response('OK', 200);
    }

    /**
     * Apply a verified gateway result to our database, once.
     * Returns the order number, or null when the bill is not ours.
     */
    private function settle(PaymentResult $result): ?string
    {
        $found = DB::table('payments')->where('method', 'billplz')->where('gateway_ref', $result->ref)->first();
        if (!$found) {
            return null;
        }

        return DB::transaction(function () use ($found, $result) {
            // same lock order as admin confirm (order first, then payment) so the two never deadlock
            $order = DB::table('orders')->where('id', $found->order_id)->lockForUpdate()->first();
            $payment = DB::table('payments')->where('id', $found->id)->lockForUpdate()->first();

            // Billplz does not know our DB state: it sends the callback even after the return already settled it.
            // This check is what stops the second message (return or callback) from updating twice.
            if ($payment->status === 'confirmed') {
                return $order->order_no;                     // already done by the other message
            }
            if (!$result->paid) {
                return $order->order_no;                     // not paid (yet): the bill stays open for a retry
            }

            $now = now();
            $log = fn (string $action, string $note) => DB::table('audit_log')->insert([
                'actor_id' => null, 'action' => $action, 'order_id' => $order->id, 'note' => mb_substr($note, 0, 255), 'created_at' => $now,
            ]);

            if ($result->amountSen !== null && $result->amountSen !== (int) $payment->amount_sen) {
                $log('billplz_amount_mismatch', "Bill {$result->ref}: paid {$result->amountSen} sen, expected {$payment->amount_sen} sen");
                Log::error('Billplz paid amount mismatch', ['bill' => $result->ref, 'paid' => $result->amountSen, 'expected' => $payment->amount_sen]);
                return $order->order_no;
            }

            DB::table('payments')->where('id', $payment->id)->update([
                'status'          => 'confirmed',
                'confirmed_at'    => $now,
                'gateway_payload' => json_encode($result->payload),
            ]);

            if ($order->status === 'paid') {
                // already paid another way (e.g. bank transfer confirmed by staff): money must go back
                $log('billplz_paid_twice', "Bill {$result->ref} paid, but the order was already paid. Refund needed.");
                return $order->order_no;
            }

            // Paid even if the order expired or was cancelled meanwhile: the customer's money arrived, so they get the plan.
            DB::table('orders')->where('id', $order->id)->update(['status' => 'paid', 'pay_method' => 'billplz', 'updated_at' => $now]);
            Memberships::activate($order, $now);
            $log('order_paid_billplz', "Bill {$result->ref}, amount sen: {$payment->amount_sen}");

            return $order->order_no;
        });
    }
}
