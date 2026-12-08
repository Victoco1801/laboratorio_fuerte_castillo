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
}


switch ($_GET['act'] ?? 'listar') {
    case 'agregar':
        addExamen($conexion);
        break;

    case 'editar':
        $id = intval($_GET['id'] ?? 0);
        editExamen($conexion, $id);
        break;

default:
        listExamenes($conexion);
        break;
}

function listExamenes($conexion) {
    // 1. LÓGICA DE PROCESAMIENTO (ELIMINAR)
    // Buscamos el ID que envía el formulario de SweetAlert
    if (isset($_POST['confirm_delete_id_examen'])) {
        $id_eliminar = intval($_POST['confirm_delete_id_examen']);
        $nombreExamen = '';
        $stEx = $conexion->prepare("SELECT nombre FROM examenes WHERE id = ? LIMIT 1");
        if ($stEx) {
            $stEx->bind_param('i', $id_eliminar);
            $stEx->execute();
            $rsEx = $stEx->get_result();
            if ($rsEx && $rsEx->num_rows > 0) {
                $nombreExamen = (string)$rsEx->fetch_assoc()['nombre'];
            }
            $stEx->close();
        }
        // Comprobar si existe alguna referencia en citas, resultados_detalles o estudios_examenes
        $total_refs = 0;
        $tablas_refs = [
            ['tabla' => 'citas', 'campo' => 'examen_id', 'label' => 'citas'],
            // Solo agregar si la columna existe realmente en la tabla
            // ['tabla' => 'resultados_detalles', 'campo' => 'examen_id', 'label' => 'resultados'],
            ['tabla' => 'estudios_examenes', 'campo' => 'examen_id', 'label' => 'parámetros']
        ];
        $detalles_refs = [];
        foreach ($tablas_refs as $ref) {
            // Verificar si la columna existe en la tabla antes de consultar
            $col_check = $conexion->query("SHOW COLUMNS FROM `{$ref['tabla']}` LIKE '{$ref['campo']}'");
            if ($col_check && $col_check->num_rows > 0) {
                $stmt_check = $conexion->prepare("SELECT COUNT(*) AS cnt FROM {$ref['tabla']} WHERE {$ref['campo']} = ?");
                $stmt_check->bind_param("i", $id_eliminar);
                $stmt_check->execute();
                $res_check = $stmt_check->get_result();
                $row_check = $res_check->fetch_assoc();
                $count = isset($row_check['cnt']) ? intval($row_check['cnt']) : 0;
                if ($count > 0) {
                    $detalles_refs[] = $count . ' ' . $ref['label'];
                    $total_refs += $count;
                }
                $stmt_check->close();
            }
        }

        if ($total_refs > 0) {
            $detalle_txt = implode(', ', $detalles_refs);
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire('No se puede eliminar', 'Este examen tiene datos asociados y no puede ser eliminado. Puede desactivarlo si lo desea.', 'error');
                });
            </script>";
        } else {
            $sql_delete = "DELETE FROM examenes WHERE id = ?";
            $stmt_del = $conexion->prepare($sql_delete);
            $stmt_del->bind_param("i", $id_eliminar);

            if ($stmt_del->execute()) {
                $descAud = 'Examen eliminado - ' . ($nombreExamen !== '' ? $nombreExamen : ('ID ' . $id_eliminar));
                analisisRegistrarAuditoria($conexion, 'eliminar_examen', 'examen', $id_eliminar, $descAud, 'eliminado');

                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            title: '¡Eliminado!',
                            text: 'El examen ha sido borrado con éxito.',
                            icon: 'success',
                            confirmButtonText: 'Aceptar'
                        }).then(() => {
                            window.location.href='?page=dashboard&section=analisis&action=examenes';
                        });
                    });
                </script>";
            } else {
                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire('Error', 'No se pudo eliminar el examen: " . addslashes($conexion->error) . "', 'error');
                    });
                </script>";
            }
        }
    }

    // 1.b Manejar activación/desactivación vía formulario oculto (toggle)
    if (isset($_POST['toggle_id_ex']) && isset($_POST['toggle_action_ex'])) {
        $id_toggle = intval($_POST['toggle_id_ex']);
        $action = ($_POST['toggle_action_ex'] === 'activate') ? 1 : 0;
        $stmt_upd = $conexion->prepare("UPDATE examenes SET activo = ? WHERE id = ?");
        $stmt_upd->bind_param("ii", $action, $id_toggle);
        if ($stmt_upd->execute()) {
            $estadoAud = $action ? 'activo' : 'inactivo';
            $descAud = 'Cambio de estado de examen ID ' . $id_toggle . ' a ' . strtoupper($estadoAud);
            analisisRegistrarAuditoria($conexion, 'cambiar_estado_examen', 'examen', $id_toggle, $descAud, $estadoAud);

            $title = $action ? 'Activado' : 'Desactivado';
            $text = $action ? 'El examen ha sido activado correctamente.' : 'El examen ha sido desactivado correctamente.';
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: '" . $title . "',
                        text: '" . $text . "',
                        icon: 'success',
                        confirmButtonText: 'Aceptar'
                    }).then(() => { window.location.href='?page=dashboard&section=analisis&action=examenes'; });
                });
            </script>";
        }
    }

        // 2. CONSULTA PARA LISTAR (sin paginación backend, será frontend)
        $sql = "SELECT e.id, e.codigo, e.nombre, e.activo, e.categoria_id, c.nombre AS categoria_nombre 
            FROM examenes e 
            LEFT JOIN categorias_analisis c ON e.categoria_id = c.id 
            ORDER BY e.nombre ASC";
        $resultado = $conexion->query($sql);

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<a href="?page=dashboard&section=analisis" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '<h2><i class="fas fa-microscope"></i> Gestión de Exámenes</h2>';
    echo '<a href="?page=dashboard&section=analisis&action=examenes&act=agregar" class="btn btn-primary"><i class="fas fa-plus"></i> Nuevo Examen</a>';
    echo '</div>';
    echo '<style>
        .btn-state-desactivar{background:#ffebee!important;color:#d32f2f!important;}
        .btn-state-desactivar:hover{background:#d32f2f!important;color:#fff!important;transform:translateY(-2px);}
        .btn-state-activar{background:#e8f5e9!important;color:#2e7d32!important;}
        .btn-state-activar:hover{background:#2e7d32!important;color:#fff!important;transform:translateY(-2px);}
    </style>';
    echo '<p class="user-tip">Administra exámenes, códigos y categorías.</p><br>';
    // Filtros y buscador (estilo similar a listMuestra)
    // Obtener categorías para el filtro
    $categorias_filtro = $conexion->query("SELECT id, nombre FROM categorias_analisis WHERE activo = 1 ORDER BY nombre ASC");
    echo '<div class="filter-toolbar" style="background: #fff; padding: 16px; border-radius: 12px; margin-bottom: 16px; border: 1px solid #edf2f7;">';
    echo '<div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;">';

    echo '<div style="min-width:260px;flex:1">';
    echo '<label style="display:block;margin-bottom:6px;font-weight:700;">BUSCAR EXAMEN</label>';
    echo '<input type="text" id="buscador_examen" placeholder="Ej: Hematología completa" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">';
    echo '</div>';

    echo '<div style="min-width:220px;">';
    echo '<label style="display:block;margin-bottom:6px;font-weight:700;">CATEGORÍA</label>';
    echo '<select id="filtro_categoria_ex" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">';
    echo '<option value="">Todas las categorías</option>';
    if ($categorias_filtro && $categorias_filtro->num_rows > 0) {
        $categorias_filtro->data_seek(0);
        while($cat = $categorias_filtro->fetch_assoc()) {
            echo '<option value="'.$cat['id'].'">'.htmlspecialchars($cat['nombre']).'</option>';
        }
    }
    echo '</select>';
    echo '</div>';

    echo '<div style="margin-top:24px;">';
    echo '<button type="button" id="limpiar_filtros_ex" class="btn btn-secondary" style="height:42px;display:inline-flex;align-items:center;">Limpiar</button>';
    echo '</button>';
    echo '</div>';
    echo '</div>';
    echo '</div>';

    echo '<div class="table-responsive">';
    echo '<table class="users-table" id="tablaExamenes">';
    echo '<thead><tr><th>Código</th><th>Examen</th><th>Categoría</th><th>Estado</th><th>Acciones</th></tr></thead><tbody id="tbodyExamenes">';
    $examenes_js = [];
    if ($resultado && $resultado->num_rows > 0) {
        while ($ex = $resultado->fetch_assoc()) {
            $id = $ex['id'];
            $isActive = $ex['activo'] ? 1 : 0;
            $estado_txt = $isActive ? 'Activo' : 'Inactivo';
            $btnClass = $isActive ? 'btn-state-activar' : 'btn-state-desactivar';
            $btnIcon = $isActive ? 'fa-check' : 'fa-times';
            $btnTitle = $isActive ? 'Desactivar' : 'Activar';
            // Guardar para JS
            $examenes_js[] = [
                'id' => $id,
                'codigo' => $ex['codigo'] ?? '-',
                'nombre' => $ex['nombre'],
                'categoria_id' => isset($ex['categoria_id']) ? (int)$ex['categoria_id'] : 0,
                'categoria' => $ex['categoria_nombre'] ?? 'S/C',
                'activo' => $isActive,
                'estado_txt' => $estado_txt,
                'btnClass' => $btnClass,
                'btnIcon' => $btnIcon,
                'btnTitle' => $btnTitle
            ];
            // Render inicial (se sobreescribirá por JS)
            echo "<tr>
                    <td>" . htmlspecialchars($ex['codigo'] ?? '-') . "</td>
                    <td><strong>" . htmlspecialchars($ex['nombre']) . "</strong></td>
                    <td>" . htmlspecialchars($ex['categoria_nombre'] ?? 'S/C') . "</td>
                    <td>{$estado_txt}</td>
                    <td class='actions'>
                        <a href='?page=dashboard&section=analisis&action=examenes&act=editar&id={$id}' class='btn-action btn-edit'><i class='fas fa-edit'></i></a>
                        <button type='button' class='btn-action btn-delete btn-delete-examen' 
                                data-id='{$id}' 
                                data-nombre='".htmlspecialchars($ex['nombre'])."' 
                                style='border:none; outline:none;  cursor:pointer;'>
                            <i class='fas fa-trash'></i>
                        </button>
                        <button type='button' class='btn-action btn-toggle-ex {$btnClass}' data-id='{$id}' data-activo='{$isActive}' style='border:none; outline:none;' title='{$btnTitle}'>
                            <i class='fas {$btnIcon}'></i>
                        </button>
                    </td>
                  </tr>";
        }
    } else {
        echo '<tr><td colspan="5" class="no-data">No hay exámenes registrados</td></tr>';
    }
    echo '</tbody></table>';
    echo '</div>';
    // Contenedor para paginación centrado
    echo '<div id="paginacion-examenes" class="pagination-container" style="display:flex;justify-content:center;margin:20px 0;"></div>';

    // 3. FORMULARIO OCULTO Y SCRIPT JS
    ?>
    <form id="form-eliminar-examen-hidden" method="POST" style="display:none;">
        <input type="hidden" name="confirm_delete_id_examen" id="id_a_eliminar_input">
    </form>

    <form id="form-toggle-examen" method="POST" style="display:none;">
        <input type="hidden" name="toggle_id_ex" id="toggle_id_ex">
        <input type="hidden" name="toggle_action_ex" id="toggle_action_ex">
    </form>

    <script>
    // --- PAGINACIÓN, FILTRO Y BUSCADOR DE EXÁMENES (FRONTEND) ---
    const EXAMENES = <?php echo json_encode($examenes_js); ?>;
    const POR_PAGINA = 5;
    let paginaActual = 1;

    function renderTablaExamenes() {
        const filtroCat = document.getElementById('filtro_categoria_ex').value;
        const busqueda = document.getElementById('buscador_examen').value.trim().toLowerCase();
        // Filtrar
        let filtrados = EXAMENES.filter(ex => {
            let coincideCat = true;
            if (filtroCat) {
                coincideCat = String(ex.categoria_id) === String(filtroCat);
            }
            let coincideBusqueda = true;
            if (busqueda) {
                coincideBusqueda = ex.nombre.toLowerCase().includes(busqueda);
            }
            return coincideCat && coincideBusqueda;
        });
        // Paginación
        const totalPaginas = Math.max(1, Math.ceil(filtrados.length / POR_PAGINA));
        if (paginaActual > totalPaginas) paginaActual = totalPaginas;
        const inicio = (paginaActual - 1) * POR_PAGINA;
        const fin = inicio + POR_PAGINA;
        const paginaDatos = filtrados.slice(inicio, fin);

        // Render tabla
        const tbody = document.getElementById('tbodyExamenes');
        tbody.innerHTML = '';
        if (paginaDatos.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="no-data">No hay exámenes registrados</td></tr>';
        } else {
            paginaDatos.forEach(ex => {
                tbody.innerHTML += `
                <tr>
                    <td>${ex.codigo ? ex.codigo : '-'}</td>
                    <td><strong>${ex.nombre}</strong></td>
                    <td>${ex.categoria}</td>
                    <td>${ex.estado_txt}</td>
                    <td class='actions'>
                        <a href='?page=dashboard&section=analisis&action=examenes&act=editar&id=${ex.id}' class='btn-action btn-edit'><i class='fas fa-edit'></i></a>
                        <button type='button' class='btn-action btn-delete btn-delete-examen' data-id='${ex.id}' data-nombre='${ex.nombre.replace(/'/g, "&#39;")}' style='border:none; outline:none; cursor:pointer;'>
                            <i class='fas fa-trash'></i>
                        </button>
                        <button type='button' class='btn-action btn-toggle-ex ${ex.btnClass}' data-id='${ex.id}' data-activo='${ex.activo}' style='border:none; outline:none;' title='${ex.btnTitle}'>
                            <i class='fas ${ex.btnIcon}'></i>
                        </button>
                    </td>
                </tr>
                `;
            });
        }
        renderPaginacion(totalPaginas);
        attachActionHandlers();
    }

    function renderPaginacion(totalPaginas) {
        const pagCont = document.getElementById('paginacion-examenes');
        if (totalPaginas <= 1) {
            pagCont.innerHTML = '';
            return;
        }
        let html = '<nav class="pagination-nav ">';
        // Botón anterior
        if (paginaActual > 1) {
            html += `<a class="pagination-btn" href="#" onclick="cambiarPagina(${paginaActual-1});return false;">&laquo; Anterior</a>`;
        } else {
            html += '<span class="pagination-btn disabled">&laquo; Anterior</span>';
        }
        // Números de página
        const rango = 2;
        const inicio = Math.max(1, paginaActual - rango);
        const fin = Math.min(totalPaginas, paginaActual + rango);
        for (let i = inicio; i <= fin; i++) {
            if (i === paginaActual) {
                html += `<span class="pagination-btn current">${i}</span>`;
            } else {
                html += `<a class="pagination-btn" href="#" onclick="cambiarPagina(${i});return false;">${i}</a>`;
            }
        }
        // Botón siguiente
        if (paginaActual < totalPaginas) {
            html += `<a class="pagination-btn" href="#" onclick="cambiarPagina(${paginaActual+1});return false;">Siguiente &raquo;</a>`;
        } else {
            html += '<span class="pagination-btn disabled">Siguiente &raquo;</span>';
        }
        html += '</nav>';
        pagCont.innerHTML = html;
    }

    window.cambiarPagina = function(num) {
        paginaActual = num;
        renderTablaExamenes();
        window.scrollTo({top: 0, behavior: 'smooth'});
    }

    function attachActionHandlers() {
        // Eliminar
        document.querySelectorAll('.btn-delete-examen').forEach(boton => {
            boton.addEventListener('click', function() {
                const examenId = this.getAttribute('data-id');
                const examenNombre = this.getAttribute('data-nombre');
                Swal.fire({
                    title: '¿Estás seguro?',
                    text: "Eliminarás el examen: " + examenNombre,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('id_a_eliminar_input').value = examenId;
                        document.getElementById('form-eliminar-examen-hidden').submit();
                    }
                });
            });
        });
        // Activar/desactivar
        document.querySelectorAll('.btn-toggle-ex').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const activo = this.getAttribute('data-activo');
                const isActive = parseInt(activo) === 1;
                const title = isActive ? 'Desactivar examen' : 'Activar examen';
                const confirmText = isActive ? 'Sí, desactivar' : 'Sí, activar';
                Swal.fire({
                    title: title,
                    text: '¿Desea ' + (isActive ? 'desactivar' : 'activar') + ' este examen?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: confirmText,
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#3085d6'
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('toggle_id_ex').value = id;
                        document.getElementById('toggle_action_ex').value = isActive ? 'deactivate' : 'activate';
                        document.getElementById('form-toggle-examen').submit();
                    }
                });
            });
        });
    }

    document.getElementById('filtro_categoria_ex').addEventListener('change', function() {
        paginaActual = 1;
        renderTablaExamenes();
    });
    document.getElementById('buscador_examen').addEventListener('input', function() {
        paginaActual = 1;
        renderTablaExamenes();
    });
    document.getElementById('limpiar_filtros_ex').addEventListener('click', function() {
        document.getElementById('filtro_categoria_ex').value = '';
        document.getElementById('buscador_examen').value = '';
        paginaActual = 1;
        renderTablaExamenes();
    });
    // Ejecutar al cargar para aplicar filtro inicial y paginación
    window.addEventListener('DOMContentLoaded', function() {
        renderTablaExamenes();
    });
    </script>
    <?php
}

