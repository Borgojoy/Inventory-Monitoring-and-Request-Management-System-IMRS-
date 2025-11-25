<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Notifications</title>
  <style>
    body {
      margin: 0px;
      font-family: Arial, sans-serif;
      background: #faf8f8;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      
    }

    .app {
      width: 80rem;
      height: 640px;
      background: #e9ebec;
      border-radius: 20px;
      display: flex;
      flex-direction: column;
      overflow: hidden;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }

    header {
      text-align: center;
      padding: 15px;
      font-weight: bold;
      background: #f9f9f9;
      border-bottom: 1px solid #ddd;
    }

    .notifications {
      flex: 1;
      overflow-y: auto;
      padding: 10px;
    }

    .notification {
      background: #fcfbfb;
      border-radius: 10px;
      padding: 12px;
      margin-bottom: 10px;
      box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }

    .notification h4 {
      margin: 0 0 5px;
      font-size: 14px;
      color: #333;
    }

    .notification p {
      margin: 0;
      font-size: 12px;
      color: #555;
    }

    .empty-state {
      flex: 1;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      color: #777;
      font-size: 14px;
      display: none;
    }

    .empty-state img {
      width: 100px;
      margin-bottom: 10px;
    }

    footer {
      display: flex;
      justify-content: space-around;
      align-items: center;
      padding: 10px;
      border-top: 1px solid #ddd;
      background: #fff;
    }

    footer button {
      border: none;
      background: none;
      font-size: 14px;
      cursor: pointer;
      color: #555;
    }

    .add-btn {
      background: #3b5bee;
      color: #fff;
      font-size: 24px;
      width: 50px;
      height: 50px;
      border-radius: 50%;
      border: none;
      cursor: pointer;
      box-shadow: 0 4px 6px rgba(0,0,0,0.2);
    }
  </style>
</head>
<body>
  <div class="app">
    <header>Notifications</header>

    <div class="notifications" id="notifications">
      
    </div>

    <div class="empty-state" id="emptyState">
      <img src="https://cdn-icons-png.flaticon.com/512/4076/4076549.png" alt="empty">
      <p>You're all caught up 🎉</p>
    </div>

    <footer>
      <button>Homepage</button>
      <button>Requests</button>
      <button class="add-btn" onclick="addNotification()">+</button>
      <button>Inventory</button>
      <button onclick="clearNotifications()">Clear</button>
    </footer>
  </div>

  <script>
    const notificationsEl = document.getElementById('notifications');
    const emptyStateEl = document.getElementById('emptyState');

    function addNotification() {
      const notif = document.createElement('div');
      notif.classList.add('notification');
      notif.innerHTML = `
        <h4>New Reminder</h4>
        <p>This is a new notification added at ${new Date().toLocaleTimeString()}.</p>
      `;
      notificationsEl.prepend(notif);
      checkEmptyState();
    }

    function clearNotifications() {
      notificationsEl.innerHTML = '';
      checkEmptyState();
    }

    function checkEmptyState() {
      if (notificationsEl.children.length === 0) {
        emptyStateEl.style.display = 'flex';
      } else {
        emptyStateEl.style.display = 'none';
      }
    }

    checkEmptyState();
  </script>
</body>
</html>