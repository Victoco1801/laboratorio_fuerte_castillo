<?php

if (!function_exists('invRegistrarAuditoriaGeneral')) {
    function invObtenerActorInventario($conexion)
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

    function invRegistrarAuditoriaGeneral($conexion, $accion, $entidad, $entidadId, $descripcion, $estado = 'activo', $cantidad = 0)
    {
        [$usuario_id, $nombre] = invObtenerActorInventario($conexion);
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        $sql = "INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'inventario', ?, ?, ?, ?, ?, ?, ?)";
        $st = $conexion->prepare($sql);
        if ($st) {
            $st->bind_param('isssisdss', $usuario_id, $nombre, $accion, $entidad, $entidadId, $descripcion, $cantidad, $estado, $ip);
            $st->execute();
            $st->close();
        }
    }
}

function ListCategoria($conexion)
{
    $error_msg = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id_cat']) && isset($_POST['toggle_action_cat'])) {
        $toggle_id = intval($_POST['toggle_id_cat']);
        $toggle_action = ($_POST['toggle_action_cat'] === 'activate') ? 'ACTIVA' : 'INACTIVA';
        $nombreCategoriaAud = '';

        $stmt_categoria_aud = $conexion->prepare("SELECT nombre FROM categorias_inventario WHERE id = ? LIMIT 1");
        if ($stmt_categoria_aud) {
            $stmt_categoria_aud->bind_param('i', $toggle_id);
            $stmt_categoria_aud->execute();
            $res_categoria_aud = $stmt_categoria_aud->get_result();
            if ($res_categoria_aud && $res_categoria_aud->num_rows > 0) {
                $nombreCategoriaAud = trim((string) ($res_categoria_aud->fetch_assoc()['nombre'] ?? ''));
            }
        }

        $stmt_toggle = $conexion->prepare("UPDATE categorias_inventario SET estado = ? WHERE id = ?");
        $stmt_toggle->bind_param('si', $toggle_action, $toggle_id);

        if ($stmt_toggle->execute()) {
            $estadoAud = (strtoupper($toggle_action) === 'ACTIVA') ? 'activa' : 'inactiva';
            $descripcionAud = 'Cambio de estado de categoria ' . ($nombreCategoriaAud !== '' ? $nombreCategoriaAud : 'N/D') . ' a ' . strtoupper($toggle_action);
            invRegistrarAuditoriaGeneral($conexion, 'cambiar_estado_categoria', 'categoria', $toggle_id, $descripcionAud, $estadoAud);

            $title = ($toggle_action === 'ACTIVA') ? 'Activada' : 'Desactivada';
            $text = ($toggle_action === 'ACTIVA')
                ? 'La categoria fue activada correctamente.'
                : 'La categoria fue desactivada correctamente.';

            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire('{$title}', '{$text}', 'success').then(() => {
                        window.location.href='?page=dashboard&section=inventario&action=categorias';
                    });
                });
            </script>";
        } else {
            $error_msg = 'No se pudo actualizar el estado de la categoria.';
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
        $delete_id = intval($_POST['delete_id']);

        $nombreEliminar = '';
        $stInfo = $conexion->prepare("SELECT nombre FROM categorias_inventario WHERE id = ? LIMIT 1");
        if ($stInfo) {
            $stInfo->bind_param('i', $delete_id);
            $stInfo->execute();
            $rsInfo = $stInfo->get_result();
            if ($rsInfo && $rsInfo->num_rows > 0) {
                $nombreEliminar = (string)$rsInfo->fetch_assoc()['nombre'];
            }
            $stInfo->close();
        }

        $stmt_delete = $conexion->prepare("DELETE FROM categorias_inventario WHERE id = ?");
        $stmt_delete->bind_param("i", $delete_id);

        if ($stmt_delete->execute()) {
            $descripcionAud = 'Categoria eliminada - ' . ($nombreEliminar !== '' ? $nombreEliminar : ('ID ' . $delete_id));
            invRegistrarAuditoriaGeneral($conexion, 'eliminar_categoria', 'categoria', $delete_id, $descripcionAud, 'eliminada');

            echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire('Eliminada', 'La categoria fue eliminada correctamente.', 'success').then(() => {
                        window.location.href='?page=dashboard&section=inventario&action=categorias';
                    });
                });
            </script>";
        } else {
            $error_msg = 'No se pudo eliminar la categoria. Verifique si tiene registros asociados.';
        }
    }

    $sql = "SELECT id, codigo, nombre, descripcion, estado FROM categorias_inventario ORDER BY nombre ASC";
    $result = $conexion->query($sql);

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<a href="?page=dashboard&section=inventario" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '<h2><i class="fas fa-boxes"></i> Categorias de Inventario</h2>';
    echo '<a href="?page=dashboard&section=inventario&action=categorias&act=agregar" class="btn btn-primary"><i class="fas fa-plus"></i> Agregar Categoria</a>';
    echo '</div>';
    echo '<style>
        .btn-state-desactivar{background:#ffebee!important;color:#d32f2f!important;}
        .btn-state-desactivar:hover{background:#d32f2f!important;color:#fff!important;transform:translateY(-2px);}
        .btn-state-activar{background:#e8f5e9!important;color:#2e7d32!important;}
        .btn-state-activar:hover{background:#2e7d32!important;color:#fff!important;transform:translateY(-2px);}
    </style>';

    if (!empty($error_msg)) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> " . htmlspecialchars($error_msg) . '</div>';
    }

    echo '<p class="user-tip">Administra categorías de insumos y materiales.</p><br>';
    echo '<div class="table-responsive">';
    echo '<table class="users-table">';
    echo '<thead><tr><th>#</th><th>Codigo</th><th>Nombre</th><th>Descripcion</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>';

    if ($result && $result->num_rows > 0) {
        $fila_numero = 1;
        while ($row = $result->fetch_assoc()) {
            $id = intval($row['id']);
            $codigo = htmlspecialchars($row['codigo'] ?? '');
            $nombre = htmlspecialchars($row['nombre'] ?? '');
            $descripcion = htmlspecialchars($row['descripcion'] ?? '');
            $estado = htmlspecialchars($row['estado'] ?? 'INACTIVA');
            $isActive = strtoupper($estado) === 'ACTIVA';
            $btnTitle = $isActive ? 'Desactivar' : 'Activar';
            $nextToggleAction = $isActive ? 'deactivate' : 'activate';
            $iconoEstado = $isActive ? 'fa-check' : 'fa-times';
            $claseEstado = $isActive ? 'btn-state-activar' : 'btn-state-desactivar';

            echo "<tr>
                <td>{$fila_numero}</td>
                <td><strong>{$codigo}</strong></td>
                <td>{$nombre}</td>
                <td>{$descripcion}</td>
                <td>{$estado}</td>
                <td class='actions'>
                    <a href='?page=dashboard&section=inventario&action=categorias&act=modificar&id={$id}' class='btn-action btn-edit' title='Editar'><i class='fas fa-edit'></i></a>
                    <button type='button' class='btn-action btn-toggle-cat {$claseEstado}' data-id='{$id}' data-action='{$nextToggleAction}' data-nombre='{$nombre}' style='border:none; outline:none;' title='{$btnTitle}'>
                        <i class='fas {$iconoEstado}'></i>
                    </button>
                    <button type='button' class='btn-action btn-delete delete-cat-btn' data-id='{$id}' data-nombre='{$nombre}' style='border: none; outline: none;' title='Eliminar'>
                        <i class='fas fa-trash'></i>
                    </button>
                </td>
            </tr>";

            $fila_numero++;
        }
    } else {
        echo '<tr><td colspan="6" class="no-data">No hay categorias registradas</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div>';

    echo '<form id="delete-cat-form" method="POST" style="display:none;">';
    echo '<input type="hidden" name="delete_id" id="delete_id">';
    echo '</form>';

    echo '<form id="toggle-cat-form" method="POST" style="display:none;">';
    echo '<input type="hidden" name="toggle_id_cat" id="toggle_id_cat">';
    echo '<input type="hidden" name="toggle_action_cat" id="toggle_action_cat">';
    echo '</form>';

    ?>
    <script>
    document.querySelectorAll('.delete-cat-btn').forEach(function(button) {
        button.addEventListener('click', function() {
            const catId = this.getAttribute('data-id');
            const catName = this.getAttribute('data-nombre');

            Swal.fire({
                title: 'Eliminar categoria',
                text: 'Se eliminara la categoria: ' + catName,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Si, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete_id').value = catId;
                    document.getElementById('delete-cat-form').submit();
                }
            });
        });
    });

    document.querySelectorAll('.btn-toggle-cat').forEach(function(button) {
        button.addEventListener('click', function() {
            const catId = this.getAttribute('data-id');
            const action = this.getAttribute('data-action');
            const catName = this.getAttribute('data-nombre');
            const isActivate = action === 'activate';

            Swal.fire({
                title: isActivate ? 'Activar categoria' : 'Desactivar categoria',
                text: (isActivate ? 'Se activara la categoria: ' : 'Se desactivara la categoria: ') + catName,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#6c757d',
                confirmButtonText: isActivate ? 'Si, activar' : 'Si, desactivar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('toggle_id_cat').value = catId;
                    document.getElementById('toggle_action_cat').value = action;
                    document.getElementById('toggle-cat-form').submit();
                }
            });
        });
    });
    </script>
    <?php

    echo '</div>';
}

function addCategoria($conexion)
{
    $success_notice = null;
    $error_msg = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $codigo = strtoupper(trim($_POST['codigo'] ?? ''));
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $estado = trim($_POST['estado'] ?? 'ACTIVA');

        if ($codigo === '' || $nombre === '') {
            $error_msg = 'Codigo y nombre son obligatorios.';
        } elseif (!in_array($estado, ['ACTIVA', 'INACTIVA'], true)) {
            $error_msg = 'Estado invalido.';
        } else {
            $sql = "INSERT INTO categorias_inventario (codigo, nombre, descripcion, estado) VALUES (?, ?, ?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param('ssss', $codigo, $nombre, $descripcion, $estado);

            if ($stmt->execute()) {
                $categoriaId = intval($stmt->insert_id);
                $estadoAud = (strtoupper($estado) === 'ACTIVA') ? 'activa' : 'inactiva';
                $descripcionAud = 'Categoria creada - ' . $nombre . ' (' . $codigo . ')';
                invRegistrarAuditoriaGeneral($conexion, 'crear_categoria', 'categoria', $categoriaId, $descripcionAud, $estadoAud);

                $success_notice = [
                    'title' => 'Categoria agregada',
                    'text' => 'La categoria se registro correctamente.',
                    'redirect' => '?page=dashboard&section=inventario&action=categorias'
                ];
            } else {
                $error_msg = 'No se pudo guardar la categoria. Verifique codigo/nombre duplicado.';
            }
        }
    }

    ?>
    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-folder-plus"></i> Agregar Categoria</h2>
            <a href="?page=dashboard&section=inventario&action=categorias" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

         <div class="obligatorio-text">* Campos obligatorios</div>

        <?php if (!empty($error_msg)): ?>
            <div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> <?php echo htmlspecialchars($error_msg); ?></div>
        <?php endif; ?>

        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px;">
                <div class="form-group-usuarios">
                    <label for="codigo"><i class="fas fa-hashtag"></i> Codigo <span style="color:#e53e3e;">*</span>:</label>
                    <input type="text" id="codigo" name="codigo" maxlength="20" placeholder="Ej: ORI" required value="<?php echo htmlspecialchars($_POST['codigo'] ?? ''); ?>">
                </div>

                <div class="form-group-usuarios">
                    <label for="nombre"><i class="fas fa-tag"></i> Nombre de Categoria <span style="color:#e53e3e;">*</span>:</label>
                    <input type="text" id="nombre" name="nombre" maxlength="100" placeholder="Ej: Hematologia" required value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>">
                </div>

                <div class="form-group-usuarios">
                    <label for="estado"><i class="fas fa-toggle-on"></i> Estado:</label>
                    <select id="estado" name="estado">
                        <option value="ACTIVA" <?php echo (($_POST['estado'] ?? 'ACTIVA') === 'ACTIVA') ? 'selected' : ''; ?>>Activa</option>
                        <option value="INACTIVA" <?php echo (($_POST['estado'] ?? '') === 'INACTIVA') ? 'selected' : ''; ?>>Inactiva</option>
                    </select>
                </div>

                <div class="form-group-usuarios" style="grid-column: span 3;">
                    <label for="descripcion"><i class="fas fa-align-left"></i> Descripcion:</label>
                    <textarea id="descripcion" name="descripcion" rows="3" style="width: 100%; border-radius: 8px; border: 1px solid #ddd; padding: 10px;"><?php echo htmlspecialchars($_POST['descripcion'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Categoria</button>
                <a href="?page=dashboard&section=inventario&action=categorias" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
    <?php

    if (function_exists('renderSweetAlert')) {
        renderSweetAlert($success_notice);
    } elseif (!empty($success_notice)) {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: '" . addslashes($success_notice['title']) . "',
                    text: '" . addslashes($success_notice['text']) . "',
                    icon: 'success'
                }).then(() => {
                    window.location.href='" . addslashes($success_notice['redirect']) . "';
                });
            });
        </script>";
    }
}

