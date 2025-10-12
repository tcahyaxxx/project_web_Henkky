<?php
session_start();
include "koneksi.php";

$error = "";

// LOGIN ADMIN
if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Untuk sementara hardcode admin credentials
    // Nanti bisa dibuat tabel admin terpisah jika diperlukan
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['admin'] = [
            'username' => $username,
            'role' => 'admin',
            'login_time' => date('Y-m-d H:i:s')
        ];
        header("Location: admin_dashboard.php");
        exit;
    } else {
        $error = "Username atau password admin salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login Admin - StarCoffee</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #064E3B;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .container {
            background: #fff;
            padding: 30px;
            border-radius: 15px;
            width: 400px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .header {
            text-align: center;
            margin-bottom: 25px;
        }
        .header h2 {
            color: #10B981;
            margin-bottom: 5px;
            font-size: 24px;
        }
        .header p {
            color: #666;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: bold;
        }
        input[type="text"], input[type="password"] {
            width: 93%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        input[type="text"]:focus, input[type="password"]:focus {
            outline: none;
            border-color: #10B981;
        }
        button.submit {
            background: #10B981;
            border: none;
            padding: 14px;
            width: 100%;
            color: #fff;
            font-weight: bold;
            font-size: 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        button.submit:hover {
            background: #0F766E;
        }
        .error { 
            color: #dc2626; 
            font-size: 14px; 
            text-align: center; 
            background: #fef2f2;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #fecaca;
            margin-bottom: 15px;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #10B981;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>🔒 Admin Login</h2>
            <p>StarCoffee Management System</p>
        </div>

        <?php if (!empty($error)) echo "<div class='error'>$error</div>"; ?>

        <form method="post">
            <div class="form-group">
                <label for="username">Username Admin</label>
                <input type="text" id="username" name="username" required>
            </div>

            <div class="form-group">
                <label for="password">Password Admin</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" name="login" class="submit">Login Admin</button>
        </form>

        <div class="back-link">
            <a href="index.php">← Kembali ke Website</a>
        </div>
    </div>
</body>
</html>