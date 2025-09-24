<?php
session_start();
if (!isset($_SESSION['user'], $_SESSION['role']) || $_SESSION['role'] !== 'engineer') {
    // Only engineers can access the dashboard.
    header("Location: /index.php");
    exit;
}

require_once '../db/db.php';

// Count total complaints.
$stmtTotal = $pdo->query("SELECT COUNT(*) AS total FROM ccdrc");
$totalComplaints = $stmtTotal->fetch(PDO::FETCH_ASSOC)['total'];

// Count unsigned complaints.
$stmtUnsigned = $pdo->query("SELECT COUNT(*) AS unsignedCount FROM cwceo WHERE officer_sign = '' OR officer_sign IS NULL");
$unsignedComplaints = $stmtUnsigned->fetch(PDO::FETCH_ASSOC)['unsignedCount'];

// Group complaints by department.
$stmtDeptList = $pdo->query("
    SELECT department, COUNT(*) as deptCount 
    FROM ccdrc 
    GROUP BY department 
    ORDER BY deptCount DESC
");
$departmentData = $stmtDeptList->fetchAll(PDO::FETCH_ASSOC);

$availableColors = ['#f7fbff']; // Professional, clean color
$deptColors = [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Engineer Dashboard</title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        body {
            background: #f4f6fb url('/img/secl_bg.webp') no-repeat center center fixed;
            background-size: cover;
            font-family: 'Segoe UI', 'Arial', 'Liberation Sans', 'sans-serif';
        }
        .dashboard-container {
            display: flex;
            gap: 24px;
            margin: 32px auto;
            flex-wrap: wrap;
            justify-content: center;
            align-items: stretch;
        }
        .dashboard-box {
            border: 1px solid #b0c4de;
            padding: 4px 14px;
            width: 230px;
            height: 120px;
            text-align: center;
            background: #f7fbff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(32, 84, 147, 0.10);
            cursor: pointer;
            transition: box-shadow 0.2s, transform 0.2s, background 0.2s;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .dashboard-box:hover {
            background: #e3eef8;
            box-shadow: 0 6px 18px rgba(32, 84, 147, 0.16);
            transform: translateY(-2px) scale(1.03);
        }
        .dashboard-box h2, .dashboard-box h3 {
            color: #205493;
            margin-bottom: 10px;
            font-size: 1.15em;
            font-weight: 600;
        }
        .dashboard-box p {
            font-size: 1em;
            margin: 8px 0;
            color: #212121;
        }
        .dashboard-box strong {
            color: #205493;
        }
        .dashboard-box .solved {
            color: #2e8540;
            font-weight: 600;
        }
        .dashboard-box .unsolved {
            color: #e31c3d;
            font-weight: 600;
        }
        footer {
            background-color: #205493;
            color: #f2f6fa;
            padding: 15px;
            text-align: center;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <h1>Engineer Dashboard</h1>
    <p>You are logged in as: <?php echo htmlspecialchars($_SESSION['user']['username']); ?></p>

    <div style="display: flex; gap: 32px; justify-content: center; align-items: flex-start; margin-bottom: 32px;">
        <div class="dashboard-container" style="margin: 0;">
            <a href="/views/all_complaints.php" style="text-decoration: none;">
                <div class="dashboard-box">
                    <h2>Total Complaints</h2>
                    <p><?php echo $totalComplaints; ?></p>
                </div>
            </a>
            <a href="/index.php?search=unsigned" style="text-decoration: none;">
                <div class="dashboard-box">
                    <h2>Pending Complaints</h2>
                    <p><?php echo $unsignedComplaints; ?></p>
                </div>
            </a>
            <a href="/views/accepted_complaints.php" style="text-decoration: none;">
                <div class="dashboard-box">
                    <h2>Accepted Complaints</h2>
                    <?php
                    // Count accepted complaints (officer signed)
                    $stmtAccepted = $pdo->query("SELECT COUNT(*) AS acceptedCount FROM cwceo WHERE officer_sign IS NOT NULL AND officer_sign <> ''");
                    $acceptedComplaints = $stmtAccepted->fetch(PDO::FETCH_ASSOC)['acceptedCount'];
                    ?>
                    <p style="color:#205493; font-size:1.1em; font-weight:600; margin-top:10px;"><?php echo $acceptedComplaints; ?></p>
                </div>
            </a>
            </a>
        </div>
        <div style="display: flex; flex-direction: column; align-items: center; justify-content: flex-start; min-width: 220px; margin-left: 48px;">
            <h2 style="color: #205493; margin-bottom: 12px; font-size: 1.08em;">Complaints Overview</h2>
            <canvas id="complaintsPieChart" width="220" height="220" style="margin-bottom: 0; background: transparent;"></canvas>
        </div>
    </div>

    <h1>Complaints by Department</h1>
    <div class="dashboard-container">
        <?php foreach ($departmentData as $dept): ?>
            <?php 
                $departmentName = $dept['department'];
                if (strtoupper(trim($departmentName)) === 'ALL DEPT.' || strtoupper(trim($departmentName)) === 'ALL DEPT') {
                    continue; // Skip rendering the ALL DEPT. card
                }
                $bgColor = '#f7fbff';
                $deptParam = urlencode($departmentName);
            ?>
            <a href="/index.php?search=<?php echo $deptParam; ?>" style="text-decoration: none; color: inherit;">
                <div class="dashboard-box" style="background: <?php echo $bgColor; ?>; border-color: #b0c4de;">
                    <h3><?php echo htmlspecialchars($departmentName); ?></h3>
                    <p><strong>Total:</strong> <?php echo $dept['deptCount']; ?></p>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // 3D effect using shadow and radial gradient
        const total = <?php echo (int)$totalComplaints; ?>;
        const pending = <?php echo (int)$unsignedComplaints; ?>;
        // Accepted complaints (officer signed)
        const accepted = <?php
            $stmtAccepted = $pdo->query("SELECT COUNT(*) AS acceptedCount FROM cwceo WHERE officer_sign IS NOT NULL AND officer_sign <> ''");
            echo (int)$stmtAccepted->fetch(PDO::FETCH_ASSOC)['acceptedCount'];
        ?>;
        const ctx = document.getElementById('complaintsPieChart').getContext('2d');
        // Create gradients for 3D look (center at 110,110 for 220x220)
        const totalGradient = ctx.createRadialGradient(110, 110, 20, 110, 110, 110);
        totalGradient.addColorStop(0, '#4fc3f7');
        totalGradient.addColorStop(0.7, '#1976d2');
        totalGradient.addColorStop(1, '#0d47a1');
        const solvedGradient = ctx.createRadialGradient(110, 110, 20, 110, 110, 110);
        solvedGradient.addColorStop(0, '#5be584');
        solvedGradient.addColorStop(0.7, '#2e8540');
        solvedGradient.addColorStop(1, '#145c2c');
        const pendingGradient = ctx.createRadialGradient(110, 110, 20, 110, 110, 110);
        pendingGradient.addColorStop(0, '#ff4d6b');
        pendingGradient.addColorStop(0.7, '#e31c3d');
        pendingGradient.addColorStop(1, '#a80c2c');
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: ['Total', 'Accepted', 'Pending'],
                datasets: [{
                    data: [total, accepted, pending],
                    backgroundColor: [totalGradient, solvedGradient, pendingGradient],
                    borderColor: ['#fff', '#fff', '#fff'],
                    borderWidth: 2,
                    hoverOffset: 8,
                }]
            },
            options: {
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: {
                            color: '#205493',
                            font: { size: 13 }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                let value = context.parsed;
                                return `${label}: ${value}`;
                            }
                        }
                    }
                },
                layout: {
                    padding: 0
                },
                animation: {
                    animateRotate: true,
                    animateScale: true
                },
                elements: {
                    arc: {
                        shadowOffsetX: 2,
                        shadowOffsetY: 2,
                        shadowBlur: 8,
                        shadowColor: 'rgba(32,84,147,0.18)'
                    }
                }
            }
        });
    </script>
    <?php include '../includes/footer.php'; ?>
    <script>
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>