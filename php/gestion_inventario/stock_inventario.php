<?php

function stockRedirect($url)
{
    if (!headers_sent()) {
        header('Location: ' . $url);
        exit;
    }

    echo '<script>window.location.href = ' . json_encode($url) . ';</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"></noscript>';
    exit;
}

function AjustarStockInventario($conexion)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $idGet = intval($_GET['id'] ?? 0);
        if ($idGet <= 0) {
            stockRedirect('?page=dashboard&section=inventario&action=stock');
        }

        $stmtGet = $conexion->prepare('SELECT id, codigo, nombre_insumo, unidad_medida, stock_actual FROM inventario WHERE id = ? LIMIT 1');
        if (!$stmtGet) {
            echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> No se pudo consultar el insumo.</div>";
            echo '<a href="?page=dashboard&section=inventario&action=stock" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
            return;
        }

        $stmtGet->bind_param('i', $idGet);
        $stmtGet->execute();
        $resGet = $stmtGet->get_result();
        $insumo = $resGet ? $resGet->fetch_assoc() : null;

        if (!$insumo) {
            echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> Insumo no encontrado.</div>";
            echo '<a href="?page=dashboard&section=inventario&action=stock" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
            return;
        }

        $flash = $_SESSION['stock_flash'] ?? null;
        if (isset($_SESSION['stock_flash'])) {
            unset($_SESSION['stock_flash']);
        }

        ?>
        <div class="form-container">
            <div class="form-header">
                <h2><i class="fas fa-sliders-h"></i> Ajuste de Stock</h2>
                <a href="?page=dashboard&section=inventario&action=stock" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
            </div>

            <?php if (!empty($flash) && is_array($flash)): ?>
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire(
                        <?php echo json_encode((string)($flash['title'] ?? (($flash['icon'] ?? '') === 'success' ? 'Stock actualizado' : 'Error'))); ?>,
                        <?php echo json_encode((string)($flash['text'] ?? '')); ?>,
                        <?php echo json_encode((string)($flash['icon'] ?? 'info')); ?>
                    );
                });
                </script>
            <?php endif; ?>

            <form method="POST" class="user-form" action="?page=dashboard&section=inventario&action=stock&act=ajustar">
                <input type="hidden" name="ajuste_id" value="<?php echo intval($insumo['id']); ?>">

                <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px;">
                    <div class="form-group-usuarios">
                        <label><i class="fas fa-barcode"></i> Código</label>
                        <input type="text" readonly value="<?php echo htmlspecialchars((string)($insumo['codigo'] ?? '-')); ?>" style="background:#f8f9fa;cursor:not-allowed;">
                    </div>

                    <div class="form-group-usuarios">
                        <label><i class="fas fa-box"></i> Insumo</label>
                        <input type="text" readonly value="<?php echo htmlspecialchars((string)($insumo['nombre_insumo'] ?? 'N/D')); ?>" style="background:#f8f9fa;cursor:not-allowed;">
                    </div>

                    <div class="form-group-usuarios">
                        <label><i class="fas fa-cubes"></i> Stock actual</label>
                        <input type="text" readonly value="<?php echo htmlspecialchars(number_format((float)($insumo['stock_actual'] ?? 0), 2, '.', '') . ' ' . (string)($insumo['unidad_medida'] ?? '')); ?>" style="background:#f8f9fa;cursor:not-allowed;">
                    </div>


                    <div class="form-group-usuarios">
                        <label for="tipo_ajuste"><i class="fas fa-random"></i> Tipo de ajuste <span style="color:#e53e3e;">*</span></label>
                        <select id="tipo_ajuste" name="tipo_ajuste" required>
                            <option value="incrementar">Incrementar</option>
                            <option value="descontar">Descontar</option>
                        </select>
                    </div>

                    <div class="form-group-usuarios">
                        <label for="cantidad_ajuste"><i class="fas fa-sort-numeric-up"></i> Cantidad <span style="color:#e53e3e;">*</span></label>
                        <input type="number" id="cantidad_ajuste" name="cantidad_ajuste" step="0.01" min="0.01" required placeholder="0.00">
                    </div>


                    <div class="form-group-usuarios">
                        <label><i class="fas fa-ruler"></i> Medida del insumo</label>
                        <input type="text" readonly value="<?php echo htmlspecialchars((string)($insumo['unidad_medida'] ?? 'N/D')); ?>" style="background:#f8f9fa;cursor:not-allowed;">
                    </div>
                    
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Guardar ajuste</button>
                    <a href="?page=dashboard&section=inventario&action=stock" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
        <?php
        return;
    }

    $id = intval($_POST['ajuste_id'] ?? 0);
    $tipo = trim((string)($_POST['tipo_ajuste'] ?? 'incrementar'));
    $cantidad = floatval($_POST['cantidad_ajuste'] ?? 0);

    if ($id <= 0 || $cantidad <= 0 || !in_array($tipo, ['incrementar', 'descontar'], true)) {
        $_SESSION['stock_flash'] = ['icon' => 'error', 'text' => 'Datos de ajuste no válidos.'];
        stockRedirect('?page=dashboard&section=inventario&action=stock&act=ajustar&id=' . $id);
    }

    $stmtInfo = $conexion->prepare('SELECT nombre_insumo, stock_actual, unidad_medida FROM inventario WHERE id = ? LIMIT 1');
    if (!$stmtInfo) {
        $_SESSION['stock_flash'] = ['icon' => 'error', 'text' => 'No se pudo preparar la consulta del insumo.'];
        stockRedirect('?page=dashboard&section=inventario&action=stock&act=ajustar&id=' . $id);
    }

    $stmtInfo->bind_param('i', $id);
    $stmtInfo->execute();
    $resInfo = $stmtInfo->get_result();
    $row = $resInfo ? $resInfo->fetch_assoc() : null;

    if (!$row) {
        $_SESSION['stock_flash'] = ['icon' => 'error', 'text' => 'Insumo no encontrado.'];
        stockRedirect('?page=dashboard&section=inventario&action=stock');
    }

    $stockActual = floatval($row['stock_actual'] ?? 0);
    $nombre = (string)($row['nombre_insumo'] ?? ('ID ' . $id));
    $unidad = trim((string)($row['unidad_medida'] ?? ''));
    $unidadTxt = $unidad !== '' ? (' ' . $unidad) : '';

    if ($tipo === 'descontar' && $cantidad > $stockActual) {
        $_SESSION['stock_flash'] = ['icon' => 'error', 'text' => 'No se puede descontar más de lo disponible.'];
        stockRedirect('?page=dashboard&section=inventario&action=stock&act=ajustar&id=' . $id);
    }

    if ($tipo === 'incrementar') {
        $stmtUpd = $conexion->prepare('UPDATE inventario SET stock_actual = stock_actual + ?, updated_at = NOW() WHERE id = ?');
    } else {
        $stmtUpd = $conexion->prepare('UPDATE inventario SET stock_actual = stock_actual - ?, updated_at = NOW() WHERE id = ?');
    }

    if (!$stmtUpd) {
        $_SESSION['stock_flash'] = ['icon' => 'error', 'text' => 'No se pudo preparar el ajuste de stock.'];
        stockRedirect('?page=dashboard&section=inventario&action=stock&act=ajustar&id=' . $id);
    }

    $stmtUpd->bind_param('di', $cantidad, $id);
    if (!$stmtUpd->execute()) {
        $_SESSION['stock_flash'] = ['icon' => 'error', 'text' => 'No se pudo guardar el ajuste de stock.'];
        stockRedirect('?page=dashboard&section=inventario&action=stock&act=ajustar&id=' . $id);
    }

    $accionTxt = $tipo === 'incrementar' ? 'incrementado' : 'descontado';
    $stockFinal = $tipo === 'incrementar' ? ($stockActual + $cantidad) : ($stockActual - $cantidad);
    $_SESSION['stock_flash'] = [
        'icon' => 'success',
        'text' => 'Se ha ' . $accionTxt . ' el stock de ' . $nombre . ' en ' . number_format($cantidad, 2, '.', '') . $unidadTxt . '. Stock actual: ' . number_format($stockFinal, 2, '.', '') . $unidadTxt
    ];

    stockRedirect('?page=dashboard&section=inventario&action=stock');
}

