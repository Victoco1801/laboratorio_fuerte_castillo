<?php
require_once 'includes/auth.php';
require_once 'includes/database.php';

function historialPacientesNormalizarCedula($valor)
{
    return preg_replace('/[^0-9]/', '', (string)$valor);
}

function historialPacientesObtenerPaciente($conexion, $cedula)
{
    $stmt = $conexion->prepare("SELECT id, tipo_persona, cedula, nombre, apellido
                                FROM pacientes
                                WHERE cedula = ?
                                LIMIT 1");
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $cedula);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $paciente = $resultado ? $resultado->fetch_assoc() : null;
    $stmt->close();

    return $paciente ?: null;
}

function historialPacientesBuscarCitas($conexion, $cedula)
{
    $items = [];
    $sql = "SELECT c.id, c.fecha, c.hora, c.modalidad, c.estado
            FROM citas c
            INNER JOIN pacientes p ON p.id = c.paciente_id
            WHERE p.cedula = ?
            ORDER BY c.fecha DESC, c.hora DESC, c.id DESC";
    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        return $items;
    }

    $stmt->bind_param('s', $cedula);
    $stmt->execute();
    $resultado = $stmt->get_result();

    while ($fila = $resultado->fetch_assoc()) {
        $marca = trim((string)($fila['fecha'] ?? '') . ' ' . (string)($fila['hora'] ?? ''));
        $timestamp = $marca !== '' ? strtotime($marca) : false;
        $fechaTexto = $timestamp ? date('d/m/Y h:i A', $timestamp) : 'N/D';
        $referencia = 'Cita';
        if (!empty($fila['modalidad'])) {
            $referencia .= ' - ' . $fila['modalidad'];
        }

        $items[] = [
            'tipo' => 'citas',
            'tipo_label' => 'Cita',
            'registro_id' => intval($fila['id']),
            'fecha_ts' => $timestamp ?: 0,
            'fecha_texto' => $fechaTexto,
            'referencia' => $referencia,
            'estado' => (string)($fila['estado'] ?? 'N/D'),
            'url' => '?page=dashboard&section=citas&action=view&id=' . intval($fila['id']),
        ];
    }

    $stmt->close();
    return $items;
}

function historialPacientesBuscarMuestras($conexion, $cedula)
{
    $items = [];
    $sql = "SELECT m.id, m.codigo, m.created_at, m.updated_at
            FROM muestras m
            INNER JOIN pacientes p ON p.id = m.paciente_id
            WHERE p.cedula = ?
            ORDER BY COALESCE(m.updated_at, m.created_at) DESC, m.id DESC";
    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        return $items;
    }

    $stmt->bind_param('s', $cedula);
    $stmt->execute();
    $resultado = $stmt->get_result();

    while ($fila = $resultado->fetch_assoc()) {
        $marca = (string)($fila['updated_at'] ?: $fila['created_at']);
        $timestamp = $marca !== '' ? strtotime($marca) : false;
        $fechaTexto = $timestamp ? date('d/m/Y h:i A', $timestamp) : 'N/D';
        $codigo = trim((string)($fila['codigo'] ?? ''));

        $items[] = [
            'tipo' => 'muestras',
            'tipo_label' => 'Muestra',
            'registro_id' => intval($fila['id']),
            'fecha_ts' => $timestamp ?: 0,
            'fecha_texto' => $fechaTexto,
            'referencia' => 'Muestra' . ($codigo !== '' ? ' - ' . $codigo : ''),
            'estado' => 'Registrada',
            'url' => '?page=dashboard&section=muestras&action=view&id=' . intval($fila['id']),
        ];
    }

    $stmt->close();
    return $items;
}

