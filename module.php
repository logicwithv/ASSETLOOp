
<?php
require 'config/db.php';
require 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$table = $_GET['table'] ?? 'customer';

if (!in_array($table, tables(), true)) {
    die("Invalid module selected.");
}

$columns = cols($conn, $table);
$primaryKey = pk($columns);
$foreignKeys = fks($conn, $table);
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $mode = $_POST['mode'] ?? '';
    
// PRODUCT VALIDATION
if ($table === 'product' && $mode !== 'delete') {

    $serial = trim($_POST['Serial_No'] ?? '');
    $brand = trim($_POST['Brand'] ?? '');
    $model = trim($_POST['Model_Name'] ?? '');
    $price = $_POST['Purchase_Price'] ?? '';

    if ($serial === '' || $brand === '' || $model === '') {
        die("Error: Serial number, Brand and Model are required.");
    }

    if (!is_numeric($price) || $price <= 0) {
        die("Error: Purchase price must be greater than zero.");
    }

    if ($mode === 'update') {
        $check = $conn->prepare(
            "SELECT Product_ID FROM product
             WHERE Serial_No = ? AND Product_ID != ?"
        );
        $check->bind_param("ss", $serial, $_POST['rid']);
    } else {
        $check = $conn->prepare(
            "SELECT Product_ID FROM product WHERE Serial_No = ?"
        );
        $check->bind_param("s", $serial);
    }

    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        die("Error: This serial number already exists.");
    }
}
    if ($table === 'customer' && $mode !== 'delete') {

    $phone = trim($_POST['Phone'] ?? '');
    $email = trim($_POST['Email'] ?? '');

    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        die("Error: Phone number must contain exactly 10 digits.");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Error: Please enter a valid email address.");
    }
}

    if ($mode === 'delete') {

        $stmt = $conn->prepare(
            "DELETE FROM `$table` WHERE `$primaryKey` = ?"
        );

        $stmt->bind_param("s", $_POST['rid']);

        if ($stmt->execute()) {
            $_SESSION['flash'] = "Record deleted successfully.";
            header("Location: module.php?table=$table");
            exit;
        }

        $error = "Delete failed: " . $stmt->error;

    } else {

        $data = [];

        foreach ($columns as $column) {
            $name = $column['Field'];

            if ($name === $primaryKey &&
                strpos($column['Extra'], 'auto_increment') !== false) {
                continue;
            }

            if ($mode === 'update' && $name === $primaryKey) {
                continue;
            }

            $value = $_POST[$name] ?? '';
            $data[$name] = ($value === '') ? null : $value;
        }

        if ($mode === 'update') {
            $data[$primaryKey] = $_POST['rid'];

            $sets = [];
            foreach (array_keys($data) as $name) {
                $sets[] = "`$name` = ?";
            }

            $sql = "UPDATE `$table` SET " .
                   implode(', ', $sets) .
                   " WHERE `$primaryKey` = ?";

        } else {

            $names = array_keys($data);
            $quotedNames = array_map(
                fn($name) => "`$name`",
                $names
            );

            $placeholders = array_fill(0, count($names), '?');

            $sql = "INSERT INTO `$table` (" .
                   implode(',', $quotedNames) .
                   ") VALUES (" .
                   implode(',', $placeholders) . ")";
        }

        
$stmt = $conn->prepare($sql);

if ($stmt) {
    $values = array_values($data);

    // UPDATE query needs one extra value for WHERE primary key
    if ($mode === 'update') {
        $values[] = $_POST['rid'];
    }

    $types = str_repeat('s', count($values));

    $stmt->bind_param($types, ...$values);

    if ($stmt->execute()) {
        $_SESSION['flash'] =
            ($mode === 'update')
            ? "Record updated successfully."
            : "Record added successfully.";

        header("Location: module.php?table=$table");
        exit;
    } else {
        $error = "MySQL rejected the operation: " . $stmt->error;
    }
} else {
    $error = "SQL prepare failed: " . $conn->error;
}


    }
}

$record = null;

if ($action === 'edit') {
    $stmt = $conn->prepare(
        "SELECT * FROM `$table` WHERE `$primaryKey` = ?"
    );

    $stmt->bind_param("s", $id);
    $stmt->execute();

    $record = $stmt->get_result()->fetch_assoc();

    if (!$record) {
        die("Record not found.");
    }
}

$pageTitle = label($table);
require 'includes/header.php';
?>

<div class="content">

