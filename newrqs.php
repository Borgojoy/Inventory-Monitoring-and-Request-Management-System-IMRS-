<?php
session_start();

// --- Database Connection ---
$conn = mysqli_connect("localhost", "root", "", "inventory_db2");
if (!$conn) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed']);
    exit();
}

// --- Handle JSON POST Request ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'User not logged in']);
        exit();
    }

    $user_id = $_SESSION['user_id'];

    // Read JSON body
    $data = json_decode(file_get_contents('php://input'), true);
    $requests = $data['requests'] ?? [];

    if (empty($requests)) {
        echo json_encode(['status' => 'error', 'message' => 'No requests found']);
        exit();
    }

    // Prepare SQL (match your table structure)
    $sql = "INSERT INTO request_ord (user_id, req_title, quantity, unit, date, particulars) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'SQL prepare failed: ' . mysqli_error($conn)]);
        exit();
    }

    foreach ($requests as $req) {
        $req_title = $req['request_title'] ?? '';
        $quantity = (int)($req['quantity'] ?? 0);
        $unit = $req['unit'] ?? '';
        $date = $req['date'] ?? '';
        $particulars = $req['particulars'] ?? '';

        mysqli_stmt_bind_param($stmt, "isisss", $user_id, $req_title, $quantity, $unit, $date, $particulars);
        mysqli_stmt_execute($stmt);
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    echo json_encode(['status' => 'success', 'message' => 'Requests submitted successfully!']);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>INVENTORY MONITORING AND REQUEST MANAGEMENT SYSTEM</title>
<link rel="stylesheet" href="new_req.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" crossorigin="anonymous" />
</head>
<body>
<div class="container">
<header> 
    <div class="header-left">
        <div class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </div>
        <div class="logo">
            <div class="icon-container">
                <i class="fa-solid fa-layer-group"></i>
            </div> 
            <span>IMRS</span>
        </div>
    </div>
</header>

<div class="content-area">
    <aside class="sidebar">
        <ul class="links">
            <li><a href="newrqs.php" class="first-link"><i class="fas fa-plus-circle"></i><span>New Request</span></a></li>
            <li><a href="Clients.php"><i class="fas fa-bar-chart"></i><span> Dashboard</span></a></li>
            <li><a href="Profile.php"><i class="fas fa-user"></i><span> User Profile</span></a></li>
            <li><a href="myreq.php"><i class="fas fa-file-invoice"></i><span> My Requests</span></a></li>
            <li><a href="Email.php"><i class="fas fa-mail-bulk"></i><span> Emails</span></a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i><span> Log out</span></a></li>
        </ul>
    </aside>

    <main class="main-content">
        <h1>Requisition Form</h1>
        <div class="sub-title">Fill out the form below to submit your request. All fields marked with * are required.</div>

        <div class="table-container">
            <div class="form-container">
                <div class="form-field">
                    <label for="request_dsc">Request Title *</label>
                    <input type="text" id="request_dsc" placeholder="Brief title for your request" name="request_dsc" required>
                </div>  
            </div>

            <div class="form-container1">
                <div class="form-field">
                    <label for="Quantity">Quantity *</label>
                    <input type="number" id="Quantity" name="Quantity" required>
                </div>
                <div class="form-field1">
                    <label for="itemUnit">Unit *</label>
                    <select id="itemUnit" name="Unit" required>
                        <option value="">Select Unit</option>
                        <option value="Pcs">Pcs</option>
                        <option value="Ream">Ream</option>
                        <option value="Box">Box</option>
                        <option value="Case">Case</option>
                    </select>
                </div>
                <div class="form-field1">
                    <label for="date">Date *</label>
                    <input type="date" id="date" name="date" required>
                </div>
            </div>

            <div class="form-container">
                <div class="form-field">
                    <label for="particulars">Particulars / Description *</label>
                    <textarea id="particulars" placeholder="Provide detailed information about your request..." name="particulars" rows="5" required></textarea>
                </div>  
            </div>

            <button type="button" class="button1" onclick="addRequest()">Add Request</button>

            <table id="requestTable">
                <thead>
                    <tr>
                        <th>Request Title</th>
                        <th>Quantity</th>
                        <th>Unit</th>
                        <th>Description</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr id="emptyRow">
                        <td colspan="8" style="text-align:center; padding:20px; color:#888;">
                            <i class="fas fa-inbox" style="font-size:24px; color:#ccc;"></i><br>
                            <span>No requests found</span>
                        </td>
                    </tr>
                </tbody>
            </table>

            <button type="button" class="button2" onclick="sendRequests()">Send</button>
        </div>
    </main>
</div>
</div>

<script>
const menuToggle = document.getElementById("menuToggle");
const sidebar = document.querySelector(".sidebar");

menuToggle.addEventListener("click", () => {
    sidebar.classList.toggle("sidebar-open");
});

let requests = [];

function addRequest() {
    const request_title = document.getElementById("request_dsc").value.trim();
    const quantity = document.getElementById("Quantity").value.trim();
    const unit = document.getElementById("itemUnit").value.trim();
    const date = document.getElementById("date").value.trim();
    const particulars = document.getElementById("particulars").value.trim();

    if (!request_title || !quantity || !unit || !date || !particulars) {
        alert("⚠️ Please fill out all fields!");
        return;
    }

    requests.push({ request_title, quantity, unit, date, particulars });
    updateTable();

    document.getElementById("request_dsc").value = "";
    document.getElementById("Quantity").value = "";
    document.getElementById("itemUnit").value = "";
    document.getElementById("date").value = "";
    document.getElementById("particulars").value = "";
}

function updateTable() {
    const tbody = document.querySelector("#requestTable tbody");
    tbody.innerHTML = "";

    if (requests.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; padding:20px; color:#888;">
            <i class="fas fa-inbox" style="font-size:24px; color:#ccc;"></i><br><span>No requests found</span></td></tr>`;
        return;
    }

    requests.forEach((req, index) => {
        const row = document.createElement("tr");
        row.innerHTML = `<td>${req.request_title}</td>
                         <td>${req.quantity}</td>
                         <td>${req.unit}</td>
                         <td>${req.particulars}</td>
                         <td>${req.date}</td>
                         <td><button type="button" onclick="removeRequest(${index})">Remove</button></td>`;
        tbody.appendChild(row);
    });
}

function removeRequest(index) {
    requests.splice(index, 1);
    updateTable();
}

function sendRequests() {
    if (requests.length === 0) {
        alert("⚠️ No requests to send!");
        return;
    }

    fetch("newrqs.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ requests })
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === "success") {
            alert(`✅ Requests submitted successfully!`);
            requests = []; // clear array
            updateTable(); // clear table
        } else {
            alert(`⚠️ Error: ${data.message}`);
            console.error(data);
        }
    })
    .catch(err => console.error("Fetch Error:", err));
}

</script>
</body>
</html>
