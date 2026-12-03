USE docqueue;

CREATE TABLE medicines (
  medicine_id INT AUTO_INCREMENT PRIMARY KEY,
  generic_name VARCHAR(100) NOT NULL,
  UNIQUE KEY uq_medicine_name (generic_name)
);

INSERT IGNORE INTO medicines (generic_name)
SELECT DISTINCT TRIM(medicine) FROM prescriptions;

ALTER TABLE prescriptions
  ADD COLUMN medicine_id INT NULL AFTER prescribed_by,
  ADD COLUMN pickup_status ENUM('Not answered','Will pick up','Someone else will pick up','Will not pick up') NOT NULL DEFAULT 'Not answered';

UPDATE prescriptions p
JOIN medicines m ON m.generic_name = TRIM(p.medicine)
SET p.medicine_id = m.medicine_id;

ALTER TABLE prescriptions
  MODIFY medicine_id INT NOT NULL,
  ADD CONSTRAINT fk_prescription_medicine FOREIGN KEY (medicine_id) REFERENCES medicines (medicine_id),
  DROP COLUMN medicine;

ALTER TABLE appointments ADD COLUMN appointment_time TIME NULL AFTER appointment_date;

UPDATE appointments SET appointment_time = SEC_TO_TIME(28800 + (queue_number - 1) * 1800);

ALTER TABLE appointments
  MODIFY appointment_time TIME NOT NULL,
  ADD UNIQUE KEY uq_appointment_slot (appointment_date, appointment_time);
