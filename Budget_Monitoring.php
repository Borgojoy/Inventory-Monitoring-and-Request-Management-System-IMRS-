<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// --- Handle POST actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $id = intval($_POST['id'] ?? 0);

    // --- Update status ---
    if ($action === 'update_status') {
        $status = trim($_POST['status'] ?? '');
        $budget_status = trim($_POST['budget_status'] ?? '');
        if (!in_array($status, ['Approved', 'Declined', 'Pending'])) {
            echo "invalid_status"; exit();
        }
        if ($status === 'Declined') $budget_status = 'Not in Budget';

        $stmt = $conn->prepare("UPDATE finance_requests SET status=?, budget_status=? WHERE id=? AND current_department='Budget Monitoring'");
        $stmt->bind_param("ssi", $status, $budget_status, $id);
        echo $stmt->execute() ? "updated" : "update_error";
        exit();
    }

    // --- Approve request ---
    if ($action === 'approve_request') {
        $budget_status = trim($_POST['budget_status'] ?? '');
        if (!in_array($budget_status, ['Within Budget', 'Not in Budget'])) {
            echo "invalid_budget_status"; exit();
        }
        $stmt = $conn->prepare("UPDATE finance_requests SET status='Approved', budget_status=? WHERE id=? AND current_department='Budget Monitoring'");
        $stmt->bind_param("si", $budget_status, $id);
        echo $stmt->execute() ? "approved" : "update_error";
        exit();
    }

    // --- Send to Accountant ---
    if ($action === 'send_to_accountant') {
        $get = $conn->prepare("SELECT * FROM finance_requests WHERE id=? AND current_department='Budget Monitoring'");
        $get->bind_param("i", $id);
        $get->execute();
        $row = $get->get_result()->fetch_assoc();
        if (!$row) { echo "not_found"; exit(); }
        if (trim($row['status']) !== 'Approved') { echo "not_approved"; exit(); }

        $check = $conn->prepare("SELECT id FROM accounting_requests WHERE title=? AND sender=? AND request_date=?");
        $check->bind_param("sss", $row['title'], $row['sender'], $row['request_date']);
        $check->execute();
        if($check->get_result()->num_rows > 0){ echo "already_sent"; exit(); }

        $approved_budget_status = $row['budget_status'] ?: "Within Budget";
        $insert = $conn->prepare("INSERT INTO accounting_requests
            (title, sender, item, quantity, unit, unit_price, total_amount, request_date, particulars, status, current_department, category, budget_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'Accounting', ?, ?)");
        $insert->bind_param(
            "sssisdsssss", 
            $row['title'],
            $row['sender'],
            $row['item'],
            $row['quantity'],
            $row['unit'],
            $row['unit_price'],
            $row['total_amount'],
            $row['request_date'],
            $row['particulars'],
            $row['category'],
            $approved_budget_status
        );

        if ($insert->execute()) {
            // Removed history update
            echo "sent_accountant";
        } else {
            echo "insert_error: " . $conn->error;
        }
        exit();
    }
}

// --- Fetch requests ---
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$query = "SELECT finance_requests.id, 
                 finance_requests.title,
                 finance_requests.sender,
                 finance_requests.item,
                 finance_requests.quantity,
                 finance_requests.unit,
                 finance_requests.unit_price,
                 finance_requests.total_amount,
                 finance_requests.request_date,
                 finance_requests.particulars,
                 finance_requests.status,
                 finance_requests.category,
                 finance_requests.budget_status,
                 finance_requests.current_department,
                 COALESCE(users_info.department, 'Unknown') as department
          FROM finance_requests 
          LEFT JOIN users_info 
          ON finance_requests.sender = TRIM(CONCAT_WS(' ', users_info.first_name, users_info.middle_name, users_info.last_name))
          WHERE finance_requests.current_department = 'Budget Monitoring'";

if (!empty($search)) {
    $safe = mysqli_real_escape_string($conn, $search);
    $query .= " AND (finance_requests.title LIKE '%$safe%' OR finance_requests.sender LIKE '%$safe%' OR finance_requests.category LIKE '%$safe%')";
}
if (!empty($statusFilter)) {
    $safe = mysqli_real_escape_string($conn, $statusFilter);
    $query .= " AND finance_requests.status='$safe'";
}

