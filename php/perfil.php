<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

/* ============================================================
   VER PERFIL DEL USUARIO
   ============================================================ */
function verPerfil($conexion, $usuario_id) {

    if (!$usuario_id) {
        echo "<div class='alert alert-error'>Error: No se pudo identificar al usuario.</div>";
        return;
    }

    $stmt = $conexion->prepare("SELECT id, nombre, usuario, email, fecha_registro, id_rol, estatus 
                                FROM usuarios 
                                WHERE id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $usuario = $resultado->fetch_assoc();

    if (!$usuario) {
        echo "<div class='alert alert-error'>Usuario no encontrado.</div>";
        return;
    }

    // Determinar clase del badge según rol
    $rol_nombre = "";
    $badgeClass = "";

    switch ($usuario['id_rol']) {
        case 1:
            $rol_nombre = "Administrador";
            $badgeClass = "role_administrador";
            break;
        case 2:
            $rol_nombre = "Recepcionista";
            $badgeClass = "role_recepcionista";
            break;
        case 3:
            $rol_nombre = "Técnico";
            $badgeClass = "role_tecnico";
            break;
        default:
            $rol_nombre = "Usuario";
            $badgeClass = "role_tecnico";
    }

    $estatus_val = (int)($usuario['estatus'] ?? 1);
    if ($estatus_val === 0) {
        $estado_cuenta = "Inactiva";
    } elseif ($estatus_val === 2) {
        $estado_cuenta = "Bloqueada";
    } else {
        $estado_cuenta = "Activa";
    }
    ?>

    <style>
    .card-manual::before { background: linear-gradient(90deg, #9b59b6, #8e44ad); }
    .card-manual .config-icon { background: linear-gradient(135deg, #9b59b6, #8e44ad); }
    .card-manual .config-badge { color: #9b59b6; }

    /* Perfil: versión más compacta para la sección de información personal */
    .profile-info-section .section-title {
        font-size: 1.1rem;
        margin-bottom: 14px;
    }
    .profile-info-section .profile-info-grid {
        gap: 12px;
    }
    .profile-info-section .info-item-card {
        padding: 14px;
        min-height: 86px;
    }
    .profile-info-section .info-item-icon {
        width: 42px;
        height: 42px;
        font-size: 1rem;
    }
    .profile-info-section .info-item-content h4 {
        font-size: 0.86rem;
        margin-bottom: 4px;
    }
    .profile-info-section .info-item-content span {
        font-size: 0.88rem;
    }
    </style>

    <div class="profile-home">

        <div class="profile-welcome-card">
            <div class="profile-welcome-content">
                <h1>Mi Perfil</h1>
                <div class="profile-lab-name">Gestiona tu seguridad y revisa tu información personal</div>
            </div>
            <div class="profile-welcome-graphic">
                <i class="fas fa-user-cog"></i>
            </div>
        </div>

        <div class="profile-config-section">
            <h2 class="section-title"><i class="fas fa-shield-alt"></i> Configuración de Seguridad</h2>

            <div class="profile-config-grid">
                <a href="?page=dashboard&section=perfil&action=cambiar_password" class="config-card card-password">
                    <div class="config-content">
                        <div class="config-icon"><i class="fas fa-key"></i></div>
                        <div class="config-info">
                            <h3>Cambiar Contraseña</h3>
                            <p>Actualiza tu contraseña de acceso al sistema</p>
                        </div>
                    </div>
                    <div class="config-badge">Recomendado</div>
                </a>

                <a href="?page=dashboard&section=perfil&action=preguntas_seguridad" class="config-card card-security">
                    <div class="config-content">
                        <div class="config-icon"><i class="fas fa-question-circle"></i></div>
                        <div class="config-info">
                            <h3>Preguntas de Seguridad</h3>
                            <p>Configura preguntas para recuperar tu cuenta</p>
                        </div>
                    </div>
                    <div class="config-badge">Importante</div>
                </a>

                <a href="manuales/descargar_manual.php" class="config-card card-manual">
                    <div class="config-content">
                        <div class="config-icon"><i class="fas fa-book-open"></i></div>
                        <div class="config-info">
                            <h3>Manual de Usuario</h3>
                            <p>Descarga el manual correspondiente al rol con el que iniciaste sesión</p>
                        </div>
                    </div>
                    <div class="config-badge">PDF</div>
                </a>
            </div>
        </div>

        <div class="profile-info-section">
            <h2 class="section-title"><i class="fas fa-user"></i> Información Personal</h2>

            <div class="profile-info-grid">

                <div class="info-item-card info-user">
                    <div class="info-item-icon"><i class="fas fa-user"></i></div>
                    <div class="info-item-content">
                        <h4>Nombre Completo</h4>
                        <span><?= htmlspecialchars($usuario['nombre']) ?></span>
                    </div>
                </div>

                <div class="info-item-card info-email">
                    <div class="info-item-icon"><i class="fas fa-envelope"></i></div>
                    <div class="info-item-content">
                        <h4>Correo Electrónico</h4>
                        <span><?= htmlspecialchars($usuario['email']) ?></span>
                    </div>
                </div>

                <div class="info-item-card info-role">
                    <div class="info-item-icon"><i class="fas fa-user-tag"></i></div>
                    <div class="info-item-content">
                        <h4>Usuario</h4>
                        <span><?= htmlspecialchars($usuario['usuario']) ?></span>
                    </div>
                </div>

                <div class="info-item-card info-role">
                    <div class="info-item-icon"><i class="fas fa-user-shield"></i></div>
                    <div class="info-item-content">
                        <h4>Rol del Usuario</h4>
                        <span><?= htmlspecialchars($rol_nombre) ?></span>
                    </div>
                </div>

                <div class="info-item-card info-date">
                    <div class="info-item-icon"><i class="fas fa-calendar-alt"></i></div>
                    <div class="info-item-content">
                        <h4>Fecha de Registro</h4>
                        <span><?= date('d/m/Y', strtotime($usuario['fecha_registro'])) ?></span>
                    </div>
                </div>

                <div class="info-item-card info-status">
                    <div class="info-item-icon"><i class="fas fa-check-circle"></i></div>
                    <div class="info-item-content">
                        <h4>Estado de la Cuenta</h4>
                        <span><?= htmlspecialchars($estado_cuenta) ?></span>
                    </div>
                </div>

            </div>

            <div class="form-actions" style="margin-top: 14px;">
                <a href="?page=dashboard&section=perfil&action=editar_info" class="btn btn-edit">
                    <i class="fas fa-user-edit"></i> Editar mi información
                </a>
            </div>
        </div>
    </div>

<?php
}

/* ============================================================
   EDITAR MI INFORMACIÓN
   ============================================================ */
function editarMiInformacion($conexion, $usuario_id) {

    if (!$usuario_id) {
        $GLOBALS['globalJS'] .= "Swal.fire({icon:'error',title:'Error',text:'No se pudo identificar al usuario.'});";
        return;
    }

    $stmt = $conexion->prepare("SELECT id, nombre, usuario, email FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $usuario = $res->fetch_assoc();

    if (!$usuario) {
        $GLOBALS['globalJS'] .= "Swal.fire({icon:'error',title:'Error',text:'Usuario no encontrado.'}).then(()=>{window.location='?page=dashboard&section=perfil';});";
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = trim($_POST['nombre'] ?? '');
        $usuario_login = trim($_POST['usuario'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($nombre === '' || $usuario_login === '' || $email === '') {
            $GLOBALS['globalJS'] .= "Swal.fire({icon:'warning',title:'Campos requeridos',text:'Todos los campos son obligatorios.'});";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $GLOBALS['globalJS'] .= "Swal.fire({icon:'error',title:'Correo inválido',text:'Ingrese un correo electrónico válido.'});";
        } else {
            $stmtDup = $conexion->prepare("SELECT id FROM usuarios WHERE (usuario = ? OR email = ?) AND id <> ? LIMIT 1");
            $stmtDup->bind_param("ssi", $usuario_login, $email, $usuario_id);
            $stmtDup->execute();
            $dupRes = $stmtDup->get_result();

            if ($dupRes && $dupRes->num_rows > 0) {
                $GLOBALS['globalJS'] .= "Swal.fire({icon:'error',title:'Datos en uso',text:'El usuario o correo ya está registrado.'});";
            } else {
                $stmtUp = $conexion->prepare("UPDATE usuarios SET nombre = ?, usuario = ?, email = ? WHERE id = ?");
                $stmtUp->bind_param("sssi", $nombre, $usuario_login, $email, $usuario_id);

                if ($stmtUp->execute()) {
                    if (session_status() === PHP_SESSION_NONE) { session_start(); }
                    $_SESSION['nombre'] = $nombre;
                    $_SESSION['usuario'] = $usuario_login;

                    $GLOBALS['globalJS'] .= "Swal.fire({icon:'success',title:'Actualizado',text:'Tu información fue actualizada correctamente.'}).then(()=>{window.location='?page=dashboard&section=perfil';});";

                    $usuario['nombre'] = $nombre;
                    $usuario['usuario'] = $usuario_login;
                    $usuario['email'] = $email;
                } else {
                    $GLOBALS['globalJS'] .= "Swal.fire({icon:'error',title:'Error',text:'No se pudo actualizar la información.'});";
                }
            }
        }
    }
    ?>

    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-user-edit"></i> Editar Mi Información</h2>
            <a href="?page=dashboard&section=perfil" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

         <div class="obligatorio-text">* Campos obligatorios</div>


        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
                <div class="form-group-usuarios">
                    <label><i class="fas fa-user"></i> Nombre <span class="required-asterisk">*</span></label>
                    <input type="text" name="nombre" value="<?= htmlspecialchars($usuario['nombre'] ?? '') ?>" required>
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-user-tag"></i> Usuario <span class="required-asterisk">*</span></label>
                    <input type="text" name="usuario" value="<?= htmlspecialchars($usuario['usuario'] ?? '') ?>" required>
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-envelope"></i> Correo <span class="required-asterisk">*</span></label>
                    <input type="email" name="email" value="<?= htmlspecialchars($usuario['email'] ?? '') ?>" required>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary"><i class="fas fa-save"></i> Guardar Cambios</button>
            </div>
        </form>
    </div>

<?php
}

/* ============================================================
   CAMBIAR CONTRASEÑA
   ============================================================ */
function cambiarPassword($conexion, $usuario_id) {

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $password_actual = $_POST['password_actual'];
        $nueva_password = $_POST['nueva_password'];
        $confirmar_password = $_POST['confirmar_password'];

        // Obtener contraseña actual
        $stmt = $conexion->prepare("SELECT password FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $usuario = $result->fetch_assoc();

        if (!$usuario) {
            $GLOBALS['globalJS'] .= "Swal.fire({icon:'error',title:'Error',text:'Usuario no encontrado.'});";
        } 
        else if (!password_verify($password_actual, $usuario['password'])) {
            $GLOBALS['globalJS'] .= "Swal.fire({icon:'error',title:'Error',text:'La contraseña actual es incorrecta.'});";
        } 
        else if ($nueva_password !== $confirmar_password) {
            $GLOBALS['globalJS'] .= "Swal.fire({icon:'error',title:'Error',text:'Las contraseñas nuevas no coinciden.'});";
        } 
        else if (strlen($nueva_password) < 6) {
            $GLOBALS['globalJS'] .= "Swal.fire({icon:'error',title:'Error',text:'La contraseña debe tener al menos 6 caracteres.'});";
        } 
        else {

            $nueva_hash = password_hash($nueva_password, PASSWORD_DEFAULT);

            $stmt2 = $conexion->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
            $stmt2->bind_param("si", $nueva_hash, $usuario_id);

            if ($stmt2->execute()) {
                $GLOBALS['globalJS'] .= "
                    Swal.fire({
                        icon:'success',
                        title:'Éxito',
                        text:'Contraseña actualizada correctamente.'
                    }).then(()=>{ window.location='?page=dashboard&section=perfil'; });
                ";
            } else {
                $GLOBALS['globalJS'] .= "Swal.fire({icon:'error',title:'Error',text:'No se pudo actualizar la contraseña.'});";
            }
        }
    }
    ?>

    <div class="profile-home">

        <div class="profile-welcome-card">
            <div class="profile-welcome-content">
                <h1>Cambiar Contraseña</h1>
                <div class="profile-lab-name">Actualiza tu contraseña de acceso</div>
            </div>
            <div class="profile-welcome-graphic">
                <i class="fas fa-lock"></i>
            </div>
        </div>

        <div class="profile-info-section">

            <div class="profile-form-header">
                <h2><i class="fas fa-key"></i> Cambiar Contraseña</h2>
                <a href="?page=dashboard&section=perfil" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
            </div>

            <form method="POST" class="user-form">

                <div class="form-grid">
                    <div class="form-group-usuarios full-width">
                        <label>Contraseña Actual *</label>
                        <input type="password" name="password_actual" required>
                    </div>

                    <div class="form-group-usuarios">
                        <label>Nueva Contraseña *</label>
                        <input type="password" name="nueva_password" minlength="6" required>
                    </div>

                    <div class="form-group-usuarios">
                        <label>Confirmar Nueva Contraseña *</label>
                        <input type="password" name="confirmar_password" minlength="6" required>
                    </div>
                </div>

                <div class="form-actions">
                    <button class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
                </div>

            </form>
        </div>
    </div>

<?php
}

/* ============================================================
   PREGUNTAS DE SEGURIDAD
   ============================================================ */
function gestionarPreguntasSeguridad($conexion, $usuario_id) {

    // Obtener datos actuales
    $stmt = $conexion->prepare("SELECT pregunta1, pregunta2 FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $usuario = $stmt->get_result()->fetch_assoc();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $p1 = trim($_POST['pregunta1']);
        $r1 = trim($_POST['respuesta1']);
        $p2 = trim($_POST['pregunta2']);
        $r2 = trim($_POST['respuesta2']);

        if (!$p1 || !$r1 || !$p2 || !$r2) {
            $GLOBALS['globalJS'] .= "Swal.fire({icon:'error',title:'Error',text:'Todos los campos son obligatorios.'});";
        } 
        else {

            // Encriptar respuestas
            $r1_hash = password_hash(strtolower($r1), PASSWORD_DEFAULT);
            $r2_hash = password_hash(strtolower($r2), PASSWORD_DEFAULT);

            $stmt2 = $conexion->prepare("
                UPDATE usuarios 
                SET pregunta1=?, respuesta1=?, pregunta2=?, respuesta2=? 
                WHERE id=?
            ");
            $stmt2->bind_param("ssssi", $p1, $r1_hash, $p2, $r2_hash, $usuario_id);

            if ($stmt2->execute()) {
                $GLOBALS['globalJS'] .= "
                    Swal.fire({
                        icon:'success',
                        title:'Éxito',
                        text:'Preguntas de seguridad actualizadas.'
                    }).then(()=>{ window.location='?page=dashboard&section=perfil'; });
                ";
            }
            else {
                $GLOBALS['globalJS'] .= "Swal.fire({icon:'error',title:'Error',text:'No se pudieron guardar las preguntas.'});";
            }
        }
    }
    ?>

    <div class="profile-home">

        <div class="profile-welcome-card">
            <div class="profile-welcome-content">
                <h1>Preguntas de Seguridad</h1>
            </div>
            <div class="profile-welcome-graphic"><i class="fas fa-question-circle"></i></div>
        </div>

        <div class="profile-info-section">

            <div class="profile-form-header">
                <h2><i class="fas fa-shield-alt"></i> Preguntas de Seguridad</h2>
                <a href="?page=dashboard&section=perfil" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
            </div>

            <form method="POST" class="user-form">

                <div class="form-grid">

                    <div class="form-group-usuarios full-width">
                        <label>Pregunta de Seguridad 1 *</label>
                        <select name="pregunta1" required>
                            <option value="">Seleccione</option>
                            <option <?= ($usuario['pregunta1']=="¿Cuál es el nombre de tu mascota?")?"selected":"" ?>>¿Cuál es el nombre de tu mascota?</option>
                            <option <?= ($usuario['pregunta1']=="¿En qué ciudad naciste?")?"selected":"" ?>>¿En qué ciudad naciste?</option>
                            <option <?= ($usuario['pregunta1']=="¿Cuál es tu comida favorita?")?"selected":"" ?>>¿Cuál es tu comida favorita?</option>
                        </select>
                    </div>

                    <div class="form-group-usuarios full-width">
                        <label>Respuesta 1 *</label>
                        <input type="text" name="respuesta1" required>
                    </div>

                    <div class="form-group-usuarios full-width">
                        <label>Pregunta de Seguridad 2 *</label>
                        <select name="pregunta2" required>
                            <option value="">Seleccione</option>
                            <option <?= ($usuario['pregunta2']=="¿Cuál es el nombre de tu primer escuela?")?"selected":"" ?>>¿Cuál es el nombre de tu primer escuela?</option>
                            <option <?= ($usuario['pregunta2']=="¿Cómo se llama tu abuela?")?"selected":"" ?>>¿Cómo se llama tu abuela?</option>
                            <option <?= ($usuario['pregunta2']=="¿Cuál es tu deporte favorito?")?"selected":"" ?>>¿Cuál es tu deporte favorito?</option>
                        </select>
                    </div>

                    <div class="form-group-usuarios full-width">
                        <label>Respuesta 2 *</label>
                        <input type="text" name="respuesta2" required>
                    </div>

                </div>

                <div class="form-actions">
                    <button class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
                </div>

            </form>
        </div>
    </div>

<?php
}

/* ============================================================
   MANUAL DE USUARIO
   ============================================================ */
function mostrarManualUsuario($conexion, $usuario_id) {
    ?>

    <div class="profile-home">

        <div class="profile-welcome-card">
            <div class="profile-welcome-content">
                <h1>Manual de Usuario</h1>
                <div class="profile-lab-name">Guía básica para operar el sistema de laboratorio</div>
            </div>
            <div class="profile-welcome-graphic"><i class="fas fa-book"></i></div>
        </div>

        <div class="profile-info-section">
            <div class="profile-form-header">
                <h2><i class="fas fa-info-circle"></i> Uso Rápido</h2>
                <a href="?page=dashboard&section=perfil" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
            </div>

            <div class="profile-info-grid">
                <div class="info-item-card info-user">
                    <div class="info-item-icon"><i class="fas fa-sign-in-alt"></i></div>
                    <div class="info-item-content">
                        <h4>1. Inicio de sesión</h4>
                        <span>Ingresa con tu usuario y contraseña. Si fallas 3 veces, recupera acceso desde “¿Olvidaste tu contraseña?”.</span>
                    </div>
                </div>

                <div class="info-item-card info-role">
                    <div class="info-item-icon"><i class="fas fa-layer-group"></i></div>
                    <div class="info-item-content">
                        <h4>2. Flujo recomendado</h4>
                        <span>Pacientes → Citas → Muestras → Resultados. Usa el menú lateral para navegar entre módulos.</span>
                    </div>
                </div>

                <div class="info-item-card info-email">
                    <div class="info-item-icon"><i class="fas fa-shield-alt"></i></div>
                    <div class="info-item-content">
                        <h4>3. Seguridad</h4>
                        <span>Actualiza tu contraseña periódicamente y configura tus preguntas de seguridad desde esta sección.</span>
                    </div>
                </div>

                <div class="info-item-card info-date">
                    <div class="info-item-icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="info-item-content">
                        <h4>4. Soporte</h4>
                        <span>Si tu cuenta está inactiva por administración, contacta al administrador del sistema.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
}
?>
