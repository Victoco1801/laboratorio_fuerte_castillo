<?php
// ========== FUNCIONES DE ESTADÍSTICAS BÁSICAS ==========

function tableColumnExists($conexion, $tabla, $columna) {
    try {
        $sql = "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1";
        $stmt = $conexion->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("ss", $tabla, $columna);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result && $result->num_rows > 0;
        if ($result) {
            $result->close();
        }
        $stmt->close();
        return $exists;
    } catch (Exception $e) {
        return false;
    }
}

// Total de pacientes registrados
function getTotalPacientes($conexion) {
    $sql = "SELECT COUNT(*) as total FROM pacientes";
    $result = $conexion->query($sql);
    if ($result) {
        $row = $result->fetch_assoc();
        $result->close();
        return $row['total'];
    }
    return 0;
}

// Total de citas para hoy
function getCitasHoy($conexion) {
    $sql = "SELECT COUNT(*) as total FROM citas WHERE fecha = CURDATE()";
    $result = $conexion->query($sql);
    if ($result) {
        $row = $result->fetch_assoc();
        $result->close();
        return $row['total'];
    }
    return 0;
}

// Total de citas pendientes desde hoy
function getCitasPendientes($conexion) {
    $sql = "SELECT COUNT(*) as total FROM citas WHERE estado = 'pendiente' AND fecha >= CURDATE()";
    $result = $conexion->query($sql);
    if ($result) {
        $row = $result->fetch_assoc();
        $result->close();
        return $row['total'];
    }
    return 0;
}

// Total de muestras pendientes
function getMuestrasPendientes($conexion) {
    try {
        if (tableColumnExists($conexion, 'muestras', 'estado')) {
            $sql = "SELECT COUNT(*) as total FROM muestras WHERE estado = 'pendiente'";
        } elseif (tableColumnExists($conexion, 'muestras', 'estatus')) {
            $sql = "SELECT COUNT(*) as total FROM muestras WHERE estatus = 'pendiente'";
        } elseif (tableColumnExists($conexion, 'muestras', 'status')) {
            $sql = "SELECT COUNT(*) as total FROM muestras WHERE status = 'pendiente'";
        } elseif (tableColumnExists($conexion, 'muestra_examenes', 'estado')) {
            $sql = "SELECT COUNT(DISTINCT muestra_id) as total FROM muestra_examenes WHERE estado = 'pendiente'";
        } else {
            return 0;
        }

        $result = $conexion->query($sql);
        if ($result) {
            $row = $result->fetch_assoc();
            $result->close();
            return $row['total'];
        }
        return 0;
    } catch (Exception $e) {
        return 0;
    }
}

// Total de productos con inventario bajo
function getInventarioBajo($conexion) {
    try {
        if (!tableColumnExists($conexion, 'inventario', 'stock_minimo')) {
            return 0;
        }

        if (tableColumnExists($conexion, 'inventario', 'stock_actual')) {
            $sql = "SELECT COUNT(*) as total FROM inventario WHERE stock_actual <= stock_minimo";
        } elseif (tableColumnExists($conexion, 'inventario', 'cantidad')) {
            $sql = "SELECT COUNT(*) as total FROM inventario WHERE cantidad <= stock_minimo";
        } else {
            return 0;
        }

        $result = $conexion->query($sql);
        if ($result) {
            $row = $result->fetch_assoc();
            $result->close();
            return $row['total'];
        }
        return 0;
    } catch (Exception $e) {
        return 0;
    }
}

// Total de usuarios activos
function getTotalUsuarios($conexion) {
    $sql = "SELECT COUNT(*) as total FROM usuarios WHERE estatus = 1";
    $result = $conexion->query($sql);
    if ($result) {
        $row = $result->fetch_assoc();
        $result->close();
        return $row['total'];
    }
    return 0;
}
?>