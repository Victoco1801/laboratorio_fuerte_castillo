
<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

// Helper: mostrar SweetAlert de forma segura (carga el script si hace falta)
function swal_alert($title, $text = '', $icon = 'info', $redirect = null) {
    $t = json_encode($title);
    $m = json_encode($text);
    $i = json_encode($icon);
    $r = $redirect !== null ? json_encode($redirect) : 'null';

    echo "<script>(function(){function show(){if(typeof Swal==='undefined'){var s=document.createElement('script');s.src='../assets/js/sweetalert2.min.js';s.onload=function(){Swal.fire({title:".$t." , text:".$m." , icon:".$i."}).then(function(){if(".$r."!==null){window.location.href=".$r.";}});};document.head.appendChild(s);}else{Swal.fire({title:".$t." , text:".$m." , icon:".$i."}).then(function(){if(".$r."!==null){window.location.href=".$r.";}});} } if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',show);}else{show();}})();</script>";
}

function usuariosAuditActorInfo($conexion) {
    $usuario_id = intval($_SESSION['user_id'] ?? ($_SESSION['id'] ?? 0));
    $nombre_usuario = 'Sistema';

    if ($usuario_id > 0) {
        $st = $conexion->prepare("SELECT nombre FROM usuarios WHERE id = ? LIMIT 1");
        if ($st) {
            $st->bind_param('i', $usuario_id);
            $st->execute();
            $rs = $st->get_result();
            if ($rs && $rs->num_rows > 0) {
                $nombre_usuario = (string)$rs->fetch_assoc()['nombre'];
            }
            $st->close();
        }
    }

    return [$usuario_id, $nombre_usuario];
}

function usuariosRegistrarAuditoria($conexion, $accion, $entidadId, $descripcion, $estado = 'activo', $cantidad = 0) {
    [$actor_id, $actor_nombre] = usuariosAuditActorInfo($conexion);
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;

    $sql = "INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'usuarios', ?, 'usuario', ?, ?, ?, ?, ?)";
    $st = $conexion->prepare($sql);
    if ($st) {
        $st->bind_param('issisdss', $actor_id, $actor_nombre, $accion, $entidadId, $descripcion, $cantidad, $estado, $ip_address);
        $st->execute();
        $st->close();
    }
}

