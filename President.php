<?php
session_start();
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) { die("Connection failed: " . mysqli_connect_error()); }

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $id = intval($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'approve') {
        // First, get the request details from president_requests table
        $get = $conn->prepare("SELECT * FROM president_request WHERE id=? AND status='Pending'");
        $get->bind_param("i", $id);
        $get->execute();
        $row = $get->get_result()->fetch_assoc();

        if (!$row) { echo "not_found_or_already_approved"; exit(); }

        $title = $row['title'];
        $sender = $row['sender'];
        $item = $row['item'];
        $quantity = $row['quantity'];
        $unit = $row['unit'];
        $unit_price = $row['unit_price'];
        $total_amount = $row['total_amount'];
        $request_date = $row['request_date'];
        $particulars = $row['particulars'];
        $category = $row['category'];
        $budget_status = !empty($row['budget_status']) ? $row['budget_status'] : 'Within Budget';

        // Insert the request into approve_requests table
        $insert = $conn->prepare("INSERT INTO approve_requests
            (title, sender, item, quantity, unit, unit_price, total_amount, request_date, particulars, status, current_department, category, budget_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Approved', 'Client', ?, ?)");

        $insert->bind_param(
            "sssisdsssss",
            $title,
            $sender,
            $item,
            $quantity,
            $unit,
            $unit_price,
            $total_amount,
            $request_date,
            $particulars,
            $category,
            $budget_status
        );

        if($insert->execute()){
            // Now update the status in the president_request table
            $update = $conn->prepare("UPDATE president_request SET status='Approved' WHERE id=?");
            $update->bind_param("i", $id);
            $update->execute();

            echo "sent_president";
        } else {
            echo "insert_error";
        }
        exit();
    }
}

// Fetch requests for displaying the list
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

// Ensure that you use a DISTINCT query
$query = "
SELECT DISTINCT pr.id, pr.title, pr.sender, pr.item, pr.quantity, pr.unit, pr.unit_price, pr.total_amount, pr.request_date,
       pr.status, pr.category, pr.budget_status, pr.particulars,
       COALESCE(ui.department, 'Unknown') AS department
FROM president_request pr
LEFT JOIN users_info ui 
  ON TRIM(CONCAT_WS(' ', ui.first_name, ui.middle_name, ui.last_name)) = pr.sender
";

$conditions = [];
if (!empty($search)) {
    $safe = mysqli_real_escape_string($conn, $search);
    $conditions[] = "(pr.title LIKE '%$safe%' OR pr.sender LIKE '%$safe%' OR pr.category LIKE '%$safe%')";
}
if (!empty($statusFilter)) {
    $safe = mysqli_real_escape_string($conn, $statusFilter);
    $conditions[] = "pr.status='$safe'";
}
if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY pr.request_date DESC";
$result = $conn->query($query);

$requests = [];
while ($row = $result->fetch_assoc()) {
    $row['status'] = trim($row['status'] ?? 'Pending');
    $row['particulars'] = $row['particulars'] ?? '';
    $row['budget_status'] = $row['budget_status'] ?? '';
    $row['department'] = $row['department'] ?? 'Unknown'; // Ensure department is available
    $requests[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>VP for Finance Panel | IMRS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="accountant.css?v=<?php echo time(); ?>">
    <style>
        .approve-btn { background:#28a745;color:#fff;border:none;padding:6px 12px;border-radius:5px;margin-right:6px;cursor:pointer; }
        .approve-btn:hover { background:#218838; }
        .decline-btn { background:#dc3545;color:#fff;border:none;padding:6px 12px;border-radius:5px;margin-right:6px;cursor:pointer; }
        .decline-btn:hover { background:#c82333; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div class="header-left">
                <div class="logo"><div class="icon-container"><i class="fa-solid fa-layer-group"></i></div><span>IMRS</span></div>
            </div>
            <div class="header-right"><img src="images/image.png" alt="profile-pic"></div>
        </header>

        <div class="content-area">
            <aside class="sidebar">
                <ul class="links">
                    <li><a href="President.php" class="active"><i class="fas fa-user-tie"></i><span>President</span></a></li>
                    <li><a href="History3.php"><i class="fas fa-clock-rotate-left"></i><span>History</span></a></li>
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
                        <?php if (!empty($requests)): ?>
                            <?php foreach ($requests as $req): 
                                $statusClass = strtolower($req['status']);
                            ?>
                                <div class="email-item request-card"
                                     data-id="<?php echo (int)$req['id']; ?>"
                                     data-title="<?php echo htmlspecialchars($req['title']); ?>"
                                     data-item="<?php echo htmlspecialchars($req['item']); ?>"
                                     data-sender="<?php echo htmlspecialchars($req['sender']); ?>"
                                     data-quantity="<?php echo htmlspecialchars($req['quantity']); ?>"
                                     data-unit="<?php echo htmlspecialchars($req['unit']); ?>"
                                     data-unit-price="<?php echo htmlspecialchars($req['unit_price']); ?>"
                                     data-total="<?php echo htmlspecialchars($req['total_amount']); ?>"
                                     data-date="<?php echo htmlspecialchars($req['request_date']); ?>"
                                     data-status="<?php echo htmlspecialchars($req['status']); ?>"
                                     data-category="<?php echo htmlspecialchars($req['category']); ?>"
                                     data-department="<?php echo htmlspecialchars($req['department']); ?>"
                                     data-budget-status="<?php echo htmlspecialchars($req['budget_status']); ?>"
                                     data-particulars="<?php echo htmlspecialchars($req['particulars']); ?>"
                                >
                                    <div class="card-title"><strong>Purchase Request from <?php echo htmlspecialchars($req['department']); ?></strong></div>
                                    <div>From: <?php echo htmlspecialchars($req['sender']); ?></div>
                                    <div style="margin-top:8px;">
                                        <span class="card-status status-<?php echo $statusClass; ?>"><?php echo htmlspecialchars($req['status']); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="padding:20px;">No requests found.</p>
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
        // Escape HTML function to avoid XSS
        function escapeHtml(unsafe){
            if(!unsafe) return '';
            return String(unsafe).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;").replace(/'/g,"&#039;");
        }

        function markActiveCard(clicked){
            document.querySelectorAll('.email-item').forEach(el=>el.classList.remove('active'));
            if(clicked) clicked.classList.add('active');
        }

        function attachListHandlers(){
            document.querySelectorAll('.email-item').forEach(item=>{item.removeEventListener('click', handleItemClick);item.addEventListener('click', handleItemClick);});
        }

        function handleItemClick(){
            const item=this;
            markActiveCard(item);

            const id=item.dataset.id;
            const title=escapeHtml(item.dataset.title);
            const sender=escapeHtml(item.dataset.sender);
            const department=escapeHtml(item.dataset.department);
            const itemName=escapeHtml(item.dataset.item);
            const quantity=escapeHtml(item.dataset.quantity);
            const unit=escapeHtml(item.dataset.unit);
            const unitPrice=escapeHtml(item.dataset.unitPrice);
            const total=escapeHtml(item.dataset.total);
            const requestDate=escapeHtml(item.dataset.date);
            const status=escapeHtml(item.dataset.status);
            const category=escapeHtml(item.dataset.category);
            const budgetStatus=escapeHtml(item.dataset.budgetStatus);
            const particulars=escapeHtml(item.dataset.particulars||'');

            const bodyDiv=document.getElementById('emailBody');

            bodyDiv.innerHTML=`<div class="prf-container">
                    <h2 class="prf-title">PURCHASE REQUISITION FORM</h2>
                    <p class="prf-subtitle">Purchase Request from ${department||'Unknown'}</p>
                    <hr>
                    <table class="prf-info-table" style="width:100%;margin-bottom:12px;">
                        <tr><td><strong>Requestor:</strong> ${sender}</td><td><strong>Date:</strong> ${requestDate}</td></tr>
                        <tr><td><strong>Category:</strong> ${category}</td><td><strong>Status:</strong> <span id="statusLabel">${status}</span></td></tr>
                        <tr><td colspan="2"><strong>Department:</strong> ${department}</td></tr>
                        <tr><td colspan="2"><strong>Budget Status:</strong> ${budgetStatus||'<small>Not set</small>'}</td></tr>
                    </table>
                    <h3 class="section-title">Requested Items</h3>
                    <table class="prf-items-table" style="width:100%;">
                        <thead><tr><th>Item</th><th>Quantity</th><th>Unit</th><th>Unit Price</th><th>Total</th></tr></thead>
                        <tbody><tr><td>${title||itemName}</td><td>${quantity}</td><td>${unit}</td><td>${unitPrice}</td><td>${total}</td></tr></tbody>
                    </table>
                    <div class="total-amount-box"><strong>Total Amount:</strong> PHP ${total}</div>
                    <h3 class="section-title">Particulars / Remarks</h3>
                    <div class="prf-particulars">${particulars.replace(/\n/g,"<br>")||'<em>No remarks</em>'}</div>
                    ${status === 'Pending' ? `
                    <div style="margin-top:12px;">
                        <button class="approve-btn" onclick="approveRequest(${id})">Approve</button>
                    </div>` : ''}
                </div>`;
        }
function approveRequest(id){
    if(!confirm('Approve this request?')) return;

    fetch('',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`action=approve&id=${encodeURIComponent(id)}`
    })
    .then(r=>r.text())
    .then(res=>{
        if(res==='sent_president'){
            alert('Request Approved!');
            // Update current card
            const statusLabel=document.getElementById('statusLabel');
            if(statusLabel) statusLabel.textContent='Approved';

            const btn=document.querySelector('.approve-btn');
            if(btn) btn.remove();

            const activeCard=document.querySelector('.email-item.active .card-status');
            if(activeCard){
                activeCard.textContent='Approved';
                activeCard.className='card-status status-approved';
            }

            // ✅ Notify client dashboard
            const userKey = 'requestsUpdated';
            localStorage.setItem(userKey, JSON.stringify({requestId: id, timestamp: Date.now()}));

        } else {
            alert('Error approving request: '+res);
        }
    })
    .catch(err=>alert('Network error: '+err));
}


        attachListHandlers();
    </script>
</body>
</html>
