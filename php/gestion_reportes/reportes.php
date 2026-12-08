<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

function renderDetalleReporteView($titulo, $backUrl, $fecha, $usuario, $accion, $descripcion, $estado = '-') {
    ?>
    <div class="users-container">
        <div class="form-container">
            <div class="page-header">
                <h2><i class="fas fa-file-alt"></i> <?= htmlspecialchars($titulo) ?></h2>
                <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
            </div>

            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
                <div class="form-group-usuarios">
                    <label><i class="fas fa-calendar-alt"></i> Fecha y Hora</label>
                    <input type="text" value="<?= htmlspecialchars($fecha) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-user"></i> Usuario</label>
                    <input type="text" value="<?= htmlspecialchars($usuario) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-bolt"></i> Acción</label>
                    <input type="text" value="<?= htmlspecialchars($accion) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-info-circle"></i> Estado</label>
                    <input type="text" value="<?= htmlspecialchars($estado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios full-width">
                    <label><i class="fas fa-align-left"></i> Descripción</label>
                    <textarea rows="3" readonly style="background-color: #f8f9fa; cursor: not-allowed;"><?= htmlspecialchars($descripcion) ?></textarea>
                </div>
            </div>
        </div>
    </div>
    <?php
}

function formatearFechaReporte($fecha, $incluirSegundos = false) {
    $timestamp = strtotime((string) $fecha);
    if ($timestamp === false) {
        return (string) $fecha;
    }

    return date($incluirSegundos ? 'd/m/Y h:i:s A' : 'd/m/Y h:i A', $timestamp);
}

function formatearEstadoSesionReporte($activa) {
    return ((int) $activa === 1) ? 'Activa' : 'Cerrada';
}

function formatearUsuarioSesionReporte($nombre, $usuario = '', $usuarioId = 0) {
    $nombre = trim((string) $nombre);
    $usuario = trim((string) $usuario);
    $usuarioId = (int) $usuarioId;

    if ($nombre !== '' && $usuario !== '') {
        return $nombre . ' (' . $usuario . ')';
    }

    if ($nombre !== '') {
        return $nombre;
    }

    if ($usuario !== '') {
        return $usuario;
    }

    if ($usuarioId > 0) {
        return 'Usuario ID ' . $usuarioId;
    }

    return 'Sistema';
}

function formatearTokenSesionReporte($token) {
    $token = trim((string) $token);
    $length = strlen($token);

    if ($length <= 12) {
        return $token !== '' ? $token : 'N/D';
    }

    return substr($token, 0, 8) . '...' . substr($token, -4);
}

function obtenerFiltrosReporteSesiones() {
    return [
        'fecha_desde' => trim((string) ($_POST['fecha_desde'] ?? $_GET['fecha_desde'] ?? '')),
        'fecha_hasta' => trim((string) ($_POST['fecha_hasta'] ?? $_GET['fecha_hasta'] ?? '')),
        'estado' => trim((string) ($_POST['estado'] ?? $_GET['estado'] ?? '')),
        'usuario_id' => trim((string) ($_POST['usuario_id'] ?? $_GET['usuario_id'] ?? '')),
    ];
}

function obtenerOpcionesUsuariosReporteSesiones($conexion) {
    $usuarios = [];
    $sql = "SELECT id, nombre, usuario FROM usuarios ORDER BY nombre ASC, usuario ASC";
    $resultado = $conexion->query($sql);

    if (!$resultado) {
        return $usuarios;
    }

    while ($fila = $resultado->fetch_assoc()) {
        $usuarios[] = $fila;
    }

    $resultado->close();
    return $usuarios;
}

function renderSelectUsuariosReporteHtml($usuariosDisponibles, $usuarioFiltro) {
    $html = '<option value="#">Todos</option>';
    $html .= '<option value="system" ' . ($usuarioFiltro === 'system' ? 'selected' : '') . '>Sistema / sin usuario</option>';

    foreach ($usuariosDisponibles as $usuarioOpcion) {
        $opcionId = (string) ($usuarioOpcion['id'] ?? '');
        $opcionLabel = formatearUsuarioSesionReporte($usuarioOpcion['nombre'] ?? '', $usuarioOpcion['usuario'] ?? '', (int) ($usuarioOpcion['id'] ?? 0));
        $html .= '<option value="' . htmlspecialchars($opcionId) . '" ' . ($usuarioFiltro === $opcionId ? 'selected' : '') . '>' . htmlspecialchars($opcionLabel) . '</option>';
    }

    return $html;
}

function aplicarFiltroUsuarioAuditoriaSql(&$sql, &$params, &$types, $usuarioFiltro, $columna = 'usuario_id') {
    if ($usuarioFiltro === '' || $usuarioFiltro === '#') {
        return;
    }

    if ($usuarioFiltro === 'system') {
        $sql .= ' AND ' . $columna . ' IS NULL';
        return;
    }

    if (ctype_digit((string) $usuarioFiltro)) {
        $sql .= ' AND ' . $columna . ' = ?';
        $params[] = (int) $usuarioFiltro;
        $types .= 'i';
    }
}

function tieneFiltrosReporteAplicados($fechaDesde, $fechaHasta, $accionFiltro = '', $usuarioFiltro = '') {
    return !empty($fechaDesde)
        || !empty($fechaHasta)
        || ($accionFiltro !== '' && $accionFiltro !== '#')
        || ($usuarioFiltro !== '' && $usuarioFiltro !== '#');
}

function obtenerResumenFiltrosAuditoriaReporte($conexion, $fechaDesde, $fechaHasta, $accionFiltro, $usuarioFiltro, $accionNombres) {
    $filters = [];

    if (!empty($fechaDesde)) {
        $filters[] = 'Desde: ' . date('d/m/Y', strtotime($fechaDesde));
    }

    if (!empty($fechaHasta)) {
        $filters[] = 'Hasta: ' . date('d/m/Y', strtotime($fechaHasta));
    }

    if (!empty($accionFiltro) && $accionFiltro !== '#') {
        $filters[] = 'Acción: ' . (isset($accionNombres[$accionFiltro]) ? $accionNombres[$accionFiltro] : $accionFiltro);
    }

    if (!empty($usuarioFiltro) && $usuarioFiltro !== '#') {
        $etiquetaUsuario = obtenerEtiquetaUsuarioReporteSesiones($conexion, $usuarioFiltro);
        if ($etiquetaUsuario !== '') {
            $filters[] = 'Usuario: ' . $etiquetaUsuario;
        }
    }

    return $filters;
}

function renderBotonesExportacionReporteHtml($reporte) {
    return '<button type="submit" formaction="?page=dashboard&section=reportes&action=export_' . $reporte . '_excel" formmethod="post" formnovalidate class="btn btn-secondary" style="margin-left: 10px;">Exportar Excel</button>'
        . '<button type="submit" formaction="?page=dashboard&section=reportes&action=export_' . $reporte . '_pdf" formmethod="post" formnovalidate class="btn btn-secondary" style="margin-left: 10px;">Exportar PDF</button>';
}

function construirEncabezadoExportacionHtml($titulo, $logoDataUri, $resumenFiltros, $nivelTitulo = 'h2') {
    $nivelTitulo = $nivelTitulo === 'h1' ? 'h1' : 'h2';
    $tamanoTitulo = $nivelTitulo === 'h1' ? '22px' : '20px';

    $html = '<div style="text-align:center; margin-bottom:18px;">';

    if ($logoDataUri !== '') {
        $html .= '<div style="margin-bottom:10px;"><img src="' . htmlspecialchars($logoDataUri, ENT_QUOTES, 'UTF-8') . '" alt="Logo" style="display:block; margin:0 auto; max-width:180px; height:auto;"></div>';
    }

    $html .= '<' . $nivelTitulo . ' style="margin:0 0 8px; font-size:' . $tamanoTitulo . '; text-align:center;">' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</' . $nivelTitulo . '>';
    $html .= '<p style="margin:0 0 6px; text-align:center;">Generado: ' . htmlspecialchars(date('d/m/Y h:i:s A'), ENT_QUOTES, 'UTF-8') . '</p>';

    if (!empty($resumenFiltros)) {
        $html .= '<p style="margin:0; text-align:center;"><strong>Filtros:</strong> ' . htmlspecialchars(implode(' | ', $resumenFiltros), ENT_QUOTES, 'UTF-8') . '</p>';
    }

    $html .= '</div>';

    return $html;
}

function obtenerLogoReporteDataUri() {
    static $logoDataUri = null;

    if ($logoDataUri !== null) {
        return $logoDataUri;
    }

    $rutasLogo = [
        __DIR__ . '/../../assets/logo/logo.png',
        __DIR__ . '/../../assets/logo/logo_fuerte_castillo.png',
    ];

    foreach ($rutasLogo as $rutaLogo) {
        if (!is_file($rutaLogo)) {
            continue;
        }

        $contenido = @file_get_contents($rutaLogo);
        if ($contenido === false) {
            continue;
        }

        $extension = strtolower((string) pathinfo($rutaLogo, PATHINFO_EXTENSION));
        $mime = $extension === 'jpg' || $extension === 'jpeg' ? 'image/jpeg' : 'image/png';
        $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode($contenido);
        return $logoDataUri;
    }

    $logoDataUri = '';
    return $logoDataUri;
}

function obtenerFiltrosReporteAuditoria() {
    return [
        'fecha_desde' => trim((string) ($_POST['fecha_desde'] ?? $_GET['fecha_desde'] ?? '')),
        'fecha_hasta' => trim((string) ($_POST['fecha_hasta'] ?? $_GET['fecha_hasta'] ?? '')),
        'accion' => trim((string) ($_POST['accion'] ?? $_GET['accion'] ?? '')),
        'usuario_id' => trim((string) ($_POST['usuario_id'] ?? $_GET['usuario_id'] ?? '')),
    ];
}

function obtenerConfiguracionExportacionAuditoria($tipo) {
    $configuraciones = [
        'citas' => [
            'titulo' => 'Reporte de Auditoría - Citas',
            'archivo' => 'reporte_citas',
            'modulo' => 'citas',
            'extra_where' => '',
            'extra_params' => [],
            'extra_types' => '',
            'acciones' => ['crear' => 'Creación', 'actualizar' => 'Edición', 'eliminar' => 'Eliminación'],
            'formatter' => 'formatearFilaExportacionCitas',
        ],
        'muestras' => [
            'titulo' => 'Reporte de Auditoría - Muestras',
            'archivo' => 'reporte_muestras',
            'modulo' => 'muestras',
            'extra_where' => '',
            'extra_params' => [],
            'extra_types' => '',
            'acciones' => ['crear' => 'Creación', 'actualizar' => 'Edición', 'eliminar' => 'Eliminación'],
            'formatter' => 'formatearFilaExportacionMuestras',
        ],
        'resultados' => [
            'titulo' => 'Reporte de Auditoría - Resultados',
            'archivo' => 'reporte_resultados',
            'modulo' => 'resultados',
            'extra_where' => '',
            'extra_params' => [],
            'extra_types' => '',
            'acciones' => [
                'crear' => 'Creación',
                'editar' => 'Edición',
                'validar' => 'Validación',
                'rechazar' => 'Rechazo',
                'enviar_validacion' => 'Envío a validación',
                'entregar' => 'Entrega',
                'enviar_correo' => 'Envío por correo'
            ],
            'formatter' => 'formatearFilaExportacionResultados',
        ],
        'inventario' => [
            'titulo' => 'Reporte de Auditoría - Inventario',
            'archivo' => 'reporte_inventario',
            'modulo' => 'inventario',
            'extra_where' => '',
            'extra_params' => [],
            'extra_types' => '',
            'acciones' => [
                'crear_categoria' => 'Crear categoría',
                'actualizar_categoria' => 'Actualizar categoría',
                'cambiar_estado_categoria' => 'Estado categoría',
                'eliminar_categoria' => 'Eliminar categoría',
                'crear_proveedor' => 'Crear proveedor',
                'actualizar_proveedor' => 'Actualizar proveedor',
                'eliminar_proveedor' => 'Eliminar proveedor',
                'crear_insumo' => 'Crear insumo',
                'actualizar_insumo' => 'Actualizar insumo',
                'cambiar_estado_insumo' => 'Estado insumo',
                'eliminar_insumo' => 'Eliminar insumo',
                'consumo_ajuste' => 'Consumo ajuste'
            ],
            'formatter' => 'formatearFilaExportacionInventario',
        ],
        'proveedores' => [
            'titulo' => 'Reporte de Auditoría - Proveedores',
            'archivo' => 'reporte_proveedores',
            'modulo' => 'inventario',
            'extra_where' => 'entidad = ?',
            'extra_params' => ['proveedor'],
            'extra_types' => 's',
            'acciones' => ['crear_proveedor' => 'Creación', 'actualizar_proveedor' => 'Edición', 'eliminar_proveedor' => 'Eliminación'],
            'formatter' => 'formatearFilaExportacionProveedores',
        ],
        'pacientes' => [
            'titulo' => 'Reporte de Auditoría - Pacientes',
            'archivo' => 'reporte_pacientes',
            'modulo' => 'pacientes',
            'extra_where' => '',
            'extra_params' => [],
            'extra_types' => '',
            'acciones' => ['crear' => 'Creación', 'actualizar' => 'Edición', 'eliminar' => 'Eliminación'],
            'formatter' => 'formatearFilaExportacionPacientes',
        ],
        'usuarios' => [
            'titulo' => 'Reporte de Auditoría - Usuarios',
            'archivo' => 'reporte_usuarios',
            'modulo' => 'usuarios',
            'extra_where' => '',
            'extra_params' => [],
            'extra_types' => '',
            'acciones' => ['crear' => 'Creación', 'actualizar' => 'Edición', 'cambiar_estado' => 'Cambio de estado', 'eliminar' => 'Eliminación'],
            'formatter' => 'formatearFilaExportacionUsuarios',
        ],
        'analisis' => [
            'titulo' => 'Reporte de Auditoría - Gestión de Análisis',
            'archivo' => 'reporte_analisis',
            'modulo' => 'analisis',
            'extra_where' => '',
            'extra_params' => [],
            'extra_types' => '',
            'acciones' => [
                'crear_categoria' => 'Crear categoría',
                'actualizar_categoria' => 'Actualizar categoría',
                'cambiar_estado_categoria' => 'Estado categoría',
                'eliminar_categoria' => 'Eliminar categoría',
                'crear_examen' => 'Crear examen',
                'actualizar_examen' => 'Actualizar examen',
                'cambiar_estado_examen' => 'Estado examen',
                'eliminar_examen' => 'Eliminar examen',
                'crear_estudio' => 'Crear parámetro',
                'actualizar_estudio' => 'Actualizar parámetro',
                'cambiar_estado_estudio' => 'Estado parámetro',
                'eliminar_estudio' => 'Eliminar parámetro'
            ],
            'formatter' => 'formatearFilaExportacionAnalisis',
        ],
    ];

    return $configuraciones[$tipo] ?? null;
}

