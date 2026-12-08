<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';



/* ============================================================
   MÓDULO ANALISIS
   Interfaz principal que enlaza a: Categorías, Exámenes y Parámetros
   ============================================================ */
function mostrarAnalisisHome($conexion) {
	?>

	<div class="profile-home">

		<div class="profile-welcome-card">
			<div class="profile-welcome-content">
				<h1>Gestión de Análisis</h1>
				<div class="profile-lab-name">Gestiona categorías, exámenes y parámetros</div>
			</div>
			<div class="profile-welcome-graphic">
				<i class="fas fa-vials"></i>
			</div>
		</div>

		<div class="profile-config-section">
			<h2 class="section-title"><i class="fas fa-flask"></i> Administración de Análisis</h2>

			<div class="profile-config-grid">
				<a href="?page=dashboard&section=analisis&action=categorias&act=listar" class="config-card card-users">
					<div class="config-content">
						<div class="config-icon stat-icon"><i class="fas fa-folder-open"></i></div>
						<div class="config-info">
							<h3>Categorías</h3>
							<p>Crear, editar y eliminar categorías de análisis</p>
						</div>
					</div>
					<!-- <div class="config-badge">Categorías</div> -->
				</a>

				<a href="?page=dashboard&section=analisis&action=examenes" class="config-card card-results">
					<div class="config-content">
						<div class="config-icon stat-icon"><i class="fas fa-file-medical"></i></div>
						<div class="config-info">
							<h3>Exámenes</h3>
							<p>Definir exámenes asociados a cada categoría</p>
						</div>
					</div>
					<!-- <div class="config-badge">Exámenes</div> -->
				</a>

				<a href="?page=dashboard&section=analisis&action=estudios" class="config-card card-pending">
					<div class="config-content">
						<div class="config-icon stat-icon"><i class="fas fa-list"></i></div>
						<div class="config-info">
							<h3>Estudios</h3>
							<p>Componentes/valores que conforman cada examen</p>
						</div>
					</div>
					<!-- <div class="config-badge">Estudios</div> -->
				</a>
			</div>
		</div>

		<div class="profile-info-section">
			<h2 class="section-title"><i class="fas fa-info-circle"></i> Notas</h2>
			<div class="info-item-card info-user">
				<div class="info-item-content">
					<p>Antes de ingresar resultados cree primero las <strong>Categorías</strong>, luego los <strong>Exámenes</strong> y finalmente los <strong>Parámetros</strong> que necesita cada examen.</p>
				</div>
			</div>
		</div>

	</div>

<?php
}

// Si se requiere, aquí puede agregarse un enrutador simple para incluir páginas específicas
// por ejemplo: includes/analisis/categorias.php, includes/analisis/examenes.php, includes/analisis/parametros.php

?>
<?php
