-- Add program_id to registrations so registrations can be linked to programs
ALTER TABLE registrations
    ADD COLUMN program_id INT DEFAULT NULL;

-- Optional: add foreign key if your MySQL setup supports it
-- ALTER TABLE registrations ADD CONSTRAINT fk_reg_program FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL;