function historialPacientesBuscarResultados($conexion, $cedula)
{
    $items = [];
    $sql = "SELECT r.id AS resultado_id,
                   r.estado,
                   r.fecha_registro,
                   r.fecha_validacion,
                   m.codigo,
                   e.nombre AS examen_nombre
            FROM resultados r
            INNER JOIN muestras m ON m.id = r.muestra_id
            INNER JOIN pacientes p ON p.id = m.paciente_id
            LEFT JOIN muestra_examenes me ON me.muestra_id = r.muestra_id
                AND r.observaciones REGEXP CONCAT('muestra_examen_id:', me.id, '([^0-9]|$)')
            LEFT JOIN examenes e ON e.id = me.examen_id
            WHERE p.cedula = ?
            ORDER BY COALESCE(r.fecha_validacion, r.fecha_registro) DESC, r.id DESC";
    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        return $items;
    }

    $stmt->bind_param('s', $cedula);
    $stmt->execute();
    $resultado = $stmt->get_result();

    while ($fila = $resultado->fetch_assoc()) {
        $marca = (string)($fila['fecha_validacion'] ?: $fila['fecha_registro']);
        $timestamp = $marca !== '' ? strtotime($marca) : false;
        $fechaTexto = $timestamp ? date('d/m/Y h:i A', $timestamp) : 'N/D';
        $codigo = trim((string)($fila['codigo'] ?? ''));
        $examen = trim((string)($fila['examen_nombre'] ?? ''));
        $referencia = 'Resultado';
        if ($codigo !== '') {
            $referencia .= ' - ' . $codigo;
        }
        if ($examen !== '') {
            $referencia .= ' - ' . $examen;
        }

        $items[] = [
            'tipo' => 'resultados',
            'tipo_label' => 'Resultado',
            'registro_id' => intval($fila['resultado_id']),
            'fecha_ts' => $timestamp ?: 0,
            'fecha_texto' => $fechaTexto,
            'referencia' => $referencia,
            'estado' => (string)($fila['estado'] ?? 'N/D'),
            'url' => '?page=dashboard&section=pacientes&action=historial_resultado&id=' . intval($fila['resultado_id']),
        ];
    }

    $stmt->close();
    return $items;
}

function historialPacientesObtenerFirmaDataUri()
{
    $rutaFirma = __DIR__ . '/../../includes/firma_sello.png';
    if (!file_exists($rutaFirma)) {
        return '';
    }

    $contenido = file_get_contents($rutaFirma);
    if ($contenido === false) {
        return '';
    }

    return 'data:image/png;base64,' . base64_encode($contenido);
}

function historialPacientesTieneCampoSeccion($conexion)
{
    static $hasSeccion = null;
    if ($hasSeccion !== null) {
        return $hasSeccion;
    }

    $rs = $conexion->query("SHOW COLUMNS FROM estudios_examenes LIKE 'seccion'");
    $hasSeccion = $rs && $rs->num_rows > 0;

    return $hasSeccion;
}

function historialPacientesNormalizarSeccion($valor)
{
    $seccion = trim((string)$valor);
    return $seccion !== '' ? $seccion : 'General';
}

function historialPacientesTiposTexto()
{
    return [
        'todos' => 'Todos',
        'citas' => 'Citas',
        'muestras' => 'Muestras',
        'resultados' => 'Resultados',
    ];
}

function historialPacientesObtenerConsulta($conexion, $cedulaInput, $tipoHistorial)
{
    $cedulaInput = trim((string)$cedulaInput);
    $cedula = historialPacientesNormalizarCedula($cedulaInput);
    $tiposHistorialTexto = historialPacientesTiposTexto();
    $tiposValidos = array_keys($tiposHistorialTexto);
    if (!in_array($tipoHistorial, $tiposValidos, true)) {
        $tipoHistorial = 'todos';
    }

    $paciente = null;
    $registros = [];
    $busquedaEjecutada = ($cedula !== '');

    if ($busquedaEjecutada) {
        $paciente = historialPacientesObtenerPaciente($conexion, $cedula);
        $registros = array_merge($registros, historialPacientesBuscarCitas($conexion, $cedula));
        $registros = array_merge($registros, historialPacientesBuscarMuestras($conexion, $cedula));
        $registros = array_merge($registros, historialPacientesBuscarResultados($conexion, $cedula));

        usort($registros, function ($a, $b) {
            return ($b['fecha_ts'] <=> $a['fecha_ts']) ?: ($b['registro_id'] <=> $a['registro_id']);
        });
    }

    return [
        'cedula_input' => $cedulaInput,
        'cedula' => $cedula,
        'tipo_historial' => $tipoHistorial,
        'tipo_historial_texto' => $tiposHistorialTexto[$tipoHistorial] ?? 'Todos',
        'tipos_historial' => $tiposHistorialTexto,
        'busqueda_ejecutada' => $busquedaEjecutada,
        'paciente' => $paciente ? [
            'id' => intval($paciente['id'] ?? 0),
            'tipo_persona' => (string)($paciente['tipo_persona'] ?? ''),
            'cedula' => (string)($paciente['cedula'] ?? ''),
            'nombre' => (string)($paciente['nombre'] ?? ''),
            'apellido' => (string)($paciente['apellido'] ?? ''),
            'nombre_completo' => trim((string)($paciente['nombre'] ?? '') . ' ' . (string)($paciente['apellido'] ?? '')),
        ] : null,
        'registros' => array_map(function ($fila) {
            return [
                'tipo' => (string)($fila['tipo'] ?? ''),
                'tipo_label' => (string)($fila['tipo_label'] ?? ''),
                'registro_id' => intval($fila['registro_id'] ?? 0),
                'fecha_ts' => intval($fila['fecha_ts'] ?? 0),
                'fecha_texto' => (string)($fila['fecha_texto'] ?? ''),
                'referencia' => (string)($fila['referencia'] ?? ''),
                'estado' => (string)($fila['estado'] ?? ''),
                'url' => (string)($fila['url'] ?? ''),
            ];
        }, $registros),
        'total_registros' => count($registros),
    ];
}

