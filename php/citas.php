<?php
require_once 'includes/auth.php';
require_once 'includes/database.php';

/* ============================================================
   MÓDULO CITAS
   Interfaz principal que enlaza a la gestión de citas
   ============================================================ */

   function mostrarCitasHome($conexion) {
    ?>
    <div class="profile-home">

        <div class="profile-welcome-card citas-welcome-card">
            <div class="profile-welcome-content">
                <h1>Gestión de Citas</h1>
                <div class="profile-lab-name">Programación, Cronograma y Control de Asistencia</div>
            </div>
            <div class="profile-welcome-graphic">
                <i class="fas fa-calendar-alt"></i>
            </div>
        </div>

        <div class="profile-config-section">
            <h2 class="section-title"><i class="fas fa-calendar-check"></i> Panel de Control Operativo</h2>

            <div class="profile-config-grid citas-grid">
                
                <a href="?page=dashboard&section=citas&action=list" class="config-card card-password">
                    <div class="config-content">
                        <div class="config-icon"><i class="fas fa-clock"></i></div>
                        <div class="config-info">
                            <h3>Programación de Citas</h3>
                            <p>Asignación ordenada por fecha, hora y modalidad (Presencial/Domicilio).</p>
                        </div>
                    </div>
                </a>

                <a href="?page=dashboard&section=citas&action=cronograma" class="config-card card-security">
                    <div class="config-content">
                        <div class="config-icon"><i class="fas fa-table"></i></div>
                        <div class="config-info">
                            <h3>Cronograma de Citas</h3>
                            <p>Visualización estructurada por tipo de examen para planificación técnica.</p>
                        </div>
                    </div>
                </a>


                <!-- <a href="?page=dashboard&section=citas&action=fichas" class="config-card card-password">
                    <div class="config-content">
                        <div class="config-icon"><i class="fas fa-id-card"></i></div>
                        <div class="config-info">
                            <h3>Fichas de Atención</h3>
                            <p>Generación de ficha interna para soporte y control de muestras.</p>
                        </div>
                    </div>
                </a> -->

            </div>
        </div>

        <div class="profile-info-section citas-info-section">
            <h2 class="section-title"><i class="fas fa-history"></i> Protocolo de Horario Operativo</h2>
            <div class="info-item-card info-user citas-info-card" style="border-left: 5px solid #00b4db;">
                <div class="info-item-content">
                    <p><strong><i class="fas fa-sun"></i> Lunes a Viernes:</strong> 7:00 am a 3:00 pm</p>
                    <p><strong><i class="fas fa-calendar-day"></i> Sábados:</strong> 7:00 am a 12:00 pm</p>
                    <p><strong><i class="fas fa-vial"></i> Control de Muestras:</strong> 7:00 am a 10:30 am</p>
                </div>
            </div>
            <p class="user-tip" style="margin-top: 15px;">
                <i class="fas fa-info-circle"></i> Respeta la capacidad operativa para evitar choques de horario.
            </p>
        </div>

    </div>
    <?php
}