function addExamen($conexion) {
    $error_msg = null;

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

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = trim($_POST['nombre']);
        $categoria_id = intval($_POST['categoria_id']);
        $descripcion = trim($_POST['descripcion']);
        $activo = isset($_POST['activo']) ? intval($_POST['activo']) : 1;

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

        // Generar código automático si la categoría está en el mapeo
        $codigo = '';
        if (isset($categoria_codigos[$cat_nombre])) {
            $prefijo = $categoria_codigos[$cat_nombre]['prefijo'];
            // Buscar el último código registrado para esa categoría
            $sql_last = "SELECT codigo FROM examenes WHERE codigo LIKE CONCAT(?, '%') ORDER BY id DESC LIMIT 1";
            $stmt_last = $conexion->prepare($sql_last);
            $stmt_last->bind_param("s", $prefijo);
            $stmt_last->execute();
            $res_last = $stmt_last->get_result();
            $secuencia = $categoria_codigos[$cat_nombre]['inicio'];
            if ($row_last = $res_last->fetch_assoc()) {
                // Extraer número secuencia
                if (preg_match('/^' . $prefijo . '(\d{3})$/', $row_last['codigo'], $m)) {
                    $secuencia = intval($m[1]) + 1;
                }
            }
            $stmt_last->close();
            $codigo = $prefijo . str_pad($secuencia, 3, '0', STR_PAD_LEFT);
        } else {
            $codigo = '';
        }

        if (!$nombre || !$categoria_id) {
            $error_msg = "El nombre y la categoría son campos obligatorios.";
        } else {
            $stmt = $conexion->prepare("INSERT INTO examenes (categoria_id, nombre, codigo, descripcion, activo) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("isssi", $categoria_id, $nombre, $codigo, $descripcion, $activo);
            
            if ($stmt->execute()) {
                $examenId = intval($stmt->insert_id);
                $estadoAud = $activo ? 'activo' : 'inactivo';
                $descAud = 'Examen creado - ' . $nombre . ($codigo !== '' ? (' (' . $codigo . ')') : '');
                analisisRegistrarAuditoria($conexion, 'crear_examen', 'examen', $examenId, $descAud, $estadoAud);

                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire('¡Creado!', 'El examen se registró correctamente.', 'success').then(() => {
                            window.location.href='?page=dashboard&section=analisis&action=examenes';
                        });
                    });
                </script>";
            } else {
                $error_msg = "Error: " . $conexion->error;
            }
        }
    }

    $categorias = $conexion->query("SELECT id, nombre FROM categorias_analisis WHERE activo = 1 ORDER BY nombre ASC");
    ?>

    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-plus-circle"></i> Agregar Nuevo Examen</h2>
            <a href="?page=dashboard&section=analisis&action=examenes" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <?php if ($error_msg): ?>
            <div class='alert alert-error'><?= $error_msg ?></div>
        <?php endif; ?>

        <form method="POST" class="user-form">
            <div class="form-grid">
                <!-- <div class="form-group-usuarios">
                    <label for="codigo">Código Interno:</label>
                    <input type="text" id="codigo" name="codigo" placeholder="Se genera automáticamente" readonly style="background:#f1f1f1;">
                </div> -->

                <div class="form-group-usuarios">
                    <label for="nombre">Nombre del Examen:</label>
                    <input type="text" id="nombre" name="nombre" required>
                </div>

                <div class="form-group-usuarios">
                    <label for="categoria_id">Categoría:</label>
                    <select id="categoria_id" name="categoria_id" required>
                        <option value="">Seleccionar Categoría</option>
                        <?php while($c = $categorias->fetch_assoc()): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="activo">Estado:</label>
                    <select id="activo" name="activo">
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <div class="form-group-usuarios" style="grid-column: span 2;">
                    <label for="descripcion">Descripción:</label>
                    <textarea id="descripcion" name="descripcion" rows="4" style="width:100%; border-radius:8px; border:1px solid #ddd; padding:10px;"></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Examen</button>
                <a href="?page=dashboard&section=analisis&action=examenes" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
    <?php
}

