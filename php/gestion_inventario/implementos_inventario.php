<?php

if (!function_exists('invRegistrarAuditoriaGeneral')) {
function invObtenerActorInventario($conexion)
{
	$usuario_id = intval($_SESSION['user_id'] ?? ($_SESSION['id'] ?? 0));
	$nombre = 'Sistema';

	if ($usuario_id > 0) {
		$st = $conexion->prepare("SELECT nombre FROM usuarios WHERE id = ? LIMIT 1");
		if ($st) {
			$st->bind_param('i', $usuario_id);
			$st->execute();
			$rs = $st->get_result();
			if ($rs && $rs->num_rows > 0) {
				$nombre = (string)$rs->fetch_assoc()['nombre'];
			}
			$st->close();
		}
	}

	return [$usuario_id, $nombre];
}

function invRegistrarAuditoriaGeneral($conexion, $accion, $entidad, $entidadId, $descripcion, $estado = 'activo', $cantidad = 0)
{
	[$usuario_id, $nombre] = invObtenerActorInventario($conexion);
	$ip = $_SERVER['REMOTE_ADDR'] ?? null;

	$sql = "INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'inventario', ?, ?, ?, ?, ?, ?, ?)";
	$st = $conexion->prepare($sql);
	if ($st) {
		$st->bind_param('isssisdss', $usuario_id, $nombre, $accion, $entidad, $entidadId, $descripcion, $cantidad, $estado, $ip);
		$st->execute();
		$st->close();
	}
}
}

function inventarioTablaExiste($conexion, $tabla)
{
	$tabla = trim((string)$tabla);
	if ($tabla === '') {
		return false;
	}

	$stmt = $conexion->prepare(
		"SELECT COUNT(*) AS total
		 FROM INFORMATION_SCHEMA.TABLES
		 WHERE TABLE_SCHEMA = DATABASE()
		   AND TABLE_NAME = ?"
	);

	if (!$stmt) {
		return false;
	}

	$stmt->bind_param('s', $tabla);
	$stmt->execute();
	$result = $stmt->get_result();
	$row = $result ? $result->fetch_assoc() : null;

	return isset($row['total']) && intval($row['total']) > 0;
}

function inventarioTablaTieneColumna($conexion, $tabla, $columna)
{
	$tabla = trim((string)$tabla);
	$columna = trim((string)$columna);
	if ($tabla === '' || $columna === '') {
		return false;
	}

	$stmt = $conexion->prepare(
		"SELECT COUNT(*) AS total
		 FROM INFORMATION_SCHEMA.COLUMNS
		 WHERE TABLE_SCHEMA = DATABASE()
		   AND TABLE_NAME = ?
		   AND COLUMN_NAME = ?"
	);

	if (!$stmt) {
		return false;
	}

	$stmt->bind_param('ss', $tabla, $columna);
	$stmt->execute();
	$result = $stmt->get_result();
	$row = $result ? $result->fetch_assoc() : null;

	return isset($row['total']) && intval($row['total']) > 0;
}

function inventarioTieneColumnaCodigo($conexion)
{
	return inventarioTablaTieneColumna($conexion, 'inventario', 'codigo');
}

function obtenerPrefijoCategoriaInventario($conexion, $idCategoria)
{
	$idCategoria = intval($idCategoria);

	$stmt = $conexion->prepare("SELECT codigo FROM categorias_inventario WHERE id = ? LIMIT 1");
	if (!$stmt) {
		return null;
	}

	$stmt->bind_param('i', $idCategoria);
	$stmt->execute();
	$result = $stmt->get_result();
	$categoria = $result ? $result->fetch_assoc() : null;

	if (!$categoria || empty($categoria['codigo'])) {
		return null;
	}

	$prefijo = strtoupper(trim($categoria['codigo']));
	$prefijo = preg_replace('/[^A-Z0-9]/', '', $prefijo);

	return $prefijo !== '' ? $prefijo : null;
}

function generarCodigoImplementoPorCategoria($conexion, $idCategoria)
{
	if (!inventarioTieneColumnaCodigo($conexion)) {
		return null;
	}

	$prefijo = obtenerPrefijoCategoriaInventario($conexion, $idCategoria);
	if ($prefijo === null) {
		return null;
	}

	$regexCodigo = '^' . $prefijo . '-?[0-9]{4}$';
	$stmt = $conexion->prepare(
		"SELECT MAX(CAST(RIGHT(REPLACE(codigo, '-', ''), 4) AS UNSIGNED)) AS ultimo
		 FROM inventario
		 WHERE codigo REGEXP ?"
	);

	if (!$stmt) {
		return null;
	}

	$stmt->bind_param('s', $regexCodigo);
	$stmt->execute();
	$result = $stmt->get_result();
	$row = $result ? $result->fetch_assoc() : null;

	$ultimo = isset($row['ultimo']) ? intval($row['ultimo']) : 0;
	$siguiente = $ultimo + 1;

	// Formato acordado: PREFIJO + correlativo de 4 digitos, sin guion (ej: VER0006)
	return sprintf('%s%04d', $prefijo, $siguiente);
}

function generarLoteDesdeCodigo($codigo)
{
	$codigo = strtoupper(trim((string)$codigo));
	if ($codigo === '') {
		return '';
	}

	if (!preg_match('/^([A-Z]+)-?([0-9]{1,})$/', $codigo, $m)) {
		return '';
	}

	$prefijo = $m[1];
	$numero = intval($m[2]);
	return sprintf('%s-L%03d', $prefijo, $numero);
}

function obtenerCategoriasImplementos($conexion)
{
	$categorias = [];

	if (inventarioTablaExiste($conexion, 'categorias_inventario')) {
		$sql = "SELECT id, nombre FROM categorias_inventario ORDER BY nombre ASC";
		$result = $conexion->query($sql);
		if ($result) {
			while ($row = $result->fetch_assoc()) {
				$categorias[] = [
					'id' => intval($row['id']),
					'nombre' => (string)$row['nombre']
				];
			}
		}
		return $categorias;
	}

	if (inventarioTablaExiste($conexion, 'tipo')) {
		$sql = "SELECT id_tipo AS id, nombre_tipo AS nombre FROM tipo ORDER BY nombre_tipo ASC";
		$result = $conexion->query($sql);
		if ($result) {
			while ($row = $result->fetch_assoc()) {
				$categorias[] = [
					'id' => intval($row['id']),
					'nombre' => (string)$row['nombre']
				];
			}
		}
	}

	return $categorias;
}

function categoriaInventarioActiva($conexion, $idCategoria)
{
	$idCategoria = intval($idCategoria);
	if ($idCategoria <= 0 || !inventarioTablaExiste($conexion, 'categorias_inventario')) {
		return false;
	}

	$stmt = $conexion->prepare("SELECT estado FROM categorias_inventario WHERE id = ? LIMIT 1");
	if (!$stmt) {
		return false;
	}

	$stmt->bind_param('i', $idCategoria);
	$stmt->execute();
	$result = $stmt->get_result();
	$row = $result ? $result->fetch_assoc() : null;
	$stmt->close();

	if (!$row) {
		return false;
	}

	return strtoupper(trim((string)($row['estado'] ?? ''))) === 'ACTIVA';
}

