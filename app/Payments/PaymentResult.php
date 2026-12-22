<?php

namespace App\Payments;

/** A gateway message whose signature has already been checked. */
final class PaymentResult
{
    public function __construct(
        public readonly string $ref,        // the gateway's bill id (payments.gateway_ref)
        public readonly bool $paid,
        public readonly ?int $amountSen,    // null when the gateway did not say (Billplz redirects)
        public readonly array $payload,     // everything the gateway sent, for payments.gateway_payload
    ) {}
}
