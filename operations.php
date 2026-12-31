<?php
require 'config/db.php';
require 'includes/functions.php';
$pageTitle = 'Lifecycle Explorer';
require 'includes/header.php';

function fetch_report(mysqli $conn, string $sql): array {
    $result = $conn->query($sql);
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

/* Multi-table JOIN: one row per service request, including requests without a repair. */
$lifecycle = fetch_report($conn, "
    SELECT sr.Request_ID, sr.Request_Date, sr.Priority, sr.Status AS Request_Status,
           c.Name AS Customer_Name, c.Phone,
           p.Product_ID, p.Brand, p.Model_Name, p.Product_Status,
           r.Repair_ID, r.Repair_Status, r.Repair_Date,
           e.Name AS Technician, r.Repair_Cost,
           b.Bill_ID, b.Total_Amount, b.Payment_Status
    FROM service_request sr
    INNER JOIN customer c ON c.Customer_ID = sr.Customer_ID
    INNER JOIN product p ON p.Product_ID = sr.Product_ID
    LEFT JOIN repair r ON r.Request_ID = sr.Request_ID
    LEFT JOIN employee e ON e.Employee_ID = r.Employee_ID
    LEFT JOIN service_bill b ON b.Repair_ID = r.Repair_ID
    ORDER BY sr.Request_Date DESC, sr.Request_ID DESC
");

/* LEFT JOIN + IS NULL: service requests that do not yet have a repair. */
$unassigned = fetch_report($conn, "
    SELECT sr.Request_ID, sr.Request_Date, sr.Priority, sr.Problem,
           c.Name AS Customer_Name, p.Brand, p.Model_Name
    FROM service_request sr
    INNER JOIN customer c ON c.Customer_ID = sr.Customer_ID
    INNER JOIN product p ON p.Product_ID = sr.Product_ID
    LEFT JOIN repair r ON r.Request_ID = sr.Request_ID
    WHERE r.Repair_ID IS NULL
    ORDER BY FIELD(sr.Priority,'HIGH','MEDIUM','LOW'), sr.Request_Date
");

/* Warranty state is derived from dates so the report stays current. */
$warranties = fetch_report($conn, "
    SELECT w.Warranty_ID, p.Brand, p.Model_Name, c.Name AS Owner_Name,
           w.Start_Date, w.End_Date, w.Warranty_Type,
           CASE
             WHEN w.Status = 'CLAIMED' THEN 'CLAIMED'
             WHEN CURDATE() BETWEEN w.Start_Date AND w.End_Date THEN 'ACTIVE'
             ELSE 'EXPIRED'
           END AS Current_Warranty_Status
    FROM warranty w
    INNER JOIN product p ON p.Product_ID = w.Product_ID
    INNER JOIN customer c ON c.Customer_ID = p.Current_Owner_ID
    ORDER BY w.End_Date ASC
");

function lifecycle_table(string $title, array $rows, array $columns): void {
    echo '<section class="panel"><h2>'.e($title).'</h2>';
    if (!$rows) {
        echo '<div class="empty">No matching records found.</div></section>';
        return;
    }
    echo '<div class="tablewrap"><table><thead><tr>';
    foreach ($columns as $key => $label) echo '<th>'.e($label).'</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($columns as $key => $label) {
            $value = $row[$key] ?? '—';
            if ($value === null || $value === '') $value = '—';
            if (in_array($key, ['Repair_Cost','Total_Amount'], true) && $value !== '—') {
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
        <h2>Follow every product journey</h2>
        <p>Connect customers, products, service requests, repairs, technicians, bills and warranties in one place.</p>
    </div>
    <div class="stats">
        <div class="card"><small>Service requests</small><div class="num"><?= count($lifecycle) ?></div><small>Customer + product JOIN</small></div>
        <div class="card"><small>Requests without repair</small><div class="num"><?= count($unassigned) ?></div><small>LEFT JOIN + IS NULL</small></div>
        <div class="card"><small>Warranty records</small><div class="num"><?= count($warranties) ?></div><small>CASE + date comparison</small></div>
    </div>

    <?php lifecycle_table('Complete service and repair lifecycle', $lifecycle, [
        'Request_ID'=>'Request', 'Request_Date'=>'Request date',
        'Customer_Name'=>'Customer', 'Phone'=>'Phone',
        'Brand'=>'Brand', 'Model_Name'=>'Product',
        'Priority'=>'Priority', 'Request_Status'=>'Request status',
        'Repair_ID'=>'Repair ID', 'Technician'=>'Technician',
        'Repair_Status'=>'Repair status', 'Repair_Cost'=>'Repair cost',
        'Bill_ID'=>'Bill ID', 'Total_Amount'=>'Bill total',
        'Payment_Status'=>'Payment'
    ]); ?>

    <?php lifecycle_table('Service requests waiting for repair assignment', $unassigned, [
        'Request_ID'=>'Request', 'Request_Date'=>'Date',
        'Customer_Name'=>'Customer', 'Brand'=>'Brand',
        'Model_Name'=>'Product', 'Priority'=>'Priority', 'Problem'=>'Reported problem'
    ]); ?>

    <?php lifecycle_table('Warranty status by current product owner', $warranties, [
        'Warranty_ID'=>'Warranty ID', 'Brand'=>'Brand',
        'Model_Name'=>'Product', 'Owner_Name'=>'Current owner',
        'Start_Date'=>'Start date', 'End_Date'=>'End date',
        'Warranty_Type'=>'Type', 'Current_Warranty_Status'=>'Current status'
    ]); ?>

    <section class="panel">
        <h2>SQL concepts used in Lifecycle Explorer</h2>
        <div class="tag-row">
            <span class="sql-tag">INNER JOIN</span><span class="sql-tag">LEFT JOIN</span>
            <span class="sql-tag">IS NULL</span><span class="sql-tag">CASE</span>
            <span class="sql-tag">CURDATE()</span><span class="sql-tag">ORDER BY</span>
            <span class="sql-tag">FIELD()</span>
        </div>
        <p class="muted">The first report uses six related tables. LEFT JOIN keeps requests visible even when no repair or bill exists yet.</p>
    </section>
</div>
<?php require 'includes/footer.php'; ?>
