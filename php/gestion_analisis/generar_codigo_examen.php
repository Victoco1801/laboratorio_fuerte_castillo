<?php
require_once '../includes/database.php';

// Mapeo de categorías a prefijos y secuencia inicial
$categoria_codigos = [
    'Hematología' => ['prefijo' => 'HEM', 'inicio' => 17],
    'Química Sanguínea / Bioquímica' => ['prefijo' => 'QUIM', 'inicio' => 31],
    'Uroanálisis / Heces' => ['prefijo' => 'URO', 'inicio' => 11],
    'Serología / Inmunología / Microbiología' => ['prefijo' => 'SERO', 'inicio' => 37],
    'Hormonas / Endocrinología' => ['prefijo' => 'HORM', 'inicio' => 31],
    'Marcadores Tumorales' => ['prefijo' => 'TUM', 'inicio' => 6],
    'Cultivos Varios' => ['prefijo' => 'CULT', 'inicio' => 7],
    'Neurofármacos / Monitoreo de Drogas' => ['prefijo' => 'NEU', 'inicio' => 6],
];

$categoria_id = intval($_GET['categoria_id'] ?? 0);
$codigo = '';

if ($categoria_id > 0) {
    // Obtener nombre de la categoría
    $cat_nombre = '';
    $cat_stmt = $conexion->prepare("SELECT nombre FROM categorias_analisis WHERE id = ?");
    $cat_stmt->bind_param("i", $categoria_id);
    $cat_stmt->execute();
    $cat_res = $cat_stmt->get_result();
    if ($cat_row = $cat_res->fetch_assoc()) {
        $cat_nombre = $cat_row['nombre'];
    }
    $cat_stmt->close();

    if (isset($categoria_codigos[$cat_nombre])) {
        $prefijo = $categoria_codigos[$cat_nombre]['prefijo'];
        $sql_last = "SELECT codigo FROM examenes WHERE codigo LIKE CONCAT(?, '%') ORDER BY id DESC LIMIT 1";
        $stmt_last = $conexion->prepare($sql_last);
        $stmt_last->bind_param("s", $prefijo);
        $stmt_last->execute();
        $res_last = $stmt_last->get_result();
        $secuencia = $categoria_codigos[$cat_nombre]['inicio'];
        if ($row_last = $res_last->fetch_assoc()) {
            if (preg_match('/^' . $prefijo . '(\d{3})$/', $row_last['codigo'], $m)) {
                $secuencia = intval($m[1]) + 1;
            }
        }
        $stmt_last->close();
        $codigo = $prefijo . str_pad($secuencia, 3, '0', STR_PAD_LEFT);
    }
}

header('Content-Type: application/json');
echo json_encode(['codigo' => $codigo]);
