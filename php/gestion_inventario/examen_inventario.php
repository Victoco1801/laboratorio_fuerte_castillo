<?php

function eiRedirect($url)
{
    if (!headers_sent()) {
        header('Location: ' . $url);
        exit;
    }

    echo '<script>window.location.href = ' . json_encode($url) . ';</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"></noscript>';
    exit;
}

function eiIsDuplicateKeyError($exception)
{
    if (!$exception) {
        return false;
    }

    return intval($exception->getCode()) === 1062 || stripos($exception->getMessage(), 'Duplicate entry') !== false;
}

function eiShowErrorSwal($message)
{
    if (empty($message)) {
        return;
    }

    echo "<script>document.addEventListener('DOMContentLoaded',function(){Swal.fire('Error', " . json_encode($message) . ", 'error');});</script>";
}

function eiEnsureTables($conexion)
{
    $sqlPlantilla = "CREATE TABLE IF NOT EXISTS examen_inventario (
        id INT(11) NOT NULL AUTO_INCREMENT,
        examen_id INT(11) NOT NULL,
        inventario_id INT(11) NOT NULL,
        cantidad_estimada DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        activo TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uk_examen_inventario (examen_id, inventario_id),
        KEY idx_examen_inventario_inventario (inventario_id),
        CONSTRAINT fk_examen_inventario_examen FOREIGN KEY (examen_id) REFERENCES examenes(id) ON UPDATE CASCADE ON DELETE CASCADE,
        CONSTRAINT fk_examen_inventario_inventario FOREIGN KEY (inventario_id) REFERENCES inventario(id) ON UPDATE CASCADE ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    $sqlConsumo = "CREATE TABLE IF NOT EXISTS examen_inventario_consumo (
        id INT(11) NOT NULL AUTO_INCREMENT,
        muestra_examen_id INT(11) NOT NULL,
        resultado_id INT(11) DEFAULT NULL,
        examen_id INT(11) NOT NULL,
        inventario_id INT(11) NOT NULL,
        cantidad_estimada DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        cantidad_total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        descuento_inicial_aplicado TINYINT(1) NOT NULL DEFAULT 0,
        estado ENUM('estimado','ajustado') NOT NULL DEFAULT 'estimado',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uk_consumo_muestra_impl (muestra_examen_id, inventario_id),
        KEY idx_consumo_resultado (resultado_id),
        KEY idx_consumo_examen (examen_id),
        KEY idx_consumo_inventario (inventario_id),
        CONSTRAINT fk_consumo_muestra_examen FOREIGN KEY (muestra_examen_id) REFERENCES muestra_examenes(id) ON UPDATE CASCADE ON DELETE CASCADE,
        CONSTRAINT fk_consumo_resultado FOREIGN KEY (resultado_id) REFERENCES resultados(id) ON UPDATE CASCADE ON DELETE SET NULL,
        CONSTRAINT fk_consumo_examen FOREIGN KEY (examen_id) REFERENCES examenes(id) ON UPDATE CASCADE ON DELETE RESTRICT,
        CONSTRAINT fk_consumo_inventario FOREIGN KEY (inventario_id) REFERENCES inventario(id) ON UPDATE CASCADE ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";

    if (!$conexion->query($sqlPlantilla)) {
        return 'No se pudo crear/verificar la tabla examen_inventario: ' . $conexion->error;
    }

    if (!$conexion->query($sqlConsumo)) {
        return 'No se pudo crear/verificar la tabla examen_inventario_consumo: ' . $conexion->error;
    }

    return null;
}

function eiGetExamenes($conexion)
{
    $lista = [];
    $sql = "SELECT id, categoria_id, nombre FROM examenes WHERE activo = 1 ORDER BY nombre ASC";
    $res = $conexion->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $lista[] = $row;
        }
    }
    return $lista;
}

function eiGetCategoriasExamen($conexion)
{
    $lista = [];
    $sql = "SELECT id, nombre FROM categorias_analisis WHERE activo = 1 ORDER BY nombre ASC";
    $res = $conexion->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $lista[] = $row;
        }
    }
    return $lista;
}

function eiGetImplementos($conexion)
{
    $lista = [];
    $sql = "SELECT id, id_categoria, codigo, nombre_insumo, unidad_medida, stock_actual FROM inventario ORDER BY nombre_insumo ASC";
    $res = $conexion->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $lista[] = $row;
        }
    }
    return $lista;
}

function eiGetCategoriasInventario($conexion)
{
    $lista = [];
    $sql = "SELECT id, nombre FROM categorias_inventario WHERE estado = 'ACTIVA' ORDER BY nombre ASC";
    $res = $conexion->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $lista[] = $row;
        }
    }
    return $lista;
}

