<?php
require_once 'includes/auth.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si el usuario ya está logueado, redirigir al dashboard
if (isLoggedIn()) {
    header("Location: loading.php?action=login");
    exit;
}

// Determinar acción del formulario
$action = $_GET['action'] ?? 'login';
$error = "";

// Procesar login si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'login') {
    $usuario = $_POST['usuario'] ?? '';
    $password = $_POST['password'] ?? '';

    if (login($usuario, $password)) {
        header("Location: loading.php?action=login");
        exit;
    } else {
        // PRIORIDAD: Si existe un mensaje de error específico en la sesión, úsalo.
        if (isset($_SESSION['error_login'])) {
            $error = $_SESSION['error_login'];
            unset($_SESSION['error_login']); // Limpiamos la sesión para el próximo intento
        } else {
            // Mensaje de respaldo por si falla algo más
            $error = "Usuario o contraseña incorrectos.";
        }
    }
}

// Opcional: saludo según hora
date_default_timezone_set("America/Caracas");
$hora = date("H");
if ($hora >= 5 && $hora < 12) {
    $saludo = "¡Buenos días!";
} elseif ($hora >= 12 && $hora < 18) {
    $saludo = "¡Buenas tardes!";
} else {
    $saludo = "¡Buenas noches!";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="assets/fontawesome/css/all.min.css">    
    <link rel="stylesheet" href="assets/css/estilosss.css">
    <link rel="icon" type="image/x-icon" href="assets/logo/Logo_unico.png">
</head>
<body class="login">

<div class="book-layout">
    <div class="info-panel">
        <div class="logo-container">
            <div class="logo-img-container">
                <img src="assets/logo/logo.png" alt="Especialidades Bioclínicas Fuerte Castillo" class="lab-logo-img">
            </div>
        </div>
        
        <div class="features">
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-vial"></i>
                    </div>
                    <div class="feature-text">
                        <h3>Análisis Precisos</h3>
                        <p>Resultados confiables y exactos</p>
                    </div>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="feature-text">
                        <h3>Entrega Rápida</h3>
                        <p>Tiempos de respuesta optimizados</p>
                    </div>
                </div>
                
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="feature-text">
                        <h3>Seguridad de Datos</h3>
                        <p>Protección de información confidencial</p>
                    </div>
                </div>

            <footer class="main-footer">
                <p>&copy; <?= date("Y")?>. <?= APP_NAME ?>. <br>Todos los derechos reservados.</p>
            </footer>
        </div>
    </div>
    
    <div class="form-panel">
        <?php
        switch($action) {
            case 'login':
                include 'password/login_form.php';
                break;
            case 'forgot_password':
                include 'password/forgot_password.php';
                break;
            case 'answer_security_questions':
                include 'password/answer_security_questions.php';
                break;
            case 'reset_password':
                include 'password/reset_password.php';
                break;

            // En el switch de login.php, agregar:
            case 'enter_token':
                include 'password/enter_token.php';
                break;
                
            default:
                include 'password/login_form.php';
                break;
        }
        ?>
    </div>
</div>

<script>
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

document.addEventListener('DOMContentLoaded', function() {
    const formPanel = document.querySelector('.form-panel');
    formPanel.style.opacity = '0';
    formPanel.style.transition = 'opacity 0.3s ease';
    setTimeout(() => {
        formPanel.style.opacity = '1';
    }, 100);
});
</script>
<script src="assets/js/sweetalert2.min.js"></script>
<?php if (!empty($error)): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        icon: 'error',
        title: 'Error de acceso',
        text: <?= json_encode($error) ?>,
        confirmButtonText: 'Aceptar'
    });
});
</script>
<?php endif; ?>
</body>
</html>