function editCategoria($conexion, $id)
{
    $id = intval($id);
    $success_notice = null;
    $error_msg = null;

    $stmt = $conexion->prepare("SELECT id, codigo, nombre, descripcion, estado FROM categorias_inventario WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $categoria = $result ? $result->fetch_assoc() : null;

    if (!$categoria) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> Categoria no encontrada.</div>";
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $codigo = strtoupper(trim($_POST['codigo'] ?? ''));
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $estado = trim($_POST['estado'] ?? 'ACTIVA');

        if ($codigo === '' || $nombre === '') {
            $error_msg = 'Codigo y nombre son obligatorios.';
        } elseif (!in_array($estado, ['ACTIVA', 'INACTIVA'], true)) {
            $error_msg = 'Estado invalido.';
        } else {
            $sql = "UPDATE categorias_inventario SET codigo = ?, nombre = ?, descripcion = ?, estado = ?, fecha_actualizacion = NOW() WHERE id = ?";
            $stmt_upd = $conexion->prepare($sql);
            $stmt_upd->bind_param('ssssi', $codigo, $nombre, $descripcion, $estado, $id);

            if ($stmt_upd->execute()) {
                $estadoAud = (strtoupper($estado) === 'ACTIVA') ? 'activa' : 'inactiva';
                $descripcionAud = 'Categoria actualizada - ' . $nombre . ' (' . $codigo . ')';
                invRegistrarAuditoriaGeneral($conexion, 'actualizar_categoria', 'categoria', $id, $descripcionAud, $estadoAud);

                $success_notice = [
                    'title' => 'Actualizada',
                    'text' => 'La categoria fue actualizada correctamente.',
                    'redirect' => '?page=dashboard&section=inventario&action=categorias'
                ];
            } else {
                $error_msg = 'No se pudo actualizar la categoria. Verifique codigo/nombre duplicado.';
            }
        }

        $categoria['codigo'] = $codigo;
        $categoria['nombre'] = $nombre;
        $categoria['descripcion'] = $descripcion;
        $categoria['estado'] = $estado;
    }

    ?>
    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-edit"></i> Editar Categoria</h2>
            <a href="?page=dashboard&section=inventario&action=categorias" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

         <div class="obligatorio-text">* Campos obligatorios</div>


        <?php if (!empty($error_msg)): ?>
            <div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> <?php echo htmlspecialchars($error_msg); ?></div>
        <?php endif; ?>

        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px;">
                <div class="form-group-usuarios">
                    <label for="codigo"><i class="fas fa-hashtag"></i> Codigo <span style="color:#e53e3e;">*</span>:</label>
                    <input type="text" id="codigo" name="codigo" maxlength="20" required value="<?php echo htmlspecialchars($categoria['codigo'] ?? ''); ?>">
                </div>

                <div class="form-group-usuarios">
                    <label for="nombre"><i class="fas fa-tag"></i> Nombre <span style="color:#e53e3e;">*</span>:</label>
                    <input type="text" id="nombre" name="nombre" maxlength="100" required value="<?php echo htmlspecialchars($categoria['nombre'] ?? ''); ?>">
                </div>

                <div class="form-group-usuarios">
                    <label for="estado"><i class="fas fa-toggle-on"></i> Estado:</label>
                    <select id="estado" name="estado">
                        <option value="ACTIVA" <?php echo (($categoria['estado'] ?? 'ACTIVA') === 'ACTIVA') ? 'selected' : ''; ?>>Activa</option>
                        <option value="INACTIVA" <?php echo (($categoria['estado'] ?? '') === 'INACTIVA') ? 'selected' : ''; ?>>Inactiva</option>
                    </select>
                </div>

                <div class="form-group-usuarios" style="grid-column: span 3;">
                    <label for="descripcion"><i class="fas fa-align-left"></i> Descripcion:</label>
                    <textarea id="descripcion" name="descripcion" rows="3" style="width: 100%; border-radius: 8px; border: 1px solid #ddd; padding: 10px;"><?php echo htmlspecialchars($categoria['descripcion'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Actualizar</button>
                <a href="?page=dashboard&section=inventario&action=categorias" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
    <?php

    if (function_exists('renderSweetAlert')) {
        renderSweetAlert($success_notice);
    } elseif (!empty($success_notice)) {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: '" . addslashes($success_notice['title']) . "',
                    text: '" . addslashes($success_notice['text']) . "',
                    icon: 'success'
                }).then(() => {
                    window.location.href='" . addslashes($success_notice['redirect']) . "';
                });
            });
        </script>";
    }
}
