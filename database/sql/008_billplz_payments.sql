-- Prepare the payments table for online payment gateways (Billplz first).
-- gateway_ref     = the bill id from the gateway (was billplz_id; still UNIQUE)
-- checkout_url    = the gateway's payment page, so an unpaid bill can be reopened
-- gateway_payload = the signed data the gateway sent when the payment completed

ALTER TABLE payments
  CHANGE COLUMN billplz_id gateway_ref VARCHAR(40) NULL,
  ADD COLUMN checkout_url    VARCHAR(255) NULL AFTER gateway_ref,
  ADD COLUMN gateway_payload JSON         NULL AFTER checkout_url;
