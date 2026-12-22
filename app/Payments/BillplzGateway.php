<?php

namespace App\Payments;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Billplz API v3 bills. Docs: https://www.billplz.com/api
 * Keys come from config/services.php (BILLPLZ_* in .env).
 */
class BillplzGateway implements PaymentGateway
{
    public function __construct(private array $config) {}

    private function baseUrl(): string
    {
        return $this->config['sandbox']
            ? 'https://www.billplz-sandbox.com/api/'
            : 'https://www.billplz.com/api/';
    }

    public function createBill(object $order, object $user, string $description): array
    {
        if (empty($this->config['api_key']) || empty($this->config['collection_id'])) {
            throw new RuntimeException('BILLPLZ_API_KEY or BILLPLZ_COLLECTION_ID is empty in .env');
        }

        $fields = [
            'collection_id'     => $this->config['collection_id'],
            'email'             => $user->email,
            'name'              => mb_substr($user->name, 0, 255),
            'amount'            => (int) $order->amount_sen,          // Billplz amounts are in sen, like ours
            'description'       => mb_substr($description, 0, 200),
            'callback_url'      => route('payments.billplz.callback'),
            'redirect_url'      => route('payments.billplz.return'),
            'reference_1_label' => 'Order',
            'reference_1'       => $order->order_no,
        ];
        if ($mobile = self::mobile($user->phone ?? '')) {
            $fields['mobile'] = $mobile;
        }

        $res = Http::withBasicAuth($this->config['api_key'], '')   // secret key = username, empty password
            ->asForm()->acceptJson()->timeout(15)
            ->post($this->baseUrl() . 'v3/bills', $fields);

        if (!$res->successful() || !$res->json('id') || !$res->json('url')) {
            Log::error('Billplz create bill failed', ['order' => $order->order_no, 'status' => $res->status(), 'body' => $res->body()]);
            throw new RuntimeException('Billplz create bill failed (HTTP ' . $res->status() . ')');
        }

        return ['ref' => $res->json('id'), 'url' => $res->json('url')];
    }

    /** Callback: form POST, signed over every field except x_signature. */
    public function verifyCallback(string $rawBody): ?PaymentResult
    {
        // Parse the raw body ourselves: Laravel trims strings and turns '' into null, which would change the signature.
        parse_str($rawBody, $data);
        $signature = $data['x_signature'] ?? null;
        unset($data['x_signature']);

        if (!$this->signatureMatches($data, $signature) || empty($data['id'])) {
            return null;
        }

        $paid = ($data['paid'] ?? '') === 'true';     // Billplz sends the text "true", not a boolean
        return new PaymentResult(
            ref: $data['id'],
            paid: $paid,
            amountSen: isset($data['paid_amount']) && $paid ? (int) $data['paid_amount'] : null,
            payload: $data,
        );
    }

    /** Redirect: GET ?billplz[id]=..&billplz[paid]=..&billplz[x_signature]=.. ; keys are signed as "billplzid", "billplzpaid"... */
    public function verifyRedirect(string $queryString): ?PaymentResult
    {
        parse_str($queryString, $query);
        $data = $query['billplz'] ?? null;
        if (!is_array($data)) {
            return null;
        }
        $signature = $data['x_signature'] ?? null;
        unset($data['x_signature']);

        $signed = [];
        foreach ($data as $k => $v) {
            $signed['billplz' . $k] = $v;
        }
        if (!$this->signatureMatches($signed, $signature) || empty($data['id'])) {
            return null;
        }

        return new PaymentResult(
            ref: $data['id'],
            paid: ($data['paid'] ?? '') === 'true',
            amountSen: null,
            payload: $data,
        );
    }

    /**
     * Billplz X Signature: join each key with its value ("amount5000"), sort A-Z ignoring case,
     * join with "|", then HMAC-SHA256 with the X Signature key.
     */
    private function signatureMatches(array $fields, mixed $signature): bool
    {
        $key = $this->config['x_signature'] ?? '';
        if ($key === '' || !is_string($signature) || $signature === '') {
            return false;
        }

        $parts = [];
        foreach ($fields as $k => $v) {
            if (!is_string($v)) {
                return false;          // a real Billplz message only has plain text values
            }
            $parts[] = $k . $v;
        }
        sort($parts, SORT_STRING | SORT_FLAG_CASE);

        $expected = hash_hmac('sha256', implode('|', $parts), $key);
        return hash_equals($expected, $signature);   // constant-time compare
    }

    /** "012-345 6789" -> "60123456789". Null when it does not look like a Malaysian mobile number. */
    private static function mobile(string $phone): ?string
    {
        $n = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($n, '0')) {
            $n = '6' . $n;
        }
        return preg_match('/^601\d{8,9}$/', $n) ? $n : null;
    }
}