<?php if ($error !== ''): ?>
    <div class="flash"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>

    <div class="panel">
        <div class="toolbar">
            <h2><?= $action === 'add' ? 'Add' : 'Edit' ?>
                <?= e(label($table)) ?></h2>

            <a class="btn gray"
               href="module.php?table=<?= e($table) ?>">Back</a>
        </div>

        <form method="post">

            <input type="hidden" name="mode"
                   value="<?= $action === 'add' ? 'insert' : 'update' ?>">

            <?php if ($action === 'edit'): ?>
                <input type="hidden" name="rid"
                       value="<?= e($id) ?>">
            <?php endif; ?>

            <div class="formgrid">

            <?php foreach ($columns as $column): ?>

                <?php
                $name = $column['Field'];

                if ($name === $primaryKey &&
                    strpos($column['Extra'], 'auto_increment') !== false) {
                    continue;
                }

                if ($action === 'edit' && $name === $primaryKey) {
                    continue;
                }

                $type = strtolower($column['Type']);
                $value = $record[$name] ?? '';
                $enumOptions = enums($type);
                ?>

                <div class="field">
                    <label><?= e(str_replace('_', ' ', $name)) ?></label>

                    <?php if (isset($foreignKeys[$name])): ?>

                        <?php
                        $fkTable = $foreignKeys[$name]['REFERENCED_TABLE_NAME'];
                        $fkColumn = $foreignKeys[$name]['REFERENCED_COLUMN_NAME'];
                        $displayColumn = $fkColumn;

                        foreach (cols($conn, $fkTable) as $refColumn) {
                            if (in_array($refColumn['Field'],
                                ['Name', 'Part_Name', 'Model_Name', 'Brand'], true)) {
                                $displayColumn = $refColumn['Field'];
                                break;
                            }
                        }

                        // Keep one-to-one child forms clean: only show parent records
                        // that do not already have a linked child record.
                        $eligibleWhere = '';
                        if ($table === 'repair' && $name === 'Request_ID') {
                            $eligibleWhere = " WHERE NOT EXISTS (
                                SELECT 1 FROM repair existing
                                WHERE existing.Request_ID = `$fkTable`.`$fkColumn`
                            )";
                        } elseif ($table === 'service_bill' && $name === 'Repair_ID') {
                            $eligibleWhere = " WHERE NOT EXISTS (
                                SELECT 1 FROM service_bill existing
                                WHERE existing.Repair_ID = `$fkTable`.`$fkColumn`
                            )";
                        } elseif ($table === 'resale_transaction' && $name === 'Listing_ID') {
                            $eligibleWhere = " WHERE `$fkTable`.`Status` = 'AVAILABLE'
                                AND NOT EXISTS (
                                    SELECT 1 FROM resale_transaction existing
                                    WHERE existing.Listing_ID = `$fkTable`.`$fkColumn`
                                )";
                        }

                        $options = $conn->query(
                            "SELECT `$fkTable`.`$fkColumn` AS k,
                                    `$fkTable`.`$displayColumn` AS v
                             FROM `$fkTable`" . $eligibleWhere .
                            " ORDER BY `$fkTable`.`$fkColumn` DESC"
                        );
                        ?>

                        <select name="<?= e($name) ?>">
                            <option value="">-- Select --</option>

                            <?php while ($option = $options->fetch_assoc()): ?>
                                <option value="<?= e($option['k']) ?>"
                                    <?= ((string)$value === (string)$option['k'])
                                        ? 'selected' : '' ?>>
                                    #<?= e($option['k']) ?> ·
                                    <?= e($option['v']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>

                    <?php elseif (!empty($enumOptions)): ?>

                        <select name="<?= e($name) ?>">
                            <option value="">-- Select --</option>

                            <?php foreach ($enumOptions as $option): ?>
                                <option value="<?= e($option) ?>"
                                    <?= ($value === $option) ? 'selected' : '' ?>>
                                    <?= e($option) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                    <?php elseif (str_contains($type, 'text')): ?>

                        <textarea name="<?= e($name) ?>"><?= e($value) ?></textarea>

                    <?php else: ?>

                      <?php
if ($table === 'customer' && $name === 'Phone') {
    $inputType = 'tel';
} elseif ($table === 'customer' && $name === 'Email') {
    $inputType = 'email';
} else {
    $inputType = str_contains($type, 'date')
        ? 'date'
        : ((str_contains($type, 'int') ||
            str_contains($type, 'decimal') ||
            str_contains($type, 'float'))
            ? 'number' : 'text');
}
?>

<input
    name="<?= e($name) ?>"
    type="<?= $inputType ?>"
    value="<?= e($value) ?>"
    <?= ($table === 'customer' && $name === 'Phone') ? 'pattern="[0-9]{10}" maxlength="10" minlength="10" inputmode="numeric" title="Enter exactly 10 digits"' : '' ?>
    <?= $column['Null'] === 'NO' ? 'required' : '' ?>
>  

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

            </div>

            <p>
                <button class="btn" type="submit">Save Record</button>
                <a class="btn gray"
                   href="module.php?table=<?= e($table) ?>">Cancel</a>
            </p>

        </form>
    </div>

<?php else: ?>

    <div class="panel">

        <div class="toolbar">
            <strong><?= e(label($table)) ?> Records</strong>

            <div>
                <input class="search" data-search
                       placeholder="Search records...">

                <a class="btn"
                   href="module.php?table=<?= e($table) ?>&action=add">
                    + Add Record
                </a>
            </div>
        </div>

        <?php
        $result = $conn->query(
            "SELECT * FROM `$table` ORDER BY `$primaryKey` DESC LIMIT 500"
        );
        ?>

        <?php if ($result && $result->num_rows > 0): ?>

            <div class="tablewrap">
                <table>
                    <thead>
                        <tr>
                            <?php foreach ($columns as $column): ?>
                                <th><?= e($column['Field']) ?></th>
                            <?php endforeach; ?>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>

                                <?php foreach ($columns as $column): ?>
                                    <td><?= e(mb_strimwidth(
                                        (string)$row[$column['Field']],
                                        0, 42, '...'
                                    )) ?></td>
                                <?php endforeach; ?>

                                <td class="actions">
                                    <a href="module.php?table=<?= e($table) ?>&action=edit&id=<?= e($row[$primaryKey]) ?>">
                                        Edit
                                    </a>

                                    <form method="post"
                                          onsubmit="return confirm('Delete this record?')">

                                        <input type="hidden" name="mode" value="delete">
                                        <input type="hidden" name="rid"
                                               value="<?= e($row[$primaryKey]) ?>">

                                        <button type="submit"
                                                style="border:0;background:none;color:#c44;cursor:pointer">
                                            Delete
                                        </button>
                                    </form>
                                </td>

                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty">No records found. Add your first record.</div>

        <?php endif; ?>

    </div>

<?php endif; ?>

</div>

<?php require 'includes/footer.php'; ?>
