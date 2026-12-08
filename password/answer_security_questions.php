<?php
// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/auth.php';

// Si no hay un usuario seleccionado para recuperar contraseña, regresar
if (!isset($_SESSION['reset_user_id'])) {
    header("Location: ?action=forgot_password");
    exit;
}

$error = "";
$user_id = $_SESSION['reset_user_id'];

// Obtener preguntas y RESPUESTAS HASHED
$sql = "SELECT pregunta1, pregunta2, respuesta1, respuesta2 FROM usuarios WHERE id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$resultado = $stmt->get_result();
$user = $resultado->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Normalizamos
    $resp1 = strtolower(trim($_POST['respuesta1'] ?? ''));
    $resp2 = strtolower(trim($_POST['respuesta2'] ?? ''));

    // Validar contra HASH
    $valid1 = password_verify($resp1, $user['respuesta1']);
    $valid2 = password_verify($resp2, $user['respuesta2']);

    if ($valid1 && $valid2) {
        header("Location: ?action=reset_password");
        exit;
    } else {
        $error = "Respuestas incorrectas. Intenta nuevamente.";
    }
}
?>

<div class="security-container">
    <div class="security-header">
        <h2><i class="fas fa-shield-alt"></i> Preguntas de Seguridad</h2>
        <p>Responde tus preguntas para verificar tu identidad</p>
    </div>
    
    <form method="POST">

        <!-- PREGUNTA 1 -->
        <div class="form-group">
            <span class="question-label"><?= htmlspecialchars($user['pregunta1']) ?></span>

            <div class="password-wrapper">
                <div class="input-with-icon">
                    <i class="fas fa-comment"></i>
                    <input type="password" id="respuesta1" name="respuesta1" 
                           required placeholder="Ingresa tu respuesta">
                </div>

                <!-- OJITO -->
                <i class="fas fa-eye toggle-password" data-target="respuesta1"></i>
            </div>
        </div>

        <!-- PREGUNTA 2 -->
        <div class="form-group">
            <span class="question-label"><?= htmlspecialchars($user['pregunta2']) ?></span>

            <div class="password-wrapper">
                <div class="input-with-icon">
                    <i class="fas fa-comment"></i>
                    <input type="password" id="respuesta2" name="respuesta2" 
                           required placeholder="Ingresa tu respuesta">
                </div>

                <!-- OJITO -->
                <i class="fas fa-eye toggle-password" data-target="respuesta2"></i>
            </div>
        </div>

        <button type="submit" class="btn-login">Validar Respuestas</button>
    </form>

    <div class="back-link">
        <a href="?action=login"><i class="fas fa-arrow-left"></i> Volver al login</a>
    </div>
</div>

<style>
/* Contenedor padre del input + ojito */
.password-wrapper {
    position: relative;
    width: 100%;
}

/* OJITO A LA DERECHA */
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
    // Efecto de focus de inputs normales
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

    // Lógica del ojito MULTIPLE
    document.querySelectorAll(".toggle-password").forEach(icon => {
        icon.addEventListener("click", () => {
            const inputID = icon.getAttribute("data-target");
            const input = document.getElementById(inputID);

            const revealing = input.type === "text";
            input.type = revealing ? "password" : "text";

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
});
</script>
