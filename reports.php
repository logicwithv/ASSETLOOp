<?php
require 'config/db.php';
require 'includes/functions.php';

$pageTitle = 'Business Reports';
require 'includes/header.php';

function report_rows(mysqli $conn, string $sql): array {
    $result = $conn->query($sql);
    if (!$result) {
        return [];
    }
    return $result->fetch_all(MYSQLI_ASSOC);
}

$revenue = report_rows($conn, "
    SELECT 'Original product sales' AS Revenue_Source, COALESCE(SUM(Sale_Price),0) AS Revenue
    FROM sale
    UNION ALL
    SELECT 'Service billing', COALESCE(SUM(Total_Amount),0) FROM service_bill
    UNION ALL
    SELECT 'Resale transactions', COALESCE(SUM(Sale_Price),0) FROM resale_transaction
    UNION ALL
    SELECT 'Scrap recovery', COALESCE(SUM(Scrap_Amount),0) FROM scrap_sale
");

// STORED FUNCTION: Count active products

$activeProductCount = 0;

$stmt = $conn->prepare(
    "SELECT fn_product_count_by_status(?) AS Total"
);

$status = 'ACTIVE';

$stmt->bind_param("s", $status);
$stmt->execute();

$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $activeProductCount = (int)$row['Total'];
}

$stmt->close();


