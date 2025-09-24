<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
        isset($_SERVER['CONTENT_TYPE']) &&
        strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {

        $input = json_decode(file_get_contents('php://input'), true);

        if ($input['action'] === 'issue_equipment') {
            require_once '../db/db.php';
            $item = $input['item'];
            $quantity = (int)$input['quantity'];
            $issueTo = trim($input['issueTo']);
            $toperson = trim($input['toperson'] ?? '');

            $stmt = $pdo->prepare("SELECT * FROM stock WHERE name = ? AND quantity > 0 ORDER BY id ASC");
            $stmt->execute([$item]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $remaining = $quantity;
            $date_of_transfer = date('Y-m-d H:i:s');
            $transfer_to_person = $toperson;
            $transfer_to_dept = $issueTo;

            foreach ($rows as $row) {
                if ($remaining <= 0) break;
                $deduct = min($row['quantity'], $remaining);

                // Make sure 'id' exists in $row
                if (!isset($row['id'])) {
                    echo json_encode(['success' => false, 'message' => 'Stock table missing id column.']);
                    exit;
                }

                // Deduct from stock
                $pdo->prepare("UPDATE stock SET quantity = quantity - ?, issue_to = ? WHERE id = ?")
                    ->execute([$deduct, $transfer_to_person, $row['id']]);

                // Log the transfer in the transfer table
                $pdo->prepare("INSERT INTO transfer 
                    (stock_id, quantity, date_of_transfer, transfer_from_dept, transfer_to_dept, transfer_to_person)
                    VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([
                        $row['id'],
                        $deduct,
                        $date_of_transfer,
                        $row['department'],
                        $transfer_to_dept,
                        $transfer_to_person
                    ]);

                $remaining -= $deduct;
            }
            echo json_encode(['success' => true]);
            exit;
        }
    }
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Inventory Management</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #e3f2fd 0%, #f5f5f5 100%);
            min-height: 100vh;
        }

        /* Header Navigation */
        .header-nav {
            background: linear-gradient(135deg, #1d70b8 0%, #005499 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .nav-container {
            display: flex;
            justify-content: center;
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .nav-item {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .nav-item:hover {
            background-color: rgba(255,255,255,0.1);
        }

        .nav-item.active {
            background-color: rgba(255,255,255,0.2);
        }

        /* Main Content */
        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .page-title {
            text-align: center;
            margin-bottom: 2rem;
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
            margin-top: -3px;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 40px;
        }

        .btn {
            background: linear-gradient(135deg, #1d70b8 0%, #005499 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            background: #1565c0;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(25,118,210,0.3);
        }

        .btn.active {
            padding: 0.75rem 1.5rem;
            cursor: pointer;
            background: linear-gradient(135deg, #1d70b8 0%, #005499 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);        }

        /* Card Container */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            overflow: hidden;
            margin: 20px 0;
        }

        .card-header {
            background: #f8f9fa;
            padding: 25px 30px;
            border-bottom: 1px solid #e9ecef;
        }

        .card-title {
            color: #37474f;
            font-size: 1.4rem;
            font-weight: 600;
            margin: 0;
        }

        .card-body {
            padding: 30px;
        }

        /* Items List */
        .items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }

        .item-card {
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .item-card:hover {
            border-color: #1976d2;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(25,118,210,0.15);
        }

        .item-info {
            flex: 1;
        }

        .item-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: #37474f;
            margin-bottom: 8px;
            text-transform: capitalize;
        }

        .item-stats {
            color: #757575;
            font-size: 0.9rem;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .stat-label {
            font-weight: 500;
        }

        .issue-btn {
            background: #4caf50;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .issue-btn:hover {
            background: #45a049;
            transform: scale(1.05);
        }

        .issue-btn:active {
            transform: scale(0.95);
        }

        /* Summary Stats */
        .summary-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #e0e0e0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .stat-card h3 {
            color: #616161;
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-card .value {
            color: #1976d2;
            font-size: 1.8rem;
            font-weight: bold;
        }

        /* Loading State */
        .loading {
            text-align: center;
            padding: 40px;
            color: #757575;
        }

        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #1976d2;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-right: 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 10px;
                text-align: center;
            }

            .action-buttons {
                flex-direction: column;
                align-items: center;

            }

            .items-grid {
                grid-template-columns: 1fr;
            }

            .item-card {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .item-stats {
                justify-content: center;
            }

            .summary-stats {
                grid-template-columns: 1fr;
            }

            .page-title {
                font-size: 2rem;
            }
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e0e0e0;
        }

        .modal-title {
            color: #37474f;
            font-size: 1.3rem;
            font-weight: 600;
            margin: 0;
        }

        .close {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            line-height: 1;
        }

        .close:hover {
            color: #333;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            color: #37474f;
            font-weight: 500;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            background: white;
            transition: border-color 0.3s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: #1976d2;
        }

        .modal-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 25px;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .footer {
            background: #2c3e50;
            color: white;
            text-align: center;
            padding: 1rem;
            margin-top: 2rem;
        }

    </style>
</head>
<body>
    <!-- Header Navigation -->
    <nav class="header-nav">
        <div class="nav-container">
            <a href="/views/stock.php" class="nav-item">HOME</a>
            <a href="/views/records.php" class="nav-item">RECORDS</a>
            <a href="/views/logout.php" class="nav-item">LOGOUT</a>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <h1 class="page-title">Stocks Management</h1>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="/views/stock.php"><button class="btn active" onclick="showInventoryView()">Add To Inventory</button></a>
            <button class="btn active" onclick="showInventoryView()">Inventory</button>

        </div>

        <!-- Summary Statistics -->
        <div class="summary-stats">
            <div class="stat-card">
                <h3>Total Items Types</h3>
                <div class="value" id="totalItemTypes">0</div>
            </div>
            <div class="stat-card">
                <h3>Total Stock Quantity</h3>
                <div class="value" id="totalStockQuantity">0</div>
            </div>
            <div class="stat-card">
                <h3>Total Stock Value</h3>
                <div class="value" id="totalStockValue">$0</div>
            </div>
            <div class="stat-card">
                <h3>Available Vendors</h3>
                <div class="value" id="totalVendors">0</div>
            </div>
        </div>

        <!-- Equipment Inventory List -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Equipment Inventory</h2>
            </div>
            <div class="card-body">
                <div id="itemsList" class="items-grid">
                    <div class="loading">
                        <div class="spinner"></div>
                        Loading inventory items...
                    </div>
                </div>
            </div>
        </div>
    </div>

        <div class="footer">
        <p>&copy; 2025 Stocks Management System. All rights reserved.</p>
    </div>

    <!-- Issue Modal -->
    <div id="issueModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">Issue Equipment</h3>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label" for="issueQuantity">Quantity to Issue</label>
                    <input type="number" id="issueQuantity" class="form-input" placeholder="Enter quantity" min="1">
                </div>
                <div class="form-group">
                    <label class="form-label" for="issueTo">Issue To (Department)</label>
                    <input type="text" id="issueTo" class="form-input" placeholder="Enter department name">
                </div>

                <div class="form-group">
                    <label class="form-label" for="toperson">Issue To (Person)</label>
                    <input type="text" id="toperson" class="form-input" placeholder="Enter person name">
                </div>
                
                <!-- <div class="form-group">
                    <label class="form-label" for="issueNotes">Notes (Optional)</label>
                    <input type="text" id="issueNotes" class="form-input" placeholder="Additional notes">
                </div> -->
            </div>
            <div class="modal-actions">
                <button class="btn-secondary" onclick="closeModal()">Cancel</button>
                <button class="btn" onclick="processIssue()">Issue Equipment</button>
            </div>
        </div>
    </div>
    <?php

    require_once '../db/db.php'; // adjust path if needed

// Fetch all stock records
$stmt = $pdo->query("SELECT * FROM stock");
$stockRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

    <script>
       const stockData = <?php echo json_encode($stockRows); ?>;

        let currentIssueItem = null;

        function getUniqueItems() {
            const itemsMap = new Map();
            
            stockData.forEach(item => {
                const itemName = item.name.toLowerCase();
                if (!itemsMap.has(itemName)) {
                    itemsMap.set(itemName, {
                        name: itemName,
                        totalQuantity: 0,
                        totalValue: 0,
                        vendors: new Set(),
                        departments: new Set(),
                        records: 0
                    });
                }
                
                const itemData = itemsMap.get(itemName);
                itemData.records++;
                if (item.quantity !== null) {
                    itemData.totalQuantity += parseInt(item.quantity) || 0;
                }
                if (item.expense !== null) {
                    itemData.totalValue += parseFloat(item.expense) || 0;
                }
                itemData.vendors.add(item.vendor);
                itemData.departments.add(item.department);
            });
            
            return Array.from(itemsMap.values());
        }

        function displayItems() {
            const itemsList = document.getElementById('itemsList');
            const uniqueItems = getUniqueItems();
            
            // Update summary statistics
            updateSummaryStats(uniqueItems);
            
            if (uniqueItems.length === 0) {
                itemsList.innerHTML = '<div class="loading">No inventory items found</div>';
                return;
            }
            
            itemsList.innerHTML = uniqueItems.map(item => `
                <div class="item-card">
                    <div class="item-info">
                        <div class="item-name">${item.name.charAt(0).toUpperCase() + item.name.slice(1)}</div>
                        <div class="item-stats">
                            <div class="stat-item">
                                <span class="stat-label">Qty:</span>
                                <span>${item.totalQuantity.toLocaleString()}</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Value:</span>
                                <span>₹${item.totalValue.toLocaleString('en-US', {minimumFractionDigits: 2})}</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Records:</span>
                                <span>${item.records}</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Vendors:</span>
                                <span>${item.vendors.size}</span>
                            </div>
                        </div>
                    </div>
                    <button class="issue-btn" onclick="openIssueModal('${item.name}', ${item.totalQuantity})">
                        📋 Issue
                    </button>
                </div>
            `).join('');
        }

        function updateSummaryStats(uniqueItems) {
            const totalTypes = uniqueItems.length;
            const totalQuantity = uniqueItems.reduce((sum, item) => sum + item.totalQuantity, 0);
            const totalValue = uniqueItems.reduce((sum, item) => sum + item.totalValue, 0);
            const allVendors = new Set();
            
            uniqueItems.forEach(item => {
                item.vendors.forEach(vendor => allVendors.add(vendor));
            });
            
            document.getElementById('totalItemTypes').textContent = totalTypes;
            document.getElementById('totalStockQuantity').textContent = totalQuantity.toLocaleString();
            document.getElementById('totalStockValue').textContent = '₹' + totalValue.toLocaleString('en-US', {minimumFractionDigits: 2});
            document.getElementById('totalVendors').textContent = allVendors.size;
        }

        function openIssueModal(itemName, availableQuantity) {
            currentIssueItem = { name: itemName, availableQuantity: availableQuantity };
            
            document.getElementById('modalTitle').textContent = `Issue ${itemName.charAt(0).toUpperCase() + itemName.slice(1)}`;
            document.getElementById('issueQuantity').max = availableQuantity;
            document.getElementById('issueQuantity').placeholder = `Max: ${availableQuantity}`;
            document.getElementById('issueQuantity').value = '';
            document.getElementById('issueTo').value = '';
            // document.getElementById('issueNotes').value = '';
            
            document.getElementById('issueModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('issueModal').style.display = 'none';
            currentIssueItem = null;
        }

        function processIssue() {
    const quantity = parseInt(document.getElementById('issueQuantity').value);
    const issueTo = document.getElementById('issueTo').value.trim();
    const toperson = document.getElementById('toperson').value.trim();

    if (!quantity || quantity <= 0) {
        alert('Please enter a valid quantity');
        return;
    }

    if (quantity > currentIssueItem.availableQuantity) {
        alert(`Cannot issue ${quantity} items. Only ${currentIssueItem.availableQuantity} available.`);
        return;
    }

    if (!issueTo) {
        alert('Please specify who to issue the equipment to');
        return;
    }

    // Send data to PHP using fetch
    fetch('inv.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'issue_equipment',
            item: currentIssueItem.name,
            quantity: quantity,
            issueTo: issueTo,
            toperson: toperson, 
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(`Successfully issued ${quantity} ${currentIssueItem.name}(s) to ${issueTo}`);
            closeModal();
            setTimeout(() => {
                location.reload(); // Reload to update inventory
            }, 500);
        } else {
            alert(data.message || 'Failed to issue equipment.');
        }
    })
    .catch(() => {
        alert('Error communicating with server.');
    });

        }

        function showAddForm() {
            alert('Add Inventory form will be implemented');
        }

        function showInventoryView() {
            // Current view
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('issueModal');
            if (event.target === modal) {
                closeModal();
            }
        }

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Stock Management System initialized');
            // Simulate loading delay
            setTimeout(() => {
                displayItems();
            }, 800);
        });
    </script>
</body>
</html>