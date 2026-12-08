<?php
// loading.php
$action = $_GET['action'] ?? 'login';

// Configuración dinámica
if ($action === 'logout') {
    $title    = "Cerrando sesión...";
    $redirect = "/laboratorio_fuerte_castillo/?page=login";   // 🔹 Ajusta si tu carpeta no se llama livenza.app
} else {
    $title    = "Iniciando sesión...";
    $redirect = "/laboratorio_fuerte_castillo/?page=dashboard"; // 🔹 Ajusta según la carpeta de tu proyecto
}
?>
<!DOCTYPE html> 
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title><?= $title ?></title>
  <link rel="icon" type="image/x-icon" href="assets/logo/logo.png">
  <style> 
    :root {
      --primary: #2c6fbb;
      --primary-dark: #1a4e8e;
      --secondary: #34a853;
      --accent: #ff6b6b;
      --white: #ffffff;
      --color-naranja: #FF9B58;
      --color-rosado: #E2536C;
    }

    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 0;
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      background-image: url('assets/fondo/fondo.png');

      font-family: sans-serif;
      flex-direction: column;
    }

    .loader-wrapper {
      position: relative;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .ring {
      position: absolute;
      border: solid transparent;
      border-radius: 50%;
    }

    @keyframes spin { to { transform: rotate(360deg); } }
    @keyframes spinReverse { to { transform: rotate(-360deg); } }

    @media (max-width: 1023px) {
      .loader-wrapper { width: 60vmin; height: 60vmin; }
      .ring { border-width: 2.5vmin; }
      .ring1 { width: 115%; height: 115%; border-top-color: var(--color-naranja); animation: spin 1.9s linear infinite; }
      .ring2 { width: 100%; height: 100%; border-right-color: var(--color-rosado); animation: spinReverse 2s linear infinite; }
      .ring3 { width: 85%; height: 85%; border-bottom-color: var(--secondary); animation: spin 2.5s linear infinite; }
      .ring4 { width: 70%; height: 70%; border-left-color: var(--primary-dark); animation: spinReverse 3s linear infinite; }
      .logo { width: 35vmin; height: 35vmin; border-radius: 50%; background: var(--white); padding: 2vmin; box-shadow: 0 7px 26px rgba(0, 0, 0, 0.76); object-fit: contain; z-index: 5; }
    }

    @media (min-width: 1024px) {
      .loader-wrapper { width: 600px; height: 600px; }
      .ring { border-width: 18px; }
      .ring1 { width: 500px; height: 500px; border-top-color: var(--color-naranja); animation: spin 1.5s linear infinite; }
      .ring2 { width: 420px; height: 420px; border-right-color: var(--color-rosado); animation: spinReverse 2s linear infinite; }
      .ring3 { width: 340px; height: 340px; border-bottom-color: var(--secondary); animation: spin 2.5s linear infinite; }
      .ring4 { width: 260px; height: 260px; border-left-color: var(--primary-dark); animation: spinReverse 3s linear infinite; }
      .logo { width: 200px; height: 200px; border-radius: 50%; background: var(--white); padding: 15px; box-shadow: 0 7px 26px rgba(0, 0, 0, 0.72); object-fit: contain; z-index: 5; }
    }
  </style>
</head>
<body>
  <div class="loader-wrapper">
    <div class="ring ring1"></div>
    <div class="ring ring2"></div>
    <div class="ring ring3"></div>
    <div class="ring ring4"></div>
    <img src="assets/logo/logo_fuerte_castillo.png" alt="Logo" class="logo">
  </div>

  <!-- 🔎 Debug: ver hacia dónde va -->
  <?php echo "<!-- Redirigiendo a: $redirect -->"; ?>

  <script>
    setTimeout(() => {
      window.location.href = "<?= $redirect ?>";
    }, 2500);
  </script>
</body>
</html>