function usuariosFormatearIdentidad($nombre, $usuario, $email = '') {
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

// --- LISTAR USUARIOS ---
function listUsers($conexion) {
    $current_user_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
    $where_self = '';
    if ($current_user_id !== null && ctype_digit((string)$current_user_id)) {
        $where_self = ' WHERE u.id <> ' . (int)$current_user_id;
    }

    $sql = "SELECT u.id, u.nombre, u.email, u.usuario, r.nombre AS rol, u.fecha_registro, u.estatus 
            FROM usuarios u
            LEFT JOIN roles r ON u.id_rol = r.id" . $where_self;

    $resultado = $conexion->query($sql);

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<h2>Gestión de Usuarios</h2>';
    echo '<a href="?page=dashboard&section=usuarios&action=add" class="btn btn-primary">Agregar Usuario</a>';
    echo '</div>';
    echo '<style>
        .btn-state-desactivar{background:#ffebee!important;color:#d32f2f!important;}
        .btn-state-desactivar:hover{background:#d32f2f!important;color:#fff!important;transform:translateY(-2px);}
        .btn-state-activar{background:#e8f5e9!important;color:#2e7d32!important;}
        .btn-state-activar:hover{background:#2e7d32!important;color:#fff!important;transform:translateY(-2px);}
    </style>';
    
    echo '<div class="table-responsive">';
    echo '<table class="users-table">';
    echo '<thead>
            <tr>
                <th>#</th>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Usuario</th>
                <th>Rol</th>
                <th>Acciones</th>
            </tr>
          </thead>
          <tbody>';

    if ($resultado->num_rows > 0) {
        $row_num = 1;
        while ($user = $resultado->fetch_assoc()) {
            $id = (int)$user['id'];
            $nombre = htmlspecialchars($user['nombre']);
            $email = htmlspecialchars($user['email']);
            $usuario = htmlspecialchars($user['usuario']);
            
            // Rol
            $rol_nombre = $user['rol'] ?? 'Sin rol';
            $rol_nombre_normalizado = iconv('UTF-8', 'ASCII//TRANSLIT', $rol_nombre);
            $rol_class = preg_replace('/[^a-z0-9_]/i', '', strtolower($rol_nombre_normalizado));

            // Estatus
            $estatus_val = (int)$user['estatus'];
            $estatus_text = ($estatus_val === 1) ? 'Activo' : 'Inactivo';
            $estatus_class = ($estatus_val === 1) ? 'status-active' : 'status-inactive';
            $accion_estado = ($estatus_val === 1) ? 'Desactivar' : 'Activar';
            $clase_estado = ($estatus_val === 1) ? 'btn-state-activar' : 'btn-state-desactivar';
            $icono_estado = ($estatus_val === 1) ? 'fa-check' : 'fa-times';

            // Fecha
            $fecha_registro = $user['fecha_registro'] ? date('d/m/Y h:i A', strtotime($user['fecha_registro'])) : '';

            echo "<tr>
                    <td>{$row_num}</td>
                    <td>{$nombre}</td>
                    <td>{$email}</td>
                    <td>{$usuario}</td>
                    <td><span class='role_badge role_{$rol_class}'>".ucfirst($rol_nombre)."</span></td>
                     <td class='actions'>
                                <a href='?page=dashboard&section=usuarios&action=view&id={$id}' class='btn-action btn-view' title='Ver'><i class='fas fa-eye'></i></a>
                        <a href='?page=dashboard&section=usuarios&action=edit&id={$id}' class='btn-action btn-edit' title='Editar'><i class='fas fa-edit'></i></a>
                        <button type='button'
                            class='btn-action toggleUserBtn {$clase_estado}'
                            data-id='{$id}'
                            data-accion='{$accion_estado}'
                            style='border:none; outline:none;'
                            title='{$accion_estado}'>
                            <i class='fas {$icono_estado}'></i>
                        </button>
                        <a href='#'
                            class='btn-action btn-delete deleteUserBtn'
                            data-id='{$id}'
                            title='Eliminar'>
                            <i class='fas fa-trash'></i>
                        </a>
                    </td>
                  </tr>";
                        $row_num++;
        }
    } else {
        echo '<tr><td colspan="6" class="no-data">No hay usuarios registrados</td></tr>';
    }
    echo '</tbody></table></div></div>';
}

// --- AGREGAR ---
// --- AGREGAR ---
function addUser($conexion) {

    $success_notice = null; // Para SweetAlert
    $error_msg = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Sanitización
        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $usuario = trim($_POST['usuario'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $password_confirm = trim($_POST['password_confirm'] ?? '');
        $id_rol = intval($_POST['rol'] ?? 0);
        $pregunta1 = trim($_POST['pregunta1'] ?? '');
        $respuesta1 = trim($_POST['respuesta1'] ?? '');
        $pregunta2 = trim($_POST['pregunta2'] ?? '');
        $respuesta2 = trim($_POST['respuesta2'] ?? '');

        // --- VALIDACIÓN DE REQUISITOS DE CONTRASEÑA ---
        $largoOk   = strlen($password) >= 9;
        $mayusOk   = preg_match_all('/[A-Z]/', $password) >= 2;
        $minusOk   = preg_match_all('/[a-z]/', $password) >= 2;
        $numOk     = preg_match_all('/[0-9]/', $password) >= 2;
        $simboloOk = preg_match_all('/[@#\$%\.,]/', $password) >= 2;

        // Validación inicial (incluye confirmación)
        if (!$nombre || !$email || !$usuario || !$password || !$password_confirm || !$id_rol) {
            $error_msg = "Por favor, complete todos los campos obligatorios.";
        } elseif (!validarSoloLetras($nombre)) {
            $error_msg = "Nombre inválido. El nombre solo debe contener letras y espacios.";
        } elseif (!validarEmailPermitido($email)) {
            $error_msg = "Correo inválido. Solo se permiten dominios: @gmail.com, @hotmail.com, @outlook.com, @yahoo.com, @icloud.com.";
        }
        // Verificar que las contraseñas coincidan
        elseif ($password !== $password_confirm) {
            $error_msg = "Las contraseñas no coinciden.";
        }
        // Validar requisitos de seguridad
        elseif (!$largoOk || !$mayusOk || !$minusOk || !$numOk || !$simboloOk) {
            $error_msg = "La contraseña no cumple los requisitos de seguridad (9 caracteres, 2 mayúsculas, 2 minúsculas, 2 números y 2 símbolos).";
        }
        else {
            // Verificar rol
            $checkRole = $conexion->prepare("SELECT id FROM roles WHERE id = ?");
            $checkRole->bind_param("i", $id_rol);
            $checkRole->execute();
            $roleResult = $checkRole->get_result();

            if ($roleResult->num_rows === 0) {
                $error_msg = "El rol seleccionado no es válido.";
            } else {

                $checkDuplicate = $conexion->prepare("SELECT usuario, email FROM usuarios WHERE usuario = ? OR email = ? LIMIT 1");
                $checkDuplicate->bind_param("ss", $usuario, $email);
                $checkDuplicate->execute();
                $duplicateResult = $checkDuplicate->get_result();

                if ($duplicateResult->num_rows > 0) {
                    $duplicateData = $duplicateResult->fetch_assoc();

                    if (isset($duplicateData['usuario']) && strcasecmp($duplicateData['usuario'], $usuario) === 0) {
                        $error_msg = "El nombre de usuario ya está registrado. Use otro.";
                    } else {
                        $error_msg = "El correo ya está registrado. Use otro.";
                    }
                } else {

                    // Encriptar contraseña
                    $pass_hash = password_hash($password, PASSWORD_DEFAULT);
                    $fecha = date('Y-m-d H:i:s');

                    // Insert (Añadimos estatus=1 e intentos_fallidos=0 explícitamente)
                    $sql = "INSERT INTO usuarios 
                    (nombre, email, usuario, password, id_rol, fecha_registro, pregunta1, respuesta1, pregunta2, respuesta2, estatus, intentos_fallidos)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0)";

                    $stmt = $conexion->prepare($sql);
                    
                    $respuesta1_hashed = password_hash($respuesta1, PASSWORD_DEFAULT);
                    $respuesta2_hashed = password_hash($respuesta2, PASSWORD_DEFAULT);

                    $stmt->bind_param(
                        "ssssisssss",
                        $nombre,
                        $email,
                        $usuario,
                        $pass_hash,
                        $id_rol,
                        $fecha,
                        $pregunta1,
                        $respuesta1_hashed,
                        $pregunta2,
                        $respuesta2_hashed
                    );

                    try {
                        if ($stmt->execute()) {
                            $usuario_nuevo_id = intval($stmt->insert_id);
                            $descripcion_aud = "Usuario creado - " . $nombre . " (" . $usuario . ")";
                            usuariosRegistrarAuditoria($conexion, 'crear', $usuario_nuevo_id, $descripcion_aud, 'activo');

                            $success_notice = [
                                'title' => '¡Usuario agregado!',
                                'text'  => 'El usuario se registró correctamente.',
                                'redirect' => '?page=dashboard&section=usuarios'
                            ];
                        } else {
                            $error_msg = "Error al agregar usuario: " . htmlspecialchars($stmt->error);
                        }
                    } catch (mysqli_sql_exception $e) {
                        if ((int) $e->getCode() === 1062) {
                            $duplicateMessage = strtolower($e->getMessage());

                            if (strpos($duplicateMessage, "for key 'email'") !== false || strpos($duplicateMessage, 'for key `email`') !== false) {
                                $error_msg = "El correo ya está registrado. Use otro.";
                            } else {
                                $error_msg = "El nombre de usuario ya está registrado. Use otro.";
                            }
                        } else {
                            $error_msg = "Error al agregar usuario: " . htmlspecialchars($e->getMessage());
                        }
                    }
                }
            }
        }
    }
?>

<style>
/* Estilos para el Tooltip dinámico */
.help-tooltip {
    position: relative;
    display: inline-block;
    cursor: help;
    margin-left: 5px;
    color: #2c6fbb;
}
.help-tooltip .tooltip-text {
    visibility: hidden;
    width: 200px;
    background-color: #333;
    color: #fff;
    text-align: left;
    border-radius: 6px;
    padding: 10px;
    position: absolute;
    z-index: 100;
    bottom: 125%;
    left: 50%;
    transform: translateX(-50%);
    opacity: 0;
    transition: opacity 0.3s;
    font-size: 0.75rem;
    box-shadow: 0 4px 10px rgba(0,0,0,0.2);
}
.help-tooltip:hover .tooltip-text {
    visibility: visible;
    opacity: 1;
}

/* Ojito para mostrar/ocultar contraseña */
.password-wrapper {
    position: relative;
    width: 100%;
}

.password-wrapper .toggle-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    font-size: 14px;
    color: var(--color-negro);
    opacity: 0.8;
    z-index: 10;
}

.password-wrapper .toggle-password:hover {
    opacity: 1;
}

.password-wrapper input {
    padding-right: 36px;
}
</style>

<div class="form-container">
    <div class="form-header">
        <h2><i class="fas fa-user-plus"></i> Agregar Usuario</h2>
        <a href="?page=dashboard&section=usuarios" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
    </div>
    <div class="obligatorio-text">* Campos obligatorios</div>
    <?php if (!empty($error_msg)) { swal_alert('Atención', $error_msg, 'error'); } ?>

    <form method="POST" class="user-form">
        <div class="form-grid" style="grid-template-columns: repeat(5, minmax(0, 1fr));">
            <div class="form-group-usuarios">
                <label for="nombre"><i class="fas fa-user"></i> Nombre <span class="required-asterisk">*</span>:</label>
                <input type="text" id="nombre" name="nombre" required>
            </div>

            <div class="form-group-usuarios">
                <label for="email"><i class="fas fa-envelope"></i> Correo <span class="required-asterisk">*</span>:</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="form-group-usuarios">
                <label for="usuario"><i class="fas fa-user-tag"></i> Usuario <span class="required-asterisk">*</span>:</label>
                <input type="text" id="usuario" name="usuario" required>
            </div>

            <div class="form-group-usuarios">
                <label for="password">
                    <i class="fas fa-lock"></i>
                    Contraseña <span class="required-asterisk">*</span>:
                    <span class="help-tooltip">
                        <i class="fas fa-question-circle"></i>
                        <span class="tooltip-text">
                            <b>Requisitos:</b><br>
                            • Mínimo 9 caracteres<br>
                            • 2 Mayúsculas / 2 Minúsculas<br>
                            • 2 Números / 2 Símbolos (@#$%.,)
                        </span>
                    </span>
                </label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" required minlength="9">
                    <i class="fas fa-eye toggle-password" data-target="password" title="Mostrar/Ocultar"></i>
                </div>
            </div>

            <div class="form-group-usuarios">
                <label for="password_confirm"><i class="fas fa-check-circle"></i> Confirmar contraseña <span class="required-asterisk">*</span>:</label>
                <div class="password-wrapper">
                    <input type="password" id="password_confirm" name="password_confirm" required minlength="9">
                    <i class="fas fa-eye toggle-password" data-target="password_confirm" title="Mostrar/Ocultar"></i>
                </div>
            </div>

            <div class="form-group-usuarios">
                <label for="rol"><i class="fas fa-user-shield"></i> Rol <span class="required-asterisk">*</span>:</label>
                <select id="rol" name="rol" required>
                    <option value="">Seleccionar Rol</option>
                    <option value="2">Recepcionista</option>
                    <option value="3">Técnico</option>
                </select>
            </div>

            <div class="form-group-usuarios">
                <label for="pregunta1"><i class="fas fa-question-circle"></i> Pregunta de seguridad 1 <span class="required-asterisk">*</span>:</label>
                <select id="pregunta1" name="pregunta1" required>
                    <option value="">Seleccione una pregunta...</option>
                    <option value="¿Cuál es el nombre de tu mascota?">¿Cuál es el nombre de tu mascota?</option>
                    <option value="¿En qué ciudad naciste?">¿En qué ciudad naciste?</option>
                    <option value="¿Cuál es tu comida favorita?">¿Cuál es tu comida favorita?</option>
                    <option value="¿Cuál fue tu primer empleo?">¿Cuál fue tu primer empleo?</option>
                    <option value="¿Cuál es el segundo nombre de tu madre?">¿Cuál es el segundo nombre de tu madre?</option>
                </select>
            </div>

            <div class="form-group-usuarios">
                <label for="respuesta1"><i class="fas fa-comment-dots"></i> Respuesta 1 <span class="required-asterisk">*</span>:</label>
                <input type="text" id="respuesta1" name="respuesta1" required>
            </div>

            <div class="form-group-usuarios">
                <label for="pregunta2"><i class="fas fa-question-circle"></i> Pregunta de seguridad 2 <span class="required-asterisk">*</span>:</label>
                <select id="pregunta2" name="pregunta2" required>
                    <option value="">Seleccione una pregunta...</option>
                    <option value="¿Cuál es el nombre de tu primer escuela?">¿Cuál es el nombre de tu primer escuela?</option>
                    <option value="¿Cómo se llama tu abuela?">¿Cómo se llama tu abuela?</option>
                    <option value="¿Cuál es tu deporte favorito?">¿Cuál es tu deporte favorito?</option>
                    <option value="¿Cuál es tu película favorita?">¿Cuál es tu película favorita?</option>
                    <option value="¿Cuál es tu ciudad favorita?">¿Cuál es tu ciudad favorita?</option>
                </select>
            </div>

            <div class="form-group-usuarios">
                <label for="respuesta2"><i class="fas fa-comment-dots"></i> Respuesta 2 <span class="required-asterisk">*</span>:</label>
                <input type="text" id="respuesta2" name="respuesta2" required>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Usuario</button>
            <a href="?page=dashboard&section=usuarios" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php
    // ------------------ SWEETALERT ------------------
    echo '<script src="../assets/js/sweetalert2.min.js"></script>';

    echo "
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.toggle-password').forEach(function (icon) {
            icon.addEventListener('click', function () {
                var targetId = this.getAttribute('data-target');
                var input = document.getElementById(targetId);
                if (!input) return;

                var isText = input.type === 'text';
                input.type = isText ? 'password' : 'text';

                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
        });
    });
    </script>
    ";

    if (!empty($success_notice)) {
        $t = addslashes($success_notice['title']);
        $m = addslashes($success_notice['text']);
        $redirect = $success_notice['redirect'];

        echo "
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: '{$t}',
                text: '{$m}',
                icon: 'success',
                confirmButtonText: 'Aceptar'
            }).then(function() {
                window.location.href = '{$redirect}';
            });
        });
        </script>
        ";
    }
} // Cierre de función
// --- EDITAR ---
function editUser($conexion, $id) {

    // Solo administrador puede editar usuarios
    if (!isLoggedIn() || ($_SESSION['id_rol'] ?? 0) != 1) {
        header("Location: ../../login.php");
        exit;
    }

    // Obtener usuario
    $sql = "SELECT * FROM usuarios WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $user = $resultado->fetch_assoc();

    if (!$user) {
        header("Location: index.php");
        exit;
    }

    // Procesar formulario
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        // Sanitización
        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $usuario_name = trim($_POST['usuario'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $password_confirm = trim($_POST['password_confirm'] ?? '');
        $id_rol = intval($_POST['rol'] ?? 0);
        $estatus = intval($_POST['estatus'] ?? 1);
        $pregunta1 = trim($_POST['pregunta1'] ?? '');
        $respuesta1 = trim($_POST['respuesta1'] ?? '');
        $pregunta2 = trim($_POST['pregunta2'] ?? '');
        $respuesta2 = trim($_POST['respuesta2'] ?? '');

        // Preparar respuestas: si se envían, hashearlas; si no, conservar las existentes
        if ($respuesta1 !== '') {
            $respuesta1_hashed = password_hash($respuesta1, PASSWORD_DEFAULT);
        } else {
            $respuesta1_hashed = $user['respuesta1'];
        }

        if ($respuesta2 !== '') {
            $respuesta2_hashed = password_hash($respuesta2, PASSWORD_DEFAULT);
        } else {
            $respuesta2_hashed = $user['respuesta2'];
        }

        // Validación de contraseña (si se proporciona una nueva)
        $validation_error = false;
        if ($password) {
            $largoOk   = strlen($password) >= 9;
            $mayusOk   = preg_match_all('/[A-Z]/', $password) >= 2;
            $minusOk   = preg_match_all('/[a-z]/', $password) >= 2;
            $numOk     = preg_match_all('/[0-9]/', $password) >= 2;
            $simboloOk = preg_match_all('/[@#\$%\.,]/', $password) >= 2;

            if ($password_confirm === '') {
                echo "<script>document.addEventListener('DOMContentLoaded', function(){Swal.fire({title:'Error',text:'Confirme la nueva contraseña.',icon:'error',confirmButtonText:'Cerrar'});});</script>";
                $validation_error = true;
            } elseif ($password !== $password_confirm) {
                echo "<script>document.addEventListener('DOMContentLoaded', function(){Swal.fire({title:'Error',text:'Las contraseñas no coinciden.',icon:'error',confirmButtonText:'Cerrar'});});</script>";
                $validation_error = true;
            } elseif (!$largoOk || !$mayusOk || !$minusOk || !$numOk || !$simboloOk) {
                echo "<script>document.addEventListener('DOMContentLoaded', function(){Swal.fire({title:'Error',text:'La contraseña no cumple los requisitos (9 caracteres, 2 mayúsculas, 2 minúsculas, 2 números y 2 símbolos).',icon:'error',confirmButtonText:'Cerrar'});});</script>";
                $validation_error = true;
            }
        }

        // Validación básica
        if (!$nombre || !$email || !$usuario_name || !$id_rol || !$pregunta1 || !$pregunta2) {
            // Mostrar error con SweetAlert (si SweetAlert cargado en dashboard)
            echo "
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: 'Atención',
                    text: 'Todos los campos obligatorios deben estar completos.',
                    icon: 'warning',
                    confirmButtonText: 'Cerrar'
                });
            });
            </script>";
            // no exit; dejamos que el formulario se muestre con valores actuales
        } else {
            // Verificar si el rol existe
            $checkRole = $conexion->prepare("SELECT id FROM roles WHERE id = ?");
            $checkRole->bind_param("i", $id_rol);
            $checkRole->execute();
            $roleResult = $checkRole->get_result();

            if ($roleResult->num_rows === 0) {
                echo "
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        title: 'Error',
                        text: 'El rol seleccionado no es válido.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                });
                </script>";
            } else {
                // Si hubo error de validación de contraseña, no intentar UPDATE
                if ($validation_error) {
                    // no hacemos nada; el formulario se mostrará con mensajes
                } elseif (!validarEmailPermitido($email)) {
                    echo "<script>document.addEventListener('DOMContentLoaded', function(){Swal.fire({title:'Correo inválido',text:'Solo se permiten dominios: @gmail.com, @hotmail.com, @outlook.com, @yahoo.com, @icloud.com.',icon:'error',confirmButtonText:'Cerrar'});});</script>";
                    $validation_error = true;
                } else {
                    // Preparar UPDATE (con o sin contraseña)
                    if ($password) {
                        $pass_hash = password_hash($password, PASSWORD_DEFAULT);
                        $sql_update = "UPDATE usuarios
                                       SET nombre=?, email=?, usuario=?, password=?, id_rol=?, estatus=?, pregunta1=?, respuesta1=?, pregunta2=?, respuesta2=?
                                       WHERE id=?";
                        $stmt = $conexion->prepare($sql_update);
                        $stmt->bind_param(
                            "ssssisssssi",
                            $nombre,
                            $email,
                            $usuario_name,
                            $pass_hash,
                            $id_rol,
                            $estatus,
                            $pregunta1,
                            $respuesta1_hashed,
                            $pregunta2,
                            $respuesta2_hashed,
                            $id
                        );
                    } else {
                        $sql_update = "UPDATE usuarios
                                       SET nombre=?, email=?, usuario=?, id_rol=?, estatus=?, pregunta1=?, respuesta1=?, pregunta2=?, respuesta2=?
                                       WHERE id=?";
                        $stmt = $conexion->prepare($sql_update);
                        $stmt->bind_param(
                            "ssssissssi",
                            $nombre,
                            $email,
                            $usuario_name,
                            $id_rol,
                            $estatus,
                            $pregunta1,
                            $respuesta1_hashed,
                            $pregunta2,
                            $respuesta2_hashed,
                            $id
                        );
                    }
                }

                // Ejecutar solo UNA vez y manejar resultado (solo si no hubo error de validación)
               if (!$validation_error) {
                   if ($stmt->execute()) {
                    $descripcion_aud = "Usuario actualizado - " . usuariosFormatearIdentidad($nombre, $usuario_name, $email);
                    $estadoAud = ((int)$estatus === 1) ? 'activo' : 'inactivo';
                    usuariosRegistrarAuditoria($conexion, 'actualizar', intval($id), $descripcion_aud, $estadoAud);

                    $GLOBALS['globalJS'] .= "
                        Swal.fire({
                            title: '¡Actualizado!',
                            text: 'El usuario se actualizó correctamente.',
                            icon: 'success',
                            confirmButtonText: 'Aceptar'
                        }).then(() => {
                            window.location.href='?page=dashboard&section=usuarios';
                        });
                    ";

                    // NO USAR exit()
                    // NO usar return que detenga HTML

                   } else {
                       // Error al ejecutar
                       $errorMsg = addslashes($stmt->error);
                       $GLOBALS['globalJS'] .= "
                       Swal.fire({
                           title: 'Error',
                           text: 'Error al actualizar usuario: {$errorMsg}',
                           icon: 'error'
                       });
                       ";
                       return;

                       // no exit; mostramos formulario otra vez
                   }
               }
            } // end role exists
        } // end validacion campos
    } // end POST

    // Mostrar formulario (valores actuales en $user)
    ?>
    <style>
    /* Estilos para el Tooltip dinámico en editar usuario */
    .help-tooltip {
        position: relative;
        display: inline-block;
        cursor: help;
        margin-left: 5px;
        color: #2c6fbb;
    }
    .help-tooltip .tooltip-text {
        visibility: hidden;
        width: 200px;
        background-color: #333;
        color: #fff;
        text-align: left;
        border-radius: 6px;
        padding: 10px;
        position: absolute;
        z-index: 100;
        bottom: 125%;
        left: 50%;
        transform: translateX(-50%);
        opacity: 0;
        transition: opacity 0.3s;
        font-size: 0.75rem;
        box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }
    .help-tooltip:hover .tooltip-text {
        visibility: visible;
        opacity: 1;
    }
    </style>

    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-user-edit"></i> Editar Usuario</h2>
            <a href="?page=dashboard&section=usuarios" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>
 <div class="obligatorio-text">* Campos obligatorios</div>

        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(5, minmax(0, 1fr));">

                <div class="form-group-usuarios">
                    <label for="nombre"><i class="fas fa-user"></i> Nombre <span class="required-asterisk">*</span>:</label>
                    <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($user['nombre']) ?>" required>
                </div>

                <div class="form-group-usuarios">
                    <label for="correo"><i class="fas fa-envelope"></i> Correo <span class="required-asterisk">*</span>:</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>

                <div class="form-group-usuarios">
                    <label for="usuario"><i class="fas fa-user-tag"></i> Usuario <span class="required-asterisk">*</span>:</label>
                    <input type="text" id="usuario" name="usuario" value="<?= htmlspecialchars($user['usuario']) ?>" required>
                </div>

                <div class="form-group-usuarios">
                    <label for="password">
                        <i class="fas fa-lock"></i>
                        Contraseña (dejar en blanco si no cambia):
                        <span class="help-tooltip">
                            <i class="fas fa-question-circle"></i>
                            <span class="tooltip-text">
                                <b>Requisitos:</b><br>
                                • Mínimo 9 caracteres<br>
                                • 2 Mayúsculas / 2 Minúsculas<br>
                                • 2 Números / 2 Símbolos (@#$%.,)
                            </span>
                        </span>
                    </label>
                    <input type="password" id="password" name="password">
                </div>

                <div class="form-group-usuarios">
                    <label for="password_confirm"><i class="fas fa-check-circle"></i> Confirmar contraseña (dejar en blanco si no cambia):</label>
                    <input type="password" id="password_confirm" name="password_confirm" placeholder="Dejar en blanco para conservar la contraseña actual">
                </div>

                <div class="form-group-usuarios">
                    <label for="rol"><i class="fas fa-user-shield"></i> Rol <span class="required-asterisk">*</span>:</label>
                    <select id="rol" name="rol" required>
                        <option value="">Seleccionar Rol</option>
                        <!-- <option value="1" <?= $user['id_rol'] == 1 ? 'selected' : '' ?>>Administrador</option> -->
                        <option value="2" <?= $user['id_rol'] == 2 ? 'selected' : '' ?>>Recepcionista</option>
                        <option value="3" <?= $user['id_rol'] == 3 ? 'selected' : '' ?>>Técnico</option>
                    </select>
                </div>


                <div class="form-group-usuarios">
                    <label for="pregunta1"><i class="fas fa-question-circle"></i> Pregunta de seguridad 1:</label>
                    <select id="pregunta1" name="pregunta1" required>
                        <option value="">Seleccione una pregunta...</option>
                        <option value="¿Cuál es el nombre de tu mascota?" <?= (($user['pregunta1'] ?? '') === '¿Cuál es el nombre de tu mascota?') ? 'selected' : '' ?>>¿Cuál es el nombre de tu mascota?</option>
                        <option value="¿En qué ciudad naciste?" <?= (($user['pregunta1'] ?? '') === '¿En qué ciudad naciste?') ? 'selected' : '' ?>>¿En qué ciudad naciste?</option>
                        <option value="¿Cuál es tu comida favorita?" <?= (($user['pregunta1'] ?? '') === '¿Cuál es tu comida favorita?') ? 'selected' : '' ?>>¿Cuál es tu comida favorita?</option>
                        <option value="¿Cuál fue tu primer empleo?" <?= (($user['pregunta1'] ?? '') === '¿Cuál fue tu primer empleo?') ? 'selected' : '' ?>>¿Cuál fue tu primer empleo?</option>
                        <option value="¿Cuál es el segundo nombre de tu madre?" <?= (($user['pregunta1'] ?? '') === '¿Cuál es el segundo nombre de tu madre?') ? 'selected' : '' ?>>¿Cuál es el segundo nombre de tu madre?</option>
                        <?php if (!empty($user['pregunta1']) && !in_array($user['pregunta1'], ['¿Cuál es el nombre de tu mascota?', '¿En qué ciudad naciste?', '¿Cuál es tu comida favorita?', '¿Cuál fue tu primer empleo?', '¿Cuál es el segundo nombre de tu madre?'], true)): ?>
                            <option value="<?= htmlspecialchars($user['pregunta1']) ?>" selected><?= htmlspecialchars($user['pregunta1']) ?> (actual)</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="respuesta1"><i class="fas fa-comment-dots"></i> Respuesta 1:</label>
                    <input type="text" id="respuesta1" name="respuesta1" value="" placeholder="Dejar en blanco para conservar la respuesta actual">
                </div>

                <div class="form-group-usuarios">
                    <label for="pregunta2"><i class="fas fa-question-circle"></i> Pregunta de seguridad 2:</label>
                    <select id="pregunta2" name="pregunta2" required>
                        <option value="">Seleccione una pregunta...</option>
                        <option value="¿Cuál es el nombre de tu primer escuela?" <?= (($user['pregunta2'] ?? '') === '¿Cuál es el nombre de tu primer escuela?') ? 'selected' : '' ?>>¿Cuál es el nombre de tu primer escuela?</option>
                        <option value="¿Cómo se llama tu abuela?" <?= (($user['pregunta2'] ?? '') === '¿Cómo se llama tu abuela?') ? 'selected' : '' ?>>¿Cómo se llama tu abuela?</option>
                        <option value="¿Cuál es tu deporte favorito?" <?= (($user['pregunta2'] ?? '') === '¿Cuál es tu deporte favorito?') ? 'selected' : '' ?>>¿Cuál es tu deporte favorito?</option>
                        <option value="¿Cuál es tu película favorita?" <?= (($user['pregunta2'] ?? '') === '¿Cuál es tu película favorita?') ? 'selected' : '' ?>>¿Cuál es tu película favorita?</option>
                        <option value="¿Cuál es tu ciudad favorita?" <?= (($user['pregunta2'] ?? '') === '¿Cuál es tu ciudad favorita?') ? 'selected' : '' ?>>¿Cuál es tu ciudad favorita?</option>
                        <?php if (!empty($user['pregunta2']) && !in_array($user['pregunta2'], ['¿Cuál es el nombre de tu primer escuela?', '¿Cómo se llama tu abuela?', '¿Cuál es tu deporte favorito?', '¿Cuál es tu película favorita?', '¿Cuál es tu ciudad favorita?'], true)): ?>
                            <option value="<?= htmlspecialchars($user['pregunta2']) ?>" selected><?= htmlspecialchars($user['pregunta2']) ?> (actual)</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="respuesta2"><i class="fas fa-comment-dots"></i> Respuesta 2:</label>
                    <input type="text" id="respuesta2" name="respuesta2" value="" placeholder="Dejar en blanco para conservar la respuesta actual">
                </div>

                <div class="form-group-usuarios">
    <label for="estatus"><i class="fas fa-check-circle"></i> Estado de la cuenta:</label>
    <select id="estatus" name="estatus" required>
        <option value="1" <?= $user['estatus'] == 1 ? 'selected' : '' ?>>Activo</option>
        <option value="0" <?= $user['estatus'] == 0 ? 'selected' : '' ?>>Inactivo</option>
    </select>
</div>


            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Actualizar Usuario</button>
                <a href="?page=dashboard&section=usuarios" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
    <?php
} // end function

