<?php 
session_start(); 
$conn = mysqli_connect("localhost", "root", "", "inventory_db2"); 
if (!$conn) { die("Connection failed: " . mysqli_connect_error()); } 

/* ============================================================
   ✅ HANDLE ACTIONS (Approve / Decline / Send to Budget Monitoring)
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) { 
    $id = intval($_POST['id']); 
    $action = $_POST['action']; 

    /* ---------------------- UPDATE STATUS --------------------- */
    if ($action === 'update_status') { 
        $status = $_POST['status']; 
        $category = $_POST['category'] ?? null; 

        $stmt = $conn->prepare("UPDATE request_finance SET status = ?, category = ? WHERE finance_id = ?"); 
        $stmt->bind_param("ssi", $status, $category, $id); 
        echo $stmt->execute() ? "updated" : "update_error"; 
        exit(); 
    } 

    /* ------------------- SEND TO BUDGET MONITORING ------------------ */
    if ($action === 'send_to_accounting') { 
        $get = $conn->prepare("
            SELECT r.*, u.first_name, u.middle_name, u.last_name, u.department
            FROM request_finance r
            LEFT JOIN users_info u ON r.user_id = u.id
            WHERE r.finance_id = ?
        ");
        $get->bind_param("i", $id);
        $get->execute();
        $row = $get->get_result()->fetch_assoc();

        if (!$row) { echo "not_found"; exit(); }
        if ($row['status'] !== 'Approved') { echo "not_approved"; exit(); }

        $fullname     = trim($row['first_name']." ".$row['middle_name']." ".$row['last_name']);
        $title        = $row['req_title'];
        $sender       = $fullname;
        $item         = $row['req_title'];
        $quantity     = $row['quantity'];
        $unit         = $row['unit'];
        $unit_price   = $row['unit_price'];
        $particulars  = $row['particulars'];
        $total_amount = $row['total_amount'];
        $request_date = $row['date'];
        $category     = $row['category'] ?? '';

        // Insert into Budget Monitoring ONLY
        $insertBudget = $conn->prepare("
            INSERT INTO finance_requests
            (title, sender, item, quantity, unit, unit_price, particulars, total_amount, request_date, status, current_department, category)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'Budget Monitoring', ?)
        ");
        $insertBudget->bind_param(
            "sssisdssss",
            $title,
            $sender,
            $item,
            $quantity,
            $unit,
            $unit_price,
            $particulars,
            $total_amount,
            $request_date,
            $category
        );
        $budgetResult = $insertBudget->execute();

        echo $budgetResult ? "sent" : "insert_error";
        exit();
    }
} 

/* ============================================================
   ✅ FETCH REQUESTS FOR ACCOUNTING PAGE
   ============================================================ */
$search = $_GET['search'] ?? ''; 
$statusFilter = $_GET['status'] ?? ''; 
$selectedId = $_GET['selected'] ?? null;

$query = "
    SELECT r.*, u.first_name, u.middle_name, u.last_name, u.department
    FROM request_finance r
    LEFT JOIN users_info u ON r.user_id = u.id
    WHERE r.current_department = 'Accounting'
";

if (!empty($search)) {
    $safe = mysqli_real_escape_string($conn, $search);
    $query .= " AND (r.req_title LIKE '%$safe%' OR u.first_name LIKE '%$safe%' OR u.last_name LIKE '%$safe%')";
}

if (!empty($statusFilter)) {
    $safe = mysqli_real_escape_string($conn, $statusFilter);
    $query .= " AND r.status = '$safe'";
}

$query .= " ORDER BY r.date DESC";
$result = $conn->query($query);

