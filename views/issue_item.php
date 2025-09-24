<?php
include '../db/db.php';


$msg = "";
$departments = [];
// Fetch department names from the department table
$dept_stmt = $pdo->query("SELECT dept_name FROM department");
if ($dept_stmt) {
    $departments = $dept_stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Fetch all stock items
$items = $pdo->query("SELECT id, name, quantity FROM stock")->fetchAll(PDO::FETCH_ASSOC);

// On Form Submit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $stock_id = $_POST['stock_id'];
    $qty = $_POST['quantity'];
    $to_dept = $_POST['to_dept'];
    $to_person = $_POST['to_person'];
    $date = $_POST['date_of_transfer'];

    // Get current item data
    $stmt = $pdo->prepare("SELECT quantity, department FROM stock WHERE id = ?");
    $stmt->execute([$stock_id]);
    $stock = $stmt->fetch();

    if (!$stock) {
    $msg = "Invalid stock item selected.";
} elseif ($qty > $stock['quantity']) {
    $msg = "Insufficient stock. Only " . $stock['quantity'] . " available.";
} else {
    // Insert into transfer table
    $insert = $pdo->prepare("INSERT INTO transfer (stock_id, quantity, date_of_transfer, transfer_from_dept, transfer_to_dept, transfer_to_person)
                             VALUES (?, ?, ?, ?, ?, ?)");
    $insert->execute([$stock_id, $qty, $date, $stock['department'], $to_dept, $to_person]);

    // Reduce stock quantity
    $update = $pdo->prepare("UPDATE stock SET quantity = quantity - ? WHERE id = ?");
    $update->execute([$qty, $stock_id]);

    // Redirect to home/dashboard after successful issue
    header("Location: stock.php");
    exit;
}
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Issue Stock Item</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #fff;
            margin: 0;
            padding: 0;
        }
        .container {
            background: #eaf2fb;
            max-width: 520px;
            margin: 48px auto;
            padding: 38px 32px 28px 32px;
            border-radius: 14px;
            box-shadow: 0 2px 8px 0 rgba(33,118,193,0.08);
            border: 1.5px solid #2176c1;
        }
        h2 {
            text-align: center;
            color: #2176c1;
            font-size: 2em;
            font-weight: 700;
            margin-bottom: 28px;
            letter-spacing: 1px;
        }
        label {
            font-weight: 600;
            color: #2176c1;
            margin-bottom: 6px;
            display: block;
        }
        select, input[type="text"], input[type="number"], input[type="date"] {
            width: 100%;
            padding: 12px;
            margin: 8px 0 18px 0;
            border: 1.5px solid #2176c1;
            border-radius: 8px;
            background: #fff;
            font-size: 1.08em;
            transition: border 0.2s, box-shadow 0.2s;
        }
        select:focus, input:focus {
            border-color: #2176c1;
            outline: none;
            box-shadow: 0 0 0 2px #eaf2fb;
        }
        button {
            background: #2176c1;
            color: #fff;
            padding: 14px 0;
            border: none;
            cursor: pointer;
            width: 100%;
            font-size: 1.13em;
            font-weight: 600;
            border-radius: 8px;
            box-shadow: 0 2px 8px 0 rgba(33,118,193,0.10);
            transition: background 0.2s, box-shadow 0.2s;
        }
        button:hover {
            background: #1565c0;
            box-shadow: 0 4px 16px 0 rgba(33,118,193,0.13);
        }
        .msg {
            text-align: center;
            color: #2176c1;
            font-size: 1.08em;
            padding-bottom: 10px;
        }
        .back {
            text-align: center;
            margin-top: 18px;
        }
        .back a {
            color: #2176c1;
            text-decoration: none;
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
    <h2>Issue Inventory Item</h2>

    <?php if ($msg): ?>
        <div class="msg"><?php echo $msg; ?></div>
    <?php endif; ?>

    <form method="post">
        <label>Item Name</label>
        <select name="stock_id" required>
            <option value="">Select item</option>
            <?php foreach ($items as $item): ?>
                <option value="<?php echo $item['id']; ?>">
                    <?php echo $item['name'] . " (Available: " . $item['quantity'] . ")"; ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Quantity</label>
        <input type="number" name="quantity" min="1" max="1000" required oninput="this.value = this.value.replace(/[^0-9]/g, ''); if(this.value !== '' && this.value < 1) this.value = 1; if(this.value > 1000) this.value = 1000;">

        <label>Date</label>
        <input type="hidden" name="date_of_transfer" id="date_of_transfer" required>
        <input type="text" id="date_display" readonly placeholder="dd/mm/yyyy">
        
     

        <label>Department</label>
        <select name="to_dept" required>
            <option value="">Select department</option>
            <?php foreach ($departments as $dept): ?>
                <option value="<?php echo htmlspecialchars($dept); ?>"><?php echo htmlspecialchars($dept); ?></option>
            <?php endforeach; ?>
        </select>

        <label>Person</label>
        <input type="text" name="to_person" id="to_person" maxlength="17" pattern="[A-Z]{1,17}" required style="text-transform:uppercase;" title="Only capital letters, max 17 characters">

        <button type="submit">Issue Item</button>
    </form>

    <div class="back">
        <a href="stock.php">← Back to Dashboard</a>
    </div>
</div>

</body>
<script>
// Prevent operator and non-numeric characters in Quantity to Issue
const qtyIssueInput = document.querySelector('input[name="quantity"]');
qtyIssueInput.addEventListener('input', function() {
    this.value = this.value.replace(/[^0-9]/g, '');
    if (this.value !== '' && parseInt(this.value) < 1) this.value = 1;
    if (this.value !== '' && parseInt(this.value) > 1000) this.value = 1000;
});

// Person: Only capital letters, max 10 chars, force uppercase on input
const toPersonInput = document.getElementById('to_person');
toPersonInput.addEventListener('input', function() {
    this.value = this.value.toUpperCase().replace(/[^A-Z]/g, '').slice(0, 17);
});

// Date: show dd/mm/yyyy, keep hidden input for form, set to system date
const dateInput = document.getElementById('date_of_transfer');
const dateDisplay = document.getElementById('date_display');
function setSystemDate() {
    const today = new Date();
    const yyyy = today.getFullYear();
    const mm = String(today.getMonth() + 1).padStart(2, '0');
    const dd = String(today.getDate()).padStart(2, '0');
    dateInput.value = `${yyyy}-${mm}-${dd}`;
    dateDisplay.value = `${dd}/${mm}/${yyyy}`;
}
window.addEventListener('DOMContentLoaded', function() {
    setSystemDate();
});
</script>
</html>