function viewUser($conexion, $id) {

    if (!isLoggedIn() || ($_SESSION['id_rol'] ?? 0) != 1) {
        header("Location: ../../login.php");
        exit;
    }

    $sql = "SELECT u.id, u.nombre, u.usuario, u.email, u.fecha_registro, u.estatus, u.pregunta1, u.pregunta2, r.nombre AS rol_nombre
            FROM usuarios u
            LEFT JOIN roles r ON u.id_rol = r.id
            WHERE u.id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $user = $resultado->fetch_assoc();

    if (!$user) {
        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'error',
            title: 'Usuario no encontrado',
            text: 'No se encontró el usuario solicitado.'
        }).then(() => {
            window.location.href='?page=dashboard&section=usuarios';
        });";
        return;
    }

    $estatus_val = (int)($user['estatus'] ?? 0);
    $estado_cuenta = ($estatus_val === 1) ? 'Activo' : 'Inactivo';
    $fecha_registro = !empty($user['fecha_registro']) ? date('d/m/Y h:i A', strtotime($user['fecha_registro'])) : 'N/D';
    ?>

    <div class="form-container">
        <div class="page-header">
            <h2><i class="fas fa-eye"></i> Información del Usuario</h2>
            <a href="?page=dashboard&section=usuarios" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>

        <div class="form-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
            <div class="form-group-usuarios">
                <label><i class="fas fa-user"></i> Nombre</label>
                <input type="text" value="<?= htmlspecialchars((string)$user['nombre']) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-user-tag"></i> Usuario</label>
                <input type="text" value="<?= htmlspecialchars((string)$user['usuario']) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-envelope"></i> Correo</label>
                <input type="text" value="<?= htmlspecialchars((string)$user['email']) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-user-shield"></i> Rol</label>
                <input type="text" value="<?= htmlspecialchars((string)($user['rol_nombre'] ?? 'Sin rol')) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-check-circle"></i> Estado</label>
                <input type="text" value="<?= htmlspecialchars($estado_cuenta) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-calendar-alt"></i> Fecha de Registro</label>
                <input type="text" value="<?= htmlspecialchars($fecha_registro) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>
        </div>

        <div class="form-actions">
            <a href="?page=dashboard&section=usuarios&action=edit&id=<?= (int)$user['id'] ?>" class="btn btn-edit">
                <i class="fas fa-edit"></i> Editar Información
            </a>
        </div>
    </div>

    <?php
}

