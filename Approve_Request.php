<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Fetch approved requests with department from users_info
$requests = [];
$sql = "SELECT ar.*, 
               COALESCE(TRIM(CONCAT_WS(' ', ui.first_name, ui.middle_name, ui.last_name)), ar.sender) AS full_name,
               COALESCE(ui.department,'Unknown') AS department
        FROM approve_requests ar
        LEFT JOIN users_info ui ON ar.sender = TRIM(CONCAT_WS(' ', ui.first_name, ui.middle_name, ui.last_name))
        ORDER BY ar.id DESC";

$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Approved Requests | IMRS</title>
<link rel="stylesheet" href="Approve_Request.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

<style>
.email-item.active { background:#e4f6e5 !important; border-left:5px solid #28a745; }
.approval-note { margin-top:15px; padding:10px; border-radius:4px; background:#e4f6e5; font-weight:bold; }
.print-button { background:#007bff; color:white; padding:10px 16px; border:none; border-radius:4px; cursor:pointer; float:right; margin-top:15px; }
</style>
</head>

<body>
<div class="container">
<header>
    <div class="header-left">
        <div class="logo">
            <div class="icon-container"><i class="fa-solid fa-layer-group"></i></div>
            <span>IMRS</span>
        </div>
    </div>
    <div class="header-right"><img src="images/image.png" alt="profile-pic"></div>
</header>

<div class="content-area">
<aside class="sidebar">
  <ul class="links">
    <li><a href="inventory.php"><i class="fas fa-plus-circle"></i><span>Inventory</span></a></li>
    <li><a href="order-slip.php"><i class="fas fa-shopping-cart"></i><span>Customer Order</span></a></li>
    <li><a href="Admin.php"><i class="fas fa-bar-chart"></i><span>Dashboard</span></a></li>
    <li><a href="Profile2.php"><i class="fas fa-user-shield"></i><span>Admin</span></a></li>
    <li><a href="Department.php"><i class="fas fa-file"></i><span>Department Requests</span></a></li>
    <li><a href="Reports.php"><i class="fas fa-file-invoice"></i><span>Reports</span></a></li>
    <li><a href="Users.php"><i class="fas fa-user"></i><span>Users</span></a></li>
    <li><a href="Approve_Request.php" class="active"><i class="fas fa-archive"></i><span>Approved Request</span></a></li>
    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Log out</span></a></li>
  </ul>
</aside>

<main class="main-content">
<h2>Approved Requests</h2>
<div class="horizontal-layout" style="display:flex; gap:24px;">
<!-- LEFT COLUMN -->
<div class="email-list" style="flex:1; max-width:380px;">
<?php if (!empty($requests)): ?>
    <?php foreach ($requests as $req): ?>
    <div class="email-item request-card"
        data-id="<?= $req['id']; ?>"
        data-title="<?= htmlspecialchars($req['title']); ?>"
        data-item="<?= htmlspecialchars($req['item']); ?>"
        data-sender="<?= htmlspecialchars($req['sender']); ?>"
        data-quantity="<?= htmlspecialchars($req['quantity']); ?>"
        data-unit="<?= htmlspecialchars($req['unit']); ?>"
        data-unit-price="<?= htmlspecialchars($req['unit_price']); ?>"
        data-total="<?= htmlspecialchars($req['total_amount']); ?>"
        data-date="<?= htmlspecialchars($req['request_date']); ?>"
        data-category="<?= htmlspecialchars($req['category']); ?>"
        data-department="<?= htmlspecialchars($req['department']); ?>"
        data-budget-status="<?= htmlspecialchars($req['budget_status']); ?>"
        data-particulars="<?= htmlspecialchars($req['particulars']); ?>"
    >
        <div class="card-title"><strong>Purchase Request from <?= htmlspecialchars($req['department']); ?></strong></div>
        <div>From: <?= htmlspecialchars($req['sender']); ?></div>
        <div style="margin-top:8px;">
            <span class="card-status status-approved">Approved</span>
        </div>
    </div>
    <?php endforeach; ?>
<?php else: ?>
    <p style="padding:20px;">No approved requests.</p>
<?php endif; ?>
</div>

<!-- RIGHT COLUMN -->
<div class="email-body" id="emailBody" style="flex:1;">
    <p>Select an approved request to view details.</p>
</div>
</div>
</main>
</div>
</div>

<script>
// Escape HTML
function escapeHtml(txt){
    if(!txt) return "";
    return txt.replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;");
}

// Highlight selected item
function markActive(item){
    document.querySelectorAll('.email-item').forEach(e=>e.classList.remove('active'));
    item.classList.add('active');
}

// Click event → Load PRF + Print button
document.querySelectorAll('.email-item').forEach(item => {
    item.addEventListener('click', () => {
        markActive(item);

        const body = document.getElementById("emailBody");

        body.innerHTML = `
        <div class="prf-container">
               <div class="logo" style="width:65px; height:61px; overflow:hidden; justify-content:center; align-items:center; padding-bottom:1px; margin:auto;">
            <img src="images/image.png" style="width:90%; height:100%; object-fit:cover; align-items:center;">
            </div>
           <div class="school-info" style="font-size:9px; text-align:center; margin-bottom: 10px; color:#555;">
            <strong style="font-size:13px; font-weight:bold;">Aklan Catholic College, Inc.</strong><br>
           Archbishop Gabriel M. Reyes Street 5600, Kalibo, Aklan, Philippines<br>
           Tel. Nos.: (036) 268-4152 / 268-9171 Fax: (036) 268-4010<br>
            Web: www.acc.edu.ph Email: aklancollege@yahoo.com
            </div>
            <h2 class="prf-titles">PURCHASE REQUISITION FORM</h2>
            <hr>
            <table class="prf-info-table">
                <tr>
                    <td><strong>Requestor:</strong> ${escapeHtml(item.dataset.sender)}</td>
                    <td><strong>Date:</strong> ${escapeHtml(item.dataset.date)}</td>
                </tr>
                <tr>
                    <td><strong>Category:</strong> ${escapeHtml(item.dataset.category)}</td>
                    <td><strong>Status:</strong> Approved</td>
                </tr>
                <tr>
                    <td colspan="2"><strong>Department:</strong> ${escapeHtml(item.dataset.department)}</td>              
                </tr>
                <tr>
                    <td colspan="2"><strong>Budget Status:</strong> ${escapeHtml(item.dataset.budgetStatus)}</td>              
                </tr>
            </table>

            <h3 class="section-title">Requested Items</h3>
            <table class="prf-items-table">
                <thead>
                    <tr><th>Item</th><th>Quantity</th><th>Unit</th><th>Unit Price</th><th>Total</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td>${escapeHtml(item.dataset.item)}</td>
                        <td>${escapeHtml(item.dataset.quantity)}</td>
                        <td>${escapeHtml(item.dataset.unit)}</td>
                        <td>${escapeHtml(item.dataset.unitPrice)}</td>
                        <td>${escapeHtml(item.dataset.total)}</td>
                    </tr>
                </tbody>
            </table>

            <div class="total-amount-box"><strong>Total Amount:</strong> PHP ${escapeHtml(item.dataset.total)}</div>

            <h3 class="section-title">Particulars / Remarks</h3>
            <div class="prf-particulars">${escapeHtml(item.dataset.particulars).replace(/\n/g,'<br>')}</div>

            <div class="approval-note">
                <strong>Approved By:</strong> VP for Finance
            </div>

        </div>

        <button onclick="openPrintModal()" class="print-button">
            <i class="fa fa-print"></i> Print
        </button>
        `;
        
    });
});

// PRINT MODAL
function openPrintModal() {
    const modal = document.getElementById('printModal');
    const frame = document.getElementById('printFrame');
    const emailBody = document.getElementById("emailBody").innerHTML;

    frame.srcdoc = `
        <html>
            <head>
                <title>Print Preview</title>
                <style>
                    body { font-family: Arial, sans-serif; padding:20px; }
                    .print-button { display: none !important; }
                    .prf-container { border:1px solid #5d5d5dff; padding:20px; border-radius:6px; }
                    .prf-titles { text-align:center; font-size:25px; margin-bottom:25px; margin-top:10px; color:#333; }
                    .prf-info-table, .prf-items-table { font-size:15px; width:100%; border-collapse: collapse; margin-bottom:15px;  color:#333; }
                    .prf-info-table td, .prf-items-table th, .prf-items-table td { border:1px solid #333; padding:6px 8px;  color:#333; }
                    .prf-items-table th, .prf-items-table td { text-align:center;  color:#333;}
                    .total-amount-box { text-align:right; font-size:16px; font-weight:bold; margin-top:10px;  color:#333; }
                    .prf-particulars { padding:8px; border:1px solid #333; min-height:50px; background:#f8f8f8; }
                    .approval-note {  color:#333; margin-top:15px; padding:5px; border-radius:4px; background:#e4f6e5; font-weight:bold; }
                    .section-title { font-size:16px; margin:12px 0 6px; color:#333; }
                </style>
            </head>
            <body>${emailBody}</body>
        </html>
    `;

    modal.style.display = "flex";
}

function closePrintModal() { document.getElementById('printModal').style.display = "none"; }
function printDocument() {
    const frameWindow = document.getElementById('printFrame').contentWindow;
    frameWindow.focus();
    frameWindow.print();
}
</script>

<!-- PRINT MODAL -->
<div id="printModal" 
    style="position:fixed; inset:0; background:rgba(108, 108, 108, 0.5); display:none; align-items:center; justify-content:center;">
    <div style="background:white; width:850px; height:90vh; padding:20px; border-radius:6px; overflow:auto;">
        <div style="display:flex; justify-content:space-between; margin-bottom:10px; margin-top:10px;">
            <h2>Print Preview</h2>
            <button onclick="closePrintModal()" style="padding:5px 10px; margin-top:15px;">Close</button>
        </div>
        <iframe id="printFrame" style="width:100%; height:100vh; border:1px solid #ccc;"></iframe>
        <button onclick="printDocument()" 
            style="margin-top:10px; width:100%; background:#007bff; color:white; padding:10px; border:none; border-radius:4px;">
            Print
        </button>
    </div>
</div>

</body>
</html>