function ViewStockInventario($conexion, $id)
{
    $id = intval($id);
    if ($id <= 0) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> ID de insumo inválido.</div>";
        echo '<a href="?page=dashboard&section=inventario&action=stock" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
        return;
    }

    $sql = "SELECT i.id, i.codigo, i.nombre_insumo, i.unidad_medida, i.stock_actual, i.stock_minimo, i.stock_maximo,
                   i.lote, i.fecha_vencimiento, i.estado, i.created_at, i.updated_at,
                   c.nombre AS categoria_nombre,
                   p.nombre_proveedor AS proveedor_nombre
            FROM inventario i
            LEFT JOIN categorias_inventario c ON c.id = i.id_categoria
            LEFT JOIN proveedores p ON p.id = i.id_proveedor
            WHERE i.id = ?
            LIMIT 1";

    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> No se pudo consultar el insumo.</div>";
        return;
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;

    if (!$row) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> Insumo no encontrado.</div>";
        echo '<a href="?page=dashboard&section=inventario&action=stock" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
        return;
    }

    $stockActual = (float)($row['stock_actual'] ?? 0);
    $stockMinimo = (float)($row['stock_minimo'] ?? 0);
    $estadoStock = 'Normal';
    if ($stockActual <= 0) {
        $estadoStock = 'Agotado';
    } elseif ($stockActual <= $stockMinimo) {
        $estadoStock = 'Crítico';
    } elseif ($stockActual <= ($stockMinimo * 1.5)) {
        $estadoStock = 'Bajo';
    }

    $codigo = trim((string)($row['codigo'] ?? ''));
    $codigo = $codigo !== '' ? $codigo : 'N/D';
    $nombre = trim((string)($row['nombre_insumo'] ?? ''));
    $nombre = $nombre !== '' ? $nombre : 'N/D';
    $unidad = trim((string)($row['unidad_medida'] ?? ''));
    $unidad = $unidad !== '' ? $unidad : 'N/D';
    $categoria = trim((string)($row['categoria_nombre'] ?? ''));
    $categoria = $categoria !== '' ? $categoria : 'N/D';
    $proveedor = trim((string)($row['proveedor_nombre'] ?? ''));
    $proveedor = $proveedor !== '' ? $proveedor : 'N/D';
    $lote = trim((string)($row['lote'] ?? ''));
    $lote = $lote !== '' ? $lote : 'N/D';
    $vence = trim((string)($row['fecha_vencimiento'] ?? ''));
    $vence = $vence !== '' ? $vence : 'N/D';
    $estadoRegistro = trim((string)($row['estado'] ?? ''));
    $estadoRegistro = $estadoRegistro !== '' ? $estadoRegistro : 'N/D';

    $creado = 'N/D';
    if (!empty($row['created_at'])) {
        $ts = strtotime((string)$row['created_at']);
        if ($ts !== false) {
            $creado = date('d/m/Y h:i A', $ts);
        }
    }

    $actualizado = 'N/D';
    if (!empty($row['updated_at'])) {
        $tsu = strtotime((string)$row['updated_at']);
        if ($tsu !== false) {
            $actualizado = date('d/m/Y h:i A', $tsu);
        }
    }

    ?>
    <div class="form-container">
        <div class="page-header">
            <h2><i class="fas fa-eye"></i> Detalle de Stock del Insumo</h2>
            <a href="?page=dashboard&section=inventario&action=stock" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>

        <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
            <div class="form-group-usuarios">
                <label><i class="fas fa-barcode"></i> Código</label>
                <input type="text" value="<?= htmlspecialchars($codigo) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-box"></i> Insumo</label>
                <input type="text" value="<?= htmlspecialchars($nombre) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-tags"></i> Categoría</label>
                <input type="text" value="<?= htmlspecialchars($categoria) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-truck"></i> Proveedor</label>
                <input type="text" value="<?= htmlspecialchars($proveedor) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-cubes"></i> Stock actual</label>
                <input type="text" value="<?= htmlspecialchars(number_format($stockActual, 2, '.', '') . ' ' . $unidad) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-arrow-down"></i> Stock mínimo</label>
                <input type="text" value="<?= htmlspecialchars(number_format($stockMinimo, 2, '.', '') . ' ' . $unidad) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-exclamation-triangle"></i> Estado de stock</label>
                <input type="text" value="<?= htmlspecialchars($estadoStock) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-toggle-on"></i> Estado de registro</label>
                <input type="text" value="<?= htmlspecialchars($estadoRegistro) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-vials"></i> Lote</label>
                <input type="text" value="<?= htmlspecialchars($lote) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-calendar-alt"></i> Fecha de vencimiento</label>
                <input type="text" value="<?= htmlspecialchars($vence) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-calendar-check"></i> Fecha de registro</label>
                <input type="text" value="<?= htmlspecialchars($creado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-clock"></i> Última actualización</label>
                <input type="text" value="<?= htmlspecialchars($actualizado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>
        </div>

        <div class="form-actions">
            <a href="?page=dashboard&section=inventario&action=stock" class="btn btn-secondary">Volver al Control de Stock</a>
        </div>
    </div>
    <?php
}

