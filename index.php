<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/auth.php';
include 'logout.php';

$page = $_GET['page'] ?? 'login'; // Default a login

switch($page) {
    case 'login':
        include 'login.php';
        break;

    case 'logout':
        logout(); // esta función debería destruir sesión y redirigir
        break;

    case 'dashboard':
        if (!isLoggedIn()) {
            header("Location: index.php?page=login");
            exit;
        }
        include 'dashboard.php';
        break;

    default:
        echo "Página no encontrada.";
        break;
}