function obtenerProveedoresImplementos($conexion)
{
	$proveedores = [];
	if (!inventarioTablaExiste($conexion, 'proveedores')) {
		return $proveedores;
	}

	$sql = "SELECT id, nombre_proveedor FROM proveedores ORDER BY nombre_proveedor ASC";
	$result = $conexion->query($sql);
	if ($result) {
		while ($row = $result->fetch_assoc()) {
			$proveedores[] = [
				'id' => intval($row['id']),
				'nombre' => (string)$row['nombre_proveedor']
			];
		}
	}

	return $proveedores;
}

function mapaPorId($lista)
{
	$mapa = [];
	foreach ($lista as $item) {
		$mapa[intval($item['id'])] = (string)$item['nombre'];
	}
	return $mapa;
}

function ListImplementos($conexion)
{
	if (!inventarioTablaExiste($conexion, 'inventario')) {
		echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> La tabla inventario no existe.</div>";
		return;
	}

	$categoriasMap = mapaPorId(obtenerCategoriasImplementos($conexion));
	$categorias = obtenerCategoriasImplementos($conexion);

	$sql = "SELECT id, codigo, nombre_insumo, id_categoria, id_proveedor, unidad_medida, stock_actual, stock_minimo, stock_maximo, lote, fecha_vencimiento, estado, created_at
			FROM inventario
			ORDER BY nombre_insumo ASC";

	$result = false;
	$stmt = $conexion->prepare($sql);
	if ($stmt) {
		$stmt->execute();
		$result = $stmt->get_result();
	}

	echo '<div class="users-container">';
	echo '<div class="page-header">';
	echo '<a href="?page=dashboard&section=inventario" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
	echo '<h2><i class="fas fa-flask"></i> Gestion de Implementos</h2>';
	echo '<a href="?page=dashboard&section=inventario&action=implementos&act=agregar" class="btn btn-primary"><i class="fas fa-plus"></i> Agregar Implemento</a>';
	echo '</div>';
	echo '<style>
		.btn-state-desactivar{background:#ffebee!important;color:#d32f2f!important;}
		.btn-state-desactivar:hover{background:#d32f2f!important;color:#fff!important;transform:translateY(-2px);}
		.btn-state-activar{background:#e8f5e9!important;color:#2e7d32!important;}
		.btn-state-activar:hover{background:#2e7d32!important;color:#fff!important;transform:translateY(-2px);}
	</style>';

	$eliminado = isset($_GET['eliminado']) ? intval($_GET['eliminado']) : 0;
	$errorEliminar = isset($_GET['error_eliminar']) ? intval($_GET['error_eliminar']) : 0;
	$estadoOk = isset($_GET['estado_ok']) ? intval($_GET['estado_ok']) : 0;
	$estadoError = isset($_GET['estado_error']) ? intval($_GET['estado_error']) : 0;
	$estadoMsg = trim((string)($_GET['estado_msg'] ?? ''));
	if ($eliminado === 1) {
		echo "<script>
			document.addEventListener('DOMContentLoaded', function() {
				Swal.fire('Eliminado', 'Implemento eliminado correctamente.', 'success');
			});
		</script>";
	} elseif ($errorEliminar === 1) {
		echo "<script>
			document.addEventListener('DOMContentLoaded', function() {
				Swal.fire('No se pudo eliminar', 'El implemento puede estar asociado a otros registros.', 'error');
			});
		</script>";
	} elseif ($estadoOk === 1) {
		$textoEstado = $estadoMsg !== '' ? $estadoMsg : 'Estado actualizado correctamente.';
		echo "<script>
			document.addEventListener('DOMContentLoaded', function() {
				Swal.fire('Actualizado', '" . addslashes($textoEstado) . "', 'success');
			});
		</script>";
	} elseif ($estadoError === 1) {
		echo "<script>
			document.addEventListener('DOMContentLoaded', function() {
				Swal.fire('No se pudo actualizar', 'No fue posible cambiar el estado del implemento.', 'error');
			});
		</script>";
	}

	echo '<p class="user-tip">Administra implementos, reactivos y stock.</p><br>';
	echo '<div id="form-buscador-implementos" class="filter-toolbar" style="background:#fff;padding:16px;border-radius:12px;margin-bottom:16px;border:1px solid #edf2f7;">';
	echo '<div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;">';

	echo '<div style="min-width:260px;flex:1">';
	echo '<label for="f_categoria" style="display:block;margin-bottom:6px;font-weight:700;">CATEGORÍA</label>';
	echo '<select id="f_categoria" name="f_categoria" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">';
	echo '<option value="">Todas las categorías</option>';
	foreach ($categorias as $cat) {
		$catId = intval($cat['id']);
		echo '<option value="' . $catId . '">' . htmlspecialchars($cat['nombre']) . '</option>';
	}
	echo '</select>';
	echo '</div>';

	echo '<div style="min-width:320px;flex:1">';
	echo '<label for="q_nombre" style="display:block;margin-bottom:6px;font-weight:700;">NOMBRE DEL INSUMO</label>';
	echo '<input type="text" id="q_nombre" name="q_nombre" maxlength="150" placeholder="Buscar por nombre..." autocomplete="off" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">';
	echo '</div>';

	echo '<div style="margin-top:24px;">';
	echo '<button type="button" id="limpiar_filtros_implementos" class="btn btn-secondary" style="height:42px;display:inline-flex;align-items:center;">Limpiar</button>';
	echo '</div>';

	echo '</div>';
	echo '</div>';
	echo '<div class="table-responsive">';
	echo '<table class="users-table">';
	echo '<thead><tr><th>#</th><th>Codigo</th><th>Nombre</th><th>Categoria</th><th>Stock</th><th>Stock Min</th><th>Vence</th><th>Acciones</th></tr></thead><tbody>';

	if ($result && $result->num_rows > 0) {
		$n = 1;
		while ($row = $result->fetch_assoc()) {
			$id = intval($row['id']);
			$codigo = htmlspecialchars($row['codigo'] ?? '');
			$nombreRaw = (string)($row['nombre_insumo'] ?? '');
			$nombre = htmlspecialchars($nombreRaw);
			$stockActual = number_format((float)($row['stock_actual'] ?? 0), 2, '.', '');
			$stockMin = number_format((float)($row['stock_minimo'] ?? 0), 2, '.', '');
			if (!empty($row['fecha_vencimiento'])) {
				$tsVence = strtotime((string)$row['fecha_vencimiento']);
				$vence = $tsVence ? date('d-m-Y', $tsVence) : 'N/D';
			} else {
				$vence = 'N/D';
			}
			$estado = htmlspecialchars($row['estado'] ?? 'N/D');
			$estadoRaw = trim((string)($row['estado'] ?? ''));
			$estadoEsActivo = strtolower($estadoRaw) === 'activo';
			$accionEstado = $estadoEsActivo ? 'Desactivar' : 'Activar';
			$iconoEstado = $estadoEsActivo ? 'fa-check' : 'fa-times';
			// El color refleja el estado actual: activo=verde, inactivo=rojo.
			$claseEstado = $estadoEsActivo ? 'btn-state-activar' : 'btn-state-desactivar';
			$categoriaId = intval($row['id_categoria'] ?? 0);
			$categoriaNombre = $categoriasMap[$categoriaId] ?? 'N/D';

			echo '<tr data-categoria="' . $categoriaId . '" data-nombre="' . htmlspecialchars(strtolower($nombreRaw)) . '">';
			echo '<td>' . $n . '</td>';
			echo '<td>' . $codigo . '</td>';
			echo '<td><strong>' . $nombre . '</strong></td>';
			echo '<td>' . htmlspecialchars($categoriaNombre) . '</td>';
			echo '<td>' . $stockActual . '</td>';
			echo '<td>' . $stockMin . '</td>';
			echo '<td>' . $vence . '</td>';
			echo "<td class='actions'>
				<a href='?page=dashboard&section=inventario&action=implementos&act=ver&id={$id}' class='btn-action btn-view' title='Ver'><i class='fas fa-eye'></i></a>
				<a href='?page=dashboard&section=inventario&action=implementos&act=modificar&id={$id}' class='btn-action btn-edit' title='Editar'><i class='fas fa-edit'></i></a>
				<button type='button' class='btn-action btn-estado-imp {$claseEstado}' data-id='{$id}' data-nombre='{$nombre}' data-accion='{$accionEstado}' style='border:none; outline:none;' title='{$accionEstado}'>
					<i class='fas {$iconoEstado}'></i>
				</button>
				<button type='button' class='btn-action btn-delete btn-delete-imp' data-id='{$id}' data-nombre='{$nombre}' style='border:none; outline:none;' title='Eliminar'>
					<i class='fas fa-trash'></i>
				</button>
			</td>";
			echo '</tr>';
			$n++;
		}
	} else {
		$cols = 8;
		echo '<tr id="fila-sin-datos"><td colspan="' . $cols . '" class="no-data">No hay implementos registrados</td></tr>';
	}

	echo '</tbody></table>';
	echo '</div>';
	echo '<div id="paginacion-implementos" class="pagination-container" style="display:flex;justify-content:center;margin:20px 0;"></div>';

	echo '<form id="form-delete-implemento" method="POST" action="?page=dashboard&section=inventario&action=implementos&act=borrar" style="display:none;">';
	echo '<input type="hidden" name="delete_id" id="delete_id_implemento">';
	echo '</form>';
	echo '<form id="form-estado-implemento" method="POST" action="?page=dashboard&section=inventario&action=implementos&act=estado" style="display:none;">';
	echo '<input type="hidden" name="estado_id" id="estado_id_implemento">';
	echo '</form>';
	?>
	<script>
	(function() {
		const form = document.getElementById('form-buscador-implementos');
		const inputNombre = document.getElementById('q_nombre');
		const selectCategoria = document.getElementById('f_categoria');
		const btnLimpiar = document.getElementById('limpiar_filtros_implementos');
		const filas = Array.from(document.querySelectorAll('.users-table tbody tr[data-categoria]'));
		const tbody = document.querySelector('.users-table tbody');
		const paginacion = document.getElementById('paginacion-implementos');
		const porPagina = 5;
		let paginaActual = 1;

		function normalizarTexto(texto) {
			return String(texto || '')
				.toLowerCase()
				.normalize('NFD')
				.replace(/[\u0300-\u036f]/g, '');
		}

		function aplicarFiltros() {
			const q = normalizarTexto(inputNombre ? inputNombre.value.trim() : '');
			const categoria = selectCategoria ? String(selectCategoria.value || '') : '';
			const filtradas = filas.filter(function(fila) {
				const filaCategoria = String(fila.getAttribute('data-categoria') || '');
				const filaNombre = normalizarTexto(fila.getAttribute('data-nombre') || '');
				const coincideCategoria = categoria === '' || filaCategoria === categoria;
				const coincideNombre = q === '' || filaNombre.includes(q);
				return coincideCategoria && coincideNombre;
			});

			const totalPaginas = Math.max(1, Math.ceil(filtradas.length / porPagina));
			if (paginaActual > totalPaginas) paginaActual = totalPaginas;
			if (paginaActual < 1) paginaActual = 1;

			filas.forEach(function(fila) {
				fila.style.display = 'none';
			});

			const inicio = (paginaActual - 1) * porPagina;
			const pagina = filtradas.slice(inicio, inicio + porPagina);
			pagina.forEach(function(fila, index) {
				fila.style.display = '';
				const celdaIndice = fila.querySelector('td');
				if (celdaIndice) {
					celdaIndice.textContent = String(inicio + index + 1);
				}
			});

			let sinDatos = document.getElementById('fila-sin-datos-dinamico');
			if (filtradas.length === 0 && filas.length > 0) {
				if (!sinDatos) {
					sinDatos = document.createElement('tr');
					sinDatos.id = 'fila-sin-datos-dinamico';
					sinDatos.innerHTML = '<td colspan="8" class="no-data">No hay implementos con ese criterio</td>';
					tbody.appendChild(sinDatos);
				}
			} else if (sinDatos) {
				sinDatos.remove();
			}

			if (!paginacion) return;
			if (filtradas.length === 0) {
				paginacion.innerHTML = '';
				return;
			}

			let htmlPag = '<nav class="pagination-nav">';
			if (paginaActual > 1) {
				htmlPag += '<button type="button" class="pagination-btn" data-pag="' + (paginaActual - 1) + '">&laquo; Anterior</button>';
			} else {
				htmlPag += '<span class="pagination-btn disabled">&laquo; Anterior</span>';
			}

			const rango = 2;
			const ini = Math.max(1, paginaActual - rango);
			const fin = Math.min(totalPaginas, paginaActual + rango);
			for (let i = ini; i <= fin; i++) {
				if (i === paginaActual) {
					htmlPag += '<span class="pagination-btn current">' + i + '</span>';
				} else {
					htmlPag += '<button type="button" class="pagination-btn" data-pag="' + i + '">' + i + '</button>';
				}
			}

			if (paginaActual < totalPaginas) {
				htmlPag += '<button type="button" class="pagination-btn" data-pag="' + (paginaActual + 1) + '">Siguiente &raquo;</button>';
			} else {
				htmlPag += '<span class="pagination-btn disabled">Siguiente &raquo;</span>';
			}
			htmlPag += '</nav>';

			paginacion.innerHTML = htmlPag;
			paginacion.querySelectorAll('button[data-pag]').forEach(function(btn) {
				btn.addEventListener('click', function() {
					paginaActual = parseInt(this.dataset.pag, 10);
					aplicarFiltros();
				});
			});
		}

		if (form) {
			form.addEventListener('submit', function(e) {
				e.preventDefault();
				paginaActual = 1;
				aplicarFiltros();
			});
		}

		if (inputNombre) {
			inputNombre.addEventListener('input', function() {
				paginaActual = 1;
				aplicarFiltros();
			});
		}

		if (selectCategoria) {
			selectCategoria.addEventListener('change', function() {
				paginaActual = 1;
				aplicarFiltros();
			});
		}

		if (btnLimpiar) {
			btnLimpiar.addEventListener('click', function() {
				if (inputNombre) inputNombre.value = '';
				if (selectCategoria) selectCategoria.value = '';
				paginaActual = 1;
				aplicarFiltros();
			});
		}

		aplicarFiltros();
	})();

	document.querySelectorAll('.btn-estado-imp').forEach(function(button) {
		button.addEventListener('click', function() {
			const id = this.getAttribute('data-id');
			const nombre = this.getAttribute('data-nombre');
			const accion = this.getAttribute('data-accion');

			Swal.fire({
				title: accion + ' implemento',
				text: 'Se va a ' + accion.toLowerCase() + ' el implemento: ' + nombre,
				icon: 'question',
				showCancelButton: true,
				confirmButtonColor: '#3085d6',
				cancelButtonColor: '#6c757d',
				confirmButtonText: 'Si, continuar',
				cancelButtonText: 'Cancelar'
			}).then((result) => {
				if (result.isConfirmed) {
					document.getElementById('estado_id_implemento').value = id;
					document.getElementById('form-estado-implemento').submit();
				}
			});
		});
	});

	document.querySelectorAll('.btn-delete-imp').forEach(function(button) {
		button.addEventListener('click', function() {
			const id = this.getAttribute('data-id');
			const nombre = this.getAttribute('data-nombre');

			Swal.fire({
				title: 'Eliminar implemento',
				text: 'Se eliminara el implemento: ' + nombre,
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#d33',
				cancelButtonColor: '#3085d6',
				confirmButtonText: 'Si, eliminar',
				cancelButtonText: 'Cancelar'
			}).then((result) => {
				if (result.isConfirmed) {
					document.getElementById('delete_id_implemento').value = id;
					document.getElementById('form-delete-implemento').submit();
				}
			});
		});
	});
	</script>
	<?php

	echo '</div>';
}

function addImplemento($conexion)
{
	$success_notice = null;
	$error_msg = null;
	$categorias = array_values(array_filter(obtenerCategoriasImplementos($conexion), function ($cat) use ($conexion) {
		return categoriaInventarioActiva($conexion, intval($cat['id'] ?? 0));
	}));
	$proveedores = obtenerProveedoresImplementos($conexion);
	$unidades_medida = ['Unidad', 'Caja', 'Frasco', 'Tubo', 'Kit', 'Tira', 'Bolsa', 'Vial', 'mL', 'uL', 'L', 'g', 'mg', 'kg'];
	$tieneDescripcionColumna = inventarioTablaTieneColumna($conexion, 'inventario', 'descripcion');

	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$stmt = null;
		$nombre = trim($_POST['nombre_insumo'] ?? '');
		$descripcion = trim($_POST['descripcion'] ?? '');
		$id_categoria = intval($_POST['id_categoria'] ?? 0);
		$id_proveedor = intval($_POST['id_proveedor'] ?? 0);
		$unidad_medida = trim($_POST['unidad_medida'] ?? 'Unidad');
		$stock_actual = (float)($_POST['stock_actual'] ?? 0);
		$stock_minimo = (float)($_POST['stock_minimo'] ?? 0);
		$stock_maximo_raw = trim($_POST['stock_maximo'] ?? '');
		$stock_maximo = ($stock_maximo_raw !== '') ? (float)$stock_maximo_raw : null;
		$lote = trim($_POST['lote'] ?? '');
		$fecha_vencimiento = trim($_POST['fecha_vencimiento'] ?? '');
		$fecha_vencimiento_db = $fecha_vencimiento !== '' ? $fecha_vencimiento : '';
		$stock_maximo_db = $stock_maximo !== null ? number_format($stock_maximo, 2, '.', '') : '';
		$descripcion_db = $descripcion !== '' ? $descripcion : '';
		$lote_db = $lote !== '' ? $lote : '';
		$estado = trim($_POST['estado'] ?? 'ACTIVO');

		if ($nombre === '' || $id_categoria <= 0 || $id_proveedor <= 0 || $unidad_medida === '') {
			$error_msg = 'Nombre, categoria, proveedor y unidad de medida son obligatorios.';
		} elseif (!categoriaInventarioActiva($conexion, $id_categoria)) {
			$error_msg = 'La categoria seleccionada esta inactiva. Seleccione una categoria activa.';
		} elseif (!in_array($unidad_medida, $unidades_medida, true)) {
			$error_msg = 'La unidad de medida es invalida.';
		} elseif ($stock_actual < 0 || $stock_minimo < 0 || ($stock_maximo !== null && $stock_maximo < 0)) {
			$error_msg = 'Los valores de stock no pueden ser negativos.';
		} elseif ($stock_maximo !== null && $stock_maximo < $stock_minimo) {
			$error_msg = 'El stock maximo no puede ser menor al stock minimo.';
		} elseif ($fecha_vencimiento !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_vencimiento)) {
			$error_msg = 'La fecha de vencimiento no es valida.';
		} elseif (!in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
			$error_msg = 'Estado invalido.';
		} else {
			$codigo = generarCodigoImplementoPorCategoria($conexion, $id_categoria);
			if ($codigo === null || trim($codigo) === '') {
				$error_msg = 'No se pudo generar el codigo automaticamente. Verifique el codigo de la categoria.';
			}

			$loteGenerado = generarLoteDesdeCodigo($codigo);
			if ($loteGenerado !== '') {
				$lote_db = $loteGenerado;
			}

			if (empty($error_msg)) {
				if ($tieneDescripcionColumna) {
					$sql = "INSERT INTO inventario (codigo, nombre_insumo, descripcion, id_categoria, id_proveedor, unidad_medida, stock_actual, stock_minimo, stock_maximo, lote, fecha_vencimiento, estado)
							VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), ?)";
					$stmt = $conexion->prepare($sql);
					$stmt->bind_param(
						'sssiisddssss',
						$codigo,
						$nombre,
						$descripcion_db,
						$id_categoria,
						$id_proveedor,
						$unidad_medida,
						$stock_actual,
						$stock_minimo,
						$stock_maximo_db,
						$lote_db,
						$fecha_vencimiento_db,
						$estado
					);
				} else {
					$sql = "INSERT INTO inventario (codigo, nombre_insumo, id_categoria, id_proveedor, unidad_medida, stock_actual, stock_minimo, stock_maximo, lote, fecha_vencimiento, estado)
							VALUES (?, ?, ?, ?, ?, ?, ?, NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), ?)";
					$stmt = $conexion->prepare($sql);
					$stmt->bind_param(
						'ssiisddssss',
						$codigo,
						$nombre,
						$id_categoria,
						$id_proveedor,
						$unidad_medida,
						$stock_actual,
						$stock_minimo,
						$stock_maximo_db,
						$lote_db,
						$fecha_vencimiento_db,
						$estado
					);
				}
			}

			if ($stmt && $stmt->execute()) {
				$implementoId = intval($stmt->insert_id);
				$estadoAud = (strtoupper($estado) === 'ACTIVO') ? 'activo' : 'inactivo';
				$descripcionAud = 'Insumo creado - ' . $nombre . ' (' . $codigo . ')';
				invRegistrarAuditoriaGeneral($conexion, 'crear_insumo', 'insumo', $implementoId, $descripcionAud, $estadoAud, (float)$stock_actual);

				$success_notice = [
					'title' => 'Implemento agregado',
					'text' => 'El implemento se registro correctamente.',
					'redirect' => '?page=dashboard&section=inventario&action=implementos'
				];
			} else {
				$error_msg = 'No se pudo guardar el implemento.';
			}
		}
	}

	?>
	<div class="form-container">
		<div class="form-header">
			<h2><i class="fas fa-flask"></i> Agregar Implemento</h2>
			<a href="?page=dashboard&section=inventario&action=implementos" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
		</div>

		<div class="obligatorio-text">* Campos obligatorios</div>

		<?php if (!empty($error_msg)): ?>
			<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> <?php echo htmlspecialchars($error_msg); ?></div>
		<?php endif; ?>

		<form method="POST" class="user-form">
			<div class="form-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px;">
				<div class="form-group-usuarios">
					<label for="nombre_insumo"><i class="fas fa-box"></i> Nombre del insumo <span style="color:#e53e3e;">*</span>:</label>
					<input type="text" id="nombre_insumo" name="nombre_insumo" maxlength="150" required value="<?php echo htmlspecialchars($_POST['nombre_insumo'] ?? ''); ?>">
				</div>

				<div class="form-group-usuarios">
					<label for="unidad_medida"><i class="fas fa-ruler"></i> Unidad de medida <span style="color:#e53e3e;">*</span>:</label>
					<select id="unidad_medida" name="unidad_medida" required>
						<?php $unidadSeleccionada = $_POST['unidad_medida'] ?? 'Unidad'; ?>
						<?php foreach ($unidades_medida as $unidad): ?>
							<option value="<?php echo htmlspecialchars($unidad); ?>" <?php echo ($unidadSeleccionada === $unidad) ? 'selected' : ''; ?>>
								<?php echo htmlspecialchars($unidad); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="form-group-usuarios">
					<label for="id_categoria"><i class="fas fa-tags"></i> Categoria <span style="color:#e53e3e;">*</span>:</label>
					<select id="id_categoria" name="id_categoria" required>
						<option value="">Seleccione</option>
						<?php foreach ($categorias as $cat): ?>
							<option value="<?php echo intval($cat['id']); ?>" <?php echo (intval($_POST['id_categoria'] ?? 0) === intval($cat['id'])) ? 'selected' : ''; ?>>
								<?php echo htmlspecialchars($cat['nombre']); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="form-group-usuarios">
					<label for="stock_actual"><i class="fas fa-cubes"></i> Stock actual <span style="color:#e53e3e;">*</span>:</label>
					<input type="number" id="stock_actual" name="stock_actual" min="0" step="0.01" required value="<?php echo htmlspecialchars($_POST['stock_actual'] ?? '0.00'); ?>">
				</div>

				<div class="form-group-usuarios">
					<label for="stock_minimo"><i class="fas fa-arrow-down"></i> Stock Minimo <span style="color:#e53e3e;">*</span>:</label>
					<input type="number" id="stock_minimo" name="stock_minimo" min="0" step="0.01" required value="<?php echo htmlspecialchars($_POST['stock_minimo'] ?? '0.00'); ?>">
				</div>

				<div class="form-group-usuarios">
					<label for="stock_maximo"><i class="fas fa-arrow-up"></i> Stock Maximo:</label>
					<input type="number" id="stock_maximo" name="stock_maximo" min="0" step="0.01" value="<?php echo htmlspecialchars($_POST['stock_maximo'] ?? ''); ?>">
				</div>

				<div class="form-group-usuarios">
					<label for="fecha_vencimiento"><i class="fas fa-calendar-alt"></i> Fecha de Vencimiento:</label>
					<input type="date" id="fecha_vencimiento" name="fecha_vencimiento" value="<?php echo htmlspecialchars($_POST['fecha_vencimiento'] ?? ''); ?>">
				</div>

				<div class="form-group-usuarios">
					<label for="id_proveedor"><i class="fas fa-truck"></i> Proveedor <span style="color:#e53e3e;">*</span>:</label>
					<select id="id_proveedor" name="id_proveedor" required>
						<option value="">Seleccione</option>
						<?php foreach ($proveedores as $prov): ?>
							<option value="<?php echo intval($prov['id']); ?>" <?php echo (intval($_POST['id_proveedor'] ?? 0) === intval($prov['id'])) ? 'selected' : ''; ?>>
								<?php echo htmlspecialchars($prov['nombre']); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="form-group-usuarios">
					<label for="estado"><i class="fas fa-toggle-on"></i> Estado <span style="color:#e53e3e;">*</span>:</label>
					<select id="estado" name="estado" required>
						<option value="ACTIVO" <?php echo (($_POST['estado'] ?? 'ACTIVO') === 'ACTIVO') ? 'selected' : ''; ?>>ACTIVO</option>
						<option value="INACTIVO" <?php echo (($_POST['estado'] ?? '') === 'INACTIVO') ? 'selected' : ''; ?>>INACTIVO</option>
					</select>
				</div>

				<div class="form-group-usuarios" style="grid-column: span 2;">
					<label for="descripcion"><i class="fas fa-align-left"></i> Descripcion:</label>
					<input type="text" id="descripcion" name="descripcion" maxlength="255" value="<?php echo htmlspecialchars($_POST['descripcion'] ?? ''); ?>">
				</div>


			</div>

			<div class="form-actions">
				<button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Implemento</button>
				<a href="?page=dashboard&section=inventario&action=implementos" class="btn btn-secondary">Cancelar</a>
			</div>
		</form>
	</div>
	<?php

	if (!empty($success_notice)) {
		echo "<script>
			document.addEventListener('DOMContentLoaded', function() {
				Swal.fire({
					title: '" . addslashes($success_notice['title']) . "',
					text: '" . addslashes($success_notice['text']) . "',
					icon: 'success'
				}).then(() => {
					window.location.href='" . addslashes($success_notice['redirect']) . "';
				});
			});
		</script>";
	}
}

