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
        addCategoria($conexion);
        break;

    case 'editar':
        // Aquí iría la función para editar categoría (no implementada en este snippet)
        editCategoria($conexion, intval($_GET['id'] ?? 0));
        break;

default:
        mostrarCategoriasAnalisis($conexion);
        break;
}

function mostrarCategoriasAnalisis($conexion) {
    // 1. Procesar la eliminación si viene por POST (después de confirmar en SweetAlert)
    if (isset($_POST['confirm_delete_id'])) {
        $id_eliminar = intval($_POST['confirm_delete_id']);
        $nombreCategoria = '';
        $stCat = $conexion->prepare("SELECT nombre FROM categorias_analisis WHERE id = ? LIMIT 1");
        if ($stCat) {
            $stCat->bind_param('i', $id_eliminar);
            $stCat->execute();
            $rsCat = $stCat->get_result();
            if ($rsCat && $rsCat->num_rows > 0) {
                $nombreCategoria = (string)$rsCat->fetch_assoc()['nombre'];
            }
            $stCat->close();
        }
        
        // Opcional: Verificar si tiene exámenes asociados antes de borrar
        $check = $conexion->query("SELECT id FROM examenes WHERE categoria_id = $id_eliminar LIMIT 1");
        
        if ($check->num_rows > 0) {
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire('No se puede eliminar', 'Esta categoría tiene exámenes asociados.', 'error');
                });
            </script>";
        } else {
            if ($conexion->query("DELETE FROM categorias_analisis WHERE id = $id_eliminar")) {
                $descAud = 'Categoría eliminada - ' . ($nombreCategoria !== '' ? $nombreCategoria : ('ID ' . $id_eliminar));
                analisisRegistrarAuditoria($conexion, 'eliminar_categoria', 'categoria_analisis', $id_eliminar, $descAud, 'eliminada');

                echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire('¡Eliminado!', 'La categoría ha sido borrada.', 'success').then(() => {
                            window.location.href='?page=dashboard&section=analisis&action=categorias';
                        });
                    });
                </script>";
            }
        }
    }

    // 1.b Manejar activación/desactivación vía formulario oculto (toggle)
    if (isset($_POST['toggle_id_cat']) && isset($_POST['toggle_action_cat'])) {
        $id_toggle = intval($_POST['toggle_id_cat']);
        $action = ($_POST['toggle_action_cat'] === 'activate') ? 1 : 0;
        $stmt_upd = $conexion->prepare("UPDATE categorias_analisis SET activo = ? WHERE id = ?");
        $stmt_upd->bind_param("ii", $action, $id_toggle);
        if ($stmt_upd->execute()) {
            $estadoAud = $action ? 'activa' : 'inactiva';
            $descAud = 'Cambio de estado de categoría ID ' . $id_toggle . ' a ' . strtoupper($estadoAud);
            analisisRegistrarAuditoria($conexion, 'cambiar_estado_categoria', 'categoria_analisis', $id_toggle, $descAud, $estadoAud);

            $title = $action ? 'Activada' : 'Desactivada';
            $text = $action ? 'La categoría ha sido activada correctamente.' : 'La categoría ha sido desactivada correctamente.';
            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: '" . $title . "',
                        text: '" . $text . "',
                        icon: 'success'
                    }).then(() => { window.location.href='?page=dashboard&section=analisis&action=categorias'; });
                });
            </script>";
        }
    }

    $sql = "SELECT * FROM categorias_analisis ORDER BY nombre ASC";
    $resultado = $conexion->query($sql);

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<a href="?page=dashboard&section=analisis" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '<h2><i class="fas fa-folder-open"></i> Gestión de Categorías</h2>';
    echo '<a href="?page=dashboard&section=analisis&action=categorias&act=agregar" class="btn btn-primary"><i class="fas fa-plus"></i> Agregar Categoría</a>';
    echo '</div>';
    echo '<style>
        .btn-state-desactivar{background:#ffebee!important;color:#d32f2f!important;}
        .btn-state-desactivar:hover{background:#d32f2f!important;color:#fff!important;transform:translateY(-2px);}
        .btn-state-activar{background:#e8f5e9!important;color:#2e7d32!important;}
        .btn-state-activar:hover{background:#2e7d32!important;color:#fff!important;transform:translateY(-2px);}
    </style>';
    echo '<p class="user-tip">Administra las categorías de exámenes.</p><br>';

    echo '<div class="table-responsive">';
    echo '<table class="users-table" id="tablaCategorias">';
    echo '<thead><tr><th>Nombre</th><th>Descripción</th><th>Estado</th><th>Acciones</th></tr></thead><tbody id="tbodyCategorias">';
    $categorias_js = [];
    if ($resultado->num_rows > 0) {
        while ($cat = $resultado->fetch_assoc()) {
            $id = $cat['id'];
            $isActive = $cat['activo'] ? 1 : 0;
            $estado_txt = $isActive ? 'Activo' : 'Inactivo';
            $btnClass = $isActive ? 'btn-state-activar' : 'btn-state-desactivar';
            $btnIcon = $isActive ? 'fa-check' : 'fa-times';
            $btnTitle = $isActive ? 'Desactivar' : 'Activar';
            $categorias_js[] = [
                'id' => $id,
                'nombre' => $cat['nombre'],
                'descripcion' => $cat['descripcion'],
                'activo' => $isActive,
                'estado_txt' => $estado_txt,
                'btnClass' => $btnClass,
                'btnIcon' => $btnIcon,
                'btnTitle' => $btnTitle
            ];
            // Render inicial (se sobreescribirá por JS)
            echo "<tr>
                    <td><strong>".htmlspecialchars($cat['nombre'])."</strong></td>
                    <td>".htmlspecialchars($cat['descripcion'])."</td>
                    <td>{$estado_txt}</td>
                    <td class='actions'>
                        <a href='?page=dashboard&section=analisis&action=categorias&act=editar&id={$id}' class='btn-action btn-edit' title='Editar'><i class='fas fa-edit'></i></a>
                        <button type='button' class='btn-action btn-delete btn-delete-cat' 
                            data-id='{$id}' 
                            data-nombre='".htmlspecialchars($cat['nombre'])."' 
                            style='border: none; outline: none;' 
                            title='Eliminar'>
                            <i class='fas fa-trash'></i>
                        </button>
                        <button type='button' class='btn-action btn-toggle-cat {$btnClass}' data-id='{$id}' data-activo='{$isActive}' style='border:none; outline:none;' title='{$btnTitle}'>
                            <i class='fas {$btnIcon}'></i>
                        </button>
                    </td>
                  </tr>";
        }
    } else {
        echo '<tr><td colspan="4" class="no-data">No hay categorías</td></tr>';
    }
    echo '</tbody></table>';
    echo '</div>';
    // Contenedor para paginación
    echo '<div id="paginacion-categorias" class="pagination-container" style="display:flex;justify-content:center;margin:20px 0;"></div>';

    // Formulario oculto para procesar la eliminación
    echo '
    <form id="form-delete-categoria" method="POST" style="display:none;">
        <input type="hidden" name="confirm_delete_id" id="confirm_delete_id">
    </form>';

    // Formulario oculto para toggle
    echo '
    <form id="form-toggle-categoria" method="POST" style="display:none;">
        <input type="hidden" name="toggle_id_cat" id="toggle_id_cat">
        <input type="hidden" name="toggle_action_cat" id="toggle_action_cat">
    </form>';

    // SCRIPT PARA EL SWEETALERT DE CONFIRMACIÓN Y PAGINACIÓN
    ?>
    <script>
    // --- PAGINACIÓN DE CATEGORÍAS (FRONTEND) ---
    const CATEGORIAS = <?php echo json_encode($categorias_js); ?>;
    const POR_PAGINA = 10;
    let paginaActual = 1;

    function renderTablaCategorias() {
        // Paginación
        const totalPaginas = Math.max(1, Math.ceil(CATEGORIAS.length / POR_PAGINA));
        if (paginaActual > totalPaginas) paginaActual = totalPaginas;
        const inicio = (paginaActual - 1) * POR_PAGINA;
        const fin = inicio + POR_PAGINA;
        const paginaDatos = CATEGORIAS.slice(inicio, fin);

        // Render tabla
        const tbody = document.getElementById('tbodyCategorias');
        tbody.innerHTML = '';
        if (paginaDatos.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="no-data">No hay categorías</td></tr>';
        } else {
            paginaDatos.forEach(cat => {
                tbody.innerHTML += `
                <tr>
                    <td><strong>${cat.nombre}</strong></td>
                    <td>${cat.descripcion}</td>
                    <td>${cat.estado_txt}</td>
                    <td class='actions'>
                        <a href='?page=dashboard&section=analisis&action=categorias&act=editar&id=${cat.id}' class='btn-action btn-edit' title='Editar'><i class='fas fa-edit'></i></a>
                        <button type='button' class='btn-action btn-delete btn-delete-cat' data-id='${cat.id}' data-nombre='${cat.nombre.replace(/'/g, "&#39;")}' style='border: none; outline: none;' title='Eliminar'>
                            <i class='fas fa-trash'></i>
                        </button>
                        <button type='button' class='btn-action btn-toggle-cat ${cat.btnClass}' data-id='${cat.id}' data-activo='${cat.activo}' style='border:none; outline:none;' title='${cat.btnTitle}'>
                            <i class='fas ${cat.btnIcon}'></i>
                        </button>
                    </td>
                </tr>
                `;
            });
        }
        renderPaginacionCategorias(totalPaginas);
        attachActionHandlersCategorias();
    }

    function renderPaginacionCategorias(totalPaginas) {
        const pagCont = document.getElementById('paginacion-categorias');
        if (totalPaginas <= 1) {
            pagCont.innerHTML = '';
            return;
        }
        let html = '<nav class="pagination-nav">';
        // Botón anterior
        if (paginaActual > 1) {
            html += `<a class="pagination-btn" href="#" onclick="cambiarPaginaCat(${paginaActual-1});return false;">&laquo; Anterior</a>`;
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
                html += `<a class="pagination-btn" href="#" onclick="cambiarPaginaCat(${i});return false;">${i}</a>`;
            }
        }
        // Botón siguiente
        if (paginaActual < totalPaginas) {
            html += `<a class="pagination-btn" href="#" onclick="cambiarPaginaCat(${paginaActual+1});return false;">Siguiente &raquo;</a>`;
        } else {
            html += '<span class="pagination-btn disabled">Siguiente &raquo;</span>';
        }
        html += '</nav>';
        pagCont.innerHTML = html;
    }

    window.cambiarPaginaCat = function(num) {
        paginaActual = num;
        renderTablaCategorias();
        window.scrollTo({top: 0, behavior: 'smooth'});
    }

    function attachActionHandlersCategorias() {
        // Eliminar
        document.querySelectorAll('.btn-delete-cat').forEach(button => {
            button.addEventListener('click', function() {
                const catId = this.getAttribute('data-id');
                const catNombre = this.getAttribute('data-nombre');
                Swal.fire({
                    title: '¿Estás seguro?',
                    text: "Vas a eliminar la categoría: " + catNombre,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('confirm_delete_id').value = catId;
                        document.getElementById('form-delete-categoria').submit();
                    }
                });
            });
        });
        // Activar/desactivar
        document.querySelectorAll('.btn-toggle-cat').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const activo = this.getAttribute('data-activo');
                const isActive = parseInt(activo) === 1;
                const title = isActive ? 'Desactivar categoría' : 'Activar categoría';
                const confirmText = isActive ? 'Sí, desactivar' : 'Sí, activar';
                Swal.fire({
                    title: title,
                    text: '¿Desea ' + (isActive ? 'desactivar' : 'activar') + ' esta categoría?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: confirmText,
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#3085d6'
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('toggle_id_cat').value = id;
                        document.getElementById('toggle_action_cat').value = isActive ? 'deactivate' : 'activate';
                        document.getElementById('form-toggle-categoria').submit();
                    }
                });
            });
        });
    }

    // Ejecutar al cargar para aplicar paginación
    window.addEventListener('DOMContentLoaded', function() {
        renderTablaCategorias();
    });
    </script>
    <?php
}