function toggleUserStatus($conexion, $id) {

    if (!isLoggedIn() || ($_SESSION['id_rol'] ?? 0) != 1) {
        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'error',
            title: 'Permiso denegado',
            text: 'No tienes permisos para realizar esta acción.'
        });";
        return;
    }

    $id = intval($id);
    if ($id <= 0) {
        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'ID de usuario inválido.'
        }).then(() => {
            window.location.href='?page=dashboard&section=usuarios';
        });";
        return;
    }

    $current_user_id = intval($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);
    if ($current_user_id > 0 && $id === $current_user_id) {
        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'warning',
            title: 'Acción no permitida',
            text: 'No puedes cambiar el estado de tu propio usuario.'
        }).then(() => {
            window.location.href='?page=dashboard&section=usuarios';
        });";
        return;
    }

    $stmt = $conexion->prepare("SELECT estatus, nombre, usuario, email FROM usuarios WHERE id = ? LIMIT 1");
    if (!$stmt) {
        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'No se pudo verificar el usuario.'
        }).then(() => {
            window.location.href='?page=dashboard&section=usuarios';
        });";
        return;
    }

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res ? $res->fetch_assoc() : null;

    if (!$user) {
        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'El usuario no existe.'
        }).then(() => {
            window.location.href='?page=dashboard&section=usuarios';
        });";
        return;
    }

    $nuevo_estatus = ((int)$user['estatus'] === 1) ? 0 : 1;
    $stmtUpd = $conexion->prepare("UPDATE usuarios SET estatus = ? WHERE id = ?");
    if (!$stmtUpd) {
        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'No se pudo actualizar el estado del usuario.'
        }).then(() => {
            window.location.href='?page=dashboard&section=usuarios';
        });";
        return;
    }

    $stmtUpd->bind_param("ii", $nuevo_estatus, $id);
    if ($stmtUpd->execute()) {
        $estadoAud = ($nuevo_estatus === 1) ? 'activo' : 'inactivo';
        $descripcion_aud = "Cambio de estado de usuario " . usuariosFormatearIdentidad($user['nombre'] ?? '', $user['usuario'] ?? '', $user['email'] ?? '') . " a " . $estadoAud;
        usuariosRegistrarAuditoria($conexion, 'cambiar_estado', intval($id), $descripcion_aud, $estadoAud);

        $msg = ($nuevo_estatus === 1) ? 'Usuario activado correctamente.' : 'Usuario desactivado correctamente.';
        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'success',
            title: 'Actualizado',
            text: '" . addslashes($msg) . "'
        }).then(() => {
            window.location.href='?page=dashboard&section=usuarios';
        });";
    } else {
        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'No se pudo actualizar el estado del usuario.'
        }).then(() => {
            window.location.href='?page=dashboard&section=usuarios';
        });";
    }
}