function editImplemento($conexion, $id)
{
	$id = intval($id);
	$success_notice = null;
	$error_msg = null;
	$categorias = obtenerCategoriasImplementos($conexion);
	$proveedores = obtenerProveedoresImplementos($conexion);
	$unidades_medida = ['Unidad', 'Caja', 'Frasco', 'Tubo', 'Kit', 'Tira', 'Bolsa', 'Vial', 'mL', 'uL', 'L', 'g', 'mg', 'kg'];
	$tieneDescripcionColumna = inventarioTablaTieneColumna($conexion, 'inventario', 'descripcion');

	$sqlSelect = $tieneDescripcionColumna
		? "SELECT id, codigo, nombre_insumo, descripcion, id_categoria, id_proveedor, unidad_medida, stock_actual, stock_minimo, stock_maximo, lote, fecha_vencimiento, estado FROM inventario WHERE id = ? LIMIT 1"
		: "SELECT id, codigo, nombre_insumo, '' AS descripcion, id_categoria, id_proveedor, unidad_medida, stock_actual, stock_minimo, stock_maximo, lote, fecha_vencimiento, estado FROM inventario WHERE id = ? LIMIT 1";

	$stmt = $conexion->prepare($sqlSelect);
	$stmt->bind_param('i', $id);
	$stmt->execute();
	$result = $stmt->get_result();
	$item = $result ? $result->fetch_assoc() : null;

	if (!$item) {
		echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> Implemento no encontrado.</div>";
		return;
	}

	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$stmt_upd = null;
		$nombre = trim($_POST['nombre_insumo'] ?? '');
		$descripcion = trim($_POST['descripcion'] ?? '');
		$id_categoria = intval($_POST['id_categoria'] ?? 0);
		$id_proveedor = intval($_POST['id_proveedor'] ?? 0);
		$unidad_medida = trim($_POST['unidad_medida'] ?? 'Unidad');
		$stock_actual = (float)($_POST['stock_actual'] ?? 0);
		$stock_minimo = (float)($_POST['stock_minimo'] ?? 0);
		$stock_maximo_raw = trim($_POST['stock_maximo'] ?? '');
		$stock_maximo = ($stock_maximo_raw !== '') ? (float)$stock_maximo_raw : null;
		$lote = trim($_POST['lote'] ?? '');
		$fecha_vencimiento = trim($_POST['fecha_vencimiento'] ?? '');
		$fecha_vencimiento_db = $fecha_vencimiento !== '' ? $fecha_vencimiento : '';
		$stock_maximo_db = $stock_maximo !== null ? number_format($stock_maximo, 2, '.', '') : '';
		$descripcion_db = $descripcion !== '' ? $descripcion : '';
		$lote_db = $lote !== '' ? $lote : '';
		$estado = trim($_POST['estado'] ?? 'ACTIVO');

		if ($nombre === '' || $id_categoria <= 0 || $id_proveedor <= 0 || $unidad_medida === '') {
			$error_msg = 'Nombre, categoria, proveedor y unidad de medida son obligatorios.';
		} elseif (!in_array($unidad_medida, $unidades_medida, true)) {
			$error_msg = 'La unidad de medida es invalida.';
		} elseif ($stock_actual < 0 || $stock_minimo < 0 || ($stock_maximo !== null && $stock_maximo < 0)) {
			$error_msg = 'Los valores de stock no pueden ser negativos.';
		} elseif ($stock_maximo !== null && $stock_maximo < $stock_minimo) {
			$error_msg = 'El stock maximo no puede ser menor al stock minimo.';
		} elseif ($fecha_vencimiento !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_vencimiento)) {
			$error_msg = 'La fecha de vencimiento no es valida.';
		} elseif (!in_array($estado, ['ACTIVO', 'INACTIVO'], true)) {
			$error_msg = 'Estado invalido.';
		} else {
			$codigo = trim((string)($item['codigo'] ?? ''));
			if ($codigo === '') {
				$codigo = generarCodigoImplementoPorCategoria($conexion, $id_categoria);
				if ($codigo === null || trim($codigo) === '') {
					$error_msg = 'No se pudo generar el codigo automaticamente. Verifique el codigo de la categoria.';
				}
			}

			if (empty($error_msg)) {
				if ($tieneDescripcionColumna) {
					$sql = "UPDATE inventario
							SET codigo = ?, nombre_insumo = ?, descripcion = ?, id_categoria = ?, id_proveedor = ?, unidad_medida = ?, stock_actual = ?, stock_minimo = ?, stock_maximo = NULLIF(?, ''), lote = NULLIF(?, ''), fecha_vencimiento = NULLIF(?, ''), estado = ?, updated_at = NOW()
							WHERE id = ?";
					$stmt_upd = $conexion->prepare($sql);
					$stmt_upd->bind_param(
						'sssiisddssssi',
						$codigo,
						$nombre,
						$descripcion_db,
						$id_categoria,
						$id_proveedor,
						$unidad_medida,
						$stock_actual,
						$stock_minimo,
						$stock_maximo_db,
						$lote_db,
						$fecha_vencimiento_db,
						$estado,
						$id
					);
				} else {
					$sql = "UPDATE inventario
							SET codigo = ?, nombre_insumo = ?, id_categoria = ?, id_proveedor = ?, unidad_medida = ?, stock_actual = ?, stock_minimo = ?, stock_maximo = NULLIF(?, ''), lote = NULLIF(?, ''), fecha_vencimiento = NULLIF(?, ''), estado = ?, updated_at = NOW()
							WHERE id = ?";
					$stmt_upd = $conexion->prepare($sql);
					$stmt_upd->bind_param(
						'ssiisddssssi',
						$codigo,
						$nombre,
						$id_categoria,
						$id_proveedor,
						$unidad_medida,
						$stock_actual,
						$stock_minimo,
						$stock_maximo_db,
						$lote_db,
						$fecha_vencimiento_db,
						$estado,
						$id
					);
				}
			}

			if ($stmt_upd && $stmt_upd->execute()) {
				$estadoAud = (strtoupper($estado) === 'ACTIVO') ? 'activo' : 'inactivo';
				$descripcionAud = 'Insumo actualizado - ' . $nombre . ($codigo !== '' ? ' (' . $codigo . ')' : '');
				invRegistrarAuditoriaGeneral($conexion, 'actualizar_insumo', 'insumo', $id, $descripcionAud, $estadoAud, (float)$stock_actual);

				$success_notice = [
					'title' => 'Actualizado',
					'text' => 'El implemento fue actualizado correctamente.',
					'redirect' => '?page=dashboard&section=inventario&action=implementos'
				];
			} else {
				$error_msg = 'No se pudo actualizar el implemento.';
			}
		}

		$item['nombre_insumo'] = $nombre;
		$item['descripcion'] = $descripcion;
		$item['id_categoria'] = $id_categoria;
		$item['id_proveedor'] = $id_proveedor;
		$item['unidad_medida'] = $unidad_medida;
		$item['stock_actual'] = $stock_actual;
		$item['stock_minimo'] = $stock_minimo;
		$item['stock_maximo'] = $stock_maximo;
		$item['lote'] = $lote;
		$item['fecha_vencimiento'] = $fecha_vencimiento;
		$item['estado'] = $estado;
	}

	?>
	<div class="form-container">
		<div class="form-header">
			<h2><i class="fas fa-edit"></i> Editar Implemento</h2>
			<a href="?page=dashboard&section=inventario&action=implementos" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
		</div>

		<div class="obligatorio-text">* Campos obligatorios</div>

		<?php if (!empty($error_msg)): ?>
			<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> <?php echo htmlspecialchars($error_msg); ?></div>
		<?php endif; ?>

		<form method="POST" class="user-form">
			<div class="form-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px;">
				<div class="form-group-usuarios">
					<label for="nombre_insumo"><i class="fas fa-box"></i> Nombre del insumo <span style="color:#e53e3e;">*</span>:</label>
					<input type="text" id="nombre_insumo" name="nombre_insumo" maxlength="150" required value="<?php echo htmlspecialchars($item['nombre_insumo'] ?? ''); ?>">
				</div>

				<div class="form-group-usuarios">
					<label for="unidad_medida"><i class="fas fa-ruler"></i> Unidad de medida <span style="color:#e53e3e;">*</span>:</label>
					<select id="unidad_medida" name="unidad_medida" required>
						<?php $unidadSeleccionada = $item['unidad_medida'] ?? 'Unidad'; ?>
						<?php foreach ($unidades_medida as $unidad): ?>
							<option value="<?php echo htmlspecialchars($unidad); ?>" <?php echo ($unidadSeleccionada === $unidad) ? 'selected' : ''; ?>>
								<?php echo htmlspecialchars($unidad); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="form-group-usuarios">
					<label for="id_categoria"><i class="fas fa-tags"></i> Categoria <span style="color:#e53e3e;">*</span>:</label>
					<select id="id_categoria" name="id_categoria" required>
						<option value="">Seleccione</option>
						<?php foreach ($categorias as $cat): ?>
							<option value="<?php echo intval($cat['id']); ?>" <?php echo (intval($item['id_categoria'] ?? 0) === intval($cat['id'])) ? 'selected' : ''; ?>>
								<?php echo htmlspecialchars($cat['nombre']); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="form-group-usuarios">
					<label for="stock_actual"><i class="fas fa-cubes"></i> Stock actual <span style="color:#e53e3e;">*</span>:</label>
					<input type="number" id="stock_actual" name="stock_actual" min="0" step="0.01" required value="<?php echo htmlspecialchars($item['stock_actual'] ?? '0.00'); ?>">
				</div>

				<div class="form-group-usuarios">
					<label for="stock_minimo"><i class="fas fa-arrow-down"></i> Stock Minimo <span style="color:#e53e3e;">*</span>:</label>
					<input type="number" id="stock_minimo" name="stock_minimo" min="0" step="0.01" required value="<?php echo htmlspecialchars($item['stock_minimo'] ?? '0.00'); ?>">
				</div>

				<div class="form-group-usuarios">
					<label for="stock_maximo"><i class="fas fa-arrow-up"></i> Stock Maximo:</label>
					<input type="number" id="stock_maximo" name="stock_maximo" min="0" step="0.01" value="<?php echo htmlspecialchars($item['stock_maximo'] ?? ''); ?>">
				</div>

				<div class="form-group-usuarios">
					<label for="lote"><i class="fas fa-vials"></i> Lote:</label>
					<input type="text" id="lote" name="lote" maxlength="50" value="<?php echo htmlspecialchars($item['lote'] ?? ''); ?>">
				</div>

				<div class="form-group-usuarios">
					<label for="fecha_vencimiento"><i class="fas fa-calendar-alt"></i> Fecha de Vencimiento:</label>
					<input type="date" id="fecha_vencimiento" name="fecha_vencimiento" value="<?php echo htmlspecialchars($item['fecha_vencimiento'] ?? ''); ?>">
				</div>

				<div class="form-group-usuarios">
					<label for="id_proveedor"><i class="fas fa-truck"></i> Proveedor <span style="color:#e53e3e;">*</span>:</label>
					<select id="id_proveedor" name="id_proveedor" required>
						<option value="">Seleccione</option>
						<?php foreach ($proveedores as $prov): ?>
							<option value="<?php echo intval($prov['id']); ?>" <?php echo (intval($item['id_proveedor'] ?? 0) === intval($prov['id'])) ? 'selected' : ''; ?>>
								<?php echo htmlspecialchars($prov['nombre']); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="form-group-usuarios" style="grid-column: span 3;">
					<label><i class="fas fa-barcode"></i> Codigo</label>
					<input type="text" value="<?php echo htmlspecialchars($item['codigo'] ?? 'Se genera automaticamente'); ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
				</div>

				<div class="form-group-usuarios" style="grid-column: span 2;">
					<label for="descripcion"><i class="fas fa-align-left"></i> Descripcion:</label>
					<input type="text" id="descripcion" name="descripcion" maxlength="255" value="<?php echo htmlspecialchars($item['descripcion'] ?? ''); ?>">
				</div>

				<div class="form-group-usuarios">
					<label for="estado"><i class="fas fa-toggle-on"></i> Estado <span style="color:#e53e3e;">*</span>:</label>
					<select id="estado" name="estado" required>
						<option value="ACTIVO" <?php echo (($item['estado'] ?? 'ACTIVO') === 'ACTIVO') ? 'selected' : ''; ?>>ACTIVO</option>
						<option value="INACTIVO" <?php echo (($item['estado'] ?? '') === 'INACTIVO') ? 'selected' : ''; ?>>INACTIVO</option>
					</select>
				</div>
			</div>

			<div class="form-actions">
				<button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Actualizar</button>
				<a href="?page=dashboard&section=inventario&action=implementos" class="btn btn-secondary">Cancelar</a>
			</div>
		</form>
	</div>
	<?php

	if (!empty($success_notice)) {
		echo "<script>
			document.addEventListener('DOMContentLoaded', function() {
				Swal.fire({
					title: '" . addslashes($success_notice['title']) . "',
					text: '" . addslashes($success_notice['text']) . "',
					icon: 'success'
				}).then(() => {
					window.location.href='" . addslashes($success_notice['redirect']) . "';
				});
			});
		</script>";
	}
}