$query .= " GROUP BY finance_requests.id ORDER BY finance_requests.request_date DESC";
$result = $conn->query($query);

$emails = [];
while ($row = $result->fetch_assoc()) {
    $row['status'] = trim($row['status'] ?? 'Pending');
    $row['budget_status'] = trim($row['budget_status'] ?? '');
    $emails[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Budget Monitoring | IMRS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link rel="stylesheet" href="Budget_Monitoring.css?v=<?php echo time();?>">
</head>
<body>
<div class="container">
<header>
    <div class="header-left">
        <div class="logo"><div class="icon-container"><i class="fa-solid fa-layer-group"></i></div><span>IMRS</span></div>
    </div>
    <div class="header-right"><img src="images/image.png" alt="profile-pic" ></div>
</header>

<div class="content-area">
<aside class="sidebar">
<ul class="links">
    <li><a href="Budget_Monitoring.php" class="active"><i class="fas fa-coins"></i><span>Budget Monitoring</span></a></li>
    <li><a href="Profile4.php"><i class="fas fa-user"></i><span>Profile</span></a></li>
    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Log out</span></a></li>
</ul>
</aside>

<main class="main-content">
<div class="header-controls">
<form method="GET" id="filterForm">
    <input type="text" name="search" placeholder="Search sender, title, category..." value="<?php echo htmlspecialchars($search); ?>">
    <select name="status" onchange="document.getElementById('filterForm').submit()">
        <option value="">All Status</option>
        <option value="Pending" <?php if($statusFilter==="Pending") echo 'selected'; ?>>Pending</option>
        <option value="Approved" <?php if($statusFilter==="Approved") echo 'selected'; ?>>Approved</option>
        <option value="Declined" <?php if($statusFilter==="Declined") echo 'selected'; ?>>Declined</option>
    </select>
    <button type="submit">Search</button>
</form>
</div>

<div class="horizontal-layout" style="display:flex; gap:24px;">
    <div class="email-list" style="flex:1; max-width:380px;">
        <?php if (!empty($emails)): ?>
            <?php foreach ($emails as $email): 
                $statusClass = strtolower($email['status']);
            ?>
            <div class="email-item request-card"
                data-id="<?php echo (int)$email['id']; ?>"
                data-title="<?php echo htmlspecialchars($email['title']); ?>"
                data-item="<?php echo htmlspecialchars($email['item']); ?>"
                data-sender="<?php echo htmlspecialchars($email['sender']); ?>"
                data-quantity="<?php echo htmlspecialchars($email['quantity']); ?>"
                data-unit="<?php echo htmlspecialchars($email['unit']); ?>"
                data-unit-price="<?php echo htmlspecialchars($email['unit_price']); ?>"
                data-total="<?php echo htmlspecialchars($email['total_amount']); ?>"
                data-date="<?php echo htmlspecialchars($email['request_date']); ?>"
                data-particulars="<?php echo htmlspecialchars($email['particulars'] ?? ''); ?>"
                data-status="<?php echo htmlspecialchars($email['status']); ?>"
                data-category="<?php echo htmlspecialchars($email['category'] ?? ''); ?>"
                data-department="<?php echo htmlspecialchars($email['department'] ?? 'Unknown'); ?>"
                data-budget-status="<?php echo htmlspecialchars($email['budget_status']); ?>"
            >
                <div class="card-title"><strong>Purchase Request from <?php echo htmlspecialchars($email['department'] ?? "Unknown"); ?></strong></div>
                <div>From: <?php echo htmlspecialchars($email['sender']); ?></div>
                <div style="margin-top:8px;">
                    <span class="card-status status-<?php echo $statusClass; ?>"><?php echo htmlspecialchars($email['status']); ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="padding:20px;">No Budget Monitoring requests found.</p>
        <?php endif; ?>
    </div>

    <div class="email-body" id="emailBody" style="flex:1;">
        <p>Select a request to view details.</p>
    </div>
</div>
</main>
</div>
</div>

<script>
let sentRequests = JSON.parse(localStorage.getItem('sentBudgetRequests') || '[]');

// Helper to escape HTML
function escapeHtml(unsafe){
    return unsafe?String(unsafe).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;"):"";
}

// Normalize status
function normalizeStatus(raw){
    let s=(raw||'Pending').trim();
    if(s.toLowerCase()==='approved') return 'Approved';
    if(s.toLowerCase()==='declined') return 'Declined';
    return 'Pending';
}

// Mark clicked card active
function markActiveCard(clicked){
    document.querySelectorAll('.email-item').forEach(el=>el.classList.remove('active'));
    if(clicked) clicked.classList.add('active');
}

// Attach click handlers
function attachListHandlers(){
    document.querySelectorAll('.email-item').forEach(item=>{
        item.removeEventListener('click',handleItemClick);
        item.addEventListener('click',handleItemClick);
    });
}

// Handle item click
function handleItemClick(){
    const item=this;
    markActiveCard(item);

    const id=parseInt(item.dataset.id,10);
    const status=normalizeStatus(item.dataset.status);
    const budgetStatus=item.dataset.budgetStatus||'';

    const withinChecked=budgetStatus==='Within Budget'?'checked':'';
    const notInChecked=budgetStatus==='Not in Budget'?'checked':'';

    const alreadySent = sentRequests.includes(String(id));

    document.getElementById('emailBody').innerHTML=`
    <div class="prf-container">
        <h2 class="prf-title">PURCHASE REQUISITION FORM</h2>
        <p class="prf-subtitle">Purchase Request from ${escapeHtml(item.dataset.department)}</p>
        <hr>
        <table class="prf-info-table" style="width:100%;">
            <tr>
                <td><strong>Requestor:</strong> ${escapeHtml(item.dataset.sender)}</td>
                <td><strong>Date:</strong> ${escapeHtml(item.dataset.date)}</td>
            </tr>
            <tr>
                <td><strong>Department:</strong> ${escapeHtml(item.dataset.department)}</td>
                <td><strong>Status:</strong> <span id="statusLabel">${escapeHtml(status)}</span></td>
            </tr>
            <tr>
                <td><strong>Category:</strong> ${escapeHtml(item.dataset.category)}</td>
                <td colspan="2">
                    <strong>Budget Classification:</strong><br>
                    <div class="budget-checkboxes" style="margin-top:6px;">
                        <label><input type="checkbox" id="withinBudget" ${withinChecked}> Within the Budget</label>
                        <label><input type="checkbox" id="notInBudget" ${notInChecked}> Not in the Budget</label>
                    </div>
                </td>
            </tr>
        </table>

        <h3 class="section-title">Requested Items</h3>
        <table class="prf-items-table"><thead><tr><th>Item</th><th>Quantity</th><th>Unit</th><th>Unit Price</th><th>Total</th></tr></thead>
        <tbody><tr>
            <td>${escapeHtml(item.dataset.item)}</td>
            <td>${escapeHtml(item.dataset.quantity)}</td>
            <td>${escapeHtml(item.dataset.unit)}</td>
            <td>${escapeHtml(item.dataset.unitPrice)}</td>
            <td>${escapeHtml(item.dataset.total)}</td>
        </tr></tbody></table>

        <div class="total-amount-box"><strong>Total Amount:</strong> PHP ${escapeHtml(item.dataset.total)}</div>
        <h3 class="section-title">Particulars / Remarks</h3>
        <div class="prf-particulars">${escapeHtml(item.dataset.particulars).replace(/\n/g,"<br>")||'No remarks'}</div>

        <div style="margin-top:12px;" class="prf-buttons" id="buttonContainer">
            ${status==='Approved' && !alreadySent
                ? `<button class="send-btn" onclick="sendToAccountant(${id})">Send to Accountant</button>`
                : status!=='Approved'
                    ? `<button class="approve-btn" onclick="approveRequest(${id})">Approve & Set Budget</button>
                       <button class="decline-btn" onclick="updateStatus(${id},'Declined')">Decline</button>`
                    : ''
            }
        </div>
    </div>`;

    const withinEl=document.getElementById('withinBudget');
    const notInEl=document.getElementById('notInBudget');
    if(withinEl && notInEl){
        withinEl.addEventListener('change',()=>{if(withinEl.checked) notInEl.checked=false;});
        notInEl.addEventListener('change',()=>{if(notInEl.checked) withinEl.checked=false;});
    }
}

// --- Approve request ---
function approveRequest(id){
    if(!id) return;
    const withinEl = document.getElementById('withinBudget');
    const notInEl = document.getElementById('notInBudget');
    if(!withinEl.checked && !notInEl.checked){
        alert("Select a budget classification before approving.");
        return;
    }
    const selectedBudget = withinEl.checked ? "Within Budget" : "Not in Budget";
    fetch('Budget_Monitoring.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`action=approve_request&id=${encodeURIComponent(id)}&budget_status=${encodeURIComponent(selectedBudget)}`
    })
    .then(r=>r.text())
    .then(res=>{
        if(res==='approved'){
            const card = document.querySelector(`.email-item[data-id="${id}"]`);
            if(card){ card.dataset.status='Approved'; card.dataset.budgetStatus=selectedBudget; const statusSpan=card.querySelector('.card-status'); if(statusSpan){statusSpan.textContent='Approved'; statusSpan.className='card-status status-approved';} }
            document.getElementById('statusLabel').textContent='Approved';
            document.getElementById('buttonContainer').innerHTML=`<button class="send-btn" onclick="sendToAccountant(${id})">Send to Accountant</button>`;
            alert('Request approved and budget saved.');
        } else alert('Error: '+res);
    }).catch(err=>alert('Network error: '+err));
}

// --- Decline ---
function updateStatus(id,status){
    if(!id) return;
    const budgetStatus = status==='Declined' ? 'Not in Budget' : '';
    fetch('Budget_Monitoring.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`action=update_status&id=${encodeURIComponent(id)}&status=${encodeURIComponent(status)}&budget_status=${encodeURIComponent(budgetStatus)}`
    })
    .then(r=>r.text())
    .then(res=>{
        if(res==='updated'||res==='approved'){
            const card=document.querySelector(`.email-item[data-id="${id}"]`);
            if(card){ card.dataset.status=status; card.dataset.budgetStatus=budgetStatus; const statusSpan=card.querySelector('.card-status'); if(statusSpan){statusSpan.textContent=status; statusSpan.className='card-status status-'+status.toLowerCase();} }
            document.getElementById('statusLabel').textContent=status;
            document.getElementById('buttonContainer').innerHTML = status==='Declined' ? '' : `<button class="send-btn" onclick="sendToAccountant(${id})">Send to Accountant</button>`;
            alert(`Request ${status} and budget status updated.`);
        } else alert('Error updating status: '+res);
    }).catch(err=>alert('Network error: '+err));
}

