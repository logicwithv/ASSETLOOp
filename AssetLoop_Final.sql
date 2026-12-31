
-- =====================================================
-- ASSETLOOP: PRODUCT LIFECYCLE MANAGEMENT SYSTEM
-- DBMS PROJECT - SQL PRACTICAL QUERIES
-- =====================================================

USE assetloop;

-- =====================================================
-- 1. DDL COMMANDS
-- =====================================================

-- Display all tables
SHOW TABLES;

-- Display table structures
DESC customer;
DESC employee;
DESC product;
DESC sale;
DESC warranty;
DESC service_request;
DESC repair;
DESC part;
DESC part_usage;
DESC expense;
DESC service_bill;
DESC condition_history;
DESC resale_listing;
DESC resale_transaction;
DESC scrap_sale;

-- Display complete table definition
SHOW CREATE TABLE product;

-- =====================================================
-- 2. DML COMMANDS
-- =====================================================

-- Display all customers
SELECT * FROM customer;

-- Display all employees
SELECT * FROM employee;

-- Display all products
SELECT * FROM product;

-- Display all sales
SELECT * FROM sale;

-- Display all warranties
SELECT * FROM warranty;

-- Display all service requests
SELECT * FROM service_request;

-- Display all repairs
SELECT * FROM repair;

-- Display all parts
SELECT * FROM part;

-- Display all resale listings
SELECT * FROM resale_listing;

-- =====================================================
-- 3. WHERE, ORDER BY, DISTINCT
-- =====================================================

-- Find active products
SELECT *
FROM product
WHERE Product_Status = 'ACTIVE';

-- Find products costing more than 40000
SELECT *
FROM product
WHERE Purchase_Price > 40000;

-- Display products in descending price order
SELECT *
FROM product
ORDER BY Purchase_Price DESC;

-- Display different product statuses
SELECT DISTINCT Product_Status
FROM product;

-- Search customer by name
SELECT *
FROM customer
WHERE Name LIKE '%Rahul%';

-- =====================================================
-- 4. AGGREGATE FUNCTIONS
-- =====================================================

-- Total customers
SELECT COUNT(*) AS Total_Customers
FROM customer;

-- Total products
SELECT COUNT(*) AS Total_Products
FROM product;

-- Average product purchase price
SELECT AVG(Purchase_Price) AS Average_Price
FROM product;

-- Maximum product purchase price
SELECT MAX(Purchase_Price) AS Maximum_Price
FROM product;

-- Minimum product purchase price
SELECT MIN(Purchase_Price) AS Minimum_Price
FROM product;

-- Total original sales revenue
SELECT SUM(Sale_Price) AS Total_Sales
FROM sale;

-- =====================================================
-- 5. GROUP BY AND HAVING
-- =====================================================

-- Count products by status
SELECT Product_Status, COUNT(*) AS Total
FROM product
GROUP BY Product_Status;

-- Count service requests by status
SELECT Status, COUNT(*) AS Total_Requests
FROM service_request
GROUP BY Status;

-- Total sales by payment method
SELECT Payment_Method, SUM(Sale_Price) AS Revenue
FROM sale
GROUP BY Payment_Method;

-- Product statuses having more than one product
SELECT Product_Status, COUNT(*) AS Total
FROM product
GROUP BY Product_Status
HAVING COUNT(*) > 1;

-- =====================================================
-- 6. JOINS
-- =====================================================

-- INNER JOIN: Products with customer details
SELECT p.Product_ID, p.Brand, p.Model_Name,
       c.Name AS Owner_Name
FROM product p
INNER JOIN customer c
ON p.Current_Owner_ID = c.Customer_ID;

-- INNER JOIN: Sales with customer details
SELECT s.Sale_ID, c.Name, s.Sale_Price, s.Sale_Date
FROM sale s
INNER JOIN customer c
ON s.Customer_ID = c.Customer_ID;

-- INNER JOIN: Product and warranty details
SELECT p.Product_ID, p.Model_Name,
       w.Start_Date, w.End_Date, w.Status
FROM product p
INNER JOIN warranty w
ON p.Product_ID = w.Product_ID;

-- LEFT JOIN: All products and their warranties
SELECT p.Product_ID, p.Model_Name, w.Warranty_ID
FROM product p
LEFT JOIN warranty w
ON p.Product_ID = w.Product_ID;

-- JOIN: Repair and employee details
SELECT r.Repair_ID, e.Name AS Employee_Name,
       r.Description, r.Repair_Cost
FROM repair r
INNER JOIN employee e
ON r.Employee_ID = e.Employee_ID;

-- =====================================================
-- 7. SUBQUERIES
-- =====================================================

