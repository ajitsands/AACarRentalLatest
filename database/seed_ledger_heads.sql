-- Clean up dummy rows from tbl_ledger_heads and populate real car-rental ledger heads
-- Preserves all system-locked heads (is_locked = 1)

DELETE FROM `tbl_ledger_heads`
WHERE `head_name` IN ('Violation1', 'Violation2', 'violation3', 'test', 'testtt');

-- Ensure core system heads + add real car-rental Debit/Credit ledger heads
INSERT IGNORE INTO `tbl_ledger_heads` (`head_name`, `head_type`, `is_locked`, `company_id`, `violation_fine_type`, `standard_price`) VALUES
-- Core System Heads
('Opening Balance', 'Debit', 1, 1, 'No', 0.000),
('Invoice', 'Debit', 1, 1, 'No', 0.000),
('Payment', 'Credit', 1, 1, 'No', 0.000),
('Advance', 'Credit', 1, 1, 'No', 0.000),
('Discount', 'Credit', 1, 1, 'No', 0.000),
('Deposit', 'Credit', 1, 1, 'No', 0.000),
('Refund', 'Debit', 1, 1, 'No', 0.000),
('Rental Without Driver', 'Debit', 1, 1, 'No', 0.000),
('Rental With Driver', 'Debit', 1, 1, 'No', 0.000),
('Delay Fine', 'Debit', 1, 1, 'Yes', 0.000),
('Violation Fee', 'Debit', 1, 1, 'Yes', 0.000),

-- Real Rental & Operational Charges (Debit)
('Traffic Fine', 'Debit', 0, 1, 'Yes', 0.000),
('Speeding Fine', 'Debit', 0, 1, 'Yes', 0.000),
('Parking Fine', 'Debit', 0, 1, 'Yes', 0.000),
('Vehicle Violation', 'Debit', 0, 1, 'Yes', 0.000),
('Extra Day Charges', 'Debit', 0, 1, 'No', 0.000),
('Extra KM Charges', 'Debit', 0, 1, 'No', 0.000),
('Fuel Charges', 'Debit', 0, 1, 'No', 0.000),
('Damage / Repair Charges', 'Debit', 0, 1, 'No', 0.000),
('Insurance Excess', 'Debit', 0, 1, 'No', 0.000),
('Delivery / Pickup Fee', 'Debit', 0, 1, 'No', 0.000),
('Cleaning / Detailing Fee', 'Debit', 0, 1, 'No', 0.000),
('Toll / Causeway Charges', 'Debit', 0, 1, 'No', 0.000),
('Key / Document Replacement', 'Debit', 0, 1, 'No', 0.000),
('Contract Extension', 'Debit', 0, 1, 'No', 0.000),

-- Real Credits / Adjustments (Credit)
('Management Fee', 'Credit', 0, 1, 'No', 0.000),
('Credit Note', 'Credit', 0, 1, 'No', 0.000),
('Security Deposit Adjustment', 'Credit', 0, 1, 'No', 0.000),
('Other', 'Credit', 0, 1, 'No', 0.000);
