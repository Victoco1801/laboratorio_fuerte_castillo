<?php
require_once 'includes/auth.php';
require_once 'includes/database.php';

/* ============================================================
   MÓDULO INVENTARIO
   ============================================================ */

   function invetarioHome($conexion) {
    ?>

    <style>
        .card-exam-inventory::before {
            background: linear-gradient(90deg, #ef4444, #dc2626) !important;
        }

        .card-exam-inventory .config-icon,
        .card-exam-inventory .stat-icon {
            background: linear-gradient(135deg, #ef4444, #dc2626) !important;
            color: #ffffff !important;
        }
    </style>


    <div class="profile-home">

        <div class="profile-welcome-card">
            <div class="profile-welcome-content">
                <h1>Gestión de Inventario</h1>
                <div class="profile-lab-name">Control de Categorias, Proveedores e Insumos</div>
            </div>
            <div class="profile-welcome-graphic">
                <i class="fas fa-boxes" ></i>
            </div>
        </div>

        <div class="profile-config-section">
            <h2 class="section-title"><i class="fas fa-cubes" ></i> Panel de Control de Inventario</h2>

            <div class="profile-config-grid">

                <a href="?page=dashboard&section=inventario&action=categorias" class="config-card card-users">
                    <div class="config-content">
                        <div class="config-icon stat-icon"><i class="fas fa-boxes"></i></div>
                        <div class="config-info">
                            <h3>Categorias</h3>
                            <p>Visualizacion y gestion de categorias para insumos y reactivos.</p>
                        </div>
                    </div>
                </a>   

                <a href="?page=dashboard&section=inventario&action=proveedor" class="config-card card-security" >
                    <div class="config-content">
                        <div class="config-icon"><i class="fas fa-truck"></i></div>
                        <div class="config-info">
                            <h3>Proveedores</h3>
                            <p>Visualización y administración de todos los proveedores.</p>
                        </div>
                    </div>
                </a>
                
                <a href="?page=dashboard&section=inventario&action=implementos" class="config-card card-password" >
                    <div class="config-content">
                        <div class="config-icon"><i class="fas fa-flask"></i></div>
                        <div class="config-info">
                            <h3>Insumos</h3>
                            <p>Visualización y gestión de todos los insumos del laboratorio.</p>
                        </div>
                    </div>
                </a>

                <a href="?page=dashboard&section=inventario&action=examen_inventario" class="config-card card-exam-inventory" >
                    <div class="config-content">
                        <div class="config-icon stat-icon"><i class="fas fa-clipboard-list"></i></div>
                        <div class="config-info">
                            <h3>Insumos utilizados por examen</h3>
                            <p>Configura consumo estimado por examen para descuento automatico de stock.</p>
                        </div>
                    </div>
                </a>





                <a href="?page=dashboard&section=inventario&action=stock" class="config-card card-pending">
                    <div class="config-content">
                        <div class="config-icon stat-icon"><i class="fas fa-chart-line"></i></div>
                        <div class="config-info">
                            <h3>Control de Stock</h3>
                            <p>Monitoreo de existencias y alertas de stock mínimo.</p>
                        </div>
                    </div>
                </a>

            </div>
        </div>

        <div class="profile-info-section">
            <h2 class="section-title"><i class="fas fa-clipboard-list" ></i> Protocolo de Control de Inventario</h2>
            <div class="info-item-card info-user">
                <div class="info-item-content">
                    <p>
                        <i class="fas fa-calendar-check" ></i> 
                        <strong>Control de Vencimientos:</strong> 
                        Revisar semanalmente productos próximos a vencer. Reportar con <strong>30 días</strong> de anticipación.
                    </p>
                    <p style="margin-top: 10px;">
                        <i class="fas fa-exclamation-triangle" ></i>
                        <strong>Stock Crítico:</strong> 
                        Activar alertas cuando el inventario esté por debajo del <strong>mínimo establecido</strong> por el laboratorio.
                    </p>
                    <p style="margin-top: 10px;">
                        <i class="fas fa-clipboard-check"></i>
                        <strong>Inventario Físico:</strong> 
                        Realizar conteo periódico y conciliar con el sistema. Solo personal <strong>autorizado</strong> puede realizar ajustes.
                    </p>
                </div>
            </div>
        </div>

    </div>
    <?php
}
?>