-- Products costing more than average price
SELECT *
FROM product
WHERE Purchase_Price >
      (SELECT AVG(Purchase_Price) FROM product);

-- Customers who have purchased products
SELECT *
FROM customer
WHERE Customer_ID IN
      (SELECT Customer_ID FROM sale);

-- Most expensive product
SELECT *
FROM product
WHERE Purchase_Price =
      (SELECT MAX(Purchase_Price) FROM product);

-- =====================================================
-- 8. MULTI-TABLE JOIN
-- =====================================================

-- Complete repair information
SELECT sr.Request_ID, c.Name AS Customer_Name,
       p.Model_Name, r.Repair_ID,
       e.Name AS Employee_Name, r.Repair_Cost
FROM service_request sr
JOIN customer c
ON sr.Customer_ID = c.Customer_ID
JOIN product p
ON sr.Product_ID = p.Product_ID
JOIN repair r
ON sr.Request_ID = r.Request_ID
JOIN employee e
ON r.Employee_ID = e.Employee_ID;

-- =====================================================
-- 9. UPDATE AND DELETE (SAFE DEMONSTRATION)
-- =====================================================

-- Example UPDATE: Run only after choosing a valid record
-- UPDATE product
-- SET Product_Status = 'ACTIVE'
-- WHERE Product_ID = 1;

-- Example DELETE: Run only after checking foreign keys
-- DELETE FROM customer
-- WHERE Customer_ID = 100;

-- =====================================================
-- 10. VIEW
-- =====================================================

CREATE OR REPLACE VIEW product_owner_view AS
SELECT p.Product_ID, p.Serial_No, p.Brand,
       p.Model_Name, p.Product_Status,
       c.Name AS Owner_Name, c.Phone
FROM product p
JOIN customer c
ON p.Current_Owner_ID = c.Customer_ID;

-- Display view
SELECT * FROM product_owner_view;

-- =====================================================
-- 11. STORED PROCEDURE
-- =====================================================

DROP PROCEDURE IF EXISTS sp_customer_products;

DELIMITER //

CREATE PROCEDURE sp_customer_products(IN p_customer_id INT)
BEGIN
    SELECT Product_ID, Brand, Model_Name, Product_Status
    FROM product
    WHERE Current_Owner_ID = p_customer_id;
END //

DELIMITER ;

-- Execute procedure (use an existing customer ID)
CALL sp_customer_products(1);

-- =====================================================
-- 12. FUNCTION
-- =====================================================

DROP FUNCTION IF EXISTS fn_product_count_by_status;

DELIMITER //

CREATE FUNCTION fn_product_count_by_status(p_status VARCHAR(50))
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE total INT;

    SELECT COUNT(*) INTO total
    FROM product
    WHERE Product_Status = p_status;

    RETURN total;
END //

DELIMITER ;

-- Call function
SELECT fn_product_count_by_status('ACTIVE')
AS Active_Products;

-- =====================================================
-- 13. TRIGGER
-- =====================================================

DROP TRIGGER IF EXISTS before_service_bill_insert;

DELIMITER //

CREATE TRIGGER before_service_bill_insert
BEFORE INSERT ON service_bill
FOR EACH ROW
BEGIN
    SET NEW.Total_Amount =
        COALESCE(NEW.Labour_Charge, 0) +
        COALESCE(NEW.Parts_Charge, 0) +
        COALESCE(NEW.Other_Charge, 0);
END //

DELIMITER ;

-- =====================================================
-- 14. TRANSACTION
-- =====================================================

START TRANSACTION;

-- Example read operation inside transaction
SELECT * FROM product
WHERE Product_ID = 1;

COMMIT;

-- =====================================================
-- 15. REVENUE REPORT
-- =====================================================

SELECT 'Original Sales' AS Revenue_Source,
       SUM(Sale_Price) AS Revenue
FROM sale

UNION ALL

SELECT 'Service Billing',
       SUM(Total_Amount)
FROM service_bill

UNION ALL

SELECT 'Resale',
       SUM(Sale_Price)
FROM resale_transaction

UNION ALL

SELECT 'Scrap Recovery',
       SUM(Scrap_Amount)
FROM scrap_sale;



-- Find repairs that do not have a service bill yet
SELECT
    r.Repair_ID,
    r.Request_ID,
    s.Customer_ID,
    r.Repair_Cost
FROM repair r
JOIN service_request s
    ON r.Request_ID = s.Request_ID
LEFT JOIN service_bill b
    ON r.Repair_ID = b.Repair_ID
WHERE b.Repair_ID IS NULL;
-- =====================================================
-- END OF ASSETLOOP SQL PRACTICAL
-- =====================================================
