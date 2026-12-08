<?php
require_once 'includes/auth.php';
require_once 'includes/database.php';

/* ============================================================
   MODULO PACIENTES
   Interfaz principal que enlaza al registro y consulta de pacientes
   ============================================================ */
function mostrarPacientesHome($conexion) {
    ?>
    <div class="profile-home">

        <div class="profile-welcome-card">
            <div class="profile-welcome-content">
                <h1>Gestión de Pacientes</h1>
                <div class="profile-lab-name">Registro, consulta y actualización de pacientes</div>
            </div>
            <div class="profile-welcome-graphic">
                <i class="fas fa-user-injured"></i>
            </div>
        </div>

        <div class="profile-config-section">
            <h2 class="section-title"><i class="fas fa-address-book"></i> Panel de Pacientes</h2>

            <div class="profile-config-grid pacientes-grid" style="display:grid;grid-template-columns:repeat(2, minmax(0, 1fr)) !important;gap:16px !important;width:100% !important;align-items:stretch;">
                <a href="?page=dashboard&section=pacientes&action=list" class="config-card card-users" style="width:100%;max-width:none;min-width:0;">
                    <div class="config-content">
                        <div class="config-icon stat-icon"><i class="fas fa-user-cog"></i></div>
                        <div class="config-info">
                            <h3>Gestión de Pacientes</h3>
                            <p>Administra el registro, consulta y actualizacion de pacientes dentro del sistema.</p>
                        </div>
                    </div>
                </a>

                <a href="?page=dashboard&section=pacientes&action=historial" class="config-card card-results" style="width:100%;max-width:none;min-width:0;">
                    <div class="config-content">
                        <div class="config-icon stat-icon"><i class="fas fa-notes-medical"></i></div>
                        <div class="config-info">
                            <h3>Historial de Pacientes</h3>
                            <p>Consulta por cedula el historial de citas, muestras y resultados del paciente.</p>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <div class="profile-info-section">
            <h2 class="section-title"><i class="fas fa-info-circle"></i> Recomendaciones</h2>
            <div class="info-item-card info-user">
                <div class="info-item-content">
                    <p>Verifica la cedula antes de registrar un paciente nuevo. Si se trata de un menor sin cedula, primero debe existir la madre o el padre dentro del modulo.</p>
                </div>
            </div>
        </div>

    </div>
    <?php
}

?>