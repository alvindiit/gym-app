-- Run AFTER 005. Optional selling period for each plan: the plan is only shown and sold
-- from sell_from to sell_until (both days included, Malaysia time). Empty = no limit.
ALTER TABLE plans
  ADD COLUMN sell_from  DATE NULL AFTER is_active,
  ADD COLUMN sell_until DATE NULL AFTER sell_from;
