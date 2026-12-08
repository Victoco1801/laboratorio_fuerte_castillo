<?php
/**
 * ARCHIVO ÚNICO: Reportes y Respaldo de Base de Datos
 * Laboratorio Clínico Fuerte Castillo
 * Todo en un mismo archivo - SIN ERRORES DE CABECERAS
 */

require_once 'includes/database.php';
require_once 'includes/auth.php';

/* ============================================================
   IMPORTANTE: PROCESAR RESPALDO ANTES DE CUALQUIER HTML
   ============================================================ */
if (isset($_GET['action']) && $_GET['action'] == 'backup_confirm') {
    // Limpiar cualquier salida previa
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    generarRespaldoBD($conexion);
    exit();
}

/* ============================================================
   MÓDULO Reportes - Función Principal
   ============================================================ */
function mostrarReportesHome($conexion) {
    
    // Procesar alerta de confirmación
    if (isset($_GET['action']) && $_GET['action'] == 'backup') {
        $GLOBALS['globalJS'] .= "
            Swal.fire({
                title: '¿Generar Respaldo de Base de Datos?',
                text: 'Esta acción generará un archivo SQL con todo el contenido de la base de datos. ¿Desea continuar?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, generar respaldo',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '?page=dashboard&section=reportes&action=backup_confirm';
                }
            });
        ";
    }
?>

    <div class="profile-home">
        <div class="profile-welcome-card">
            <div class="profile-welcome-content">
                <h1>Gestión de Reportes</h1>
                <div class="profile-lab-name">Generación de reportes por secciones</div>
            </div>
            <div class="profile-welcome-graphic">
                <i class="fas fa-chart-bar"></i>
            </div>
        </div>

        <div class="profile-config-section">
            <h2 class="section-title"><i class="fas fa-folder-open"></i> Secciones de Reportes</h2>

            <div class="profile-config-grid">
                <a href="?page=dashboard&section=reportes&action=citas" class="config-card card-security">
                    <div class="config-content">
                        <div class="config-icon stat-icon"><i class="fas fa-calendar-check"></i></div>
                        <div class="config-info">
                            <h3>1. Reportes de Citas</h3>
                            <p>Generación de reportes de citas clasificada depende la acción</p>
                        </div>
                    </div>
                </a>

                <a href="?page=dashboard&section=reportes&action=muestras" class="config-card card-results">
                    <div class="config-content">
                        <div class="config-icon stat-icon"><i class="fas fa-vial"></i></div>
                        <div class="config-info">
                            <h3>2. Reportes de Muestras</h3>
                            <p>Generación de reportes de muestras clasificada depende la acción</p>
                        </div>
                    </div>
                </a>

                <a href="?page=dashboard&section=reportes&action=resultados" class="config-card card-pending">
                    <div class="config-content">
                        <div class="config-icon stat-icon"><i class="fas fa-file-medical-alt"></i></div>
                        <div class="config-info">
                            <h3>3. Reportes de Resultados</h3>
                            <p>Generación de reportes de resultados clasificada depende la acción</p>
                        </div>
                    </div>
                </a>

                <a href="?page=dashboard&section=reportes&action=inventario" class="config-card card-users">
                    <div class="config-content">
                        <div class="config-icon stat-icon"><i class="fas fa-boxes"></i></div>
                        <div class="config-info">
                            <h3>4. Reportes de Inventario</h3>
                            <p>Generación de reportes de inventario clasificada depende la acción</p>
                        </div>
                    </div>
                </a>

                <a href="?page=dashboard&section=reportes&action=analisis" class="config-card card-results">
                    <div class="config-content">
                        <div class="config-icon stat-icon"><i class="fas fa-microscope"></i></div>
                        <div class="config-info">
                            <h3>5. Reportes de Gestión de Análisis</h3>
                            <p>Auditoría de categorías, exámenes y parámetros</p>
                        </div>
                    </div>
                </a>

                <a href="?page=dashboard&section=reportes&action=pacientes" class="config-card card-security">
                    <div class="config-content">
                        <div class="config-icon stat-icon"><i class="fas fa-user-injured"></i></div>
                        <div class="config-info">
                            <h3>6. Reportes de Pacientes</h3>
                            <p>Generación de reportes de pacientes clasificada por acción</p>
                        </div>
                    </div>
                </a>

                <a href="?page=dashboard&section=reportes&action=usuarios" class="config-card card-users">
                    <div class="config-content">
                        <div class="config-icon stat-icon"><i class="fas fa-users-cog"></i></div>
                        <div class="config-info">
                            <h3>7. Reportes de Usuarios</h3>
                            <p>Generación de reportes de usuarios clasificada por acción</p>
                        </div>
                    </div>
                </a>

                <a href="?page=dashboard&section=reportes&action=sesiones" class="config-card card-pending">
                    <div class="config-content">
                        <div class="config-icon stat-icon"><i class="fas fa-user-clock"></i></div>
                        <div class="config-info">
                            <h3>8. Reportes de Sesiones</h3>
                            <p>Consulta de inicios, cierres y actividad de sesiones del sistema</p>
                        </div>
                    </div>
                </a>

                <!-- Respaldo de Base de Datos - Ahora usa action=backup -->
                <a href="?page=dashboard&section=reportes&action=backup" class="config-card">
                    <div class="config-content">
                        <div class="config-icon stat-icon" style="background: #4cd964; color: white;">
                            <i class="fas fa-database"></i>
                        </div>
                        <div class="config-info">
                            <h3>9. Respaldo de Base de Datos</h3>
                            <p>Generar archivo de respaldo completo de la base de datos</p>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <div class="profile-info-section">
            <h2 class="section-title"><i class="fas fa-info-circle"></i> Protocolo de Seguridad</h2>
            <div class="info-item-card info-user">
                <div class="info-item-content">
                    <p>
                        <i class="fas fa-shield-alt" style="margin-right: 8px; color: #2c3e50;"></i> 
                        <strong>Nota Importante:</strong> 
                        Los reportes solo pueden ser vistos por personal <strong>autorizado</strong> solamente.
                    </p>
                    <p style="margin-top: 10px;">
                        <i class="fas fa-database" style="margin-right: 8px; color: #4cd964;"></i>
                        <strong>Respaldo de BD:</strong> 
                        El respaldo de base de datos generará un archivo SQL con toda la información del sistema.
                    </p>
                </div>
            </div>
        </div>
    </div>