function renderDeleteScript($btnClass, $inputId, $formId) {
    ?>
    <form id="<?= $formId ?>" method="POST" style="display:none;">
        <input type="hidden" name="<?= $inputId ?>" id="<?= $inputId ?>">
    </form>

    <script>
    document.querySelectorAll('.<?= $btnClass ?>').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const nombre = this.dataset.nombre;

            Swal.fire({
                title: '¿Eliminar examen?',
                text: "Estas por eliminar: " + nombre,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e74c3c',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('<?= $inputId ?>').value = id;
                    document.getElementById('<?= $formId ?>').submit();
                }
            });
        });
    });
    </script>
    <?php
}

function editExamen($conexion, $id) {
    // 1. Obtener los datos actuales del examen
    $stmt = $conexion->prepare("SELECT * FROM examenes WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $examen = $stmt->get_result()->fetch_assoc();

    if (!$examen) {
        echo "<script>window.location.href='?page=dashboard&section=analisis&action=examenes';</script>";
        exit;
    }

    // 2. Procesar el formulario de actualización
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = trim($_POST['nombre'] ?? '');
        $categoria_id = intval($_POST['categoria_id'] ?? 0);
        $codigo = trim($_POST['codigo'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $activo = isset($_POST['activo']) ? intval($_POST['activo']) : 0;

        if (!$nombre || !$categoria_id) {
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire('Atención', 'El nombre y la categoría son obligatorios.', 'warning');
                });
            </script>";
        } else {
            $sql_update = "UPDATE examenes SET categoria_id=?, nombre=?, codigo=?, descripcion=?, activo=? WHERE id=?";
            $stmt_upd = $conexion->prepare($sql_update);
            $stmt_upd->bind_param("isssii", $categoria_id, $nombre, $codigo, $descripcion, $activo, $id);

            if ($stmt_upd->execute()) {
                $estadoAud = $activo ? 'activo' : 'inactivo';
                $descAud = 'Examen actualizado - ' . $nombre . ($codigo !== '' ? (' (' . $codigo . ')') : '');
                analisisRegistrarAuditoria($conexion, 'actualizar_examen', 'examen', $id, $descAud, $estadoAud);

                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            title: '¡Actualizado!',
                            text: 'El examen se actualizó correctamente.',
                            icon: 'success',
                            confirmButtonText: 'Aceptar'
                        }).then(() => {
                            window.location.href='?page=dashboard&section=analisis&action=examenes';
                        });
                    });
                </script>";
            } else {
                echo "<script>Swal.fire('Error', 'No se pudo actualizar: " . addslashes($stmt_upd->error) . "', 'error');</script>";
            }
        }
    }

    // Obtener categorías para el select (solo las activas)
    $categorias = $conexion->query("SELECT id, nombre FROM categorias_analisis WHERE activo = 1 ORDER BY nombre ASC");
    ?>

    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-edit"></i> Editar Examen</h2>
            <a href="?page=dashboard&section=analisis&action=examenes" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <form method="POST" class="user-form">
            <div class="form-grid">
                
                <div class="form-group-usuarios">
                    <label for="codigo">Código Interno:</label>
                    <input type="text" id="codigo" name="codigo" value="<?= htmlspecialchars($examen['codigo'] ?? '') ?>">
                </div>

                <div class="form-group-usuarios">
                    <label for="nombre">Nombre del Examen:</label>
                    <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($examen['nombre']) ?>" required>
                </div>

                <div class="form-group-usuarios">
                    <label for="categoria_id">Categoría:</label>
                    <select id="categoria_id" name="categoria_id" required>
                        <option value="">Seleccionar Categoría</option>
                        <?php while($c = $categorias->fetch_assoc()): ?>
                            <option value="<?= $c['id'] ?>" <?= ($c['id'] == $examen['categoria_id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nombre']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="activo">Estado:</label>
                    <select id="activo" name="activo">
                        <option value="1" <?= ($examen['activo'] == 1) ? 'selected' : '' ?>>Activo</option>
                        <option value="0" <?= ($examen['activo'] == 0) ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>

                <div class="form-group-usuarios" style="grid-column: span 2;">
                    <label for="descripcion">Descripción / Notas:</label>
                    <textarea id="descripcion" name="descripcion" rows="4" style="width:100%; border-radius:8px; border:1px solid #ddd; padding:10px;"><?= htmlspecialchars($examen['descripcion'] ?? '') ?></textarea>
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Actualizar Examen</button>
                <a href="?page=dashboard&section=analisis&action=examenes" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
    <?php
}