function obtenerRegistrosAuditoriaExportacion($conexion, $config, $filtros) {
    $sql = 'SELECT id, usuario_id, nombre, accion, descripcion, fecha, estado, entidad, entidad_id FROM auditoria WHERE modulo = ?';
    $params = [$config['modulo']];
    $types = 's';

    if (!empty($config['extra_where'])) {
        $sql .= ' AND ' . $config['extra_where'];
        foreach ($config['extra_params'] as $param) {
            $params[] = $param;
        }
        $types .= $config['extra_types'];
    }

    if (($filtros['fecha_desde'] ?? '') !== '') {
        $sql .= ' AND fecha >= ?';
        $params[] = $filtros['fecha_desde'];
        $types .= 's';
    }

    if (($filtros['fecha_hasta'] ?? '') !== '') {
        $sql .= ' AND fecha <= ?';
        $params[] = $filtros['fecha_hasta'];
        $types .= 's';
    }

    if (($filtros['accion'] ?? '') !== '' && ($filtros['accion'] ?? '') !== '#') {
        $sql .= ' AND accion = ?';
        $params[] = $filtros['accion'];
        $types .= 's';
    }

    aplicarFiltroUsuarioAuditoriaSql($sql, $params, $types, $filtros['usuario_id'] ?? '');
    $sql .= ' ORDER BY fecha DESC';

    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        return [];
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $registros = [];

    while ($resultado && ($fila = $resultado->fetch_assoc())) {
        $registros[] = $fila;
    }

    $stmt->close();
    return $registros;
}

function formatearFilaExportacionCitas($conexion, $fila, $accionNombres) {
    return [formatearFechaReporte($fila['fecha'] ?? '', true), (string) ($fila['nombre'] ?? ''), (string) ($accionNombres[$fila['accion']] ?? $fila['accion']), (string) ($fila['descripcion'] ?? '')];
}

function formatearFilaExportacionMuestras($conexion, $fila, $accionNombres) {
    return [formatearFechaReporte($fila['fecha'] ?? '', true), (string) ($fila['nombre'] ?? ''), (string) ($accionNombres[$fila['accion']] ?? $fila['accion']), formatearDescripcionAuditoriaMuestra($conexion, $fila['descripcion'] ?? '', $fila['entidad_id'] ?? 0)];
}

function formatearFilaExportacionResultados($conexion, $fila, $accionNombres) {
    return [formatearFechaReporte($fila['fecha'] ?? '', true), (string) ($fila['nombre'] ?? ''), formatearAccionAuditoriaResultado($fila['accion'] ?? '', $fila['descripcion'] ?? '', $fila['estado'] ?? ''), (string) ($fila['descripcion'] ?? '')];
}

function formatearFilaExportacionInventario($conexion, $fila, $accionNombres) {
    return [formatearFechaReporte($fila['fecha'] ?? '', true), (string) ($fila['nombre'] ?? ''), (string) ($accionNombres[$fila['accion']] ?? $fila['accion']), formatearDescripcionAuditoriaInventario($conexion, $fila['descripcion'] ?? '', $fila['entidad'] ?? '', (int) ($fila['entidad_id'] ?? 0))];
}

function formatearFilaExportacionProveedores($conexion, $fila, $accionNombres) {
    return [formatearFechaReporte($fila['fecha'] ?? '', true), (string) ($fila['nombre'] ?? ''), (string) ($accionNombres[$fila['accion']] ?? $fila['accion']), (string) ($fila['descripcion'] ?? '')];
}

function formatearFilaExportacionPacientes($conexion, $fila, $accionNombres) {
    return [formatearFechaReporte($fila['fecha'] ?? '', true), (string) ($fila['nombre'] ?? ''), (string) ($accionNombres[$fila['accion']] ?? $fila['accion']), formatearDescripcionAuditoriaPaciente($conexion, $fila['descripcion'] ?? '', (int) ($fila['entidad_id'] ?? 0))];
}

function formatearFilaExportacionUsuarios($conexion, $fila, $accionNombres) {
    return [formatearFechaReporte($fila['fecha'] ?? '', true), (string) ($fila['nombre'] ?? ''), (string) ($accionNombres[$fila['accion']] ?? $fila['accion']), formatearDescripcionAuditoriaUsuario($conexion, $fila['descripcion'] ?? '', (int) ($fila['entidad_id'] ?? 0))];
}

function formatearFilaExportacionAnalisis($conexion, $fila, $accionNombres) {
    return [formatearFechaReporte($fila['fecha'] ?? '', true), (string) ($fila['nombre'] ?? ''), (string) ($accionNombres[$fila['accion']] ?? $fila['accion']), formatearDescripcionAuditoriaAnalisis($conexion, $fila['descripcion'] ?? '')];
}

function construirFilasExportacionAuditoriaHtml($conexion, $registros, $config) {
    $filasHtml = '';

    foreach ($registros as $fila) {
        $datos = call_user_func($config['formatter'], $conexion, $fila, $config['acciones']);
        $filasHtml .= '<tr>';
        foreach ($datos as $columna) {
            $filasHtml .= '<td>' . htmlspecialchars((string) $columna, ENT_QUOTES, 'UTF-8') . '</td>';
        }
        $filasHtml .= '</tr>';
    }

    if ($filasHtml === '') {
        $filasHtml = '<tr><td colspan="4">No se encontraron registros con los filtros aplicados.</td></tr>';
    }

    return $filasHtml;
}

