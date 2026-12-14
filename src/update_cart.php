<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $key = $_POST['key'];
    $action = $_POST['action'];

    if (isset($_SESSION['cart'][$key])) {
        if ($action === 'plus') {
            $_SESSION['cart'][$key]['qty']++;
        } elseif ($action === 'minus') {
            if ($_SESSION['cart'][$key]['qty'] > 1) {
                $_SESSION['cart'][$key]['qty']--;
            } else {
                unset($_SESSION['cart'][$key]);
                $_SESSION['cart'] = array_values($_SESSION['cart']); // reset index array
            }
        }
    }
}

header("Location: cart.php");
exit;
