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

function normalizarTipoRif($valor)
{
    $valor = trim((string) $valor);
    if ($valor === '') {
        return '';
    }

    $mapa = [
        'J' => 'Juridico',
        'G' => 'Gubernamental',
        'C' => 'Comunal',
        'P' => 'Pasaporte',
        'V' => 'Venezolano',
        'E' => 'Extranjero',
        'JURIDICO' => 'Juridico',
        'GUBERNAMENTAL' => 'Gubernamental',
        'COMUNAL' => 'Comunal',
        'PASAPORTE' => 'Pasaporte',
        'VENEZOLANO' => 'Venezolano',
        'EXTRANJERO' => 'Extranjero'
    ];

    $clave = strtoupper($valor);
    return $mapa[$clave] ?? '';
}

function ListProveedores($conexion)
{
    $error_msg = null;

    $sql = "SELECT id, nombre_proveedor, tipo_rif, rif, telefono, email, direccion, venta, created_at FROM proveedores ORDER BY nombre_proveedor ASC";
    $result = $conexion->query($sql);

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<a href="?page=dashboard&section=inventario" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '<h2><i class="fas fa-truck"></i> Gestion de Proveedores</h2>';
    echo '<a href="?page=dashboard&section=inventario&action=proveedor&act=agregar" class="btn btn-primary"><i class="fas fa-plus"></i> Agregar Proveedor</a>';
    echo '</div>';

    if (!empty($error_msg)) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> " . htmlspecialchars($error_msg) . '</div>';
    }

    echo '<p class="user-tip">Administra proveedores de insumos y reactivos.</p><br>';
    echo '<div id="form-buscador-proveedores" class="filter-toolbar" style="background:#fff;padding:16px;border-radius:12px;margin-bottom:16px;border:1px solid #edf2f7;">';
    echo '<div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;">';
    echo '<div style="min-width:340px;flex:1">';
    echo '<label for="buscador_proveedor" style="display:block;margin-bottom:6px;font-weight:700;">BUSCADOR</label>';
    echo '<input type="text" id="buscador_proveedor" placeholder="Buscar por RIF o nombre..." autocomplete="off" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">';
    echo '</div>';
    echo '<div style="margin-top:24px;">';
    echo '<button type="button" id="limpiar_filtros_proveedor" class="btn btn-secondary" style="height:42px;display:inline-flex;align-items:center;">Limpiar</button>';
    echo '</div>';
    echo '</div>';
    echo '</div>';

    echo '<div class="table-responsive">';
    echo '<table class="users-table" id="tablaProveedores">';
    echo '<thead><tr><th>#</th><th>Proveedor</th><th>RIF</th><th>Telefono</th><th>Email</th><th>Venta</th><th>Acciones</th></tr></thead><tbody>';

    if ($result && $result->num_rows > 0) {
        $n = 1;
        while ($row = $result->fetch_assoc()) {
            $id = intval($row['id']);
            $nombre = htmlspecialchars($row['nombre_proveedor'] ?? '');
            $tipoRifRaw = trim($row['tipo_rif'] ?? '');
            $tipoRif = normalizarTipoRif($tipoRifRaw);
            $tipoRifInicial = ($tipoRif !== '') ? strtoupper(substr($tipoRif, 0, 1)) : '';
            $rif = htmlspecialchars($row['rif'] ?? '');
            $telefono = htmlspecialchars($row['telefono'] ?? '');
            $email = htmlspecialchars($row['email'] ?? '');
            $venta = htmlspecialchars($row['venta'] ?? '');
            $nombreRaw = (string)($row['nombre_proveedor'] ?? '');

            $rifDisplay = $rif;
            if ($rif !== '' && $tipoRifInicial !== '') {
                $rifDisplay = htmlspecialchars($tipoRifInicial . '-' . ($row['rif'] ?? ''));
            }

            $rifBusqueda = strtolower((string)$tipoRifInicial . '-' . preg_replace('/\D+/', '', (string)($row['rif'] ?? '')));
            $nombreBusqueda = strtolower($nombreRaw);

            echo "<tr data-rif='" . htmlspecialchars($rifBusqueda, ENT_QUOTES, 'UTF-8') . "' data-nombre='" . htmlspecialchars($nombreBusqueda, ENT_QUOTES, 'UTF-8') . "'>
                <td>{$n}</td>
                <td><strong>{$nombre}</strong></td>
                <td>{$rifDisplay}</td>
                <td>{$telefono}</td>
                <td>{$email}</td>
                <td>{$venta}</td>
                <td class='actions'>
                    <a href='?page=dashboard&section=inventario&action=proveedor&act=ver&id={$id}' class='btn-action btn-view' title='Ver'><i class='fas fa-eye'></i></a>
                    <a href='?page=dashboard&section=inventario&action=proveedor&act=modificar&id={$id}' class='btn-action btn-edit' title='Editar'><i class='fas fa-edit'></i></a>
                    <button type='button' class='btn-action btn-delete btn-delete-prov' data-id='{$id}' data-nombre='{$nombre}' style='border:none; outline:none;' title='Eliminar'>
                        <i class='fas fa-trash'></i>
                    </button>
                </td>
            </tr>";
            $n++;
        }
    } else {
        echo '<tr><td colspan="7" class="no-data">No hay proveedores registrados</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div>';

    echo '<form id="form-delete-proveedor" method="POST" action="?page=dashboard&section=inventario&action=proveedor&act=borrar" style="display:none;">';
    echo '<input type="hidden" name="delete_id" id="delete_id">';
    echo '</form>';

    ?>
    <script>
    document.querySelectorAll('.btn-delete-prov').forEach(function(button) {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const nombre = this.getAttribute('data-nombre');

            Swal.fire({
                title: 'Eliminar proveedor',
                text: 'Se eliminara el proveedor: ' + nombre,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Si, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete_id').value = id;
                    document.getElementById('form-delete-proveedor').submit();
                }
            });
        });
    });

    (function() {
        const inputBuscar = document.getElementById('buscador_proveedor');
        const btnLimpiar = document.getElementById('limpiar_filtros_proveedor');
        const tbody = document.querySelector('#tablaProveedores tbody');
        if (!inputBuscar || !btnLimpiar || !tbody) {
            return;
        }

        const filas = Array.from(tbody.querySelectorAll('tr[data-rif]'));

        function normalizarTexto(texto) {
            return String(texto || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '');
        }

        function aplicarFiltro() {
            const q = normalizarTexto(inputBuscar.value.trim()).replace(/[^a-z0-9]/g, '');
            let visibles = 0;

            filas.forEach(function(row) {
                const rif = normalizarTexto(row.getAttribute('data-rif') || '').replace(/[^a-z0-9]/g, '');
                const nombre = normalizarTexto(row.getAttribute('data-nombre') || '');
                const ok = q === '' || rif.includes(q) || nombre.includes(q);
                row.style.display = ok ? '' : 'none';
                if (ok) {
                    visibles++;
                }
            });

            let sinDatos = document.getElementById('fila-sin-datos-proveedores');
            if (visibles === 0 && filas.length > 0) {
                if (!sinDatos) {
                    sinDatos = document.createElement('tr');
                    sinDatos.id = 'fila-sin-datos-proveedores';
                    sinDatos.innerHTML = '<td colspan="7" class="no-data">No hay proveedores con ese criterio</td>';
                    tbody.appendChild(sinDatos);
                }
            } else if (sinDatos) {
                sinDatos.remove();
            }
        }

        inputBuscar.addEventListener('input', aplicarFiltro);
        btnLimpiar.addEventListener('click', function() {
            inputBuscar.value = '';
            aplicarFiltro();
        });
    })();
    </script>
    <?php

    echo '</div>';
}

