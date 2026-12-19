-- Run AFTER 004. Each order keeps its own copy of the plan's sessions and validity, taken when the order is placed
-- (the price was already copied into amount_sen). Editing a plan then never changes orders that already exist.
ALTER TABLE orders
  ADD COLUMN sessions   INT UNSIGNED NULL AFTER amount_sen,
  ADD COLUMN valid_days INT UNSIGNED NULL AFTER sessions;

-- Fill in the copy for orders placed before this update, from the plan as it is today.
UPDATE orders o JOIN plans p ON p.id = o.plan_id
   SET o.sessions = p.sessions, o.valid_days = p.valid_days
 WHERE o.sessions IS NULL;
