<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

function citasTablaTieneColumna($conexion, $tabla, $columna)
{
    $tabla = trim((string)$tabla);
    $columna = trim((string)$columna);
    if ($tabla === '' || $columna === '') {
        return false;
    }

    $stmt = $conexion->prepare(
        "SELECT COUNT(*) AS total
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND COLUMN_NAME = ?"
    );

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('ss', $tabla, $columna);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;

    return isset($row['total']) && intval($row['total']) > 0;
}

function citasObtenerFirmaDataUri()
{
    static $firmaDataUri = null;

    if ($firmaDataUri !== null) {
        return $firmaDataUri;
    }

    $firmaPath = __DIR__ . '/../../includes/firma_sello.png';
    if (!file_exists($firmaPath)) {
        $firmaDataUri = '';
        return $firmaDataUri;
    }

    $contenido = @file_get_contents($firmaPath);
    if ($contenido === false) {
        $firmaDataUri = '';
        return $firmaDataUri;
    }

    $mime = function_exists('mime_content_type') ? mime_content_type($firmaPath) : 'image/png';
    if (!$mime) {
        $mime = 'image/png';
    }

    $firmaDataUri = 'data:' . $mime . ';base64,' . base64_encode($contenido);
    return $firmaDataUri;
}

/* ============================================================
   LISTAR CITAS - MEJORADO
   ============================================================ */
function listCitas($conexion) {
    echo '<div class="users-container">';
    
    // --- Lógica de SweetAlert de sesión ---
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (!empty($_SESSION['cita_deleted'])) {
        $msg = addslashes('La cita fue eliminada correctamente.');
        echo "<script>document.addEventListener('DOMContentLoaded', function(){ Swal.fire({icon: 'success', title: 'Cita eliminada', text: '{$msg}', confirmButtonText: 'Aceptar'}); });</script>";
        unset($_SESSION['cita_deleted']);
    }

    echo '<div class="page-header">';
    echo '<a href="?page=dashboard&section=citas" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '<h2><i class="fas fa-calendar-alt"></i> Gestión de Citas</h2>';
    echo '<a href="?page=dashboard&section=citas&action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Agregar Cita</a>';
    echo '</div>';
    echo '<p class="user-tip">Programa citas para análisis clínicos.</p><br>';
    
    // Filtro por estado con estilo unificado
    echo '<div class="filter-toolbar" style="background:#fff;padding:16px;border-radius:12px;margin-bottom:16px;border:1px solid #edf2f7;">';
    echo '<div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;">';
    echo '<div style="min-width:260px;flex:1">';
    echo '<label for="filtroEstado" style="display:block;margin-bottom:6px;font-weight:700;">ESTADO</label>';
    echo '<select id="filtroEstado" class="filtro-select" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">';
    echo '<option value="todos">Todos los estados</option>';
    echo '<option value="pendiente">Pendiente</option>';
    echo '<option value="asistio">Asistió</option>';
    echo '<option value="no_asistio">No Asistió</option>';
    echo '<option value="reprogramada">Reprogramada</option>';
    echo '</select>';
    echo '</div>';
    echo '<div style="margin-top:24px;">';
    echo '<button id="btnLimpiarFiltro" class="btn btn-secondary" style="height:42px;display:inline-flex;align-items:center;">Limpiar</button>';
    echo '</div>';
    echo '</div>';
    echo '</div>';

    // --- LÓGICA DE DATOS ---
    $use_relation = false;
    $res_check = $conexion->query("SHOW TABLES LIKE 'citas_examenes'");
    if ($res_check && $res_check->num_rows > 0) { $use_relation = true; }

    if ($use_relation) {
        $sql = "SELECT c.*, p.cedula, p.tipo_persona AS paciente_tipo_persona, p.nombre, p.apellido, u.nombre as usuario_nombre,
                       GROUP_CONCAT(e.nombre SEPARATOR ', ') AS lista_examenes,
                       COUNT(ce.examen_id) as total_examenes
                FROM citas c
                INNER JOIN pacientes p ON c.paciente_id = p.id
                INNER JOIN usuarios u ON c.usuario_id = u.id
                LEFT JOIN citas_examenes ce ON ce.cita_id = c.id
                LEFT JOIN examenes e ON e.id = ce.examen_id
                GROUP BY c.id ORDER BY c.fecha DESC, c.hora DESC";
    } else {
        $sql = "SELECT c.*, p.cedula, p.tipo_persona AS paciente_tipo_persona, p.nombre, p.apellido, u.nombre as usuario_nombre, e.nombre as examen_nombre
                FROM citas c 
                INNER JOIN pacientes p ON c.paciente_id = p.id 
                INNER JOIN usuarios u ON c.usuario_id = u.id
                INNER JOIN examenes e ON c.examen_id = e.id
                ORDER BY c.fecha DESC, c.hora DESC";
    }

    $resultado = $conexion->query($sql);
    $citas_js = [];

    if ($resultado && $resultado->num_rows > 0) {
        while ($cita = $resultado->fetch_assoc()) {
            $ced_form = formatCedulaPrefix($cita['paciente_tipo_persona'] ?? '', $cita['cedula'] ?? '');
            
            // --- LÓGICA PARA MOSTRAR "MÚLTIPLES EXÁMENES" ---
            $texto_examen = 'No especificado';
            $tooltip = '';

            if ($use_relation) {
                if ($cita['total_examenes'] > 1) {
                    $texto_examen = 'MULTIPLES EXÁMENES';
                    $tooltip = $cita['lista_examenes'];
                } else {
                    $texto_examen = $cita['lista_examenes'] ?? 'No especificado';
                    $tooltip = $texto_examen;
                }
            } else {
                $texto_examen = $cita['examen_nombre'] ?? 'No especificado';
                $tooltip = $texto_examen;
            }

            // Badge logic
            $badge_class = '';
            switch($cita['estado']) {
                case 'pendiente': $badge_class = 'role_administrador'; break;
                case 'asistio': $badge_class = 'role_tecnico'; break;
                case 'no_asistio': $badge_class = 'role_recepcionista'; break;
                case 'reprogramada': $badge_class = 'alert-error'; break;
                default: $badge_class = 'role_administrador';
            }

            $citas_js[] = [
                'id' => $cita['id'],
                'paciente_cedula' => $ced_form,
                'paciente_nombre' => $cita['nombre'] . ' ' . $cita['apellido'],
                'fecha' => date('d/m/Y', strtotime($cita['fecha'])),
                'hora' => date('h:i A', strtotime($cita['hora'])),
                'examen_html' => $texto_examen,
                'examen_tooltip' => $tooltip,
                'modalidad' => ucfirst($cita['modalidad']),
                'estado_txt' => ucfirst(str_replace('_', ' ', $cita['estado'])),
                'badge_class' => $badge_class,
                'usuario' => $cita['usuario_nombre']
            ];
        }
    }

    echo '<div class="table-responsive">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>Paciente</th><th>Fecha</th><th>Hora</th>
                        <th>Examen</th><th>Modalidad</th><th>Estado</th><th>Registrado por</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="tbodyCitas"></tbody>
            </table>
          </div>';
    
    echo '<div id="paginacion-citas" class="pagination-container" style="display:flex;justify-content:center;margin-top:20px;"></div>';
    echo '</div>';

    ?>
    <script>
    (function() {
        const CITAS = <?php echo json_encode($citas_js); ?>;
        const POR_PAGINA = 10;
        let paginaActual = 1;

        function renderTabla() {
            const tbody = document.getElementById('tbodyCitas');
            const filtroEstado = document.getElementById('filtroEstado')?.value || 'todos';
            
            // Filtrar citas por estado
            let citasFiltradas = CITAS;
            if (filtroEstado !== 'todos') {
                citasFiltradas = CITAS.filter(c => {
                    const estadoNormalizado = c.estado_txt.toLowerCase().replace(' ', '_');
                    return estadoNormalizado === filtroEstado.toLowerCase();
                });
            }
            
            const totalPaginas = Math.ceil(citasFiltradas.length / POR_PAGINA);
            if (paginaActual > totalPaginas && totalPaginas > 0) paginaActual = totalPaginas;

            const inicio = (paginaActual - 1) * POR_PAGINA;
            const items = citasFiltradas.slice(inicio, inicio + POR_PAGINA);

            tbody.innerHTML = '';

            if (items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="no-data">No hay citas programadas</td></tr>';
                renderPaginacion(0);
                return;
            }

            items.forEach(c => {
                tbody.innerHTML += `
                    <tr>
                        <td><strong>${c.paciente_cedula}</strong><br>${c.paciente_nombre}</td>
                        <td>${c.fecha}</td>
                        <td>${c.hora}</td>
                        <td title="${c.examen_tooltip}">${c.examen_html}</td>
                        <td>${c.modalidad}</td>
                        <td><span class="role_badge ${c.badge_class}">${c.estado_txt}</span></td>
                        <td>${c.usuario}</td>
                        <td class="actions">
                            <a href="?page=dashboard&section=citas&action=view&id=${c.id}" class="btn-action btn-view" title="Ver"><i class="fas fa-eye"></i></a>
                            <a href="?page=dashboard&section=citas&action=edit&id=${c.id}" class="btn-action btn-edit" title="Editar"><i class="fas fa-edit"></i></a>
                            <a href="#" class="btn-action btn-delete deleteCitaBtn" data-id="${c.id}" title="Eliminar"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>`;
            });

            renderPaginacion(totalPaginas);
            attachEvents();
        }

        function renderPaginacion(total) {
            const cont = document.getElementById('paginacion-citas');
            if (total <= 1) { cont.innerHTML = ''; return; }

            let html = '<div class="pagination-nav">';
            html += `<button class="pagination-btn ${paginaActual === 1 ? 'disabled' : ''}" onclick="window.cambiarPaginaCitas(${paginaActual - 1})">Anterior</button>`;
            for (let i = 1; i <= total; i++) {
                if (i === 1 || i === total || (i >= paginaActual - 1 && i <= paginaActual + 1)) {
                    html += `<button class="pagination-btn ${i === paginaActual ? 'current' : ''}" onclick="window.cambiarPaginaCitas(${i})">${i}</button>`;
                } else if (i === paginaActual - 2 || i === paginaActual + 2) {
                    html += `<span class="pagination-spacer">...</span>`;
                }
            }
            html += `<button class="pagination-btn ${paginaActual === total ? 'disabled' : ''}" onclick="window.cambiarPaginaCitas(${paginaActual + 1})">Siguiente</button>`;
            html += '</div>';
            cont.innerHTML = html;
        }

        window.cambiarPaginaCitas = function(n) {
            if (n < 1 || n > Math.ceil(CITAS.length / POR_PAGINA)) return;
            paginaActual = n;
            renderTabla();
            window.scrollTo({top: 0, behavior: 'smooth'});
        };

        function attachEvents() {
            document.querySelectorAll('.deleteCitaBtn').forEach(btn => {
                btn.onclick = function(e) {
                    e.preventDefault();
                    let id = this.dataset.id;
                    Swal.fire({
                        title: '¿Eliminar cita?',
                        text: 'Esta acción no se puede deshacer.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, eliminar',
                        cancelButtonText: 'Cancelar'
                    }).then(result => {
                        if (result.isConfirmed) {
                            window.location.href = '?page=dashboard&section=citas&action=delete&id=' + id;
                        }
                    });
                };
            });
            
            // Evento para el filtro de estado
            const filtroEstado = document.getElementById('filtroEstado');
            if (filtroEstado) {
                filtroEstado.addEventListener('change', function() {
                    paginaActual = 1;
                    renderTabla();
                });
            }
            
            // Evento para limpiar filtro
            const btnLimpiarFiltro = document.getElementById('btnLimpiarFiltro');
            if (btnLimpiarFiltro) {
                btnLimpiarFiltro.addEventListener('click', function() {
                    document.getElementById('filtroEstado').value = 'todos';
                    paginaActual = 1;
                    renderTabla();
                });
            }
        }

        renderTabla();
    })();
    </script>
    <?php
}