function historialPacientesResponderAjax($conexion)
{
    header('Content-Type: application/json; charset=utf-8');
    $estado = historialPacientesObtenerConsulta(
        $conexion,
        $_GET['cedula'] ?? '',
        trim((string)($_GET['tipo_historial'] ?? 'todos'))
    );

    echo json_encode(
        ['ok' => true] + $estado,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
}

function mostrarHistorialPacientes($conexion)
{
    $estadoInicial = historialPacientesObtenerConsulta($conexion, '', 'todos');
    $estadoInicial['pagina_actual'] = 1;
    $cedulaInput = '';
    $tipoHistorial = 'todos';
    $estadoInicialJson = json_encode(
        $estadoInicial,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    $tiposHistorialJson = json_encode(
        historialPacientesTiposTexto(),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );

    if ($estadoInicialJson === false) {
        $estadoInicialJson = '{}';
    }
    if ($tiposHistorialJson === false) {
        $tiposHistorialJson = '{}';
    }
    ?>
    <style>
        .print-only { display: none; }

        @media print {
            @page { size: letter portrait; margin: 1mm 6mm 6mm 6mm; }
            html, body { margin: 0 !important; padding: 0 !important; }

            body, .main-content, .form-container {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                display: block !important;
            }

            .no-print, .sidebar, .top-header, .top-toggle-bar, .page-header, .form-actions {
                display: none !important;
            }

            .print-only {
                display: block !important;
                width: 100% !important;
            }

            .hoja-carta {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 auto !important;
                padding: 1mm 4mm 4mm 4mm !important;
                box-sizing: border-box;
            }

            .header-reporte {
                display: flex;
                align-items: center;
                justify-content: center;
                border-bottom: 2px solid #000;
                padding-bottom: 10px;
                margin-bottom: 12px;
                width: 100%;
            }

            .datos-paciente-linea {
                width: 100%;
                border-top: 2px solid #000;
                border-bottom: 2px solid #000;
                padding: 10px 0;
                margin: 10px 0;
                display: flex;
                justify-content: space-around;
                font-size: 10pt;
                line-height: 1.4;
                gap: 10px;
            }

            .firma-sello {
                margin: 0 auto 12px auto;
                max-width: 260px;
                text-align: center;
            }

            .firma-sello img {
                width: 100%;
                height: auto;
                display: block;
                margin: 0 auto;
            }

            .firma-reporte {
                margin-top: 40px;
                text-align: center;
                width: 100%;
            }

            .linea-firma {
                border-top: 2px solid #000;
                width: 300px;
                margin: 0 auto;
                padding-top: 10px;
                font-weight: bold;
                font-size: 12pt;
            }

            .logo-part { width: 150px; text-align: left; }
            .info-part { flex-grow: 1; text-align: center; padding-right: 150px; }

            .header-info h1 { font-size: 32pt; margin: 0; font-weight: 900; }
            .header-info p { font-size: 10pt; margin: 2px 0; text-transform: uppercase; }

            .datos-paciente-linea span {
                text-align: center;
                flex: 1;
            }

            .tabla-reporte { width: 100%; border-collapse: collapse; margin: 30px 0; }
            .tabla-reporte th {
                border-bottom: 2px solid #000;
                padding: 12px;
                font-size: 12pt;
                text-align: left;
                background-color: #dbd7d7 !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .tabla-reporte td {
                padding: 15px 12px;
                border-bottom: 1px dashed #d3c8c8;
                font-size: 11pt;
                font-family: "Courier New", monospace;
            }

            .linea-firma {
                border-top: 2px solid #000;
                width: 350px;
                margin: 0 auto;
                padding-top: 10px;
                font-weight: bold;
                font-size: 12pt;
            }
        }
    </style>

    <div id="historial-print-container" class="print-only"></div>

    <div class="users-container no-print">
        <div class="page-header">
            <h2><i class="fas fa-notes-medical"></i> Historial de Pacientes</h2>
            <a href="?page=dashboard&section=pacientes" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <p class="user-tip">Busca por cedula y filtra citas, muestras o resultados.</p><br>

        <form method="GET" id="form-buscador-historial" class="filter-toolbar" style="background:#fff;padding:16px;border-radius:12px;margin-bottom:16px;border:1px solid #edf2f7;">
            <input type="hidden" name="page" value="dashboard">
            <input type="hidden" name="section" value="pacientes">
            <input type="hidden" name="action" value="historial">

            <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;">
                <div style="min-width:220px;">
                    <label for="tipo_historial" style="display:block;margin-bottom:6px;font-weight:700;">MODULO</label>
                    <select id="tipo_historial" name="tipo_historial" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">
                        <option value="todos"<?= $tipoHistorial === 'todos' ? ' selected' : '' ?>>Todos los modulos</option>
                        <option value="citas"<?= $tipoHistorial === 'citas' ? ' selected' : '' ?>>Citas</option>
                        <option value="muestras"<?= $tipoHistorial === 'muestras' ? ' selected' : '' ?>>Muestras</option>
                        <option value="resultados"<?= $tipoHistorial === 'resultados' ? ' selected' : '' ?>>Resultados</option>
                    </select>
                </div>

                <div style="min-width:320px;flex:1">
                    <label for="cedula_historial" style="display:block;margin-bottom:6px;font-weight:700;">CEDULA DEL PACIENTE</label>
                    <input type="text" id="cedula_historial" name="cedula" value="<?= htmlspecialchars($cedulaInput) ?>" placeholder="Buscar por cédula..." autocomplete="off" inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'');" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">
                </div>

                <div style="margin-top:24px;">
                    <button type="button" id="limpiar_filtros_historial" class="btn btn-secondary" style="height:42px;display:inline-flex;align-items:center;">Limpiar</button>
                </div>
            </div>
        </form>

        <div id="historial-feedback"></div>
        <div id="historial-resumen"></div>

        <div class="table-responsive">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Referencia</th>
                        <th>Estado</th>
                        <th>Accion</th>
                    </tr>
                </thead>
                <tbody id="tbody-historial-pacientes">
                    <tr>
                        <td colspan="5" class="no-data">Ingresa la cedula del paciente para consultar su historial.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div id="paginacion-historial" class="pagination-container"></div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const initialState = <?= $estadoInicialJson ?>;
        const tiposTexto = <?= $tiposHistorialJson ?>;
        const formBuscador = document.getElementById('form-buscador-historial');
        const inputCedula = document.getElementById('cedula_historial');
        const selectTipo = document.getElementById('tipo_historial');
        const btnLimpiar = document.getElementById('limpiar_filtros_historial');
        const tbody = document.getElementById('tbody-historial-pacientes');
        const paginacion = document.getElementById('paginacion-historial');
        const resumen = document.getElementById('historial-resumen');
        const feedback = document.getElementById('historial-feedback');
        const printContainer = document.getElementById('historial-print-container');
        const firmaDataUri = '<?= historialPacientesObtenerFirmaDataUri() ?>';
        const porPagina = 5;
        let temporizadorBusqueda = null;
        let paginaActual = Math.max(1, parseInt(initialState.pagina_actual || 1, 10) || 1);
        let estado = initialState;

        if (!formBuscador || !inputCedula || !selectTipo || !btnLimpiar || !tbody) {
            return;
        }

        function escaparHtml(valor) {
            return String(valor || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function capitalizarEstado(valor) {
            const texto = String(valor || '');
            return texto ? texto.charAt(0).toUpperCase() + texto.slice(1) : '';
        }

        function obtenerTipoTexto(tipo) {
            return tiposTexto[tipo] || 'Todos';
        }

        function obtenerRegistrosFiltrados() {
            const registros = Array.isArray(estado.registros) ? estado.registros : [];
            const tipo = String(selectTipo.value || estado.tipo_historial || 'todos');

            if (tipo === 'todos') {
                return registros;
            }

            return registros.filter(function (fila) {
                return String(fila.tipo || '') === tipo;
            });
        }

        function renderResumen() {
            feedback.innerHTML = '';

            if (estado.busqueda_ejecutada && !estado.paciente) {
                feedback.innerHTML = '<div class="alert alert-warning">No existe un paciente registrado con esa cedula.</div>';
                resumen.innerHTML = '';
                return;
            }

            if (!estado.paciente) {
                resumen.innerHTML = '';
                return;
            }

            resumen.innerHTML = `
                <div class="form-container" style="margin-bottom:16px;">
                    <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr)); margin-bottom:0;">
                        <div class="form-group-usuarios">
                            <label>Paciente</label>
                            <input type="text" value="${escaparHtml(estado.paciente.nombre_completo || 'N/D')}" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
                        </div>
                        <div class="form-group-usuarios">
                            <label>Tipo de Persona</label>
                            <input type="text" value="${escaparHtml(estado.paciente.tipo_persona || 'N/D')}" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
                        </div>
                        <div class="form-group-usuarios">
                            <label>Cedula</label>
                            <input type="text" value="${escaparHtml(estado.paciente.cedula || 'N/D')}" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
                        </div>
                        <div class="form-group-usuarios">
                            <label>Imprimir</label>
                            <button type="button" id="btn-imprimir-historial" class="btn btn-primary" style="width:100%;height:44px;display:flex;align-items:center;justify-content:center;gap:8px;">
                                <i class="fas fa-print"></i> Imprimir Historial
                            </button>
                        </div>
                    </div>
                </div>`;

            const btnImprimir = document.getElementById('btn-imprimir-historial');
            if (btnImprimir) {
                btnImprimir.addEventListener('click', function () {
                    window.print();
                });
            }
        }

        function renderPrint() {
            if (!estado.paciente) {
                printContainer.innerHTML = '';
                return;
            }

            const firmaHtml = firmaDataUri
                ? `<div class="firma-sello"><img src="${escaparHtml(firmaDataUri)}" alt="Firma y sello"></div>`
                : '';

            const registrosFiltrados = obtenerRegistrosFiltrados();
            const filas = registrosFiltrados.length > 0
                ? registrosFiltrados.map(function (fila) {
                    return `<tr>
                        <td>${escaparHtml(fila.fecha_texto)}</td>
                        <td>${escaparHtml(fila.tipo_label)}</td>
                        <td>${escaparHtml(fila.referencia)}</td>
                        <td>${escaparHtml(capitalizarEstado(fila.estado))}</td>
                    </tr>`;
                }).join('')
                : '<tr><td colspan="4" style="text-align:center;">No se encontraron registros para la cedula consultada.</td></tr>';

            printContainer.innerHTML = `
                <div class="hoja-carta">
                    <div class="header-reporte">
                        <div class="logo-part"><img src="assets/logo/logo.png" style="width: 130px; height: auto;" alt="Logo"></div>
                        <div class="info-part header-info">
                            <p style="letter-spacing: 3px; font-weight: bold;">ESPECIALIDADES BIOCLINICAS</p>
                            <h1>FUERTE CASTILLO</h1>
                            <p><b>"SERVIMOS A FAVOR DE SU SALUD"</b></p>
                            <p>RIF: V-13517816-7 | Teléf: 0243-2333187 / 0424-3759210</p>
                        </div>
                    </div>
                    <div style="text-align: center; margin-bottom: 20px;">
                        <h2 style="margin: 0; font-size: 18pt; text-decoration: underline;">HISTORIAL DE PACIENTE</h2>
                    </div>
                    <div class="datos-paciente-linea">
                        <span><b>PACIENTE:</b><br>${escaparHtml(estado.paciente.nombre_completo || 'N/D')}</span>
                        <span><b>TIPO:</b><br>${escaparHtml(estado.paciente.tipo_persona || 'N/D')}</span>
                        <span><b>CEDULA:</b><br>${escaparHtml(estado.paciente.cedula || 'N/D')}</span>
                        <span><b>CONSULTA:</b><br>${escaparHtml(obtenerTipoTexto(selectTipo.value || estado.tipo_historial))}</span>
                    </div>
                    <p style="margin: 0 0 10px 0; font-size: 11pt;"><b>Total de registros:</b> ${escaparHtml(registrosFiltrados.length)}</p>
                    <table class="tabla-reporte">
                        <thead><tr><th>Fecha</th><th>Tipo</th><th>Referencia</th><th>Estado</th></tr></thead>
                        <tbody>${filas}</tbody>
                    </table>

                    <div class="firma-reporte">
                        ${firmaHtml}
                        <div class="linea-firma">
                            Lcda. Deisys Castillo<br>
                            <span style="font-weight: normal; font-size: 10pt;">MSDS: 12569 / CNB: 031091</span><br>
                                                      <span style="font-weight: normal; font-size: 10pt;">C.I.: V-13517816</span><br>
  
                            <span style="font-size: 10pt;">Sello y Firma Autorizada</span>
                        </div>
                    </div>
                </div>`;
        }

        function renderPaginacion(registros) {
            if (!paginacion) {
                return;
            }

            const totalPaginas = Math.max(1, Math.ceil(registros.length / porPagina));
            if (totalPaginas <= 1) {
                paginacion.innerHTML = '';
                return;
            }

            let html = '<nav class="pagination-nav">';
            if (paginaActual > 1) {
                html += `<button type="button" class="pagination-btn" data-pag="${paginaActual - 1}">&laquo; Anterior</button>`;
            } else {
                html += '<span class="pagination-btn disabled">&laquo; Anterior</span>';
            }

            const rango = 2;
            const inicio = Math.max(1, paginaActual - rango);
            const fin = Math.min(totalPaginas, paginaActual + rango);

            for (let i = inicio; i <= fin; i++) {
                if (i === paginaActual) {
                    html += `<span class="pagination-btn current">${i}</span>`;
                } else {
                    html += `<button type="button" class="pagination-btn" data-pag="${i}">${i}</button>`;
                }
            }

            if (paginaActual < totalPaginas) {
                html += `<button type="button" class="pagination-btn" data-pag="${paginaActual + 1}">Siguiente &raquo;</button>`;
            } else {
                html += '<span class="pagination-btn disabled">Siguiente &raquo;</span>';
            }
            html += '</nav>';
            paginacion.innerHTML = html;

            paginacion.querySelectorAll('button[data-pag]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    paginaActual = parseInt(this.dataset.pag, 10) || 1;
                    renderTabla();
                });
            });
        }

        function renderTabla() {
            if (!estado.busqueda_ejecutada) {
                tbody.innerHTML = '<tr><td colspan="5" class="no-data">Ingresa la cedula del paciente para consultar su historial.</td></tr>';
                if (paginacion) {
                    paginacion.innerHTML = '';
                }
                return;
            }

            if (!estado.paciente) {
                tbody.innerHTML = '<tr><td colspan="5" class="no-data">No hay historial para mostrar porque la cedula no pertenece a un paciente registrado.</td></tr>';
                if (paginacion) {
                    paginacion.innerHTML = '';
                }
                return;
            }

            const registros = obtenerRegistrosFiltrados();
            if (registros.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="no-data">No se encontraron registros para la cedula consultada.</td></tr>';
                if (paginacion) {
                    paginacion.innerHTML = '';
                }
                return;
            }

            const totalPaginas = Math.max(1, Math.ceil(registros.length / porPagina));
            if (paginaActual > totalPaginas) paginaActual = totalPaginas;
            if (paginaActual < 1) paginaActual = 1;

            const inicio = (paginaActual - 1) * porPagina;
            const pagina = registros.slice(inicio, inicio + porPagina);
            tbody.innerHTML = pagina.map(function (fila) {
                return `<tr>
                    <td>${escaparHtml(fila.fecha_texto)}</td>
                    <td>${escaparHtml(fila.tipo_label)}</td>
                    <td>${escaparHtml(fila.referencia)}</td>
                    <td>${escaparHtml(capitalizarEstado(fila.estado))}</td>
                    <td class="actions"><a href="${escaparHtml(fila.url)}" class="btn-action btn-view" title="Ver registro"><i class="fas fa-eye"></i></a></td>
                </tr>`;
            }).join('');

            renderPaginacion(registros);
        }

        function renderTodo() {
            if (selectTipo && estado.tipo_historial) {
                selectTipo.value = estado.tipo_historial;
            }
            renderResumen();
            renderPrint();
            renderTabla();
        }

        function renderCargando() {
            feedback.innerHTML = '';
            resumen.innerHTML = '';
            printContainer.innerHTML = '';
            tbody.innerHTML = '<tr><td colspan="5" class="no-data">Consultando historial...</td></tr>';
            if (paginacion) {
                paginacion.innerHTML = '';
            }
        }

        function limpiarVista() {
            estado = {
                cedula_input: '',
                cedula: '',
                tipo_historial: 'todos',
                tipo_historial_texto: obtenerTipoTexto('todos'),
                busqueda_ejecutada: false,
                paciente: null,
                registros: [],
                total_registros: 0
            };
            paginaActual = 1;
            inputCedula.value = '';
            selectTipo.value = 'todos';
            renderTodo();
        }

        async function cargarHistorial(reiniciarPagina) {
            if (reiniciarPagina) {
                paginaActual = 1;
            }

            const cedula = String(inputCedula.value || '').trim();
            const tipo = String(selectTipo.value || 'todos');

            if (cedula === '') {
                estado = {
                    cedula_input: '',
                    cedula: '',
                    tipo_historial: tipo,
                    tipo_historial_texto: obtenerTipoTexto(tipo),
                    busqueda_ejecutada: false,
                    paciente: null,
                    registros: [],
                    total_registros: 0
                };
                renderTodo();
                return;
            }

            renderCargando();

            try {
                const params = new URLSearchParams();
                params.set('page', 'dashboard');
                params.set('section', 'pacientes');
                params.set('action', 'historial');
                params.set('ajax', '1');
                params.set('cedula', cedula);
                params.set('tipo_historial', tipo);

                const respuesta = await fetch('dashboard.php?' + params.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                if (!respuesta.ok) {
                    throw new Error('No se pudo consultar el historial.');
                }

                estado = await respuesta.json();
                estado.tipo_historial = tipo;
                estado.tipo_historial_texto = obtenerTipoTexto(tipo);
                renderTodo();
            } catch (error) {
                feedback.innerHTML = '<div class="alert alert-error">No se pudo consultar el historial en este momento.</div>';
                tbody.innerHTML = '<tr><td colspan="5" class="no-data">No se pudo cargar la informacion.</td></tr>';
                printContainer.innerHTML = '';
                if (paginacion) {
                    paginacion.innerHTML = '';
                }
            }
        }

        formBuscador.addEventListener('submit', function (event) {
            event.preventDefault();
            cargarHistorial(true);
        });

        inputCedula.addEventListener('input', function () {
            if (temporizadorBusqueda) {
                clearTimeout(temporizadorBusqueda);
            }

            temporizadorBusqueda = setTimeout(function () {
                cargarHistorial(true);
            }, 450);
        });

        selectTipo.addEventListener('change', function () {
            estado.tipo_historial = String(selectTipo.value || 'todos');
            estado.tipo_historial_texto = obtenerTipoTexto(estado.tipo_historial);
            paginaActual = 1;
            renderTodo();
        });

        btnLimpiar.addEventListener('click', function () {
            limpiarVista();
        });

        renderTodo();
    });
    </script>
    <?php
}

