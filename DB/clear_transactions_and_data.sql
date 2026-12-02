-- ==============================================================================
-- DATABASE CLEANUP SCRIPT
-- WARNING: This script will delete ALL data in the specified tables and 
-- reset their auto-increment IDs to 1.
-- ALWAYS TAKE A FULL DATABASE BACKUP BEFORE RUNNING THIS SCRIPT!
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- TRANSACTION DATA
-- --------------------------------------------------------
DELETE FROM `booking_info`;
ALTER TABLE `booking_info` AUTO_INCREMENT = 1;

DELETE FROM `cashmemo`;
ALTER TABLE `cashmemo` AUTO_INCREMENT = 1;

DELETE FROM `expensevoucher`;
ALTER TABLE `expensevoucher` AUTO_INCREMENT = 1;

DELETE FROM `invoices`;
ALTER TABLE `invoices` AUTO_INCREMENT = 1;

DELETE FROM `quotations`;
ALTER TABLE `quotations` AUTO_INCREMENT = 1;

DELETE FROM `tbl_customer_ledger`;
ALTER TABLE `tbl_customer_ledger` AUTO_INCREMENT = 1;

DELETE FROM `tbl_invoice_billing_schedules`;
ALTER TABLE `tbl_invoice_billing_schedules` AUTO_INCREMENT = 1;

DELETE FROM `tbl_maintenance_request_services`;
ALTER TABLE `tbl_maintenance_request_services` AUTO_INCREMENT = 1;

DELETE FROM `tbl_maintenance_requests`;
ALTER TABLE `tbl_maintenance_requests` AUTO_INCREMENT = 1;

DELETE FROM `tbl_vehicle_bookings`;
ALTER TABLE `tbl_vehicle_bookings` AUTO_INCREMENT = 1;

DELETE FROM `tbl_vehicle_contract_extensions`;
ALTER TABLE `tbl_vehicle_contract_extensions` AUTO_INCREMENT = 1;

DELETE FROM `tbl_vehicle_contract_replacement`;
ALTER TABLE `tbl_vehicle_contract_replacement` AUTO_INCREMENT = 1;

DELETE FROM `tbl_vehicle_log_movement`;
ALTER TABLE `tbl_vehicle_log_movement` AUTO_INCREMENT = 1;

DELETE FROM `tbl_vehicle_non_revenue_ticket`;
ALTER TABLE `tbl_vehicle_non_revenue_ticket` AUTO_INCREMENT = 1;

DELETE FROM `tbl_vehicle_rentout_contracts`;
ALTER TABLE `tbl_vehicle_rentout_contracts` AUTO_INCREMENT = 1;

DELETE FROM `tbl_contract_feedback`;
ALTER TABLE `tbl_contract_feedback` AUTO_INCREMENT = 1;

DELETE FROM `tbl_refund_requests`;
ALTER TABLE `tbl_refund_requests` AUTO_INCREMENT = 1;

DELETE FROM `tbl_vehicle_sales`;
ALTER TABLE `tbl_vehicle_sales` AUTO_INCREMENT = 1;

DELETE FROM `document_sequences`;
ALTER TABLE `document_sequences` AUTO_INCREMENT = 1;

-- --------------------------------------------------------
-- REQUESTED MASTER DATA
-- --------------------------------------------------------
DELETE FROM `customer_details`;
ALTER TABLE `customer_details` AUTO_INCREMENT = 1;

DELETE FROM `vehicles`;
ALTER TABLE `vehicles` AUTO_INCREMENT = 1;

DELETE FROM `tbl_vehicles`;
ALTER TABLE `tbl_vehicles` AUTO_INCREMENT = 1;

-- --------------------------------------------------------
-- ADDITIONAL MASTER / STAFF / DRIVER / GARAGE DATA
-- --------------------------------------------------------
DELETE FROM `tbl_staff`;
ALTER TABLE `tbl_staff` AUTO_INCREMENT = 1;

DELETE FROM `tbl_drivers`;
ALTER TABLE `tbl_drivers` AUTO_INCREMENT = 1;

DELETE FROM `tbl_customer_accounts`;
ALTER TABLE `tbl_customer_accounts` AUTO_INCREMENT = 1;

DELETE FROM `tbl_garages`;
ALTER TABLE `tbl_garages` AUTO_INCREMENT = 1;

DELETE FROM `tbl_garage_services`;
ALTER TABLE `tbl_garage_services` AUTO_INCREMENT = 1;

DELETE FROM `tbl_outsourcing_companies`;
ALTER TABLE `tbl_outsourcing_companies` AUTO_INCREMENT = 1;

-- --------------------------------------------------------
-- USERS: KEEP ONLY ADMINISTRATOR WITH ALL COMPANIES & PRIVILEGES
-- --------------------------------------------------------
DELETE FROM `tbl_user_permissions` WHERE `user_id` != 1;
DELETE FROM `tbl_users` WHERE `user_id` != 1;
UPDATE `tbl_users`
SET
    `user_role_id` = '1,3',
    `user_role_name` = 'Administrator,Super Admin',
    `company_json` = (
        SELECT CONCAT('[', GROUP_CONCAT(JSON_OBJECT('ids', CAST(ids AS CHAR), 'company_name', company_name)), ']')
        FROM `tbl_company`
        WHERE `status` = 'Active'
    ),
    `user_status` = 'Active'
WHERE `user_id` = 1;

SET FOREIGN_KEY_CHECKS = 1;

-- ==============================================================================
-- CLEANUP COMPLETE
-- ==============================================================================
