<?php
// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/auth.php';

$reset_session_keys = [
    'reset_user_id',
    'reset_user_nombre',
    'reset_user_email',
    'reset_usuario',
    'reset_flash'
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    foreach ($reset_session_keys as $session_key) {
        unset($_SESSION[$session_key]);
    }
}

$error = "";
$success = "";
$usuario_encontrado = false;
$user_data = null;
$usuario = $_POST['usuario'] ?? '';

// Primera parte: verificar usuario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Si ya se verificó el usuario y se eligió método
    if (isset($_POST['metodo'])) {
        $metodo = $_POST['metodo'] ?? 'preguntas';
        $usuario_encontrado = !empty($_SESSION['reset_user_id']);
        $usuario_verificado = $_SESSION['reset_usuario'] ?? '';
        
        if (empty($_SESSION['reset_user_id']) || empty($usuario_verificado) || !hash_equals($usuario_verificado, $usuario)) {
            foreach ($reset_session_keys as $session_key) {
                unset($_SESSION[$session_key]);
            }
            $usuario_encontrado = false;
            $error = "Primero verifica tu usuario para continuar.";
        } elseif (!empty($_SESSION['reset_user_id'])) {
            if ($metodo === 'preguntas') {
                header("Location: ?action=answer_security_questions");
                exit;
            } elseif ($metodo === 'email') {
                if (!empty($_SESSION['reset_user_email'])) {
                    $dispatch = dispatchPasswordResetToken(
                        (int)$_SESSION['reset_user_id'],
                        $_SESSION['reset_user_email'],
                        $_SESSION['reset_user_nombre'],
                        $conexion,
                        false
                    );

                    if ($dispatch['ok']) {
                        $minutes_remaining = (int)$dispatch['minutes_remaining'];

                        if ($dispatch['status'] === 'active') {
                            $_SESSION['reset_flash'] = [
                                'icon' => 'info',
                                'title' => 'Token activo',
                                'text' => "Ya tienes un token vigente. Revisa tu correo o usa el boton de reenviar token. Expira en {$minutes_remaining} minuto(s).",
                            ];
                        } else {
                            $_SESSION['reset_flash'] = [
                                'icon' => 'success',
                                'title' => 'Token enviado',
                                'text' => "Se envio un token de seguridad a tu correo electronico. Expira en {$minutes_remaining} minuto(s).",
                            ];
                        }

                        header("Location: ?action=enter_token");
                        exit;
                    } else {
                        error_log("Error enviando email a: " . $_SESSION['reset_user_email']);
                        $error = $dispatch['message'];
                    }
                } else {
                    $error = "No tienes un email registrado. Usa preguntas de seguridad.";
                }
            }
        }
    } else {
        // Primera vez - verificar usuario
        $sql = "SELECT id, nombre, email, pregunta1, pregunta2 FROM usuarios WHERE usuario = ? AND estatus IN (1,2)";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $user = $resultado->fetch_assoc();

        if ($user) {
            $usuario_encontrado = true;
            $user_data = $user;
            $success = "Usuario verificado. Selecciona un metodo de recuperacion.";
            
            // Guardar en sesión
            $_SESSION['reset_user_id'] = $user['id'];
            $_SESSION['reset_user_nombre'] = $user['nombre'];
            $_SESSION['reset_user_email'] = $user['email'];
            $_SESSION['reset_usuario'] = $usuario;
        } else {
            foreach ($reset_session_keys as $session_key) {
                unset($_SESSION[$session_key]);
            }
            $error = " Usuario no encontrado o inactivo por administración.";
        }
    }
}
?>

<div class="recovery-container">
    <div class="recovery-header">
        <h2><i class="fas fa-key"></i> Recuperar Contraseña</h2>
        <p><?= $usuario_encontrado ? 'Elige un metodo de recuperacion' : 'Ingresa tu usuario para comenzar' ?></p>
    </div>
    
    <form method="POST">
        <?php if(!$usuario_encontrado): ?>
            <!-- PRIMER PASO: Verificar usuario -->
            <div class="form-group">
                <label for="usuario">Usuario</label>
                <div class="input-with-icon">
                    <i class="fas fa-user"></i>
                    <input type="text" id="usuario" name="usuario" required 
                           placeholder="Ingresa tu usuario" autocomplete="username"
                           value="<?= htmlspecialchars($usuario) ?>">
                </div>
            </div>
            
            <button type="submit" class="btn-login">Verificar Usuario</button>
            
        <?php else: ?>
            <!-- SEGUNDO PASO: Elegir método -->
            <input type="hidden" name="usuario" value="<?= htmlspecialchars($usuario ?: ($_SESSION['reset_usuario'] ?? '')) ?>">
            
            <div class="form-group">
                <label for="metodo">Metodo de recuperacion:</label>
                <div class="input-with-icon">
                    <i class="fas fa-shield-alt"></i>
                    <select id="metodo" name="metodo" required class="select-custom">
                        <option value="preguntas">Preguntas de Seguridad</option>
                        <option value="email">Correo Electronico (Token)</option>
                    </select>
                </div>
            </div>
            
            <button type="submit" class="btn-login">Continuar</button>
        <?php endif; ?>
    </form>
    
    <div class="back-link">
        <a href="?action=login"><i class="fas fa-arrow-left"></i> Volver al login</a>
    </div>
</div>

<style>
.select-custom {
    width: 100%;
    padding: 12px 14px 12px 44px;
    border: 1.5px solid #dbe2e8;
    border-radius: 10px;
    font-size: 14px;
    background: #fff;
    color: #2c3e50;
    appearance: none;
    cursor: pointer;
    transition: all 0.3s ease;
}

.select-custom:focus {
    border-color: #2c6fbb;
    box-shadow: 0 0 0 3px rgba(44, 111, 187, 0.15);
    outline: none;
}

.input-with-icon select {
    padding-left: 44px !important;
}
</style>

<script>
// Efectos de interacción
const inputs = document.querySelectorAll('input, select');
inputs.forEach(input => {
    input.addEventListener('focus', function() {
        this.style.boxShadow = '0 0 0 3px rgba(44, 111, 187, 0.15)';
        this.style.borderColor = '#2c6fbb';
    });
    
    input.addEventListener('blur', function() {
        this.style.boxShadow = 'none';
        this.style.borderColor = '#dbe2e8';
    });
});

document.addEventListener('DOMContentLoaded', function() {
<?php if(!empty($success)): ?>
    if (window.Swal) {
        Swal.fire({
            icon: 'success',
            title: 'Usuario verificado',
            text: <?= json_encode(trim($success)) ?>,
            confirmButtonText: 'Aceptar'
        });
    }
<?php endif; ?>

<?php if(!empty($error)): ?>
    if (window.Swal) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: <?= json_encode(trim($error)) ?>,
            confirmButtonText: 'Aceptar'
        });
    }
<?php endif; ?>
});
</script>