function viewImplemento($conexion, $id)
{
	$id = intval($id);
	if ($id <= 0) {
		echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> ID de implemento invalido.</div>";
		return;
	}

	$tieneDescripcionColumna = inventarioTablaTieneColumna($conexion, 'inventario', 'descripcion');

	$sql = $tieneDescripcionColumna
		? "SELECT id, codigo, nombre_insumo, descripcion, id_categoria, id_proveedor, unidad_medida, stock_actual, stock_minimo, stock_maximo, lote, fecha_vencimiento, estado, created_at, updated_at FROM inventario WHERE id = ? LIMIT 1"
		: "SELECT id, codigo, nombre_insumo, '' AS descripcion, id_categoria, id_proveedor, unidad_medida, stock_actual, stock_minimo, stock_maximo, lote, fecha_vencimiento, estado, created_at, updated_at FROM inventario WHERE id = ? LIMIT 1";

	$stmt = $conexion->prepare($sql);
	if (!$stmt) {
		echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> No se pudo preparar la consulta de visualizacion.</div>";
		return;
	}

	$stmt->bind_param('i', $id);
	if (!$stmt->execute()) {
		echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> No se pudo obtener la informacion del implemento.</div>";
		return;
	}
	$result = $stmt->get_result();
	$item = $result ? $result->fetch_assoc() : null;

	if (!$item) {
		echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> Implemento no encontrado.</div>";
		return;
	}

	$categoriasMap = mapaPorId(obtenerCategoriasImplementos($conexion));
	$proveedoresMap = mapaPorId(obtenerProveedoresImplementos($conexion));

	$codigo = trim((string)($item['codigo'] ?? ''));
	$codigo = $codigo !== '' ? $codigo : 'N/D';
	$categoria = $categoriasMap[intval($item['id_categoria'] ?? 0)] ?? 'N/D';
	$proveedor = $proveedoresMap[intval($item['id_proveedor'] ?? 0)] ?? 'N/D';
	$vencimiento = !empty($item['fecha_vencimiento']) ? $item['fecha_vencimiento'] : 'N/D';
	$timestampCreado = !empty($item['created_at']) ? strtotime((string)$item['created_at']) : false;
	$timestampActualizado = !empty($item['updated_at']) ? strtotime((string)$item['updated_at']) : false;
	$creado = $timestampCreado ? date('d/m/Y h:i A', $timestampCreado) : 'N/D';
	$actualizado = $timestampActualizado ? date('d/m/Y h:i A', $timestampActualizado) : 'N/D';
	$descripcionView = trim((string)($item['descripcion'] ?? ''));
	if ($descripcionView === '') {
		$descripcionView = 'Sin descripcion';
	}

	?>
	<div class="form-container">
		<div class="page-header">
			<h2><i class="fas fa-eye"></i> Informacion del Implemento</h2>
			<a href="?page=dashboard&section=inventario&action=implementos" class="btn btn-secondary">
				<i class="fas fa-arrow-left"></i> Volver
			</a>
		</div>

		<div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
			<div class="form-group-usuarios">
				<label><i class="fas fa-barcode"></i> Codigo</label>
				<input type="text" value="<?= htmlspecialchars($codigo) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
			</div>

			<div class="form-group-usuarios">
				<label><i class="fas fa-box"></i> Nombre del insumo</label>
				<input type="text" value="<?= htmlspecialchars($item['nombre_insumo'] ?? 'N/D') ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
			</div>

			<div class="form-group-usuarios">
				<label><i class="fas fa-ruler"></i> Unidad de medida</label>
				<input type="text" value="<?= htmlspecialchars($item['unidad_medida'] ?? 'N/D') ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
			</div>

			<div class="form-group-usuarios">
				<label><i class="fas fa-tags"></i> Categoria</label>
				<input type="text" value="<?= htmlspecialchars($categoria) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
			</div>

			<div class="form-group-usuarios">
				<label><i class="fas fa-cubes"></i> Stock actual</label>
				<input type="text" value="<?= htmlspecialchars(number_format((float)($item['stock_actual'] ?? 0), 2, '.', '')) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
			</div>

			<div class="form-group-usuarios">
				<label><i class="fas fa-arrow-down"></i> Stock Minimo</label>
				<input type="text" value="<?= htmlspecialchars(number_format((float)($item['stock_minimo'] ?? 0), 2, '.', '')) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
			</div>

			<div class="form-group-usuarios">
				<label><i class="fas fa-arrow-up"></i> Stock Maximo</label>
				<input type="text" value="<?= htmlspecialchars($item['stock_maximo'] !== null ? number_format((float)$item['stock_maximo'], 2, '.', '') : 'N/D') ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
			</div>

			<div class="form-group-usuarios">
				<label><i class="fas fa-vials"></i> Lote</label>
				<input type="text" value="<?= htmlspecialchars($item['lote'] ?? 'N/D') ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
			</div>

			<div class="form-group-usuarios">
				<label><i class="fas fa-calendar-alt"></i> Fecha Vencimiento</label>
				<input type="text" value="<?= htmlspecialchars($vencimiento) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
			</div>

			<div class="form-group-usuarios">
				<label><i class="fas fa-truck"></i> Proveedor</label>
				<input type="text" value="<?= htmlspecialchars($proveedor) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
			</div>

			<div class="form-group-usuarios">
				<label><i class="fas fa-calendar-check"></i> Fecha de Registro</label>
				<input type="text" value="<?= htmlspecialchars($creado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
			</div>

			<div class="form-group-usuarios">
				<label><i class="fas fa-clock"></i> Ultima Actualizacion</label>
				<input type="text" value="<?= htmlspecialchars($actualizado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
			</div>

			<div class="form-group-usuarios">
				<label><i class="fas fa-toggle-on"></i> Estado</label>
				<input type="text" value="<?= htmlspecialchars($item['estado'] ?? 'N/D') ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
			</div>

			<div class="form-group-usuarios full-width">
				<label><i class="fas fa-align-left"></i> Descripcion</label>
				<textarea rows="3" readonly style="background-color: #f8f9fa; cursor: not-allowed;"><?= htmlspecialchars($descripcionView) ?></textarea>
			</div>
		</div>

		<div class="form-actions">
			<a href="?page=dashboard&section=inventario&action=implementos&act=modificar&id=<?= intval($item['id']) ?>" class="btn btn-edit">
				<i class="fas fa-edit"></i> Editar Informacion
			</a>
		</div>
	</div>
	<?php
}

