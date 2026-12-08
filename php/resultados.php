<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

/* ============================================================
   MÓDULO RESULTADOS
   Interfaz principal: Ingreso, Validación y Entrega
   ============================================================ */
function mostrarResultadosHome($conexion) {
    $id_rol = intval($_SESSION['id_rol'] ?? 0);
    ?>

    <div class="profile-home">

        <div class="profile-welcome-card">
            <div class="profile-welcome-content">
                <h1>Gestión de Resultados</h1>
                <div class="profile-lab-name">Flujo de trabajo: Registro, Validación Médica y Despacho</div>
            </div>
            <div class="profile-welcome-graphic">
                <i class="fas fa-microscope"></i>
            </div>
        </div>

        <div class="profile-config-section">
            <h2 class="section-title"><i class="fas fa-tasks"></i> Flujo de Fases</h2>

            <div class="profile-config-grid">

 <?php if (in_array($id_rol, [1, 3])): ?>
                <a href="?page=dashboard&section=resultados&action=ingreso" class="config-card card-users">
                    <div class="config-content">
                        <div class="config-icon stat-icon" ><i class="fas fa-keyboard"></i></div>
                        <div class="config-info">
                            <h3>1. Ingreso de Resultados</h3>
                            <p>Carga de valores obtenidos en el laboratorio</p>
                        </div>
                    </div>
                    <div class="config-badge" style="background: #880694; color: white;">Primera Fase</div>
                </a>
<?php endif; ?>

 <?php if ($id_rol == 1): ?>

                <a href="?page=dashboard&section=resultados&action=validacion" class="config-card card-results">
                    <div class="config-content">
                        <div class="config-icon stat-icon" ><i class="fas fa-user-check"></i></div>
                        <div class="config-info">
                            <h3>2. Validación Médica</h3>
                            <p>Revisión y firma autorizada por el administrador/bioanalista</p>
                        </div>
                    </div>
                    <div class="config-badge" style="background: #1a964e;color: white;">Segunda Fase</div>
                </a>
<?php endif; ?>

 <?php if (in_array($id_rol, [1, 2])): ?>

                <a href="?page=dashboard&section=resultados&action=entrega" class="config-card card-pending">
                    <div class="config-content">
                        <div class="config-icon stat-icon" ><i class="fas fa-file-pdf"></i></div>
                        <div class="config-info">
                            <h3>3. Entrega Final</h3>
                            <p>Generación de reportes y entrega al paciente</p>
                        </div>
                    </div>
                    <div class="config-badge" style="background: #bb7519;color: white;">Fase Final</div>
                </a>
<?php endif; ?>
            </div>
        </div>

        <div class="profile-info-section">
            <h2 class="section-title"><i class="fas fa-info-circle"></i> Protocolo de Seguridad</h2>
            <div class="info-item-card info-user">
                <div class="info-item-content">
                    <p>
                        <i class="fas fa-shield-alt" style="margin-right: 8px; color: #2c3e50;"></i> 
                        <strong>Nota Importante:</strong> 
                        Un resultado no podrá ser entregado hasta que haya sido <strong>validado</strong> por el personal autorizado. 
                        Los resultados validados no pueden ser modificados sin un permiso especial del administrador.
                    </p>
                </div>
            </div>
        </div>

    </div>

<?php
}
?>