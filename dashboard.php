<?php
require_once 'includes/auth.php';
require_once 'includes/database.php';

if (!ob_start()) {
    ob_start();
}

$GLOBALS['globalJS'] = "";
 // aquí se guardarán todos los scripts generados


// Verificar sesión
if (!isLoggedIn()) {
    header("Location: login.php");
    exit;
}

// Datos del usuario logueado
$usuario = $_SESSION['usuario'];
$id_rol = $_SESSION['id_rol'];
$nombre  = $_SESSION['nombre'];

// Página actual (por defecto "home")
$section = $_GET['section'] ?? 'home';

if ($section === 'pacientes') {
    require_once 'php/gestion_pacientes/historial_pacientes.php';
}

// Procesar descarga de respaldo ANTES de generar cualquier HTML
if ($section === 'reportes' && (($_GET['action'] ?? '') === 'backup_confirm')) {
    require_once 'php/reportes.php';
    exit;
}

if ($section === 'reportes' && strpos(($_GET['action'] ?? ''), 'export_') === 0) {
    require_once 'php/gestion_reportes/reportes.php';
    manejarExportacionReportes($conexion, ($_GET['action'] ?? ''));
    exit;
}

if ($section === 'pacientes' && (($_GET['action'] ?? '') === 'historial') && !empty($_GET['ajax'])) {
    require_once 'php/gestion_pacientes/historial_pacientes.php';
    historialPacientesResponderAjax($conexion);
    exit;
}

// Si se solicita la descarga del PDF de resultados, servirlo sin la plantilla (sin navbar)
if ($section === 'resultados' && (($_GET['action'] ?? '') === 'descargar_resultados')) {
    require_once 'php/gestion_resultados/resultados.php';
    resultadosDescargarPdf($conexion);
    exit;
}

