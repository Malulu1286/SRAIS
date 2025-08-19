<?php
session_start();
require_once "../config/db.php";

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../admin/admin_login.php");
    exit();
}

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = '';

// Handle POST approve/reject request
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
    $action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!$request_id || !in_array($action, ['approved', 'rejected']) || $csrf_token !== $_SESSION['csrf_token']) {
        $message = 'Invalid request.';
        $messageType = 'danger';
    } else {
        $stmt = $pdo->prepare("UPDATE certificates SET status = ? WHERE certificate_id = ?");
        $stmt->execute([$action, $request_id]);
        $message = "Certificate request has been <strong>" . htmlspecialchars($action) . "</strong>.";
        $messageType = 'success';
    }
}

// Fetch all certificate requests with member info
$stmt = $pdo->prepare("
    SELECT c.certificate_id, c.status, c.request_date, m.full_name, m.program, m.email 
    FROM certificates c
    JOIN members m ON c.member_id = m.member_id
    ORDER BY c.request_date DESC
");
$stmt->execute();
$requests = $stmt->fetchAll();

function formatDate($date) {
    return date("F j, Y, g:i a", strtotime($date));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Manage Certificate Requests - Admin Dashboard</title>

<style>
    /* Reset and base */
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f8f9fa;
        margin: 0;
        padding: 40px 20px;
        color: #212529;
    }
    a {
        color: #0d6efd;
        text-decoration: none;
    }
    a:hover {
        text-decoration: underline;
    }

    /* Container */
    .container {
        max-width: 1100px;
        margin: 0 auto;
        background: white;
        padding: 25px 30px;
        box-shadow: 0 0 15px rgb(0 0 0 / 0.1);
        border-radius: 8px;
    }

    /* Breadcrumb */
    nav.breadcrumb {
        margin-bottom: 1.5rem;
        font-size: 0.9rem;
    }
    nav.breadcrumb a {
        color: #6c757d;
        font-weight: 600;
    }
    nav.breadcrumb a:hover {
        color: #0d6efd;
    }
    nav.breadcrumb .active {
        color: #495057;
        font-weight: 700;
    }
    nav.breadcrumb i {
        margin-right: 4px;
        vertical-align: middle;
    }

    /* Headings */
    h1 {
        margin-bottom: 1.5rem;
        font-weight: 700;
        color: #212529;
        font-size: 2rem;
        letter-spacing: 0.03em;
    }

    /* Alert Messages */
    .alert {
        padding: 15px 20px;
        border-radius: 5px;
        margin-bottom: 20px;
        font-size: 1rem;
        position: relative;
    }
    .alert-success {
        background-color: #d1e7dd;
        color: #0f5132;
        border: 1px solid #badbcc;
    }
    .alert-danger {
        background-color: #f8d7da;
        color: #842029;
        border: 1px solid #f5c2c7;
    }
    .alert .close-btn {
        position: absolute;
        top: 8px;
        right: 15px;
        background: none;
        border: none;
        font-size: 1.2rem;
        font-weight: 700;
        color: inherit;
        cursor: pointer;
    }

    /* Table styles */
    .table-responsive {
        max-height: 600px;
        overflow-y: auto;
        border: 1px solid #dee2e6;
        border-radius: 6px;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.95rem;
        min-width: 700px;
    }
    thead {
        background-color: #f1f3f5;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    thead th {
        padding: 12px 15px;
        border-bottom: 2px solid #dee2e6;
        text-align: left;
        font-weight: 600;
        color: #495057;
    }
    tbody tr:hover {
        background-color: #e9ecef;
    }
    tbody td {
        padding: 12px 15px;
        border-bottom: 1px solid #dee2e6;
        vertical-align: middle;
        color: #212529;
    }

    /* Status badges */
    .badge {
        display: inline-block;
        padding: 5px 12px;
        font-size: 0.85rem;
        font-weight: 600;
        border-radius: 12px;
        color: white;
        text-transform: capitalize;
    }
    .badge.success { background-color: #198754; } /* green */
    .badge.danger { background-color: #dc3545; }  /* red */
    .badge.warning { background-color: #ffc107; color: #212529; } /* yellow */
    .badge.secondary { background-color: #6c757d; }

    /* Buttons */
    button.btn {
        cursor: pointer;
        border: none;
        border-radius: 5px;
        padding: 7px 14px;
        font-size: 0.9rem;
        font-weight: 600;
        transition: background-color 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    button.btn-success {
        background-color: #198754;
        color: white;
    }
    button.btn-success:hover {
        background-color: #157347;
    }
    button.btn-danger {
        background-color: #dc3545;
        color: white;
    }
    button.btn-danger:hover {
        background-color: #bb2d3b;
    }
    button.btn-link {
        background: none;
        color: #0d6efd;
        padding: 0;
        font-weight: 600;
    }
    button.btn-link:hover {
        text-decoration: underline;
        color: #0a58ca;
    }
    button.btn:focus {
        outline: 2px solid #0d6efd;
        outline-offset: 2px;
    }
    .action-btn {
        min-width: 90px;
    }

    /* Modal styles */
    .modal-backdrop {
        background-color: rgba(0,0,0,0.5);
    }
    .modal {
        display: none;
        position: fixed;
        z-index: 1050;
        inset: 0;
        overflow-y: auto;
        outline: 0;
    }
    .modal.show {
        display: block;
    }
    .modal-dialog {
        max-width: 420px;
        margin: 1.75rem auto;
        position: relative;
        pointer-events: auto;
        background: white;
        border-radius: 0.5rem;
        box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
    }
    .modal-header,
    .modal-footer {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid #dee2e6;
    }
    .modal-header {
        border-bottom: none;
    }
    .modal-title {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 700;
    }
    .modal-body {
        padding: 1rem 1.5rem;
        font-size: 1rem;
        color: #212529;
    }
    .btn-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        font-weight: 700;
        color: #6c757d;
        cursor: pointer;
        float: right;
    }
    .btn-close:hover {
        color: #0d6efd;
    }

    /* Utility */
    .text-muted {
        color: #6c757d;
    }
    .mt-4 {
        margin-top: 1.5rem;
    }
    .me-2 {
        margin-right: 0.5rem;
    }
</style>

</head>
<body>

<div class="container">
    <nav class="breadcrumb" aria-label="breadcrumb">
        <a href="admin.php" title="Admin Dashboard"><span aria-hidden="true">&#x1F4BB;</span> Admin Dashboard</a> &rsaquo;
        <span class="active" aria-current="page">Manage Certificate Requests</span>
    </nav>

    <h1>Manage Certificate Requests</h1>

    <?php if ($message): ?>
        <div class="alert alert-<?= htmlspecialchars($messageType) ?>" role="alert">
            <?= $message ?>
            <button type="button" class="close-btn" aria-label="Close" onclick="this.parentElement.style.display='none';">&times;</button>
        </div>
    <?php endif; ?>

    <?php if (count($requests) > 0): ?>
        <div class="table-responsive" role="region" aria-label="Certificate requests table">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Member Name</th>
                        <th scope="col">Program</th>
                        <th scope="col">Email</th>
                        <th scope="col">Requested On</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $req): ?>
                    <tr>
                        <td><?= htmlspecialchars($req['full_name']) ?></td>
                        <td><?= htmlspecialchars($req['program']) ?></td>
                        <td><a href="mailto:<?= htmlspecialchars($req['email']) ?>"><?= htmlspecialchars($req['email']) ?></a></td>
                        <td><?= formatDate($req['request_date']) ?></td>
                        <td>
                            <?php
                            $statusClass = 'secondary';
                            if ($req['status'] === 'approved') $statusClass = 'success';
                            elseif ($req['status'] === 'rejected') $statusClass = 'danger';
                            elseif ($req['status'] === 'pending') $statusClass = 'warning';
                            ?>
                            <span class="badge <?= $statusClass ?>"><?= htmlspecialchars($req['status']) ?></span>
                        </td>
                        <td>
                            <?php if ($req['status'] === 'pending'): ?>
                                <button 
                                    type="button" 
                                    class="btn btn-success action-btn" 
                                    data-action="approved" 
                                    data-request-id="<?= (int)$req['certificate_id'] ?>" 
                                    aria-haspopup="dialog"
                                    onclick="openModal(this)">
                                    &#10003; Approve
                                </button>
                                <button 
                                    type="button" 
                                    class="btn btn-danger action-btn" 
                                    data-action="rejected" 
                                    data-request-id="<?= (int)$req['certificate_id'] ?>" 
                                    aria-haspopup="dialog"
                                    onclick="openModal(this)">
                                    &#10007; Reject
                                </button>
                            <?php else: ?>
                                <em class="text-muted">Completed</em>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info" role="alert">No certificate requests found.</div>
    <?php endif; ?>

    <a href="admin.php" class="btn btn-link mt-4">&#8592; Back to Admin Dashboard</a>
</div>

<!-- Modal -->
<div id="confirmModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle" aria-describedby="confirmModalDesc">
    <div class="modal-dialog">
        <form method="post" id="confirmForm" novalidate>
            <input type="hidden" name="request_id" id="modalRequestId" value="">
            <input type="hidden" name="action" id="modalAction" value="">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <div class="modal-header">
                <h2 id="confirmModalTitle" class="modal-title">Confirm Action</h2>
                <button type="button" class="btn-close" aria-label="Close modal" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body" id="confirmModalDesc">
                <p id="modalBodyText"></p>
                <p class="text-muted" style="font-size: 0.9rem;">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-success">Yes, proceed</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Modal open/close functions
    const modal = document.getElementById('confirmModal');
    const modalBodyText = document.getElementById('modalBodyText');
    const modalRequestIdInput = document.getElementById('modalRequestId');
    const modalActionInput = document.getElementById('modalAction');

    function openModal(button) {
        const action = button.getAttribute('data-action');
        const requestId = button.getAttribute('data-request-id');
        const actionText = action === 'approved' ? 'approve' : 'reject';

        modalRequestIdInput.value = requestId;
        modalActionInput.value = action;
        modalBodyText.textContent = `Are you sure you want to ${actionText} this certificate request?`;

        modal.classList.add('show');
        modal.style.display = 'block';
        // Focus modal for accessibility
        modal.querySelector('.btn-link').focus();

        // Close modal on outside click
        window.addEventListener('click', outsideClickListener);
        // Close modal on ESC key
        window.addEventListener('keydown', escKeyListener);
    }

    function closeModal() {
        modal.classList.remove('show');
        modal.style.display = 'none';
        window.removeEventListener('click', outsideClickListener);
        window.removeEventListener('keydown', escKeyListener);
    }

    function outsideClickListener(e) {
        if (e.target === modal) closeModal();
    }

    function escKeyListener(e) {
        if (e.key === 'Escape') closeModal();
    }
</script>

</body>
</html>