function addProveedor($conexion)
{
    $success_notice = null;
    $error_msg = null;
    $rif_tipos_validos = ['Juridico', 'Gubernamental', 'Comunal', 'Pasaporte', 'Venezolano', 'Extranjero'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = trim($_POST['nombre_proveedor'] ?? '');
        $rif_tipo = normalizarTipoRif($_POST['rif_tipo'] ?? 'Juridico');
        $rif_numero = preg_replace('/\D+/', '', trim($_POST['rif_numero'] ?? ''));
        $tipo_rif = ($rif_numero !== '') ? $rif_tipo : null;
        $rif = ($rif_numero !== '') ? $rif_numero : null;
        $telefono = preg_replace('/\D+/', '', trim($_POST['telefono'] ?? ''));
        $email = trim($_POST['email'] ?? '');
        $direccion = trim($_POST['direccion'] ?? '');
        $venta = trim($_POST['venta'] ?? 'Al detal');

        if ($nombre === '' || $venta === '') {
            $error_msg = 'Nombre y tipo de venta son obligatorios.';
        } elseif (!preg_match('/^[\p{L}\s]+$/u', $nombre)) {
            $error_msg = 'El nombre del proveedor solo puede contener letras y espacios.';
        } elseif ($rif_numero === '') {
            $error_msg = 'El numero de RIF es obligatorio.';
        } elseif (!in_array($rif_tipo, $rif_tipos_validos, true)) {
            $error_msg = 'Tipo de RIF invalido.';
        } elseif (!preg_match('/^[0-9]{5,12}$/', $rif_numero)) {
            $error_msg = 'El numero de RIF debe contener solo numeros (5 a 12 digitos).';
        } elseif (!in_array($venta, ['Al mayor', 'Al detal'], true)) {
            $error_msg = 'Tipo de venta invalido.';
        } elseif ($telefono !== '' && !preg_match('/^04[0-9]{9}$/', $telefono)) {
            $error_msg = 'El telefono debe comenzar con 04 y tener exactamente 11 digitos.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_msg = 'El correo no tiene un formato valido.';
        } else {
            $sql = "INSERT INTO proveedores (nombre_proveedor, tipo_rif, rif, telefono, email, direccion, venta) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param('sssssss', $nombre, $tipo_rif, $rif, $telefono, $email, $direccion, $venta);

            if ($stmt->execute()) {
                $proveedorId = intval($stmt->insert_id);
                $descripcionAud = 'Proveedor creado - ' . $nombre . ' | RIF: ' . (($tipo_rif !== null ? strtoupper(substr($tipo_rif, 0, 1)) . '-' : '') . ($rif ?? ''));
                invRegistrarAuditoriaGeneral($conexion, 'crear_proveedor', 'proveedor', $proveedorId, $descripcionAud, 'activo');

                $success_notice = [
                    'title' => 'Proveedor agregado',
                    'text' => 'El proveedor se registro correctamente.',
                    'redirect' => '?page=dashboard&section=inventario&action=proveedor'
                ];
            } else {
                $error_msg = 'No se pudo guardar el proveedor. Verifique RIF duplicado o datos invalidos.';
            }
        }
    }

    ?>
    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-truck-loading"></i> Agregar Proveedor</h2>
            <a href="?page=dashboard&section=inventario&action=proveedor" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <div class="obligatorio-text">* Campos obligatorios</div>

        <?php if (!empty($error_msg)): ?>
            <div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> <?php echo htmlspecialchars($error_msg); ?></div>
        <?php endif; ?>

        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px;">
                <div class="form-group-usuarios">
                    <label for="nombre_proveedor"><i class="fas fa-building"></i> Nombre o Razón Social <span style="color:#e53e3e;">*</span>:</label>
                    <input type="text" id="nombre_proveedor" name="nombre_proveedor"
                        pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+"
                        title="Solo letras y espacios"
                        oninput="this.value=this.value.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñ\s]/g,'');"
                        maxlength="150"
                        required
                        value="<?php echo htmlspecialchars($_POST['nombre_proveedor'] ?? ''); ?>">
                </div>

                <div class="form-group-usuarios">
                    <label for="rif_tipo"><i class="fas fa-id-badge"></i> Tipo de RIF <span class="required-asterisk">*</span></label>
                    <select id="rif_tipo" name="rif_tipo" required>
                        <option value="Juridico" <?php echo (normalizarTipoRif($_POST['rif_tipo'] ?? 'Juridico') === 'Juridico') ? 'selected' : ''; ?>>Juridico</option>
                        <option value="Gubernamental" <?php echo (normalizarTipoRif($_POST['rif_tipo'] ?? '') === 'Gubernamental') ? 'selected' : ''; ?>>Gubernamental</option>
                        <option value="Comunal" <?php echo (normalizarTipoRif($_POST['rif_tipo'] ?? '') === 'Comunal') ? 'selected' : ''; ?>>Comunal</option>
                        <option value="Pasaporte" <?php echo (normalizarTipoRif($_POST['rif_tipo'] ?? '') === 'Pasaporte') ? 'selected' : ''; ?>>Pasaporte</option>
                        <option value="Venezolano" <?php echo (normalizarTipoRif($_POST['rif_tipo'] ?? '') === 'Venezolano') ? 'selected' : ''; ?>>Venezolano</option>
                        <option value="Extranjero" <?php echo (normalizarTipoRif($_POST['rif_tipo'] ?? '') === 'Extranjero') ? 'selected' : ''; ?>>Extranjero</option>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="rif_numero"><i class="fas fa-hashtag"></i> Nro de RIF <span style="color:#e53e3e;">*</span></label>
                    <input type="text" id="rif_numero" name="rif_numero"
                        inputmode="numeric"
                        pattern="[0-9]{5,12}"
                        title="Solo numeros. Minimo 5 y maximo 12 digitos"
                        oninput="this.value=this.value.replace(/[^0-9]/g,'');"
                        minlength="5"
                        maxlength="12"
                        placeholder="Ej: 123456789"
                        required
                        value="<?php echo htmlspecialchars($_POST['rif_numero'] ?? ''); ?>">
                </div>

                <div class="form-group-usuarios">
                    <label for="venta"><i class="fas fa-tags"></i> Venta <span style="color:#e53e3e;">*</span>:</label>
                    <select id="venta" name="venta" required>
                        <option value="Al detal" <?php echo (($_POST['venta'] ?? 'Al detal') === 'Al detal') ? 'selected' : ''; ?>>Al detal</option>
                        <option value="Al mayor" <?php echo (($_POST['venta'] ?? '') === 'Al mayor') ? 'selected' : ''; ?>>Al mayor</option>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="telefono"><i class="fas fa-phone"></i> Telefono:</label>
                    <input type="text" id="telefono" name="telefono"
                        inputmode="numeric"
                        pattern="04[0-9]{9}"
                        title="Debe comenzar con 04 y tener 11 digitos. Ej: 04121234567"
                        oninput="this.value=this.value.replace(/[^0-9]/g,'');"
                        maxlength="11"
                        minlength="11"
                        placeholder="Ej: 04121234567"
                        value="<?php echo htmlspecialchars($_POST['telefono'] ?? ''); ?>">
                </div>

                <div class="form-group-usuarios">
                    <label for="email"><i class="fas fa-envelope"></i> Email:</label>
                    <input type="email" id="email" name="email"
                        list="sugerencias-dominio-email"
                        pattern="[A-Za-z0-9._%+-]+@(gmail\.com|hotmail\.com|outlook\.com|yahoo\.com|icloud\.com)"
                        title="Solo se permiten: @gmail.com, @hotmail.com, @outlook.com, @yahoo.com, @icloud.com"
                        oninput="actualizarSugerenciasCorreo(this, 'sugerencias-dominio-email')"
                        maxlength="150"
                        placeholder="ejemplo@correo.com"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    <datalist id="sugerencias-dominio-email"></datalist>
                </div>

                <div class="form-group-usuarios" style="grid-column: span 3;">
                    <label for="direccion"><i class="fas fa-map-marker-alt"></i> Direccion:</label>
                    <textarea id="direccion" name="direccion" rows="3" style="width: 100%; border-radius: 8px; border: 1px solid #ddd; padding: 10px;"><?php echo htmlspecialchars($_POST['direccion'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Proveedor</button>
                <a href="?page=dashboard&section=inventario&action=proveedor" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
    <?php

    echo "<script>
        if (!window.actualizarSugerenciasCorreo) {
            window.actualizarSugerenciasCorreo = function(input, datalistId) {
                const lista = document.getElementById(datalistId);
                if (!lista) return;

                const dominios = ['gmail.com', 'hotmail.com', 'outlook.com', 'yahoo.com', 'icloud.com'];
                const valor = (input.value || '').trim();
                const arroba = valor.indexOf('@');

                lista.innerHTML = '';

                if (arroba <= 0) return;

                const usuario = valor.slice(0, arroba);
                const dominioParcial = valor.slice(arroba + 1).toLowerCase();

                const sugerencias = dominios.filter(d => d.startsWith(dominioParcial));

                sugerencias.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = usuario + '@' + d;
                    lista.appendChild(opt);
                });
            };
        }
    </script>";

    if (!empty($success_notice)) {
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

function editProveedor($conexion, $id)
{
    $id = intval($id);
    $success_notice = null;
    $error_msg = null;
    $rif_tipos_validos = ['Juridico', 'Gubernamental', 'Comunal', 'Pasaporte', 'Venezolano', 'Extranjero'];

    $stmt = $conexion->prepare("SELECT id, nombre_proveedor, tipo_rif, rif, telefono, email, direccion, venta FROM proveedores WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $prov = $result ? $result->fetch_assoc() : null;

    if (!$prov) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> Proveedor no encontrado.</div>";
        return;
    }

    $rif_tipo_actual = normalizarTipoRif($prov['tipo_rif'] ?? '');
    $rif_numero_actual = '';
    $rif_crudo = trim($prov['rif'] ?? '');
    if ($rif_crudo !== '') {
        if ($rif_tipo_actual === '' && preg_match('/^([A-Za-z])[-\s]?([0-9]+)$/', $rif_crudo, $m)) {
            $rif_tipo_actual = normalizarTipoRif($m[1]);
            $rif_numero_actual = $m[2];
        } else {
            $rif_numero_actual = preg_replace('/\D+/', '', $rif_crudo);
        }
    }

    if ($rif_tipo_actual === '') {
        $rif_tipo_actual = 'Juridico';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = trim($_POST['nombre_proveedor'] ?? '');
        $rif_tipo = normalizarTipoRif($_POST['rif_tipo'] ?? 'Juridico');
        $rif_numero = preg_replace('/\D+/', '', trim($_POST['rif_numero'] ?? ''));
        $tipo_rif = ($rif_numero !== '') ? $rif_tipo : null;
        $rif = ($rif_numero !== '') ? $rif_numero : null;
        $telefono = preg_replace('/\D+/', '', trim($_POST['telefono'] ?? ''));
        $email = trim($_POST['email'] ?? '');
        $direccion = trim($_POST['direccion'] ?? '');
        $venta = trim($_POST['venta'] ?? 'Al detal');

        if ($nombre === '' || $venta === '') {
            $error_msg = 'Nombre y tipo de venta son obligatorios.';
        } elseif (!preg_match('/^[\p{L}\s]+$/u', $nombre)) {
            $error_msg = 'El nombre del proveedor solo puede contener letras y espacios.';
        } elseif ($rif_numero === '') {
            $error_msg = 'El numero de RIF es obligatorio.';
        } elseif (!in_array($rif_tipo, $rif_tipos_validos, true)) {
            $error_msg = 'Tipo de RIF invalido.';
        } elseif (!preg_match('/^[0-9]{5,12}$/', $rif_numero)) {
            $error_msg = 'El numero de RIF debe contener solo numeros (5 a 12 digitos).';
        } elseif (!in_array($venta, ['Al mayor', 'Al detal'], true)) {
            $error_msg = 'Tipo de venta invalido.';
        } elseif ($telefono !== '' && !preg_match('/^04[0-9]{9}$/', $telefono)) {
            $error_msg = 'El telefono debe comenzar con 04 y tener exactamente 11 digitos.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_msg = 'El correo no tiene un formato valido.';
        } else {
            $sql = "UPDATE proveedores SET nombre_proveedor = ?, tipo_rif = ?, rif = ?, telefono = ?, email = ?, direccion = ?, venta = ?, updated_at = NOW() WHERE id = ?";
            $stmt_upd = $conexion->prepare($sql);
            $stmt_upd->bind_param('sssssssi', $nombre, $tipo_rif, $rif, $telefono, $email, $direccion, $venta, $id);

            if ($stmt_upd->execute()) {
                $descripcionAud = 'Proveedor actualizado - ' . $nombre . ' | ID: ' . $id;
                invRegistrarAuditoriaGeneral($conexion, 'actualizar_proveedor', 'proveedor', $id, $descripcionAud, 'activo');

                $success_notice = [
                    'title' => 'Actualizado',
                    'text' => 'El proveedor fue actualizado correctamente.',
                    'redirect' => '?page=dashboard&section=inventario&action=proveedor'
                ];
            } else {
                $error_msg = 'No se pudo actualizar el proveedor. Verifique RIF duplicado o datos invalidos.';
            }
        }

        $prov['nombre_proveedor'] = $nombre;
        $prov['tipo_rif'] = $tipo_rif;
        $prov['rif'] = $rif;
        $prov['telefono'] = $telefono;
        $prov['email'] = $email;
        $prov['direccion'] = $direccion;
        $prov['venta'] = $venta;
        $rif_tipo_actual = $rif_tipo;
        $rif_numero_actual = $rif_numero;
    }

    ?>
    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-edit"></i> Editar Proveedor</h2>
            <a href="?page=dashboard&section=inventario&action=proveedor" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <div class="obligatorio-text">* Campos obligatorios</div>

        <?php if (!empty($error_msg)): ?>
            <div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> <?php echo htmlspecialchars($error_msg); ?></div>
        <?php endif; ?>

        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px;">
                <div class="form-group-usuarios">
                    <label for="nombre_proveedor"><i class="fas fa-building"></i>Nombre o Razón Social del Proveedor <span style="color:#e53e3e;">*</span>:</label>
                    <input type="text" id="nombre_proveedor" name="nombre_proveedor"
                        pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+"
                        title="Solo letras y espacios"
                        oninput="this.value=this.value.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñ\s]/g,'');"
                        maxlength="150"
                        required
                        value="<?php echo htmlspecialchars($prov['nombre_proveedor'] ?? ''); ?>">
                </div>

                <div class="form-group-usuarios">
                    <label for="rif_tipo"><i class="fas fa-id-badge"></i> Tipo de RIF <span class="required-asterisk">*</span></label>
                    <select id="rif_tipo" name="rif_tipo" required>
                        <option value="Juridico" <?php echo ($rif_tipo_actual === 'Juridico') ? 'selected' : ''; ?>>Juridico</option>
                        <option value="Gubernamental" <?php echo ($rif_tipo_actual === 'Gubernamental') ? 'selected' : ''; ?>>Gubernamental</option>
                        <option value="Comunal" <?php echo ($rif_tipo_actual === 'Comunal') ? 'selected' : ''; ?>>Comunal</option>
                        <option value="Pasaporte" <?php echo ($rif_tipo_actual === 'Pasaporte') ? 'selected' : ''; ?>>Pasaporte</option>
                        <option value="Venezolano" <?php echo ($rif_tipo_actual === 'Venezolano') ? 'selected' : ''; ?>>Venezolano</option>
                        <option value="Extranjero" <?php echo ($rif_tipo_actual === 'Extranjero') ? 'selected' : ''; ?>>Extranjero</option>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="rif_numero"><i class="fas fa-hashtag"></i> Nro de RIF <span style="color:#e53e3e;">*</span></label>
                    <input type="text" id="rif_numero" name="rif_numero"
                        inputmode="numeric"
                        pattern="[0-9]{5,12}"
                        title="Solo numeros. Minimo 5 y maximo 12 digitos"
                        oninput="this.value=this.value.replace(/[^0-9]/g,'');"
                        minlength="5"
                        maxlength="12"
                        placeholder="Ej: 123456789"
                        required
                        value="<?php echo htmlspecialchars($rif_numero_actual); ?>">
                </div>

                <div class="form-group-usuarios">
                    <label for="venta"><i class="fas fa-tags"></i> Venta <span style="color:#e53e3e;">*</span>:</label>
                    <select id="venta" name="venta" required>
                        <option value="Al detal" <?php echo (($prov['venta'] ?? 'Al detal') === 'Al detal') ? 'selected' : ''; ?>>Al detal</option>
                        <option value="Al mayor" <?php echo (($prov['venta'] ?? '') === 'Al mayor') ? 'selected' : ''; ?>>Al mayor</option>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="telefono"><i class="fas fa-phone"></i> Telefono:</label>
                    <input type="text" id="telefono" name="telefono"
                        inputmode="numeric"
                        pattern="04[0-9]{9}"
                        title="Debe comenzar con 04 y tener 11 digitos. Ej: 04121234567"
                        oninput="this.value=this.value.replace(/[^0-9]/g,'');"
                        maxlength="11"
                        minlength="11"
                        placeholder="Ej: 04121234567"
                        value="<?php echo htmlspecialchars($prov['telefono'] ?? ''); ?>">
                </div>

                <div class="form-group-usuarios">
                    <label for="email"><i class="fas fa-envelope"></i> Email:</label>
                    <input type="email" id="email" name="email"
                        list="sugerencias-dominio-email"
                        pattern="[A-Za-z0-9._%+-]+@(gmail\.com|hotmail\.com|outlook\.com|yahoo\.com|icloud\.com)"
                        title="Solo se permiten: @gmail.com, @hotmail.com, @outlook.com, @yahoo.com, @icloud.com"
                        oninput="actualizarSugerenciasCorreo(this, 'sugerencias-dominio-email')"
                        maxlength="150"
                        placeholder="ejemplo@correo.com"
                        value="<?php echo htmlspecialchars($prov['email'] ?? ''); ?>">
                    <datalist id="sugerencias-dominio-email"></datalist>
                </div>

                <div class="form-group-usuarios" style="grid-column: span 3;">
                    <label for="direccion"><i class="fas fa-map-marker-alt"></i> Direccion:</label>
                    <textarea id="direccion" name="direccion" rows="3" style="width: 100%; border-radius: 8px; border: 1px solid #ddd; padding: 10px;"><?php echo htmlspecialchars($prov['direccion'] ?? ''); ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Actualizar</button>
                <a href="?page=dashboard&section=inventario&action=proveedor" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
    <?php

    echo "<script>
        if (!window.actualizarSugerenciasCorreo) {
            window.actualizarSugerenciasCorreo = function(input, datalistId) {
                const lista = document.getElementById(datalistId);
                if (!lista) return;

                const dominios = ['gmail.com', 'hotmail.com', 'outlook.com', 'yahoo.com', 'icloud.com'];
                const valor = (input.value || '').trim();
                const arroba = valor.indexOf('@');

                lista.innerHTML = '';

                if (arroba <= 0) return;

                const usuario = valor.slice(0, arroba);
                const dominioParcial = valor.slice(arroba + 1).toLowerCase();

                const sugerencias = dominios.filter(d => d.startsWith(dominioParcial));

                sugerencias.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = usuario + '@' + d;
                    lista.appendChild(opt);
                });
            };
        }
    </script>";

    if (!empty($success_notice)) {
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

function viewProveedor($conexion, $id)
{
    $id = intval($id);

    $stmt = $conexion->prepare("SELECT id, nombre_proveedor, tipo_rif, rif, telefono, email, direccion, venta, created_at, updated_at FROM proveedores WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $prov = $result ? $result->fetch_assoc() : null;

    if (!$prov) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> Proveedor no encontrado.</div>";
        return;
    }

    $tipo_rif_mostrado = normalizarTipoRif($prov['tipo_rif'] ?? '');
    $tipo_rif_mostrado = $tipo_rif_mostrado !== '' ? $tipo_rif_mostrado : 'N/D';

    $rif_mostrado = trim((string)($prov['rif'] ?? ''));
    $rif_mostrado = $rif_mostrado !== '' ? $rif_mostrado : 'N/D';

    $nombre_mostrado = trim((string)($prov['nombre_proveedor'] ?? ''));
    $nombre_mostrado = $nombre_mostrado !== '' ? $nombre_mostrado : 'N/D';

    $venta_mostrada = trim((string)($prov['venta'] ?? ''));
    $venta_mostrada = $venta_mostrada !== '' ? $venta_mostrada : 'N/D';

    $telefono_mostrado = trim((string)($prov['telefono'] ?? ''));
    $telefono_mostrado = $telefono_mostrado !== '' ? $telefono_mostrado : 'N/D';

    $email_mostrado = trim((string)($prov['email'] ?? ''));
    $email_mostrado = $email_mostrado !== '' ? $email_mostrado : 'N/D';

    $direccion_mostrada = trim((string)($prov['direccion'] ?? ''));
    $direccion_mostrada = $direccion_mostrada !== '' ? $direccion_mostrada : 'Sin direccion';

    $creado_mostrado = 'N/D';
    if (!empty($prov['created_at'])) {
        $ts_creado = strtotime((string)$prov['created_at']);
        if ($ts_creado !== false) {
            $creado_mostrado = date('d/m/Y h:i A', $ts_creado);
        }
    }

    $actualizado_mostrado = 'N/D';
    if (!empty($prov['updated_at'])) {
        $ts_actualizado = strtotime((string)$prov['updated_at']);
        if ($ts_actualizado !== false) {
            $actualizado_mostrado = date('d/m/Y h:i A', $ts_actualizado);
        }
    }

    ?>
    <div class="form-container">
        <div class="page-header">
            <h2><i class="fas fa-address-card"></i> Informacion del Proveedor</h2>
            <a href="?page=dashboard&section=inventario&action=proveedor" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>

        <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
            <div class="form-group-usuarios">
                <label><i class="fas fa-id-badge"></i> Tipo de RIF</label>
                <input type="text" value="<?= htmlspecialchars($tipo_rif_mostrado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-hashtag"></i> Nro de RIF</label>
                <input type="text" value="<?= htmlspecialchars($rif_mostrado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-building"></i> Proveedor</label>
                <input type="text" value="<?= htmlspecialchars($nombre_mostrado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-tags"></i> Venta</label>
                <input type="text" value="<?= htmlspecialchars($venta_mostrada) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-phone"></i> Telefono</label>
                <input type="text" value="<?= htmlspecialchars($telefono_mostrado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-envelope"></i> Email</label>
                <input type="text" value="<?= htmlspecialchars($email_mostrado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-calendar-check"></i> Fecha de Registro</label>
                <input type="text" value="<?= htmlspecialchars($creado_mostrado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-clock"></i> Ultima Actualizacion</label>
                <input type="text" value="<?= htmlspecialchars($actualizado_mostrado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios full-width">
                <label><i class="fas fa-map-marker-alt"></i> Direccion</label>
                <textarea rows="3" readonly style="background-color: #f8f9fa; cursor: not-allowed;"><?= htmlspecialchars($direccion_mostrada) ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <a href="?page=dashboard&section=inventario&action=proveedor&act=modificar&id=<?= intval($prov['id']) ?>" class="btn btn-edit">
                <i class="fas fa-edit"></i> Editar Informacion
            </a>
        </div>
    </div>
    <?php
}

function deleteProveedor($conexion, $id)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ?page=dashboard&section=inventario&action=proveedor');
        exit;
    }

    $deleteId = intval($_POST['delete_id'] ?? $id ?? 0);
    if ($deleteId <= 0) {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire('Error', 'ID de proveedor invalido.', 'error').then(() => {
                    window.location.href='?page=dashboard&section=inventario&action=proveedor';
                });
            });
        </script>";
        return;
    }

    $nombreEliminar = '';
    $stInfo = $conexion->prepare("SELECT nombre_proveedor FROM proveedores WHERE id = ? LIMIT 1");
    if ($stInfo) {
        $stInfo->bind_param('i', $deleteId);
        $stInfo->execute();
        $rsInfo = $stInfo->get_result();
        if ($rsInfo && $rsInfo->num_rows > 0) {
            $nombreEliminar = (string)$rsInfo->fetch_assoc()['nombre_proveedor'];
        }
        $stInfo->close();
    }

    $stmt = $conexion->prepare("DELETE FROM proveedores WHERE id = ?");
    $stmt->bind_param('i', $deleteId);

    if ($stmt->execute()) {
        $descripcionAud = 'Proveedor eliminado - ' . ($nombreEliminar !== '' ? $nombreEliminar : ('ID ' . $deleteId));
        invRegistrarAuditoriaGeneral($conexion, 'eliminar_proveedor', 'proveedor', $deleteId, $descripcionAud, 'eliminado');

        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire('Eliminado', 'Proveedor eliminado correctamente.', 'success').then(() => {
                    window.location.href='?page=dashboard&section=inventario&action=proveedor';
                });
            });
        </script>";
    } else {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire('No se pudo eliminar', 'El proveedor puede estar asociado a inventario.', 'error').then(() => {
                    window.location.href='?page=dashboard&section=inventario&action=proveedor';
                });
            });
        </script>";
    }
}
