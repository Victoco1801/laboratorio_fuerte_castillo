<?php
require_once 'includes/auth.php';
require_once 'includes/database.php';

if (!function_exists('analisisRegistrarAuditoria')) {
    function analisisObtenerActor($conexion)
    {
        $usuario_id = intval($_SESSION['user_id'] ?? ($_SESSION['id'] ?? 0));
        $nombre = 'Sistema';

        if ($usuario_id > 0) {
            $st = $conexion->prepare("SELECT nombre FROM usuarios WHERE id = ? LIMIT 1");
            if ($st) {
                $st->bind_param('i', $usuario_id);
                $st->execute();
                $rs = $st->get_result();
                if ($rs && $rs->num_rows > 0) {
                    $nombre = (string)$rs->fetch_assoc()['nombre'];
                }
                $st->close();
            }
        }

        return [$usuario_id, $nombre];
    }

    function analisisRegistrarAuditoria($conexion, $accion, $entidad, $entidadId, $descripcion, $estado = 'activo', $cantidad = 0)
    {
        [$usuario_id, $nombre] = analisisObtenerActor($conexion);
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        $sql = "INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'analisis', ?, ?, ?, ?, ?, ?, ?)";
        $st = $conexion->prepare($sql);
        if ($st) {
            $st->bind_param('isssisdss', $usuario_id, $nombre, $accion, $entidad, $entidadId, $descripcion, $cantidad, $estado, $ip);
            $st->execute();
            $st->close();
        }
    }

    function analisisObtenerNombreExamen($conexion, $examenId)
    {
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
            $stmt->close();
            return '';
        }

        $fila = $resultado->fetch_assoc();
        $stmt->close();
        return trim((string) ($fila['nombre'] ?? ''));
    }
}

if (!function_exists('analisisTieneCampoSeccion')) {
    function analisisTieneCampoSeccion($conexion)
    {
        static $hasSeccion = null;

        if ($hasSeccion !== null) {
            return $hasSeccion;
        }

        $rs = $conexion->query("SHOW COLUMNS FROM estudios_examenes LIKE 'seccion'");
        $hasSeccion = $rs && $rs->num_rows > 0;

        return $hasSeccion;
    }
}

if (!function_exists('analisisNormalizarSeccion')) {
    function analisisNormalizarSeccion($valor)
    {
        $seccion = trim((string)$valor);
        return $seccion !== '' ? $seccion : 'General';
    }
}

if (!function_exists('analisisOpcionesSeccion')) {
    function analisisOpcionesSeccion()
    {
        return [
            'General',
            'Diferencial',
            'Macroscópico',
            'Microscópico',
            'Químico',
        ];
    }
}

switch ($_GET['act'] ?? 'listar') {
    case 'agregar':
        addEstudio($conexion);
        break;
        // Incluir el archivo para agregar estudio
    case 'editar':
        $id = intval($_GET['id'] ?? 0);
        editEstudio($conexion, $id);
        break;
        // Incluir el archivo para editar estudio
default:
        listEstudios($conexion);
        break;
}