$emails = [];
while ($row = $result->fetch_assoc()) {
    $fullname = trim($row['first_name']." ".$row['middle_name']." ".$row['last_name']);
    $emails[] = [
        'id' => $row['finance_id'],
        'sender' => $fullname,
        'department' => $row['department'],
        'title' => $row['req_title'],
        'quantity' => $row['quantity'],
        'unit' => $row['unit'],
        'unit_price' => $row['unit_price'],
        'total_amount' => $row['total_amount'],
        'request_date' => $row['date'],
        'particulars' => $row['particulars'],
        'status' => $row['status'] ?: 'Pending',
        'category' => $row['category'] ?? ''
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Finance | IMRS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="Finance.css?v=<?php echo time();?>">
<style>
.send-btn { background: linear-gradient(90deg,#007bff,#00c6ff); color:#fff; border:none; padding:10px 18px; border-radius:8px; font-weight:600; cursor:pointer; transition:0.3s;}
.send-btn:hover { background:linear-gradient(90deg,#0062cc,#00a3e0); transform:scale(1.05);}
.approve-btn, .decline-btn { padding:10px 18px; border-radius:8px; font-weight:600; cursor:pointer; border:none; transition:0.3s; }
.approve-btn { background:#28a745; color:#fff; } .approve-btn:hover { background:#218838; transform:scale(1.05); }
.decline-btn { background:#dc3545; color:#fff; } .decline-btn:hover { background:#c82333; transform:scale(1.05); }
</style>
</head>
<body>
<div class="container">
<header>
<div class="header-left"> 
     <div class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></div>
     <div class="logo"><div class="icon-container"><i class="fa-solid fa-layer-group"></i></div><span>IMRS</span></div>
</div>
<div class="header-right"><img src="images/image.png" alt="profile-pic"></div>
</header>

<div class="content-area">
<aside class="sidebar">
<ul class="links">
<li><a href="Finance.php" class="active"><i class="fas fa-file-invoice"></i><span>Accounting</span></a></li>
<li><a href="Profile3.php"><i class="fas fa-user"></i><span>Profile</span></a></li>
<li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Log out</span></a></li>
</ul>
</aside>

<main class="main-content">
<div class="header-controls">
<form method="GET" id="filterForm">
<input type="text" name="search" placeholder="Search sender or title..." value="<?php echo htmlspecialchars($search); ?>">
<select name="status" onchange="document.getElementById('filterForm').submit()">
<option value="">All Status</option>
<option value="Pending" <?php if($statusFilter=="Pending") echo 'selected'; ?>>Pending</option>
<option value="Approved" <?php if($statusFilter=="Approved") echo 'selected'; ?>>Approved</option>
<option value="Declined" <?php if($statusFilter=="Declined") echo 'selected'; ?>>Declined</option>
</select>
<button type="submit">Search</button>
</form>
</div>

<div class="horizontal-layout" style="display:flex; gap:24px;">
    <div class="email-list" style="flex:1; max-width:380px;">
        <?php if (!empty($emails)): ?>
            <?php foreach ($emails as $email): ?>
            <div class="email-item"
                data-id="<?php echo $email['id'];?>"
                data-title="<?php echo htmlspecialchars($email['title']);?>"
                data-sender="<?php echo htmlspecialchars($email['sender']);?>"
                data-department="<?php echo htmlspecialchars($email['department']);?>"
                data-quantity="<?php echo htmlspecialchars($email['quantity']);?>"
                data-unit="<?php echo htmlspecialchars($email['unit']);?>"
                data-unitprice="<?php echo htmlspecialchars($email['unit_price']);?>"
                data-totalamount="<?php echo htmlspecialchars($email['total_amount']);?>"
                data-date="<?php echo htmlspecialchars($email['request_date']);?>"
                data-particulars="<?php echo htmlspecialchars($email['particulars']);?>"
                data-status="<?php echo htmlspecialchars($email['status']);?>"
                data-category="<?php echo htmlspecialchars($email['category']);?>"
            >
                <div class="email-title">
                    <strong>Purchase Request from <?php echo htmlspecialchars($email['department'] ?? "IT"); ?></strong>
                </div>
                <div class="email-from">
                    <small>From: <?php echo htmlspecialchars($email['sender']); ?></small>
                </div>
                <div class="email-status">
                    <span class="status-<?php echo strtolower($email['status']); ?>">
                        <?php echo htmlspecialchars($email['status']); ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="padding:20px;">No Accounting requests found.</p>
        <?php endif; ?>
    </div>

    <div class="email-body" id="emailBody" style="flex:2;">
        <p>Select a request to view details.</p>
    </div>
</div>
</main>
</div>
</div>

<script>
// Sidebar toggle
const sidebar = document.querySelector(".sidebar");
document.getElementById("menuToggle").addEventListener("click", e => {
    e.stopPropagation();
    sidebar.classList.toggle("open");
    document.body.classList.toggle("sidebar-open", sidebar.classList.contains("open"));
});
document.addEventListener("click", e => {
    if(sidebar.classList.contains("open") && !sidebar.contains(e.target) && e.target.id !== "menuToggle"){
        sidebar.classList.remove("open");
        document.body.classList.remove("sidebar-open");
    }
});

// Helper to escape HTML
const escapeHtml = str => str ? str.replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;") : "";

// Get sent requests from localStorage
let sentRequests = JSON.parse(localStorage.getItem('sentRequests') || '[]');

// Render email details
function renderEmailDetails(item){
    const bodyDiv = document.getElementById('emailBody');
    const id = item.dataset.id;
    const title = escapeHtml(item.dataset.title);
    const sender = escapeHtml(item.dataset.sender);
    const dept = escapeHtml(item.dataset.department || 'IT');
    const date = escapeHtml(item.dataset.date);
    const quantity = escapeHtml(item.dataset.quantity);
    const unit = escapeHtml(item.dataset.unit);
    const unitPrice = escapeHtml(item.dataset.unitprice);
    const total = escapeHtml(item.dataset.totalamount);
    const particulars = escapeHtml(item.dataset.particulars).replace(/\n/g,"<br>");
    const status = item.dataset.status || 'Pending';
    const category = item.dataset.category || '';
    const sent = sentRequests.includes(id);

    bodyDiv.innerHTML = `
    <div class="prf-container">
        <h2 class="prf-title">PURCHASE REQUISITION FORM</h2>
        <p class="prf-subtitle">Purchase Request from ${dept}</p>
        <hr>
        <table class="prf-info-table">
            <tr><td><strong>Requestor:</strong> ${sender}</td><td><strong>Department:</strong> ${dept}</td><td><strong>Date:</strong> ${date}</td></tr>
            <tr><td><strong>Status:</strong> <span id="statusLabel">${status}</span></td></tr>
        </table>
        <h3 class="section-title">Requested Items</h3>
        <table class="prf-items-table">
            <thead><tr><th>Item</th><th>Quantity</th><th>Unit</th><th>Unit Price</th><th>Total</th></tr></thead>
            <tbody><tr><td>${title}</td><td>${quantity}</td><td>${unit}</td><td>${unitPrice}</td><td>${total}</td></tr></tbody>
        </table>
        <div class="total-amount-box"><strong>Total Amount:</strong> PHP ${total}</div>
        <h3 class="section-title">Particulars / Remarks</h3><div class="prf-particulars">${particulars}</div>
        <h3 class="section-title">Category:</h3>
        <select id="category" class="prf-select">
            <option value="">Select Category</option>
            <option value="Supplies" ${category==="Supplies"?"selected":""}>Supplies</option>
            <option value="Equipment" ${category==="Equipment"?"selected":""}>Equipment</option>
            <option value="Maintenance" ${category==="Maintenance"?"selected":""}>Maintenance</option>
            <option value="Travel" ${category==="Travel"?"selected":""}>Travel</option>
            <option value="Other" ${category==="Other"?"selected":""}>Other</option>
        </select>
        <div class="prf-buttons" id="buttonContainer">
            ${status === "Approved" && !sent
                ? `<button class="send-btn" onclick="sendToAccounting(${id})">Send to Budget Monitoring</button>`
                : ''}
            ${status !== "Approved" ? `<button class="approve-btn" onclick="approveRequest(${id})">Approve</button>
                                        <button class="decline-btn" onclick="declineRequest(${id})">Decline</button>` : ''}
        </div>
    </div>
    `;
}

// Attach click handlers
document.querySelectorAll('.email-item').forEach(item=>{
    item.addEventListener('click',()=>{
        document.querySelectorAll('.email-item').forEach(i=>i.classList.remove('active'));
        item.classList.add('active');
        renderEmailDetails(item);
    });
});

// Approve / Decline functions
function approveRequest(id){ const cat=document.getElementById('category')?.value||''; updateStatus(id,'Approved',cat);}
function declineRequest(id){ const cat=document.getElementById('category')?.value||''; updateStatus(id,'Declined',cat);}
function updateStatus(id,status,category){
    fetch('Finance.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`action=update_status&id=${id}&status=${status}&category=${encodeURIComponent(category)}`})
    .then(r=>r.text()).then(res=>{
        if(res==='updated'){
            document.getElementById('statusLabel').textContent=status;
            const span = document.querySelector(`.email-item[data-id='${id}'] .email-status span`);
            if(span){span.textContent=status; span.className=`status-${status.toLowerCase()}`;}
            const btn = document.getElementById('buttonContainer');
            if(btn){
                if(status==='Approved' && !sentRequests.includes(id)) btn.innerHTML=`<button class="send-btn" onclick="sendToAccounting(${id})">Send to Budget Monitoring</button>`;
                else if(status!=='Approved') btn.innerHTML=`<button class="approve-btn" onclick="approveRequest(${id})">Approve</button>
                                   <button class="decline-btn" onclick="declineRequest(${id})">Decline</button>`;
            }
        } else alert('Error updating status: '+res);
    }).catch(err=>console.error(err));
}

// Send to Budget Monitoring
function sendToAccounting(id){
    fetch('Finance.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`action=send_to_accounting&id=${id}`
    })
    .then(r=>r.text())
    .then(res=>{
        if(res==='sent'){
            alert('Request sent to Budget Monitoring');

            // Add to localStorage so it persists on reload
            if(!sentRequests.includes(String(id))){
                sentRequests.push(String(id));
                localStorage.setItem('sentRequests', JSON.stringify(sentRequests));
            }

            // Re-render details so button disappears
            const item = document.querySelector(`.email-item[data-id='${id}']`);
            if(item){
                renderEmailDetails(item);
                const span = item.querySelector('.email-status span');
                if(span){ span.textContent = 'Approved'; span.className = 'status-approved'; }
            }
        } else if(res==='not_approved') {
            alert('You can only send approved requests.');
        } else {
            alert('Error sending request: '+res);
        }
    })
    .catch(err=>console.error(err));
}

// Auto-open last selected
window.addEventListener('DOMContentLoaded',()=>{
    const selectedId='<?php echo $selectedId;?>';
    if(selectedId){
        const item=document.querySelector(`.email-item[data-id='${selectedId}']`);
        if(item){ item.classList.add('active'); renderEmailDetails(item);}
    }
});
</script>
</body>
</html>
