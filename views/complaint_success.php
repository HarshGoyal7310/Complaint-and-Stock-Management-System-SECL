<?php
session_start();
include '../includes/header.php';
?>
<style>
body {
    background: #fff !important;
}
.success-container {
    max-width: 900px;
    height: 400px;
    margin: 40px auto 0 auto;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.08);
    padding: 2.5rem 2rem;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
}
.success-container h2 {
    font-size: 2.2rem;
    color: #2c3e50;
    font-weight: 700;
    margin-bottom: 1rem;
}
.success-container p {
    font-size: 1.2rem;
    color: #333;
    margin-bottom: 20px;
}
.footer {
    margin-top: -20px;
}
</style>
<div class="success-container">
    <h2>Complaint submitted successfully!</h2>
    <?php
    $dashboard_link = '';
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'officer') {
        $dashboard_link = 'officer_dashboard.php';
    }
    ?>
    <?php if (!empty($dashboard_link)): ?>
        <a href="<?= $dashboard_link ?>" class="btn btn-primary" style="background-color: #007bff; border-color: #007bff; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none;">Go to Dashboard</a>
    <?php endif; ?>
</div>
<?php
include '../includes/footer.php';
?>