function listEstudios($conexion) {

    $usaCampoSeccion = analisisTieneCampoSeccion($conexion);

        if (isset($_SESSION['estudio_success_msg'])) {
    $msg = $_SESSION['estudio_success_msg'];
    unset($_SESSION['estudio_success_msg']); 
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: '¡Éxito!',
                text: '$msg',
                icon: 'success',
                confirmButtonColor: '#3085d6'
            });
        });
    </script>";
}


    // 1. LÓGICA DE ELIMINACIÓN (comprobando referencias FK)
    if (isset($_POST['confirm_delete_id_estudio'])) {
        $id_eliminar = intval($_POST['confirm_delete_id_estudio']);
        $nombreEstudio = '';
        $stEst = $conexion->prepare("SELECT nombre FROM estudios_examenes WHERE id = ? LIMIT 1");
        if ($stEst) {
            $stEst->bind_param('i', $id_eliminar);
            $stEst->execute();
            $rsEst = $stEst->get_result();
            if ($rsEst && $rsEst->num_rows > 0) {
                $nombreEstudio = (string)$rsEst->fetch_assoc()['nombre'];
            }
            $stEst->close();
        }

        // Comprobar si existe la columna estudio_id en resultados_detalles antes de consultar
        $referencias = 0;
        $detalle_txt = '';
        $col_check = $conexion->query("SHOW COLUMNS FROM resultados_detalles LIKE 'estudio_id'");
        if ($col_check && $col_check->num_rows > 0) {
            $stmt_check = $conexion->prepare("SELECT COUNT(*) AS cnt FROM resultados_detalles WHERE estudio_id = ?");
            $stmt_check->bind_param("i", $id_eliminar);
            $stmt_check->execute();
            $res_check = $stmt_check->get_result();
            $row_check = $res_check->fetch_assoc();
            $referencias = isset($row_check['cnt']) ? intval($row_check['cnt']) : 0;
            $stmt_check->close();
            if ($referencias > 0) {
                $detalle_txt = $referencias . ' resultado(s)';
            }
        }

        if ($referencias > 0) {
            // Igual que en analisis_categorias: solo mostrar el mensaje y no recargar ni detener el flujo
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire('No se puede eliminar', 'Este parámetro tiene resultados asociados y no puede ser eliminado. Puede desactivarlo si lo desea.', 'error');
                });
            </script>";
        } else {
            $sql_delete = "DELETE FROM estudios_examenes WHERE id = ?";
            $stmt_del = $conexion->prepare($sql_delete);
            $stmt_del->bind_param("i", $id_eliminar);

            if ($stmt_del->execute()) {
                $descAud = 'Parámetro eliminado - ' . ($nombreEstudio !== '' ? $nombreEstudio : ('ID ' . $id_eliminar));
                analisisRegistrarAuditoria($conexion, 'eliminar_estudio', 'estudio', $id_eliminar, $descAud, 'eliminado');

                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire('¡Eliminado!', 'El parámetro ha sido borrado.', 'success').then(() => {
                            window.location.href='?page=dashboard&section=analisis&action=estudios';
                        });
                    });
                </script>";
            }
        }
    }

    // 1.b Manejar activación/desactivación vía formulario oculto (toggle)
    if (isset($_POST['toggle_id']) && isset($_POST['toggle_action'])) {
        $id_toggle = intval($_POST['toggle_id']);
        $action = ($_POST['toggle_action'] === 'activate') ? 1 : 0;
        $stmt_upd = $conexion->prepare("UPDATE estudios_examenes SET activo = ? WHERE id = ?");
        $stmt_upd->bind_param("ii", $action, $id_toggle);
        if ($stmt_upd->execute()) {
            $estadoAud = $action ? 'activo' : 'inactivo';
            $descAud = 'Cambio de estado de parámetro ID ' . $id_toggle . ' a ' . strtoupper($estadoAud);
            analisisRegistrarAuditoria($conexion, 'cambiar_estado_estudio', 'estudio', $id_toggle, $descAud, $estadoAud);

            $title = $action ? 'Activado' : 'Desactivado';
            $text = $action ? 'El parámetro ha sido activado correctamente.' : 'El parámetro ha sido desactivado correctamente.';
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: '" . $title . "',
                        text: '" . $text . "',
                        icon: 'success',
                        confirmButtonColor: '#3085d6'
                    }).then(() => {
                        window.location.href='?page=dashboard&section=analisis&action=estudios';
                    });
                });
            </script>";
        }
    }

    // 2. PREPARACIÓN DE DATOS PARA FILTROS (JSON para JS)
    $categorias = $conexion->query("SELECT id, nombre FROM categorias_analisis WHERE activo = 1 ORDER BY nombre ASC");
    $examenes_res = $conexion->query("SELECT id, nombre, categoria_id FROM examenes WHERE activo = 1 ORDER BY nombre ASC");
    
    $examenes_por_categoria = [];
    while ($e = $examenes_res->fetch_assoc()) {
        $examenes_por_categoria[$e['categoria_id']][] = $e;
    }

    $estudios_res = $conexion->query("SELECT * FROM estudios_examenes ORDER BY orden ASC");
    $estudios_json = [];
    while ($es = $estudios_res->fetch_assoc()) {
        $estudios_json[$es['examen_id']][] = $es;
    }

    // 3. INTERFAZ VISUAL
    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<a href="?page=dashboard&section=analisis" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '<h2><i class="fas fa-list"></i> Gestión de Estudios (Parámetros)</h2>';
    echo '<a href="?page=dashboard&section=analisis&action=estudios&act=agregar" class="btn btn-primary"><i class="fas fa-plus"></i> Nuevo Parámetro</a>';
    echo '</div>';
    if (!$usaCampoSeccion) {
        echo '<div class="alert alert-warning" style="margin-bottom:16px;"><i class="fas fa-info-circle"></i> Para agrupar parámetros por sección, agrega la columna <strong>seccion</strong> en <strong>estudios_examenes</strong>.</div>';
    }
    echo '<style>
        .btn-state-desactivar{background:#ffebee!important;color:#d32f2f!important;}
        .btn-state-desactivar:hover{background:#d32f2f!important;color:#fff!important;transform:translateY(-2px);}
        .btn-state-activar{background:#e8f5e9!important;color:#2e7d32!important;}
        .btn-state-activar:hover{background:#2e7d32!important;color:#fff!important;transform:translateY(-2px);}
    </style>';
    echo '<p class="user-tip">Selecciona categoría y examen para gestionar parámetros.</p><br>';

    // SECCIÓN DE FILTROS (Siguiendo tu lógica de espaciado)
    ?>
<div class="filter-toolbar" style="background: #fff; padding: 16px; border-radius: 12px; margin-bottom: 16px; border: 1px solid #edf2f7;">
        <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;">
            <div style="min-width:260px;flex:1">
                <label style="display:block;margin-bottom:6px;font-weight:700;">CATEGORÍA</label>
                <select id="filtro_categoria" onchange="cargarExamenesFiltro(this.value)"
                    style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">
                    <option value="">Todas</option>
                    <?php
                    $categorias->data_seek(0);
                    while($cat = $categorias->fetch_assoc()): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div style="min-width:260px;flex:1">
                <label style="display:block;margin-bottom:6px;font-weight:700;">EXAMEN</label>
                <select id="filtro_examen" onchange="filtrarTablaEstudios(this.value)"
                    style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">
                    <option value="">Todos</option>
                </select>
            </div>

            <div style="margin-top:24px;">
                <button type="button" id="limpiar_filtros_est" class="btn btn-secondary" style="height:42px;display:inline-flex;align-items:center;">Limpiar</button>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="users-table" id="tablaEstudios">
            <thead>
                <tr>
                    <th>Orden</th>
                    <th>Sección</th>
                    <th>Parámetro</th>
                    <th>Unidad</th>
                    <th>Referencia</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="tbodyEstudios">
                <tr>
                    <td colspan="7" class="no-data">Por favor, seleccione un examen para ver sus parámetros.</td>
                </tr>
            </tbody>
        </table>
    </div>
    </div>

    <form id="form-eliminar-estudio-hidden" method="POST" style="display:none;">
        <input type="hidden" name="confirm_delete_id_estudio" id="id_a_eliminar_estudio">
    </form>

    <form id="form-toggle-estudio-hidden" method="POST" style="display:none;">
        <input type="hidden" name="toggle_id" id="toggle_estudio_id">
        <input type="hidden" name="toggle_action" id="toggle_estudio_action">
    </form>

    <script>
    (function() {
        const examenesMap = <?= json_encode($examenes_por_categoria) ?>;
        const estudiosMap = <?= json_encode($estudios_json) ?>;

        window.cargarExamenesFiltro = function(categoriaId) {
            const selectEx = document.getElementById('filtro_examen');
            const tbody = document.getElementById('tbodyEstudios');
            selectEx.innerHTML = '<option value="">Todos</option>';
            tbody.innerHTML = '<tr><td colspan="7" class="no-data">Ahora seleccione el examen.</td></tr>';

            if (categoriaId && examenesMap[categoriaId]) {
                examenesMap[categoriaId].forEach(ex => {
                    const opt = document.createElement('option');
                    opt.value = ex.id;
                    opt.textContent = ex.nombre;
                    selectEx.appendChild(opt);
                });
            } else {
                tbody.innerHTML = '<tr><td colspan="7" class="no-data">Por favor, seleccione una categoría y un examen para ver sus parámetros.</td></tr>';
            }
        };

        window.filtrarTablaEstudios = function(examenId) {
            const tbody = document.getElementById('tbodyEstudios');
            tbody.innerHTML = '';

            if (examenId && estudiosMap[examenId]) {
                estudiosMap[examenId].forEach(est => {
                    const id = est.id;
                    const isActive = est.activo == 1;
                    const estado_txt = isActive ? 'Activo' : 'Inactivo';
                    const toggleBtnClass = isActive ? 'btn-state-activar' : 'btn-state-desactivar';
                    const toggleTitle = isActive ? 'Desactivar' : 'Activar';
                    const toggleIcon = isActive ? 'fa-check' : 'fa-times';
                    const seccion = est.seccion && est.seccion.trim() !== '' ? est.seccion : 'General';

                        tbody.innerHTML += `
                            <tr>
                                <td>${est.orden}</td>
                                <td>${seccion}</td>
                                <td><strong>${est.nombre}</strong></td>
                                <td>${est.unidad || '-'}</td>
                                <td>${est.rango_referencia || '-'}</td>
                                <td>${estado_txt}</td>
                                <td class="actions">
                                    <a href="?page=dashboard&section=analisis&action=estudios&act=editar&id=${id}" class="btn-action btn-edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" class="btn-action btn-delete" onclick="confirmarEliminarEstudio(${id}, '${est.nombre}')" style="border:none; cursor:pointer;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <button type="button" class="btn-action btn-toggle ${toggleBtnClass}" onclick="toggleEstudio(${id}, ${est.activo})" style="border:none; outline:none; cursor:pointer;" title="${toggleTitle}">
                                        <i class="fas ${toggleIcon}"></i>
                                    </button>
                                </td>
                            </tr>`;
                });
            } else {
                tbody.innerHTML = '<tr><td colspan="7" class="no-data">No hay parámetros para este examen.</td></tr>';
            }
        };

        window.confirmarEliminarEstudio = function(id, nombre) {
            Swal.fire({
                title: '¿Eliminar parámetro?',
                text: "Confirmas eliminar el estudio: " + nombre,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('id_a_eliminar_estudio').value = id;
                    document.getElementById('form-eliminar-estudio-hidden').submit();
                }
            });
        };

        window.toggleEstudio = function(id, activo) {
            const accion = activo == 1 ? 'desactivar' : 'activar';
            const titulo = activo == 1 ? 'Desactivar parámetro' : 'Activar parámetro';
            const confirmText = activo == 1 ? 'Sí, desactivar' : 'Sí, activar';

            Swal.fire({
                title: titulo,
                text: '¿Desea ' + accion + ' este parámetro?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#3085d6'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('toggle_estudio_id').value = id;
                    document.getElementById('toggle_estudio_action').value = (activo == 1 ? 'deactivate' : 'activate');
                    document.getElementById('form-toggle-estudio-hidden').submit();
                }
            });
        };

        document.getElementById('limpiar_filtros_est').addEventListener('click', function() {
            document.getElementById('filtro_categoria').value = '';
            document.getElementById('filtro_examen').innerHTML = '<option value="">Todos</option>';
            document.getElementById('tbodyEstudios').innerHTML = '<tr><td colspan="7" class="no-data">Por favor, seleccione una categoría y un examen para ver sus parámetros.</td></tr>';
        });
    })();
    </script>
    <?php
}



function addEstudio($conexion) {
    $usaCampoSeccion = analisisTieneCampoSeccion($conexion);
    $seccionesDisponibles = analisisOpcionesSeccion();

    // 1. CARGAR DATOS INICIALES
    $categorias = [];
    $res_cat = $conexion->query("SELECT id, nombre FROM categorias_analisis WHERE activo = 1 ORDER BY nombre");
    while ($c = $res_cat->fetch_assoc()) { $categorias[] = $c; }

    $examenes_por_categoria = [];
    $res_ex = $conexion->query("SELECT id, nombre, categoria_id FROM examenes WHERE activo = 1 ORDER BY nombre");
    while ($e = $res_ex->fetch_assoc()) {
        $examenes_por_categoria[$e['categoria_id']][] = $e;
    }

    $error_message = '';

    // 2. PROCESAR EL ENVÍO (POST)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_estudio'])) {
        $examen_id = intval($_POST['examen_id_temp'] ?? 0);
        $seccion = analisisNormalizarSeccion($_POST['seccion'] ?? '');
        $nombre = trim($_POST['nombre']);
        $unidad = trim($_POST['unidad']);
        $tipo = $_POST['tipo'];
        $rango = trim($_POST['rango_referencia']);
        $orden = intval($_POST['orden']);

        if ($examen_id > 0 && !empty($nombre)) {
            if ($usaCampoSeccion) {
                $stmt = $conexion->prepare("INSERT INTO estudios_examenes (examen_id, seccion, nombre, unidad, tipo, rango_referencia, orden, activo) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                $stmt->bind_param("isssssi", $examen_id, $seccion, $nombre, $unidad, $tipo, $rango, $orden);
            } else {
                $stmt = $conexion->prepare("INSERT INTO estudios_examenes (examen_id, nombre, unidad, tipo, rango_referencia, orden, activo) VALUES (?, ?, ?, ?, ?, ?, 1)");
                $stmt->bind_param("issssi", $examen_id, $nombre, $unidad, $tipo, $rango, $orden);
            }

            if ($stmt->execute()) {
                $estudioId = intval($stmt->insert_id);
                $nombreExamenAud = analisisObtenerNombreExamen($conexion, $examen_id);
                $descAud = 'Parámetro creado - ' . $nombre . ' | Examen: ' . ($nombreExamenAud !== '' ? $nombreExamenAud : 'N/D') . ' | Sección: ' . $seccion;
                analisisRegistrarAuditoria($conexion, 'crear_estudio', 'estudio', $estudioId, $descAud, 'activo');

                // DISPARADOR DE SWEETALERT ANTES DE REDIRIGIR
                echo "
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            title: '¡Guardado!',
                            text: 'El parámetro \"" . addslashes($nombre) . "\" se registró correctamente.',
                            icon: 'success',
                            confirmButtonColor: '#3085d6',
                            confirmButtonText: 'Excelente'
                        }).then((result) => {
                            window.location.href = '?page=dashboard&section=analisis&action=estudios';
                        });
                    });
                </script>";
            } else {
                $error_message = "Error en la base de datos: " . $conexion->error;
            }
        } else {
            $error_message = "Por favor, complete los campos obligatorios.";
        }
    }
    ?>

    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-plus-circle"></i> Nuevo Parámetro de Estudio</h2>
            <a href="?page=dashboard&section=analisis&action=estudios" class="btn btn-secondary">
                <i class="fas fa-chevron-left"></i> Volver
            </a>
        </div>

        <?php if ($error_message): ?>
            <div class="alert alert-danger" style="margin-bottom: 20px;">
                <i class="fas fa-exclamation-triangle"></i> <?= $error_message ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="user-form" id="estudioForm">
            <input type="hidden" name="guardar_estudio" value="1">
            
            <div class="form-grid">
                <div class="form-group-usuarios">
                    <label>Categoría de Análisis *</label>
                    <select id="categoria_id" name="categoria_id" required onchange="filtrarExamenes(this.value)">
                        <option value="">Seleccione Categoría...</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label>Examen Específico *</label>
                    <select id="examen_id" name="examen_id_temp" required>
                        <option value="">Primero elija una categoría</option>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label>Nombre del Parámetro *</label>
                    <input type="text" name="nombre" placeholder="Ej: Hemoglobina" required>
                </div>

                <div class="form-group-usuarios">
                    <label>Sección *</label>
                    <select name="seccion" required>
                        <?php foreach ($seccionesDisponibles as $seccionOpcion): ?>
                            <option value="<?= htmlspecialchars($seccionOpcion) ?>" <?= $seccionOpcion === 'General' ? 'selected' : '' ?>>
                                <?= htmlspecialchars($seccionOpcion) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label>Unidad de Medida</label>
                    <input type="text" name="unidad" placeholder="Ej: mg/dL, %">
                </div>

                <div class="form-group-usuarios">
                    <label>Tipo de Resultado</label>
                    <select name="tipo">
                        <option value="numérico">Numérico</option>
                        <option value="texto">Texto / Descriptivo</option>
                        <option value="boolean">Positivo / Negativo</option>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label>Rango de Referencia</label>
                    <input type="text" name="rango_referencia" placeholder="Ej: 70 - 110">
                </div>

                <div class="form-group-usuarios">
                    <label>Orden en el Reporte</label>
                    <input type="number" name="orden" value="0">
                </div>
            </div>

            <div class="form-actions" style="margin-top: 25px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Registrar Parámetro
                </button>
            </div>
        </form>
    </div>

    <script>
    (function() {
        const examenesPorCategoria = <?= json_encode($examenes_por_categoria) ?>;

        window.filtrarExamenes = function(categoriaId) {
            const selectExamen = document.getElementById('examen_id');
            selectExamen.innerHTML = '<option value="">Seleccione un examen...</option>';
            
            if (categoriaId && examenesPorCategoria[categoriaId]) {
                examenesPorCategoria[categoriaId].forEach(ex => {
                    const opt = document.createElement('option');
                    opt.value = ex.id;
                    opt.textContent = ex.nombre;
                    selectExamen.appendChild(opt);
                });
            } else {
                selectExamen.innerHTML = '<option value="">Sin exámenes disponibles</option>';
            }
        };
    })();
    </script>
    <?php
}


