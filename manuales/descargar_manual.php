<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/database.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$usuario_id = (int)($_SESSION['user_id'] ?? 0);

if ($usuario_id <= 0) {
    http_response_code(403);
    exit('Sesion no valida.');
}

$stmt = $conexion->prepare('SELECT id_rol FROM usuarios WHERE id = ? LIMIT 1');

if (!$stmt) {
    http_response_code(500);
    exit('No se pudo preparar la consulta del manual.');
}

$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$resultado = $stmt->get_result();
$usuario = $resultado ? $resultado->fetch_assoc() : null;
$stmt->close();

if (!$usuario) {
    http_response_code(404);
    exit('Usuario no encontrado.');
}

$manuales_por_rol = [
    1 => 'manual_usuario_administrador.pdf',
    2 => 'manual_usuario_recepcionista.pdf',
    3 => 'manual_usuario_tecnico.pdf',
];

$archivo_manual = $manuales_por_rol[(int)$usuario['id_rol']] ?? null;

if ($archivo_manual === null) {
    http_response_code(403);
    exit('Tu rol no tiene un manual asignado.');
}

$ruta_manual = __DIR__ . '/' . $archivo_manual;

if (!is_file($ruta_manual)) {
    http_response_code(404);
    exit('El archivo del manual no existe.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . basename($archivo_manual) . '"');
header('Content-Length: ' . filesize($ruta_manual));
header('Cache-Control: private, must-revalidate');
header('Pragma: public');

readfile($ruta_manual);
exit;