/* ============================================================
   AGREGAR CITA - MEJORADO Y CORREGIDO
   ============================================================ */
function addCita($conexion) {
    $paciente_encontrado = null;
    $tipo_persona_input = $_POST['tipo_persona'] ?? '';
    $cedula_input = '';
    $nombre_input = '';
    $apellido_input = '';
    $mostrar_mensaje_no_encontrado = false;
    $paciente_id = '';

    // Redireccion segura: usa header() si aun no hay salida,
    // y fallback a JS/meta si las cabeceras ya fueron enviadas.
    $safeRedirect = function ($url) {
        if (!headers_sent()) {
            header('Location: ' . $url);
        } else {
            $url_js = json_encode($url);
            $url_html = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
            echo '<script>window.location.href = ' . $url_js . ';</script>';
            echo '<noscript><meta http-equiv="refresh" content="0;url=' . $url_html . '"></noscript>';
        }
        exit();
    };
    
    // Variables para SweetAlerts - Ahora usando variables de sesión
    $mostrar_success = isset($_SESSION['cita_success']) ? $_SESSION['cita_success'] : false;
    $mostrar_error_cita_duplicada = isset($_SESSION['cita_error_duplicada']) ? $_SESSION['cita_error_duplicada'] : false;
    $mostrar_error_general = isset($_SESSION['cita_error_general']) ? $_SESSION['cita_error_general'] : false;
    $mostrar_error_campos = isset($_SESSION['cita_error_campos']) ? $_SESSION['cita_error_campos'] : false;
    $error_message = isset($_SESSION['cita_error_message']) ? $_SESSION['cita_error_message'] : '';
    
    // Variables para mantener datos del formulario
    $fecha_cita = $_POST['fecha'] ?? '';
    $hora_cita = $_POST['hora'] ?? '';
    $modalidad_cita = $_POST['modalidad'] ?? '';
    $observaciones_cita = $_POST['observaciones'] ?? '';
    $examen_id_cita = $_POST['examen_id'] ?? '';
    $categoria_id_cita = $_POST['categoria_id'] ?? '';

    // Normalizar selección de exámenes: puede venir como string o como array
    $selected_examen_ids = [];
    if (isset($_POST['examen_id'])) {
        if (is_array($_POST['examen_id'])) {
            $selected_examen_ids = $_POST['examen_id'];
        } elseif ($_POST['examen_id'] !== '') {
            $selected_examen_ids = [$_POST['examen_id']];
        }
    }
    // Fallback si se usó el select temporal `examen_id_temp` (sin JS)
    if (empty($selected_examen_ids) && isset($_POST['examen_id_temp']) && $_POST['examen_id_temp'] !== '') {
        $selected_examen_ids = [$_POST['examen_id_temp']];
    }

    // Verificar si existe la tabla relacional citas_examenes (para soportar multi-examen)
    $use_relation = false;
    $res_check_cita_ex = $conexion->query("SHOW TABLES LIKE 'citas_examenes'");
    if ($res_check_cita_ex && $res_check_cita_ex->num_rows > 0) {
        $use_relation = true;
    }
    
    // Cargar categorías desde la base de datos
    $categorias = [];
    $sql_categorias = "SELECT id, nombre FROM categorias_analisis WHERE activo = 1 ORDER BY nombre";
    $result_categorias = $conexion->query($sql_categorias);
    while ($categoria = $result_categorias->fetch_assoc()) {
        $categorias[] = $categoria;
    }
    
    // Cargar TODOS los exámenes para filtrar con JavaScript
    $examenes_por_categoria = [];
    $sql_examenes = "SELECT e.id, e.nombre, e.categoria_id 
                     FROM examenes e 
                     INNER JOIN categorias_analisis c ON e.categoria_id = c.id 
                     WHERE e.activo = 1 
                     ORDER BY c.nombre, e.nombre";
    $result_examenes = $conexion->query($sql_examenes);
    while ($examen = $result_examenes->fetch_assoc()) {
        $examenes_por_categoria[$examen['categoria_id']][] = $examen;
    }

    // Resolver columnas de inventario para compatibilidad de esquema.
    $invIdCol = citasTablaTieneColumna($conexion, 'inventario', 'id') ? 'id' : (citasTablaTieneColumna($conexion, 'inventario', 'id_inventario') ? 'id_inventario' : null);
    $invNombreCol = citasTablaTieneColumna($conexion, 'inventario', 'nombre_insumo') ? 'nombre_insumo' : (citasTablaTieneColumna($conexion, 'inventario', 'nombre') ? 'nombre' : null);
    $invStockCol = citasTablaTieneColumna($conexion, 'inventario', 'stock_actual') ? 'stock_actual' : (citasTablaTieneColumna($conexion, 'inventario', 'cantidad') ? 'cantidad' : null);

    // Cargar implementos disponibles (desde inventario)
    $implementos = [];
    if ($invIdCol !== null && $invNombreCol !== null && $invStockCol !== null) {
        $sql_inventario = "SELECT {$invIdCol} AS id, {$invNombreCol} AS nombre, {$invStockCol} AS cantidad FROM inventario WHERE {$invStockCol} > 0 ORDER BY {$invNombreCol}";
        $result_inventario = $conexion->query($sql_inventario);
        if ($result_inventario) {
            while ($imp = $result_inventario->fetch_assoc()) {
                $implementos[] = $imp;
            }
        }
    }
    
    // Buscar paciente por cédula cuando se ingresa la cédula
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['buscar_paciente'])) {
            $cedula_input = $_POST['cedula'] ?? '';
            
            // Mantener datos de la cita
            $fecha_cita = $_POST['fecha'] ?? '';
            $hora_cita = $_POST['hora'] ?? '';
            $modalidad_cita = $_POST['modalidad'] ?? '';
            $observaciones_cita = $_POST['observaciones'] ?? '';
            $examen_id_cita = $_POST['examen_id'] ?? '';
            $categoria_id_cita = $_POST['categoria_id'] ?? '';
            
            if (!empty($cedula_input)) {
                $sql = "SELECT id, tipo_persona, cedula, nombre, apellido, telefono, email 
                        FROM pacientes 
                        WHERE cedula = ?";
                $stmt = $conexion->prepare($sql);
                $stmt->bind_param("s", $cedula_input);
                $stmt->execute();
                $resultado = $stmt->get_result();
                
                if ($resultado->num_rows > 0) {
                    $paciente_encontrado = $resultado->fetch_assoc();
                    $tipo_persona_input = $paciente_encontrado['tipo_persona'] ?? '';
                    $nombre_input = $paciente_encontrado['nombre'];
                    $apellido_input = $paciente_encontrado['apellido'];
                    $paciente_id = $paciente_encontrado['id'];
                    $mostrar_mensaje_no_encontrado = false;
                } else {
                    $mostrar_mensaje_no_encontrado = true;
                    $tipo_persona_input = '';
                    $nombre_input = '';
                    $apellido_input = '';
                    $paciente_id = '';
                }
            }
        }
        
        // Procesar el formulario de guardar cita
        if (isset($_POST['guardar_cita'])) {
            $paciente_id = $_POST['paciente_id'] ?? '';
            $fecha = $_POST['fecha'] ?? '';
            $hora = $_POST['hora'] ?? '';
            // aceptar examen_id como array o string
            $examen_ids = $_POST['examen_id'] ?? [];
            if (!is_array($examen_ids)) $examen_ids = [$examen_ids];
            $modalidad = $_POST['modalidad'] ?? 'presencial';
            $observaciones = $_POST['observaciones'] ?? '';
            $first_examen = isset($examen_ids[0]) ? (int)$examen_ids[0] : 0;
            $usuario_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? 1;
            
            // Obtener nombre del paciente y formato de hora para auditoría
            $nombre_paciente = '';
            $hora_formato = '';
            if ($paciente_id) {
                $pac_query = $conexion->prepare("SELECT CONCAT(nombre, ' ', apellido) as nombre_completo FROM pacientes WHERE id = ?");
                $pac_query->bind_param("i", $paciente_id);
                $pac_query->execute();
                $pac_result = $pac_query->get_result();
                if ($pac_result && $pac_result->num_rows > 0) {
                    $nombre_paciente = $pac_result->fetch_assoc()['nombre_completo'];
                }
            }
            if ($hora) {
                $hora_formato = date("h:ia", strtotime($hora));
            }
            
            // Obtener nombre del usuario para auditoría
            $nombre_usuario = 'Sistema';
            if ($usuario_id) {
                $user_query = $conexion->prepare("SELECT nombre FROM usuarios WHERE id = ?");
                $user_query->bind_param("i", $usuario_id);
                $user_query->execute();
                $user_result = $user_query->get_result();
                if ($user_result && $user_result->num_rows > 0) {
                    $nombre_usuario = $user_result->fetch_assoc()['nombre'];
                }
            }

            // Implementos opcionales
            $implementos = $_POST['implementos'] ?? [];
            $implementos_cant = $_POST['implementos_cantidades'] ?? [];
            if (!is_array($implementos)) $implementos = [$implementos];
            if (!is_array($implementos_cant)) $implementos_cant = [$implementos_cant];

            if ($paciente_id && $fecha && $hora && $first_examen) {
                // Verificar que no haya una cita a la misma hora y fecha
                $sql_verificar = "SELECT id FROM citas WHERE fecha = ? AND hora = ?";
                $stmt_verificar = $conexion->prepare($sql_verificar);
                $stmt_verificar->bind_param("ss", $fecha, $hora);
                $stmt_verificar->execute();

                if ($stmt_verificar->get_result()->num_rows > 0) {
                    $_SESSION['cita_error_duplicada'] = true;
                    $_SESSION['cita_error_message'] = 'Ya existe una cita programada para esta fecha y hora.';
                    
                    // Mantener los valores
                    $cedula_input = $_POST['cedula'] ?? '';
                    $nombre_input = $_POST['nombre'] ?? '';
                    $apellido_input = $_POST['apellido'] ?? '';
                    $fecha_cita = $fecha;
                    $hora_cita = $hora;
                    $modalidad_cita = $modalidad;
                    $observaciones_cita = $observaciones;
                    $examen_id_cita = isset($first_examen) ? $first_examen : (is_array($_POST['examen_id']) ? ($_POST['examen_id'][0] ?? '') : ($_POST['examen_id'] ?? ''));
                    $categoria_id_cita = $_POST['categoria_id'] ?? '';
                    
                    // Recargar para mostrar el SweetAlert
                    $safeRedirect('?page=dashboard&section=citas&action=add');
                } else {
                    // Si hay implementos, validarlos y bloquear stock
                    $implementos_map = [];
                    $has_impl = false;
                    for ($i = 0; $i < count($implementos); $i++) {
                        $imp_id = (int)($implementos[$i] ?? 0);
                        $qty = (int)($implementos_cant[$i] ?? 0);
                        if (!$imp_id) continue;
                        $has_impl = true;

                        if ($qty <= 0) {
                            $_SESSION['cita_error_general'] = true;
                            $_SESSION['cita_error_message'] = 'Cantidad de implemento inválida.';
                            break;
                        }

                        if (isset($implementos_map[$imp_id])) {
                            $_SESSION['cita_error_general'] = true;
                            $_SESSION['cita_error_message'] = 'Implementos duplicados en la selección.';
                            break;
                        }

                        // bloquear fila de inventario
                        if ($invIdCol === null || $invStockCol === null) {
                            $_SESSION['cita_error_general'] = true;
                            $_SESSION['cita_error_message'] = 'La estructura de inventario no es compatible para reservar implementos.';
                            break;
                        }

                        $st_lock = $conexion->prepare("SELECT {$invStockCol} AS cantidad FROM inventario WHERE {$invIdCol} = ? FOR UPDATE");
                        if (!$st_lock) {
                            $_SESSION['cita_error_general'] = true;
                            $_SESSION['cita_error_message'] = 'No se pudo validar el stock de inventario.';
                            break;
                        }
                        $st_lock->bind_param("i", $imp_id);
                        $st_lock->execute();
                        $res_lock = $st_lock->get_result();
                        if (!$res_lock || $res_lock->num_rows === 0) {
                            $_SESSION['cita_error_general'] = true;
                            $_SESSION['cita_error_message'] = 'Implemento no encontrado en inventario.';
                            break;
                        }
                        $row_lock = $res_lock->fetch_assoc();
                        if ($row_lock['cantidad'] < $qty) {
                            $_SESSION['cita_error_general'] = true;
                            $_SESSION['cita_error_message'] = 'Stock insuficiente para "' . addslashes($row_lock['cantidad'] . ' disponibles') . '"';
                            break;
                        }

                        $implementos_map[$imp_id] = $qty;
                    }

                    if (!isset($_SESSION['cita_error_general'])) {

                        // Iniciar transacción
                        $conexion->begin_transaction();
                        $error_occurred = false;

                        // Insertar la cita
                        $sql = "INSERT INTO citas 
                                (paciente_id, usuario_id, fecha, hora, examen_id, modalidad, observaciones, estado) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente')";

                        $stmt = $conexion->prepare($sql);
                        $stmt->bind_param("iississ", $paciente_id, $usuario_id, $fecha, $hora, 
                                         $first_examen, $modalidad, $observaciones);

                        if ($stmt->execute()) {
                            $cita_id = $conexion->insert_id;

                            // Si hay implementos, actualizar inventario e insertar relaciones
                            if ($has_impl && count($implementos_map) > 0) {
                                foreach ($implementos_map as $imp_id => $qty) {
                                    // Actualizar inventario
                                    $st_update = $conexion->prepare("UPDATE inventario SET {$invStockCol} = {$invStockCol} - ? WHERE {$invIdCol} = ?");
                                    if (!$st_update) {
                                        $error_occurred = true;
                                        $_SESSION['cita_error_message'] = 'No se pudo actualizar el inventario.';
                                        break;
                                    }
                                    $st_update->bind_param("ii", $qty, $imp_id);
                                    if (!$st_update->execute()) {
                                        $error_occurred = true;
                                        $_SESSION['cita_error_message'] = $st_update->error;
                                        break;
                                    }

                                    // Insertar relación
                                    $st_ins = $conexion->prepare("INSERT INTO citas_implementos (cita_id, inventario_id, cantidad) VALUES (?, ?, ?)");
                                    $st_ins->bind_param("iii", $cita_id, $imp_id, $qty);
                                    if (!$st_ins->execute()) {
                                        $error_occurred = true;
                                        $_SESSION['cita_error_message'] = $st_ins->error;
                                        break;
                                    }

                                    // registrar movimiento de inventario para reporte
                                    $st_name = $conexion->prepare("SELECT {$invNombreCol} AS nombre FROM inventario WHERE {$invIdCol} = ?");
                                    if (!$st_name) {
                                        $error_occurred = true;
                                        $_SESSION['cita_error_message'] = 'No se pudo obtener el nombre del implemento.';
                                        break;
                                    }
                                    $st_name->bind_param("i", $imp_id);
                                    $st_name->execute();
                                    $res_name = $st_name->get_result();
                                    $nombre_insumo = '';
                                    if ($res_name && $res_name->num_rows > 0) {
                                        $nombre_insumo = $res_name->fetch_assoc()['nombre'];
                                    }
                                    $descripcion = $nombre_insumo;

                                    $st_mov = $conexion->prepare("INSERT INTO movimientos_inventario (insumo_id, tipo_movimiento, cantidad, descripcion, referencia_tipo, referencia_id, usuario_id, fecha_movimiento) VALUES (?, 'Salida', ?, ?, 'Cita', ?, ?, NOW())");
                                    $st_mov->bind_param("idsii", $imp_id, $qty, $descripcion, $cita_id, $usuario_id);
                                    if (!$st_mov->execute()) {
                                        $error_occurred = true;
                                        $_SESSION['cita_error_message'] = $st_mov->error;
                                        break;
                                    }
                                }
                            }

                            // Insertar relaciones cita <-> examen si la tabla existe
                            if (!$error_occurred && $use_relation) {
                                foreach ($examen_ids as $ex_raw) {
                                    $ex_id = (int)$ex_raw;
                                    if ($ex_id <= 0) continue;
                                    $st_ce = $conexion->prepare("INSERT INTO citas_examenes (cita_id, examen_id) VALUES (?, ?)");
                                    $st_ce->bind_param("ii", $cita_id, $ex_id);
                                    if (!$st_ce->execute()) {
                                        $error_occurred = true;
                                        $_SESSION['cita_error_message'] = $st_ce->error;
                                        break;
                                    }
                                }
                            }

                            if ($error_occurred) {
                                $conexion->rollback();
                                $_SESSION['cita_error_general'] = true;
                            } else {
                                $conexion->commit();
                                
                                // REGISTRAR EN AUDITORÍA - CITA CREADA
                                $descripcion_auditoria = "Cita creada - Paciente: " . $nombre_paciente . " | Fecha: " . $fecha . " " . $hora_formato;
                                $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
                                $audit_sql = "INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) 
                                              VALUES (?, ?, 'citas', 'crear', 'cita', ?, ?, 0, 'programada', ?)";
                                $audit_stmt = $conexion->prepare($audit_sql);
                                $audit_stmt->bind_param("isiss", $usuario_id, $nombre_usuario, $cita_id, $descripcion_auditoria, $ip_address);
                                $audit_stmt->execute();
                                
                                $_SESSION['cita_success'] = true;
                                unset($_SESSION['cita_error_duplicada']);
                                unset($_SESSION['cita_error_general']);
                                unset($_SESSION['cita_error_campos']);
                                unset($_SESSION['cita_error_message']);
                                
                                // Redirigir para mostrar SweetAlert de éxito
                                $safeRedirect('?page=dashboard&section=citas&action=add&success=1');
                            }
                        } else {
                            $conexion->rollback();
                            $_SESSION['cita_error_general'] = true;
                            $_SESSION['cita_error_message'] = $stmt->error;
                        }
                    }
                }
            } else {
                $_SESSION['cita_error_campos'] = true;
                $_SESSION['cita_error_message'] = 'Todos los campos obligatorios deben estar completos.';
            }

            // Si hay error, mantener los valores
            if (isset($_SESSION['cita_error_general']) || isset($_SESSION['cita_error_campos']) || isset($_SESSION['cita_error_duplicada'])) {
                $cedula_input = $_POST['cedula'] ?? '';
                $tipo_persona_input = $_POST['tipo_persona'] ?? '';
                $nombre_input = $_POST['nombre'] ?? '';
                $apellido_input = $_POST['apellido'] ?? '';
                $fecha_cita = $fecha;
                $hora_cita = $hora;
                $modalidad_cita = $modalidad;
                $observaciones_cita = $observaciones;
                $examen_id_cita = isset($first_examen) ? $first_examen : (is_array($_POST['examen_id']) ? ($_POST['examen_id'][0] ?? '') : ($_POST['examen_id'] ?? ''));
                $categoria_id_cita = $_POST['categoria_id'] ?? '';
                
                // Redirigir para mostrar SweetAlert de error
                $safeRedirect('?page=dashboard&section=citas&action=add');
            }
        }
    }
    
    // Limpiar variables de sesión después de usarlas
    if ($mostrar_success) {
        unset($_SESSION['cita_success']);
    }
    if ($mostrar_error_cita_duplicada) {
        unset($_SESSION['cita_error_duplicada']);
    }
    if ($mostrar_error_general) {
        unset($_SESSION['cita_error_general']);
    }
    if ($mostrar_error_campos) {
        unset($_SESSION['cita_error_campos']);
    }
    if ($error_message) {
        unset($_SESSION['cita_error_message']);
    }

    $cedula_formateada = formatCedulaPrefix($tipo_persona_input, $cedula_input);
    $nombre_completo_input = trim($nombre_input . ' ' . $apellido_input);
    ?>
    <style>
        .exam-picker-row {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 4px;
            width: 100%;
        }
        .exam-controls-row {
            display: grid;
            grid-template-columns: minmax(220px, 0.9fr) minmax(320px, 1.1fr);
            gap: 6px;
            align-items: end;
            width: min(780px, 100%);
            margin: 0 auto;
        }
        .exam-control-col {
            min-width: 0;
        }
        .exam-inline-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #2f455b;
            margin-bottom: 6px;
        }
        .exam-inline-label i {
            margin-right: 6px;
        }
        .exam-add-wrap {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        .btn-add-exam {
            display: inline-block;
            flex: 0 0 110px;
            width: 110px;
            white-space: nowrap;
            background: #16a34a;
            border-color: #15803d;
            color: #fff;
        }
        .btn-add-exam:hover {
            background: #15803d;
            border-color: #166534;
            color: #fff;
        }
        .exam-picker-right {
            min-width: 0;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #ffffff;
            padding: 10px;
        }
        .exam-selected-title {
            font-size: 12px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: .3px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .exam-selected-count {
            font-size: 11px;
            color: #374151;
            background: #f3f4f6;
            border-radius: 6px;
            padding: 2px 8px;
            letter-spacing: 0;
            text-transform: none;
        }
        .exam-table-wrap {
            margin-top: 6px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #fff;
            overflow: hidden;
        }
        .exam-table {
            width: 100%;
            border-collapse: collapse;
        }
        .exam-table th {
            background: #ffffff;
            color: #374151;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .3px;
            padding: 9px 10px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .exam-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #f3f4f6;
            color: #111827;
            font-size: 13px;
            vertical-align: middle;
        }
        .exam-table tbody tr:last-child td {
            border-bottom: 0;
        }
        .exam-name-cell {
            font-weight: 600;
        }
        .exam-index-cell {
            width: 56px;
            text-align: center;
            color: #6b7280;
        }
        .exam-actions-cell {
            width: 86px;
            text-align: center;
        }
        .exam-remove-btn {
            border: 0;
            border-radius: 6px;
            min-width: 30px;
            height: 30px;
            background: #fee2e2;
            color: #b42318;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
        }
        .exam-remove-btn i {
            font-size: 13px;
            pointer-events: none;
        }
        .exam-remove-btn:hover {
            background: #fecaca;
        }
        .exam-empty {
            text-align: center;
            color: #6b7280;
            font-size: 12px;
            padding: 14px 10px;
        }
        .schedule-row-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            width: 100%;
        }
        .schedule-row-4 .form-group-usuarios {
            margin-bottom: 0;
        }
        @media (max-width: 900px) {
            .exam-controls-row {
                grid-template-columns: minmax(0, 1fr);
            }
            .schedule-row-4 {
                grid-template-columns: minmax(0, 1fr);
            }
        }
    </style>

    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-calendar-plus"></i> Agregar Cita</h2>
            <a href="?page=dashboard&section=citas&action=list" class="btn btn-secondary">
                <i class='fas fa-arrow-left'></i> Volver</a>
        </div>

        <!-- SweetAlerts -->
        <?php if ($mostrar_success): ?>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: '¡Éxito!',
                    text: 'La cita fue programada correctamente.',
                    confirmButtonText: 'Aceptar',
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '?page=dashboard&section=citas&action=list';
                    }
                });
            });
            </script>
        <?php endif; ?>

        <?php if ($mostrar_error_cita_duplicada): ?>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'warning',
                    title: 'Cita duplicada',
                    text: 'Ya existe una cita programada para esta fecha y hora.',
                    confirmButtonText: 'Aceptar'
                });
            });
            </script>
        <?php endif; ?>

        <?php if ($mostrar_error_general): ?>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error al programar cita: <?= addslashes($error_message) ?>',
                    confirmButtonText: 'Aceptar'
                });
            });
            </script>
        <?php endif; ?>

        <?php if ($mostrar_error_campos): ?>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Campos incompletos',
                    text: 'Todos los campos obligatorios deben estar completos.',
                    confirmButtonText: 'Aceptar'
                });
            });
            </script>
        <?php endif; ?>

        <!-- FORMULARIO SEPARADO SOLO PARA BÚSQUEDA -->
        <div class="search-container">
            <form method="POST" class="search-form" id="searchForm">
                <div class="search-group">
                    <div class="input-with-icon">
                        <i class="fas fa-search"></i>
                        <input class="search-input" type="text" name="cedula" 
                               value="<?= htmlspecialchars($cedula_input) ?>" 
                               placeholder="Ingrese la cédula del paciente" 
                               required
                               pattern="[0-9]+" title="Solo se permiten números">
                        
                        <!-- Campos ocultos para mantener datos -->
                        <input type="hidden" name="fecha" value="<?= htmlspecialchars($fecha_cita) ?>">
                        <input type="hidden" name="hora" value="<?= htmlspecialchars($hora_cita) ?>">
                        <input type="hidden" name="modalidad" value="<?= htmlspecialchars($modalidad_cita) ?>">
                        <input type="hidden" name="observaciones" value="<?= htmlspecialchars($observaciones_cita) ?>">
                        <input type="hidden" name="examen_id" value="<?= htmlspecialchars($examen_id_cita) ?>">
                        <input type="hidden" name="categoria_id" value="<?= htmlspecialchars($categoria_id_cita) ?>">
                        
                                <button type="submit" name="buscar_paciente" class="btn-search">
                                    Buscar Paciente
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Mensaje si no se encontró el paciente -->
        <?php if ($mostrar_mensaje_no_encontrado && !empty($cedula_input)): ?>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'warning',
                    title: 'Paciente no encontrado',
                    text: 'No existe un paciente registrado con la cédula <?= addslashes($cedula_input) ?>.',
                    showCancelButton: true,
                    confirmButtonText: 'Registrar Paciente',
                    cancelButtonText: 'Cerrar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '?page=dashboard&section=pacientes&action=add&cedula=<?= urlencode($cedula_input) ?>';
                    }
                });
            });
            </script>
        <?php endif; ?>

        <!-- FORMULARIO PRINCIPAL PARA LA CITA -->
        <form method="POST" class="user-form" id="citaForm">
            <div class="form-grid">
                <!-- Campos de paciente (solo lectura) -->
                <div class="form-group-usuarios">
                    <label for="tipo_persona_display"><i class="fas fa-id-badge"></i> Tipo de Persona</label>
                    <input type="text" id="tipo_persona_display"
                           value="<?= htmlspecialchars($tipo_persona_input) ?>"
                           placeholder="Se completara automaticamente"
                           readonly
                           style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label for="cedula_display"><i class="fas fa-id-card"></i> Cedula</label>
                    <input type="text" id="cedula_display"
                           value="<?= htmlspecialchars($cedula_formateada) ?>"
                           placeholder="Se completara automaticamente"
                           readonly
                           style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label for="nombre_completo_display"><i class="fas fa-user-check"></i> Nombre Completo</label>
                    <input type="text" id="nombre_completo_display"
                           value="<?= htmlspecialchars($nombre_completo_input) ?>"
                           placeholder="Se completara automaticamente"
                           readonly
                           style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <!-- Campos ocultos -->
                <input type="hidden" name="paciente_id" value="<?= htmlspecialchars($paciente_id) ?>">
                <input type="hidden" name="tipo_persona" value="<?= htmlspecialchars($tipo_persona_input) ?>">
                <input type="hidden" name="cedula" value="<?= htmlspecialchars($cedula_input) ?>">
                <input type="hidden" id="nombre" name="nombre" value="<?= htmlspecialchars($nombre_input) ?>">
                <input type="hidden" id="apellido" name="apellido" value="<?= htmlspecialchars($apellido_input) ?>">

                <!-- SELECCION DE CATEGORIA Y EXAMEN EN DOS FILAS -->
                <div class="form-group-usuarios full-width">
                    <div class="exam-picker-row">
                        <div class="exam-controls-row">
                            <div class="exam-control-col">
                                <label for="categoria_id" class="exam-inline-label"><i class="fas fa-layer-group"></i>Categoría de Análisis *</label>
                                <select id="categoria_id" name="categoria_id" required onchange="filtrarExamenes(this.value)">
                                    <option value="">Seleccionar categoría...</option>
                                    <?php foreach ($categorias as $categoria): ?>
                                        <option value="<?= $categoria['id'] ?>" <?= $categoria_id_cita == $categoria['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($categoria['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="exam-control-col">
                                <label for="examen_id" class="exam-inline-label"><i class="fas fa-vial"></i>Examen Específico *</label>
                                <div class="exam-add-wrap">
                                    <select id="examen_id" name="examen_id_temp" style="flex:1; min-width:180px;">
                                        <option value="">Primero seleccione una categoría</option>
                                        <?php if ($categoria_id_cita && isset($examenes_por_categoria[$categoria_id_cita])): ?>
                                            <?php foreach ($examenes_por_categoria[$categoria_id_cita] as $examen): ?>
                                                <option value="<?= $examen['id'] ?>"><?= htmlspecialchars($examen['nombre']) ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                    <button type="button" id="addExamBtn" class="btn btn-sm btn-add-exam"><i class="fas fa-plus"></i> Agregar</button>
                                </div>
                            </div>
                        </div>

                        <div class="exam-picker-right">
                            <div class="exam-selected-title">
                                <span>Examenes agregados</span>
                                <span id="selectedExamsCount" class="exam-selected-count">0</span>
                            </div>
                            <div class="exam-table-wrap">
                                <table class="exam-table" aria-label="Examenes agregados">
                                    <thead>
                                        <tr>
                                            <th class="exam-index-cell">#</th>
                                            <th>Examen</th>
                                            <th class="exam-actions-cell">Accion</th>
                                        </tr>
                                    </thead>
                                    <tbody id="selectedExamsBody">
                                        <tr id="selectedExamsEmptyRow"><td colspan="3" class="exam-empty">Aun no has agregado examenes.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div id="selectedExamsHidden"></div>
                        </div>
                    </div>
                    <small style="color:#666;">Puede agregar varios exámenes a la cita.</small>
                </div>

                <!-- Resto de campos -->
                <div class="form-group-usuarios">
                    <label for="fecha"><i class="fas fa-calendar-day"></i> Fecha *</label>
                    <input type="date" id="fecha" name="fecha" required 
                           min="<?= date('Y-m-d'); ?>" 
                           value="<?= htmlspecialchars($fecha_cita) ?>">
                    <small style="color: #666;">No se permiten fechas pasadas</small>
                </div>

                <div class="form-group-usuarios">
                    <label for="hora"><i class="fas fa-clock"></i> Hora *</label>
                    <input type="time" id="hora" name="hora" required 
                           min="07:00" max="18:00" step="900"
                           value="<?= htmlspecialchars($hora_cita) ?>">
                    <small style="color: #666;">Horario: 7:00 AM - 6:00 PM</small>
                </div>


                <div class="form-group-usuarios">
                    <label for="modalidad"><i class="fas fa-stethoscope"></i> Modalidad *</label>
                    <select id="modalidad" name="modalidad" required>
                        <option value="">Seleccionar modalidad...</option>
                        <option value="presencial" <?= $modalidad_cita == 'presencial' ? 'selected' : '' ?>>Presencial</option>
                        <option value="domicilio" <?= $modalidad_cita == 'domicilio' ? 'selected' : '' ?>>Domicilio</option>
                    </select>
                </div>

                <!-- Implementos: select dinámico + cantidad
                <div class="form-group-usuarios">
                    <label for="implementos">Implementos a usar *</label>
                    <div id="implementosContainer">
                        <div class="implemento-row">
                            <select id="implementos" name="implementos[]">
                                <option value="">Seleccione un implemento</option>
                                <?php foreach ($implementos as $imp): ?>
                                    <option value="<?= $imp['id'] ?>" data-stock="<?= intval($imp['cantidad']) ?>"><?= htmlspecialchars($imp['nombre']) ?> ( Disponible: <?= intval($imp['cantidad']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" name="implementos_cantidades[]" class="implemento-cantidad" min="1" value="1" style="width:65px; margin-left:8px;" disabled>
                            <button type="button" class="btn btn-sm" id="addImplementoBtn">+</button>
                        </div>
                    </div>
                    <small style="color:#666;">Puede agregar múltiples implementos y especificar la cantidad por cada uno.</small>
                </div> -->

                <div class="form-group-usuarios full-width">
                    <label for="observaciones"><i class="fas fa-notes-medical"></i> Observaciones</label>
                    <textarea id="observaciones" name="observaciones" rows="3"
                              placeholder="Observaciones adicionales para la cita..."><?= htmlspecialchars($observaciones_cita) ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" name="guardar_cita" class="btn btn-primary" 
                        <?= (empty($nombre_input) || empty($apellido_input)) ? 'disabled' : '' ?>>
                    <i class="fas fa-save"></i> Programar Cita
                </button>
                <a href="?page=dashboard&section=citas&action=list" class="btn btn-secondary">
                    <i class="fas fa-times-circle"></i> Cancelar
                </a>
                
                <!-- Botón para limpiar y buscar otro paciente -->
                <?php if (!empty($nombre_input) || !empty($apellido_input)): ?>
                <button type="button" onclick="window.location.href='?page=dashboard&section=citas&action=add'" class="btn btn-secondary">
                    <i class="fas fa-eraser"></i> Limpiar
                </button>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <script>(function(){
    // Pasar los datos de PHP a JavaScript
    const examenesPorCategoria = <?= json_encode($examenes_por_categoria) ?>;
    const selectedExamenIds = <?= json_encode(array_values($selected_examen_ids)) ?>;

    function limpiarBusqueda() {
        window.location.href = '?page=dashboard&section=citas&action=add';
    }

    function filtrarExamenes(categoriaId) {
        const selectExamen = document.getElementById('examen_id');
        if (!selectExamen) return;
        // Limpiar opciones actuales
        selectExamen.innerHTML = '<option value="">Seleccione un examen específico...</option>';

        if (categoriaId && examenesPorCategoria[categoriaId]) {
            examenesPorCategoria[categoriaId].forEach(examen => {
                const option = document.createElement('option');
                option.value = examen.id;
                option.textContent = examen.nombre;
                selectExamen.appendChild(option);
            });
        }
    }
    // Exponer la función para que el atributo inline `onchange` funcione
    window.filtrarExamenes = filtrarExamenes;

    // Helpers para UI de exámenes seleccionados
    let selected = [];
    const examMap = {};
    for (const cat in examenesPorCategoria) {
        examenesPorCategoria[cat].forEach(ex => {
            examMap[ex.id] = ex;
        });
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function(m) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
        });
    }

    function renderSelectedExams() {
        const tbody = document.getElementById('selectedExamsBody');
        const hiddenContainer = document.getElementById('selectedExamsHidden');
        const counter = document.getElementById('selectedExamsCount');
        if (!tbody || !hiddenContainer || !counter) return;

        tbody.innerHTML = '';
        hiddenContainer.innerHTML = '';

        if (!selected.length) {
            tbody.innerHTML = '<tr id="selectedExamsEmptyRow"><td colspan="3" class="exam-empty">Aun no has agregado examenes.</td></tr>';
        }

        selected.forEach((id, index) => {
            const name = examMap[id] ? examMap[id].nombre : id;

            const tr = document.createElement('tr');
            tr.innerHTML = '<td class="exam-index-cell">' + (index + 1) + '</td><td class="exam-name-cell">' + escapeHtml(name) + '</td><td class="exam-actions-cell"><button type="button" class="remove-chip exam-remove-btn" title="Quitar" aria-label="Quitar examen" data-id="' + id + '"><i class="fas fa-trash"></i></button></td>';
            tbody.appendChild(tr);

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'examen_id[]';
            input.value = id;
            hiddenContainer.appendChild(input);
        });

        counter.textContent = String(selected.length);

        // attach remove handlers
        tbody.querySelectorAll('.remove-chip').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = parseInt(this.dataset.id);
                removeExam(id);
            });
        });
    }

    function addExam() {
        const sel = document.getElementById('examen_id');
        if (!sel) return;
        const val = parseInt(sel.value);
        if (!val || selected.includes(val)) return;
        selected.push(val);
        sel.value = '';
        renderSelectedExams();
    }

    function removeExam(id) {
        selected = selected.filter(v => v !== id);
        renderSelectedExams();
    }

    document.addEventListener('DOMContentLoaded', function() {
        const categoriaId = document.getElementById('categoria_id') ? document.getElementById('categoria_id').value : null;
        if (categoriaId) filtrarExamenes(categoriaId);

        // Pre-cargar exámenes seleccionados desde el servidor
        if (Array.isArray(selectedExamenIds) && selectedExamenIds.length) {
            selected = selectedExamenIds.map(x => parseInt(x)).filter(x => !isNaN(x));
            renderSelectedExams();
        }

        const addBtn = document.getElementById('addExamBtn');
        if (addBtn) addBtn.addEventListener('click', addExam);
    });

    // Validar formulario antes de enviar
    document.getElementById('citaForm').addEventListener('submit', function(e) {
        const hasHidden = document.querySelectorAll('input[name="examen_id[]"]').length > 0;
        const tempSelectVal = document.querySelector('select[name="examen_id_temp"]') ? document.querySelector('select[name="examen_id_temp"]').value : '';
        const categoriaId = document.getElementById('categoria_id') ? document.getElementById('categoria_id').value : '';
        const pacienteNombre = document.getElementById('nombre') ? document.getElementById('nombre').value : '';

        if (!pacienteNombre) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Paciente no seleccionado',
                text: 'Debe buscar y seleccionar un paciente primero.',
                confirmButtonText: 'Aceptar'
            });
            return;
        }

        if (!hasHidden && (!categoriaId || !tempSelectVal)) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Selección incompleta',
                text: 'Por favor agregue al menos un examen a la cita.',
                confirmButtonText: 'Aceptar'
            });
        }
    });
    })();
    </script>
    <script src="assets/js/boton_plegable.js"></script>
    <?php
}

