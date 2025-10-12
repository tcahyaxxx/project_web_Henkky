<?php
session_start();
include "koneksi.php"; // koneksi ke database pakai PDO

$error = "";
$success = "";

// LOGIN
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM pelanggan WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
    'id'         => $user['id'],
    'nama'       => $user['nama'],
    'email'      => $user['email'],
    'no_telepon' => $user['no_telepon'], // ✅ ikut disimpan
    'alamat'     => $user['alamat']      // ✅ ikut disimpan
];

        header("Location: index.php"); 
        exit;
    } else {
        $error = "Email atau password salah!";
    }
}

// REGISTER
if (isset($_POST['register'])) {
    $nama     = $_POST['nama'];
    $no_telp  = $_POST['no_telp'];
    $alamat   = $_POST['alamat'];
    $email    = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM pelanggan WHERE email = :email LIMIT 1");
    $stmt->execute(['email' => $email]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $error = "Email sudah terdaftar!";
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO pelanggan (nama, no_telepon, alamat, email, password) 
                               VALUES (:nama, :no_telp, :alamat, :email, :password)");
        $stmt->execute([
            'nama' => $nama,
            'no_telp' => $no_telp,
            'alamat' => $alamat,
            'email' => $email,
            'password' => $hashedPassword
        ]);

        $success = "Pendaftaran berhasil! Silakan login.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login / Register Member</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #064E3B;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            width: 350px;
        }
        .tabs {
            display: flex;
            justify-content: space-around;
            margin-bottom: 15px;
        }
        .tabs button {
            flex: 1;
            padding: 10px;
            cursor: pointer;
            border: none;
            background: #e5e5e5;
            font-weight: bold;
        }
        .tabs button.active {
            background: #10B981;
            color: #fff;
        }
        .form-box { display: none; }
        .form-box.active { display: block; }
        input {
            width: 90%;
            padding: 8px;
            margin: 8px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        button.submit {
            background: #10B981;
            border: none;
            padding: 10px;
            width: 100%;
            color: #fff;
            font-weight: bold;
            border-radius: 5px;
            cursor: pointer;
        }
        button.submit:hover {
            background: #059669;
        }
        .error { color: red; font-size: 14px; text-align: center; }
        .success { color: green; font-size: 14px; text-align: center; }
        .back-link {
            text-align: center;
            margin-top: 15px;
        }
        .back-link a {
            color: #10B981;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: color 0.3s;
        }
        .back-link a:hover {
            color: #059669;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="tabs">
            <button id="btnLogin" class="active" onclick="showForm('login')">Login</button>
            <button id="btnRegister" onclick="showForm('register')">Register</button>
        </div>

        <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
        <?php if (!empty($success)) echo "<p class='success'>$success</p>"; ?>

        <!-- LOGIN FORM -->
        <div id="loginForm" class="form-box active">
            <form method="post">
                <input type="email" name="email" placeholder="Email" required><br>
                <input type="password" name="password" placeholder="Password" required><br>
                <button type="submit" name="login" class="submit">Login</button>
            </form>
            <div class="back-link">
                <a href="index.php">← Kembali ke Website</a>
            </div>
        </div>

        <!-- REGISTER FORM -->
        <div id="registerForm" class="form-box">
            <form method="post">
                <input type="text" name="nama" placeholder="Nama Lengkap" required><br>
                <input type="text" name="no_telp" placeholder="No Telepon" required><br>
                <input type="text" name="alamat" placeholder="Alamat" required><br>
                <input type="email" name="email" placeholder="Email" required><br>
                <input type="password" name="password" placeholder="Password" required><br>
                <button type="submit" name="register" class="submit">Register</button>
            </form>
            <div class="back-link">
                <a href="index.php">← Kembali ke Website</a>
            </div>
        </div>
    </div>

    <script>
        function showForm(type) {
            document.getElementById('loginForm').classList.remove('active');
            document.getElementById('registerForm').classList.remove('active');
            document.getElementById('btnLogin').classList.remove('active');
            document.getElementById('btnRegister').classList.remove('active');

            if (type === 'login') {
                document.getElementById('loginForm').classList.add('active');
                document.getElementById('btnLogin').classList.add('active');
            } else {
                document.getElementById('registerForm').classList.add('active');
                document.getElementById('btnRegister').classList.add('active');
            }
        }
    </script>
</body>
</html>