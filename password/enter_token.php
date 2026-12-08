<?php
// password/enter_token.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/auth.php';

$error = "";
$flash = $_SESSION['reset_flash'] ?? null;
unset($_SESSION['reset_flash']);
$token = $_GET['token'] ?? '';
$token_lifetime_minutes = getResetTokenLifetimeMinutes();

// Si viene con token por URL (desde el email)
if (!empty($token)) {
    $_POST['token'] = $token;
}

// Verificar si hay una sesión de recuperación activa
if (!isset($_SESSION['reset_user_id'])) {
    header("Location: ?action=forgot_password");
    exit;
}

$token_activo = getActiveResetTokenData((int)$_SESSION['reset_user_id'], $conexion);
$token_vigente = $token_activo ? getResetTokenMinutesRemaining($token_activo['token_expiracion']) : 0;
$token_expiration_iso = $token_activo['token_expiracion'] ?? '';
$token_expiration_timestamp = $token_activo ? strtotime($token_activo['token_expiracion']) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['reenviar_token'])) {
        if (empty($_SESSION['reset_user_email'])) {
            $error = 'No hay un correo disponible para reenviar el token.';
        } else {
            $dispatch = dispatchPasswordResetToken(
                (int)$_SESSION['reset_user_id'],
                $_SESSION['reset_user_email'],
                $_SESSION['reset_user_nombre'] ?? '',
                $conexion,
                true
            );

            if ($dispatch['ok']) {
                $minutes_remaining = (int)$dispatch['minutes_remaining'];
                $_SESSION['reset_flash'] = [
                    'icon' => 'success',
                    'title' => 'Token reenviado',
                    'text' => "Se reenvio el token a tu correo electronico. Expira en {$minutes_remaining} minuto(s).",
                ];
                header('Location: ?action=enter_token');
                exit;
            }

            $error = $dispatch['message'];
        }
    } else {
        $token_ingresado = $_POST['token'] ?? '';
        
        if (empty($token_ingresado)) {
            $error = 'Por favor ingresa el token recibido.';
        } else {
            $user = getActiveResetTokenData((int)$_SESSION['reset_user_id'], $conexion, $token_ingresado);
            
            if ($user) {
                header("Location: ?action=reset_password");
                exit;
            } else {
                $error = 'Token invalido o expirado. Intenta nuevamente o reenvialo.';
            }
        }
    }

    $token_activo = getActiveResetTokenData((int)$_SESSION['reset_user_id'], $conexion);
    $token_vigente = $token_activo ? getResetTokenMinutesRemaining($token_activo['token_expiracion']) : 0;
    $token_expiration_iso = $token_activo['token_expiracion'] ?? '';
    $token_expiration_timestamp = $token_activo ? strtotime($token_activo['token_expiracion']) : 0;
}
?>

<div class="recovery-container">
    <div class="recovery-header">
        <h2><i class="fas fa-key"></i> Verificación de Token</h2>
        <p>Ingresa el token que recibiste en tu correo electrónico</p>
    </div>
    
    <form method="POST">
        <div class="form-group">
            <label for="token">Token de seguridad</label>
            <div class="input-with-icon">
                <i class="fas fa-shield-alt"></i>
              
                <input type="text" id="token" name="token" required 
                    placeholder="Ingresa el token de 6 dígitos"
                    value="<?= htmlspecialchars($_POST['token'] ?? '') ?>"
                    maxlength="6"
                    pattern="[0-9]{6}"
                    title="Token de 6 dígitos numéricos">
            </div>
            <small style="color: #7f8c8d; font-size: 12px; margin-top: 5px; display: block;">
                <span
                    id="token-countdown"
                    data-expiration="<?= htmlspecialchars($token_expiration_iso) ?>"
                    data-expiration-ts="<?= (int)$token_expiration_timestamp ?>"
                >
                    <?php if ($token_vigente > 0): ?>
                        Tiempo restante: <?= $token_vigente ?> minuto(s)
                    <?php else: ?>
                        El token expira en <?= $token_lifetime_minutes ?> minuto(s)
                    <?php endif; ?>
                </span>
            </small>
        </div>
        
        <button type="submit" class="btn-login">Verificar Token</button>
    </form>

    <form method="POST" style="margin-top: 12px;">
        <input type="hidden" name="reenviar_token" value="1">
        <button type="submit" class="btn-login" style="background: #f4f7fb; color: #2c6fbb; border: 1px solid #2c6fbb;">
            Reenviar token
        </button>
    </form>
    
    <div class="back-link" style="margin-top: 20px;">
        <a href="?action=forgot_password"><i class="fas fa-arrow-left"></i> Volver atrás</a> | 
        <a href="?action=login"><i class="fas fa-sign-in-alt"></i> Volver al login</a>
    </div>
</div>

<script>
// Efectos de interacción
const inputs = document.querySelectorAll('input');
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

// Auto-seleccionar el token si viene por URL
document.addEventListener('DOMContentLoaded', function() {
    const tokenInput = document.getElementById('token');
    const countdownElement = document.getElementById('token-countdown');
    if (tokenInput.value) {
        tokenInput.select();
    }

    if (countdownElement) {
        const expirationTimestamp = Number.parseInt(countdownElement.dataset.expirationTs || '0', 10);
        const expirationMs = expirationTimestamp > 0 ? expirationTimestamp * 1000 : 0;
        let expirationAlertShown = false;

        const formatRemaining = (totalSeconds) => {
            const safeSeconds = Math.max(0, totalSeconds);
            const minutes = Math.floor(safeSeconds / 60);
            const seconds = safeSeconds % 60;
            return `${minutes}:${String(seconds).padStart(2, '0')}`;
        };

        const updateCountdown = () => {
            if (expirationMs <= 0) {
                countdownElement.textContent = 'No hay un token activo. Usa el boton de reenviar token.';
                return;
            }

            const remainingSeconds = Math.max(0, Math.ceil((expirationMs - Date.now()) / 1000));

            if (remainingSeconds > 0) {
                countdownElement.textContent = `Tiempo restante: ${formatRemaining(remainingSeconds)}`;
                return;
            }

            countdownElement.textContent = 'El token ha expirado. Reenvialo para obtener uno nuevo.';

            if (!expirationAlertShown && window.Swal) {
                expirationAlertShown = true;
                Swal.fire({
                    icon: 'warning',
                    title: 'Token expirado',
                    text: 'El token ya vencio. Usa el boton de reenviar token para generar uno nuevo.',
                    confirmButtonText: 'Aceptar'
                });
            }
        };

        updateCountdown();
        window.setInterval(updateCountdown, 1000);
    }

<?php if(!empty($flash) && !empty($flash['text'])): ?>
    if (window.Swal) {
        Swal.fire({
            icon: <?= json_encode($flash['icon'] ?? 'info') ?>,
            title: <?= json_encode($flash['title'] ?? 'Aviso') ?>,
            text: <?= json_encode(trim($flash['text'])) ?>,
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