function editEstudio($conexion) {
    $usaCampoSeccion = analisisTieneCampoSeccion($conexion);
    $seccionesDisponibles = analisisOpcionesSeccion();

    // 1. Obtener ID y validar existencia
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    $stmt = $conexion->prepare("SELECT e.*, ex.categoria_id 
                                 FROM estudios_examenes e 
                                 INNER JOIN examenes ex ON e.examen_id = ex.id 
                                 WHERE e.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $estudio = $resultado->fetch_assoc();

    if (!$estudio) {
        echo "<div class='users-container'><div class='alert alert-danger'>Parámetro no encontrado.</div></div>";
        return;
    }

    $seccionActual = analisisNormalizarSeccion($estudio['seccion'] ?? 'General');
    if (!in_array($seccionActual, $seccionesDisponibles, true)) {
        $seccionesDisponibles[] = $seccionActual;
    }

    // 2. PROCESAR EL FORMULARIO (POST)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_estudio'])) {
        $examen_id = intval($_POST['examen_id_temp']);
        $seccion = analisisNormalizarSeccion($_POST['seccion'] ?? '');
        $nombre = trim($_POST['nombre']);
        $unidad = trim($_POST['unidad']);
        $tipo = $_POST['tipo'];
        $rango = trim($_POST['rango_referencia']);
        $orden = intval($_POST['orden']);
        $activo = intval($_POST['activo']);

        if ($usaCampoSeccion) {
            $sql = "UPDATE estudios_examenes SET examen_id=?, seccion=?, nombre=?, unidad=?, tipo=?, rango_referencia=?, orden=?, activo=? WHERE id=?";
        } else {
            $sql = "UPDATE estudios_examenes SET examen_id=?, nombre=?, unidad=?, tipo=?, rango_referencia=?, orden=?, activo=? WHERE id=?";
        }
        $update_stmt = $conexion->prepare($sql);
        if ($usaCampoSeccion) {
            $update_stmt->bind_param("isssssiii", $examen_id, $seccion, $nombre, $unidad, $tipo, $rango, $orden, $activo, $id);
        } else {
            $update_stmt->bind_param("issssiii", $examen_id, $nombre, $unidad, $tipo, $rango, $orden, $activo, $id);
        }
        
        if ($update_stmt->execute()) {
            $estadoAud = $activo ? 'activo' : 'inactivo';
            $nombreExamenAud = analisisObtenerNombreExamen($conexion, $examen_id);
            $descAud = 'Parámetro actualizado - ' . $nombre . ' | Examen: ' . ($nombreExamenAud !== '' ? $nombreExamenAud : 'N/D') . ' | Sección: ' . $seccion;
            analisisRegistrarAuditoria($conexion, 'actualizar_estudio', 'estudio', $id, $descAud, $estadoAud);

            // DISPARADOR DE SWEETALERT CON REDIRECCIÓN POSTERIOR
            echo "
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: '¡Actualizado!',
                        text: 'El parámetro \"" . addslashes($nombre) . "\" ha sido modificado con éxito.',
                        icon: 'success',
                        confirmButtonColor: '#3085d6',
                        confirmButtonText: 'Aceptar'
                    }).then((result) => {
                        window.location.href = '?page=dashboard&section=analisis&action=estudios';
                    });
                });
            </script>";
            // No ponemos exit() para que el HTML del formulario no se rompa mientras carga el JS
        }
    }

    // 3. CARGAR DATOS PARA LOS SELECTS
    $categorias = $conexion->query("SELECT id, nombre FROM categorias_analisis WHERE activo = 1 ORDER BY nombre ASC");
    $examenes_res = $conexion->query("SELECT id, nombre, categoria_id FROM examenes WHERE activo = 1 ORDER BY nombre ASC");
    
    $examenes_por_categoria = [];
    while ($e = $examenes_res->fetch_assoc()) {
        $examenes_por_categoria[$e['categoria_id']][] = $e;
    }
    ?>

    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-edit"></i> Editar Parámetro de Estudio</h2>
            <a href="?page=dashboard&section=analisis&action=estudios" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver al Listado
            </a>
        </div>

        <form method="POST" class="user-form" id="editEstudioForm">
            <input type="hidden" name="update_estudio" value="1">
            
            <div class="form-grid">
                <div class="form-group-usuarios">
                    <label>Categoría de Análisis *</label>
                    <select id="categoria_id" name="categoria_id" required onchange="filtrarExamenes(this.value)">
                        <option value="">Seleccione Categoría...</option>
                        <?php 
                        $categorias->data_seek(0);
                        while($cat = $categorias->fetch_assoc()): ?>
                            <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $estudio['categoria_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['nombre']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label>Examen Específico *</label>
                    <select id="examen_id" name="examen_id_temp" required>
                        </select>
                </div>

                <div class="form-group-usuarios">
                    <label>Nombre del Parámetro *</label>
                    <input type="text" name="nombre" value="<?= htmlspecialchars($estudio['nombre']) ?>" required>
                </div>

                <div class="form-group-usuarios">
                    <label>Sección *</label>
                    <select name="seccion" required>
                        <?php foreach ($seccionesDisponibles as $seccionOpcion): ?>
                            <option value="<?= htmlspecialchars($seccionOpcion) ?>" <?= $seccionOpcion === $seccionActual ? 'selected' : '' ?>>
                                <?= htmlspecialchars($seccionOpcion) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label>Unidad de Medida</label>
                    <input type="text" name="unidad" value="<?= htmlspecialchars($estudio['unidad']) ?>" placeholder="Ej: mg/dL">
                </div>

                <div class="form-group-usuarios">
                    <label>Tipo de Resultado</label>
                    <select name="tipo">
                        <option value="numérico" <?= $estudio['tipo'] == 'numérico' ? 'selected' : '' ?>>Numérico</option>
                        <option value="texto" <?= $estudio['tipo'] == 'texto' ? 'selected' : '' ?>>Texto / Descriptivo</option>
                        <option value="boolean" <?= $estudio['tipo'] == 'boolean' ? 'selected' : '' ?>>Positivo / Negativo</option>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label>Rango de Referencia</label>
                    <input type="text" name="rango_referencia" value="<?= htmlspecialchars($estudio['rango_referencia']) ?>">
                </div>

                <div class="form-group-usuarios">
                    <label>Orden Visual</label>
                    <input type="number" name="orden" value="<?= $estudio['orden'] ?>">
                </div>

                <div class="form-group-usuarios">
                    <label>Estado</label>
                    <select name="activo">
                        <option value="1" <?= $estudio['activo'] == 1 ? 'selected' : '' ?>>Activo</option>
                        <option value="0" <?= $estudio['activo'] == 0 ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>
            </div>

            <div class="form-actions" style="margin-top: 20px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </div>
        </form>
    </div>

    <script>
    (function() {
        // Datos inyectados desde PHP
        const examenesPorCategoria = <?= json_encode($examenes_por_categoria) ?>;
        const currentExamenId = <?= $estudio['examen_id'] ?>;

        // Función para filtrar exámenes según la categoría
        window.filtrarExamenes = function(categoriaId) {
            const selectExamen = document.getElementById('examen_id');
            selectExamen.innerHTML = '<option value="">Seleccione un examen...</option>';
            
            if (categoriaId && examenesPorCategoria[categoriaId]) {
                examenesPorCategoria[categoriaId].forEach(ex => {
                    const opt = document.createElement('option');
                    opt.value = ex.id;
                    opt.textContent = ex.nombre;
                    // Pre-seleccionar el examen actual si coincide
                    if(ex.id == currentExamenId) opt.selected = true;
                    selectExamen.appendChild(opt);
                });
            } else {
                selectExamen.innerHTML = '<option value="">Sin exámenes disponibles</option>';
            }
        };

        // Ejecutar al cargar para inicializar el select de exámenes
        document.addEventListener('DOMContentLoaded', function() {
            const catIncial = document.getElementById('categoria_id').value;
            if(catIncial) {
                filtrarExamenes(catIncial);
            }
        });
    })();
    </script>
    <?php
}