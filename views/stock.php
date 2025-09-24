<?php
include '../db/db.php';

// Total unique items
$stmt = $pdo->query("SELECT COUNT(DISTINCT name) AS total_items FROM stock");
$total_items = $stmt->fetch()['total_items'];

// Total inventory value
$stmt = $pdo->query("SELECT SUM(expense) AS total_value FROM stock");
$total_value = $stmt->fetch()['total_value'] ?? 0;



// Recent entries (show all)
$stmt = $pdo->query("SELECT * FROM stock ORDER BY id DESC");
$recent = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            background: #fff;
            min-height: 100vh;
        }
        .navbar {
            background: #2176c1;
            padding: 18px 0 18px 0;
            color: #fff;
            display: flex;
            justify-content: space-between;
            box-shadow: 0 2px 12px 0 rgba(33,118,193,0.10);
            border-bottom-left-radius: 0;
            border-bottom-right-radius: 0;
            font-size: 1.13em;
        }
        .navbar a {
            color: #fff;
            margin: 0 18px;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.08em;
            letter-spacing: 0.5px;
            transition: color 0.2s;
        }
        .navbar a:hover {
            color: #ffd700;
            text-shadow: 0 1px 6px #1565c0;
        }
        .stats {
            display: flex;
            justify-content: center;
            gap: 40px;
            margin: 48px 0 48px 0;
            flex-wrap: wrap;
        }
        .box {
            background: #f6faff;
            padding: 32px 24px 24px 24px;
            min-width: 260px;
            max-width: 320px;
            border-radius: 14px;
            text-align: center;
            box-shadow: 0 2px 8px 0 rgba(33,118,193,0.08);
            transition: box-shadow 0.3s, transform 0.3s;
            border: 1.5px solid #b5d3f2;
            margin-bottom: 18px;
        }
        .box:hover {
            box-shadow: 0 8px 32px 0 rgba(33,118,193,0.13);
            transform: translateY(-4px) scale(1.03);
            border-color: #2176c1;
        }
        .box h3 {
            margin: 0 0 10px 0;
            color: #2176c1;
            font-size: 2.4em;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .box p {
            margin: 0;
            color: #2176c1;
            font-size: 1.13em;
            font-weight: 600;
        }
        @media (max-width: 900px) {
            .stats {
                flex-direction: column;
                align-items: center;
                gap: 24px;
            }
        }
        h2 {
            text-align: center;
            color: #183153;
            font-size: 2.2em;
            font-weight: 700;
            margin-top: 40px;
            letter-spacing: 1px;
        }
        .activity-scroll {
            width:96%;
            max-width:1200px;
            margin:0 auto 40px auto;
            overflow-x:auto;
            overflow-y:auto;
            max-height:480px;
            border-radius:14px;
            box-shadow:0 2px 8px rgba(33,118,193,0.08);
            background: #fff;
            border: 1.5px solid #b5d3f2;
            scrollbar-width: thin;
            scrollbar-color: #2176c1 #f7fafd;
        }
        .activity-scroll::-webkit-scrollbar {
            height: 8px;
            width: 8px;
            background: #f7fafd;
            border-radius: 8px;
        }
        .activity-scroll::-webkit-scrollbar-thumb {
            background: #2176c1;
            border-radius: 8px;
        }
        table {
            width: 100%;
            margin: 0;
            border-collapse: separate;
            border-spacing: 0 18px;
            background: transparent;
            border-radius: 10px;
            box-shadow: none;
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
        }
        td {
            padding: 14px 12px;
            border-bottom: none;
            color: #183153;
            font-size: 1.08em;
            background: transparent;
            transition: background 0.18s;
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
        td.Equipment-name,
        td.Department,
        td.Date,
        td.Quantity,
        td.PriceUnit,
        td.Total {
            text-align: center;
        }
        tr:last-child td {
            border-bottom: none;
        }
    </style>
</head>
<body>

<div class="navbar">
    <div><strong>Stock Management Dashboard</strong></div>
    <div>
        <a href="stock.php">Home</a>
        <a href="inventory_list.php">Item Status</a>
        <a href="add_inventory.php">Add Inventory</a>
         <a href="issue_item.php">Issue Item</a>
         <a href="issue_record.php">Issue Status</a>
         <a href="admin_dashboard.php">Approve Users</a>
         <a href="logout.php">Logout</a>
    </div>
</div>

<div class="stats">
    <div class="box">
        <h3><?php echo $total_items; ?></h3>
        <p>Total Items</p>
    </div>
    <div class="box">
        <h3>₹<?php echo number_format($total_value); ?></h3>
        <p>Total Inventory Value</p>
    </div>

    <div class="box">
        <h3><?php echo count($recent); ?></h3>
        <p>Recent Entries</p>
    </div>
</div>

<h2 style="margin-bottom:32px;">Recent Activity</h2>
<div class="activity-scroll">
    <table>
        <tr>
            <th>Equipment Name</th>
            <th>Department</th>
            <th>Date</th>
            <th>Quantity</th>
            <th>Price/Unit</th>
            <th>Total</th>
        </tr>
        <?php foreach ($recent as $item): ?>
        <tr class="data-row">
            <td class="Equipment-name"><?php echo $item['name']; ?></td>
            <td class="Department"><?php echo $item['department']; ?></td>
            <td class="Date"><?php 
                $date = $item['date'];
                if ($date && $date !== '0000-00-00') {
                    $dt = DateTime::createFromFormat('Y-m-d', $date);
                    echo $dt ? $dt->format('d-m-Y') : htmlspecialchars($date);
                } else {
                    echo '-';
                }
            ?></td>
            <td class="Quantity"><?php echo $item['quantity']; ?></td>
            <td class="PriceUnit"><?php echo $item['ppu']; ?></td>
            <td class="Total">
                <?php
                    $total = is_numeric($item['quantity']) && is_numeric($item['ppu'])
                        ? $item['quantity'] * $item['ppu']
                        : 0;
                    echo '₹' . number_format($total, 2);
                ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

</body>
</html>