// Si se solicita el comprobante en modo descarga (PDF), servirlo sin la plantilla (sin navbar)
if ($section === 'resultados' && (($_GET['action'] ?? '') === 'comprobante_entrega') && !empty($_GET['download'])) {
    require_once 'php/gestion_resultados/resultados.php';
    comprobanteEntregaPdf($conexion);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenid@ - <?= APP_NAME ?></title>
    <script>
        (function() {
            try {
                if (window.innerWidth <= 900) {
                    document.documentElement.classList.add('sidebar-hidden-init');
                    return;
                }

                if (localStorage.getItem('sidebarHidden') === '1') {
                    document.documentElement.classList.add('sidebar-hidden-init');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="assets/fontawesome/css/all.min.css">    
    <link rel="stylesheet" href="assets/css/estilosss.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
     <link rel="icon" type="image/x-icon" href="assets/logo/Logo_unico.png">
    <style>
        :root {
            --sidebar-blue: rgb(5, 96, 148);
        }

        .top-toggle-bar {
            position: fixed;
            top: 0;
            left: 230px;
            right: 0;
            height: 58px;
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            z-index: 1300;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 10px;
            padding: 0 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            transition: left 0.25s ease;
        }

        .sidebar-floating-toggle {
            width: 46px;
            height: 46px;
            border: none;
            border-radius: 10px;
            background: transparent;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #111827;
        }

        .sidebar-floating-toggle:hover {
            background: var(--sidebar-blue);
            color: #ffffff;
        }

        .sidebar-floating-toggle i {
            font-size: 18px;
        }

        .top-logout-btn {
            margin-left: auto;
            width: 46px;
            height: 46px;
            border: none;
            border-radius: 10px;
            background: transparent;
            color: #111827;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            font-size: 14px;
            font-weight: 600;
        }

        .top-logout-btn:hover {
            background: #ca0d0d;
            color: #ffffff;
        }

        .top-logout-btn i {
            font-size: 18px;
        }

        .dashboard .main-content {
            padding-top: 58px !important;
        }

        .dashboard .menu-item:hover {
            transform: none !important;
        }

        .dashboard .sidebar.sidebar-hidden {
            transform: translateX(-110%);
        }

        .dashboard .main-content.menu-hidden {
            margin-left: 0 !important;
            width: 100% !important;
        }

        html.sidebar-hidden-init .dashboard .sidebar {
            transform: translateX(-110%);
        }

        html.sidebar-hidden-init .dashboard .main-content {
            margin-left: 0 !important;
            width: 100% !important;
        }

        html.sidebar-hidden-init .top-toggle-bar {
            left: 0 !important;
        }

        @media (max-width: 900px) {
            .top-toggle-bar {
                left: 0;
            }
        }

    </style>

</head>
<body class="dashboard">

<div class="top-toggle-bar" id="topToggleBar">
    <button class="sidebar-floating-toggle" id="sidebarFloatingToggle" type="button" aria-label="Abrir o cerrar menu" title="Abrir o cerrar menu">
        <i class="fas fa-bars"></i>
    </button>
    <button class="top-logout-btn logout-trigger" type="button" aria-label="Cerrar sesion" title="Cerrar sesion">
        <i class="fas fa-sign-out-alt"></i>
    </button>
</div>


<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="?page=dashboard&section=home" class="logo-container" title="Ir a Inicio">
            <img src="assets/logo/logo_fuerte_castillo.png" alt="<?= APP_NAME ?>" class="lab-logo">
            <!-- <div class="logo-text">Mi Perfil</div> -->
        </a>
    </div>

    <!-- Menú -->
    <nav>
        <ul class="sidebar-menu">
            <li><a href="?page=dashboard&section=home" class="menu-item <?= $section=='home'?'active':'' ?>" data-tooltip="Inicio" onclick="return true;"><i class="fas fa-home"></i> <span>Inicio</span></a></li>
            
            <!-- Nueva opción de Perfil - Visible para todos los usuarios -->
            <li><a href="?page=dashboard&section=perfil" class="menu-item <?= $section=='perfil'?'active':'' ?>" data-tooltip="Mi Perfil" onclick="return true;"><i class="fas fa-user-cog"></i> <span>Mi Perfil</span></a></li>
            
 <?php if ($id_rol == 1): ?>
            <li><a href="?page=dashboard&section=usuarios" class="menu-item <?= $section=='usuarios'?'active':'' ?>" data-tooltip="Usuarios" onclick="return true;"><i class="fas fa-users-cog"></i> <span>Usuarios</span></a></li>
            <?php endif; ?>
            
 <?php if (in_array($id_rol, [1, 2])): ?>
            <li><a href="?page=dashboard&section=pacientes" class="menu-item <?= $section=='pacientes'?'active':'' ?>" data-tooltip="Pacientes" onclick="return true;"><i class="fas fa-user-injured"></i> <span>Pacientes</span></a></li>
            <?php endif; ?>

<?php if (in_array($id_rol, [1, 3])): ?>
            <li><a href="?page=dashboard&section=analisis" class="menu-item <?= $section=='analisis'?'active':'' ?>" data-tooltip="Análisis" onclick="return true;"><i class="fas fa-flask"></i> <span>Análisis</span></a></li>
            <?php endif; ?>

<?php if (in_array($id_rol, [1, 2])): ?>
            <li><a href="?page=dashboard&section=citas" class="menu-item <?= $section=='citas'?'active':'' ?>" data-tooltip="Citas" onclick="return true;"><i class="fas fa-calendar-alt"></i> <span>Citas</span></a></li>
            <?php endif; ?>

<?php if (in_array($id_rol, [1, 3])): ?>
            <li><a href="?page=dashboard&section=muestras" class="menu-item <?= $section=='muestras'?'active':'' ?>" data-tooltip="Muestras" onclick="return true;"><i class="fas fa-vial"></i> <span>Muestras</span></a></li>
           <?php endif; ?>
            
<?php if (in_array($id_rol, [1, 3])): ?>
            <li><a href="?page=dashboard&section=inventario" class="menu-item <?= $section=='inventario'?'active':'' ?>" data-tooltip="Inventario" onclick="return true;"><i class="fas fa-boxes"></i> <span>Inventario</span></a></li>
            <?php endif; ?>
<?php if (in_array($id_rol, [1, 2, 3])): ?>
            <li><a href="?page=dashboard&section=resultados" class="menu-item <?= $section=='resultados'?'active':'' ?>" data-tooltip="Resultados" onclick="return true;"><i class="fas fa-file-medical"></i> <span>Resultados</span></a></li>
            <?php endif; ?>

<?php if ($id_rol == 1): ?>
            <li><a href="?page=dashboard&section=reportes" class="menu-item <?= $section=='reportes'?'active':'' ?>" data-tooltip="Reportes" onclick="return true;"><i class="fas fa-chart-line"></i> <span>Reportes</span></a></li>
              <?php endif; ?>

             <li>
                <a href="#" class="menu-item logout-trigger" id="logoutBtn" data-tooltip="Cerrar sesión">
                    <i class="fas fa-sign-out-alt"></i> 
                    <span>Cerrar sesión</span>
                </a>
            </li>

        </ul>
        </ul>
    </nav>
</aside>

<!-- Contenido principal -->
<main class="main-content" id="mainContent">
<?php
switch ($section) {
// --------------USUARIOS------------------

case 'usuarios':
    require_once 'php/usuarios.php';
        $action = $_GET['action'] ?? 'list';
        $id = $_GET['id'] ?? null;

        switch ($action) {
            case 'add':
                addUser($conexion);
                break;
            case 'view':
                if ($id) viewUser($conexion, $id);
                break;
            case 'edit':
                if ($id) editUser($conexion, $id);
                break;
            case 'delete':
                if ($id) deleteUser($conexion, $id);
                break;
            case 'toggle':
                if ($id) toggleUserStatus($conexion, $id);
                listUsers($conexion);
                break;
            default:
                listUsers($conexion);
                break;
        }
        break;
// --------------PACIENTES------------------

case 'pacientes':
    require_once 'php/gestion_pacientes/pacientes.php';
    require_once 'php/gestion_pacientes/historial_pacientes.php';
        require_once 'php/pacientes.php';

    $action = $_GET['action'] ?? 'home';
        $id = $_GET['id'] ?? null;

        switch ($action) {
            case 'add':
                addPaciente($conexion);
                break;
            case 'historial':
                mostrarHistorialPacientes($conexion);
                break;
            case 'historial_resultado':
                if ($id) verHistorialResultadoPaciente($conexion, $id);
                break;
            case 'edit':
                if ($id) editPaciente($conexion, $id);
                break;
            case 'view':
                if ($id) viewPaciente($conexion, $id);
                break;
            case 'delete':
                if ($id) deletePacientes($conexion, $id);
                break;
            default:
                if ($action === 'list') {
                    listPacientes($conexion);
                } else {
                    mostrarPacientesHome($conexion);
                }
                break;
        }
        break;
// -------------- ANALISIS------------------
// Lógica de ruteo simple
case 'analisis':
        require_once 'php/analisis.php';
$action = $_GET['action'] ?? 'home';

switch($action) {
    case 'categorias':
        // Incluir o llamar función de categorías
        require_once 'php/gestion_analisis/analisis_categorias.php';
        break;
    case 'examenes':
        // Incluir o llamar función de exámenes
        require_once 'php/gestion_analisis/analisis_examenes.php';
        break;
    case 'estudios':
        require_once 'php/gestion_analisis/analisis_estudios.php';
        break;
    default:
        mostrarAnalisisHome($conexion);
        break;
}
break;

// --------------CITAS------------------
case 'citas':
        require_once 'php/gestion_citas/citas.php';
        require_once 'php/citas.php';
        $action = $_GET['action'] ?? 'home';
        $id = $_GET['id'] ?? null;

        switch ($action) {
            case 'list':
              listCitas($conexion);
                break;

            case 'add':
                addCita($conexion);
                break;
            case 'view':
                if ($id) viewCita($conexion, $id);
                break;
            case 'edit':
                if ($id) editCita($conexion, $id);
                break;
            case 'delete':
                if ($id) deleteCita($conexion, $id);
                break;
            case 'cronograma':
                require_once 'php/gestion_citas/citas_cronograma.php';
                mostrarCronograma($conexion);
                break;
  
            default:
                mostrarCitasHome($conexion);
                break;
        }
        break;

/// ----------------- MUESTRAS -----------------
case 'muestras':
    require 'php/muestras.php';

    // Obtener acción y ID si existen
    $action = isset($_GET['action']) ? $_GET['action'] : 'list';
    $id = isset($_GET['id']) ? intval($_GET['id']) : null;

    switch ($action) {
        // --- Acciones de Procesamiento (No muestran HTML, solo guardan) ---
        case 'save':
            saveMuestra($conexion);
            break;

        case 'update':
            // Esta es la pieza que faltaba para procesar el formulario de edición
            updateMuestra($conexion);
            break;

        case 'delete':
            if ($id) deleteMuestra($conexion, $id);
            else echo "<div class='alert alert-error'>ID no válido</div>";
            break;

        // --- Acciones de Visualización (Muestran formularios o listas) ---
        case 'add':
            addMuestra($conexion);
            break;

        case 'view':
            if ($id) viewMuestra($conexion, $id);
            else echo "<div class='alert alert-error'>ID no válido</div>";
            break;

        case 'edit':
            if ($id) {
                // Asegúrate de que el nombre de la función coincida (editMuestra)
                editMuestra($conexion, $id); 
            } else {
                echo "<div class='alert alert-error'>ID no válido</div>";
            }
            break;

        case 'list':
        default:
            listMuestra($conexion);
            break;
    }
    break;

// --------------INVENTARIO------------------

case 'inventario':
        require 'php/inventario.php';
    require 'php/gestion_inventario/implementos_inventario.php';
        require 'php/gestion_inventario/categorias_inventario.php';
        require 'php/gestion_inventario/proveedores_inventario.php';
        // require 'php/gestion_inventario/stock_inventario.php';
        $action = $_GET['action'] ?? 'List';
        $id = $_GET['id'] ?? null;

        switch ($action) {
            // ----LISTAS----
            case 'proveedor':
                if (isset($_GET['act'])) {
                    switch ($_GET['act']) {
                        case 'agregar':
                            addProveedor($conexion);
                            break;

                        case 'modificar':
                            if ($id) {
                                editProveedor($conexion, $id);
                            } else {
                                ListProveedores($conexion);
                            }
                            break;

                        case 'ver':
                            if ($id) {
                                viewProveedor($conexion, $id);
                            } else {
                                ListProveedores($conexion);
                            }
                            break;

                        case 'borrar':
                            if ($id || isset($_POST['delete_id'])) {
                                deleteProveedor($conexion, $id);
                            } else {
                                ListProveedores($conexion);
                            }
                            break;

                        default:
                            ListProveedores($conexion);
                            break;
                    }
                } else {
                    ListProveedores($conexion);
                }
                break;
 
            case 'categorias':
                // Primero verificar si hay una acción específica
                if (isset($_GET['act'])) {
                    switch ($_GET['act']) {
                        case 'agregar':
                            addCategoria($conexion);
                            break;
                            
                        case 'modificar':
                            editCategoria($conexion, $id);
                            break;
                            
                        default:
                            // Si la acción no es reconocida, mostrar listado
                            ListCategoria($conexion);
                            break;
                    }
                } else {
                    // Si no hay acción, mostrar listado
                    ListCategoria($conexion);
                }
                break;

            case 'implementos':
                if (isset($_GET['act'])) {
                    switch ($_GET['act']) {
                        case 'agregar':
                            addImplemento($conexion);
                            break;

                        case 'modificar':
                            if ($id) {
                                editImplemento($conexion, $id);
                            } else {
                                ListImplementos($conexion);
                            }
                            break;

                        case 'ver':
                            if ($id) {
                                viewImplemento($conexion, $id);
                            } else {
                                ListImplementos($conexion);
                            }
                            break;

                        case 'borrar':
                            if ($id || isset($_POST['delete_id'])) {
                                deleteImplemento($conexion, $id);
                            } else {
                                ListImplementos($conexion);
                            }
                            break;

                        case 'estado':
                            if ($id || isset($_POST['estado_id'])) {
                                toggleEstadoImplemento($conexion, $id);
                            } else {
                                ListImplementos($conexion);
                            }
                            break;

                        default:
                            ListImplementos($conexion);
                            break;
                    }
                } else {
                    ListImplementos($conexion);
                }
                break;

                 case 'stock':
                            require_once 'php/gestion_inventario/stock_inventario.php';
                            if (isset($_GET['act'])) {
                                switch ($_GET['act']) {
                                    case 'ajustar':
                                        AjustarStockInventario($conexion);
                                        break;
                                    case 'ver':
                                        if ($id) {
                                            ViewStockInventario($conexion, $id);
                                        } else {
                                            ListStockInventario($conexion);
                                        }
                                        break;
                                    default:
                                        ListStockInventario($conexion);
                                        break;
                                }
                            } else {
                                ListStockInventario($conexion);
                            }
                            break;

            case 'examen_inventario':
                // Aquí podrías incluir la lógica para gestionar el inventario específico de exámenes, si es que lo tienes separado
                require_once 'php/gestion_inventario/examen_inventario.php';
                if (isset($_GET['act'])) {
                    switch ($_GET['act']) {
                        case 'agregar':
                            addExamenInventario($conexion);
                            break;

                        case 'modificar':
                            if ($id) {
                                editExamenInventario($conexion, $id);
                            } else {
                                ListExamenInventario($conexion);
                            }
                            break;

                        case 'ver':
                            if ($id) {
                                viewExamenInventario($conexion, $id);
                            } else {
                                ListExamenInventario($conexion);
                            }
                            break;

                        case 'borrar':
                            if ($id || isset($_POST['delete_id'])) {
                                deleteExamenInventario($conexion, $id);
                            } else {
                                ListExamenInventario($conexion);
                            }
                            break;

                        default:
                            ListExamenInventario($conexion);
                            break;
                    }
                } else {
                    ListExamenInventario($conexion);
                }
                break;

            // -------------------
            default:
                invetarioHome($conexion);
                break;
        }
        break;
// --------------RESULTADOS------------------

// --------------RESULTADOS------------------
case 'resultados':
    require_once 'php/resultados.php'; // Tu archivo de diseño (el que pasaste recién)
    require_once 'php/gestion_resultados/resultados.php'; // Tu archivo de lógica
    
    $action = $_GET['action'] ?? 'home';
    $muestra_id = $_GET['muestra_id'] ?? null;

    switch ($action) {
        case 'ingreso': // <--- Esto coincide con el botón de la tarjeta
            listResultadosHome($conexion);
            break;

        case 'validacion':
            listResultadosValidacion($conexion);
            break;

        case 'validar':
            viewValidacionResultado($conexion);
            break;

        case 'resolver_validacion':
            resolverValidacionResultado($conexion);
            break;

        case 'entrega':
            listResultadosEntrega($conexion);
            break;

        case 'entregar':
            entregarResultado($conexion);
            break;

        case 'comprobante_entrega':
            comprobanteEntregaPdf($conexion);
            break;

        case 'descargar_resultados':
            resultadosDescargarPdf($conexion);
            break;

        case 'enviar_correo':
            resultadosEnviarCorreoPdf($conexion);
            break;

        case 'add': // <--- Esto coincide con el botón "Cargar Resultados" de la tabla
            addResultadoForm($conexion, $muestra_id);
            break;

        case 'save': // <--- Esto coincide con el action del <form>
            saveResultado($conexion);
            break;

        case 'enviar_validacion':
            enviarResultadoValidacion($conexion);
            break;
        case 'home':
        default:
            mostrarResultadosHome($conexion);
            break;
    }
    break;
// --------------RESPORTES------------------
case 'reportes':
    require_once 'php/reportes.php'; // Tu archivo de diseño 
    require_once 'php/gestion_reportes/reportes.php'; 
    
    $action = $_GET['action'] ?? 'home';

    switch ($action) {
        case 'citas': 
            reportesCitas($conexion);
            break;

        case 'muestras': 
            reportesMuestras($conexion);
            break;

        case 'view_muestra_reporte':
            $id = $_GET['id'] ?? null;
            viewReporteMuestra($conexion, $id);
            break;

        case 'usuarios':
            reportesUsuarios($conexion);
            break;

        case 'view_usuario_reporte':
            $id = $_GET['id'] ?? null;
            viewUsuarioReporte($conexion, $id);
            break;

        case 'sesiones':
            reportesSesiones($conexion);
            break;

        case 'view_sesion_reporte':
            $id = $_GET['id'] ?? null;
            viewSesionReporte($conexion, $id);
            break;

        case 'resultados':
            reportesResultados($conexion);
            break;

        case 'view_resultado_reporte':
            $id = $_GET['id'] ?? null;
            viewReporteResultado($conexion, $id);
            break;

        case 'inventario': 
            reportesInventario($conexion);
            break;

        case 'view_inventario':
                $id = $_GET['id'] ?? null;
                viewInventario($conexion, $id);
            break;

        case 'proveedores': 
            reportesProveedores($conexion);
            break;

        case 'view_proveedor':
            $id = $_GET['id'] ?? null;
            viewProveedor($conexion, $id);
            break;
        
        case 'pacientes': 
            reportesPacientes($conexion);
            break;

        case 'view_paciente_reporte':
                $id = $_GET['id'] ?? null;
                viewPacienteReporte($conexion, $id);
            break;

        case 'view_reporte':
                $id = $_GET['id'] ?? null;
                viewReporte($conexion, $id);
            
            break;

         case 'analisis':
                reportesAnalisis($conexion);
                break;

        case 'view_analisis_reporte':
                $id = $_GET['id'] ?? null;
                viewAnalisisReporte($conexion, $id);
                break;


                  
        default:
            mostrarReportesHome($conexion);
            break;
    }
    break;
        break;
// En la sección default del switch:

    // --------------PERFIL------------------
case 'perfil':
    require 'php/perfil.php';
    $action = $_GET['action'] ?? 'view';

    $usuario_id = $_SESSION['user_id']; // ← ID real

    switch ($action) {
        case 'editar_info':
            editarMiInformacion($conexion, $usuario_id);
            break;
        case 'cambiar_password':
            cambiarPassword($conexion, $usuario_id);
            break;
        case 'preguntas_seguridad':
            gestionarPreguntasSeguridad($conexion, $usuario_id);
            break;
        case 'manual_usuario':
            mostrarManualUsuario($conexion, $usuario_id);
            break;
        // case 'view':
        default:
            verPerfil($conexion, $usuario_id);
            break;
    }
    break;
// --------------HOME / DASHBOARD------------------

default:
    // Incluir funciones de estadísticas
    require_once 'includes/stats.php';
    
    $badgeClass = "";
    $rol_nombre = "";

    switch ($id_rol) {
        case 1:
            $badgeClass = "role_badge role_administrador";
            $rol_nombre = "Administrador";
            break;
        case 2:
             $badgeClass = "role_badge role_recepcionista";
            $rol_nombre = "Recepcionista";
            break;
        case 3:

            $badgeClass = "role_badge role_tecnico";
            $rol_nombre = "Técnico";
            break;
        default:
            $badgeClass = "role_badge";
            $rol_nombre = "Usuario";
    }

    // Obtener estadísticas básicas
    $total_pacientes = getTotalPacientes($conexion);
    $citas_hoy = getCitasHoy($conexion);
    $muestras_pendientes = getMuestrasPendientes($conexion);
    $inventario_bajo = getInventarioBajo($conexion);
    $total_usuarios = getTotalUsuarios($conexion);
    $citas_pendientes = getCitasPendientes($conexion);
    $hoy_iso = date('Y-m-d');
    $url_citas_hoy = "?page=dashboard&section=citas&action=cronograma&tipo_f=dia&start={$hoy_iso}";
    $url_citas_lista = "?page=dashboard&section=citas&action=list";
    $url_pacientes_lista = "?page=dashboard&section=pacientes&action=list";
    $url_muestras_lista = "?page=dashboard&section=muestras&action=list";
    $url_usuarios_lista = "?page=dashboard&section=usuarios&action=list";
    $url_inventario_lista = "?page=dashboard&section=inventario&action=stock";
    $url_resultados_ingreso = "?page=dashboard&section=resultados&action=ingreso";
    $url_resultados_home = "?page=dashboard&section=resultados&action=home";
    
    $nombre_seguro = htmlspecialchars((string)$nombre, ENT_QUOTES, 'UTF-8');
    $ultimo_acceso = obtenerUltimoAccesoUsuario((int)($_SESSION['user_id'] ?? 0), $conexion);
    $ultimo_acceso_texto = $ultimo_acceso ? date('d/m/Y h:i A', strtotime($ultimo_acceso)) : 'Primer ingreso';

    echo "<div class='dashboard-home'>
            <!-- Tarjeta de Bienvenida -->
            <div class='welcome-card'>
                <div class='welcome-content'>
                    <h1>¡Bienvenido, {$nombre_seguro}!</h1>
                    <h3>Especialidades Bioclínicas Fuerte Castillo</h3>
                    <div class='user-info'>
                        <span class='$badgeClass'>" . htmlspecialchars($rol_nombre) . "</span>
                        <span class='last-access'><i class='fas fa-clock'></i> Última vez: {$ultimo_acceso_texto}</span>
                    </div>
                </div>
                <div class='welcome-graphic'>
                    <i class='fas fa-heartbeat'></i>
                </div>
            </div>

            <!-- Sección de Estadísticas -->
            <div class='stats-section'>
                <h2 class='section-title'><i class='fas fa-chart-line'></i> Estadísticas Rápidas</h2>
                <div class='stats-grid'>";

    // Estadísticas para Administrador
    if ($id_rol == 1) {
        echo "
                <a href='$url_pacientes_lista' class='stat-card card-patient'>
                    <div class='stat-content'>
                        <div class='stat-icon'>
                            <i class='fas fa-user-injured'></i>
                        </div>
                        <div class='stat-info'>
                            <h3>Total Pacientes</h3>
                            <span class='stat-number'>$total_pacientes</span>
                        </div>
                    </div>
                    <div class='stat-badge'>Registrados</div>
                </a>

                <a href='$url_citas_hoy' class='stat-card card-appointment'>
                    <div class='stat-content'>
                        <div class='stat-icon'>
                            <i class='fas fa-calendar-day'></i>
                        </div>
                        <div class='stat-info'>
                            <h3>Citas Hoy</h3>
                            <span class='stat-number'>$citas_hoy</span>
                        </div>
                    </div>
                    <div class='stat-badge'>Programadas</div>
                </a>

                <a href='$url_citas_lista' class='stat-card card-pending'>
                    <div class='stat-content'>
                        <div class='stat-icon'>
                            <i class='fas fa-calendar-check'></i>
                        </div>
                        <div class='stat-info'>
                            <h3>Citas Pendientes</h3>
                            <span class='stat-number'>$citas_pendientes</span>
                        </div>
                    </div>
                    <div class='stat-badge'>Por atender</div>
                </a>

                <a href='$url_muestras_lista' class='stat-card card-sample'>
                    <div class='stat-content'>
                        <div class='stat-icon'>
                            <i class='fas fa-vial'></i>
                        </div>
                        <div class='stat-info'>
                            <h3>Muestras Pendientes</h3>
                            <span class='stat-number'>$muestras_pendientes</span>
                        </div>
                    </div>
                    <div class='stat-badge'>En proceso</div>
                </a>

                <a href='$url_usuarios_lista' class='stat-card card-users'>
                    <div class='stat-content'>
                        <div class='stat-icon'>
                            <i class='fas fa-users'></i>
                        </div>
                        <div class='stat-info'>
                            <h3>Usuarios Activos</h3>
                            <span class='stat-number'>$total_usuarios</span>
                        </div>
                    </div>
                    <div class='stat-badge'>En sistema</div>
                </a>

                <a href='$url_inventario_lista' class='stat-card card-inventory " . ($inventario_bajo > 0 ? 'warning' : '') . "'>
                    <div class='stat-content'>
                        <div class='stat-icon'>
                            <i class='fas fa-boxes'></i>
                        </div>
                        <div class='stat-info'>
                            <h3>Stock Critico</h3>
                            <span class='stat-number'>$inventario_bajo</span>
                        </div>
                    </div>
                    <div class='stat-badge'>" . ($inventario_bajo > 0 ? '¡Alerta!' : 'Estable') . "</div>
                </a>";
    }

    // Estadísticas para Técnico
    if ($id_rol == 3) {
        echo "
                <a href='$url_muestras_lista' class='stat-card card-sample'>
                    <div class='stat-content'>
                        <div class='stat-icon'>
                            <i class='fas fa-vial'></i>
                        </div>
                        <div class='stat-info'>
                            <h3>Muestras Pendientes</h3>
                            <span class='stat-number'>$muestras_pendientes</span>
                        </div>
                    </div>
                    <div class='stat-badge'>Por analizar</div>
                </a>

                <a href='$url_resultados_ingreso' class='stat-card card-process'>
                    <div class='stat-content'>
                        <div class='stat-icon'>
                            <i class='fas fa-microscope'></i>
                        </div>
                        <div class='stat-info'>
                            <h3>En Proceso</h3>
                            <span class='stat-number'>0</span>
                        </div>
                    </div>
                    <div class='stat-badge'>Analizando</div>
                </a>

                <a href='$url_resultados_home' class='stat-card card-results'>
                    <div class='stat-content'>
                        <div class='stat-icon'>
                            <i class='fas fa-file-medical'></i>
                        </div>
                        <div class='stat-info'>
                            <h3>Resultados Listos</h3>
                            <span class='stat-number'>0</span>
                        </div>
                    </div>
                    <div class='stat-badge'>Completados</div>
                </a>

                <a href='$url_inventario_lista' class='stat-card card-inventory " . ($inventario_bajo > 0 ? 'warning' : '') . "'>
                    <div class='stat-content'>
                        <div class='stat-icon'>
                            <i class='fas fa-boxes'></i>
                        </div>
                        <div class='stat-info'>
                            <h3>Stock Bajo</h3>
                            <span class='stat-number'>$inventario_bajo</span>
                        </div>
                    </div>
                    <div class='stat-badge'>" . ($inventario_bajo > 0 ? '¡Alerta!' : 'Estable') . "</div>
                </a>";
    }

    // Estadísticas para Recepcionista
    if ($id_rol == 2) {
        echo "
                <a href='$url_pacientes_lista' class='stat-card card-patient'>
                    <div class='stat-content'>
                        <div class='stat-icon'>
                            <i class='fas fa-user-injured'></i>
                        </div>
                        <div class='stat-info'>
                            <h3>Total Pacientes</h3>
                            <span class='stat-number'>$total_pacientes</span>
                        </div>
                    </div>
                    <div class='stat-badge'>Registrados</div>
                </a>

                <a href='$url_citas_hoy' class='stat-card card-appointment'>
                    <div class='stat-content'>
                        <div class='stat-icon'>
                            <i class='fas fa-calendar-day'></i>
                        </div>
                        <div class='stat-info'>
                            <h3>Citas Hoy</h3>
                            <span class='stat-number'>$citas_hoy</span>
                        </div>
                    </div>
                    <div class='stat-badge'>Programadas</div>
                </a>

                <a href='$url_citas_lista' class='stat-card card-pending'>
                    <div class='stat-content'>
                        <div class='stat-icon'>
                            <i class='fas fa-calendar-check'></i>
                        </div>
                        <div class='stat-info'>
                            <h3>Citas Pendientes</h3>
                            <span class='stat-number'>$citas_pendientes</span>
                        </div>
                    </div>
                    <div class='stat-badge'>Por atender</div>
                </a>";

    }

    echo "      </div>
            </div>

            <!-- Sección de Acciones Rápidas -->
            <div class='quick-actions'>
                <h2 class='section-title'><i class='fas fa-bolt'></i> Acciones Rápidas</h2>
                <div class='actions-grid'>";

    if (in_array($id_rol, [1, 2])) {
        echo "<a href='?page=dashboard&section=pacientes&action=add' class='action-btn btn-patient'>
                <div class='action-icon'>
                    <i class='fas fa-user-plus'></i>
                </div>
                <span class='action-text'>Nuevo Paciente</span>
                <div class='action-arrow'>
                    <i class='fas fa-chevron-right'></i>
                </div>
            </a>";
    }
    
    if (in_array($id_rol, [1, 2])) {
        echo "<a href='?page=dashboard&section=citas&action=add' class='action-btn btn-appointment'>
                <div class='action-icon'>
                    <i class='fas fa-calendar-plus'></i>
                </div>
                <span class='action-text'>Nueva Cita</span>
                <div class='action-arrow'>
                    <i class='fas fa-chevron-right'></i>
                </div>
            </a>";
    }
    
    if (in_array($id_rol, [1, 3])) {
        echo "<a href='?page=dashboard&section=muestras&action=add' class='action-btn btn-sample'>
                <div class='action-icon'>
                    <i class='fas fa-vial'></i>
                </div>
                <span class='action-text'>Nueva Muestra</span>
                <div class='action-arrow'>
                    <i class='fas fa-chevron-right'></i>
                </div>
            </a>";
    }
    
    if (in_array($id_rol, [1, 3])) {
        echo "<a href='?page=dashboard&section=inventario&action=añadir' class='action-btn btn-inventory'>
                <div class='action-icon'>
                    <i class='fas fa-box'></i>
                </div>
                <span class='action-text'>Agregar Inventario</span>
                <div class='action-arrow'>
                    <i class='fas fa-chevron-right'></i>
                </div>
            </a>";
    }

    if ($id_rol == 1) {
        echo "<a href='?page=dashboard&section=usuarios&action=add' class='action-btn btn-users'>
                <div class='action-icon'>
                    <i class='fas fa-user-plus'></i>
                </div>
                <span class='action-text'>Nuevo Usuario</span>
                <div class='action-arrow'>
                    <i class='fas fa-chevron-right'></i>
                </div>
            </a>";
    }

    if (in_array($id_rol, [1, 2,3])) {
        echo "<a href='?page=dashboard&section=resultados&action=add' class='action-btn btn-results'>
                <div class='action-icon'>
                    <i class='fas fa-file-medical'></i>
                </div>
                <span class='action-text'>Nuevo Resultado</span>
                <div class='action-arrow'>
                    <i class='fas fa-chevron-right'></i>
                </div>
            </a>";
    }

    echo "  </div>
            </div>
        </div>";
    break;
}
?>

        

</main>

<script>
const sidebar = document.getElementById('sidebar');
const mainContent = document.getElementById('mainContent');
const sidebarToggle = document.getElementById('sidebarFloatingToggle');
const topToggleBar = document.getElementById('topToggleBar');
let lastIsMobile = window.innerWidth <= 900;
let initializedScreenCheck = false;

function actualizarIconoSidebar() {
    if (!sidebar || !topToggleBar) return;

    if (window.innerWidth <= 900) {
        topToggleBar.style.left = '0';
        return;
    }

    if (sidebar.classList.contains('sidebar-hidden')) {
        topToggleBar.style.left = '0';
        return;
    }

    // Posición exacta al ras del borde del sidebar.
    const sidebarWidth = sidebar.getBoundingClientRect().width || 230;
    topToggleBar.style.left = Math.max(0, sidebarWidth) + 'px';
}

function aplicarEstadoSidebar(oculto, persist = true) {
    if (!sidebar || !mainContent) return;

    sidebar.classList.toggle('sidebar-hidden', oculto);
    mainContent.classList.toggle('menu-hidden', oculto);
    if (persist) {
        localStorage.setItem('sidebarHidden', oculto ? '1' : '0');
    }
    actualizarIconoSidebar();
}

function toggleSidebar() {
    if (!sidebar) return;
    const oculto = !sidebar.classList.contains('sidebar-hidden');
    const persist = window.innerWidth > 900;
    aplicarEstadoSidebar(oculto, persist);
}

function checkScreenSize() {
    if (!sidebar) return;

    const isMobile = window.innerWidth <= 900;
    if (isMobile) {
        // En movil: cerrar al cargar por primera vez y al pasar de desktop a movil.
        if (!initializedScreenCheck || !lastIsMobile) {
            aplicarEstadoSidebar(true, false);
        }
        document.documentElement.classList.remove('sidebar-hidden-init');
        actualizarIconoSidebar();
        lastIsMobile = true;
        initializedScreenCheck = true;
        return;
    }

    const wasHidden = localStorage.getItem('sidebarHidden') === '1';
    aplicarEstadoSidebar(wasHidden);
    document.documentElement.classList.remove('sidebar-hidden-init');
    lastIsMobile = false;
    initializedScreenCheck = true;
}

if (sidebarToggle) {
    sidebarToggle.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        toggleSidebar();
    });
}

document.addEventListener('click', function(e) {
    if (!sidebar) return;
    if (window.innerWidth > 900) return;
    if (sidebar.classList.contains('sidebar-hidden')) return;

    const clickDentroSidebar = sidebar.contains(e.target);
    const clickEnToggle = sidebarToggle && sidebarToggle.contains(e.target);
    if (!clickDentroSidebar && !clickEnToggle) {
        aplicarEstadoSidebar(true, false);
    }
});

checkScreenSize();
window.addEventListener('resize', checkScreenSize);



// Mejorar la experiencia del formulario
document.addEventListener('DOMContentLoaded', function() {
    // Validación de formularios
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitter = e.submitter || document.activeElement;
            if (submitter && (submitter.formNoValidate || submitter.hasAttribute('formnovalidate'))) {
                return;
            }

            const requiredFields = form.querySelectorAll('[required]');
            let valid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.style.borderColor = '#d32f2f';
                    valid = false;
                } else {
                    field.style.borderColor = '';
                }
            });
            
            if (!valid) {
                e.preventDefault();
                alert('Por favor, complete todos los campos requeridos.');
            }
        });
    });
    
    // Tooltips para acciones
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(el => {
        if (el.closest('.sidebar')) return;

        el.addEventListener('mouseenter', function() {
            const tooltip = document.createElement('div');
            tooltip.className = 'custom-tooltip';
            tooltip.textContent = this.getAttribute('data-tooltip');
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.top = (rect.top - 35) + 'px';
            tooltip.style.left = (rect.left + rect.width/2 - tooltip.offsetWidth/2) + 'px';
            
            this.tooltip = tooltip;
        });
        
        el.addEventListener('mouseleave', function() {
            if (this.tooltip) {
                this.tooltip.remove();
            }
        });
    });
});
</script>