function eiGetCategoriasVersatilesIds($conexion)
{
    $ids = [];
    $sql = "SELECT id
            FROM categorias_inventario
            WHERE estado = 'ACTIVA'
              AND (
                    codigo = 'VER'
                    OR nombre LIKE 'Versatil%'
                    OR nombre LIKE 'Versátil%'
                  )";
    $res = $conexion->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $ids[] = intval($row['id']);
        }
    }
    return $ids;
}

function ListExamenInventario($conexion)
{
    $errorTabla = eiEnsureTables($conexion);
    if ($errorTabla) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> " . htmlspecialchars($errorTabla) . "</div>";
        return;
    }

    $sql = "SELECT ei.id, ei.examen_id, ei.inventario_id, ei.cantidad_estimada, ei.activo,
                   e.nombre AS examen_nombre,
                   e.categoria_id,
                   ca.nombre AS categoria_nombre,
                   i.codigo, i.nombre_insumo, i.unidad_medida, i.stock_actual
            FROM examen_inventario ei
            INNER JOIN examenes e ON e.id = ei.examen_id
            LEFT JOIN categorias_analisis ca ON ca.id = e.categoria_id
            INNER JOIN inventario i ON i.id = ei.inventario_id
            ORDER BY e.nombre ASC, i.nombre_insumo ASC";
    $res = $conexion->query($sql);

    $rows = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }

    $categoriasFiltro = [];
    $examenesFiltroPorCategoria = [];
    foreach ($rows as $r) {
        $catId = intval($r['categoria_id'] ?? 0);
        $catNombre = trim((string)($r['categoria_nombre'] ?? ''));
        if ($catNombre === '') {
            $catNombre = 'Sin categoría';
        }

        if (!isset($categoriasFiltro[$catId])) {
            $categoriasFiltro[$catId] = $catNombre;
        }

        $exId = intval($r['examen_id'] ?? 0);
        $exNombre = trim((string)($r['examen_nombre'] ?? 'N/D'));
        if (!isset($examenesFiltroPorCategoria[$catId])) {
            $examenesFiltroPorCategoria[$catId] = [];
        }
        $examenesFiltroPorCategoria[$catId][$exId] = $exNombre;
    }

    ksort($categoriasFiltro);

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<a href="?page=dashboard&section=inventario" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '<h2><i class="fas fa-link"></i>Insumos utilizados por examen</h2>';
    echo '<a href="?page=dashboard&section=inventario&action=examen_inventario&act=agregar" class="btn btn-primary"><i class="fas fa-plus"></i> Agregar Relacion</a>';
    echo '</div>';

    $ok = intval($_GET['ok'] ?? 0);
    $err = intval($_GET['err'] ?? 0);
    if ($ok === 1) {
        echo "<script>document.addEventListener('DOMContentLoaded',function(){Swal.fire('Correcto','Operacion realizada correctamente.','success');});</script>";
    }
    if ($err === 1) {
        echo "<script>document.addEventListener('DOMContentLoaded',function(){Swal.fire('Error','No se pudo completar la operacion.','error');});</script>";
    }

    echo '<p class="user-tip">Define el descuento de inventario por examen.</p><br>';

    echo '<div class="filter-toolbar" style="background:#fff;padding:16px;border-radius:12px;margin-bottom:16px;border:1px solid #edf2f7;">';
    echo '<div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;">';

    echo '<div style="min-width:260px;flex:1">';
    echo '<label style="display:block;margin-bottom:6px;font-weight:700;">CATEGORÍA</label>';
    echo '<select id="filtro_categoria_rel" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">';
    echo '<option value="">Todas las categorías</option>';
    foreach ($categoriasFiltro as $catId => $catNombre) {
        echo '<option value="' . intval($catId) . '">' . htmlspecialchars($catNombre) . '</option>';
    }
    echo '</select>';
    echo '</div>';

    echo '<div style="min-width:260px;flex:1">';
    echo '<label style="display:block;margin-bottom:6px;font-weight:700;">EXAMEN</label>';
    echo '<select id="filtro_examen_rel" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">';
    echo '<option value="">Todos los exámenes</option>';
    echo '</select>';
    echo '</div>';

    echo '<div style="margin-top:24px;">';
    echo '<button type="button" id="limpiar_filtros_rel" class="btn btn-secondary" style="height:42px;display:inline-flex;align-items:center;">Limpiar</button>';
    echo '</div>';

    echo '</div>';
    echo '</div>';

    echo '<div class="table-responsive">';
    echo '<table class="users-table" id="tablaRelaciones">';
    echo '<thead><tr><th>#</th><th id="th_examen_rel">Examen</th><th>Insumo</th><th>Código insumo</th><th>Cantidad estimada</th><th>Stock actual</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>';

    if (!empty($rows)) {
        $n = 1;
        foreach ($rows as $row) {
            $id = intval($row['id']);
            $examen = htmlspecialchars($row['examen_nombre'] ?? 'N/D');
            $codigoInsumo = htmlspecialchars($row['codigo'] ?? '-');
            $implemento = htmlspecialchars($row['nombre_insumo'] ?? 'N/D');
            $cantidadEst = number_format((float)$row['cantidad_estimada'], 2, '.', '');
            $stock = number_format((float)$row['stock_actual'], 2, '.', '');
            $unidad = htmlspecialchars($row['unidad_medida'] ?? '');
            $estado = intval($row['activo']) === 1 ? 'Activa' : 'Inactiva';
            $catId = intval($row['categoria_id'] ?? 0);
            $examId = intval($row['examen_id'] ?? 0);

            echo "<tr data-categoria='{$catId}' data-examen='{$examId}'>
                <td>{$n}</td>
                <td class='td-examen-rel'><strong>{$examen}</strong></td>
                <td>{$implemento}</td>
                <td>{$codigoInsumo}</td>
                <td>{$cantidadEst} {$unidad}</td>
                <td>{$stock} {$unidad}</td>
                <td>{$estado}</td>
                <td class='actions'>
                    <a href='?page=dashboard&section=inventario&action=examen_inventario&act=ver&id={$id}' class='btn-action btn-view' title='Ver'><i class='fas fa-eye'></i></a>
                    <a href='?page=dashboard&section=inventario&action=examen_inventario&act=modificar&id={$id}' class='btn-action btn-edit' title='Editar'><i class='fas fa-edit'></i></a>
                    <button type='button' class='btn-action btn-delete btn-delete-rel' data-id='{$id}' data-nombre='{$examen}' style='border:none;outline:none;' title='Eliminar'>
                        <i class='fas fa-trash'></i>
                    </button>
                </td>
            </tr>";
            $n++;
        }
    } else {
        echo '<tr><td colspan="8" class="no-data">No hay relaciones registradas</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div>';
    echo '<div id="paginacion-rel" class="pagination-container" style="display:flex;justify-content:center;margin:20px 0;"></div>';

    echo '<form id="form-delete-rel" method="POST" action="?page=dashboard&section=inventario&action=examen_inventario&act=borrar" style="display:none;">';
    echo '<input type="hidden" name="delete_id" id="delete_id">';
    echo '</form>';

    ?>
    <script>
    document.querySelectorAll('.btn-delete-rel').forEach(function(button) {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const nombre = this.getAttribute('data-nombre');
            Swal.fire({
                title: 'Eliminar relacion',
                text: 'Se eliminara la relacion del examen: ' + nombre,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Si, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete_id').value = id;
                    document.getElementById('form-delete-rel').submit();
                }
            });
        });
    });

    (function() {
        const filtroCategoria = document.getElementById('filtro_categoria_rel');
        const filtroExamen = document.getElementById('filtro_examen_rel');
        const btnLimpiar = document.getElementById('limpiar_filtros_rel');
        const tbody = document.querySelector('#tablaRelaciones tbody');
        const paginacion = document.getElementById('paginacion-rel');
        const thExamen = document.getElementById('th_examen_rel');
        if (!filtroCategoria || !filtroExamen || !btnLimpiar || !tbody || !paginacion) {
            return;
        }

        const filas = Array.from(tbody.querySelectorAll('tr[data-examen]'));
        const filasPorPagina = 5;
        let paginaActual = 1;

        const examenesPorCategoria = <?php echo json_encode($examenesFiltroPorCategoria, JSON_UNESCAPED_UNICODE); ?>;

        function obtenerTodosLosExamenes() {
            const mapa = {};
            Object.keys(examenesPorCategoria).forEach(function(catId) {
                const exs = examenesPorCategoria[catId] || {};
                Object.keys(exs).forEach(function(exId) {
                    mapa[exId] = exs[exId];
                });
            });
            return mapa;
        }

        function cargarExamenes() {
            const catId = filtroCategoria.value;
            filtroExamen.innerHTML = '<option value="">Todos los exámenes</option>';

            const origen = (!catId) ? obtenerTodosLosExamenes() : (examenesPorCategoria[catId] || {});

            Object.keys(origen).forEach(function(exId) {
                const opt = document.createElement('option');
                opt.value = exId;
                opt.textContent = origen[exId];
                filtroExamen.appendChild(opt);
            });
        }

        function actualizarVistaColumnas() {
            const exId = filtroExamen.value;
            const ocultarExamen = !!exId;

            if (thExamen) {
                thExamen.style.display = ocultarExamen ? 'none' : '';
            }

            Array.from(tbody.querySelectorAll('.td-examen-rel')).forEach(function(td) {
                td.style.display = ocultarExamen ? 'none' : '';
            });
        }

        function renderPaginacion(totalPaginas) {
            if (totalPaginas <= 1) {
                paginacion.innerHTML = '';
                return;
            }

            let html = '<nav class="pagination-nav">';

            if (paginaActual > 1) {
                html += '<button type="button" class="pagination-btn" data-page="' + (paginaActual - 1) + '">&laquo; Anterior</button>';
            } else {
                html += '<span class="pagination-btn disabled">&laquo; Anterior</span>';
            }

            const rango = 2;
            const inicio = Math.max(1, paginaActual - rango);
            const fin = Math.min(totalPaginas, paginaActual + rango);

            for (let i = inicio; i <= fin; i++) {
                if (i === paginaActual) {
                    html += '<span class="pagination-btn current">' + i + '</span>';
                } else {
                    html += '<button type="button" class="pagination-btn" data-page="' + i + '">' + i + '</button>';
                }
            }

            if (paginaActual < totalPaginas) {
                html += '<button type="button" class="pagination-btn" data-page="' + (paginaActual + 1) + '">Siguiente &raquo;</button>';
            } else {
                html += '<span class="pagination-btn disabled">Siguiente &raquo;</span>';
            }

            html += '</nav>';
            paginacion.innerHTML = html;

            paginacion.querySelectorAll('button[data-page]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    paginaActual = parseInt(this.getAttribute('data-page') || '1', 10);
                    aplicarFiltros();
                });
            });
        }

        function aplicarFiltros() {
            const catId = filtroCategoria.value;
            const exId = filtroExamen.value;
            const filtradas = [];

            filas.forEach(function(row) {
                const rowCat = row.getAttribute('data-categoria') || '';
                const rowEx = row.getAttribute('data-examen') || '';

                const okCat = !catId || rowCat === catId;
                const okEx = !exId || rowEx === exId;

                if (okCat && okEx) {
                    filtradas.push(row);
                }

                row.style.display = 'none';
            });

            const totalPaginas = Math.max(1, Math.ceil(filtradas.length / filasPorPagina));
            if (paginaActual > totalPaginas) {
                paginaActual = totalPaginas;
            }

            const inicio = (paginaActual - 1) * filasPorPagina;
            const fin = inicio + filasPorPagina;
            filtradas.slice(inicio, fin).forEach(function(row) {
                row.style.display = '';
            });

            renderPaginacion(totalPaginas);

            actualizarVistaColumnas();
        }

        filtroCategoria.addEventListener('change', function() {
            filtroExamen.value = '';
            paginaActual = 1;
            cargarExamenes();
            aplicarFiltros();
        });

        filtroExamen.addEventListener('change', function() {
            paginaActual = 1;
            aplicarFiltros();
        });

        btnLimpiar.addEventListener('click', function() {
            filtroCategoria.value = '';
            filtroExamen.value = '';
            paginaActual = 1;
            cargarExamenes();
            aplicarFiltros();
        });

        cargarExamenes();
        aplicarFiltros();
    })();
    </script>
    <?php

    echo '</div>';
}

