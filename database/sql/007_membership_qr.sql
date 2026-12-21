-- 007: 6-character QR code for each membership, used to deduct sessions.
-- Codes for memberships that already exist are filled in by PHP (App\Support\QrToken).
ALTER TABLE memberships
  ADD COLUMN qr_token CHAR(6) NULL UNIQUE;
