<?php
session_start();

// Hapus session admin
if (isset($_SESSION['admin'])) {
    unset($_SESSION['admin']);
}

// Hancurkan session
session_destroy();

// Redirect ke halaman login admin
header("Location: admin_auth.php");
exit;
?>