$productStatus = report_rows($conn, "
    SELECT Product_Status AS Status, COUNT(*) AS Total_Products
    FROM product
    GROUP BY Product_Status
    ORDER BY Total_Products DESC
");

$requestStatus = report_rows($conn, "
    SELECT Status, Priority, COUNT(*) AS Total_Requests
    FROM service_request
    GROUP BY Status, Priority
    ORDER BY Total_Requests DESC
");

$repairCosts = report_rows($conn, "
    SELECT r.Repair_ID, r.Repair_Date, r.Repair_Status,
           c.Name AS Customer_Name, p.Brand, p.Model_Name,
           e.Name AS Technician, r.Repair_Cost
    FROM repair r
    INNER JOIN service_request sr ON sr.Request_ID = r.Request_ID
    INNER JOIN customer c ON c.Customer_ID = sr.Customer_ID
    INNER JOIN product p ON p.Product_ID = sr.Product_ID
    INNER JOIN employee e ON e.Employee_ID = r.Employee_ID
    ORDER BY r.Repair_Date DESC, r.Repair_ID DESC
");

$customerValue = report_rows($conn, "
    SELECT c.Customer_ID, c.Name, c.Phone,
           COUNT(DISTINCT s.Sale_ID) AS Products_Purchased,
           COALESCE(SUM(s.Sale_Price),0) AS Original_Sales_Value
    FROM customer c
    LEFT JOIN sale s ON s.Customer_ID = c.Customer_ID
    GROUP BY c.Customer_ID, c.Name, c.Phone
    ORDER BY Original_Sales_Value DESC
    LIMIT 10
");

$openRequests = report_rows($conn, "
    SELECT sr.Request_ID, sr.Request_Date, sr.Priority, sr.Status,
           sr.Problem, c.Name AS Customer_Name,
           CONCAT_WS(' ', p.Brand, p.Model_Name) AS Product,
           CASE WHEN r.Repair_ID IS NULL THEN 'Not assigned'
                ELSE CONCAT('Repair #', r.Repair_ID, ' - ', r.Repair_Status)
           END AS Repair_Progress
    FROM service_request sr
    INNER JOIN customer c ON c.Customer_ID = sr.Customer_ID
    INNER JOIN product p ON p.Product_ID = sr.Product_ID
    LEFT JOIN repair r ON r.Request_ID = sr.Request_ID
    WHERE sr.Status IN ('OPEN','IN_PROGRESS')
    ORDER BY FIELD(sr.Priority,'HIGH','MEDIUM','LOW'), sr.Request_Date
");

// STORED PROCEDURE: Customer Lifecycle Lookup

$customers = report_rows($conn, "
    SELECT Customer_ID, Name
    FROM customer
    ORDER BY Name
");

$selectedCustomerId = isset($_GET['lifecycle_customer'])
    ? (int)$_GET['lifecycle_customer']
    : 0;

$lifecycleRows = [];

if ($selectedCustomerId > 0) {
    $stmt = $conn->prepare(
        "CALL sp_assetloop_customer_lifecycle(?)"
    );

    $stmt->bind_param("i", $selectedCustomerId);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result) {
        $lifecycleRows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
    }

    $stmt->close();
}


function render_table(string $title, array $rows, array $columns): void {
    echo '<section class="panel"><h2>'.e($title).'</h2>';
    if (!$rows) {
        echo '<p class="muted">No records available for this report.</p></section>';
        return;
    }
    echo '<div class="tablewrap"><table><thead><tr>';
    foreach ($columns as $key => $label) echo '<th>'.e($label).'</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($columns as $key => $label) {
            $value = $row[$key] ?? '';
            if ($key === 'Revenue'|| str_contains($key, 'Value') || str_contains($key, 'Cost') || $key === 'Repair_Cost') {
                $value = '₹'.number_format((float)$value, 2);
            }
            echo '<td>'.e($value).'</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div></section>';
}
?>
<div class="content">
    <div class="hero">
        <h2>Business performance at a glance</h2>
        <p>SQL-powered reports for sales, service operations, product lifecycle and customer activity.</p>
    </div>

    <div class="stats">
        <div class="card"><small>Revenue sources tracked</small><div class="num"><?= count($revenue) ?></div><small>UNION ALL + SUM()</small></div>
        <div class="card"><small>Product status groups</small><div class="num"><?= count($productStatus) ?></div><small>GROUP BY</small></div>
        <div class="card"><small>Open service requests</small><div class="num"><?= count($openRequests) ?></div><small>JOIN + LEFT JOIN + WHERE</small></div>
        <div class="card"><small>Repair records</small><div class="num"><?= count($repairCosts) ?></div><small>Four-table INNER JOIN</small></div>
        <div class="card">
    <small>Active Products</small>
    <div class="num"><?= $activeProductCount ?></div>
    <small>MySQL Stored Function</small>
</div>
    </div>

    <?php render_table('Revenue by business source', $revenue, [
        'Revenue_Source' => 'Revenue source', 'Revenue' => 'Amount'
    ]); ?>

    <?php render_table('Product lifecycle status', $productStatus, [
        'Status' => 'Product status', 'Total_Products' => 'Number of products'
    ]); ?>

    <?php render_table('Service requests by status and priority', $requestStatus, [
        'Status' => 'Request status', 'Priority' => 'Priority', 'Total_Requests' => 'Requests'
    ]); ?>

    <?php render_table('Repair register — customer, product and technician', $repairCosts, [
        'Repair_ID' => 'Repair ID', 'Repair_Date' => 'Date',
        'Customer_Name' => 'Customer', 'Brand' => 'Brand',
        'Model_Name' => 'Model', 'Technician' => 'Technician',
        'Repair_Status' => 'Repair status', 'Repair_Cost' => 'Repair cost'
    ]); ?>

    <?php render_table('Top customers by original sales value', $customerValue, [
        'Customer_ID' => 'Customer ID', 'Name' => 'Customer',
        'Phone' => 'Phone', 'Products_Purchased' => 'Sales count',
        'Original_Sales_Value' => 'Sales value'
    ]); ?>

    <?php render_table('Requests needing attention', $openRequests, [
        'Request_ID' => 'Request ID', 'Request_Date' => 'Date',
        'Customer_Name' => 'Customer', 'Product' => 'Product',
        'Priority' => 'Priority', 'Status' => 'Status',
        'Repair_Progress' => 'Repair progress'
    ]); ?>

    <section class="panel">
        <h2>DBMS concepts demonstrated on this page</h2>
        <div class="tag-row">
            <span class="sql-tag">INNER JOIN</span><span class="sql-tag">LEFT JOIN</span>
            <span class="sql-tag">GROUP BY</span><span class="sql-tag">COUNT()</span>
            <span class="sql-tag">SUM()</span><span class="sql-tag">COALESCE()</span>
            <span class="sql-tag">UNION ALL</span><span class="sql-tag">ORDER BY</span>
            <span class="sql-tag">CASE</span><span class="sql-tag">FIELD()</span>
        </div>
        <p class="muted">These reports execute SQL directly against the AssetLoop MySQL database. They are not static sample tables.</p>
    </section>
</div>

<section class="panel">
    <h2>Customer Lifecycle Lookup</h2>

    <p class="muted">
        Retrieve customer product records using a MySQL Stored Procedure.
    </p>

    <form method="GET" action="reports.php">
        <label>Select Customer</label>

        <select name="lifecycle_customer" required>
            <option value="">Choose a customer</option>

            <?php foreach ($customers as $customer): ?>
                <option
                    value="<?= (int)$customer['Customer_ID'] ?>"
                    <?= $selectedCustomerId == $customer['Customer_ID']
                        ? 'selected' : '' ?>>
                    <?= e($customer['Name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">View Lifecycle</button>
    </form>

    <?php if ($selectedCustomerId > 0): ?>

        <h3>Customer Product Records</h3>

        <?php render_table(
            'Products and Sales History',
            $lifecycleRows,
            [
                'Product_ID' => 'Product ID',
                'Serial_No' => 'Serial Number',
                'Brand' => 'Brand',
                'Model_Name' => 'Model',
                'Product_Status' => 'Status',
                'Sale_Date' => 'Sale Date',
                'Sale_Price' => 'Sale Price'
            ]
        ); ?>

    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