function deleteImplemento($conexion, $id)
{
	$redirectTo = static function ($url) {
		echo "<script>window.location.href='" . addslashes($url) . "';</script>";
		exit;
	};

	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		$redirectTo('?page=dashboard&section=inventario&action=implementos');
	}

	$deleteId = intval($_POST['delete_id'] ?? $id ?? 0);
	if ($deleteId <= 0) {
		$redirectTo('?page=dashboard&section=inventario&action=implementos&error_eliminar=1');
	}

	if (!inventarioTablaExiste($conexion, 'inventario')) {
		$redirectTo('?page=dashboard&section=inventario&action=implementos&error_eliminar=1');
	}

	$nombreEliminar = '';
	$stInfo = $conexion->prepare("SELECT nombre_insumo FROM inventario WHERE id = ? LIMIT 1");
	if ($stInfo) {
		$stInfo->bind_param('i', $deleteId);
		$stInfo->execute();
		$rsInfo = $stInfo->get_result();
		if ($rsInfo && $rsInfo->num_rows > 0) {
			$nombreEliminar = (string)$rsInfo->fetch_assoc()['nombre_insumo'];
		}
		$stInfo->close();
	}

	$stmt = $conexion->prepare("DELETE FROM inventario WHERE id = ?");
	$stmt->bind_param('i', $deleteId);

	if ($stmt->execute()) {
		$descripcionAud = 'Insumo eliminado - ' . ($nombreEliminar !== '' ? $nombreEliminar : ('ID ' . $deleteId));
		invRegistrarAuditoriaGeneral($conexion, 'eliminar_insumo', 'insumo', $deleteId, $descripcionAud, 'eliminado');

		$redirectTo('?page=dashboard&section=inventario&action=implementos&eliminado=1');
	} else {
		$redirectTo('?page=dashboard&section=inventario&action=implementos&error_eliminar=1');
	}
}