<?php
}

/* ============================================================
   FUNCIÓN PARA GENERAR RESPALDO DE BASE DE DATOS - CORREGIDA
   ============================================================ */
function generarRespaldoBD($conexion) {
    
    // Obtener nombre de la base de datos actual
    $result = mysqli_query($conexion, "SELECT DATABASE()");
    $row = mysqli_fetch_row($result);
    $database = $row[0];
    
    // Configurar nombre del archivo
    $fecha = date('Y-m-d_H-i-s');
    $filename = "laboratorio_fuerte_castillo_db_{$fecha}.sql";
    
    // LIMPIAR COMPLETAMENTE EL BUFFER DE SALIDA
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Configurar headers para descarga
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    
    // ========================================
    // ENCABEZADO DEL ARCHIVO SQL
    // ========================================
    echo "-- ===================================================\n";
    echo "-- RESPALDO COMPLETO DE BASE DE DATOS\n";
    echo "-- Laboratorio Clínico Fuerte Castillo\n";
    echo "-- ===================================================\n";
    echo "-- Base de datos: " . $database . "\n";
    echo "-- Fecha: " . date('Y-m-d H:i:s') . "\n";
    echo "-- Archivo: " . $filename . "\n";
    echo "-- Versión MySQL: " . mysqli_get_server_info($conexion) . "\n";
    echo "-- ===================================================\n\n";
    
    echo "SET FOREIGN_KEY_CHECKS = 0;\n";
    echo "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n";
    echo "SET AUTOCOMMIT = 0;\n";
    echo "START TRANSACTION;\n\n";
    
    // ========================================
    // OBTENER TODAS LAS TABLAS
    // ========================================
    $tables_query = mysqli_query($conexion, "SHOW TABLES");
    
    while ($row = mysqli_fetch_row($tables_query)) {
        $tabla = $row[0];
        
        echo "\n-- --------------------------------------------------\n";
        echo "-- Tabla: `{$tabla}`\n";
        echo "-- --------------------------------------------------\n\n";
        
        // 1. DROP TABLE IF EXISTS
        echo "DROP TABLE IF EXISTS `{$tabla}`;\n";
        
        // 2. CREATE TABLE
        $create_query = mysqli_query($conexion, "SHOW CREATE TABLE `{$tabla}`");
        $create_row = mysqli_fetch_assoc($create_query);
        echo $create_row['Create Table'] . ";\n\n";
        mysqli_free_result($create_query);
        
        // 3. INSERT DATOS
        $data_query = mysqli_query($conexion, "SELECT * FROM `{$tabla}`");
        $num_rows = mysqli_num_rows($data_query);
        
        if ($num_rows > 0) {
            echo "-- Volcando datos: {$num_rows} registros\n";
            
            // Obtener nombres de columnas
            $fields_info = mysqli_fetch_fields($data_query);
            $column_names = [];
            foreach ($fields_info as $field) {
                $column_names[] = "`" . $field->name . "`";
            }
            $columns_str = implode(", ", $column_names);
            
            // Procesar cada fila
            while ($fila = mysqli_fetch_assoc($data_query)) {
                $values = [];
                foreach ($fila as $valor) {
                    if ($valor === null) {
                        $values[] = 'NULL';
                    } else {
                        $valor_escapado = mysqli_real_escape_string($conexion, $valor);
                        $values[] = "'" . $valor_escapado . "'";
                    }
                }
                $values_str = implode(", ", $values);
                echo "INSERT INTO `{$tabla}` ({$columns_str}) VALUES ({$values_str});\n";
            }
            echo "\n";
        } else {
            echo "-- No hay datos para esta tabla\n\n";
        }
        
        mysqli_free_result($data_query);
    }
    
    mysqli_free_result($tables_query);
    
    exit();
}

?>  