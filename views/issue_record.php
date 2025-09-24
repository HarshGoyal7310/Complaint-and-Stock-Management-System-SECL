<?php
include '../db/db.php';

// Get all departments for filter dropdown
$dept_stmt = $pdo->query("SELECT DISTINCT transfer_to_dept FROM transfer ORDER BY transfer_to_dept");
$departments = $dept_stmt->fetchAll(PDO::FETCH_COLUMN);

// Export to Excel if requested (with department filter)
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $dept_filter = isset($_GET['dept']) ? trim($_GET['dept']) : '';
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="issue_status.xls"');
    echo "<table border='1'>";
    echo "<tr><th>Sr. No.</th><th>Item Name</th><th>Date Issued</th><th>To Person</th><th>To Department</th><th>Quantity</th></tr>";
    $query = "SELECT t.transfer_id, s.name, t.date_of_transfer, t.transfer_to_person, t.transfer_to_dept, t.quantity FROM transfer t JOIN stock s ON t.stock_id = s.id";
    $params = [];
    if ($dept_filter !== '') {
        $query .= " WHERE t.transfer_to_dept = ?";
        $params[] = $dept_filter;
    }
    $query .= " ORDER BY t.transfer_id DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $serial = 1;
    foreach ($records as $row) {
        echo "<tr>";
        echo "<td>" . $serial++ . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['date_of_transfer']) . "</td>";
        echo "<td>" . htmlspecialchars($row['transfer_to_person']) . "</td>";
        echo "<td>" . htmlspecialchars($row['transfer_to_dept']) . "</td>";
        echo "<td>" . htmlspecialchars($row['quantity']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    exit;
}

// Fetch latest issued items from transfer table, joining with stock for item name
$stmt = $pdo->query("SELECT t.transfer_id, s.name, t.date_of_transfer, t.transfer_to_person, t.transfer_to_dept, t.quantity FROM transfer t JOIN stock s ON t.stock_id = s.id ORDER BY t.transfer_id DESC");
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Issue Status</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #fff;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 900px;
            margin: 40px auto;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 8px 0 rgba(33,118,193,0.08);
            border: 1.5px solid #2176c1;
            padding: 36px 32px 24px 32px;
        }
        h2 {
            text-align: center;
            font-size: 2.2em;
            font-weight: 700;
            margin-bottom: 32px;
            letter-spacing: 1px;
            color: #2176c1;
            background: none;
            border-radius: 10px;
            padding: 0 0 18px 0;
            box-shadow: none;
        }
        .table-scroll {
            max-height: 400px;
            overflow-y: auto;
            overflow-x: auto;
            border-radius: 10px;
            box-shadow: 0 2px 8px 0 rgba(33,118,193,0.08);
            background: #f6faff;
        }
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 18px;
            background: transparent;
            border-radius: 10px;
            overflow: visible;
        }
        th {
            background: #f6faff;
            color: #2176c1;
            font-weight: 700;
            padding: 16px 12px;
            border: none;
            font-size: 1.13em;
            letter-spacing: 0.5px;
            text-align: center;
        }
        td {
            padding: 14px 12px;
            border-bottom: none;
            color: #183153;
            font-size: 1.08em;
            background: transparent;
            text-align: center;
        }
        tr.data-row {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px 0 rgba(33,118,193,0.07);
            border: 1.5px solid #b5d3f2;
            transition: box-shadow 0.2s, border-color 0.2s;
        }
        tr.data-row:hover {
            box-shadow: 0 8px 24px 0 rgba(33,118,193,0.13);
            border-color: #2176c1;
        }
        tr.data-row td {
            background: transparent;
            border-bottom: none;
        }
        .back {
            text-align: center;
            margin-top: 18px;
        }
        .back a {
            text-decoration: none;
            color: #2176c1;
            font-weight: 600;
            font-size: 1.1em;
            transition: color 0.2s;
        }
        .back a:hover {
            color: #1565c0;
        }
    </style>
</head>
<body>

<div class="container" style="position: relative; z-index: 1;">
    <h2>Issue Status</h2>
        <form method="get" style="display:flex;justify-content:flex-end;align-items:center;margin-bottom:18px;gap:12px;">
            <label for="dept" style="font-weight:600;color:#2176c1;">Department:</label>
            <select name="dept" id="dept" style="padding:8px 12px;border-radius:6px;border:1.5px solid #b5d3f2;font-size:1em;background:#fff;color:#183153;">
                <option value="">All</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= htmlspecialchars($dept) ?>" <?= (isset($_GET['dept']) && $_GET['dept'] === $dept) ? 'selected' : '' ?>><?= htmlspecialchars($dept) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" style="background:#2176c1;color:#fff;padding:10px 22px;border-radius:8px;border:none;font-weight:600;font-size:1.08em;box-shadow:0 2px 8px rgba(33,118,193,0.10);transition:background 0.2s;cursor:pointer;">Filter</button>
            <a href="?export=excel<?= isset($_GET['dept']) && $_GET['dept'] !== '' ? '&dept=' . urlencode($_GET['dept']) : '' ?>" style="background:#2176c1;color:#fff;padding:10px 22px;border-radius:8px;text-decoration:none;font-weight:600;font-size:1.08em;box-shadow:0 2px 8px rgba(33,118,193,0.10);transition:background 0.2s;margin-left:8px;">Export to Excel</a>
        </form>
    <div class="table-scroll">
    <table>
        <tr>
            <th>Sr. No.</th>
            <th>Item Name</th>
            <th>Date Issued</th>
            <th>To Person</th>
            <th>To Department</th>
            <th>Quantity</th>
        </tr>
        <?php $serial = 1; foreach ($records as $row): ?>
        <tr class="data-row">
            <td><?= $serial++ ?></td>
            <td><?= $row['name'] ?></td>
            <td><?= $row['date_of_transfer'] ?></td>
            <td><?= $row['transfer_to_person'] ?></td>
            <td><?= $row['transfer_to_dept'] ?></td>
            <td><?= $row['quantity'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    </div>
    <div class="back">
        <a href="stock.php">← Back to Dashboard</a>
    </div>
</div>
</body>
</html>