function addCategoria($conexion) {
    $success_notice = null;
    $error_msg = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $activo = isset($_POST['activo']) ? 1 : 0;

        if (!$nombre) {
            $error_msg = "El nombre de la categoría es obligatorio.";
        } else {
            $sql = "INSERT INTO categorias_analisis (nombre, descripcion, activo) VALUES (?, ?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("ssi", $nombre, $descripcion, $activo);

            if ($stmt->execute()) {
                $catId = intval($stmt->insert_id);
                $estadoAud = $activo ? 'activa' : 'inactiva';
                $descAud = 'Categoría creada - ' . $nombre;
                analisisRegistrarAuditoria($conexion, 'crear_categoria', 'categoria_analisis', $catId, $descAud, $estadoAud);

                $success_notice = [
                    'title' => '¡Categoría agregada!',
                    'text'  => 'La categoría se registró correctamente.',
                    'redirect' => '?page=dashboard&section=analisis&action=categorias'
                ];
            } else {
                $error_msg = "Error al agregar: " . htmlspecialchars($stmt->error);
            }
        }
    }
    ?>

    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-folder-plus"></i> Agregar Categoría</h2>
            <a href="?page=dashboard&section=analisis&action=categorias" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> <?= $error_msg ?></div>
        <?php endif; ?>

        <form method="POST" class="user-form">
            <div class="form-grid">
                <div class="form-group-usuarios">
                    <label for="nombre">Nombre de Categoría:</label>
                    <input type="text" id="nombre" name="nombre" placeholder="Ej: Hematología" required>
                </div>

                <div class="form-group-usuarios">
                    <label for="activo">Estado:</label>
                    <select id="activo" name="activo">
                        <option value="1">Activa</option>
                        <option value="0">Inactiva</option>
                    </select>
                </div>

                <div class="form-group-usuarios" style="grid-column: span 2;">
                    <label for="descripcion">Descripción:</label>
                    <textarea id="descripcion" name="descripcion" rows="3" style="width: 100%; border-radius: 8px; border: 1px solid #ddd; padding: 10px;"></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Categoría</button>
                <a href="?page=dashboard&section=analisis&action=categorias" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>

    <?php
    renderSweetAlert($success_notice);
}

