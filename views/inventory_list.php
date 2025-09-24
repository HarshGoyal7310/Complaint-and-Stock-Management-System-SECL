<?php
include '../db/db.php';


$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Count total items for pagination
if ($search !== '') {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM stock WHERE name LIKE ? OR department LIKE ?");
    $countStmt->execute(['%' . $search . '%', '%' . $search . '%']);
    $totalItems = $countStmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT * FROM stock WHERE name LIKE ? OR department LIKE ? ORDER BY id DESC LIMIT $perPage OFFSET $offset");
    $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $totalItems = $pdo->query("SELECT COUNT(*) FROM stock")->fetchColumn();
    $stmt = $pdo->prepare("SELECT * FROM stock ORDER BY id DESC LIMIT $perPage OFFSET $offset");
    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$totalPages = max(1, ceil($totalItems / $perPage));
?>

<!DOCTYPE html>
<html>
<head>
    <title>Inventory Records</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #fff;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 1100px;
            margin: 40px auto;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 8px rgba(33,118,193,0.08);
            border: 1.5px solid #b5d3f2;
            padding: 36px 32px 24px 32px;
        }
        h2 {
            text-align: center;
            color: #2176c1;
            font-size: 2.2em;
            font-weight: 700;
            margin-bottom: 32px;
            letter-spacing: 1px;
        }
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 18px;
            background: transparent;
            border-radius: 10px;
            overflow: visible;
            box-shadow: none;
        }
        th {
            background: #f6faff;
            color: #2176c1;
            font-weight: 700;
            padding: 16px 12px;
            border: none;
            font-size: 1.13em;
            letter-spacing: 0.5px;
        }
        td {
            padding: 14px 12px;
            border-bottom: none;
            color: #183153;
            font-size: 1.08em;
            background: transparent;
        }
        tr:last-child td {
            border-bottom: none;
        }
        tr.data-row {
            background: #f6faff;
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
<div class="container">
    <h2>Inventory Stock Status</h2>
    <form method="get" style="display:flex; justify-content: flex-end; margin-bottom:24px; gap:6px;">
        <input type="text" name="search" placeholder="Search by name or department" value="<?= htmlspecialchars($search ?? '') ?>" style="width:200px;padding:7px 10px;border:1.2px solid #e0eafc;border-radius:6px;font-size:0.98em;">
        <button type="submit" style="padding:7px 14px;background:#1d70b8;color:#fff;border:none;border-radius:6px;font-size:0.98em;cursor:pointer;">Search</button>
    </form>
    <table>
        <tr>
            <!-- <th>ID</th> -->
            <th>Name</th>
            <th>Department</th>
            <th>Date</th>
            <th>Quantity</th>
            <th>Price/Unit</th>
            <th>Total (₹)</th>
        </tr>
        <?php foreach ($items as $row): ?>
        <tr class="data-row">
            <!-- <td><?= $row['id'] ?></td> -->
            <td><?= $row['name'] ?></td>
            <td><?= $row['department'] ?></td>
            <td><?php 
                $date = $row['date'];
                if ($date && $date !== '0000-00-00') {
                    $dt = DateTime::createFromFormat('Y-m-d', $date);
                    echo $dt ? $dt->format('d-m-Y') : htmlspecialchars($date);
                } else {
                    echo '-';
                }
            ?></td>
            <td><?= $row['quantity'] ?></td>
            <td><?= $row['ppu'] ?></td>
            <td>
                <?php
                    $total = is_numeric($row['quantity']) && is_numeric($row['ppu'])
                        ? $row['quantity'] * $row['ppu']
                        : 0;
                    echo '₹' . number_format($total, 2);
                ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <!-- Pagination Controls -->
    <div style="display: flex; justify-content: center; align-items: center; margin: 24px 0 0 0; gap: 10px;">
        <?php if ($page > 1): ?>
            <a href="?search=<?= urlencode($search) ?>&page=<?= $page - 1 ?>" style="padding: 7px 14px; background: #1d70b8; color: #fff; border-radius: 6px; text-decoration: none; font-weight: 500;">&laquo; Prev</a>
        <?php endif; ?>
        <span style="font-size: 1.1em; color: #1d3557; font-weight: 500;">Page <?= $page ?> of <?= $totalPages ?></span>
        <?php if ($page < $totalPages): ?>
            <a href="?search=<?= urlencode($search) ?>&page=<?= $page + 1 ?>" style="padding: 7px 14px; background: #1d70b8; color: #fff; border-radius: 6px; text-decoration: none; font-weight: 500;">Next &raquo;</a>
        <?php endif; ?>
    </div>
    <div class="back">
        <a href="stock.php">← Back to Dashboard</a>
    </div>
</div>
</body>
</html>