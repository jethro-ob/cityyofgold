-- Add unique constraints to prevent duplicate registrations when program_id is set
-- Note: MySQL allows multiple NULLs in unique indexes; these indexes will prevent duplicate (program_id, email)

ALTER TABLE registrations
  ADD UNIQUE KEY ux_reg_program_email (program_id, email);

-- Optional: prevent duplicate email+location when program_id is NULL
ALTER TABLE registrations
  ADD UNIQUE KEY ux_reg_email_location (email, location);

-- If you already have these indexes, MySQL will error; run these manually or check first.