<script src="assets/js/sweetalert2.min.js"></script>

<script>
document.querySelectorAll('.logout-trigger').forEach(function(trigger) {
    trigger.addEventListener('click', function(e) {
        e.preventDefault();

        Swal.fire({
            title: '¿Cerrar sesión?',
            text: "Tu sesión se cerrará y deberás iniciar nuevamente.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sí, salir',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = "index.php?page=logout";
            }
        });
    });
});
</script>


<script>
document.addEventListener("DOMContentLoaded", function() {

    // Activar SweetAlert en botones de eliminar usuario
    document.querySelectorAll('.deleteUserBtn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const userId = this.dataset.id;

            Swal.fire({
                title: "¿Eliminar usuario?",
                text: "Esta acción no se puede deshacer.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Sí, eliminar",
                cancelButtonText: "Cancelar",
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6"
            }).then(result => {
                if (result.isConfirmed) {
                    window.location.href =
                        `?page=dashboard&section=usuarios&action=delete&id=${userId}`;
                }
            });
        });
    });

    // Activar/desactivar usuario desde listado
    document.querySelectorAll('.toggleUserBtn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const userId = this.dataset.id;
            const accion = this.dataset.accion || 'Cambiar estado';

            Swal.fire({
                title: accion + ' usuario',
                text: '¿Deseas continuar con esta acción?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, continuar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#6c757d'
            }).then(result => {
                if (result.isConfirmed) {
                    window.location.href = `?page=dashboard&section=usuarios&action=toggle&id=${userId}`;
                }
            });
        });
    });

});
</script>

<?php if (!empty($GLOBALS['globalJS'])): ?>
<script>
document.addEventListener("DOMContentLoaded", function() {
    <?= $GLOBALS['globalJS'] ?>
});
</script>
<?php endif; ?>

</body>
</html>
