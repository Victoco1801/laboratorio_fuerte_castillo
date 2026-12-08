<?php
// includes/database.php
// Conexión a la base de datos usando mysqli

require_once __DIR__ . '/config.php';

$conexion = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conexion->connect_error) {
    die("Error en la conexión: " . $conexion->connect_error);
}

// Para usar acentos correctamente
$conexion->set_charset("utf8mb4");