function exportarReporteAuditoriaExcel($conexion, $tipo) {
    $config = obtenerConfiguracionExportacionAuditoria($tipo);
    if (!$config) {
        return;
    }

    $filtros = obtenerFiltrosReporteAuditoria();
    $registros = obtenerRegistrosAuditoriaExportacion($conexion, $config, $filtros);
    $resumenFiltros = obtenerResumenFiltrosAuditoriaReporte($conexion, $filtros['fecha_desde'], $filtros['fecha_hasta'], $filtros['accion'], $filtros['usuario_id'], $config['acciones']);
    $logoDataUri = obtenerLogoReporteDataUri();
    $filename = $config['archivo'] . '_' . date('Y-m-d_H-i-s') . '.xls';

    while (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: public');
    header('Cache-Control: max-age=0');

    echo "\xEF\xBB\xBF";
    echo '<html><head><meta charset="UTF-8"></head><body>';
    echo construirEncabezadoExportacionHtml($config['titulo'], $logoDataUri, $resumenFiltros, 'h2');
    echo '<table border="1" cellspacing="0" cellpadding="6"><thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Descripción</th></tr></thead><tbody>';
    echo construirFilasExportacionAuditoriaHtml($conexion, $registros, $config);
    echo '</tbody></table></body></html>';
    exit;
}

function exportarReporteAuditoriaPdf($conexion, $tipo) {
    $config = obtenerConfiguracionExportacionAuditoria($tipo);
    if (!$config) {
        return;
    }

    $filtros = obtenerFiltrosReporteAuditoria();
    $registros = obtenerRegistrosAuditoriaExportacion($conexion, $config, $filtros);
    $resumenFiltros = obtenerResumenFiltrosAuditoriaReporte($conexion, $filtros['fecha_desde'], $filtros['fecha_hasta'], $filtros['accion'], $filtros['usuario_id'], $config['acciones']);
    $logoDataUri = obtenerLogoReporteDataUri();
    $filename = $config['archivo'] . '_' . date('Y-m-d_H-i-s') . '.pdf';

    require_once __DIR__ . '/../../vendor/autoload.php';

    $html = '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><style>'
        . 'body{font-family: DejaVu Sans, sans-serif; font-size: 12px; color:#1f2937;}'
        . 'h1{font-size:18px; margin-bottom:8px;} p{margin:4px 0 10px;}'
        . 'table{width:100%; border-collapse:collapse; margin-top:10px;}'
        . 'th,td{border:1px solid #d1d5db; padding:7px; text-align:left; font-size:11px;}'
        . 'th{background:#e5eef9;}'
        . '.meta{font-size:11px; color:#4b5563; margin-bottom:6px;}'
        . '</style></head><body>';

    $html .= construirEncabezadoExportacionHtml($config['titulo'], $logoDataUri, $resumenFiltros, 'h1');

    $html .= '<table><thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Descripción</th></tr></thead><tbody>'
        . construirFilasExportacionAuditoriaHtml($conexion, $registros, $config)
        . '</tbody></table></body></html>';

    while (ob_get_level()) {
        ob_end_clean();
    }

    $dompdf = new \Dompdf\Dompdf();
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    $dompdf->stream($filename, ['Attachment' => true]);
    exit;
}

function manejarExportacionReportes($conexion, $action) {
    switch ($action) {
        case 'export_citas_excel': exportarReporteAuditoriaExcel($conexion, 'citas'); return;
        case 'export_citas_pdf': exportarReporteAuditoriaPdf($conexion, 'citas'); return;
        case 'export_muestras_excel': exportarReporteAuditoriaExcel($conexion, 'muestras'); return;
        case 'export_muestras_pdf': exportarReporteAuditoriaPdf($conexion, 'muestras'); return;
        case 'export_resultados_excel': exportarReporteAuditoriaExcel($conexion, 'resultados'); return;
        case 'export_resultados_pdf': exportarReporteAuditoriaPdf($conexion, 'resultados'); return;
        case 'export_inventario_excel': exportarReporteAuditoriaExcel($conexion, 'inventario'); return;
        case 'export_inventario_pdf': exportarReporteAuditoriaPdf($conexion, 'inventario'); return;
        case 'export_proveedores_excel': exportarReporteAuditoriaExcel($conexion, 'proveedores'); return;
        case 'export_proveedores_pdf': exportarReporteAuditoriaPdf($conexion, 'proveedores'); return;
        case 'export_pacientes_excel': exportarReporteAuditoriaExcel($conexion, 'pacientes'); return;
        case 'export_pacientes_pdf': exportarReporteAuditoriaPdf($conexion, 'pacientes'); return;
        case 'export_usuarios_excel': exportarReporteAuditoriaExcel($conexion, 'usuarios'); return;
        case 'export_usuarios_pdf': exportarReporteAuditoriaPdf($conexion, 'usuarios'); return;
        case 'export_analisis_excel': exportarReporteAuditoriaExcel($conexion, 'analisis'); return;
        case 'export_analisis_pdf': exportarReporteAuditoriaPdf($conexion, 'analisis'); return;
        case 'export_sesiones_excel': exportarSesionesExcel($conexion); return;
        case 'export_sesiones_pdf': exportarSesionesPdf($conexion); return;
    }
}

function obtenerEtiquetaUsuarioReporteSesiones($conexion, $usuarioFiltro) {
    $usuarioFiltro = trim((string) $usuarioFiltro);

    if ($usuarioFiltro === '') {
        return '';
    }

    if ($usuarioFiltro === 'system') {
        return 'Sistema / sin usuario';
    }

    if (!ctype_digit($usuarioFiltro)) {
        return '';
    }

    $stmt = $conexion->prepare("SELECT nombre, usuario FROM usuarios WHERE id = ? LIMIT 1");
    if (!$stmt) {
        return '';
    }

    $usuarioId = (int) $usuarioFiltro;
    $stmt->bind_param('i', $usuarioId);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $fila = $resultado ? $resultado->fetch_assoc() : null;

    if (!$fila) {
        return '';
    }

    return formatearUsuarioSesionReporte($fila['nombre'] ?? '', $fila['usuario'] ?? '', $usuarioId);
}

function obtenerResumenFiltrosReporteSesiones($conexion, $filtros) {
    $resumen = [];

    if (!empty($filtros['fecha_desde'])) {
        $resumen[] = 'Desde: ' . date('d/m/Y', strtotime($filtros['fecha_desde']));
    }

    if (!empty($filtros['fecha_hasta'])) {
        $resumen[] = 'Hasta: ' . date('d/m/Y', strtotime($filtros['fecha_hasta']));
    }

    if (($filtros['estado'] ?? '') !== '' && ($filtros['estado'] ?? '') !== '#') {
        $resumen[] = 'Estado: ' . (($filtros['estado'] ?? '') === '1' ? 'Activas' : 'Cerradas');
    }

    if (($filtros['usuario_id'] ?? '') !== '' && ($filtros['usuario_id'] ?? '') !== '#') {
        $etiquetaUsuario = obtenerEtiquetaUsuarioReporteSesiones($conexion, $filtros['usuario_id']);
        if ($etiquetaUsuario !== '') {
            $resumen[] = 'Usuario: ' . $etiquetaUsuario;
        }
    }

    return $resumen;
}

function obtenerSesionesReporteData($conexion, $filtros) {
    $sql = "SELECT s.id, s.usuario_id, s.token_sesion, s.direccion_ip, s.agente_usuario, s.fecha_inicio, s.ultima_actividad, s.fecha_expiracion, s.fecha_cierre, s.activa, u.nombre, u.usuario
            FROM sesiones_usuario s
            LEFT JOIN usuarios u ON u.id = s.usuario_id
            WHERE 1 = 1";
    $params = [];
    $types = '';

    if (($filtros['fecha_desde'] ?? '') !== '') {
        $sql .= " AND s.fecha_inicio >= ?";
        $params[] = $filtros['fecha_desde'] . ' 00:00:00';
        $types .= 's';
    }

    if (($filtros['fecha_hasta'] ?? '') !== '') {
        $sql .= " AND s.fecha_inicio <= ?";
        $params[] = $filtros['fecha_hasta'] . ' 23:59:59';
        $types .= 's';
    }

    if (($filtros['estado'] ?? '') !== '' && ($filtros['estado'] ?? '') !== '#') {
        $sql .= " AND s.activa = ?";
        $params[] = (int) $filtros['estado'];
        $types .= 'i';
    }

    if (($filtros['usuario_id'] ?? '') === 'system') {
        $sql .= " AND s.usuario_id IS NULL";
    } elseif (($filtros['usuario_id'] ?? '') !== '' && ($filtros['usuario_id'] ?? '') !== '#' && ctype_digit((string) $filtros['usuario_id'])) {
        $sql .= " AND s.usuario_id = ?";
        $params[] = (int) $filtros['usuario_id'];
        $types .= 'i';
    }

    $sql .= " ORDER BY s.fecha_inicio DESC, s.id DESC";

    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        return [];
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $resultado = $stmt->get_result();
    $sesiones = [];

    while ($resultado && ($fila = $resultado->fetch_assoc())) {
        $sesiones[] = $fila;
    }

    $stmt->close();
    return $sesiones;
}

function renderFilasExportacionSesionesHtml($sesiones) {
    $html = '';

    foreach ($sesiones as $sesion) {
        $nombre = trim((string) ($sesion['nombre'] ?? ''));
        $usuario = trim((string) ($sesion['usuario'] ?? ''));
        $usuarioId = (int) ($sesion['usuario_id'] ?? 0);

        if ($nombre === '' && $usuarioId > 0) {
            $nombre = 'Usuario ID ' . $usuarioId;
        } elseif ($nombre === '') {
            $nombre = 'Sistema';
        }

        if ($usuario === '') {
            $usuario = 'N/D';
        }

        $html .= '<tr>'
            . '<td>' . htmlspecialchars(formatearFechaReporte($sesion['fecha_inicio'] ?? '', true), ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td>' . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td>' . htmlspecialchars($usuario, ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td>' . htmlspecialchars((string) ($sesion['direccion_ip'] ?? 'N/D'), ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td>' . htmlspecialchars(formatearFechaReporte($sesion['ultima_actividad'] ?? '', true), ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td>' . htmlspecialchars(formatearEstadoSesionReporte($sesion['activa'] ?? 0), ENT_QUOTES, 'UTF-8') . '</td>'
            . '</tr>';
    }

    if ($html === '') {
        $html = '<tr><td colspan="6">No se encontraron sesiones con los filtros aplicados.</td></tr>';
    }

    return $html;
}

function exportarSesionesExcel($conexion) {
    $filtros = obtenerFiltrosReporteSesiones();
    $sesiones = obtenerSesionesReporteData($conexion, $filtros);
    $fecha = date('Y-m-d_H-i-s');
    $filename = 'reporte_sesiones_' . $fecha . '.xls';
    $resumenFiltros = obtenerResumenFiltrosReporteSesiones($conexion, $filtros);
    $logoDataUri = obtenerLogoReporteDataUri();

    while (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: public');
    header('Cache-Control: max-age=0');

    echo "\xEF\xBB\xBF";
    echo '<html><head><meta charset="UTF-8"></head><body>';
    echo construirEncabezadoExportacionHtml('Reporte de Sesiones de Usuario', $logoDataUri, $resumenFiltros, 'h2');

    echo '<table border="1" cellspacing="0" cellpadding="6">';
    echo '<thead><tr><th>Inicio</th><th>Nombre</th><th>Usuario</th><th>IP</th><th>Última actividad</th><th>Estado</th></tr></thead><tbody>';
    echo renderFilasExportacionSesionesHtml($sesiones);
    echo '</tbody></table>';
    echo '</body></html>';
    exit;
}

function exportarSesionesPdf($conexion) {
    $filtros = obtenerFiltrosReporteSesiones();
    $sesiones = obtenerSesionesReporteData($conexion, $filtros);
    $resumenFiltros = obtenerResumenFiltrosReporteSesiones($conexion, $filtros);
    $fecha = date('Y-m-d_H-i-s');
    $filename = 'reporte_sesiones_' . $fecha . '.pdf';
    $logoDataUri = obtenerLogoReporteDataUri();

    require_once __DIR__ . '/../../vendor/autoload.php';

    $html = '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><style>'
        . 'body{font-family: DejaVu Sans, sans-serif; font-size: 12px; color:#1f2937;}'
        . 'h1{font-size:18px; margin-bottom:8px;} p{margin:4px 0 10px;}'
        . 'table{width:100%; border-collapse:collapse; margin-top:10px;}'
        . 'th,td{border:1px solid #d1d5db; padding:7px; text-align:left; font-size:11px;}'
        . 'th{background:#e5eef9;}'
        . '.meta{font-size:11px; color:#4b5563; margin-bottom:6px;}'
        . '</style></head><body>';

    $html .= construirEncabezadoExportacionHtml('Reporte de Sesiones de Usuario', $logoDataUri, $resumenFiltros, 'h1');

    $html .= '<table><thead><tr><th>Inicio</th><th>Nombre</th><th>Usuario</th><th>IP</th><th>Última actividad</th><th>Estado</th></tr></thead><tbody>'
        . renderFilasExportacionSesionesHtml($sesiones)
        . '</tbody></table></body></html>';

    while (ob_get_level()) {
        ob_end_clean();
    }

    $dompdf = new \Dompdf\Dompdf();
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    $dompdf->stream($filename, ['Attachment' => true]);
    exit;
}

function renderDetalleSesionReporteView($sesion) {
    $nombre = trim((string) ($sesion['nombre'] ?? ''));
    $usuarioLogin = trim((string) ($sesion['usuario'] ?? ''));
    $usuarioId = (int) ($sesion['usuario_id'] ?? 0);
    $estado = formatearEstadoSesionReporte($sesion['activa'] ?? 0);

    if ($nombre === '' && $usuarioId > 0) {
        $nombre = 'Usuario ID ' . $usuarioId;
    } elseif ($nombre === '') {
        $nombre = 'Sistema';
    }

    if ($usuarioLogin === '') {
        $usuarioLogin = 'N/D';
    }
    ?>
    <div class="users-container">
        <div class="form-container">
            <div class="page-header">
                <h2><i class="fas fa-user-clock"></i> Detalles de la Sesión</h2>
                <a href="?page=dashboard&section=reportes&action=sesiones" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
            </div>

            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
                <div class="form-group-usuarios">
                    <label><i class="fas fa-hashtag"></i> ID Sesión</label>
                    <input type="text" value="<?= (int) ($sesion['id'] ?? 0) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-id-card"></i> Nombre</label>
                    <input type="text" value="<?= htmlspecialchars($nombre) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-user"></i> Usuario</label>
                    <input type="text" value="<?= htmlspecialchars($usuarioLogin) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-info-circle"></i> Estado</label>
                    <input type="text" value="<?= htmlspecialchars($estado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-network-wired"></i> Dirección IP</label>
                    <input type="text" value="<?= htmlspecialchars((string) ($sesion['direccion_ip'] ?? 'N/D')) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-sign-in-alt"></i> Inicio</label>
                    <input type="text" value="<?= htmlspecialchars(formatearFechaReporte($sesion['fecha_inicio'] ?? '', true)) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-sync-alt"></i> Última actividad</label>
                    <input type="text" value="<?= htmlspecialchars(formatearFechaReporte($sesion['ultima_actividad'] ?? '', true)) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-hourglass-end"></i> Expiración</label>
                    <input type="text" value="<?= htmlspecialchars(formatearFechaReporte($sesion['fecha_expiracion'] ?? '', true)) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-sign-out-alt"></i> Cierre</label>
                    <input type="text" value="<?= htmlspecialchars(!empty($sesion['fecha_cierre']) ? formatearFechaReporte($sesion['fecha_cierre'], true) : 'Sesión abierta') ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios full-width">
                    <label><i class="fas fa-key"></i> Token de sesión</label>
                    <input type="text" value="<?= htmlspecialchars(formatearTokenSesionReporte($sesion['token_sesion'] ?? '')) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios full-width">
                    <label><i class="fas fa-desktop"></i> Agente de usuario</label>
                    <textarea rows="3" readonly style="background-color: #f8f9fa; cursor: not-allowed;"><?= htmlspecialchars((string) ($sesion['agente_usuario'] ?? 'N/D')) ?></textarea>
                </div>
            </div>
        </div>
    </div>
    <?php
}

function obtenerCodigoMuestraAuditoria($conexion, $entidadId) {
    $entidadId = (int) $entidadId;
    if ($entidadId <= 0) {
        return '';
    }

    $stmt = $conexion->prepare("SELECT codigo FROM muestras WHERE id = ? LIMIT 1");
    if (!$stmt) {
        return '';
    }

    $stmt->bind_param("i", $entidadId);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if (!$resultado || $resultado->num_rows === 0) {
        return '';
    }

    $fila = $resultado->fetch_assoc();
    return trim((string) ($fila['codigo'] ?? ''));
}

function formatearDescripcionAuditoriaMuestra($conexion, $descripcion, $entidadId = 0) {
    if (strpos($descripcion, 'Muestra ID:') === false) {
        return $descripcion;
    }

    $codigo = obtenerCodigoMuestraAuditoria($conexion, $entidadId);
    $codigoMostrar = $codigo !== '' ? $codigo : 'N/D';

    return preg_replace('/\|\s*Muestra ID:\s*[^|]+/', '| Código: ' . $codigoMostrar, $descripcion, 1);
}

function formatearAccionAuditoriaResultado($accion, $descripcion = '', $estado = '') {
    $accion = trim((string) $accion);
    $descripcion = (string) $descripcion;
    $estado = trim((string) $estado);

    $acciones = array(
        'crear' => 'Creación',
        'editar' => 'Edición',
        'actualizar' => 'Edición',
        'eliminar' => 'Eliminación',
        'validar' => 'Validación',
        'rechazar' => 'Rechazo',
        'entregar' => 'Entrega',
        'enviar_validacion' => 'Envío a validación',
        'enviar_correo' => 'Envío por correo'
    );

    if (isset($acciones[$accion])) {
        return $acciones[$accion];
    }

    if ($accion === '' || $accion === '0') {
        if (stripos($descripcion, 'correo') !== false) {
            return 'Envío por correo';
        }
        if (stripos($descripcion, 'enviado a valid') !== false) {
            return 'Envío a validación';
        }
        if (stripos($descripcion, 'entregado') !== false || $estado === 'entregado') {
            return 'Entrega';
        }
        if (stripos($descripcion, 'validado') !== false || $estado === 'validado') {
            return 'Validación';
        }
        if (stripos($descripcion, 'rechazado') !== false || $estado === 'rechazado') {
            return 'Rechazo';
        }
        if (stripos($descripcion, 'actualizo el resultado') !== false || stripos($descripcion, 'actualizó el resultado') !== false) {
            return 'Edición';
        }
        if (stripos($descripcion, 'creo un resultado') !== false || stripos($descripcion, 'creó un resultado') !== false) {
            return 'Creación';
        }
    }

    if ($accion === '') {
        return 'Sin acción';
    }

    return ucwords(str_replace('_', ' ', $accion));
}

function obtenerNombreEntidadInventario($conexion, $entidad, $entidadId) {
    $entidadId = (int) $entidadId;
    if ($entidadId <= 0) {
        return '';
    }

    if ($entidad === 'categoria') {
        $stmt = $conexion->prepare("SELECT nombre FROM categorias_inventario WHERE id = ? LIMIT 1");
    } elseif ($entidad === 'insumo') {
        $stmt = $conexion->prepare("SELECT nombre_insumo FROM inventario WHERE id = ? LIMIT 1");
    } else {
        return '';
    }

    if (!$stmt) {
        return '';
    }

    $stmt->bind_param('i', $entidadId);
    $stmt->execute();
    $resultado = $stmt->get_result();
    if (!$resultado || $resultado->num_rows === 0) {
        return '';
    }

    $fila = $resultado->fetch_assoc();
    return trim((string) array_values($fila)[0]);
}

function formatearDescripcionAuditoriaInventario($conexion, $descripcion, $entidad = '', $entidadId = 0) {
    $descripcion = (string) $descripcion;
    $nombreEntidad = obtenerNombreEntidadInventario($conexion, (string) $entidad, $entidadId);

    if ($entidad === 'categoria' && strpos($descripcion, 'Cambio de estado de categoria ID ') !== false) {
        return preg_replace(
            '/Cambio de estado de categoria ID\s+\d+\s+a\s+/i',
            'Cambio de estado de categoria ' . ($nombreEntidad !== '' ? $nombreEntidad : 'N/D') . ' a ',
            $descripcion,
            1
        );
    }

    if ($entidad === 'insumo' && strpos($descripcion, 'Cambio de estado de insumo ID ') !== false) {
        return preg_replace(
            '/Cambio de estado de insumo ID\s+\d+\s+a\s+/i',
            'Cambio de estado de insumo ' . ($nombreEntidad !== '' ? $nombreEntidad : 'N/D') . ' a ',
            $descripcion,
            1
        );
    }

    if ($entidad === 'insumo' && preg_match('/^Insumo actualizado\s+-\s+.+\|\s*ID:\s*\d+/i', $descripcion)) {
        $descripcionSinId = preg_replace('/\s*\|\s*ID:\s*\d+/i', '', $descripcion, 1);
        if ($descripcionSinId !== null) {
            return $descripcionSinId;
        }
    }

    return $descripcion;
}

function obtenerNombreExamenAuditoriaAnalisis($conexion, $examenId) {
    $examenId = (int) $examenId;
    if ($examenId <= 0) {
        return '';
    }

    $stmt = $conexion->prepare("SELECT nombre FROM examenes WHERE id = ? LIMIT 1");
    if (!$stmt) {
        return '';
    }

    $stmt->bind_param('i', $examenId);
    $stmt->execute();
    $resultado = $stmt->get_result();
    if (!$resultado || $resultado->num_rows === 0) {
        return '';
    }

    $fila = $resultado->fetch_assoc();
    return trim((string) ($fila['nombre'] ?? ''));
}

function formatearDescripcionAuditoriaAnalisis($conexion, $descripcion) {
    $descripcion = (string) $descripcion;
    if (strpos($descripcion, 'Examen ID:') === false) {
        return $descripcion;
    }

    if (!preg_match('/\|\s*Examen ID:\s*(\d+)/i', $descripcion, $coincidencias)) {
        return $descripcion;
    }

    $nombreExamen = obtenerNombreExamenAuditoriaAnalisis($conexion, (int) $coincidencias[1]);
    $nombreMostrar = $nombreExamen !== '' ? $nombreExamen : 'N/D';

    return preg_replace('/\|\s*Examen ID:\s*\d+/i', '| Examen: ' . $nombreMostrar, $descripcion, 1);
}

function obtenerCedulaPacienteAuditoria($conexion, $pacienteId) {
    $pacienteId = (int) $pacienteId;
    if ($pacienteId <= 0) {
        return '';
    }

    $stmt = $conexion->prepare("SELECT cedula FROM pacientes WHERE id = ? LIMIT 1");
    if (!$stmt) {
        return '';
    }

    $stmt->bind_param('i', $pacienteId);
    $stmt->execute();
    $resultado = $stmt->get_result();
    if (!$resultado || $resultado->num_rows === 0) {
        return '';
    }

    $fila = $resultado->fetch_assoc();
    return trim((string) ($fila['cedula'] ?? ''));
}

function formatearDescripcionAuditoriaPaciente($conexion, $descripcion, $entidadId = 0) {
    $descripcion = (string) $descripcion;
    if (strpos($descripcion, '| ID:') === false) {
        return $descripcion;
    }

    $cedula = obtenerCedulaPacienteAuditoria($conexion, $entidadId);
    if ($cedula === '' && preg_match('/\|\s*ID:\s*(\d+)/i', $descripcion, $coincidencias)) {
        $cedula = obtenerCedulaPacienteAuditoria($conexion, (int) $coincidencias[1]);
    }

    $cedulaMostrar = $cedula !== '' ? $cedula : 'N/D';
    return preg_replace('/\|\s*ID:\s*\d+/i', '| Cédula: ' . $cedulaMostrar, $descripcion, 1);
}

function obtenerDatosUsuarioAuditoria($conexion, $usuarioId) {
    $usuarioId = (int) $usuarioId;
    if ($usuarioId <= 0) {
        return null;
    }

    $stmt = $conexion->prepare("SELECT nombre, usuario, email FROM usuarios WHERE id = ? LIMIT 1");
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $usuarioId);
    $stmt->execute();
    $resultado = $stmt->get_result();
    if (!$resultado || $resultado->num_rows === 0) {
        return null;
    }

    return $resultado->fetch_assoc();
}

function formatearIdentidadUsuarioAuditoria($nombre, $usuario, $email = '') {
    $nombre = trim((string) $nombre);
    $usuario = trim((string) $usuario);
    $email = trim((string) $email);

    $partes = [];

    if ($nombre !== '' && $usuario !== '') {
        $partes[] = $nombre . ' (' . $usuario . ')';
    } elseif ($nombre !== '') {
        $partes[] = $nombre;
    } elseif ($usuario !== '') {
        $partes[] = $usuario;
    } else {
        $partes[] = 'N/D';
    }

    if ($email !== '') {
        $partes[] = 'Correo: ' . $email;
    }

    return implode(' | ', $partes);
}

function formatearDescripcionAuditoriaUsuario($conexion, $descripcion, $entidadId = 0) {
    $descripcion = (string) $descripcion;
    $datosUsuario = obtenerDatosUsuarioAuditoria($conexion, $entidadId);
    $identidad = null;

    if (is_array($datosUsuario)) {
        $identidad = formatearIdentidadUsuarioAuditoria($datosUsuario['nombre'] ?? '', $datosUsuario['usuario'] ?? '', $datosUsuario['email'] ?? '');
    }

    if (preg_match('/^Cambio de estado de usuario ID\s+\d+\s+a\s+(.+)$/i', $descripcion, $coincidencias)) {
        $estado = trim((string) ($coincidencias[1] ?? ''));
        return 'Cambio de estado de usuario ' . ($identidad !== null ? $identidad : 'N/D') . ' a ' . $estado;
    }

    if (strpos($descripcion, '| ID:') !== false) {
        if (is_array($datosUsuario) && trim((string) ($datosUsuario['email'] ?? '')) !== '') {
            return preg_replace('/\|\s*ID:\s*\d+/i', '| Correo: ' . trim((string) $datosUsuario['email']), $descripcion, 1);
        }

        return preg_replace('/\|\s*ID:\s*\d+/i', '', $descripcion, 1);
    }

    return $descripcion;
}

/* ============================================================
   MÓDULO CITAS
   ============================================================ */

function reportesCitas($conexion) {
    // Inicializar variables de filtro
    $fecha_desde = isset($_POST['fecha_desde']) ? $_POST['fecha_desde'] : '';
    $fecha_hasta = isset($_POST['fecha_hasta']) ? $_POST['fecha_hasta'] : '';
    $accion_filtro = isset($_POST['accion']) ? $_POST['accion'] : '';
    $usuario_filtro = isset($_POST['usuario_id']) ? trim((string) $_POST['usuario_id']) : '';
    $usuarios_disponibles = obtenerOpcionesUsuariosReporteSesiones($conexion);

    // Construir la consulta SQL base para auditoría de citas
    $sql = "SELECT id, usuario_id, nombre, accion, descripcion, fecha FROM auditoria WHERE modulo = 'citas'";
    $params = array();
    $types = "";

    if (!empty($fecha_desde)) {
        $sql .= " AND fecha >= ?";
        $params[] = $fecha_desde;
        $types .= "s";
    }
    if (!empty($fecha_hasta)) {
        $sql .= " AND fecha <= ?";
        $params[] = $fecha_hasta;
        $types .= "s";
    }
    if (!empty($accion_filtro) && $accion_filtro != '#') {
        $sql .= " AND accion = ?";
        $params[] = $accion_filtro;
        $types .= "s";
    }
    aplicarFiltroUsuarioAuditoriaSql($sql, $params, $types, $usuario_filtro);
    $sql .= " ORDER BY fecha DESC";

    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $resultado = $stmt->get_result();
    } else {
        $resultado = $conexion->query($sql);
    }

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<h2>Reportes de Auditoría - Citas</h2>';
    echo '<a href="?page=dashboard&section=reportes" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '</div>';

    // Formulario de filtros solo con Creación, Edición y Eliminación
    echo '
    <div class="form-container" style="margin-bottom: 20px;">
        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 20px;">
                <div class="form-group-usuarios">
                    <label>Fecha Desde *</label>
                    <input type="date" name="fecha_desde" value="'.htmlspecialchars($fecha_desde).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label>Fecha Hasta *</label>
                    <input type="date" name="fecha_hasta" value="'.htmlspecialchars($fecha_hasta).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label for="accion">Filtrar por acción</label>
                    <select id="accion" name="accion">
                        <option value="#" '.($accion_filtro == '#' ? 'selected' : '').'>--Todas las acciones--</option>
                        <option value="crear" '.($accion_filtro == 'crear' ? 'selected' : '').'>Creación</option>
                        <option value="actualizar" '.($accion_filtro == 'actualizar' ? 'selected' : '').'>Edición</option>
                        <option value="eliminar" '.($accion_filtro == 'eliminar' ? 'selected' : '').'>Eliminación</option>
                    </select>
                </div>
                <div class="form-group-usuarios">
                    <label for="usuario_id">Filtrar por usuario</label>
                    <select id="usuario_id" name="usuario_id">
                        '.renderSelectUsuariosReporteHtml($usuarios_disponibles, $usuario_filtro).'
                    </select>
                </div>
            </div>
            <div class="form-actions" style="margin-top: 20px; display: flex; align-items: center;">
                <button type="submit" name="filtrar" class="btn btn-primary">Generar Reporte</button>
                '.renderBotonesExportacionReporteHtml('citas').'
                '.((tieneFiltrosReporteAplicados($fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro)) ?
                '<a href="?page=dashboard&section=reportes&action=citas" class="btn btn-secondary" style="margin-left: 10px;">Limpiar Filtros</a>' : '').'
            </div>
        </form>
    </div>';

    // Resumen de filtros aplicados (actualizado)
    $accion_nombres = array(
        'crear' => 'Creación',
        'actualizar' => 'Edición',
        'eliminar' => 'Eliminación'
    );
    $filters = obtenerResumenFiltrosAuditoriaReporte($conexion, $fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro, $accion_nombres);
    if (!empty($filters)) {
        echo '<div class="filter-summary">';
        echo '<p><strong>Filtros aplicados:</strong> ';
        echo implode(', ', $filters);
        echo '</p>';
        echo '</div>';
    }

    echo '<div class="table-responsive">';
    echo '<table class="users-table">';
    echo '<thead>
            <tr>
                <th>Fecha</th>
                <th>Usuario</th>
                <th>Acción</th>
                <th>Descripción</th>
                <th>Detalles</th>
            </tr>
          </thead><tbody>';

    if ($resultado && $resultado->num_rows > 0) {
        $contador = 0;
        while ($p = $resultado->fetch_assoc()) {
            $contador++;
            $fecha_formateada = formatearFechaReporte($p['fecha']);
            
            // Traducción de acciones (solo las que pueden aparecer)
            // Si por alguna razón aparecen acciones de validación/entrega, se muestran como vienen
            $accion_mostrar = isset($accion_nombres[$p['accion']]) ? $accion_nombres[$p['accion']] : htmlspecialchars($p['accion']);
            
            echo "<tr>
                    <td>".$fecha_formateada."</td>
                    <td>".htmlspecialchars($p['nombre'])."</td>
                    <td>".$accion_mostrar."</td>
                    <td>".htmlspecialchars($p['descripcion'])."</td>
                    <td>
                        <a href='?page=dashboard&section=reportes&action=view_reporte&id=".$p['id']."' 
                           class='btn-action btn-view' title='Ver detalles'>
                           <i class='fas fa-eye'></i>
                        </a>
                    </td>
                  </tr>";
        }
        echo '<tr><td colspan="5" style="text-align: right; padding: 10px; background-color: #f8f9fa; font-weight: bold;">
                Total de registros: ' . $contador . '
              </td></tr>';
    } else {
        echo '<tr><td colspan="5" class="no-data">No se encontraron registros de auditoría de citas con los filtros aplicados.</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div></div>';
}

function viewReporte($conexion, $id = null) {
    // Validar que el ID sea válido
    if (!$id || !is_numeric($id) || $id <= 0) {
        echo '<div class="alert alert-danger">ID de registro no válido.</div>';
        echo '<a href="?page=dashboard&section=reportes" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }
    
    // Consulta para obtener todos los detalles del registro de auditoría
    $stmt = $conexion->prepare("SELECT * FROM auditoria WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $reporte = $resultado->fetch_assoc();

    if (!$reporte) {
        echo '<div class="alert alert-warning">El registro de auditoría no existe o ha sido eliminado.</div>';
        echo '<a href="?page=dashboard&section=reportes" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }
    
    // Formatear fecha para mejor visualización
    $fecha_formateada = formatearFechaReporte($reporte['fecha'], true);

    $backUrl = '?page=dashboard&section=reportes';
    $titulo = 'Detalles del Registro';

    if (($reporte['modulo'] ?? '') === 'citas') {
        $backUrl = '?page=dashboard&section=reportes&action=citas';
        $titulo = 'Detalles del Registro - Citas';
    } elseif (($reporte['modulo'] ?? '') === 'muestras') {
        $backUrl = '?page=dashboard&section=reportes&action=muestras';
        $titulo = 'Detalles del Registro - Muestras';
    }

    // Traducir tipo de acción
    $accion_nombres = array(
        'crear' => 'Creación',
        'actualizar' => 'Edición',
        'eliminar' => 'Eliminación'
    );

    $accion_mostrar = isset($accion_nombres[$reporte['accion']]) ?
                      $accion_nombres[$reporte['accion']] :
                      htmlspecialchars($reporte['accion']);

    renderDetalleReporteView(
        $titulo,
        $backUrl,
        $fecha_formateada,
        $reporte['nombre'],
        $accion_mostrar,
        $reporte['descripcion'],
        $reporte['estado'] ?? '-'
    );
}

/* ============================================================
   MÓDULO MUESTRAS
   ============================================================ */
function reportesMuestras($conexion) {
    // Inicializar variables de filtro
    $fecha_desde = isset($_POST['fecha_desde']) ? $_POST['fecha_desde'] : '';
    $fecha_hasta = isset($_POST['fecha_hasta']) ? $_POST['fecha_hasta'] : '';
    $accion_filtro = isset($_POST['accion']) ? $_POST['accion'] : '';
    $usuario_filtro = isset($_POST['usuario_id']) ? trim((string) $_POST['usuario_id']) : '';
    $usuarios_disponibles = obtenerOpcionesUsuariosReporteSesiones($conexion);

    // Construir la consulta SQL base para auditoría de muestras
    $sql = "SELECT id, usuario_id, nombre, accion, descripcion, fecha, entidad_id FROM auditoria WHERE modulo = 'muestras'";
    $params = array();
    $types = "";

    // Aplicar filtro de fecha desde
    if (!empty($fecha_desde)) {
        $sql .= " AND fecha >= ?";
        $params[] = $fecha_desde;
        $types .= "s";
    }

    // Aplicar filtro de fecha hasta
    if (!empty($fecha_hasta)) {
        $sql .= " AND fecha <= ?";
        $params[] = $fecha_hasta;
        $types .= "s";
    }

    // Aplicar filtro por tipo de acción
    if (!empty($accion_filtro) && $accion_filtro != '#') {
        $sql .= " AND accion = ?";
        $params[] = $accion_filtro;
        $types .= "s";
    }
    aplicarFiltroUsuarioAuditoriaSql($sql, $params, $types, $usuario_filtro);

    // Ordenar por fecha más reciente primero
    $sql .= " ORDER BY fecha DESC";

    // Preparar y ejecutar la consulta
    $stmt = $conexion->prepare($sql);

    if ($stmt) {
        // Vincular parámetros si existen
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $resultado = $stmt->get_result();
    } else {
        // Si hay error en la preparación, usar consulta simple
        $resultado = $conexion->query($sql);
    }

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<h2>Reportes de Auditoría - Muestras</h2>';
    echo '<a href="?page=dashboard&section=reportes" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '</div>';
    echo '<div>';

    echo '
    <div class="form-container">
        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
                <div class="form-group-usuarios">
                    <label>Fecha Desde *</label>
                    <input type="date" name="fecha_desde" value="'.htmlspecialchars($fecha_desde).'" required>
                </div>

                <div class="form-group-usuarios">
                    <label>Fecha Hasta *</label>
                    <input type="date" name="fecha_hasta" value="'.htmlspecialchars($fecha_hasta).'" required>
                </div>

                <div class="form-group-usuarios">
                    <label for="accion">Filtrar por acción</label>
                    <select id="accion" name="accion">
                        <option value="#" '.($accion_filtro == '#' ? 'selected' : '').'>--Todas las acciones--</option>
                        <option value="crear" '.($accion_filtro == 'crear' ? 'selected' : '').'>Creación</option>
                        <option value="actualizar" '.($accion_filtro == 'actualizar' ? 'selected' : '').'>Edición</option>
                        <option value="eliminar" '.($accion_filtro == 'eliminar' ? 'selected' : '').'>Eliminación</option>
                    </select>
                </div>
                <div class="form-group-usuarios">
                    <label for="usuario_id">Filtrar por usuario</label>
                    <select id="usuario_id" name="usuario_id">
                        '.renderSelectUsuariosReporteHtml($usuarios_disponibles, $usuario_filtro).'
                    </select>
                </div>
            </div> 
            <div class="form-actions">
                <button type="submit" name="filtrar" class="btn btn-primary">Generar Reporte</button>
                '.renderBotonesExportacionReporteHtml('muestras').'
                
                <!-- Botón para limpiar filtros -->
                '.((tieneFiltrosReporteAplicados($fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro)) ? 
                '<a href="?page=dashboard&section=reportes&action=muestras" class="btn btn-secondary" style="margin-left: 10px;">Limpiar Filtros</a>' : '').'
            </div>   
        </form>
    </div>';

    echo '</div>';

    // Mostrar resumen de filtros aplicados
    $accion_nombres = array(
        'crear' => 'Creación',
        'actualizar' => 'Edición',
        'eliminar' => 'Eliminación',
    );
    $filters = obtenerResumenFiltrosAuditoriaReporte($conexion, $fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro, $accion_nombres);
    if (!empty($filters)) {
        echo '<div class="filter-summary">';
        echo '<p><strong>Filtros aplicados:</strong> ';
        echo implode(', ', $filters);
        echo '</p>';
        echo '</div>';
    }

    echo '<div class="table-responsive">';
    echo '<table class="users-table">';
    echo '<thead>
            <tr>
                <th>Fecha</th>
                <th>Usuario</th>
                <th>Acción</th>
                <th>Descripción</th>
                <th>Detalles</th>
            </tr>
          </thead><tbody>';

    if ($resultado && $resultado->num_rows > 0) {
        $contador = 0;
        while ($p = $resultado->fetch_assoc()) {
            $contador++;
            $descripcion_mostrar = formatearDescripcionAuditoriaMuestra($conexion, $p['descripcion'], $p['entidad_id'] ?? 0);
            
            // Formatear fecha para mejor visualización
            $fecha_formateada = formatearFechaReporte($p['fecha']);
            
            // Traducir tipo de acción para mejor visualización
            $accion_mostrar = isset($accion_nombres[$p['accion']]) ? 
                           $accion_nombres[$p['accion']] : 
                           htmlspecialchars($p['accion']);
            
            echo "<tr>
                    <td>".$fecha_formateada."</td>
                    <td>".htmlspecialchars($p['nombre'])."</td>
                    <td>".$accion_mostrar."</td>
                    <td>".htmlspecialchars($descripcion_mostrar)."</td>
                    <td>
                        <a href='?page=dashboard&section=reportes&action=view_reporte&id=".$p['id']."' 
                           class='btn-action btn-view' 
                           title='Ver detalles'>
                           <i class='fas fa-eye'></i>
                        </a>
                    </td>
                  </tr>";
        }
        
        // Mostrar contador de resultados
        echo '<tr><td colspan="5" style="text-align: right; padding: 10px; background-color: #f8f9fa; font-weight: bold;">
                Total de registros: ' . $contador . '
              </td></tr>';
    } else {
        echo '<tr><td colspan="5" class="no-data">No se encontraron registros de auditoría de muestras con los filtros aplicados.</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div></div>';
}

function viewReporteMuestra($conexion, $id = null) {
    // Validar que el ID sea válido
    if (!$id || !is_numeric($id) || $id <= 0) {
        echo '<div class="alert alert-danger">ID de registro no válido.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=muestras" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }
    
    // Consulta para obtener todos los detalles del registro de auditoría
    $stmt = $conexion->prepare("SELECT * FROM auditoria WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $reporte = $resultado->fetch_assoc();

    if (!$reporte) {
        echo '<div class="alert alert-warning">El registro de auditoría no existe o ha sido eliminado.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=muestras" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }
    
    // Formatear fecha para mejor visualización
    $fecha_formateada = formatearFechaReporte($reporte['fecha'], true);
    
    // Traducir tipo de acción
    $accion_nombres = array(
        'crear' => 'Creación',
        'actualizar' => 'Edición',
        'eliminar' => 'Eliminación',
    );
    
    $accion_mostrar = isset($accion_nombres[$reporte['accion']]) ? 
                      $accion_nombres[$reporte['accion']] : 
                      htmlspecialchars($reporte['accion']);
    $descripcion_mostrar = formatearDescripcionAuditoriaMuestra($conexion, $reporte['descripcion'], $reporte['entidad_id'] ?? 0);
    
    renderDetalleReporteView(
        'Detalles del Registro - Muestras',
        '?page=dashboard&section=reportes&action=muestras',
        $fecha_formateada,
        $reporte['nombre'],
        $accion_mostrar,
        $descripcion_mostrar,
        $reporte['estado'] ?? '-'
    );
}

/* ============================================================
   MÓDULO RESULTADOS
   ============================================================ */

function reportesResultados($conexion) {
    // Inicializar variables de filtro
    $fecha_desde = isset($_POST['fecha_desde']) ? $_POST['fecha_desde'] : '';
    $fecha_hasta = isset($_POST['fecha_hasta']) ? $_POST['fecha_hasta'] : '';
    $accion_filtro = isset($_POST['accion']) ? $_POST['accion'] : '';
    $usuario_filtro = isset($_POST['usuario_id']) ? trim((string) $_POST['usuario_id']) : '';
    $usuarios_disponibles = obtenerOpcionesUsuariosReporteSesiones($conexion);

    $sql = "SELECT id, usuario_id, nombre, accion, descripcion, fecha, estado FROM auditoria WHERE modulo = 'resultados'";
    $params = array();
    $types = "";

    if (!empty($fecha_desde)) {
        $sql .= " AND fecha >= ?";
        $params[] = $fecha_desde;
        $types .= "s";
    }
    if (!empty($fecha_hasta)) {
        $sql .= " AND fecha <= ?";
        $params[] = $fecha_hasta;
        $types .= "s";
    }
    if (!empty($accion_filtro) && $accion_filtro != '#') {
        $sql .= " AND accion = ?";
        $params[] = $accion_filtro;
        $types .= "s";
    }
    aplicarFiltroUsuarioAuditoriaSql($sql, $params, $types, $usuario_filtro);
    $sql .= " ORDER BY fecha DESC";

    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $resultado = $stmt->get_result();
    } else {
        $resultado = $conexion->query($sql);
    }

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<h2>Reportes de Auditoría - Resultados</h2>';
    echo '<a href="?page=dashboard&section=reportes" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '</div>';

    // Formulario con nuevas opciones
    echo '
    <div class="form-container">
        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
                <div class="form-group-usuarios">
                    <label>Fecha Desde *</label>
                    <input type="date" name="fecha_desde" value="'.htmlspecialchars($fecha_desde).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label>Fecha Hasta *</label>
                    <input type="date" name="fecha_hasta" value="'.htmlspecialchars($fecha_hasta).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label for="accion">Filtrar por acción</label>
                    <select id="accion" name="accion">
                        <option value="#" '.($accion_filtro == '#' ? 'selected' : '').'>--Todas las acciones--</option>
                        <option value="crear" '.($accion_filtro == 'crear' ? 'selected' : '').'>Creación</option>
                        <option value="editar" '.($accion_filtro == 'editar' ? 'selected' : '').'>Edición</option>
                        <option value="validar" '.($accion_filtro == 'validar' ? 'selected' : '').'>Validación</option>
                        <option value="rechazar" '.($accion_filtro == 'rechazar' ? 'selected' : '').'>Rechazo</option>
                        <option value="enviar_validacion" '.($accion_filtro == 'enviar_validacion' ? 'selected' : '').'>Envío a validación</option>
                        <option value="entregar" '.($accion_filtro == 'entregar' ? 'selected' : '').'>Entrega</option>
                        <option value="enviar_correo" '.($accion_filtro == 'enviar_correo' ? 'selected' : '').'>Envío por correo</option>
                    </select>
                </div>
                <div class="form-group-usuarios">
                    <label for="usuario_id">Filtrar por usuario</label>
                    <select id="usuario_id" name="usuario_id">
                        '.renderSelectUsuariosReporteHtml($usuarios_disponibles, $usuario_filtro).'
                    </select>
                </div>
            </div> 
            <div class="form-actions">
                <button type="submit" name="filtrar" class="btn btn-primary">Generar Reporte</button>
                '.renderBotonesExportacionReporteHtml('resultados').'
                '.((tieneFiltrosReporteAplicados($fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro)) ? 
                '<a href="?page=dashboard&section=reportes&action=resultados" class="btn btn-secondary" style="margin-left: 10px;">Limpiar Filtros</a>' : '').'
            </div>   
        </form>
    </div>';

    // Resumen de filtros aplicados
    $accion_nombres = array(
        'crear' => 'Creación',
        'editar' => 'Edición',
        'validar' => 'Validación',
        'rechazar' => 'Rechazo',
        'enviar_validacion' => 'Envío a validación',
        'entregar' => 'Entrega',
        'enviar_correo' => 'Envío por correo'
    );
    $filters = obtenerResumenFiltrosAuditoriaReporte($conexion, $fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro, $accion_nombres);
    if (!empty($filters)) {
        echo '<div class="filter-summary">';
        echo '<p><strong>Filtros aplicados:</strong> ';
        echo implode(', ', $filters);
        echo '</p>';
        echo '</div>';
    }

    echo '<div class="table-responsive">';
    echo '<table class="users-table">';
    echo '<thead>
            <tr>
                <th>Fecha</th>
                <th>Usuario</th>
                <th>Acción</th>
                <th>Descripción</th>
                <th>Detalles</th>
            </tr>
          </thead><tbody>';

    if ($resultado && $resultado->num_rows > 0) {
        $contador = 0;
        while ($p = $resultado->fetch_assoc()) {
            $contador++;
            $fecha_formateada = formatearFechaReporte($p['fecha']);
            $accion_mostrar = formatearAccionAuditoriaResultado($p['accion'], $p['descripcion'], $p['estado'] ?? '');
            
            echo "<tr>
                    <td>".$fecha_formateada."</td>
                    <td>".htmlspecialchars($p['nombre'])."</td>
                    <td>".$accion_mostrar."</td>
                    <td>".htmlspecialchars($p['descripcion'])."</td>
                    <td>
                        <a href='?page=dashboard&section=reportes&action=view_reporte_resultado&id=".$p['id']."' 
                           class='btn-action btn-view' title='Ver detalles'>
                           <i class='fas fa-eye'></i>
                        </a>
                    </td>
                  </tr>";
        }
        echo '<tr><td colspan="5" style="text-align: right; padding: 10px; background-color: #f8f9fa; font-weight: bold;">
                Total de registros: ' . $contador . '
              </td></tr>';
    } else {
        echo '<tr><td colspan="5" class="no-data">No se encontraron registros de auditoría de resultados con los filtros aplicados.</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div></div>';
}

function viewReporteResultado($conexion, $id = null) {
    // Validar que el ID sea válido
    if (!$id || !is_numeric($id) || $id <= 0) {
        echo '<div class="alert alert-danger">ID de registro no válido.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=resultados" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }
    
    // Consulta para obtener todos los detalles del registro de auditoría
    $stmt = $conexion->prepare("SELECT * FROM auditoria WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $reporte = $resultado->fetch_assoc();

    if (!$reporte) {
        echo '<div class="alert alert-warning">El registro de auditoría no existe o ha sido eliminado.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=resultados" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }
    
    // Formatear fecha para mejor visualización
    $fecha_formateada = formatearFechaReporte($reporte['fecha'], true);
    
    // Traducir tipo de acción
    $accion_mostrar = formatearAccionAuditoriaResultado($reporte['accion'], $reporte['descripcion'], $reporte['estado'] ?? '');
    
    renderDetalleReporteView(
        'Detalles del Registro - Resultado',
        '?page=dashboard&section=reportes&action=resultados',
        $fecha_formateada,
        $reporte['nombre'],
        $accion_mostrar,
        $reporte['descripcion'],
        $reporte['estado'] ?? '-'
    );
}

/* ============================================================
   MÓDULO INVENTARIO
   ============================================================ */

function reportesInventario($conexion) {
    // Inicializar variables de filtro
    $fecha_desde = isset($_POST['fecha_desde']) ? $_POST['fecha_desde'] : '';
    $fecha_hasta = isset($_POST['fecha_hasta']) ? $_POST['fecha_hasta'] : '';
    $accion_filtro = isset($_POST['accion']) ? $_POST['accion'] : '';
    $usuario_filtro = isset($_POST['usuario_id']) ? trim((string) $_POST['usuario_id']) : '';
    $usuarios_disponibles = obtenerOpcionesUsuariosReporteSesiones($conexion);

    $sql = "SELECT id, usuario_id, nombre, accion, descripcion, fecha, entidad, entidad_id FROM auditoria WHERE modulo = 'inventario'";
    $params = array();
    $types = "";

    if (!empty($fecha_desde)) {
        $sql .= " AND fecha >= ?";
        $params[] = $fecha_desde;
        $types .= "s";
    }
    if (!empty($fecha_hasta)) {
        $sql .= " AND fecha <= ?";
        $params[] = $fecha_hasta;
        $types .= "s";
    }
    if (!empty($accion_filtro) && $accion_filtro != '#') {
        $sql .= " AND accion = ?";
        $params[] = $accion_filtro;
        $types .= "s";
    }
    aplicarFiltroUsuarioAuditoriaSql($sql, $params, $types, $usuario_filtro);
    $sql .= " ORDER BY fecha DESC";

    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $resultado = $stmt->get_result();
    } else {
        $resultado = $conexion->query($sql);
    }

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<h2>Reportes de Auditoría - Inventario</h2>';
    echo '<div class="report-type-selector">';
    echo '<a href="?page=dashboard&section=reportes&action=inventario" class="btn btn-primary">Inventario</a>';
    echo '<a href="?page=dashboard&section=reportes&action=proveedores" class="btn btn-secondary" style="margin-left: 10px;">Proveedores</a>';
    echo '<a href="?page=dashboard&section=reportes" class="btn btn-secondary" style="margin-left: 10px;"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '</div>';
    echo '</div>';

    // Formulario con nuevas opciones
    echo '
    <div class="form-container">
        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
                <div class="form-group-usuarios">
                    <label>Fecha Desde *</label>
                    <input type="date" name="fecha_desde" value="'.htmlspecialchars($fecha_desde).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label>Fecha Hasta *</label>
                    <input type="date" name="fecha_hasta" value="'.htmlspecialchars($fecha_hasta).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label for="accion">Filtrar por acción</label>
                    <select id="accion" name="accion">
                        <option value="#" '.($accion_filtro == '#' ? 'selected' : '').'>--Todas las acciones--</option>
                        <option value="crear_categoria" '.($accion_filtro == 'crear_categoria' ? 'selected' : '').'>Crear categoría</option>
                        <option value="actualizar_categoria" '.($accion_filtro == 'actualizar_categoria' ? 'selected' : '').'>Actualizar categoría</option>
                        <option value="cambiar_estado_categoria" '.($accion_filtro == 'cambiar_estado_categoria' ? 'selected' : '').'>Estado categoría</option>
                        <option value="eliminar_categoria" '.($accion_filtro == 'eliminar_categoria' ? 'selected' : '').'>Eliminar categoría</option>
                        <option value="crear_proveedor" '.($accion_filtro == 'crear_proveedor' ? 'selected' : '').'>Crear proveedor</option>
                        <option value="actualizar_proveedor" '.($accion_filtro == 'actualizar_proveedor' ? 'selected' : '').'>Actualizar proveedor</option>
                        <option value="eliminar_proveedor" '.($accion_filtro == 'eliminar_proveedor' ? 'selected' : '').'>Eliminar proveedor</option>
                        <option value="crear_insumo" '.($accion_filtro == 'crear_insumo' ? 'selected' : '').'>Crear insumo</option>
                        <option value="actualizar_insumo" '.($accion_filtro == 'actualizar_insumo' ? 'selected' : '').'>Actualizar insumo</option>
                        <option value="cambiar_estado_insumo" '.($accion_filtro == 'cambiar_estado_insumo' ? 'selected' : '').'>Estado insumo</option>
                        <option value="eliminar_insumo" '.($accion_filtro == 'eliminar_insumo' ? 'selected' : '').'>Eliminar insumo</option>
                        <option value="consumo_ajuste" '.($accion_filtro == 'consumo_ajuste' ? 'selected' : '').'>Consumo ajuste</option>
                    </select>
                </div>
                <div class="form-group-usuarios">
                    <label for="usuario_id">Filtrar por usuario</label>
                    <select id="usuario_id" name="usuario_id">
                        '.renderSelectUsuariosReporteHtml($usuarios_disponibles, $usuario_filtro).'
                    </select>
                </div>
            </div> 
            <div class="form-actions">
                <button type="submit" name="filtrar" class="btn btn-primary">Generar Reporte</button>
                '.renderBotonesExportacionReporteHtml('inventario').'
                '.((tieneFiltrosReporteAplicados($fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro)) ? 
                '<a href="?page=dashboard&section=reportes&action=inventario" class="btn btn-secondary" style="margin-left: 10px;">Limpiar Filtros</a>' : '').'
            </div>   
        </form>
    </div>';

    // Resumen de filtros aplicados
    $accion_nombres = array(
        'crear_categoria' => 'Crear categoría',
        'actualizar_categoria' => 'Actualizar categoría',
        'cambiar_estado_categoria' => 'Estado categoría',
        'eliminar_categoria' => 'Eliminar categoría',
        'crear_proveedor' => 'Crear proveedor',
        'actualizar_proveedor' => 'Actualizar proveedor',
        'eliminar_proveedor' => 'Eliminar proveedor',
        'crear_insumo' => 'Crear insumo',
        'actualizar_insumo' => 'Actualizar insumo',
        'cambiar_estado_insumo' => 'Estado insumo',
        'eliminar_insumo' => 'Eliminar insumo',
        'consumo_ajuste' => 'Consumo ajuste'
    );
    $filters = obtenerResumenFiltrosAuditoriaReporte($conexion, $fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro, $accion_nombres);
    if (!empty($filters)) {
        echo '<div class="filter-summary">';
        echo '<p><strong>Filtros aplicados:</strong> ';
        echo implode(', ', $filters);
        echo '</p>';
        echo '</div>';
    }

    echo '<div class="table-responsive">';
    echo '<table class="users-table">';
    echo '<thead>
            <tr>
                <th>Fecha</th>
                <th>Usuario</th>
                <th>Acción</th>
                <th>Descripción</th>
                <th>Detalles</th>
            </tr>
          </thead><tbody>';

    if ($resultado && $resultado->num_rows > 0) {
        $contador = 0;
        while ($p = $resultado->fetch_assoc()) {
            $contador++;
            $fecha_formateada = formatearFechaReporte($p['fecha']);
            $descripcion_mostrar = formatearDescripcionAuditoriaInventario($conexion, $p['descripcion'], $p['entidad'] ?? '', (int) ($p['entidad_id'] ?? 0));
            
            $accion_mostrar = isset($accion_nombres[$p['accion']]) ? $accion_nombres[$p['accion']] : htmlspecialchars($p['accion']);
            
            echo "<tr>
                    <td>".$fecha_formateada."</td>
                    <td>".htmlspecialchars($p['nombre'])."</td>
                    <td>".$accion_mostrar."</td>
                    <td>".htmlspecialchars($descripcion_mostrar)."</td>
                    <td>
                        <a href='?page=dashboard&section=reportes&action=view_inventario&id=".$p['id']."' 
                           class='btn-action btn-view' title='Ver detalles'>
                           <i class='fas fa-eye'></i>
                        </a>
                    </td>
                  </tr>";
        }
        echo '<tr><td colspan="5" style="text-align: right; padding: 10px; background-color: #f8f9fa; font-weight: bold;">
                Total de registros: ' . $contador . '
              </td></tr>';
    } else {
        echo '<tr><td colspan="5" class="no-data">No se encontraron registros de auditoría de inventario con los filtros aplicados.</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div></div>';
}

function viewInventario($conexion, $id) {
    // Validar que el ID sea válido
    if (!$id || !is_numeric($id) || $id <= 0) {
        echo '<div class="alert alert-danger">ID de registro no válido.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=inventario" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }
    
    // Consulta para obtener todos los detalles del registro de auditoría
    $stmt = $conexion->prepare("SELECT * FROM auditoria WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $reporte = $resultado->fetch_assoc();

    if (!$reporte) {
        echo '<div class="alert alert-warning">El registro de auditoría no existe o ha sido eliminado.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=inventario" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }
    
    // Verificar que sea un registro de inventario
    if (($reporte['modulo'] ?? '') != 'inventario') {
        echo '<div class="alert alert-warning">Este registro no pertenece a inventario.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=inventario" class="btn btn-secondary">Volver a Reportes de Inventario</a>';
        return;
    }
    
    // Formatear fecha para mejor visualización
    $fecha_formateada = formatearFechaReporte($reporte['fecha'], true);
    
    // Traducir tipo de acción
    $accion_nombres = array(
        'crear_categoria' => 'Crear categoría',
        'actualizar_categoria' => 'Actualizar categoría',
        'cambiar_estado_categoria' => 'Estado categoría',
        'eliminar_categoria' => 'Eliminar categoría',
        'crear_proveedor' => 'Crear proveedor',
        'actualizar_proveedor' => 'Actualizar proveedor',
        'eliminar_proveedor' => 'Eliminar proveedor',
        'crear_insumo' => 'Crear insumo',
        'actualizar_insumo' => 'Actualizar insumo',
        'cambiar_estado_insumo' => 'Estado insumo',
        'eliminar_insumo' => 'Eliminar insumo',
        'consumo_ajuste' => 'Consumo ajuste'
    );
    
    $accion_mostrar = isset($accion_nombres[$reporte['accion']]) ? 
                      $accion_nombres[$reporte['accion']] : 
                      htmlspecialchars($reporte['accion']);
    $descripcion_mostrar = formatearDescripcionAuditoriaInventario($conexion, $reporte['descripcion'], $reporte['entidad'] ?? '', (int) ($reporte['entidad_id'] ?? 0));
    
    renderDetalleReporteView(
        'Detalles del Registro - Inventario',
        '?page=dashboard&section=reportes&action=inventario',
        $fecha_formateada,
        $reporte['nombre'],
        $accion_mostrar,
        $descripcion_mostrar,
        $reporte['estado'] ?? '-'
    );
}

/* ============================================================
   MÓDULO PROVEEDORES
   ============================================================ */

function reportesProveedores($conexion) {
    // Inicializar variables de filtro
    $fecha_desde = isset($_POST['fecha_desde']) ? $_POST['fecha_desde'] : '';
    $fecha_hasta = isset($_POST['fecha_hasta']) ? $_POST['fecha_hasta'] : '';
    $accion_filtro = isset($_POST['accion']) ? $_POST['accion'] : '';
    $usuario_filtro = isset($_POST['usuario_id']) ? trim((string) $_POST['usuario_id']) : '';
    $usuarios_disponibles = obtenerOpcionesUsuariosReporteSesiones($conexion);

    $sql = "SELECT id, usuario_id, nombre, accion, descripcion, fecha FROM auditoria WHERE modulo = 'inventario' AND entidad = 'proveedor'";
    $params = array();
    $types = "";

    if (!empty($fecha_desde)) {
        $sql .= " AND fecha >= ?";
        $params[] = $fecha_desde;
        $types .= "s";
    }
    if (!empty($fecha_hasta)) {
        $sql .= " AND fecha <= ?";
        $params[] = $fecha_hasta;
        $types .= "s";
    }
    if (!empty($accion_filtro) && $accion_filtro != '#') {
        $sql .= " AND accion = ?";
        $params[] = $accion_filtro;
        $types .= "s";
    }
    aplicarFiltroUsuarioAuditoriaSql($sql, $params, $types, $usuario_filtro);
    $sql .= " ORDER BY fecha DESC";

    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $resultado = $stmt->get_result();
    } else {
        $resultado = $conexion->query($sql);
    }

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<h2>Reportes de Auditoría - Proveedores</h2>';
    echo '<div class="report-type-selector">';
    echo '<a href="?page=dashboard&section=reportes&action=inventario" class="btn btn-secondary">Inventario</a>';
    echo '<a href="?page=dashboard&section=reportes&action=proveedores" class="btn btn-primary" style="margin-left: 10px;">Proveedores</a>';
    echo '</div>';
    echo '</div>';

    // Formulario con nuevas opciones
    echo '
    <div class="form-container">
        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
                <div class="form-group-usuarios">
                    <label>Fecha Desde *</label>
                    <input type="date" name="fecha_desde" value="'.htmlspecialchars($fecha_desde).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label>Fecha Hasta *</label>
                    <input type="date" name="fecha_hasta" value="'.htmlspecialchars($fecha_hasta).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label for="accion">Filtrar por acción</label>
                    <select id="accion" name="accion">
                        <option value="#" '.($accion_filtro == '#' ? 'selected' : '').'>--Todas las acciones--</option>
                        <option value="crear_proveedor" '.($accion_filtro == 'crear_proveedor' ? 'selected' : '').'>Creación</option>
                        <option value="actualizar_proveedor" '.($accion_filtro == 'actualizar_proveedor' ? 'selected' : '').'>Edición</option>
                        <option value="eliminar_proveedor" '.($accion_filtro == 'eliminar_proveedor' ? 'selected' : '').'>Eliminación</option>
                    </select>
                </div>
                <div class="form-group-usuarios">
                    <label for="usuario_id">Filtrar por usuario</label>
                    <select id="usuario_id" name="usuario_id">
                        '.renderSelectUsuariosReporteHtml($usuarios_disponibles, $usuario_filtro).'
                    </select>
                </div>
            </div> 
            <div class="form-actions">
                <button type="submit" name="filtrar" class="btn btn-primary">Generar Reporte</button>
                '.renderBotonesExportacionReporteHtml('proveedores').'
                '.((tieneFiltrosReporteAplicados($fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro)) ? 
                '<a href="?page=dashboard&section=reportes&action=proveedores" class="btn btn-secondary" style="margin-left: 10px;">Limpiar Filtros</a>' : '').'
            </div>   
        </form>
    </div>';

    // Resumen de filtros aplicados
    $accion_nombres = array(
        'crear_proveedor' => 'Creación',
        'actualizar_proveedor' => 'Edición',
        'eliminar_proveedor' => 'Eliminación'
    );
    $filters = obtenerResumenFiltrosAuditoriaReporte($conexion, $fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro, $accion_nombres);
    if (!empty($filters)) {
        echo '<div class="filter-summary">';
        echo '<p><strong>Filtros aplicados:</strong> ';
        echo implode(', ', $filters);
        echo '</p>';
        echo '</div>';
    }

    echo '<div class="table-responsive">';
    echo '<table class="users-table">';
    echo '<thead>
            <tr>
                <th>Fecha</th>
                <th>Usuario</th>
                <th>Acción</th>
                <th>Descripción</th>
                <th>Detalles</th>
            </tr>
          </thead><tbody>';

    if ($resultado && $resultado->num_rows > 0) {
        $contador = 0;
        while ($p = $resultado->fetch_assoc()) {
            $contador++;
            $fecha_formateada = formatearFechaReporte($p['fecha']);
            
            $accion_mostrar = isset($accion_nombres[$p['accion']]) ? $accion_nombres[$p['accion']] : htmlspecialchars($p['accion']);
            
            echo "<tr>
                    <td>".$fecha_formateada."</td>
                    <td>".htmlspecialchars($p['nombre'])."</td>
                    <td>".$accion_mostrar."</td>
                    <td>".htmlspecialchars($p['descripcion'])."</td>
                    <td>
                        <a href='?page=dashboard&section=reportes&action=view_proveedor&id=".$p['id']."' 
                           class='btn-action btn-view' title='Ver detalles'>
                           <i class='fas fa-eye'></i>
                        </a>
                    </td>
                  </tr>";
        }
        echo '<tr><td colspan="5" style="text-align: right; padding: 10px; background-color: #f8f9fa; font-weight: bold;">
                Total de registros: ' . $contador . '
              </td></tr>';
    } else {
        echo '<tr><td colspan="5" class="no-data">No se encontraron registros de auditoría de proveedores con los filtros aplicados.</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div></div>';
}

function viewProveedor($conexion, $id = null) {
    // Validar que el ID sea válido
    if (!$id || !is_numeric($id) || $id <= 0) {
        echo '<div class="alert alert-danger">ID de registro no válido.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=proveedores" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }
    
    // Consulta para obtener todos los detalles del registro de auditoría
    $stmt = $conexion->prepare("SELECT * FROM auditoria WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $reporte = $resultado->fetch_assoc();

    if (!$reporte) {
        echo '<div class="alert alert-warning">El registro de auditoría no existe o ha sido eliminado.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=proveedores" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }
    
    // Verificar que sea un registro de proveedores
    if (!(($reporte['modulo'] ?? '') === 'inventario' && ($reporte['entidad'] ?? '') === 'proveedor')) {
        echo '<div class="alert alert-warning">Este registro no pertenece a proveedores.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=proveedores" class="btn btn-secondary">Volver a Reportes de Proveedores</a>';
        return;
    }
    
    // Formatear fecha para mejor visualización
    $fecha_formateada = formatearFechaReporte($reporte['fecha'], true);
    
    // Traducir tipo de acción
    $accion_nombres = array(
        'crear_proveedor' => 'Creación',
        'actualizar_proveedor' => 'Edición',
        'eliminar_proveedor' => 'Eliminación'
    );
    
    $accion_mostrar = isset($accion_nombres[$reporte['accion']]) ? 
                      $accion_nombres[$reporte['accion']] : 
                      htmlspecialchars($reporte['accion']);
    
    renderDetalleReporteView(
        'Detalles del Registro - Proveedor',
        '?page=dashboard&section=reportes&action=proveedores',
        $fecha_formateada,
        $reporte['nombre'],
        $accion_mostrar,
        $reporte['descripcion'],
        $reporte['estado'] ?? '-'
    );
}

/* ============================================================
   MÓDULO PACIENTES
   ============================================================ */

function reportesPacientes($conexion) {
    $fecha_desde = isset($_POST['fecha_desde']) ? $_POST['fecha_desde'] : '';
    $fecha_hasta = isset($_POST['fecha_hasta']) ? $_POST['fecha_hasta'] : '';
    $accion_filtro = isset($_POST['accion']) ? $_POST['accion'] : '';
    $usuario_filtro = isset($_POST['usuario_id']) ? trim((string) $_POST['usuario_id']) : '';
    $usuarios_disponibles = obtenerOpcionesUsuariosReporteSesiones($conexion);

    $sql = "SELECT id, usuario_id, nombre, accion, descripcion, fecha, entidad_id FROM auditoria WHERE modulo = 'pacientes'";
    $params = array();
    $types = "";

    if (!empty($fecha_desde)) {
        $sql .= " AND fecha >= ?";
        $params[] = $fecha_desde;
        $types .= "s";
    }
    if (!empty($fecha_hasta)) {
        $sql .= " AND fecha <= ?";
        $params[] = $fecha_hasta;
        $types .= "s";
    }
    if (!empty($accion_filtro) && $accion_filtro != '#') {
        $sql .= " AND accion = ?";
        $params[] = $accion_filtro;
        $types .= "s";
    }
    aplicarFiltroUsuarioAuditoriaSql($sql, $params, $types, $usuario_filtro);
    $sql .= " ORDER BY fecha DESC";

    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $resultado = $stmt->get_result();
    } else {
        $resultado = $conexion->query($sql);
    }

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<h2>Reportes de Auditoría - Pacientes</h2>';
    echo '<a href="?page=dashboard&section=reportes" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '</div>';

    echo '
    <div class="form-container">
        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
                <div class="form-group-usuarios">
                    <label>Fecha Desde *</label>
                    <input type="date" name="fecha_desde" value="'.htmlspecialchars($fecha_desde).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label>Fecha Hasta *</label>
                    <input type="date" name="fecha_hasta" value="'.htmlspecialchars($fecha_hasta).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label for="accion">Filtrar por acción</label>
                    <select id="accion" name="accion">
                        <option value="#" '.($accion_filtro == '#' ? 'selected' : '').'>--Todas las acciones--</option>
                        <option value="crear" '.($accion_filtro == 'crear' ? 'selected' : '').'>Creación</option>
                        <option value="actualizar" '.($accion_filtro == 'actualizar' ? 'selected' : '').'>Edición</option>
                        <option value="eliminar" '.($accion_filtro == 'eliminar' ? 'selected' : '').'>Eliminación</option>
                    </select>
                </div>
                <div class="form-group-usuarios">
                    <label for="usuario_id">Filtrar por usuario</label>
                    <select id="usuario_id" name="usuario_id">
                        '.renderSelectUsuariosReporteHtml($usuarios_disponibles, $usuario_filtro).'
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="filtrar" class="btn btn-primary">Generar Reporte</button>
                '.renderBotonesExportacionReporteHtml('pacientes').'
                '.((tieneFiltrosReporteAplicados($fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro)) ?
                '<a href="?page=dashboard&section=reportes&action=pacientes" class="btn btn-secondary" style="margin-left: 10px;">Limpiar Filtros</a>' : '').'
            </div>
        </form>
    </div>';

    $accion_nombres = array('crear' => 'Creación', 'actualizar' => 'Edición', 'eliminar' => 'Eliminación');
    $filters = obtenerResumenFiltrosAuditoriaReporte($conexion, $fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro, $accion_nombres);
    if (!empty($filters)) {
        echo '<div class="filter-summary">';
        echo '<p><strong>Filtros aplicados:</strong> ' . implode(', ', $filters) . '</p>';
        echo '</div>';
    }

    echo '<div class="table-responsive">';
    echo '<table class="users-table">';
    echo '<thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Descripción</th><th>Detalles</th></tr></thead><tbody>';

    if ($resultado && $resultado->num_rows > 0) {
        $contador = 0;
        while ($p = $resultado->fetch_assoc()) {
            $contador++;
            $fecha_formateada = formatearFechaReporte($p['fecha']);
            $accion_mostrar = isset($accion_nombres[$p['accion']]) ? $accion_nombres[$p['accion']] : htmlspecialchars($p['accion']);
            $descripcion_mostrar = formatearDescripcionAuditoriaPaciente($conexion, $p['descripcion'], (int) ($p['entidad_id'] ?? 0));

            echo "<tr>
                    <td>".$fecha_formateada."</td>
                    <td>".htmlspecialchars($p['nombre'])."</td>
                    <td>".$accion_mostrar."</td>
                    <td>".htmlspecialchars($descripcion_mostrar)."</td>
                    <td>
                        <a href='?page=dashboard&section=reportes&action=view_paciente_reporte&id=".$p['id']."' class='btn-action btn-view' title='Ver detalles'>
                            <i class='fas fa-eye'></i>
                        </a>
                    </td>
                  </tr>";
        }
        echo '<tr><td colspan="5" style="text-align: right; padding: 10px; background-color: #f8f9fa; font-weight: bold;">Total de registros: ' . $contador . '</td></tr>';
    } else {
        echo '<tr><td colspan="5" class="no-data">No se encontraron registros de auditoría de pacientes.</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div></div>';
}

function viewPacienteReporte($conexion, $id = null) {
    if (!$id || !is_numeric($id) || $id <= 0) {
        echo '<div class="alert alert-danger">ID de registro no válido.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=pacientes" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }

    $stmt = $conexion->prepare("SELECT * FROM auditoria WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $reporte = $resultado->fetch_assoc();

    if (!$reporte) {
        echo '<div class="alert alert-warning">El registro de auditoría no existe o ha sido eliminado.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=pacientes" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }

    $fecha_formateada = formatearFechaReporte($reporte['fecha'], true);
    $accion_nombres = array('crear' => 'Creación', 'actualizar' => 'Edición', 'eliminar' => 'Eliminación');
    $accion_mostrar = isset($accion_nombres[$reporte['accion']]) ? $accion_nombres[$reporte['accion']] : htmlspecialchars($reporte['accion']);
    $descripcion_mostrar = formatearDescripcionAuditoriaPaciente($conexion, $reporte['descripcion'], (int) ($reporte['entidad_id'] ?? 0));
    renderDetalleReporteView(
        'Detalles del Registro - Paciente',
        '?page=dashboard&section=reportes&action=pacientes',
        $fecha_formateada,
        $reporte['nombre'],
        $accion_mostrar,
        $descripcion_mostrar,
        $reporte['estado'] ?? '-'
    );
}

/* ============================================================
   MÓDULO USUARIOS
   ============================================================ */

function reportesUsuarios($conexion) {
    $fecha_desde = isset($_POST['fecha_desde']) ? $_POST['fecha_desde'] : '';
    $fecha_hasta = isset($_POST['fecha_hasta']) ? $_POST['fecha_hasta'] : '';
    $accion_filtro = isset($_POST['accion']) ? $_POST['accion'] : '';
    $usuario_filtro = isset($_POST['usuario_id']) ? trim((string) $_POST['usuario_id']) : '';
    $usuarios_disponibles = obtenerOpcionesUsuariosReporteSesiones($conexion);

    $sql = "SELECT id, usuario_id, nombre, accion, descripcion, fecha, entidad_id FROM auditoria WHERE modulo = 'usuarios'";
    $params = array();
    $types = "";

    if (!empty($fecha_desde)) {
        $sql .= " AND fecha >= ?";
        $params[] = $fecha_desde;
        $types .= "s";
    }
    if (!empty($fecha_hasta)) {
        $sql .= " AND fecha <= ?";
        $params[] = $fecha_hasta;
        $types .= "s";
    }
    if (!empty($accion_filtro) && $accion_filtro != '#') {
        $sql .= " AND accion = ?";
        $params[] = $accion_filtro;
        $types .= "s";
    }
    aplicarFiltroUsuarioAuditoriaSql($sql, $params, $types, $usuario_filtro);
    $sql .= " ORDER BY fecha DESC";

    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $resultado = $stmt->get_result();
    } else {
        $resultado = $conexion->query($sql);
    }

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<h2>Reportes de Auditoría - Usuarios</h2>';
    echo '<a href="?page=dashboard&section=reportes" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '</div>';

    echo '
    <div class="form-container">
        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
                <div class="form-group-usuarios">
                    <label>Fecha Desde *</label>
                    <input type="date" name="fecha_desde" value="'.htmlspecialchars($fecha_desde).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label>Fecha Hasta *</label>
                    <input type="date" name="fecha_hasta" value="'.htmlspecialchars($fecha_hasta).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label for="accion">Filtrar por acción</label>
                    <select id="accion" name="accion">
                        <option value="#" '.($accion_filtro == '#' ? 'selected' : '').'>--Todas las acciones--</option>
                        <option value="crear" '.($accion_filtro == 'crear' ? 'selected' : '').'>Creación</option>
                        <option value="actualizar" '.($accion_filtro == 'actualizar' ? 'selected' : '').'>Edición</option>
                        <option value="cambiar_estado" '.($accion_filtro == 'cambiar_estado' ? 'selected' : '').'>Cambio de estado</option>
                        <option value="eliminar" '.($accion_filtro == 'eliminar' ? 'selected' : '').'>Eliminación</option>
                    </select>
                </div>
                <div class="form-group-usuarios">
                    <label for="usuario_id">Filtrar por usuario</label>
                    <select id="usuario_id" name="usuario_id">
                        '.renderSelectUsuariosReporteHtml($usuarios_disponibles, $usuario_filtro).'
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="filtrar" class="btn btn-primary">Generar Reporte</button>
                '.renderBotonesExportacionReporteHtml('usuarios').'
                '.((tieneFiltrosReporteAplicados($fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro)) ?
                '<a href="?page=dashboard&section=reportes&action=usuarios" class="btn btn-secondary" style="margin-left: 10px;">Limpiar Filtros</a>' : '').'
            </div>
        </form>
    </div>';

    $accion_nombres = array('crear' => 'Creación', 'actualizar' => 'Edición', 'cambiar_estado' => 'Cambio de estado', 'eliminar' => 'Eliminación');
    $filters = obtenerResumenFiltrosAuditoriaReporte($conexion, $fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro, $accion_nombres);
    if (!empty($filters)) {
        echo '<div class="filter-summary">';
        echo '<p><strong>Filtros aplicados:</strong> ' . implode(', ', $filters) . '</p>';
        echo '</div>';
    }

    echo '<div class="table-responsive">';
    echo '<table class="users-table">';
    echo '<thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Descripción</th><th>Detalles</th></tr></thead><tbody>';

    if ($resultado && $resultado->num_rows > 0) {
        $contador = 0;
        while ($p = $resultado->fetch_assoc()) {
            $contador++;
            $fecha_formateada = formatearFechaReporte($p['fecha']);
            $accion_mostrar = isset($accion_nombres[$p['accion']]) ? $accion_nombres[$p['accion']] : htmlspecialchars($p['accion']);
            $descripcion_mostrar = formatearDescripcionAuditoriaUsuario($conexion, $p['descripcion'], (int) ($p['entidad_id'] ?? 0));

            echo "<tr>
                    <td>".$fecha_formateada."</td>
                    <td>".htmlspecialchars($p['nombre'])."</td>
                    <td>".$accion_mostrar."</td>
                    <td>".htmlspecialchars($descripcion_mostrar)."</td>
                    <td>
                        <a href='?page=dashboard&section=reportes&action=view_usuario_reporte&id=".$p['id']."' class='btn-action btn-view' title='Ver detalles'>
                            <i class='fas fa-eye'></i>
                        </a>
                    </td>
                  </tr>";
        }
        echo '<tr><td colspan="5" style="text-align: right; padding: 10px; background-color: #f8f9fa; font-weight: bold;">Total de registros: ' . $contador . '</td></tr>';
    } else {
        echo '<tr><td colspan="5" class="no-data">No se encontraron registros de auditoría de usuarios.</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div></div>';
}

function viewUsuarioReporte($conexion, $id = null) {
    if (!$id || !is_numeric($id) || $id <= 0) {
        echo '<div class="alert alert-danger">ID de registro no válido.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=usuarios" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }

    $stmt = $conexion->prepare("SELECT * FROM auditoria WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $reporte = $resultado->fetch_assoc();

    if (!$reporte) {
        echo '<div class="alert alert-warning">El registro de auditoría no existe o ha sido eliminado.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=usuarios" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }

    $fecha_formateada = formatearFechaReporte($reporte['fecha'], true);
    $accion_nombres = array('crear' => 'Creación', 'actualizar' => 'Edición', 'cambiar_estado' => 'Cambio de estado', 'eliminar' => 'Eliminación');
    $accion_mostrar = isset($accion_nombres[$reporte['accion']]) ? $accion_nombres[$reporte['accion']] : htmlspecialchars($reporte['accion']);
    $descripcion_mostrar = formatearDescripcionAuditoriaUsuario($conexion, $reporte['descripcion'], (int) ($reporte['entidad_id'] ?? 0));
    renderDetalleReporteView(
        'Detalles del Registro - Usuario',
        '?page=dashboard&section=reportes&action=usuarios',
        $fecha_formateada,
        $reporte['nombre'],
        $accion_mostrar,
        $descripcion_mostrar,
        $reporte['estado'] ?? '-'
    );
}

/* ============================================================
   MÓDULO SESIONES
   ============================================================ */

function reportesSesiones($conexion) {
    $filtros = obtenerFiltrosReporteSesiones();
    $fecha_desde = $filtros['fecha_desde'];
    $fecha_hasta = $filtros['fecha_hasta'];
    $estado_filtro = $filtros['estado'];
    $usuario_filtro = $filtros['usuario_id'];
    $usuarios_disponibles = obtenerOpcionesUsuariosReporteSesiones($conexion);
    $sesiones = obtenerSesionesReporteData($conexion, $filtros);

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<h2>Reportes de Sesiones de Usuario</h2>';
    echo '<a href="?page=dashboard&section=reportes" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '</div>';

    echo '
    <div class="form-container">
        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
                <div class="form-group-usuarios">
                    <label>Fecha Desde</label>
                    <input type="date" name="fecha_desde" value="' . htmlspecialchars($fecha_desde) . '">
                </div>
                <div class="form-group-usuarios">
                    <label>Fecha Hasta</label>
                    <input type="date" name="fecha_hasta" value="' . htmlspecialchars($fecha_hasta) . '">
                </div>
                <div class="form-group-usuarios">
                    <label for="estado">Filtrar por estado</label>
                    <select id="estado" name="estado">
                        <option value="#">Todos</option>
                        <option value="1" ' . ($estado_filtro === '1' ? 'selected' : '') . '>Activas</option>
                        <option value="0" ' . ($estado_filtro === '0' ? 'selected' : '') . '>Cerradas</option>
                    </select>
                </div>
                <div class="form-group-usuarios">
                    <label for="usuario_id">Filtrar por usuario</label>
                    <select id="usuario_id" name="usuario_id">
                        '.renderSelectUsuariosReporteHtml($usuarios_disponibles, $usuario_filtro).'
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="filtrar" class="btn btn-primary">Generar Reporte</button>
                '.renderBotonesExportacionReporteHtml('sesiones').'
                ' . ((!empty($fecha_desde) || !empty($fecha_hasta) || ($estado_filtro !== '' && $estado_filtro !== '#')) ?
                '<a href="?page=dashboard&section=reportes&action=sesiones" class="btn btn-secondary" style="margin-left: 10px;">Limpiar Filtros</a>' : '') . '
            </div>
        </form>
    </div>';

    $resumenFiltros = obtenerResumenFiltrosReporteSesiones($conexion, $filtros);
    if (!empty($resumenFiltros)) {
        echo '<div class="filter-summary">';
        echo '<p><strong>Filtros aplicados:</strong> ';
        echo htmlspecialchars(implode(', ', $resumenFiltros));
        echo '</p>';
        echo '</div>';
    }

    echo '<div class="table-responsive">';
    echo '<table class="users-table">';
    echo '<thead><tr><th>Inicio</th><th>Nombre</th><th>Usuario</th><th>IP</th><th>Última actividad</th><th>Estado</th><th>Detalles</th></tr></thead><tbody>';

    if (!empty($sesiones)) {
        $contador = 0;
        foreach ($sesiones as $sesion) {
            $contador++;
            $nombre_mostrar = trim((string) ($sesion['nombre'] ?? ''));
            $usuario_mostrar = trim((string) ($sesion['usuario'] ?? ''));
            $usuario_id = (int) ($sesion['usuario_id'] ?? 0);
            $estado_mostrar = formatearEstadoSesionReporte($sesion['activa'] ?? 0);

            if ($nombre_mostrar === '' && $usuario_id > 0) {
                $nombre_mostrar = 'Usuario ID ' . $usuario_id;
            } elseif ($nombre_mostrar === '') {
                $nombre_mostrar = 'Sistema';
            }

            if ($usuario_mostrar === '') {
                $usuario_mostrar = 'N/D';
            }

            echo "<tr>
                    <td>" . htmlspecialchars(formatearFechaReporte($sesion['fecha_inicio'] ?? '')) . "</td>
                    <td>" . htmlspecialchars($nombre_mostrar) . "</td>
                    <td>" . htmlspecialchars($usuario_mostrar) . "</td>
                    <td>" . htmlspecialchars((string) ($sesion['direccion_ip'] ?? 'N/D')) . "</td>
                    <td>" . htmlspecialchars(formatearFechaReporte($sesion['ultima_actividad'] ?? '')) . "</td>
                    <td>" . htmlspecialchars($estado_mostrar) . "</td>
                    <td>
                        <a href='?page=dashboard&section=reportes&action=view_sesion_reporte&id=" . (int) $sesion['id'] . "' class='btn-action btn-view' title='Ver detalle'>
                            <i class='fas fa-eye'></i>
                        </a>
                    </td>
                  </tr>";
        }
        echo '<tr><td colspan="7" style="text-align: right; padding: 10px; background-color: #f8f9fa; font-weight: bold;">Total de registros: ' . $contador . '</td></tr>';
    } else {
        echo '<tr><td colspan="7" class="no-data">No se encontraron sesiones con los filtros aplicados.</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div></div>';
}

function viewSesionReporte($conexion, $id = null) {
    if (!$id || !is_numeric($id) || $id <= 0) {
        echo '<div class="alert alert-danger">ID de sesión no válido.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=sesiones" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }

    $stmt = $conexion->prepare("SELECT s.*, u.nombre, u.usuario
                                FROM sesiones_usuario s
                                LEFT JOIN usuarios u ON u.id = s.usuario_id
                                WHERE s.id = ?
                                LIMIT 1");
    if (!$stmt) {
        echo '<div class="alert alert-danger">No se pudo consultar la sesión solicitada.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=sesiones" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $sesion = $resultado ? $resultado->fetch_assoc() : null;

    if (!$sesion) {
        echo '<div class="alert alert-warning">La sesión solicitada no existe o fue eliminada.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=sesiones" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }

    renderDetalleSesionReporteView($sesion);
}

/* ============================================================
   MÓDULO ANÁLISIS
   ============================================================ */

function reportesAnalisis($conexion) {
    $fecha_desde = isset($_POST['fecha_desde']) ? $_POST['fecha_desde'] : '';
    $fecha_hasta = isset($_POST['fecha_hasta']) ? $_POST['fecha_hasta'] : '';
    $accion_filtro = isset($_POST['accion']) ? $_POST['accion'] : '';
    $usuario_filtro = isset($_POST['usuario_id']) ? trim((string) $_POST['usuario_id']) : '';
    $usuarios_disponibles = obtenerOpcionesUsuariosReporteSesiones($conexion);

    $sql = "SELECT id, usuario_id, nombre, accion, descripcion, fecha FROM auditoria WHERE modulo = 'analisis'";
    $params = array();
    $types = "";

    if (!empty($fecha_desde)) {
        $sql .= " AND fecha >= ?";
        $params[] = $fecha_desde;
        $types .= "s";
    }
    if (!empty($fecha_hasta)) {
        $sql .= " AND fecha <= ?";
        $params[] = $fecha_hasta;
        $types .= "s";
    }
    if (!empty($accion_filtro) && $accion_filtro != '#') {
        $sql .= " AND accion = ?";
        $params[] = $accion_filtro;
        $types .= "s";
    }
    aplicarFiltroUsuarioAuditoriaSql($sql, $params, $types, $usuario_filtro);
    $sql .= " ORDER BY fecha DESC";

    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $resultado = $stmt->get_result();
    } else {
        $resultado = $conexion->query($sql);
    }

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<h2>Reportes de Auditoría - Gestión de Análisis</h2>';
    echo '<a href="?page=dashboard&section=reportes" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '</div>';

    echo '
    <div class="form-container">
        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
                <div class="form-group-usuarios">
                    <label>Fecha Desde *</label>
                    <input type="date" name="fecha_desde" value="'.htmlspecialchars($fecha_desde).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label>Fecha Hasta *</label>
                    <input type="date" name="fecha_hasta" value="'.htmlspecialchars($fecha_hasta).'" required>
                </div>
                <div class="form-group-usuarios">
                    <label for="accion">Filtrar por acción</label>
                    <select id="accion" name="accion">
                        <option value="#" '.($accion_filtro == '#' ? 'selected' : '').'>--Todas las acciones--</option>
                        <option value="crear_categoria" '.($accion_filtro == 'crear_categoria' ? 'selected' : '').'>Crear categoría</option>
                        <option value="actualizar_categoria" '.($accion_filtro == 'actualizar_categoria' ? 'selected' : '').'>Actualizar categoría</option>
                        <option value="cambiar_estado_categoria" '.($accion_filtro == 'cambiar_estado_categoria' ? 'selected' : '').'>Estado categoría</option>
                        <option value="eliminar_categoria" '.($accion_filtro == 'eliminar_categoria' ? 'selected' : '').'>Eliminar categoría</option>
                        <option value="crear_examen" '.($accion_filtro == 'crear_examen' ? 'selected' : '').'>Crear examen</option>
                        <option value="actualizar_examen" '.($accion_filtro == 'actualizar_examen' ? 'selected' : '').'>Actualizar examen</option>
                        <option value="cambiar_estado_examen" '.($accion_filtro == 'cambiar_estado_examen' ? 'selected' : '').'>Estado examen</option>
                        <option value="eliminar_examen" '.($accion_filtro == 'eliminar_examen' ? 'selected' : '').'>Eliminar examen</option>
                        <option value="crear_estudio" '.($accion_filtro == 'crear_estudio' ? 'selected' : '').'>Crear parámetro</option>
                        <option value="actualizar_estudio" '.($accion_filtro == 'actualizar_estudio' ? 'selected' : '').'>Actualizar parámetro</option>
                        <option value="cambiar_estado_estudio" '.($accion_filtro == 'cambiar_estado_estudio' ? 'selected' : '').'>Estado parámetro</option>
                        <option value="eliminar_estudio" '.($accion_filtro == 'eliminar_estudio' ? 'selected' : '').'>Eliminar parámetro</option>
                    </select>
                </div>
                <div class="form-group-usuarios">
                    <label for="usuario_id">Filtrar por usuario</label>
                    <select id="usuario_id" name="usuario_id">
                        '.renderSelectUsuariosReporteHtml($usuarios_disponibles, $usuario_filtro).'
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="filtrar" class="btn btn-primary">Generar Reporte</button>
                '.renderBotonesExportacionReporteHtml('analisis').'
                '.((tieneFiltrosReporteAplicados($fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro)) ?
                '<a href="?page=dashboard&section=reportes&action=analisis" class="btn btn-secondary" style="margin-left: 10px;">Limpiar Filtros</a>' : '').'
            </div>
        </form>
    </div>';

    $accion_nombres = array(
        'crear_categoria' => 'Crear categoría',
        'actualizar_categoria' => 'Actualizar categoría',
        'cambiar_estado_categoria' => 'Estado categoría',
        'eliminar_categoria' => 'Eliminar categoría',
        'crear_examen' => 'Crear examen',
        'actualizar_examen' => 'Actualizar examen',
        'cambiar_estado_examen' => 'Estado examen',
        'eliminar_examen' => 'Eliminar examen',
        'crear_estudio' => 'Crear parámetro',
        'actualizar_estudio' => 'Actualizar parámetro',
        'cambiar_estado_estudio' => 'Estado parámetro',
        'eliminar_estudio' => 'Eliminar parámetro'
    );
    $filters = obtenerResumenFiltrosAuditoriaReporte($conexion, $fecha_desde, $fecha_hasta, $accion_filtro, $usuario_filtro, $accion_nombres);
    if (!empty($filters)) {
        echo '<div class="filter-summary">';
        echo '<p><strong>Filtros aplicados:</strong> ' . implode(', ', $filters) . '</p>';
        echo '</div>';
    }

    echo '<div class="table-responsive">';
    echo '<table class="users-table">';
    echo '<thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Descripción</th><th>Detalles</th></tr></thead><tbody>';

    if ($resultado && $resultado->num_rows > 0) {
        $contador = 0;
        while ($p = $resultado->fetch_assoc()) {
            $contador++;
            $fecha_formateada = formatearFechaReporte($p['fecha']);
            $descripcion_mostrar = formatearDescripcionAuditoriaAnalisis($conexion, $p['descripcion']);
            $accion_mostrar = isset($accion_nombres[$p['accion']]) ? $accion_nombres[$p['accion']] : htmlspecialchars($p['accion']);

            echo "<tr>
                    <td>".$fecha_formateada."</td>
                    <td>".htmlspecialchars($p['nombre'])."</td>
                    <td>".$accion_mostrar."</td>
                    <td>".htmlspecialchars($descripcion_mostrar)."</td>
                    <td>
                        <a href='?page=dashboard&section=reportes&action=view_analisis_reporte&id=".$p['id']."' class='btn-action btn-view' title='Ver detalles'>
                            <i class='fas fa-eye'></i>
                        </a>
                    </td>
                  </tr>";
        }
        echo '<tr><td colspan="5" style="text-align: right; padding: 10px; background-color: #f8f9fa; font-weight: bold;">Total de registros: ' . $contador . '</td></tr>';
    } else {
        echo '<tr><td colspan="5" class="no-data">No se encontraron registros de auditoría de análisis.</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div></div>';
}

function viewAnalisisReporte($conexion, $id = null) {
    if (!$id || !is_numeric($id) || $id <= 0) {
        echo '<div class="alert alert-danger">ID de registro no válido.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=analisis" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }

    $stmt = $conexion->prepare("SELECT * FROM auditoria WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $reporte = $resultado->fetch_assoc();

    if (!$reporte) {
        echo '<div class="alert alert-warning">El registro de auditoría no existe o ha sido eliminado.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=analisis" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }

    if (($reporte['modulo'] ?? '') !== 'analisis') {
        echo '<div class="alert alert-warning">Este registro no pertenece a gestión de análisis.</div>';
        echo '<a href="?page=dashboard&section=reportes&action=analisis" class="btn btn-secondary">Volver a Reportes</a>';
        return;
    }

    $fecha_formateada = formatearFechaReporte($reporte['fecha'], true);
    $accion_nombres = array(
        'crear_categoria' => 'Crear categoría',
        'actualizar_categoria' => 'Actualizar categoría',
        'cambiar_estado_categoria' => 'Estado categoría',
        'eliminar_categoria' => 'Eliminar categoría',
        'crear_examen' => 'Crear examen',
        'actualizar_examen' => 'Actualizar examen',
        'cambiar_estado_examen' => 'Estado examen',
        'eliminar_examen' => 'Eliminar examen',
        'crear_estudio' => 'Crear parámetro',
        'actualizar_estudio' => 'Actualizar parámetro',
        'cambiar_estado_estudio' => 'Estado parámetro',
        'eliminar_estudio' => 'Eliminar parámetro'
    );
    $accion_mostrar = isset($accion_nombres[$reporte['accion']]) ? $accion_nombres[$reporte['accion']] : $reporte['accion'];
    $descripcion_mostrar = formatearDescripcionAuditoriaAnalisis($conexion, $reporte['descripcion']);

    renderDetalleReporteView(
        'Detalles del Registro - Gestión de Análisis',
        '?page=dashboard&section=reportes&action=analisis',
        $fecha_formateada,
        $reporte['nombre'],
        $accion_mostrar,
        $descripcion_mostrar,
        $reporte['estado'] ?? '-'
    );
}
?>