<?php
session_start();
require_once '../db/db.php';
include '../includes/header.php';

// Get all departments for filter links
$departmentsStmt = $pdo->query("SELECT DISTINCT department FROM ccdrc ORDER BY department ASC");
$departments = $departmentsStmt->fetchAll(PDO::FETCH_COLUMN);

// Filter by department if set

$departmentFilter = isset($_GET['department']) ? trim($_GET['department']) : '';
if ($departmentFilter !== '' && $departmentFilter !== 'ALL DEPT.') {
    $stmt = $pdo->prepare("
        SELECT c.*, w.work_description, w.complaint_close_date, w.engineer_sign, w.officer_sign, 
            GREATEST(0, DATEDIFF(w.complaint_close_date, c.complaint_date) + 1) AS days_taken_to_resolve
        FROM ccdrc c
        LEFT JOIN cwceo w ON c.complaint_id = w.complaint_id
        WHERE ((w.officer_sign IS NULL OR w.officer_sign = '') OR (w.engineer_sign IS NULL OR w.engineer_sign = ''))
          AND c.department = ?
        ORDER BY c.complaint_id DESC
    ");
    $stmt->execute([$departmentFilter]);
    $complaints = $stmt->fetchAll();
    $departmentTitle = htmlspecialchars($departmentFilter);
} else {
    $stmt = $pdo->prepare("
        SELECT c.*, w.work_description, w.complaint_close_date, w.engineer_sign, w.officer_sign, 
            GREATEST(0, DATEDIFF(w.complaint_close_date, c.complaint_date) + 1) AS days_taken_to_resolve
        FROM ccdrc c
        LEFT JOIN cwceo w ON c.complaint_id = w.complaint_id
        WHERE (w.officer_sign IS NULL OR w.officer_sign = '') OR (w.engineer_sign IS NULL OR w.engineer_sign = '')
        ORDER BY c.complaint_id DESC
    ");
    $stmt->execute();
    $complaints = $stmt->fetchAll();
    $departmentTitle = ($departmentFilter === 'ALL DEPT.') ? 'ALL DEPT.' : '';
}
?>
<style>
.complaints-table thead { background: linear-gradient(135deg, #e67e22 0%, #f39c12 100%); color: white; position: sticky; top: 0; z-index: 10; }
.complaints-table th { background: transparent !important; padding: 1rem 0.75rem; font-weight: 600; font-size: 0.9rem; text-align: center; border-right: 1px solid rgba(255,255,255,0.2); white-space: nowrap; }
.complaints-table th:last-child { border-right: none; }
.complaints-table tbody tr { transition: all 0.3s ease; border-bottom: 1px solid #f1f3f5; }
.complaints-table tbody tr:hover { background: #f8f9fa !important; transform: scale(1.005); box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.complaints-table td { padding: 0.875rem 0.75rem; text-align: center; border-right: 1px solid #f1f3f5; vertical-align: middle; }
.complaints-table td:last-child { border-right: none; }
.status-signed { background: #27ae60; color: white; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
.status-pending { background: #e74c3c; color: white; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
.footer { background: #2c3e50; color: white; text-align: center; padding: 1rem; margin-top: 2rem; }
</style>
<div class="container">
    <h1 class="main-title">Pending Complaints<?= $departmentTitle ? ' - ' . $departmentTitle : '' ?></h1>
    <!-- Department filter links removed as per requirements. -->
    <?php if (count($complaints) > 0): ?>
        <div class="complaints-table-container">
            <div class="complaints-table-scroll">
                <table class="complaints-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Department</th>
                            <th>Room No</th>
                            <th>Description</th>
                            <th>Work Description</th>
                            <th>Engineer Sign</th>
                            <th>Officer Sign</th>
                            <th>Days Taken</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints as $complaint): 
                            $stmtWork = $pdo->prepare("SELECT * FROM cwceo WHERE complaint_id = ?");
                            $stmtWork->execute([$complaint['complaint_id']]);
                            $work = $stmtWork->fetch();
                            $dept = $complaint['department'];
                        ?>
                        <tr>
                            <td><?php
                                $date = $complaint['complaint_date'] ?? '';
                                if ($date) {
                                    $dt = DateTime::createFromFormat('Y-m-d', $date);
                                    echo $dt ? $dt->format('d-m-Y') : htmlspecialchars($date);
                                } else {
                                    echo '';
                                }
                            ?></td>
                            <td><?= htmlspecialchars($complaint['department']); ?></td>
                            <td><?= htmlspecialchars($complaint['room_no']); ?></td>
                            <td><?= htmlspecialchars($complaint['complaint_description']); ?></td>
                            <td><?= htmlspecialchars($work['work_description'] ?? ''); ?></td>
                            <td><?= htmlspecialchars($work['engineer_sign'] ?? ''); ?></td>
                            <td>
                                <?php if (!empty($work['engineer_sign']) && empty($work['officer_sign'])):
                                    echo 'Pending';
                                 elseif (!empty($work['officer_sign'])):
                                    echo 'Signed';
                                 else:
                                    echo 'Not Signed';
                                 endif; ?>
                            </td>
                            <td><?= htmlspecialchars($complaint['days_taken_to_resolve'] ?? ''); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

<!-- Officer Sign Modal -->
<div id="signModal" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.4); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:#fff; padding:30px; border-radius:8px; min-width:300px; max-width:90vw; position:relative;">
        <h2>Sign Complaint</h2>
        <form id="signForm">
            <input type="hidden" name="complaint_id" id="modalComplaintId">
            <div style="margin-bottom:10px;">
                <label for="modalWorkDescription">Work Description:</label><br>
                <textarea name="work_description" id="modalWorkDescription" required style="width:100%;"></textarea>
            </div>
            <div style="margin-bottom:10px;">
                <label for="modalCloseDate">Close Date:</label><br>
                <input type="date" name="complaint_close_date" id="modalCloseDate" required>
            </div>
            <div id="modalError" style="color:red; display:none; margin-bottom:10px;"></div>
            <button type="submit" style="background:#1d70b8; color:#fff; padding:8px 16px; border:none; border-radius:4px;">Sign</button>
            <button type="button" id="modalCancelBtn" style="margin-left:10px;">Cancel</button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('signModal');
    const form = document.getElementById('signForm');
    const errorDiv = document.getElementById('modalError');
    let currentId = null;
    document.querySelectorAll('.sign-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            currentId = this.getAttribute('data-id');
            document.getElementById('modalComplaintId').value = currentId;
            document.getElementById('modalWorkDescription').value = '';
            document.getElementById('modalCloseDate').value = '';
            errorDiv.style.display = 'none';
            errorDiv.textContent = '';
            modal.style.display = 'flex';
        });
    });
    document.getElementById('modalCancelBtn').onclick = function() {
        modal.style.display = 'none';
    };
    form.onsubmit = function(e) {
        e.preventDefault();
        const workDesc = document.getElementById('modalWorkDescription').value.trim();
        const closeDate = document.getElementById('modalCloseDate').value;
        if (!workDesc || !closeDate) {
            errorDiv.textContent = 'Work description and close date required.';
            errorDiv.style.display = 'block';
            return;
        }
        fetch('/views/sign_officer.php?id=' + encodeURIComponent(currentId), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ work_description: workDesc, complaint_close_date: closeDate })
        })
        .then(res => {
            if (!res.ok) throw new Error('Network response was not ok');
            return res.json();
        })
        .then(data => {
            if (data.success) {
                alert('Signed successfully');
                const row = document.querySelector(`[data-id='${currentId}']`).closest('tr');
                if (row) {
                    row.remove();
                }
            } else {
                errorDiv.textContent = data.error || 'Error signing complaint.';
                errorDiv.style.display = 'block';
            }
        })
        .catch(() => {
            errorDiv.textContent = 'Network error.';
            errorDiv.style.display = 'block';
        });
    };
});
</script>
        </div>
    <?php else: ?>
        <p>No unsigned complaints found.</p>
    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.sign-officer-checkbox').forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
            if (this.checked) {
                var complaintId = this.getAttribute('data-id');
                var popup = document.getElementById('sign-popup-' + complaintId);
                popup.style.display = 'block';
            }
        });
    });

    document.querySelectorAll('.sign-cancel-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var complaintId = this.getAttribute('data-id');
            document.getElementById('sign-popup-' + complaintId).style.display = 'none';
            var checkbox = document.querySelector('.sign-officer-checkbox[data-id="' + complaintId + '"]');
            checkbox.checked = false;
        });
    });

    document.querySelectorAll('.sign-submit-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var complaintId = this.getAttribute('data-id');
            var popup = document.getElementById('sign-popup-' + complaintId);
            var workDesc = popup.querySelector('.work-desc-input').value.trim();
            var closeDate = popup.querySelector('.close-date-input').value;
            if (!workDesc || !closeDate) {
                alert('Please enter work description and close date.');
                return;
            }
            fetch('/views/sign_officer.php?id=' + complaintId, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ work_description: workDesc, complaint_close_date: closeDate })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Complaint signed successfully!');
                    popup.style.display = 'none';
                    var checkbox = document.querySelector('.sign-officer-checkbox[data-id="' + complaintId + '"]');
                    checkbox.disabled = true;
                    var signText = checkbox.nextElementSibling;
                    signText.textContent = 'Signed';
                    signText.style.color = '#27ae60';
                    // Update work description and close date in table
                    document.getElementById('work-desc-' + complaintId).textContent = workDesc;
                    document.getElementById('close-date-' + complaintId).textContent = closeDate;
                } else {
                    alert('Error: ' + (data.error || 'Could not sign complaint.'));
                }
            })
            .catch(function(err) {
                alert('An error occurred.');
            });
        });
    });
});
</script>
