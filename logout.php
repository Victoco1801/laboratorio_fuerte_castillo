<?php
require_once __DIR__ . '/includes/auth.php';

function logout(){


    cerrarSesionUsuarioActiva();

// Cerrar sesión
    session_unset();
    session_destroy();

// Redirigir al login
header("Location: loading.php?action=logout");
exit;
} 
?>