// --- Send to Accountant ---
function sendToAccountant(id){
    if(!id || !confirm('Send this request to Accountant?')) return;
    fetch('Budget_Monitoring.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`action=send_to_accountant&id=${encodeURIComponent(id)}`
    })
    .then(r=>r.text()).then(res=>{
        if(res==='sent_accountant'){
            alert('Sent to Accountant!');

            // Add to localStorage
            if(!sentRequests.includes(String(id))){
                sentRequests.push(String(id));
                localStorage.setItem('sentBudgetRequests', JSON.stringify(sentRequests));
            }

            const card=document.querySelector(`.email-item[data-id="${id}"]`);
            if(card) card.remove();
            document.getElementById('emailBody').innerHTML='<p>Select a request to view details.</p>';
        } else if(res==='already_sent') alert('Already sent.');
        else if(res==='not_approved') alert('Only approved requests can be sent.');
        else alert('Error: '+res);
    }).catch(err=>alert('Network error: '+err));
}

// ------------------------------------------------------
// --- REMOVE ALREADY SENT REQUESTS ON PAGE LOAD ---
// ------------------------------------------------------
document.addEventListener("DOMContentLoaded", () => {
    sentRequests = JSON.parse(localStorage.getItem('sentBudgetRequests') || '[]');

    document.querySelectorAll(".email-item").forEach(card => {
        let id = card.dataset.id;

        if (sentRequests.includes(String(id))) {
            card.remove();
        }
    });
});

// Initialize click handlers
attachListHandlers();
</script>
</body>
</html>