/* ============================================================
   VER CITA - MEJORADO
   ============================================================ */
function viewCita($conexion, $id) {
    // 1. Consulta principal incluyendo el campo 'genero'
    $sql = "SELECT c.*, 
                  p.cedula, p.tipo_persona AS paciente_tipo_persona, p.nombre, p.apellido, 
                  p.telefono, p.email, p.genero,
                  u.nombre AS usuario_nombre
             FROM citas c
             INNER JOIN pacientes p ON c.paciente_id = p.id
             INNER JOIN usuarios u ON c.usuario_id = u.id
             WHERE c.id = ?";
    
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> Cita no encontrada.</div>";
        return;
    }
    
    $cita = $resultado->fetch_assoc();

    // Lógica para obtener la inicial del género (M, F o O)
    $genero_inicial = !empty($cita['genero']) ? strtoupper(substr($cita['genero'], 0, 1)) : 'N/A';

    // --- ESTILOS PARA IMPRESIÓN ---
    echo '<style>
        .print-only { display: none; }
        
        @media print {
            @page { size: letter portrait; margin: 1mm 10mm 10mm 10mm; }
            
            body, .main-content, .form-container { 
                margin: 0 !important; 
                padding: 0 !important; 
                width: 100% !important;
                display: block !important;
            }

            .no-print, .sidebar, .top-header, .top-toggle-bar, .page-header, .form-actions { display: none !important; }
            
            .print-only { 
                display: block !important; 
                width: 100% !important;
            }

            .hoja-carta {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 auto !important;
                padding: 0 5mm 5mm 5mm !important;
                box-sizing: border-box;
            }

            .header-reporte { 
                display: flex;
                align-items: center;
                justify-content: center;
                border-bottom: 2px solid #000;
                padding-bottom: 15px;
                margin-bottom: 25px;
                width: 100%;
            }
            
            .logo-part { width: 150px; text-align: left; }
            .info-part { flex-grow: 1; text-align: center; padding-right: 150px; }

            .header-info h1 { font-size: 32pt; margin: 0; font-weight: 900; }
            .header-info p { font-size: 10pt; margin: 2px 0; text-transform: uppercase; }

            .datos-paciente-linea { 
                width: 100%;
                border-top: 2px solid #000;
                border-bottom: 2px solid #000;
                padding: 15px 0;
                margin: 20px 0;
                display: flex;
                justify-content: space-around;
                font-size: 10pt;
                line-height: 1.4;
            }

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
                -webkit-print-color-adjust: exact; 
            }
            .tabla-reporte td { 
                padding: 15px 12px; 
                border-bottom: 1px dashed #d3c8c8; 
                font-size: 12pt; 
                font-family: "Courier New", monospace;
            }

            .watermark {
                display: none !important;
            }

            .firma-reporte {
                margin-top: 20px;
                text-align: center;
                width: 100%;
            }
            .linea-firma { border-top: 2px solid #000; width: 350px; margin: 0 auto; padding-top: 10px; font-weight: bold; font-size: 12pt; }
        }
    </style>';
    
    echo '<div class="form-container">';

    // 1. BLOQUE DE IMPRESIÓN (COMPROBANTE)
    echo '<div class="print-only hoja-carta">
            <div class="header-reporte">
                <div class="logo-part">
                    <img src="assets/logo/logo.png" style="width: 130px; height: auto;" alt="Logo">
                </div>
                <div class="info-part header-info">
                    <p style="letter-spacing: 3px; font-weight: bold;">ESPECIALIDADES BIOCLINICAS</p>
                    <h1>FUERTE CASTILLO</h1>
                    <p><b>"SERVIMOS A FAVOR DE SU SALUD"</b></p>
                    <p>RIF: V-13517816-7 | Teléf: 0243-2333187 / 0424-3759210</p>
                </div>
            </div>

            <div style="text-align: center; margin-bottom: 20px;">
                <h2 style="margin: 0; font-size: 18pt; text-decoration: underline;">COMPROBANTE DE CITA / FICHA DE ATENCIÓN</h2>
            </div>

            <div class="datos-paciente-linea">
                <span><b>FECHA Y HORA:</b> <br>'.date("d/m/Y", strtotime($cita['fecha'])).' - '.date("h:i A", strtotime($cita['hora'])).'</span>
                <span><b>PACIENTE:</b> <br>'.htmlspecialchars($cita['nombre'].' '.$cita['apellido']).'</span>
                <span><b>IDENTIFICACIÓN:</b> <br>'.htmlspecialchars(formatCedulaPrefix($cita['paciente_tipo_persona'] ?? '', $cita['cedula'] ?? '')).'</span>
                <span><b>SEXO:</b> <br>'.$genero_inicial.'</span>
                <span><b>TELÉFONO:</b> <br>'.htmlspecialchars($cita['telefono'] ?? 'N/A').'</span>
            </div>

            <table class="tabla-reporte">
                <thead>
                    <tr>
                        <th style="width: 10%; text-align: center;">ITEM</th>
                        <th style="width: 70%;">EXAMEN / ESTUDIO SOLICITADO</th>
                        <th style="text-align: center; width: 20%;">CÓDIGO</th>
                    </tr>
                </thead>
                <tbody>';
                
    $res_ex = $conexion->query("SELECT e.nombre, e.codigo FROM citas_examenes ce JOIN examenes e ON e.id = ce.examen_id WHERE ce.cita_id = $id");
    $i = 1;

    while ($re = $res_ex->fetch_assoc()) {
        $codigo_texto = !empty($re['codigo']) ? htmlspecialchars($re['codigo']) : '---';
        echo '<tr>
                <td style="text-align: center;">'.str_pad($i++, 2, "0", STR_PAD_LEFT).'</td>
                <td style="font-weight: bold; font-size: 12pt;">'.htmlspecialchars($re['nombre']).'</td>
                <td style="text-align: center; font-weight: bold; font-size: 12pt;">'.$codigo_texto.'</td>
              </tr>';
    }

    echo '      </tbody>
            </table>

            <div class="obs-container" style="margin-top: 40px;">
                <p style="font-weight: bold; margin-bottom: 10px;">OBSERVACIONES / INDICACIONES:</p>
                <div style="border: 1.5px solid #000; padding: 20px; min-height: 80px;">
                    '.($cita['observaciones'] ? nl2br(htmlspecialchars($cita['observaciones'])) : 'PACIENTE DEBE PRESENTARSE EN AYUNAS PARA LA TOMA DE MUESTRA CORRECTA.').'
                </div>
            </div>

            <div class="firma-reporte">';

    $firmaDataUri = citasObtenerFirmaDataUri();
    if ($firmaDataUri !== '') {
        echo '<img src="' . htmlspecialchars($firmaDataUri, ENT_QUOTES, 'UTF-8') . '" alt="Firma y sello" style="max-width: 280px; width: 100%; height: auto; display: block; margin: 0 auto;">';
        echo '<div class="linea-firma"><span style="font-size: 10pt;">Sello y Firma Autorizada</span></div>';
    } else {
        echo '<div class="linea-firma">'
            . 'Lcda. Deisys Castillo<br>'
            . '<span style="font-weight: normal; font-size: 10pt;">MSDS: 13547 / CNB: 03104</span><br>'
            . '<span style="font-size: 10pt;">Sello y Firma Autorizada</span>'
            . '</div>';
    }

    echo '</div>
          </div>';

    $fecha_mostrada = date("d/m/Y", strtotime($cita['fecha']));
    $hora_mostrada = date("h:i A", strtotime($cita['hora']));
    $estado_mostrado = ucfirst(str_replace('_', ' ', (string)($cita['estado'] ?? 'pendiente')));
    $modalidad_mostrada = ucfirst((string)($cita['modalidad'] ?? 'presencial'));
    $examenes_asociados_txt = '';
    $res_ex_web = $conexion->query("SELECT e.nombre FROM citas_examenes ce JOIN examenes e ON e.id = ce.examen_id WHERE ce.cita_id = " . intval($id));
    if ($res_ex_web) {
        while ($re_w = $res_ex_web->fetch_assoc()) {
            $examenes_asociados_txt .= "- " . ($re_w['nombre'] ?? '') . "\n";
        }
    }
    if ($examenes_asociados_txt === '') {
        $examenes_asociados_txt = 'Sin examenes asociados';
    }
    $observaciones_mostradas = $cita['observaciones'] ? $cita['observaciones'] : 'Sin observaciones';

    // 2. BLOQUE DE VISTA WEB (DETALLADO)
    echo '<div class="no-print">';
        echo '<div class="page-header">';
        echo '<h2><i class="fas fa-eye"></i> Detalles de la Cita</h2>';
        echo '<a href="?page=dashboard&section=citas&action=list" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
        echo '</div>';

        echo '<div class="form-grid" style="grid-template-columns: repeat(5, minmax(0, 1fr));">';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-user"></i> Paciente</label><input type="text" value="' . htmlspecialchars($cita['nombre'] . ' ' . $cita['apellido']) . '" readonly style="background-color: #f8f9fa; cursor: not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-address-card"></i> Cédula</label><input type="text" value="' . htmlspecialchars(formatCedulaPrefix($cita['paciente_tipo_persona'] ?? '', $cita['cedula'] ?? '')) . '" readonly style="background-color: #f8f9fa; cursor: not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-venus-mars"></i> Género</label><input type="text" value="' . htmlspecialchars($cita['genero'] ?? 'No definido') . '" readonly style="background-color: #f8f9fa; cursor: not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-phone"></i> Teléfono</label><input type="text" value="' . htmlspecialchars($cita['telefono'] ?? 'No registrado') . '" readonly style="background-color: #f8f9fa; cursor: not-allowed;"></div>';

        echo '<div class="form-group-usuarios"><label><i class="fas fa-envelope"></i> Email</label><input type="text" value="' . htmlspecialchars($cita['email'] ?? 'No registrado') . '" readonly style="background-color: #f8f9fa; cursor: not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-calendar-day"></i> Fecha</label><input type="text" value="' . htmlspecialchars($fecha_mostrada) . '" readonly style="background-color: #f8f9fa; cursor: not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-clock"></i> Hora</label><input type="text" value="' . htmlspecialchars($hora_mostrada) . '" readonly style="background-color: #f8f9fa; cursor: not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-stethoscope"></i> Modalidad</label><input type="text" value="' . htmlspecialchars($modalidad_mostrada) . '" readonly style="background-color: #f8f9fa; cursor: not-allowed;"></div>';

        echo '<div class="form-group-usuarios"><label><i class="fas fa-user-check"></i> Registrado por</label><input type="text" value="' . htmlspecialchars($cita['usuario_nombre']) . '" readonly style="background-color: #f8f9fa; cursor: not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-clipboard-check"></i> Estado</label><input type="text" value="' . htmlspecialchars($estado_mostrado) . '" readonly style="background-color: #f8f9fa; cursor: not-allowed;"></div>';

        echo '<div class="form-group-usuarios full-width"><label><i class="fas fa-vials"></i> Exámenes asociados</label><textarea rows="4" readonly style="background-color: #f8f9fa; cursor: not-allowed;">' . htmlspecialchars($examenes_asociados_txt) . '</textarea></div>';
        echo '<div class="form-group-usuarios full-width"><label><i class="fas fa-notes-medical"></i> Observaciones</label><textarea rows="3" readonly style="background-color: #f8f9fa; cursor: not-allowed;">' . htmlspecialchars($observaciones_mostradas) . '</textarea></div>';
        echo '</div>';
            
        echo '<div class="form-actions">
                <button onclick="window.print();" class="btn btn-primary card-appointment">
                    <i class="fas fa-print"></i> Imprimir Comprobante
                </button>
                <a href="?page=dashboard&section=citas&action=edit&id=' . $id . '" class="btn btn-edit"><i class="fas fa-edit"></i> Editar Cita</a>
            </div>';
    echo '</div>'; 
    echo '</div>'; 
}

