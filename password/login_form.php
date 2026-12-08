<?php require_once __DIR__ . '/../includes/auth.php'; ?>

<div class="welcome-text">
    <h2><?= $saludo ?></h2>
    <p>Ingresa tus credenciales para acceder al sistema</p>
</div>

<form method="POST" action="?action=login">
    <div class="form-group">
        <label for="usuario">Usuario</label>
        <div class="input-with-icon">
            <i class="fas fa-user"></i>
            <input type="text" id="usuario" name="usuario" required placeholder="Ingresa tu usuario">
        </div>
    </div>
    
    <div class="form-group">
        <label for="password">Contraseña</label>

        <!-- CONTENEDOR ESPECIAL PARA OJITO SIN DAÑAR TU DISEÑO -->
        <div class="password-wrapper">
            
            <!-- CONTENEDOR ORIGINAL CON ICONO A LA IZQUIERDA -->
            <div class="input-with-icon">
                <i class="fas fa-lock"></i>
                <input type="password" id="password" name="password"
                    required placeholder="Ingresa tu contraseña" autocomplete="current-password">
            </div>

            <!-- OJITO A LA DERECHA, POR FUERA -->
            <i class="fas fa-eye toggle-password"></i>
        </div>

    </div>
    
    <button type="submit" class="btn-login">Iniciar Sesión</button>
</form>

<div class="forgot-container">
    <a href="?action=forgot_password" class="forgot-password">
        <i class="fas fa-question-circle"></i> ¿Olvidaste tu contraseña?
    </a>
</div>

<style>
/* Contenedor padre del input + ojito */
.password-wrapper {
    position: relative;
    width: 100%;
}

/* El ojito NO está dentro de .input-with-icon */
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
document.addEventListener("DOMContentLoaded", function () {
    const passwordInput = document.getElementById("password");
    const toggle = document.querySelector(".toggle-password");

    toggle.addEventListener("click", () => {
        const isText = passwordInput.type === "text";
        passwordInput.type = isText ? "password" : "text";

        toggle.classList.toggle("fa-eye");
        toggle.classList.toggle("fa-eye-slash");
    });
});
</script>