function verHistorialResultadoPaciente($conexion, $id)
{
    $id = intval($id);
    if ($id <= 0) {
        echo '<div class="alert alert-error">Resultado no valido.</div>';
        return;
    }

    $stmt = $conexion->prepare("SELECT r.id AS resultado_id,
                                       r.estado,
                                       r.fecha_registro,
                                       r.fecha_validacion,
                                       r.observaciones,
                                       m.id AS muestra_id,
                                       m.codigo,
                                       p.nombre,
                                       p.apellido,
                                       p.cedula,
                                       p.tipo_persona,
                                       me.id AS muestra_examen_id,
                                       me.tipo_muestra,
                                       me.origen_muestra,
                                       me.fecha_recoleccion,
                                       e.nombre AS examen_nombre,
                                       ua.nombre AS analista_nombre,
                                       uv.nombre AS validador_nombre
                                FROM resultados r
                                INNER JOIN muestras m ON m.id = r.muestra_id
                                INNER JOIN pacientes p ON p.id = m.paciente_id
                                LEFT JOIN muestra_examenes me ON me.muestra_id = r.muestra_id
                                    AND r.observaciones REGEXP CONCAT('muestra_examen_id:', me.id, '([^0-9]|$)')
                                LEFT JOIN examenes e ON e.id = me.examen_id
                                LEFT JOIN usuarios ua ON ua.id = r.usuario_analista_id
                                LEFT JOIN usuarios uv ON uv.id = r.usuario_validador_id
                                WHERE r.id = ?
                                LIMIT 1");
    if (!$stmt) {
        echo '<div class="alert alert-error">No se pudo consultar el detalle del resultado.</div>';
        return;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $registro = $resultado ? $resultado->fetch_assoc() : null;
    $stmt->close();

    if (!$registro) {
        echo '<div class="alert alert-warning">El resultado solicitado no existe.</div>';
        echo '<a href="?page=dashboard&section=pacientes&action=historial" class="btn btn-secondary">Volver</a>';
        return;
    }

    $detalles = [];
    $usaCampoSeccion = historialPacientesTieneCampoSeccion($conexion);
    $sqlDetalles = $usaCampoSeccion
        ? "SELECT se.nombre, rd.valor, se.unidad, se.rango_referencia, COALESCE(NULLIF(se.seccion, ''), 'General') AS seccion
                                   FROM resultados_detalles rd
                                   INNER JOIN estudios_examenes se ON se.id = rd.estudio_id
                                   WHERE rd.resultado_id = ?
                                   ORDER BY CASE WHEN se.seccion IS NULL OR se.seccion = '' THEN 0 ELSE 1 END, se.seccion ASC, se.orden ASC, se.nombre ASC"
        : "SELECT se.nombre, rd.valor, se.unidad, se.rango_referencia, 'General' AS seccion
                                   FROM resultados_detalles rd
                                   INNER JOIN estudios_examenes se ON se.id = rd.estudio_id
                                   WHERE rd.resultado_id = ?
                                   ORDER BY se.orden ASC, se.nombre ASC";
    $stmtDet = $conexion->prepare($sqlDetalles);
    if ($stmtDet) {
        $stmtDet->bind_param('i', $id);
        $stmtDet->execute();
        $resDet = $stmtDet->get_result();
        while ($filaDet = $resDet->fetch_assoc()) {
            $detalles[] = $filaDet;
        }
        $stmtDet->close();
    }

    ?>
    <div class="form-container">
        <div class="page-header">
            <h2><i class="fas fa-file-medical"></i> Detalle de Resultado</h2>
            <a href="?page=dashboard&section=pacientes&action=historial" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
            <div class="form-group-usuarios">
                <label>ID Resultado</label>
                <input type="text" value="<?= htmlspecialchars((string)$registro['resultado_id']) ?>" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label>Paciente</label>
                <input type="text" value="<?= htmlspecialchars(trim((string)($registro['nombre'] ?? '') . ' ' . (string)($registro['apellido'] ?? ''))) ?>" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label>Cedula</label>
                <input type="text" value="<?= htmlspecialchars((string)($registro['cedula'] ?? 'N/D')) ?>" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label>Codigo de Muestra</label>
                <input type="text" value="<?= htmlspecialchars((string)($registro['codigo'] ?? 'N/D')) ?>" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label>Examen</label>
                <input type="text" value="<?= htmlspecialchars((string)($registro['examen_nombre'] ?? 'N/D')) ?>" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label>Estado</label>
                <input type="text" value="<?= htmlspecialchars((string)($registro['estado'] ?? 'N/D')) ?>" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label>Fecha de Registro</label>
                <input type="text" value="<?= htmlspecialchars(!empty($registro['fecha_registro']) ? date('d/m/Y h:i A', strtotime($registro['fecha_registro'])) : 'N/D') ?>" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label>Fecha de Validacion</label>
                <input type="text" value="<?= htmlspecialchars(!empty($registro['fecha_validacion']) ? date('d/m/Y h:i A', strtotime($registro['fecha_validacion'])) : 'N/D') ?>" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label>Analista</label>
                <input type="text" value="<?= htmlspecialchars((string)($registro['analista_nombre'] ?? 'N/D')) ?>" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label>Validador</label>
                <input type="text" value="<?= htmlspecialchars((string)($registro['validador_nombre'] ?? 'N/D')) ?>" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label>Tipo de Muestra</label>
                <input type="text" value="<?= htmlspecialchars((string)($registro['tipo_muestra'] ?? 'N/D')) ?>" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label>Origen de Muestra</label>
                <input type="text" value="<?= htmlspecialchars((string)($registro['origen_muestra'] ?? 'N/D')) ?>" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label>Fecha de Recoleccion</label>
                <input type="text" value="<?= htmlspecialchars(!empty($registro['fecha_recoleccion']) ? date('d/m/Y h:i A', strtotime($registro['fecha_recoleccion'])) : 'N/D') ?>" readonly style="background-color:#f8f9fa;cursor:not-allowed;">
            </div>

            <div class="form-group-usuarios full-width">
                <label>Observaciones</label>
                <textarea rows="4" readonly style="background-color:#f8f9fa;cursor:not-allowed;"><?= htmlspecialchars((string)($registro['observaciones'] ?? '')) ?></textarea>
            </div>
        </div>

        <div class="table-responsive" style="margin-top:18px;">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>Parametro</th>
                        <th>Valor</th>
                        <th>Unidad</th>
                        <th>Referencia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($detalles)): ?>
                        <?php $seccionActual = ''; ?>
                        <?php foreach ($detalles as $detalle): ?>
                            <?php $seccion = historialPacientesNormalizarSeccion($detalle['seccion'] ?? ''); ?>
                            <?php if ($seccion !== $seccionActual): ?>
                                <tr>
                                    <td colspan="4" style="background:#f8fafc;font-weight:700;text-transform:uppercase;">
                                        <?= htmlspecialchars($seccion) ?>
                                    </td>
                                </tr>
                                <?php $seccionActual = $seccion; ?>
                            <?php endif; ?>
                            <tr>
                                <td><?= htmlspecialchars((string)($detalle['nombre'] ?? '')) ?></td>
                                <td><?= htmlspecialchars((string)($detalle['valor'] ?? '')) ?></td>
                                <td><?= htmlspecialchars((string)($detalle['unidad'] ?? '-')) ?></td>
                                <td><?= htmlspecialchars((string)($detalle['rango_referencia'] ?? '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="no-data">Este resultado no tiene parametros registrados.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

?>