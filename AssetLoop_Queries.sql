USE assetloop;

-- 1. Display all database tables
SHOW TABLES;

-- 2. Display all customers
SELECT * FROM customer;

-- 3. Display all employees
SELECT * FROM employee;

-- 4. Display all products
SELECT * FROM product;

-- 5. Display all warranties
SELECT * FROM warranty;

-- 6. Count total customers
SELECT COUNT(*) AS Total_Customers
FROM customer;

-- 7. Count total products
SELECT COUNT(*) AS Total_Products
FROM product;

SELECT TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'assetloop';

SELECT COUNT(*) AS Total_Products
FROM assetloop.product;

SELECT 123 AS Test_Result;

SHOW TABLES FROM assetloop;