function toggleEstadoImplemento($conexion, $id)
{
	$redirectTo = static function ($url) {
		echo "<script>window.location.href='" . addslashes($url) . "';</script>";
		exit;
	};

	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		$redirectTo('?page=dashboard&section=inventario&action=implementos');
	}

	$estadoId = intval($_POST['estado_id'] ?? $id ?? 0);
	if ($estadoId <= 0) {
		$redirectTo('?page=dashboard&section=inventario&action=implementos&estado_error=1');
	}

	if (!inventarioTablaExiste($conexion, 'inventario')) {
		$redirectTo('?page=dashboard&section=inventario&action=implementos&estado_error=1');
	}

	$stmt = $conexion->prepare("SELECT estado FROM inventario WHERE id = ? LIMIT 1");
	if (!$stmt) {
		$redirectTo('?page=dashboard&section=inventario&action=implementos&estado_error=1');
	}

	$stmt->bind_param('i', $estadoId);
	if (!$stmt->execute()) {
		$redirectTo('?page=dashboard&section=inventario&action=implementos&estado_error=1');
	}

	$result = $stmt->get_result();
	$item = $result ? $result->fetch_assoc() : null;
	if (!$item) {
		$redirectTo('?page=dashboard&section=inventario&action=implementos&estado_error=1');
	}

	$estadoActual = strtolower(trim((string)($item['estado'] ?? '')));
	$nuevoEstado = ($estadoActual === 'activo') ? 'Inactivo' : 'Activo';

	$nombreInsumoAud = '';
	$stmtNombreInsumo = $conexion->prepare("SELECT nombre_insumo FROM inventario WHERE id = ? LIMIT 1");
	if ($stmtNombreInsumo) {
		$stmtNombreInsumo->bind_param('i', $estadoId);
		$stmtNombreInsumo->execute();
		$resNombreInsumo = $stmtNombreInsumo->get_result();
		if ($resNombreInsumo && $resNombreInsumo->num_rows > 0) {
			$nombreInsumoAud = trim((string) ($resNombreInsumo->fetch_assoc()['nombre_insumo'] ?? ''));
		}
	}

	$stmtUpdate = $conexion->prepare("UPDATE inventario SET estado = ?, updated_at = NOW() WHERE id = ?");
	if (!$stmtUpdate) {
		$redirectTo('?page=dashboard&section=inventario&action=implementos&estado_error=1');
	}

	$stmtUpdate->bind_param('si', $nuevoEstado, $estadoId);
	if ($stmtUpdate->execute()) {
		$estadoAud = (strtolower($nuevoEstado) === 'activo') ? 'activo' : 'inactivo';
		$descripcionAud = 'Cambio de estado de insumo ' . ($nombreInsumoAud !== '' ? $nombreInsumoAud : 'N/D') . ' a ' . $nuevoEstado;
		invRegistrarAuditoriaGeneral($conexion, 'cambiar_estado_insumo', 'insumo', $estadoId, $descripcionAud, $estadoAud);

		$msg = ($nuevoEstado === 'Activo') ? 'Implemento activado correctamente.' : 'Implemento desactivado correctamente.';
		$redirectTo('?page=dashboard&section=inventario&action=implementos&estado_ok=1&estado_msg=' . rawurlencode($msg));
	}

	$redirectTo('?page=dashboard&section=inventario&action=implementos&estado_error=1');
}
