<?php
include '../db/db.php';



$msg = '';
$departments = [];
$items = [];
// Fetch department names from the department table
$dept_stmt = $pdo->query("SELECT dept_name FROM department");
if ($dept_stmt) {
    $departments = $dept_stmt->fetchAll(PDO::FETCH_COLUMN);
}
// Fetch item names from the item master table for the item dropdown
$item_stmt = $pdo->query("SELECT item_desc FROM item ORDER BY item_desc ASC");
if ($item_stmt) {
    $items = $item_stmt->fetchAll(PDO::FETCH_COLUMN);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $department = $_POST['department'];
    $date = $_POST['date'];
    $quantity = $_POST['quantity'];
    $ppu = $_POST['ppu'];
    $expense = $_POST['expense'];

    $stmt = $pdo->prepare("INSERT INTO stock (name, department, date, quantity, ppu, expense)
                           VALUES (?, ?, ?, ?, ?, ?)");
    $success = $stmt->execute([$name, $department, $date, $quantity, $ppu, $expense]);

    if ($success) {
        $msg = "Inventory item added successfully!";
    } else {
        $msg = "Failed to add item.";
    }
}


?>

<!DOCTYPE html>
<html>
<head>
    <title>Add New Inventory</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            background: #fff;
        }
        .navbar {
            background: #2176c1;
            padding: 18px 0 18px 0;
            color: #fff;
            display: flex;
            align-items: center;
            flex-direction: row;
            gap: 32px;
            box-shadow: 0 2px 12px 0 rgba(33,118,193,0.10);
            border-bottom-left-radius: 0;
            border-bottom-right-radius: 0;
            white-space: nowrap;
        }
        .navbar strong {
            font-size: 1.25em;
            font-weight: 700;
            margin-right: 32px;
        }
        .navbar a {
            color: #fff;
            margin: 0 18px;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.08em;
            letter-spacing: 0.5px;
            transition: color 0.2s;
            display: inline-block;
        }
        .navbar a:hover {
            color: #ffd700;
        }
        .container {
            background: #f6faff;
            max-width: 520px;
            margin: 40px auto 0 auto;
            padding: 36px 32px 28px 32px;
            border-radius: 14px;
            box-shadow: 0 2px 8px 0 rgba(33,118,193,0.08);
            border: 1.5px solid #b5d3f2;
        }
        h2 {
            text-align: center;
            color: #2176c1;
            font-size: 2em;
            font-weight: 700;
            margin-bottom: 24px;
            letter-spacing: 1px;
        }
        input[type="text"], input[type="number"], input[type="date"], select {
            width: 100%;
            padding: 12px;
            margin: 8px 0 18px 0;
            border: 1.5px solid #b5d3f2;
            border-radius: 8px;
            font-size: 1.08em;
            background: #f6faff;
            transition: border 0.2s, box-shadow 0.2s;
        }
        input[type="text"]:focus, input[type="number"]:focus, input[type="date"]:focus, select:focus {
            border: 1.5px solid #2176c1;
            outline: none;
            box-shadow: 0 0 0 2px #b5d3f2;
        }
        label {
            font-weight: 600;
            color: #2176c1;
            margin-bottom: 4px;
            display: block;
        }
        button {
            background: #2176c1;
            color: white;
            padding: 14px 0;
            border: none;
            cursor: pointer;
            width: 100%;
            font-size: 1.13em;
            font-weight: bold;
            border-radius: 8px;
            margin-top: 8px;
            transition: background 0.2s, box-shadow 0.2s;
            box-shadow: 0 2px 8px 0 rgba(33,118,193,0.10);
        }
        button:hover {
            background: #1565c0;
            box-shadow: 0 4px 16px 0 rgba(33,118,193,0.13);
        }
        .msg {
            text-align: center;
            padding: 10px;
            color: #2176c1;
            font-weight: 600;
            background: #f6faff;
            border-radius: 8px;
            margin-bottom: 18px;
        }
        .back {
            text-align: center;
            margin-top: 18px;
        }
        .back a {
            color: #2176c1;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.08em;
            transition: color 0.2s;
        }
        .back a:hover {
            color: #1565c0;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Add New Inventory</h2>

    <?php if ($msg): ?>
        <div class="msg"><?php echo $msg; ?></div>
    <?php endif; ?>

    <form method="post">
        <label>Item Name</label>
        <select name="name" required>
            <option value="">Select item</option>
              <?php foreach ($items as $item): ?>
              <option value="<?php echo htmlspecialchars($item); ?>"><?php echo htmlspecialchars($item); ?></option>
            <?php endforeach; ?>
        </select>
        <label>Department</label>
        <select name="department" required>
            <option value="">Select department</option>
            <?php foreach ($departments as $dept): ?>
                <option value="<?php echo htmlspecialchars($dept); ?>"><?php echo htmlspecialchars($dept); ?></option>
            <?php endforeach; ?>
        </select>
         

        <label>Date</label>
        <input type="hidden" name="date" id="date" required>
        <input type="text" id="date_display" readonly placeholder="dd/mm/yyyy">

        <label>Quantity</label>
        <input type="number" name="quantity" min="0" max="2000" step="1" inputmode="numeric" pattern="\\d+" required oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 4); if(this.value > 2000) this.value = 2000; if(this.value < 0) this.value = 0;">
       

        <label>Price per Unit (₹)</label>
        <input type="number" step="0.01" name="ppu" id="ppu" required oninput="this.value = this.value.replace(/[^0-9.]/g, '');">

        <label>Total Expenses (₹)</label>
        <input type="number" step="0.01" name="expense" id="expense" readonly required>

        <button type="submit">Add Item</button>
        <script>
        // Date input: only show dd/mm/yyyy in text field, keep hidden input for form
        const dateInput = document.getElementById('date');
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
            updateExpense();
        });

        // Auto-calculate total expenses and validate quantity
        const qtyInput = document.querySelector('input[name="quantity"]');
        const ppuInput = document.getElementById('ppu');
        const expenseInput = document.getElementById('expense');
        function updateExpense() {
            let qty = parseInt(qtyInput.value) || 0;
            if (qty < 0) qty = 0;
            if (qty > 2000) qty = 2000;
            qtyInput.value = qty;
            const ppu = parseFloat(ppuInput.value) || 0;
            expenseInput.value = (qty * ppu).toFixed(2);
        }
        qtyInput.addEventListener('input', function() {
            // Remove non-digit characters and prevent negative/decimal
            this.value = this.value.replace(/[^0-9]/g, '');
            updateExpense();
        });
        ppuInput.addEventListener('input', function() {
            // Prevent operator and non-numeric characters
            this.value = this.value.replace(/[^0-9.]/g, '');
            updateExpense();
        });
        </script>
    </form>

    <div class="back">
        <a href="stock.php">← Back to Dashboard</a>
    </div>
</div>

</body>
</html>