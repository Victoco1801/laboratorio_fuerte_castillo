<?php
// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/auth.php';

// Verificar que haya un proceso de recuperación activo
$user_id = $_SESSION['reset_user_id'] ?? null;
if (!$user_id) {
    header("Location: ?action=forgot_password");
    exit;
}

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = trim($_POST['password'] ?? '');
    $confirm = trim($_POST['confirm'] ?? '');

    // --- REGLAS DE SEGURIDAD ---
    $largoOk   = strlen($password) >= 9;
    $mayusOk   = preg_match_all('/[A-Z]/', $password) >= 2;
    $minusOk   = preg_match_all('/[a-z]/', $password) >= 2;
    $numOk     = preg_match_all('/[0-9]/', $password) >= 2;
    $simboloOk = preg_match_all('/[@#\$%\.,]/', $password) >= 2;

    if (!$largoOk || !$mayusOk || !$minusOk || !$numOk || !$simboloOk) {
        $error = "La contraseña debe tener: 9 caracteres, 2 mayúsculas, 2 minúsculas, 2 números y 2 símbolos (@#$%.,)";
    } elseif ($password !== $confirm) {
        $error = "Las contraseñas no coinciden.";
    } else {
        // --- TODO OK: PROCEDER AL UPDATE ---
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "UPDATE usuarios 
                SET password = ?, 
                    estatus = CASE WHEN estatus = 2 THEN 1 ELSE estatus END,
                    intentos_fallidos = 0, 
                    reset_token = NULL, 
                    token_expiracion = NULL 
                WHERE id = ?";
        
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("si", $hash, $user_id);

        if ($stmt->execute()) {
            // ... resto de tus unsets y mensaje de éxito ...
            unset($_SESSION['reset_user_id']);
            unset($_SESSION['reset_user_email']);
            unset($_SESSION['reset_user_nombre']);

            if (isset($_SESSION['user_id'])) {
                cerrarSesionUsuarioActiva();
                session_destroy();
            }

            $success = "Contraseña actualizada. Ya puedes iniciar sesión.";
        }
    }
}
?>

<div class="reset-container">
    <div class="reset-header">
        <h2><i class="fas fa-lock"></i> Nueva Contraseña</h2>
        <p>Crea una nueva contraseña segura para tu cuenta</p>
    </div>

    <?php if($success): ?>
        <div class="success-message" style="display:none;"></div>
    <?php endif; ?>

    <?php if (!$success): ?>
        <form method="POST">

            <!-- NUEVA CONTRASEÑA -->
            <div class="form-group">
                
<div class="form-group">
    <label for="password">
        Nueva contraseña 
        <span class="help-tooltip">
            <i class="fas fa-question-circle"></i>
            <span class="tooltip-text">
                <b>Requisitos de seguridad:</b><br>
                • Mínimo 9 caracteres<br>
                • 2 Mayúsculas y 2 Minúsculas<br>
                • 2 Números<br>
                • 2 Símbolos (@#$%.,)
            </span>
        </span>
    </label>

                <div class="password-wrapper">
                    <div class="input-with-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password"
                            required minlength="9"
                            placeholder="Ingresa una contraseña">
                    </div>

                    <i class="fas fa-eye toggle-password" data-target="password"></i>
                </div>
            </div>

            <!-- CONFIRMAR CONTRASEÑA -->
            <div class="form-group">
                <label for="confirm">Confirmar contraseña</label>

                <div class="password-wrapper">
                    <div class="input-with-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="confirm" name="confirm"
                            required minlength="6"
                            placeholder="Repite la contraseña">
                    </div>

                    <i class="fas fa-eye toggle-password" data-target="confirm"></i>
                </div>
            </div>

            <button type="submit" class="btn-login">Actualizar Contraseña</button>
        </form>
    <?php endif; ?>
    <br>

    <div class="back-link">
        <a href="?action=login"><i class="fas fa-arrow-left"></i> Volver al login</a>
    </div>
</div>

<style>

    /* Contenedor del icono */
.help-tooltip {
    position: relative;
    display: inline-block;
    cursor: help;
    margin-left: 5px;
    color: #2c6fbb; /* Color azul de tu sistema */
}

/* Texto del Tooltip (oculto por defecto) */
.help-tooltip .tooltip-text {
    visibility: hidden;
    width: 220px;
    background-color: #333;
    color: #fff;
    text-align: left;
    border-radius: 8px;
    padding: 12px;
    position: absolute;
    z-index: 100;
    bottom: 125%; /* Aparece arriba del icono */
    left: 50%;
    transform: translateX(-50%);
    opacity: 0;
    transition: opacity 0.3s;
    font-size: 0.75rem;
    line-height: 1.4;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

/* La flechita del tooltip */
.help-tooltip .tooltip-text::after {
    content: "";
    position: absolute;
    top: 100%;
    left: 50%;
    margin-left: -5px;
    border-width: 5px;
    border-style: solid;
    border-color: #333 transparent transparent transparent;
}

/* Mostrar al hacer hover */
.help-tooltip:hover .tooltip-text {
    visibility: visible;
    opacity: 1;
}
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
    font-size: 18px;
    color: var(--color-negro);
    opacity: 0.8;
    z-index: 10;
}

.password-wrapper .toggle-password:hover {
    opacity: 1;
}
</style>

<script>
document.addEventListener("DOMContentLoaded", () => {

    // Efectos normales
    const inputs = document.querySelectorAll("input");
    inputs.forEach(input => {
        input.addEventListener("focus", function () {
            this.style.boxShadow = "0 0 0 3px rgba(44, 111, 187, 0.15)";
            this.style.borderColor = "#2c6fbb";
        });
        input.addEventListener("blur", function () {
            this.style.boxShadow = "none";
            this.style.borderColor = "#dbe2e8";
        });
    });

    // OJITOS
    document.querySelectorAll(".toggle-password").forEach(icon => {
        icon.addEventListener("click", () => {
            const inputID = icon.getAttribute("data-target");
            const input = document.getElementById(inputID);

            const showing = input.type === "text";
            input.type = showing ? "password" : "text";

            icon.classList.toggle("fa-eye");
            icon.classList.toggle("fa-eye-slash");
        });
    });

    <?php if(!empty($error)): ?>
    if (window.Swal) {
        Swal.fire({
            icon: "error",
            title: "Error",
            text: <?= json_encode($error) ?>,
            confirmButtonText: "Aceptar"
        });
    }
    <?php endif; ?>

    <?php if(!empty($success)): ?>
    if (window.Swal) {
        Swal.fire({
            icon: "success",
            title: "¡Contraseña actualizada!",
            text: <?= json_encode($success) ?>,
            confirmButtonText: "Iniciar sesión"
        }).then(() => {
            window.location.href = "?action=login";
        });
    }
    <?php endif; ?>
});
</script>