function ListStockInventario($conexion)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $sql = "SELECT i.id, i.codigo, i.nombre_insumo, i.unidad_medida, i.stock_actual, i.stock_minimo, i.stock_maximo, i.fecha_vencimiento,
                   c.nombre AS categoria_nombre
            FROM inventario i
            LEFT JOIN categorias_inventario c ON c.id = i.id_categoria
            ORDER BY i.nombre_insumo ASC";

    $res = $conexion->query($sql);
    $insumos = [];

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $stockActual = (float)($row['stock_actual'] ?? 0);
            $stockMinimo = (float)($row['stock_minimo'] ?? 0);
            $estadoStock = 'normal';

            if ($stockActual <= 0) {
                $estadoStock = 'agotado';
            } elseif ($stockActual <= $stockMinimo) {
                $estadoStock = 'critico';
            } elseif ($stockActual <= ($stockMinimo * 1.5)) {
                $estadoStock = 'bajo';
            }

            $row['estado_stock'] = $estadoStock;
            $insumos[] = $row;
        }
    }

    $total = count($insumos);
    $agotados = 0;
    $criticos = 0;
    $bajos = 0;

    foreach ($insumos as $it) {
        if ($it['estado_stock'] === 'agotado') {
            $agotados++;
        } elseif ($it['estado_stock'] === 'critico') {
            $criticos++;
        } elseif ($it['estado_stock'] === 'bajo') {
            $bajos++;
        }
    }

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<a href="?page=dashboard&section=inventario" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '<h2><i class="fas fa-chart-line"></i> Control de Stock</h2>';
    echo '<a href="?page=dashboard&section=inventario&action=implementos" class="btn btn-primary"><i class="fas fa-box"></i> Ver Insumos</a>';
    echo '</div>';

    if (!empty($_SESSION['stock_flash']) && is_array($_SESSION['stock_flash'])) {
        $flash = $_SESSION['stock_flash'];
        unset($_SESSION['stock_flash']);
        echo "<script>document.addEventListener('DOMContentLoaded',function(){Swal.fire(" . json_encode((string)($flash['title'] ?? (($flash['icon'] ?? '') === 'success' ? 'Stock actualizado' : 'Error'))) . "," . json_encode((string)($flash['text'] ?? '')) . "," . json_encode((string)($flash['icon'] ?? 'info')) . ");});</script>";
    }

    echo '<p class="user-tip">Monitorea stock y detecta riesgo de desabastecimiento.</p><br>';

    echo '<div style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:16px;">';
    echo '<div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:12px;"><strong>Total insumos</strong><div style="font-size:22px;margin-top:6px;">' . $total . '</div></div>';
    echo '<div style="background:#fff5f5;border:1px solid #fed7d7;border-radius:10px;padding:12px;"><strong>Agotados</strong><div style="font-size:22px;margin-top:6px;color:#c53030;">' . $agotados . '</div></div>';
    echo '<div style="background:#fffaf0;border:1px solid #feebc8;border-radius:10px;padding:12px;"><strong>Stock crítico</strong><div style="font-size:22px;margin-top:6px;color:#c05621;">' . $criticos . '</div></div>';
    echo '<div style="background:#fefce8;border:1px solid #fde68a;border-radius:10px;padding:12px;"><strong>Stock bajo</strong><div style="font-size:22px;margin-top:6px;color:#a16207;">' . $bajos . '</div></div>';
    echo '</div>';

    echo '<div class="filter-toolbar" style="background:#fff;padding:16px;border-radius:12px;margin-bottom:16px;border:1px solid #edf2f7;">';
    echo '<div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;">';
    echo '<div style="min-width:280px;flex:1">';
    echo '<label for="buscador_stock" style="display:block;margin-bottom:6px;font-weight:700;">BUSCADOR</label>';
    echo '<input type="text" id="buscador_stock" placeholder="Buscar por código o insumo..." autocomplete="off" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">';
    echo '</div>';

    echo '<div style="min-width:220px;">';
    echo '<label for="filtro_estado_stock" style="display:block;margin-bottom:6px;font-weight:700;">ESTADO</label>';
    echo '<select id="filtro_estado_stock" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">';
    echo '<option value="">Todos</option>';
    echo '<option value="agotado">Agotado</option>';
    echo '<option value="critico">Crítico</option>';
    echo '<option value="bajo">Bajo</option>';
    echo '<option value="normal">Normal</option>';
    echo '</select>';
    echo '</div>';

    echo '<div style="margin-top:24px;">';
    echo '<button type="button" id="limpiar_filtros_stock" class="btn btn-secondary" style="height:42px;display:inline-flex;align-items:center;">Limpiar</button>';
    echo '</div>';
    echo '</div>';
    echo '</div>';

    echo '<div class="table-responsive">';
    echo '<table class="users-table" id="tablaStock">';
    echo '<thead><tr><th>#</th><th>Código</th><th>Insumo</th><th>Categoría</th><th>Stock actual</th><th>Stock mínimo</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>';

    if (!empty($insumos)) {
        $i = 1;
        foreach ($insumos as $row) {
            $codigo = htmlspecialchars((string)($row['codigo'] ?? '-'));
            $nombre = htmlspecialchars((string)($row['nombre_insumo'] ?? 'N/D'));
            $categoria = htmlspecialchars((string)($row['categoria_nombre'] ?? 'N/D'));
            $unidad = htmlspecialchars((string)($row['unidad_medida'] ?? ''));
            $stockActual = number_format((float)$row['stock_actual'], 2, '.', '');
            $stockMin = number_format((float)$row['stock_minimo'], 2, '.', '');
            $estado = (string)$row['estado_stock'];

            $estadoTxt = 'Normal';
            if ($estado === 'agotado') {
                $estadoTxt = 'Agotado';
            } elseif ($estado === 'critico') {
                $estadoTxt = 'Crítico';
            } elseif ($estado === 'bajo') {
                $estadoTxt = 'Bajo';
            }

            echo '<tr data-codigo="' . strtolower($codigo) . '" data-insumo="' . strtolower($nombre) . '" data-estado="' . $estado . '">';
            echo '<td>' . $i . '</td>';
            echo '<td>' . $codigo . '</td>';
            echo '<td><strong>' . $nombre . '</strong></td>';
            echo '<td>' . $categoria . '</td>';
            echo '<td>' . $stockActual . ' ' . $unidad . '</td>';
            echo '<td>' . $stockMin . ' ' . $unidad . '</td>';
            echo '<td>' . $estadoTxt . '</td>';
            echo '<td class="actions">';
            echo '<a href="?page=dashboard&section=inventario&action=stock&act=ver&id=' . intval($row['id']) . '" class="btn-action btn-view" title="Ver"><i class="fas fa-eye"></i></a>';
            echo '<a href="?page=dashboard&section=inventario&action=stock&act=ajustar&id=' . intval($row['id']) . '" class="btn-action btn-edit" title="Ajustar stock"><i class="fas fa-sliders-h"></i></a>';
            echo '</td>';
            echo '</tr>';
            $i++;
        }
    } else {
        echo '<tr><td colspan="8" class="no-data">No hay insumos registrados</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div>';
    echo '</div>';
    ?>
    <script>
    (function() {
        const input = document.getElementById('buscador_stock');
        const select = document.getElementById('filtro_estado_stock');
        const btn = document.getElementById('limpiar_filtros_stock');
        const tbody = document.querySelector('#tablaStock tbody');
        if (!input || !select || !btn || !tbody) {
            return;
        }

        const filas = Array.from(tbody.querySelectorAll('tr[data-codigo]'));

        function normalizarTexto(texto) {
            return String(texto || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '');
        }

        function aplicar() {
            const q = normalizarTexto(input.value.trim());
            const estado = select.value;
            let visibles = 0;

            filas.forEach(function(row) {
                const codigo = normalizarTexto(row.getAttribute('data-codigo') || '');
                const insumo = normalizarTexto(row.getAttribute('data-insumo') || '');
                const est = row.getAttribute('data-estado') || '';

                const okQ = q === '' || codigo.includes(q) || insumo.includes(q);
                const okE = estado === '' || est === estado;
                const ok = okQ && okE;

                row.style.display = ok ? '' : 'none';
                if (ok) {
                    visibles++;
                }
            });

            let sinDatos = document.getElementById('fila-sin-datos-stock');
            if (visibles === 0 && filas.length > 0) {
                if (!sinDatos) {
                    sinDatos = document.createElement('tr');
                    sinDatos.id = 'fila-sin-datos-stock';
                    sinDatos.innerHTML = '<td colspan="8" class="no-data">No hay insumos con ese criterio</td>';
                    tbody.appendChild(sinDatos);
                }
            } else if (sinDatos) {
                sinDatos.remove();
            }
        }

        input.addEventListener('input', aplicar);
        select.addEventListener('change', aplicar);
        btn.addEventListener('click', function() {
            input.value = '';
            select.value = '';
            aplicar();
        });

    })();
    </script>
    <?php
}