function editCategoria($conexion, $id) {
    // Obtener datos actuales
    $stmt = $conexion->prepare("SELECT * FROM categorias_analisis WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $cat = $stmt->get_result()->fetch_assoc();

    if (!$cat) {
        header("Location: ?page=dashboard&section=analisis&action=categorias");
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $activo = isset($_POST['activo']) ? intval($_POST['activo']) : 0;

        $sql = "UPDATE categorias_analisis SET nombre=?, descripcion=?, activo=? WHERE id=?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("ssii", $nombre, $descripcion, $activo, $id);

        if ($stmt->execute()) {
            $estadoAud = $activo ? 'activa' : 'inactiva';
            $descAud = 'Categoría actualizada - ' . $nombre;
            analisisRegistrarAuditoria($conexion, 'actualizar_categoria', 'categoria_analisis', $id, $descAud, $estadoAud);

            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: '¡Actualizado!',
                        text: 'Categoría actualizada correctamente.',
                        icon: 'success'
                    }).then(() => { window.location.href='?page=dashboard&section=analisis&action=categorias'; });
                });
            </script>";
        }
    }
    ?>

    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-edit"></i> Editar Categoría</h2>
            <a href="?page=dashboard&section=analisis&action=categorias" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <form method="POST" class="user-form">
            <div class="form-grid">
                <div class="form-group-usuarios">
                    <label for="nombre">Nombre:</label>
                    <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($cat['nombre']) ?>" required>
                </div>

                <div class="form-group-usuarios">
                    <label for="activo">Estado:</label>
                    <select id="activo" name="activo">
                        <option value="1" <?= $cat['activo'] == 1 ? 'selected' : '' ?>>Activa</option>
                        <option value="0" <?= $cat['activo'] == 0 ? 'selected' : '' ?>>Inactiva</option>
                    </select>
                </div>

                <div class="form-group-usuarios" style="grid-column: span 2;">
                    <label for="descripcion">Descripción:</label>
                    <textarea id="descripcion" name="descripcion" rows="3" style="width: 100%; border-radius: 8px; border: 1px solid #ddd; padding: 10px;"><?= htmlspecialchars($cat['descripcion']) ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Actualizar</button>
                <a href="?page=dashboard&section=analisis&action=categorias" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
    <?php
}

function renderSweetAlert($notice) {
    if (!$notice) return;
    $t = addslashes($notice['title']);
    $m = addslashes($notice['text']);
    $r = $notice['redirect'];

    echo "
    <script src='../assets/js/sweetalert2.min.js'></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            title: '{$t}',
            text: '{$m}',
            icon: 'success',
            confirmButtonText: 'Aceptar'
        }).then(() => { window.location.href = '{$r}'; });
    });
    </script>";
}