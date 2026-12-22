<?php

namespace App\Payments;

/**
 * What the app needs from any online payment gateway.
 * Controllers only use this interface, so a second gateway (CHIP, Stripe...) is one new class.
 */
interface PaymentGateway
{
    /**
     * Create a payment for an order at the gateway.
     * Returns ['ref' => gateway bill id, 'url' => payment page to send the customer to].
     */
    public function createBill(object $order, object $user, string $description): array;

    /** The gateway's server-to-server callback (raw POST body). Null when the signature is wrong. */
    public function verifyCallback(string $rawBody): ?PaymentResult;

    /** The customer's browser coming back from the gateway (raw query string). Null when the signature is wrong. */
    public function verifyRedirect(string $queryString): ?PaymentResult;
}
