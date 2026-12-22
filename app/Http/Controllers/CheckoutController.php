<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Payments\PaymentGateway;
use App\Support\EmailCodes;
use App\Support\OrderTerms;
use App\Support\PlanSale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CheckoutController extends Controller
{
    private function selectedPlan()
    {
        // The session forgets the plan once an order is placed; the checkout form also carries it,
        // so going Back and submitting again (e.g. switching to bank transfer) still works.
        $id = session('plan_id') ?? request()->integer('plan_id') ?: null;
        if (!$id) {
            return null;
        }
        return PlanSale::onSale(DB::table('plans'))->where('id', $id)->first();
    }

    public function show()
    {
        $plan = $this->selectedPlan();
        if (!$plan) {
            return redirect()->route('plans');
        }
        return view('checkout', compact('plan'));
    }

    /** New customer: create the account (unverified), log in, send the email code. */
    public function register(Request $r)
    {
        if (!$this->selectedPlan()) {
            return redirect()->route('plans');
        }

        $r->merge([
            'email' => strtolower(trim((string) $r->input('email'))),
        ]);

        $data = $r->validate([
            'name'     => 'required|string|max:120',
            'phone'    => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'email'    => 'required|email:rfc|max:190|unique:users,email',
            'password' => 'required|string|min:6|max:100|confirmed',
        ], [
            'email.unique'    => __('This email is already registered. Please log in instead.'),
            'phone.regex'     => __('Please enter a valid phone number.'),
        ]);

        $id = DB::table('users')->insertGetId([
            'name'          => trim($data['name']),
            'email'         => $data['email'],
            'phone'         => trim($data['phone']),
            'password_hash' => Hash::make($data['password']),
            'role'          => 'customer',
            'status'        => 'unverified',
            'created_at'    => now(),
        ]);

        $user = User::find($id);
        Auth::login($user); // also renews the session id; the chosen plan stays in the session
        $err = EmailCodes::send($user);

        return redirect()->route('checkout')->with(
            $err ? 'error' : 'notice',
            $err ?? 'We sent a 6-digit code to ' . $user->email . '. You can enter it after you place your order.'
        );
    }

    public function placeOrder(Request $r, PaymentGateway $gateway)
    {
        $plan = $this->selectedPlan();
        if (!$plan) {
            return redirect()->route('plans');
        }
        $user = $r->user();

        // 'billplz' = pay online (default when it is set up), 'manual' = bank transfer + receipt
        $online = (bool) config('services.billplz.api_key');
        $method = $online && $r->input('pay_method', 'billplz') === 'billplz' ? 'billplz' : 'manual';

        // Same plan already waiting for payment? Reuse it (stops double clicks).
        $existing = DB::table('orders')
            ->where('user_id', $user->id)->where('plan_id', $plan->id)->where('status', 'pending')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })->first();
        if ($existing) {
            session()->forget('plan_id');
            DB::table('orders')->where('id', $existing->id)->update(['pay_method' => $method, 'updated_at' => now()]);
            return $this->afterOrder($existing->order_no, $method, $user, $gateway);
        }

        $orderNo = $this->newOrderNo();
        DB::table('orders')->insert(OrderTerms::copyFrom($plan) + [
            'order_no'   => $orderNo,
            'user_id'    => $user->id,
            'plan_id'    => $plan->id,
            'amount_sen' => $plan->price_sen, // price copied at purchase time
            'status'     => 'pending',
            'pay_method' => $method,
            'expires_at' => now()->addHours(config('gym.order_expiry_hours')),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        session()->forget('plan_id');
        return $this->afterOrder($orderNo, $method, $user, $gateway);
    }

    /** Online: straight to the Billplz payment page. Bank transfer: the order page with the bank details. */
    private function afterOrder(string $orderNo, string $method, object $user, PaymentGateway $gateway)
    {
        if ($method === 'billplz') {
            return app(BillplzController::class)->goToPayment($orderNo, $user, $gateway);
        }
        // tells the order page to open with bank transfer selected (this time only)
        return redirect()->route('orders.show', $orderNo)->with('pay_choice', 'manual');
    }

    private function newOrderNo(): string
    {
        $chars = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        do {
            $suffix = '';
            for ($i = 0; $i < 4; $i++) {
                $suffix .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $no = 'ORD' . now()->format('ymd') . $suffix;
        } while (DB::table('orders')->where('order_no', $no)->exists());
        return $no;
    }
}
