USE assetloop;
-- DEMO DATA: run only once, on empty tables.
INSERT INTO customer (Customer_ID,Name,Phone,Email,Address) VALUES
(1,'Rahul Sharma','9876543210','rahul@gmail.com','Noida'),
(2,'Priya Verma','9876543211','priya@gmail.com','Delhi'),
(3,'Aman Gupta','9876543212','aman@gmail.com','Ghaziabad'),
(4,'Neha Singh','9876543213','neha@gmail.com','Noida');
INSERT INTO employee (Employee_ID,Name,Role,Phone,Joining_Date) VALUES
(1,'Arjun Mehta','Sales Executive','9811000001','2024-01-10'),
(2,'Rohit Kumar','Technician','9811000002','2023-08-15');
INSERT INTO product (Product_ID,Current_Owner_ID,Serial_No,Brand,Model_Name,Product_Type,Purchase_Date,Purchase_Price,Product_Status) VALUES
(1,1,'AL-1001','Dell','Inspiron 15','Laptop','2024-01-15',55000,'ACTIVE'),
(2,2,'AL-1002','Samsung','Galaxy S22','Smartphone','2023-05-10',48000,'AVAILABLE_FOR_RESALE'),
(3,4,'AL-1003','Apple','iPhone 13','Smartphone','2022-11-20',65000,'RESOLD'),
(4,3,'AL-1004','HP','Pavilion 14','Laptop','2024-02-05',62000,'UNDER_REPAIR'),
(5,3,'AL-1005','Sony','Bravia 43','Television','2021-06-12',42000,'SCRAPPED');
INSERT INTO sale (Sale_ID,Product_ID,Customer_ID,Employee_ID,Sale_Date,Sale_Price,Payment_Method) VALUES
(1,1,1,1,'2024-01-15',55000,'UPI'),(2,2,2,1,'2023-05-10',48000,'CARD'),
(3,3,3,1,'2022-11-20',65000,'UPI'),(4,4,3,1,'2024-02-05',62000,'CARD'),
(5,5,3,1,'2021-06-12',42000,'CASH');
INSERT INTO warranty (Warranty_ID,Product_ID,Start_Date,End_Date,Warranty_Type,Status) VALUES
(1,1,'2024-01-15','2025-01-14','Manufacturer','EXPIRED'),
(2,2,'2023-05-10','2024-05-09','Manufacturer','EXPIRED'),
(3,3,'2022-11-20','2023-11-19','Manufacturer','EXPIRED');
INSERT INTO service_request (Request_ID,Product_ID,Customer_ID,Request_Date,Problem,Priority,Status) VALUES
(1,1,1,'2025-01-12','Battery backup is low','MEDIUM','COMPLETED'),
(2,3,3,'2025-02-10','Screen replacement required','HIGH','COMPLETED'),
(3,4,3,'2025-03-02','Laptop is not powering on','HIGH','IN_PROGRESS');
INSERT INTO part (Part_ID,Part_Name,Part_Category,Standard_Cost) VALUES
(1,'Laptop Battery','Power',2500),(2,'Display Panel','Display',6500),(3,'Charging Port','Connector',900);
INSERT INTO repair (Repair_ID,Request_ID,Employee_ID,Repair_Date,Description,Repair_Status,Repair_Cost) VALUES
(1,1,2,'2025-01-13','Battery replaced','COMPLETED',3200),
(2,2,2,'2025-02-12','Display panel replaced','COMPLETED',7800),
(3,3,2,'2025-03-03','Diagnosis and board inspection','IN_PROGRESS',1500);
INSERT INTO part_usage (Repair_ID,Part_ID,Quantity,Unit_Cost,Total_Cost) VALUES
(1,1,1,2500,2500),(2,2,1,6500,6500),(3,3,1,900,900);
INSERT INTO expense (Expense_ID,Repair_ID,Expense_Date,Expense_Type,Amount,Description) VALUES
(1,1,'2025-01-13','Labour',700,'Technician labour'),
(2,2,'2025-02-12','Labour',900,'Display fitting');
INSERT INTO service_bill (Bill_ID,Repair_ID,Customer_ID,Bill_Date,Labour_Charge,Parts_Charge,Other_Charge,Total_Amount,Payment_Status,Payment_Method) VALUES
(1,1,1,'2025-01-13',700,2500,0,3200,'PAID','UPI'),
(2,2,3,'2025-02-12',1300,6500,0,7800,'PAID','CARD');
INSERT INTO condition_history (Condition_ID,Product_ID,Condition_Status,Updated_Date,Remarks) VALUES
(1,1,'GOOD','2024-01-15','Product sold in good condition'),
(2,1,'REPAIRED','2025-01-13','Battery replaced'),
(3,2,'GOOD','2023-05-10','Product sold in good condition'),
(4,3,'GOOD','2022-11-20','Product sold in good condition'),
(5,4,'DAMAGED','2025-03-02','Power issue reported'),
(6,5,'UNUSABLE','2025-01-20','Not economical to repair');
INSERT INTO resale_listing (Listing_ID,Product_ID,Seller_ID,Listing_Date,Asking_Price,Acquisition_Cost,Product_Condition,Status) VALUES
(1,2,2,'2025-02-01',26000,48000,'GOOD','AVAILABLE'),
(2,3,3,'2025-02-15',31000,65000,'GOOD','SOLD');
INSERT INTO resale_transaction (Resale_ID,Listing_ID,Buyer_ID,Sale_Date,Sale_Price,Payment_Method) VALUES
(1,2,4,'2025-02-20',29000,'UPI');
INSERT INTO scrap_sale (Scrap_Sale_ID,Product_ID,Scrap_Buyer_Name,Scrap_Date,Scrap_Amount,Scrap_Method,Reason) VALUES
(1,5,'Green Recyclers','2025-01-25',1800,'CASH','Repair cost exceeded product value');