function addExamenInventario($conexion)
{
    $errorTabla = eiEnsureTables($conexion);
    if ($errorTabla) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> " . htmlspecialchars($errorTabla) . "</div>";
        return;
    }

    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $examen_id = intval($_POST['examen_id'] ?? 0);
        $inventario_id = intval($_POST['inventario_id'] ?? 0);
        $cantidad_estimada = floatval($_POST['cantidad_estimada'] ?? 0);
        $activo = intval($_POST['activo'] ?? 1) === 1 ? 1 : 0;

        if ($examen_id <= 0 || $inventario_id <= 0 || $cantidad_estimada <= 0) {
            $error = 'Debe completar examen, insumo y cantidad estimada mayor a cero.';
        } else {
            $sql = "INSERT INTO examen_inventario (examen_id, inventario_id, cantidad_estimada, activo) VALUES (?, ?, ?, ?)";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param('iidi', $examen_id, $inventario_id, $cantidad_estimada, $activo);

            try {
                if ($stmt->execute()) {
                    eiRedirect('?page=dashboard&section=inventario&action=examen_inventario&ok=1');
                }
                $error = 'No se pudo guardar. Intente de nuevo.';
            } catch (mysqli_sql_exception $e) {
                if (eiIsDuplicateKeyError($e)) {
                    $error = 'Ya existe una relacion para ese examen con ese insumo.';
                } else {
                    $error = 'No se pudo guardar la relacion. Error: ' . $e->getMessage();
                }
            }
        }
    }

    $examenes = eiGetExamenes($conexion);
    $categorias = eiGetCategoriasExamen($conexion);
    $implementos = eiGetImplementos($conexion);
    $categoriasInventario = eiGetCategoriasInventario($conexion);
    $categoriasVersatilesIds = eiGetCategoriasVersatilesIds($conexion);

    $categoriaSeleccionada = intval($_POST['categoria_id'] ?? 0);
    if ($categoriaSeleccionada <= 0) {
        $categoriaMap = [];
        foreach ($examenes as $exTmp) {
            $categoriaMap[intval($exTmp['id'])] = intval($exTmp['categoria_id'] ?? 0);
        }
        $categoriaSeleccionada = intval($categoriaMap[intval($_POST['examen_id'] ?? 0)] ?? 0);
    }

    $categoriaInventarioSeleccionada = intval($_POST['categoria_inventario_id'] ?? 0);
    if ($categoriaInventarioSeleccionada <= 0) {
        $catInvMap = [];
        foreach ($implementos as $impTmp) {
            $catInvMap[intval($impTmp['id'])] = intval($impTmp['id_categoria'] ?? 0);
        }
        $categoriaInventarioSeleccionada = intval($catInvMap[intval($_POST['inventario_id'] ?? 0)] ?? 0);
    }

    ?>
    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-link"></i> Agregar Relacion Examen - Inventario</h2>
            <a href="?page=dashboard&section=inventario&action=examen_inventario" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <div class="obligatorio-text">* Campos obligatorios</div>

        <?php eiShowErrorSwal($error); ?>

        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px;">
                <div class="form-group-usuarios">
                    <label for="categoria_id"><i class="fas fa-layer-group"></i> Categoría de examen <span style="color:#e53e3e;">*</span>:</label>
                    <select id="categoria_id" name="categoria_id" required>
                        <option value="">Seleccione categoría...</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo intval($cat['id']); ?>" <?php echo ($categoriaSeleccionada === intval($cat['id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="examen_id"><i class="fas fa-flask"></i> Examen <span style="color:#e53e3e;">*</span>:</label>
                    <select id="examen_id" name="examen_id" required>
                        <option value="">Seleccione examen...</option>
                        <?php foreach ($examenes as $ex): ?>
                            <option value="<?php echo intval($ex['id']); ?>" data-categoria="<?php echo intval($ex['categoria_id'] ?? 0); ?>" <?php echo (intval($_POST['examen_id'] ?? 0) === intval($ex['id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($ex['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="categoria_inventario_id"><i class="fas fa-tags"></i> Categoría de inventario <span style="color:#e53e3e;">*</span>:</label>
                    <select id="categoria_inventario_id" name="categoria_inventario_id" required>
                        <option value="">Seleccione categoría...</option>
                        <?php foreach ($categoriasInventario as $catInv): ?>
                            <option value="<?php echo intval($catInv['id']); ?>" <?php echo ($categoriaInventarioSeleccionada === intval($catInv['id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($catInv['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="inventario_id"><i class="fas fa-box"></i> Insumo <span style="color:#e53e3e;">*</span>:</label>
                    <select id="inventario_id" name="inventario_id" required>
                        <option value="">Seleccione insumo...</option>
                        <?php foreach ($implementos as $imp): ?>
                            <option value="<?php echo intval($imp['id']); ?>" data-categoria-inv="<?php echo intval($imp['id_categoria'] ?? 0); ?>" data-es-versatil="<?php echo in_array(intval($imp['id_categoria'] ?? 0), $categoriasVersatilesIds, true) ? '1' : '0'; ?>" data-unidad="<?php echo htmlspecialchars((string)($imp['unidad_medida'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" <?php echo (intval($_POST['inventario_id'] ?? 0) === intval($imp['id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(($imp['codigo'] ?? '') . ' - ' . ($imp['nombre_insumo'] ?? '')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>



                <div class="form-group-usuarios">
                    <label for="cantidad_estimada"><i class="fas fa-balance-scale"></i> Cantidad estimada <span style="color:#e53e3e;">*</span>:</label>
                    <input type="number" step="0.01" min="0.01" id="cantidad_estimada" name="cantidad_estimada" required value="<?php echo htmlspecialchars($_POST['cantidad_estimada'] ?? ''); ?>">
                </div>

                                <div class="form-group-usuarios">
                    <label for="unidad_medida_insumo"><i class="fas fa-ruler"></i> Medida del insumo:</label>
                    <input type="text" id="unidad_medida_insumo" readonly style="background:#f8f9fa;cursor:not-allowed;" value="">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
                <a href="?page=dashboard&section=inventario&action=examen_inventario" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const categoria = document.getElementById('categoria_id');
            const examen = document.getElementById('examen_id');
            const categoriaInv = document.getElementById('categoria_inventario_id');
            const implemento = document.getElementById('inventario_id');
            const unidadInsumo = document.getElementById('unidad_medida_insumo');
            if (!categoria || !examen || !categoriaInv || !implemento) return;

            const selectedExamen = examen.value;
            const selectedImplemento = implemento.value;

            function actualizarUnidadInsumo() {
                if (!unidadInsumo) return;
                const opt = implemento.options[implemento.selectedIndex];
                const unidad = opt ? (opt.getAttribute('data-unidad') || '') : '';
                unidadInsumo.value = unidad;
            }

            function filtrarExamenes() {
                const cat = categoria.value;
                examen.value = '';

                Array.from(examen.options).forEach(function(opt, idx) {
                    if (idx === 0) {
                        opt.hidden = false;
                        return;
                    }

                    const catOpt = opt.getAttribute('data-categoria') || '';
                    opt.hidden = !(cat && catOpt === cat);
                });
            }

            categoria.addEventListener('change', filtrarExamenes);
            filtrarExamenes();

            if (selectedExamen) {
                const opt = examen.querySelector('option[value="' + selectedExamen + '"]');
                if (opt && !opt.hidden) {
                    examen.value = selectedExamen;
                }
            }

            function filtrarImplementos() {
                const cat = categoriaInv.value;
                implemento.value = '';

                Array.from(implemento.options).forEach(function(opt, idx) {
                    if (idx === 0) {
                        opt.hidden = false;
                        return;
                    }

                    const catOpt = opt.getAttribute('data-categoria-inv') || '';
                    const esVersatil = (opt.getAttribute('data-es-versatil') || '0') === '1';
                    opt.hidden = !(cat && (catOpt === cat || esVersatil));
                });
            }

            categoriaInv.addEventListener('change', filtrarImplementos);
            filtrarImplementos();

            if (selectedImplemento) {
                const optInv = implemento.querySelector('option[value="' + selectedImplemento + '"]');
                if (optInv && !optInv.hidden) {
                    implemento.value = selectedImplemento;
                }
            }

            implemento.addEventListener('change', actualizarUnidadInsumo);
            actualizarUnidadInsumo();
        });
        </script>
    </div>
    <?php
}

function viewExamenInventario($conexion, $id)
{
    $id = intval($id);
    $sql = "SELECT ei.*, e.nombre AS examen_nombre, i.codigo, i.nombre_insumo, i.unidad_medida, i.stock_actual
            FROM examen_inventario ei
            INNER JOIN examenes e ON e.id = ei.examen_id
            INNER JOIN inventario i ON i.id = ei.inventario_id
            WHERE ei.id = ? LIMIT 1";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> Relacion no encontrada.</div>";
        echo '<a href="?page=dashboard&section=inventario&action=examen_inventario" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
        return;
    }

    echo '<div class="form-container">';
    echo '<div class="form-header">';
    echo '<h2><i class="fas fa-eye"></i> Ver Relacion Examen - Inventario</h2>';
    echo '<a href="?page=dashboard&section=inventario&action=examen_inventario" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '</div>';

    echo '<div class="user-form">';
    echo '<div class="form-grid" style="grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px;">';
    echo '<div class="form-group-usuarios"><label>Examen:</label><input type="text" value="' . htmlspecialchars($row['examen_nombre']) . '" readonly></div>';
    echo '<div class="form-group-usuarios"><label>Insumo:</label><input type="text" value="' . htmlspecialchars(($row['codigo'] ?? '') . ' - ' . ($row['nombre_insumo'] ?? '')) . '" readonly></div>';
    echo '<div class="form-group-usuarios"><label>Cantidad estimada:</label><input type="text" value="' . number_format((float)$row['cantidad_estimada'], 2, '.', '') . ' ' . htmlspecialchars($row['unidad_medida'] ?? '') . '" readonly></div>';
    echo '<div class="form-group-usuarios"><label>Stock actual:</label><input type="text" value="' . number_format((float)$row['stock_actual'], 2, '.', '') . ' ' . htmlspecialchars($row['unidad_medida'] ?? '') . '" readonly></div>';
    echo '<div class="form-group-usuarios"><label>Estado:</label><input type="text" value="' . (intval($row['activo']) === 1 ? 'Activa' : 'Inactiva') . '" readonly></div>';
    echo '<div class="form-group-usuarios"><label>Actualizado:</label><input type="text" value="' . htmlspecialchars($row['updated_at'] ?? '-') . '" readonly></div>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
}

function editExamenInventario($conexion, $id)
{
    $id = intval($id);

    $sql = "SELECT * FROM examen_inventario WHERE id = ? LIMIT 1";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $actual = $stmt->get_result()->fetch_assoc();

    if (!$actual) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> Relacion no encontrada.</div>";
        echo '<a href="?page=dashboard&section=inventario&action=examen_inventario" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
        return;
    }

    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $examen_id = intval($_POST['examen_id'] ?? 0);
        $inventario_id = intval($_POST['inventario_id'] ?? 0);
        $cantidad_estimada = floatval($_POST['cantidad_estimada'] ?? 0);
        $activo = intval($_POST['activo'] ?? 1) === 1 ? 1 : 0;

        if ($examen_id <= 0 || $inventario_id <= 0 || $cantidad_estimada <= 0) {
            $error = 'Debe completar examen, insumo y cantidad estimada mayor a cero.';
        } else {
            $up = $conexion->prepare("UPDATE examen_inventario SET examen_id = ?, inventario_id = ?, cantidad_estimada = ?, activo = ? WHERE id = ?");
            $up->bind_param('iidii', $examen_id, $inventario_id, $cantidad_estimada, $activo, $id);

            try {
                if ($up->execute()) {
                    eiRedirect('?page=dashboard&section=inventario&action=examen_inventario&ok=1');
                }
                $error = 'No se pudo actualizar. Intente de nuevo.';
            } catch (mysqli_sql_exception $e) {
                if (eiIsDuplicateKeyError($e)) {
                    $error = 'Ya existe una relacion para ese examen con ese insumo.';
                } else {
                    $error = 'No se pudo actualizar la relacion. Error: ' . $e->getMessage();
                }
            }
        }
    }

    $examenes = eiGetExamenes($conexion);
    $categorias = eiGetCategoriasExamen($conexion);
    $implementos = eiGetImplementos($conexion);
    $categoriasInventario = eiGetCategoriasInventario($conexion);
    $categoriasVersatilesIds = eiGetCategoriasVersatilesIds($conexion);

    $valorExamen = intval($_POST['examen_id'] ?? $actual['examen_id']);
    $valorInventario = intval($_POST['inventario_id'] ?? $actual['inventario_id']);
    $valorCantidad = $_POST['cantidad_estimada'] ?? $actual['cantidad_estimada'];
    $valorActivo = intval($_POST['activo'] ?? $actual['activo']);

    $valorCategoria = intval($_POST['categoria_id'] ?? 0);
    if ($valorCategoria <= 0) {
        foreach ($examenes as $exTmp) {
            if (intval($exTmp['id']) === $valorExamen) {
                $valorCategoria = intval($exTmp['categoria_id'] ?? 0);
                break;
            }
        }
    }

    $valorCategoriaInventario = intval($_POST['categoria_inventario_id'] ?? 0);
    if ($valorCategoriaInventario <= 0) {
        foreach ($implementos as $impTmp) {
            if (intval($impTmp['id']) === $valorInventario) {
                $valorCategoriaInventario = intval($impTmp['id_categoria'] ?? 0);
                break;
            }
        }
    }

    ?>
    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-edit"></i> Editar Relacion Examen - Inventario</h2>
            <a href="?page=dashboard&section=inventario&action=examen_inventario" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <?php eiShowErrorSwal($error); ?>

        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px;">
                <div class="form-group-usuarios">
                    <label for="categoria_id"><i class="fas fa-layer-group"></i> Categoría de examen:</label>
                    <select id="categoria_id" name="categoria_id" required>
                        <option value="">Seleccione...</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo intval($cat['id']); ?>" <?php echo ($valorCategoria === intval($cat['id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="examen_id"><i class="fas fa-flask"></i> Examen:</label>
                    <select id="examen_id" name="examen_id" required>
                        <?php foreach ($examenes as $ex): ?>
                            <option value="<?php echo intval($ex['id']); ?>" data-categoria="<?php echo intval($ex['categoria_id'] ?? 0); ?>" <?php echo ($valorExamen === intval($ex['id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($ex['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="categoria_inventario_id"><i class="fas fa-tags"></i> Categoría de inventario:</label>
                    <select id="categoria_inventario_id" name="categoria_inventario_id" required>
                        <option value="">Seleccione categoría...</option>
                        <?php foreach ($categoriasInventario as $catInv): ?>
                            <option value="<?php echo intval($catInv['id']); ?>" <?php echo ($valorCategoriaInventario === intval($catInv['id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($catInv['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="inventario_id"><i class="fas fa-box"></i> Insumo:</label>
                    <select id="inventario_id" name="inventario_id" required>
                        <option value="">Seleccione insumo...</option>
                        <?php foreach ($implementos as $imp): ?>
                            <option value="<?php echo intval($imp['id']); ?>" data-categoria-inv="<?php echo intval($imp['id_categoria'] ?? 0); ?>" data-es-versatil="<?php echo in_array(intval($imp['id_categoria'] ?? 0), $categoriasVersatilesIds, true) ? '1' : '0'; ?>" <?php echo ($valorInventario === intval($imp['id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(($imp['codigo'] ?? '') . ' - ' . ($imp['nombre_insumo'] ?? '')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group-usuarios">
                    <label for="cantidad_estimada"><i class="fas fa-balance-scale"></i> Cantidad estimada:</label>
                    <input type="number" step="0.01" min="0.01" id="cantidad_estimada" name="cantidad_estimada" required value="<?php echo htmlspecialchars($valorCantidad); ?>">
                </div>

                <div class="form-group-usuarios">
                    <label for="activo"><i class="fas fa-toggle-on"></i> Estado:</label>
                    <select id="activo" name="activo">
                        <option value="1" <?php echo ($valorActivo === 1) ? 'selected' : ''; ?>>Activa</option>
                        <option value="0" <?php echo ($valorActivo === 0) ? 'selected' : ''; ?>>Inactiva</option>
                    </select>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar Cambios</button>
                <a href="?page=dashboard&section=inventario&action=examen_inventario" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const categoria = document.getElementById('categoria_id');
            const examen = document.getElementById('examen_id');
            const categoriaInv = document.getElementById('categoria_inventario_id');
            const implemento = document.getElementById('inventario_id');
            if (!categoria || !examen || !categoriaInv || !implemento) return;

            const selectedExamen = examen.value;
            const selectedImplemento = implemento.value;

            function filtrarExamenes() {
                const cat = categoria.value;
                examen.value = '';

                Array.from(examen.options).forEach(function(opt) {
                    const catOpt = opt.getAttribute('data-categoria') || '';
                    opt.hidden = !(cat && catOpt === cat);
                });
            }

            categoria.addEventListener('change', filtrarExamenes);
            filtrarExamenes();

            if (selectedExamen) {
                const opt = examen.querySelector('option[value="' + selectedExamen + '"]');
                if (opt && !opt.hidden) {
                    examen.value = selectedExamen;
                }
            }

            function filtrarImplementos() {
                const cat = categoriaInv.value;
                implemento.value = '';

                Array.from(implemento.options).forEach(function(opt, idx) {
                    if (idx === 0) {
                        opt.hidden = false;
                        return;
                    }

                    const catOpt = opt.getAttribute('data-categoria-inv') || '';
                    const esVersatil = (opt.getAttribute('data-es-versatil') || '0') === '1';
                    opt.hidden = !(cat && (catOpt === cat || esVersatil));
                });
            }

            categoriaInv.addEventListener('change', filtrarImplementos);
            filtrarImplementos();

            if (selectedImplemento) {
                const optInv = implemento.querySelector('option[value="' + selectedImplemento + '"]');
                if (optInv && !optInv.hidden) {
                    implemento.value = selectedImplemento;
                }
            }
        });
        </script>
    </div>
    <?php
}

function deleteExamenInventario($conexion, $id)
{
    $id = intval($_POST['delete_id'] ?? $id);
    if ($id <= 0) {
        eiRedirect('?page=dashboard&section=inventario&action=examen_inventario&err=1');
    }

    $stmt = $conexion->prepare("DELETE FROM examen_inventario WHERE id = ?");
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        eiRedirect('?page=dashboard&section=inventario&action=examen_inventario&ok=1');
    }

    eiRedirect('?page=dashboard&section=inventario&action=examen_inventario&err=1');
}