function deleteUser($conexion, $id) {

    if (!isLoggedIn() || $_SESSION['id_rol'] != 1) {
        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'error',
            title: 'Permiso denegado',
            text: 'No tienes permisos para realizar esta acción.'
        });";
        return;
    }

    if ($id == $_SESSION['user_id']) {
        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'error',
            title: 'Acción no permitida',
            text: 'No puedes eliminar tu propio usuario.'
        }).then(() => {
            window.location.href='?page=dashboard&section=usuarios';
        });";
        return;
    }

    // Verificar existencia
    $check = $conexion->prepare("SELECT id, nombre, usuario, email FROM usuarios WHERE id = ?");
    $check->bind_param("i", $id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows == 0) {
        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'El usuario no existe.'
        }).then(() => {
            window.location.href='?page=dashboard&section=usuarios';
        });";
        return;
    }

    $usuario_eliminar = $result->fetch_assoc();

    // Tablas relacionadas
    $tablas_relacionadas = [
        "auditoria" => "usuario_id",
        "resultados" => "usuario_analista_id",
        "citas" => "usuario_id",
        "movimientos_inventario" => "usuario_id"
    ];

    foreach ($tablas_relacionadas as $tabla => $campo) {

        $tabla_segura = $conexion->real_escape_string($tabla);
        $checkTabla = $conexion->query("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $tabla_segura . "' LIMIT 1");

        if (!$checkTabla || $checkTabla->num_rows === 0) {
            continue;
        }

        $sql = "SELECT COUNT(*) AS total FROM $tabla WHERE $campo = ?";
        $stmt = $conexion->prepare($sql);

        if (!$stmt) continue;

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();

        if ($res['total'] > 0) {
            $GLOBALS['globalJS'] .= "
            Swal.fire({
                icon: 'error',
                title: 'No se puede eliminar',
                text: 'El usuario tiene registros relacionados en la tabla: $tabla.'
            }).then(() => {
                window.location.href='?page=dashboard&section=usuarios';
            });";
            return;
        }
    }

    // Eliminar
    $sql = "DELETE FROM usuarios WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $descripcion_aud = "Usuario eliminado - " . usuariosFormatearIdentidad($usuario_eliminar['nombre'] ?? '', $usuario_eliminar['usuario'] ?? '', $usuario_eliminar['email'] ?? '');
        usuariosRegistrarAuditoria($conexion, 'eliminar', intval($id), $descripcion_aud, 'eliminado');

        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'success',
            title: 'Usuario eliminado',
            text: 'El usuario fue eliminado correctamente.'
        }).then(() => {
            window.location.href='?page=dashboard&section=usuarios';
        });";

    } else {

        $GLOBALS['globalJS'] .= "
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Hubo un problema al eliminar el usuario.'
        }).then(() => {
            window.location.href='?page=dashboard&section=usuarios';
        });";
    }
}