/* ============================================================
   EDITAR CITA - CORREGIDO
   ============================================================ */
function editCita($conexion, $id) {
    // Variables para SweetAlerts
    $mostrar_success = false;
    $mostrar_error = false;
    $error_message = '';
    
        // Obtener datos actuales de la cita (sin join a examenes para soportar multi-examen)
        $sql = "SELECT c.*, p.tipo_persona, p.cedula, p.nombre, p.apellido
            FROM citas c 
            INNER JOIN pacientes p ON c.paciente_id = p.id 
            WHERE c.id = ?";
    
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        echo "<div class='alert alert-error'>
                <i class='fas fa-exclamation-circle'></i> Cita no encontrada.
              </div>";
        echo "<a href='?page=dashboard&section=citas' class='btn btn-secondary'>
                <i class='fas fa-arrow-left'></i> Volver</a>";
        return;
    }
    
    $cita_actual = $resultado->fetch_assoc();
    
    // Obtener nombre completo del paciente
    $nombre_paciente = $cita_actual['nombre'] . ' ' . $cita_actual['apellido'];

    // Cargar exámenes asociados actuales (si existe la tabla relacional)
    $selected_examen_ids = [];
    $res_check_ce = $conexion->query("SHOW TABLES LIKE 'citas_examenes'");
    if ($res_check_ce && $res_check_ce->num_rows > 0) {
        $st_sel = $conexion->prepare("SELECT examen_id FROM citas_examenes WHERE cita_id = ?");
        $st_sel->bind_param("i", $id);
        $st_sel->execute();
        $res_sel = $st_sel->get_result();
        while ($r = $res_sel->fetch_assoc()) {
            $selected_examen_ids[] = $r['examen_id'];
        }
    } else {
        if (isset($cita_actual['examen_id']) && !empty($cita_actual['examen_id'])) {
            $selected_examen_ids[] = $cita_actual['examen_id'];
        }
    }
    
    // Cargar categorías y exámenes
    $categorias = [];
    $sql_categorias = "SELECT id, nombre FROM categorias_analisis WHERE activo = 1 ORDER BY nombre";
    $result_categorias = $conexion->query($sql_categorias);
    while ($categoria = $result_categorias->fetch_assoc()) {
        $categorias[] = $categoria;
    }
    
    // Cargar TODOS los exámenes para filtrar con JavaScript
    $examenes_por_categoria = [];
    $sql_examenes = "SELECT e.id, e.nombre, e.categoria_id 
                     FROM examenes e 
                     INNER JOIN categorias_analisis c ON e.categoria_id = c.id 
                     WHERE e.activo = 1 
                     ORDER BY c.nombre, e.nombre";
    $result_examenes = $conexion->query($sql_examenes);
    while ($examen = $result_examenes->fetch_assoc()) {
        $examenes_por_categoria[$examen['categoria_id']][] = $examen;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $paciente_id = $cita_actual['paciente_id']; // Mantener el mismo paciente
        $fecha = $_POST['fecha'] ?? '';
        $hora = $_POST['hora'] ?? '';
        // Aceptar examen_id como array (examen_id[]), o fallback a examen_id_temp
        $examen_ids = $_POST['examen_id'] ?? [];
        if (!is_array($examen_ids)) $examen_ids = [$examen_ids];
        if (empty($examen_ids) && isset($_POST['examen_id_temp']) && $_POST['examen_id_temp'] !== '') {
            $examen_ids = [$_POST['examen_id_temp']];
        }
        $modalidad = $_POST['modalidad'] ?? '';
        $estado = $_POST['estado'] ?? '';
        $observaciones = $_POST['observaciones'] ?? '';

        $first_examen = isset($examen_ids[0]) ? (int)$examen_ids[0] : 0;
        $usuario_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? 1;
        
        // Formatear hora para auditoría
        $hora_formato = '';
        if ($hora) {
            $hora_formato = date("h:ia", strtotime($hora));
        }
        
        // Obtener nombre del usuario para auditoría
        $nombre_usuario = 'Sistema';
        if ($usuario_id) {
            $user_query = $conexion->prepare("SELECT nombre FROM usuarios WHERE id = ?");
            $user_query->bind_param("i", $usuario_id);
            $user_query->execute();
            $user_result = $user_query->get_result();
            if ($user_result && $user_result->num_rows > 0) {
                $nombre_usuario = $user_result->fetch_assoc()['nombre'];
            }
        }

        if ($paciente_id && $fecha && $hora && $first_examen && $modalidad && $estado) {
            // Iniciar transacción para actualizar cita y relaciones
            $conexion->begin_transaction();
            $error_occurred = false;

            $sql = "UPDATE citas SET 
                    fecha = ?, hora = ?, examen_id = ?, 
                    modalidad = ?, estado = ?, observaciones = ?,
                    updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?";

            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("ssisssi", $fecha, $hora, $first_examen, 
                             $modalidad, $estado, $observaciones, $id);

            if ($stmt->execute()) {
                // Reemplazar relaciones en citas_examenes si la tabla existe
                $use_relation = ($res_check_ce && $res_check_ce->num_rows > 0);
                if ($use_relation) {
                    // eliminar existentes
                    $st_del = $conexion->prepare("DELETE FROM citas_examenes WHERE cita_id = ?");
                    $st_del->bind_param("i", $id);
                    if (!$st_del->execute()) {
                        $error_occurred = true;
                        $error_message = $st_del->error;
                    }

                    // insertar nuevos
                    if (!$error_occurred) {
                        foreach ($examen_ids as $ex_raw) {
                            $ex_id = (int)$ex_raw;
                            if ($ex_id <= 0) continue;
                            $st_ins = $conexion->prepare("INSERT INTO citas_examenes (cita_id, examen_id) VALUES (?, ?)");
                            $st_ins->bind_param("ii", $id, $ex_id);
                            if (!$st_ins->execute()) {
                                $error_occurred = true;
                                $error_message = $st_ins->error;
                                break;
                            }
                        }
                    }
                }

                if ($error_occurred) {
                    $conexion->rollback();
                    $mostrar_error = true;
                } else {
                    $conexion->commit();
                    
                    // REGISTRAR EN AUDITORÍA - CITA EDITADA
                    $descripcion_auditoria = "Cita editada - Paciente: " . $nombre_paciente . " | Fecha: " . $fecha . " " . $hora_formato . " | Estado: " . $estado;
                    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
                    $audit_sql = "INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) 
                                  VALUES (?, ?, 'citas', 'actualizar', 'cita', ?, ?, 0, ?, ?)";
                    $audit_stmt = $conexion->prepare($audit_sql);
                    $audit_stmt->bind_param("isisss", $usuario_id, $nombre_usuario, $id, $descripcion_auditoria, $estado, $ip_address);
                    $audit_stmt->execute();
                    
                    $mostrar_success = true;
                }
            } else {
                $conexion->rollback();
                $mostrar_error = true;
                $error_message = $stmt->error;
            }
        } else {
            $mostrar_error = true;
            $error_message = "Todos los campos obligatorios deben estar completos.";
        }
    }
    $cedula_formateada_edit = formatCedulaPrefix($cita_actual['tipo_persona'] ?? '', $cita_actual['cedula'] ?? '');
    $nombre_completo_edit = trim(($cita_actual['nombre'] ?? '') . ' ' . ($cita_actual['apellido'] ?? ''));
    ?>
    <style>
        .exam-picker-row {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 4px;
            width: 100%;
        }
        .exam-controls-row {
            display: grid;
            grid-template-columns: minmax(220px, 0.9fr) minmax(320px, 1.1fr);
            gap: 6px;
            align-items: end;
            width: min(780px, 100%);
            margin: 0 auto;
        }
        .exam-control-col {
            min-width: 0;
        }
        .exam-inline-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #2f455b;
            margin-bottom: 6px;
        }
        .exam-inline-label i {
            margin-right: 6px;
        }
        .exam-add-wrap {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        .btn-add-exam {
            display: inline-block;
            flex: 0 0 110px;
            width: 110px;
            white-space: nowrap;
            background: #16a34a;
            border-color: #15803d;
            color: #fff;
        }
        .btn-add-exam:hover {
            background: #15803d;
            border-color: #166534;
            color: #fff;
        }
        .exam-picker-right {
            min-width: 0;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #ffffff;
            padding: 10px;
        }
        .exam-selected-title {
            font-size: 12px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: .3px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .exam-selected-count {
            font-size: 11px;
            color: #374151;
            background: #f3f4f6;
            border-radius: 6px;
            padding: 2px 8px;
            letter-spacing: 0;
            text-transform: none;
        }
        .exam-table-wrap {
            margin-top: 6px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #fff;
            overflow: hidden;
        }
        .exam-table {
            width: 100%;
            border-collapse: collapse;
        }
        .exam-table th {
            background: #ffffff;
            color: #374151;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .3px;
            padding: 9px 10px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .exam-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #f3f4f6;
            color: #111827;
            font-size: 13px;
            vertical-align: middle;
        }
        .exam-table tbody tr:last-child td {
            border-bottom: 0;
        }
        .exam-name-cell {
            font-weight: 600;
        }
        .exam-index-cell {
            width: 56px;
            text-align: center;
            color: #6b7280;
        }
        .exam-actions-cell {
            width: 86px;
            text-align: center;
        }
        .exam-remove-btn {
            border: 0;
            border-radius: 6px;
            min-width: 30px;
            height: 30px;
            background: #fee2e2;
            color: #b42318;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
        }
        .exam-remove-btn i {
            font-size: 13px;
            pointer-events: none;
        }
        .exam-remove-btn:hover {
            background: #fecaca;
        }
        .exam-empty {
            text-align: center;
            color: #6b7280;
            font-size: 12px;
            padding: 14px 10px;
        }
        .schedule-row-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            width: 100%;
        }
        .schedule-row-4 .form-group-usuarios {
            margin-bottom: 0;
        }
        @media (max-width: 900px) {
            .exam-controls-row {
                grid-template-columns: minmax(0, 1fr);
            }
            .schedule-row-4 {
                grid-template-columns: minmax(0, 1fr);
            }
        }
    </style>
    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-edit"></i> Editar Cita</h2>
            <a href="?page=dashboard&section=citas" class="btn btn-secondary">
                <i class='fas fa-arrow-left'></i> Volver</a>
        </div>

        <!-- SweetAlerts -->
        <?php if ($mostrar_success): ?>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Cita actualizada',
                    text: 'La cita fue actualizada correctamente.',
                    confirmButtonText: 'Aceptar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '?page=dashboard&section=citas&action=list';
                    }
                });
            });
            </script>
        <?php endif; ?>

        <?php if ($mostrar_error): ?>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: '<?= addslashes($error_message) ?>',
                    confirmButtonText: 'Aceptar'
                });
            });
            </script>
        <?php endif; ?>

        <form method="POST" class="user-form" id="editCitaForm">
            <div class="form-grid">
                <!-- Información del Paciente (SOLO LECTURA) -->
                <div class="form-group-usuarios">
                    <label for="tipo_persona_display"><i class="fas fa-id-badge"></i> Tipo de Persona</label>
                    <input type="text" id="tipo_persona_display"
                           value="<?= htmlspecialchars($cita_actual['tipo_persona'] ?? '') ?>"
                           readonly
                           style="background-color: #f8f9fa; cursor: not-allowed;">
                    <small style="color: #666;">No se puede modificar el paciente</small>
                </div>

                <div class="form-group-usuarios">
                    <label for="cedula_display"><i class="fas fa-id-card"></i> Cedula</label>
                    <input type="text" id="cedula_display"
                           value="<?= htmlspecialchars($cedula_formateada_edit) ?>"
                           readonly
                           style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="form-group-usuarios">
                    <label for="nombre_completo_display"><i class="fas fa-user-check"></i> Nombre Completo</label>
                    <input type="text" id="nombre_completo_display"
                           value="<?= htmlspecialchars($nombre_completo_edit) ?>"
                           readonly
                           style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <input type="hidden" name="paciente_id" value="<?= $cita_actual['paciente_id'] ?>">

                <!-- PRIMER SELECT: CATEGORÍA -->
                <div class="form-group-usuarios full-width">
                    <?php
                    // Determinar categoría actual para preselección en edición.
                    $categoria_actual_id = isset($_POST['categoria_id']) ? $_POST['categoria_id'] : null;
                    if (empty($categoria_actual_id)) {
                        // intentar obtener desde los exámenes ya seleccionados
                        if (!empty($selected_examen_ids)) {
                            $first_sel = (int)$selected_examen_ids[0];
                            // buscar en el arreglo cargado en PHP
                            foreach ($examenes_por_categoria as $cat_id => $list) {
                                foreach ($list as $ex) {
                                    if ($ex['id'] == $first_sel) { $categoria_actual_id = $cat_id; break 2; }
                                }
                            }
                            // fallback: consulta directa
                            if (empty($categoria_actual_id)) {
                                $r = $conexion->query("SELECT categoria_id FROM examenes WHERE id = " . $first_sel)->fetch_assoc();
                                if ($r) $categoria_actual_id = $r['categoria_id'];
                            }
                        } else {
                            $categoria_actual_id = $cita_actual['categoria_id'] ?? '';
                        }
                    }
                    ?>
                    <div class="exam-picker-row">
                        <div class="exam-controls-row">
                            <div class="exam-control-col">
                                <label for="categoria_id" class="exam-inline-label"><i class="fas fa-layer-group"></i>Categoría de Análisis *</label>
                                <select id="categoria_id" name="categoria_id" required onchange="filtrarExamenes(this.value)">
                                    <option value="">Seleccionar categoría...</option>
                                    <?php foreach ($categorias as $categoria): ?>
                                        <option value="<?= $categoria['id'] ?>" <?= ($categoria_actual_id == $categoria['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($categoria['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="exam-control-col">
                                <label for="examen_id" class="exam-inline-label"><i class="fas fa-vial"></i>Examen Específico *</label>
                                <div class="exam-add-wrap">
                                    <select id="examen_id" name="examen_id_temp" style="flex:1; min-width:180px;">
                                        <option value="">Seleccione un examen específico...</option>
                                    </select>
                                    <button type="button" id="addExamBtn" class="btn btn-sm btn-add-exam"><i class="fas fa-plus"></i> Agregar</button>
                                </div>
                            </div>
                        </div>

                        <div class="exam-picker-right">
                            <div class="exam-selected-title">
                                <span>Examenes agregados</span>
                                <span id="selectedExamsCount" class="exam-selected-count">0</span>
                            </div>
                            <div class="exam-table-wrap">
                                <table class="exam-table" aria-label="Examenes agregados">
                                    <thead>
                                        <tr>
                                            <th class="exam-index-cell">#</th>
                                            <th>Examen</th>
                                            <th class="exam-actions-cell">Accion</th>
                                        </tr>
                                    </thead>
                                    <tbody id="selectedExamsBody">
                                        <tr id="selectedExamsEmptyRow"><td colspan="3" class="exam-empty">Aun no has agregado examenes.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div id="selectedExamsHidden"></div>
                        </div>
                    </div>
                </div>


                <div class="form-group-usuarios full-width">
                    <div class="schedule-row-4">
                        <div class="form-group-usuarios">
                            <label for="fecha">Fecha *</label>
                            <input type="date" id="fecha" name="fecha" required 
                                   min="<?= date('Y-m-d'); ?>" 
                                   value="<?= htmlspecialchars(isset($_POST['fecha']) ? $_POST['fecha'] : $cita_actual['fecha']) ?>">
                        </div>

                        <div class="form-group-usuarios">
                            <label for="hora">Hora *</label>
                            <input type="time" id="hora" name="hora" required 
                                   min="07:00" max="18:00" step="900"
                                   value="<?= htmlspecialchars(isset($_POST['hora']) ? $_POST['hora'] : $cita_actual['hora']) ?>">
                        </div>

                        <div class="form-group-usuarios">
                            <label for="modalidad">Modalidad *</label>
                            <select id="modalidad" name="modalidad" required>
                                <option value="">Seleccionar modalidad...</option>
                                <option value="presencial" <?= (isset($_POST['modalidad']) ? ($_POST['modalidad'] == 'presencial') : ($cita_actual['modalidad'] == 'presencial')) ? 'selected' : '' ?>>Presencial</option>
                                <option value="domicilio" <?= (isset($_POST['modalidad']) ? ($_POST['modalidad'] == 'domicilio') : ($cita_actual['modalidad'] == 'domicilio')) ? 'selected' : '' ?>>Domicilio</option>
                            </select>
                        </div>

                        <div class="form-group-usuarios">
                            <label for="estado">Estado *</label>
                            <select id="estado" name="estado" required>
                                <option value="pendiente" <?= (isset($_POST['estado']) ? ($_POST['estado'] == 'pendiente') : ($cita_actual['estado'] == 'pendiente')) ? 'selected' : '' ?>>Pendiente</option>
                                <option value="asistio" <?= (isset($_POST['estado']) ? ($_POST['estado'] == 'asistio') : ($cita_actual['estado'] == 'asistio')) ? 'selected' : '' ?>>Asistió</option>
                                <option value="no_asistio" <?= (isset($_POST['estado']) ? ($_POST['estado'] == 'no_asistio') : ($cita_actual['estado'] == 'no_asistio')) ? 'selected' : '' ?>>No Asistió</option>
                                <option value="reprogramada" <?= (isset($_POST['estado']) ? ($_POST['estado'] == 'reprogramada') : ($cita_actual['estado'] == 'reprogramada')) ? 'selected' : '' ?>>Reprogramada</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-group-usuarios full-width">
                    <label for="observaciones">Observaciones</label>
                    <textarea id="observaciones" name="observaciones" rows="3"
                              placeholder="Observaciones adicionales para la cita..."><?= htmlspecialchars(isset($_POST['observaciones']) ? $_POST['observaciones'] : $cita_actual['observaciones']) ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Actualizar Cita
                </button>
                <a href="?page=dashboard&section=citas" class="btn btn-secondary">
                    Cancelar
                </a>
            </div>
        </form>
    </div>

    <script>(function(){
    // Pasar los datos de PHP a JavaScript
    const examenesPorCategoria = <?= json_encode($examenes_por_categoria) ?>;
    const selectedExamenIds = <?= json_encode(array_values($selected_examen_ids)) ?>;

    function filtrarExamenes(categoriaId) {
        const selectExamen = document.getElementById('examen_id');
        if (!selectExamen) return;
        selectExamen.innerHTML = '<option value="">Seleccione un examen específico...</option>';
        if (categoriaId && examenesPorCategoria[categoriaId]) {
            examenesPorCategoria[categoriaId].forEach(examen => {
                const option = document.createElement('option');
                option.value = examen.id;
                option.textContent = examen.nombre;
                selectExamen.appendChild(option);
            });
        }
    }
    // Exponer la función para que el atributo inline `onchange` funcione en el formulario de edición
    window.filtrarExamenes = filtrarExamenes;

    // UI multi-exámenes similar a agregar
    let selected = [];
    const examMap = {};
    for (const cat in examenesPorCategoria) {
        examenesPorCategoria[cat].forEach(ex => { examMap[ex.id] = ex; });
    }

    function escapeHtml(str) { return String(str).replace(/[&<>"']/g, function(m){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]; }); }

    function renderSelectedExams() {
        const tbody = document.getElementById('selectedExamsBody');
        const hiddenContainer = document.getElementById('selectedExamsHidden');
        const counter = document.getElementById('selectedExamsCount');
        if (!tbody || !hiddenContainer || !counter) return;

        tbody.innerHTML = '';
        hiddenContainer.innerHTML = '';

        if (!selected.length) {
            tbody.innerHTML = '<tr id="selectedExamsEmptyRow"><td colspan="3" class="exam-empty">Aun no has agregado examenes.</td></tr>';
        }

        selected.forEach((id, index) => {
            const name = examMap[id] ? examMap[id].nombre : id;

            const tr = document.createElement('tr');
            tr.innerHTML = '<td class="exam-index-cell">' + (index + 1) + '</td><td class="exam-name-cell">' + escapeHtml(name) + '</td><td class="exam-actions-cell"><button type="button" class="remove-chip exam-remove-btn" title="Quitar" aria-label="Quitar examen" data-id="' + id + '"><i class="fas fa-trash"></i></button></td>';
            tbody.appendChild(tr);

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'examen_id[]';
            input.value = id;
            hiddenContainer.appendChild(input);
        });

        counter.textContent = String(selected.length);

        tbody.querySelectorAll('.remove-chip').forEach(btn => {
            btn.addEventListener('click', function() {
                removeExam(parseInt(this.dataset.id));
            });
        });
    }

    function addExam() {
        const sel = document.getElementById('examen_id'); if (!sel) return;
        const val = parseInt(sel.value);
        if (!val || selected.includes(val)) return;
        selected.push(val);
        sel.value = '';
        renderSelectedExams();
    }
    function removeExam(id) { selected = selected.filter(v => v !== id); renderSelectedExams(); }

    document.addEventListener('DOMContentLoaded', function() {
        const categoriaId = document.getElementById('categoria_id') ? document.getElementById('categoria_id').value : null;
        if (categoriaId) filtrarExamenes(categoriaId);

        if (Array.isArray(selectedExamenIds) && selectedExamenIds.length) {
            selected = selectedExamenIds.map(x => parseInt(x)).filter(x => !isNaN(x));
            renderSelectedExams();
        }

        const addBtn = document.getElementById('addExamBtn'); if (addBtn) addBtn.addEventListener('click', addExam);
    });

    // Validar formulario antes de enviar
    document.getElementById('editCitaForm').addEventListener('submit', function(e) {
        const hasHidden = document.querySelectorAll('input[name="examen_id[]"]').length > 0;
        const tempSelectVal = document.querySelector('select[name="examen_id_temp"]') ? document.querySelector('select[name="examen_id_temp"]').value : '';
        const categoriaId = document.getElementById('categoria_id') ? document.getElementById('categoria_id').value : '';
        if (!hasHidden && (!categoriaId || !tempSelectVal)) {
            e.preventDefault(); Swal.fire({ icon: 'error', title: 'Selección incompleta', text: 'Por favor agregue al menos un examen a la cita.', confirmButtonText: 'Aceptar' });
        }
    });
    })();
    </script>
    <?php
}

/* ============================================================
   ELIMINAR CITA - MEJORADO
   ============================================================ */
function deleteCita($conexion, $id) {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    
    $usuario_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? 1;
    
    // Obtener nombre del usuario para auditoría
    $nombre_usuario = 'Sistema';
    if ($usuario_id) {
        $user_query = $conexion->prepare("SELECT nombre FROM usuarios WHERE id = ?");
        $user_query->bind_param("i", $usuario_id);
        $user_query->execute();
        $user_result = $user_query->get_result();
        if ($user_result && $user_result->num_rows > 0) {
            $nombre_usuario = $user_result->fetch_assoc()['nombre'];
        }
    }
    
    // Obtener información de la cita antes de eliminarla
    $cita_info = null;
    $info_query = $conexion->prepare("SELECT c.fecha, c.hora, p.nombre, p.apellido 
                                      FROM citas c
                                      INNER JOIN pacientes p ON c.paciente_id = p.id
                                      WHERE c.id = ?");
    $info_query->bind_param("i", $id);
    $info_query->execute();
    $info_result = $info_query->get_result();
    if ($info_result && $info_result->num_rows > 0) {
        $cita_info = $info_result->fetch_assoc();
    }
    
    // Formatear hora para auditoría
    $hora_formato = '';
    $nombre_paciente = '';
    if ($cita_info) {
        $nombre_paciente = $cita_info['nombre'] . ' ' . $cita_info['apellido'];
        if ($cita_info['hora']) {
            $hora_formato = date("h:ia", strtotime($cita_info['hora']));
        }
    }
    
    // Iniciar transacción para eliminar relaciones primero
    $conexion->begin_transaction();
    $error_occurred = false;
    
    // Eliminar relaciones en citas_examenes si existe la tabla
    $res_check_ce = $conexion->query("SHOW TABLES LIKE 'citas_examenes'");
    if ($res_check_ce && $res_check_ce->num_rows > 0) {
        $st_del_rel = $conexion->prepare("DELETE FROM citas_examenes WHERE cita_id = ?");
        $st_del_rel->bind_param("i", $id);
        if (!$st_del_rel->execute()) {
            $error_occurred = true;
        }
    }
    
    // Eliminar relaciones con implementos si existe
    $res_check_ci = $conexion->query("SHOW TABLES LIKE 'citas_implementos'");
    if ($res_check_ci && $res_check_ci->num_rows > 0) {
        $st_del_imp = $conexion->prepare("DELETE FROM citas_implementos WHERE cita_id = ?");
        $st_del_imp->bind_param("i", $id);
        if (!$st_del_imp->execute()) {
            $error_occurred = true;
        }
    }
    
    if (!$error_occurred) {
        $sql = "DELETE FROM citas WHERE id = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $conexion->commit();
            
            // REGISTRAR EN AUDITORÍA - CITA ELIMINADA
            if ($cita_info) {
                $descripcion_auditoria = "Cita eliminada - Paciente: " . $nombre_paciente . " | Fecha: " . $cita_info['fecha'] . " " . $hora_formato;
            } else {
                $descripcion_auditoria = "Cita eliminada ID: " . $id;
            }
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
            $audit_sql = "INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) 
                          VALUES (?, ?, 'citas', 'eliminar', 'cita', ?, ?, 0, 'eliminada', ?)";
            $audit_stmt = $conexion->prepare($audit_sql);
            $audit_stmt->bind_param("isiss", $usuario_id, $nombre_usuario, $id, $descripcion_auditoria, $ip_address);
            $audit_stmt->execute();
            
            // Usar sesión para mostrar SweetAlert en la lista y evitar páginas en blanco
            $_SESSION['cita_deleted'] = true;
            if (ob_get_length() !== false && ob_get_length() > 0) {
                ob_end_clean();
            }
            header('Location: ?page=dashboard&section=citas&action=list');
            exit();
        } else {
            $conexion->rollback();
            $_SESSION['cita_delete_error'] = true;
            $_SESSION['cita_delete_error_msg'] = $stmt->error;
            if (ob_get_length() !== false && ob_get_length() > 0) {
                ob_end_clean();
            }
            header('Location: ?page=dashboard&section=citas&action=list');
            exit();
        }
    } else {
        $conexion->rollback();
        $_SESSION['cita_delete_error'] = true;
        $_SESSION['cita_delete_error_msg'] = 'Error al eliminar relaciones de la cita.';
        if (ob_get_length() !== false && ob_get_length() > 0) {
            ob_end_clean();
        }
        header('Location: ?page=dashboard&section=citas&action=list');
        exit();
    }
}
?>