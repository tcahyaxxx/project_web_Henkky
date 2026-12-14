<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Pilih Login</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #064d3b;
      margin: 0;
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    /* overlay transparan penuh */
    .overlay {
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      display: flex;
      justify-content: center;
      align-items: center;
      z-index: 1000;
    }

    /* popup box */
    .modal {
      background: #fff;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 6px 20px rgba(0,0,0,0.25);
      text-align: center;
      width: 300px;
      position: relative;
      animation: fadeIn 0.3s ease-out;
    }

    /* tombol close */
    .close-btn {
      position: absolute;
      top: 10px;
      right: 10px;
      background: none;
      border: none;
      font-size: 20px;
      cursor: pointer;
      color: #333;
      font-weight: bold;
      transition: color 0.2s;
    }

    .close-btn:hover {
      color: #e74c3c;
    }

    h2 {
      margin-bottom: 20px;
    }

    a {
      display: block;
      margin: 10px 0;
      padding: 12px;
      background: #2ecc71;
      color: #fff;
      text-decoration: none;
      border-radius: 6px;
      font-weight: bold;
      transition: 0.2s;
    }

    a:hover { background: #27ae60; }

    @keyframes fadeIn {
      from { opacity: 0; transform: scale(0.9); }
      to { opacity: 1; transform: scale(1); }
    }

    @keyframes fadeOut {
      from { opacity: 1; transform: scale(1); }
      to { opacity: 0; transform: scale(0.9); }
    }
  </style>
</head>
<body>
  <!-- popup -->
  <div class="overlay" id="popup">
    <div class="modal">
      <button class="close-btn" onclick="closePopup()">&times;</button>
      <h2>Pilih Login</h2>
      <a href="member_auth.php">Login Member</a>
      <a href="admin_auth.php">Login Admin</a>
    </div>
  </div>

  <script>
    function closePopup() {
      const popup = document.getElementById('popup');
      popup.querySelector('.modal').style.animation = "fadeOut 0.3s forwards";
      setTimeout(() => {
        window.location.href = 'index.php';
      }, 300);
    }
  </script>
</body>
</html>