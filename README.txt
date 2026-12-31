ASSETLOOP — UPDATED PROJECT
============================

1. Keep a backup copy of your current AssetLoop folder.
2. Extract this updated AssetLoop folder into C:\xampp\htdocs\AssetLoop.
3. If Windows asks to replace files, replace the files from this updated package.
4. Confirm config/db.php points to the MySQL Server instance containing your
   assetloop database. Keep your own local password; never share it.
5. Start Apache in XAMPP. Keep XAMPP's bundled MySQL stopped if MySQL Server 8.0
   is already using port 3306.
6. Open http://localhost/AssetLoop/

Existing database
-----------------
This update is designed for your existing assetloop database and its 15 tables.
It does not include a table-recreation script. Do NOT import seed.sql into your
existing database because it contains fixed demo IDs and duplicate records.

New / improved pages
--------------------
- Lifecycle Explorer: joined customer/product/service/repair/technician/bill
  register, requests without repairs, and current warranty status.
- Business Reports: revenue by source, product/request status, joined repair
  register, customer sales summary, and requests needing attention.
- Repairs dropdown: only service requests without an existing repair are shown.
- Service bill dropdown: only repairs without an existing bill are shown.
- Resale transaction dropdown: only available, not-yet-sold listings are shown.
- Save failures display the MySQL error to help diagnose a constraint issue.

SQL / viva
----------
Read SQL_VIVA_GUIDE.txt.
AssetLoop_Advanced_SQL.sql contains additional SQL practical queries and two
named stored routines. Back up first, then execute it in the same MySQL server
that contains assetloop. It does not recreate project tables.

Important
---------
The database password in config/db.php is specific to your computer. Retain
your own working password. Do not send it to anyone or publish it online.
This is an academic local prototype, not production-ready public software.
