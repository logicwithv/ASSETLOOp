-- ============================================================
-- ASSETLOOP: ADVANCED SQL PRACTICAL + VIVA QUERY BANK
-- MySQL 8.0 | Existing database: assetloop
-- This file contains read-only reports plus two named routines.
-- It does NOT recreate or drop any of the 15 project tables.
-- ============================================================

USE assetloop;

-- 1. Verify the relational schema (DDL inspection)
SHOW TABLES;
SHOW CREATE TABLE repair;
SHOW CREATE TABLE service_bill;

-- 2. INNER JOIN: product with its current owner
SELECT p.Product_ID, p.Serial_No, p.Brand, p.Model_Name,
       c.Name AS Current_Owner, c.Phone
FROM product p
INNER JOIN customer c
    ON c.Customer_ID = p.Current_Owner_ID
ORDER BY p.Product_ID;

-- 3. LEFT JOIN: show every service request, even if no repair exists
SELECT sr.Request_ID, sr.Request_Date, sr.Problem, sr.Priority,
       c.Name AS Customer_Name, p.Brand, p.Model_Name,
       r.Repair_ID, r.Repair_Status
FROM service_request sr
INNER JOIN customer c ON c.Customer_ID = sr.Customer_ID
INNER JOIN product p ON p.Product_ID = sr.Product_ID
LEFT JOIN repair r ON r.Request_ID = sr.Request_ID
ORDER BY sr.Request_Date DESC;

-- 4. Multi-table JOIN: complete repair workflow and bill
SELECT sr.Request_ID, c.Name AS Customer_Name,
       CONCAT_WS(' ', p.Brand, p.Model_Name) AS Product,
       r.Repair_ID, e.Name AS Technician, r.Repair_Status,
       r.Repair_Cost, b.Bill_ID, b.Total_Amount, b.Payment_Status
FROM service_request sr
JOIN customer c ON c.Customer_ID = sr.Customer_ID
JOIN product p ON p.Product_ID = sr.Product_ID
LEFT JOIN repair r ON r.Request_ID = sr.Request_ID
LEFT JOIN employee e ON e.Employee_ID = r.Employee_ID
LEFT JOIN service_bill b ON b.Repair_ID = r.Repair_ID
ORDER BY sr.Request_ID;

-- 5. Subquery: products priced above the average purchase price
SELECT Product_ID, Brand, Model_Name, Purchase_Price
FROM product
WHERE Purchase_Price > (SELECT AVG(Purchase_Price) FROM product);

-- 6. Correlated subquery: customers who have at least one sale
SELECT c.Customer_ID, c.Name
FROM customer c
WHERE EXISTS (
    SELECT 1
    FROM sale s
    WHERE s.Customer_ID = c.Customer_ID
);

-- 7. GROUP BY + HAVING: sales revenue by payment method
SELECT Payment_Method, COUNT(*) AS Number_Of_Sales,
       SUM(Sale_Price) AS Total_Revenue
FROM sale
GROUP BY Payment_Method
HAVING SUM(Sale_Price) > 0
ORDER BY Total_Revenue DESC;

-- 8. Aggregate functions: business revenue by source
SELECT 'Original sales' AS Revenue_Source, COALESCE(SUM(Sale_Price),0) AS Amount
FROM sale
UNION ALL
SELECT 'Service billing', COALESCE(SUM(Total_Amount),0) FROM service_bill
UNION ALL
SELECT 'Resale', COALESCE(SUM(Sale_Price),0) FROM resale_transaction
UNION ALL
SELECT 'Scrap recovery', COALESCE(SUM(Scrap_Amount),0) FROM scrap_sale;

-- 9. CASE expression: current warranty state based on today's date
SELECT w.Warranty_ID, p.Brand, p.Model_Name, c.Name AS Owner,
       w.End_Date,
       CASE
         WHEN w.Status = 'CLAIMED' THEN 'CLAIMED'
         WHEN CURDATE() BETWEEN w.Start_Date AND w.End_Date THEN 'ACTIVE'
         ELSE 'EXPIRED'
       END AS Current_Status
FROM warranty w
JOIN product p ON p.Product_ID = w.Product_ID
JOIN customer c ON c.Customer_ID = p.Current_Owner_ID
ORDER BY w.End_Date;

-- 10. LEFT JOIN + IS NULL: requests with no repair record
SELECT sr.Request_ID, sr.Problem, sr.Priority, c.Name AS Customer
FROM service_request sr
JOIN customer c ON c.Customer_ID = sr.Customer_ID
LEFT JOIN repair r ON r.Request_ID = sr.Request_ID
WHERE r.Repair_ID IS NULL;

-- 11. LEFT JOIN + IS NULL: repairs whose bill is not generated
SELECT r.Repair_ID, r.Request_ID, r.Repair_Status, r.Repair_Cost
FROM repair r
LEFT JOIN service_bill b ON b.Repair_ID = r.Repair_ID
WHERE b.Bill_ID IS NULL;

-- 12. Many-to-many relationship: parts consumed in each repair
SELECT r.Repair_ID, pt.Part_Name, pu.Quantity,
       pu.Unit_Cost, pu.Total_Cost
FROM part_usage pu
JOIN repair r ON r.Repair_ID = pu.Repair_ID
JOIN part pt ON pt.Part_ID = pu.Part_ID
ORDER BY r.Repair_ID, pt.Part_Name;

-- 13. VIEW: product owner details (existing view in this database)
SELECT * FROM product_owner_view;

-- 14. Stored procedure: return product lifecycle records for one customer.
-- This creates/replaces only the specifically named procedure.
DROP PROCEDURE IF EXISTS sp_assetloop_customer_lifecycle;
DELIMITER //
CREATE PROCEDURE sp_assetloop_customer_lifecycle(IN p_customer_id INT)
BEGIN
    SELECT p.Product_ID, p.Serial_No, p.Brand, p.Model_Name,
           p.Product_Status, s.Sale_Date, s.Sale_Price
    FROM product p
    LEFT JOIN sale s ON s.Product_ID = p.Product_ID
    WHERE p.Current_Owner_ID = p_customer_id
    ORDER BY p.Product_ID;
END //
DELIMITER ;

-- Example: use an existing Customer_ID
-- CALL sp_assetloop_customer_lifecycle(1);

-- 15. Stored function: count service requests by status.
-- This creates/replaces only the specifically named function.
DROP FUNCTION IF EXISTS fn_assetloop_request_count;
DELIMITER //
CREATE FUNCTION fn_assetloop_request_count(p_status VARCHAR(20))
RETURNS INT
READS SQL DATA
BEGIN
    DECLARE v_total INT DEFAULT 0;
    SELECT COUNT(*) INTO v_total
    FROM service_request
    WHERE Status = p_status;
    RETURN v_total;
END //
DELIMITER ;

-- Example:
-- SELECT fn_assetloop_request_count('OPEN') AS Open_Requests;

-- 16. Existing trigger inspection (do not recreate the trigger here)
SHOW TRIGGERS LIKE 'service_bill';

-- 17. Transaction demonstration (read-only example)
START TRANSACTION;
SELECT Product_ID, Product_Status
FROM product
WHERE Product_ID = 1
FOR UPDATE;
COMMIT;

-- 18. UPDATE and DELETE syntax for viva only; do not run blindly.
-- UPDATE product SET Product_Status='ACTIVE' WHERE Product_ID=1;
-- DELETE FROM customer WHERE Customer_ID=99999;

-- ============================================================
-- END. The commented CALL examples require a real Customer_ID.
-- ============================================================
