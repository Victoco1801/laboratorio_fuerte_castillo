<?php
// php/muestras.php
// Módulo completo de MUESTRAS (list, add, save, edit, update, view, delete)
// Requiere: includes/database.php (mysqli $conexion), includes/auth.php (sesiones, roles)

require_once 'includes/database.php';
require_once 'includes/auth.php';

if (!function_exists('dbColumnExists')) {
    function dbColumnExists($conexion, $tableName, $columnName) {
        $sql = "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1";
        $stmt = $conexion->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("ss", $tableName, $columnName);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = ($res && $res->num_rows > 0);
        if ($res) {
            $res->close();
        }
        $stmt->close();
        return $exists;
    }
}

if (!function_exists('renderSwalFlash')) {
    function renderSwalFlash($flash) {
        if (empty($flash) || !is_array($flash)) {
            return;
        }

        $flash_js = json_encode($flash, JSON_UNESCAPED_UNICODE);
        echo "<script>(function(){
            var flash = $flash_js;
            function showAlert(){
                if(!window.Swal){ return; }
                Swal.fire({
                    icon: flash.icon || 'info',
                    title: flash.title || '',
                    text: flash.text || ''
                }).then(function(){
                    if (flash.redirect) { window.location.href = flash.redirect; }
                });
            }
            if(window.Swal){ showAlert(); return; }
            var paths = [
                'assets/js/sweetalert2.min.js',
                'js/sweetalert2.min.js',
                'assets/js/sweetalert2.js',
                'https://cdn.jsdelivr.net/npm/sweetalert2@11'
            ];
            var i = 0;
            function next(){
                if(window.Swal){ showAlert(); return; }
                if(i >= paths.length){ return; }
                var s = document.createElement('script');
                s.src = paths[i++];
                s.onload = next;
                s.onerror = next;
                document.head.appendChild(s);
            }
            next();
        })();</script>";
    }
}

if (!function_exists('muestrasObtenerFirmaDataUri')) {
    function muestrasObtenerFirmaDataUri()
    {
        static $firmaDataUri = null;

        if ($firmaDataUri !== null) {
            return $firmaDataUri;
        }

        $firmaPath = __DIR__ . '/../includes/firma_sello.png';
        if (!file_exists($firmaPath)) {
            $firmaDataUri = '';
            return $firmaDataUri;
        }

        $contenido = @file_get_contents($firmaPath);
        if ($contenido === false) {
            $firmaDataUri = '';
            return $firmaDataUri;
        }

        $mime = function_exists('mime_content_type') ? mime_content_type($firmaPath) : 'image/png';
        if (!$mime) {
            $mime = 'image/png';
        }

        $firmaDataUri = 'data:' . $mime . ';base64,' . base64_encode($contenido);
        return $firmaDataUri;
    }
}

if (!function_exists('muestrasRedirect')) {
    function muestrasRedirect($url) {
        if (!headers_sent()) {
            header('Location: ' . $url);
            exit;
        }

        echo '<script>window.location.href = ' . json_encode($url) . ';</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"></noscript>';
        exit;
    }
}

if (!function_exists('muestrasSqlExtraerMuestraExamenId')) {
    function muestrasSqlExtraerMuestraExamenId($observacionesField) {
        return "CAST(TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(CONCAT(" . $observacionesField . ", '|'), 'muestra_examen_id:', -1), '|', 1)) AS UNSIGNED)";
    }
}

if (!function_exists('muestrasNextCodigo')) {
    function muestrasNextCodigo($conexion, $fechaCode) {
        $prefix = 'FC' . $fechaCode . '-';
        $like = $prefix . '%';

        $sql = "SELECT MAX(CAST(SUBSTRING(codigo, -4) AS UNSIGNED)) AS ultimo
                FROM muestras
                WHERE codigo LIKE ?";
        $stmt = $conexion->prepare($sql);
        if (!$stmt) {
            throw new Exception('Error preparando secuencia de codigo: ' . $conexion->error);
        }

        $stmt->bind_param('s', $like);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $ultimo = intval($row['ultimo'] ?? 0);
        $next = $ultimo + 1;

        return $prefix . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
    }
}

// Control de acceso: solo roles Admin(1) y Técnico(3)
$rol = $_SESSION['id_rol'] ?? ($_SESSION['rol'] ?? null);
if (!in_array($rol, [1,3])) {
    echo "<div class='alert alert-danger'><i class='fas fa-lock'></i> Acceso denegado. Rol no autorizado para gestionar muestras.</div>";
    return;
}

/* ===========================
   LISTAR MUESTRAS
   =========================== */
function listMuestra($conexion) {
    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<h2><i class="fas fa-vial"></i> Gestión de Muestras</h2>';
    echo '<a href="?page=dashboard&section=muestras&action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Registrar Muestra</a>';
    echo '</div>';

    // Alertas flash
    if (!empty($_SESSION['muestra_flash'])) {
        $flash = $_SESSION['muestra_flash'];
        unset($_SESSION['muestra_flash']);
        renderSwalFlash($flash);
    }

    // --- FILTROS ---

    $categorias_filtro = [];
    $res_cat_filtro = $conexion->query("SELECT id, nombre FROM categorias_analisis WHERE activo = 1 ORDER BY nombre");
    if ($res_cat_filtro) {
        while ($cat_row = $res_cat_filtro->fetch_assoc()) {
            $categorias_filtro[] = $cat_row;
        }
    }

    $options_categoria = '<option value="">Todos</option>';
    foreach ($categorias_filtro as $cat) {
        $cat_id = (string)($cat['id'] ?? '');
        $options_categoria .= '<option value="' . htmlspecialchars($cat_id) . '">' . htmlspecialchars($cat['nombre']) . '</option>';
    }

    echo '<div class="filter-toolbar" style="background: #fff; padding: 16px; border-radius: 12px; margin-bottom: 16px; border: 1px solid #edf2f7;">
            <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;">
                <div style="min-width:260px;flex:1">
                    <label style="display:block;margin-bottom:6px;font-weight:700;">BUSCAR PACIENTE (CÉDULA)</label>
                    <input type="search" id="filtro_cedula_muestras" placeholder="Ej: 12345678" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">
                </div>
                <div style="min-width:220px;">
                    <label style="display:block;margin-bottom:6px;font-weight:700;">CATEGORÍA</label>
                    <select id="filtro_categoria_muestras" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">'
                        . $options_categoria . '
                    </select>
                </div>
                <div style="margin-top:24px;">
                    <button type="button" id="limpiar_filtros_muestras" class="btn btn-secondary" style="height:42px;display:inline-flex;align-items:center;">Limpiar</button>
                </div>
            </div>
          </div>';

    // --- CONSULTA SQL ---
    $base = "SELECT m.*, 
                    p.cedula, p.tipo_persona AS paciente_tipo_persona, p.nombre AS paciente_nombre, p.apellido AS paciente_apellido,
                    COUNT(me.id) as total_examenes,
                    GROUP_CONCAT(e.nombre SEPARATOR ', ') as nombres_examenes,
                    GROUP_CONCAT(DISTINCT e.categoria_id SEPARATOR ',') as categorias_ids
             FROM muestras m
             LEFT JOIN pacientes p ON m.paciente_id = p.id
             LEFT JOIN muestra_examenes me ON m.id = me.muestra_id
             LEFT JOIN examenes e ON me.examen_id = e.id";

    $base .= ' GROUP BY m.id ORDER BY m.created_at DESC';

    $res = $conexion->query($base);

    // --- PREPARAR DATOS PARA JS ---
    $muestras_js = [];
    while ($m = $res->fetch_assoc()) {
        $muestras_js[] = [
            'id' => $m['id'],
            'codigo' => htmlspecialchars($m['codigo'] ?? '-'),
            'paciente' => htmlspecialchars($m['paciente_nombre'] . ' ' . $m['paciente_apellido']),
            'cedula_raw' => (string)($m['cedula'] ?? ''),
            'cedula' => htmlspecialchars(formatCedulaPrefix($m['paciente_tipo_persona'], $m['cedula'])),
            'examenes_count' => $m['total_examenes'],
            'lista_examenes' => htmlspecialchars($m['nombres_examenes'] ?? 'Sin exámenes'),
            'categorias_ids' => (string)($m['categorias_ids'] ?? ''),
            'fecha' => date('d/m/Y h:i A', strtotime($m['created_at']))
        ];
    }

    echo '<div class="table-responsive">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Paciente</th>
                        <th>Análisis Incluidos</th>
                        <th>Fecha Registro</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="tbodyMuestras"></tbody>
            </table>
          </div>
          <div id="paginacion-muestras" class="pagination-container" style="display:flex;justify-content:center;margin-top:20px;"></div>
    </div>';

    ?>
    <script>
    (function() {
        const MUESTRAS = <?php echo json_encode($muestras_js); ?>;
        const POR_PAGINA = 10;
        let paginaActual = 1;

        const inputCedula = document.getElementById('filtro_cedula_muestras');
        const selectCategoria = document.getElementById('filtro_categoria_muestras');
        const btnLimpiar = document.getElementById('limpiar_filtros_muestras');

        function normalizarTexto(texto) {
            return String(texto || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '');
        }

        function renderTabla() {
            const tbody = document.getElementById('tbodyMuestras');
            const qCedula = normalizarTexto(inputCedula ? inputCedula.value.trim() : '');
            const categoria = selectCategoria ? String(selectCategoria.value || '') : '';

            const filtradas = MUESTRAS.filter(m => {
                const okCed = qCedula === '' || normalizarTexto(m.cedula_raw).includes(qCedula);
                const cats = String(m.categorias_ids || '').split(',').map(x => x.trim()).filter(Boolean);
                const okCat = categoria === '' || cats.includes(categoria);
                return okCed && okCat;
            });

            const totalPaginas = Math.ceil(filtradas.length / POR_PAGINA);
            if (paginaActual > totalPaginas && totalPaginas > 0) paginaActual = totalPaginas;
            if (paginaActual < 1) paginaActual = 1;

            const inicio = (paginaActual - 1) * POR_PAGINA;
            const items = filtradas.slice(inicio, inicio + POR_PAGINA);

            tbody.innerHTML = '';
            if (items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="no-data">No hay muestras registradas</td></tr>';
                renderPaginacion(0); return;
            }

            items.forEach(m => {
                tbody.innerHTML += `
                    <tr>
                        <td><span class="code-tag">${m.codigo}</span></td>
                        <td><strong>${m.paciente}</strong><br><small>${m.cedula}</small></td>
                        <td>
                            <div class="exam-list-cell">
                                <span class="badge-count">${m.examenes_count} Examen(es)</span>
                                <div class="exam-names-tooltip">${m.lista_examenes}</div>
                            </div>
                        </td>
                        <td>${m.fecha}</td>
                        <td class="actions">
                            <a href="?page=dashboard&section=muestras&action=edit&id=${m.id}" class="btn-action btn-edit" title="Editar muestra"><i class="fas fa-edit"></i></a>
                            <a href="?page=dashboard&section=muestras&action=view&id=${m.id}" class="btn-action btn-view" title="Ver detalle"><i class="fas fa-eye"></i></a>
                            <a href="#" class="btn-action btn-delete deleteMuestraBtn" data-id="${m.id}" title="Eliminar"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>`;
            });

            renderPaginacion(Math.ceil(filtradas.length / POR_PAGINA));
            attachEvents();
        }

        function renderPaginacion(total) {
            const cont = document.getElementById('paginacion-muestras');
            if (total <= 1) { cont.innerHTML = ''; return; }
            let html = '<div class="pagination-nav">';
            html += `<button class="pagination-btn ${paginaActual === 1 ? 'disabled' : ''}" onclick="window.cambiarPagMuestra(${paginaActual - 1})">Anterior</button>`;
            for (let i = 1; i <= total; i++) {
                if (i === 1 || i === total || (i >= paginaActual - 1 && i <= paginaActual + 1)) {
                    html += `<button class="pagination-btn ${i === paginaActual ? 'current' : ''}" onclick="window.cambiarPagMuestra(${i})">${i}</button>`;
                }
            }
            html += `<button class="pagination-btn ${paginaActual === total ? 'disabled' : ''}" onclick="window.cambiarPagMuestra(${paginaActual + 1})">Siguiente</button>`;
            cont.innerHTML = html + '</div>';
        }

        window.cambiarPagMuestra = n => {
            if (n < 1) return;
            paginaActual = n;
            renderTabla();
        };

        function attachEvents() {
            document.querySelectorAll('.deleteMuestraBtn').forEach(btn => {
                btn.onclick = function(e) {
                    e.preventDefault();
                    const id = this.dataset.id;
                    Swal.fire({
                        title: '¿Eliminar muestra completa?',
                        text: 'Se eliminarán también todos los exámenes y resultados asociados a este código.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Sí, eliminar todo',
                        cancelButtonText: 'Cancelar'
                    }).then(res => {
                        if (res.isConfirmed) window.location.href = `?page=dashboard&section=muestras&action=delete&id=${id}`;
                    });
                };
            });
        }

        if (inputCedula) {
            inputCedula.addEventListener('input', function() {
                paginaActual = 1;
                renderTabla();
            });
        }

        if (selectCategoria) {
            selectCategoria.addEventListener('change', function() {
                paginaActual = 1;
                renderTabla();
            });
        }

        if (btnLimpiar) {
            btnLimpiar.addEventListener('click', function() {
                if (inputCedula) inputCedula.value = '';
                if (selectCategoria) selectCategoria.value = '';
                paginaActual = 1;
                renderTabla();
            });
        }

        renderTabla();
    })();
    </script>
    <style>
        .code-tag { background: #eef2f7; padding: 4px 8px; border-radius: 4px; font-family: monospace; font-weight: bold; color: #2d3748; }
        .badge-count { background: #3182ce; color: white; padding: 2px 8px; border-radius: 12px; font-size: 0.8em; }
        .exam-names-tooltip { font-size: 0.75em; color: #718096; max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    </style>
    <?php
}

/* ===========================
   ADD MUESTRA 
   =========================== */
function addMuestra($conexion) {
    // 1. Lógica de Búsqueda de Paciente
    $paciente = null;
    $cedula_input = '';

    if (isset($_GET['cedula']) && trim($_GET['cedula']) !== '') {
        $cedula_input = trim($_GET['cedula']);
        $sql_p = "SELECT id, nombre, apellido FROM pacientes WHERE cedula = ? LIMIT 1";
        $stmt_p = $conexion->prepare($sql_p);
        $stmt_p->bind_param("s", $cedula_input);
        $stmt_p->execute();
        $res_p = $stmt_p->get_result();
        
        if ($res_p && $res_p->num_rows > 0) {
            $paciente = $res_p->fetch_assoc();
        } else {
            echo "
<script>
setTimeout(() => {

    Swal.fire({
        title: 'Paciente no encontrado',
        text: 'El paciente no está registrado. ¿Deseas registrarlo ahora?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ir a registrarlo',
        cancelButtonText: 'Cancelar'
    }).then((result) => {

        if (result.isConfirmed) {
            window.location.href = '?page=dashboard&section=pacientes&action=add';
        }

    });

}, 100);
</script>
";
        }
    }

    // 2. Carga de datos para Selects (Categorías y Exámenes)
    $categorias_res = $conexion->query("SELECT id, nombre FROM categorias_analisis WHERE activo = 1 ORDER BY nombre");
    $examenes_por_categoria = [];
    $res_ex = $conexion->query("SELECT id, nombre, categoria_id FROM examenes WHERE activo = 1 ORDER BY nombre");
    while ($row = $res_ex->fetch_assoc()) {
        $examenes_por_categoria[$row['categoria_id']][] = $row;
    }

    // 3. Generar código sugerido y Citas del paciente
    $codigo_sugerido = "";
    $citas_js = [];
    $options_citas = '<option value="">-- Sin cita (Ingreso Directo) --</option>';

    if ($paciente) {
        // Código de muestra
        $fecha_hoy = date('Ymd');
        $res_c = $conexion->query("SELECT COUNT(*) as total FROM muestras WHERE DATE(created_at) = CURRENT_DATE()");
        $row_count = $res_c->fetch_assoc();
        $num = ($row_count['total'] ?? 0) + 1;
        $codigo_sugerido = "FC" . $fecha_hoy . "-" . str_pad($num, 4, "0", STR_PAD_LEFT);

        // Citas y sus exámenes asociados (Usando la tabla correcta: citas_examenes)
        $pid = intval($paciente['id']);
        $sql_citas = "SELECT id, fecha, hora FROM citas WHERE paciente_id = $pid AND estado = 'pendiente' ORDER BY fecha DESC";
        $res_citas = $conexion->query($sql_citas);
        
        while($c = $res_citas->fetch_assoc()){
            $c_id = intval($c['id']);
            $sql_ex_cita = "SELECT e.id, e.nombre 
                            FROM examenes e 
                            INNER JOIN citas_examenes ce ON e.id = ce.examen_id 
                            WHERE ce.cita_id = $c_id";
            $res_ex_cita = $conexion->query($sql_ex_cita);
            
            $arr_ex = [];
            while($ec = $res_ex_cita->fetch_assoc()){
                $arr_ex[] = $ec;
            }
            
            $citas_js[$c_id] = $arr_ex;
            $fecha_f = date("d/m/Y", strtotime($c['fecha'])) . ($c['hora'] ? " " . $c['hora'] : "");
            $options_citas .= "<option value='$c_id'>Cita pendiente: $fecha_f</option>";
        }
    }
    ?>

    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-vial"></i> Registro de Muestras y Análisis</h2>
            <a href="?page=dashboard&section=muestras" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <div class="search-container" style="background: #ebf8ff; padding: 20px; border-radius: 10px; margin-bottom: 20px; border: 1px solid #bee3f8;">
            <form method="GET" action="index.php">
                <input type="hidden" name="page" value="dashboard">
                <input type="hidden" name="section" value="muestras">
                <input type="hidden" name="action" value="add">
                <div class="search-group">
                    <label style="display:block; margin-bottom:5px; font-weight:bold; color:#2c5282;">Buscar Paciente por Cédula:</label>
                    <div style="display:flex; gap:10px;">
                        <input class="form-control" type="number" name="cedula" value="<?= htmlspecialchars($cedula_input) ?>" placeholder="Ingrese cédula..." required>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Consultar</button>
                    </div>
                </div>
            </form>
        </div>

        <form method="POST" action="?page=dashboard&section=muestras&action=save">
            <input type="hidden" name="paciente_id" value="<?= $paciente['id'] ?? '' ?>">

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
                <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <h3 style="margin-bottom:15px;"><i class="fas fa-id-card"></i> Datos de la Muestra</h3>
                    <div class="form-group-usuarios">
                        <label>Código Generado</label>
                        <input type="text" name="codigo" value="<?= $codigo_sugerido ?>" class="form-control" readonly style="background:#edf2f7; font-weight:bold; color:#2b6cb0;">
                    </div>
                    <div class="form-group-usuarios">
                        <label>Paciente</label>
                        <input type="text" readonly value="<?= $paciente ? htmlspecialchars($paciente['nombre'].' '.$paciente['apellido']) : 'No seleccionado' ?>" class="form-control" style="background:#edf2f7;">
                    </div>
                    <div class="form-group-usuarios">
                        <label>Cita relacionada</label>
                        <select id="cita_id" name="cita_id" class="form-control" <?= $paciente ? '' : 'disabled' ?> onchange="cargarExamenesDeCita(this)">
                            <?= $options_citas ?>
                        </select>
                    </div>
                </div>

                <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <h3 style="margin-bottom:15px;"><i class="fas fa-list-check"></i> Selección Manual</h3>
                    <div class="form-group-usuarios">
                        <label>Categoría</label>
                        <select id="categoria_id" class="form-control" onchange="filtrarExamenes(this.value)" <?= $paciente ? '' : 'disabled' ?>>
                            <option value="">-- Seleccionar --</option>
                            <?php while ($cat = $categorias_res->fetch_assoc()): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group-usuarios" style="margin-top:10px;">
                        <label>Exámenes</label>
                        <select id="examen_selector" class="form-control" multiple style="min-height:80px;" <?= $paciente ? '' : 'disabled' ?>></select>
                        <button type="button" onclick="agregarExamenesManual()" class="btn btn-sm btn-primary" style="margin-top:8px; width:100%;" <?= $paciente ? '' : 'disabled' ?>>
                            <i class="fas fa-plus"></i> Añadir a la tabla
                        </button>
                    </div>
                </div>
            </div>

            <div style="margin-top:25px; background:#fff; padding:20px; border-radius:10px; border:1px solid #e2e8f0;">
                <h3><i class="fas fa-microscope"></i> Configuración de Sub-muestras</h3>
                <table class="table" style="width:100%; border-collapse: collapse;" id="tablaAnalisis">
                    <thead>
                        <tr style="background:#f7fafc; border-bottom: 2px solid #e2e8f0;">
                            <th style="padding:10px; text-align:left;">Examen</th>
                            <th style="padding:10px; text-align:left;">Tipo de Muestra</th>
                            <th style="padding:10px; text-align:left;">Origen</th>
                            <th style="padding:10px; text-align:left;">Recolección</th>
                            <th style="padding:10px; text-align:left;">Observación</th>
                            <th width="50px"></th>
                        </tr>
                    </thead>
                    <tbody id="tbodyAnalisis">
                        <tr id="row-empty"><td colspan="6" style="text-align:center; padding:30px; color:#a0aec0;">No hay análisis agregados</td></tr>
                    </tbody>
                </table>
            </div>

            <div style="margin-top:30px; text-align:right;">
                <button type="submit" class="btn btn-success btn-lg" id="btnGuardar" <?= $paciente ? '' : 'disabled' ?>>
                    <i class="fas fa-save"></i> Guardar Todo
                </button>
            </div>
        </form>
    </div>

    <script>
    // Pasar datos de PHP a JS
    const examenesPorCategoria = <?= json_encode($examenes_por_categoria) ?>;
    const CITAS_EXAMENES = <?= json_encode($citas_js) ?>;
    const seleccionados = new Set();

    function cargarExamenesDeCita(select) {
        const citaId = select.value;
        const tbody = document.getElementById('tbodyAnalisis');
        
        // Limpiamos la tabla al cambiar de cita para evitar mezclas accidentales
        tbody.innerHTML = '';
        seleccionados.clear();

        if (citaId && CITAS_EXAMENES[citaId]) {
            CITAS_EXAMENES[citaId].forEach(ex => {
                agregarFila(ex.id, ex.nombre);
            });
        } else {
            tbody.innerHTML = '<tr id="row-empty"><td colspan="6" style="text-align:center; padding:30px; color:#a0aec0;">No hay análisis agregados</td></tr>';
        }
    }

    function filtrarExamenes(catId) {
        const sel = document.getElementById('examen_selector');
        sel.innerHTML = '';
        if (catId && examenesPorCategoria[catId]) {
            examenesPorCategoria[catId].forEach(ex => {
                const opt = document.createElement('option');
                opt.value = ex.id;
                opt.text = ex.nombre;
                sel.appendChild(opt);
            });
        }
    }

    function agregarExamenesManual() {
        const sel = document.getElementById('examen_selector');
        Array.from(sel.selectedOptions).forEach(opt => {
            agregarFila(opt.value, opt.text);
        });
    }

    function agregarFila(id, nombre) {
        if (seleccionados.has(id.toString())) return;
        
        const tbody = document.getElementById('tbodyAnalisis');
        const emptyRow = document.getElementById('row-empty');
        if (emptyRow) emptyRow.remove();

        const row = document.createElement('tr');
        const now = new Date();
        const yyyy = now.getFullYear();
        const mm = String(now.getMonth() + 1).padStart(2, '0');
        const dd = String(now.getDate()).padStart(2, '0');
        const hh = String(now.getHours()).padStart(2, '0');
        const mi = String(now.getMinutes()).padStart(2, '0');
        const fechaRecoleccion = `${yyyy}-${mm}-${dd}T${hh}:${mi}`;
        row.id = `fila-${id}`;
        row.style.borderBottom = "1px solid #edf2f7";
        row.innerHTML = `
            <td style="padding:10px;"><strong>${nombre}</strong><input type="hidden" name="examen_id[]" value="${id}"></td>
            <td style="padding:10px;">
                <select name="tipo_muestra[]" class="form-control" required>
                    <option value="Sangre total">Sangre total</option>
                    <option value="Suero">Suero</option>
                    <option value="Plasma">Plasma</option>
                    <option value="Orinas">Orinas</option>
                    <option value="Heces">Heces</option>
                    <option value="Hisopado">Hisopado</option>
                </select>
            </td>
            <td style="padding:10px;">
                <select name="origen_muestra[]" class="form-control">
                    <option value="laboratorio">Laboratorio</option>
                    <option value="domicilio">Domicilio</option>
                </select>
            </td>
            <td style="padding:10px;">
                <input type="datetime-local" 
                       name="fecha_recoleccion[]" 
                       class="form-control" 
                       value="${fechaRecoleccion}" 
                       readonly 
                       style="background:#edf2f7;">
                <input type="hidden" name="fecha_recoleccion_original[]" value="${fechaRecoleccion}">
            </td>
            <td style="padding:10px;"><input type="text" name="observacion[]" class="form-control" placeholder="..."></td>
            <td style="padding:10px;"><button type="button" class="btn btn-danger btn-sm" onclick="removerFila('${id}')"><i class="fas fa-trash"></i></button></td>
        `;
        tbody.appendChild(row);
        seleccionados.add(id.toString());
    }

    function removerFila(id) {
        const fila = document.getElementById(`fila-${id}`);
        if (fila) fila.remove();
        seleccionados.delete(id.toString());
        
        if (seleccionados.size === 0) {
            document.getElementById('tbodyAnalisis').innerHTML = '<tr id="row-empty"><td colspan="6" style="text-align:center; padding:30px; color:#a0aec0;">No hay análisis agregados</td></tr>';
        }
    }
    </script>
    <?php
}

/* ===========================
   SAVE MUESTRA (procesa desde action=save)
   =========================== */
function saveMuestra($conexion) {
    // Captura de datos básicos
    $paciente_id = intval($_POST['paciente_id'] ?? 0);
    $cita_id = (isset($_POST['cita_id']) && $_POST['cita_id'] !== '') ? intval($_POST['cita_id']) : null;
    $usuario_id = intval($_SESSION['user_id'] ?? ($_SESSION['id'] ?? 1));

    // Arrays de la tabla de exámenes
    $examen_ids = $_POST['examen_id'] ?? [];
    $tipo_muestra_arr = $_POST['tipo_muestra'] ?? [];
    $origen_arr = $_POST['origen_muestra'] ?? [];
    $observacion_arr = $_POST['observacion'] ?? [];
    $fechas_recoleccion_arr = $_POST['fecha_recoleccion_original'] ?? $_POST['fecha_recoleccion'] ?? [];
    // La fecha de recolección suele ser el momento actual en el registro
    $fecha_recoleccion = date('Y-m-d H:i:s');

    // Validaciones
    if (!$paciente_id) {
        $_SESSION['muestra_flash'] = ['icon'=>'error','title'=>'Error','text'=>'Paciente no válido.','redirect'=>'?page=dashboard&section=muestras&action=add'];
        muestrasRedirect('?page=dashboard&section=muestras&action=add');
    }

    if (empty($examen_ids)) {
        $_SESSION['muestra_flash'] = ['icon'=>'error','title'=>'Error','text'=>'Debe agregar al menos un examen a la tabla.','redirect'=>'?page=dashboard&section=muestras&action=add'];
        muestrasRedirect('?page=dashboard&section=muestras&action=add');
    }

    // ==========================
    // GENERAR CÓDIGO INCREMENTAL
    // ==========================
    $fecha_code = date('Ymd');
    $codigo = '';

    $conexion->begin_transaction();
    try {
        $tieneRelacionExamenInventario = false;
        $tieneConsumoExamenInventario = false;

        $chkRel = $conexion->query("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'examen_inventario' LIMIT 1");
        if ($chkRel && $chkRel->num_rows > 0) {
            $tieneRelacionExamenInventario = true;
        }

        $chkCon = $conexion->query("SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'examen_inventario_consumo' LIMIT 1");
        if ($chkCon && $chkCon->num_rows > 0) {
            $tieneConsumoExamenInventario = true;
        }

        // 1. Insertar en tabla 'muestras' (Cabecera)
        $muestra_id = 0;
        $insertadaCabecera = false;
        $intentosCodigo = 0;

        while (!$insertadaCabecera && $intentosCodigo < 5) {
            $intentosCodigo++;
            $codigo = muestrasNextCodigo($conexion, $fecha_code);

            try {
                if (is_null($cita_id)) {
                    $sql = "INSERT INTO muestras (paciente_id, codigo, usuario_id, created_at) VALUES (?, ?, ?, NOW())";
                    $st = $conexion->prepare($sql);
                    if (!$st) throw new Exception('Error preparando statement (muestras sin cita): ' . $conexion->error);
                    $st->bind_param('isi', $paciente_id, $codigo, $usuario_id);
                } else {
                    $sql = "INSERT INTO muestras (paciente_id, cita_id, codigo, usuario_id, created_at) VALUES (?, ?, ?, ?, NOW())";
                    $st = $conexion->prepare($sql);
                    if (!$st) throw new Exception('Error preparando statement (muestras con cita): ' . $conexion->error);
                    $st->bind_param('iisi', $paciente_id, $cita_id, $codigo, $usuario_id);
                }

                if (!$st->execute()) {
                    throw new Exception('Error al insertar cabecera: ' . $st->error);
                }

                $muestra_id = intval($st->insert_id);
                $insertadaCabecera = true;
            } catch (mysqli_sql_exception $ex) {
                if (intval($ex->getCode()) === 1062 && stripos($ex->getMessage(), "for key 'codigo'") !== false) {
                    continue;
                }
                throw $ex;
            }
        }

        if (!$insertadaCabecera || $muestra_id <= 0) {
            throw new Exception('No fue posible generar un codigo unico para la muestra. Intente nuevamente.');
        }

        // 2. Insertar en tabla 'muestra_examenes' (Detalle)
        $sql_ex = "INSERT INTO muestra_examenes (muestra_id, examen_id, tipo_muestra, origen_muestra, fecha_recoleccion, observacion, estado) VALUES (?, ?, ?, ?, ?, ?, 'pendiente')";
        $st_ex = $conexion->prepare($sql_ex);

        foreach ($examen_ids as $i => $ex_id) {
            $id_examen = intval($ex_id);
            $tipo = $tipo_muestra_arr[$i] ?? 'No especificado';
            $origen = $origen_arr[$i] ?? 'laboratorio';
            $obs = $observacion_arr[$i] ?? '';
            $fecha_recoleccion_item = trim($fechas_recoleccion_arr[$i] ?? '');
            $fecha_recoleccion_item = str_replace('T', ' ', $fecha_recoleccion_item);
            if (strlen($fecha_recoleccion_item) === 16) {
                $fecha_recoleccion_item .= ':00';
            }
            if ($fecha_recoleccion_item === '') {
                $fecha_recoleccion_item = $fecha_recoleccion;
            }

            $st_ex->bind_param('iissss', $muestra_id, $id_examen, $tipo, $origen, $fecha_recoleccion_item, $obs);
            if (!$st_ex->execute()) throw new Exception('Error al insertar detalle de examen: ' . $st_ex->error);

            $muestra_examen_id = intval($st_ex->insert_id);

            if ($tieneRelacionExamenInventario && $tieneConsumoExamenInventario) {
                $stmtRel = $conexion->prepare("SELECT ei.inventario_id, ei.cantidad_estimada, i.nombre_insumo
                                              FROM examen_inventario ei
                                              INNER JOIN inventario i ON i.id = ei.inventario_id
                                              WHERE ei.examen_id = ? AND ei.activo = 1");
                $stmtRel->bind_param('i', $id_examen);
                $stmtRel->execute();
                $resRel = $stmtRel->get_result();

                while ($rel = $resRel->fetch_assoc()) {
                    $inventarioId = intval($rel['inventario_id']);
                    $cantidadEstimada = floatval($rel['cantidad_estimada']);
                    $nombreInsumo = (string)($rel['nombre_insumo'] ?? ('ID ' . $inventarioId));

                    if ($inventarioId <= 0 || $cantidadEstimada <= 0) {
                        continue;
                    }

                    $estadoConsumo = 'estimado';
                    $descuentoAplicado = 0;

                    $stmtInsConsumo = $conexion->prepare("INSERT INTO examen_inventario_consumo
                        (muestra_examen_id, resultado_id, examen_id, inventario_id, cantidad_estimada, cantidad_total, descuento_inicial_aplicado, estado)
                        VALUES (?, NULL, ?, ?, ?, ?, ?, ?)");
                    $stmtInsConsumo->bind_param('iiiddis', $muestra_examen_id, $id_examen, $inventarioId, $cantidadEstimada, $cantidadEstimada, $descuentoAplicado, $estadoConsumo);
                    if (!$stmtInsConsumo->execute()) {
                        throw new Exception('Error al registrar consumo estimado: ' . $stmtInsConsumo->error);
                    }
                    $consumoId = intval($stmtInsConsumo->insert_id);

                    $stmtDesc = $conexion->prepare("UPDATE inventario SET stock_actual = stock_actual - ? WHERE id = ? AND stock_actual >= ?");
                    $stmtDesc->bind_param('did', $cantidadEstimada, $inventarioId, $cantidadEstimada);
                    $stmtDesc->execute();
                    if ($stmtDesc->affected_rows === 0) {
                        throw new Exception('Stock insuficiente para el implemento ' . $nombreInsumo . ' al registrar la muestra.');
                    }

                    $descuentoAplicado = 1;
                    $stmtFlag = $conexion->prepare("UPDATE examen_inventario_consumo SET descuento_inicial_aplicado = ? WHERE id = ?");
                    $stmtFlag->bind_param('ii', $descuentoAplicado, $consumoId);
                    if (!$stmtFlag->execute()) {
                        throw new Exception('Error al actualizar bandera de descuento inicial.');
                    }
                }
            }
        }

        // 3. Actualizar estado de la cita si existe
        if ($cita_id) {
            $conexion->query("UPDATE citas SET estado = 'asistio', updated_at = NOW() WHERE id = $cita_id");
        }

        $conexion->commit();
        // REGISTRAR EN AUDITORÍA - MUESTRA CREADA
        $nombre_usuario = 'Sistema';
        if ($usuario_id) {
            $user_q = $conexion->prepare("SELECT nombre FROM usuarios WHERE id = ?");
            if ($user_q) {
                $user_q->bind_param('i', $usuario_id);
                $user_q->execute();
                $ur = $user_q->get_result();
                if ($ur && $ur->num_rows > 0) {
                    $nombre_usuario = $ur->fetch_assoc()['nombre'];
                }
            }
        }

        $nombre_paciente = '';
        $pq = $conexion->prepare("SELECT nombre, apellido FROM pacientes WHERE id = ?");
        if ($pq) {
            $pq->bind_param('i', $paciente_id);
            $pq->execute();
            $pr = $pq->get_result();
            if ($pr && $pr->num_rows > 0) {
                $r = $pr->fetch_assoc();
                $nombre_paciente = trim(($r['nombre'] ?? '') . ' ' . ($r['apellido'] ?? ''));
            }
        }

        $descripcion_auditoria = "Muestra creada - Paciente: " . ($nombre_paciente ?: $paciente_id) . " | Código: " . $codigo;
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        $audit_sql = "INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'muestras', 'crear', 'muestra', ?, ?, 0, 'registrada', ?)";
        $audit_stmt = $conexion->prepare($audit_sql);
        if ($audit_stmt) {
            $audit_stmt->bind_param('isiss', $usuario_id, $nombre_usuario, $muestra_id, $descripcion_auditoria, $ip_address);
            $audit_stmt->execute();
        }

        $_SESSION['muestra_flash'] = [
            'icon' => 'success',
            'title' => 'Muestra registrada',
            'text' => 'Código generado: ' . $codigo,
            'redirect' => '?page=dashboard&section=muestras'
        ];
        muestrasRedirect('?page=dashboard&section=muestras');

    } catch (Exception $e) {
        $conexion->rollback();
        $_SESSION['muestra_flash'] = ['icon'=>'error','title'=>'Error','text'=>$e->getMessage(),'redirect'=>'?page=dashboard&section=muestras&action=add'];
        muestrasRedirect('?page=dashboard&section=muestras&action=add');
    }
}

/* ===========================
   VIEW MUESTRA
   =========================== */
function viewMuestra($conexion, $id) {
    // 1. CONSULTA DE CABECERA (Asegúrate de que 'genero' esté en la tabla pacientes)
    $sql = "SELECT m.*, p.cedula, p.tipo_persona AS paciente_tipo_persona, p.nombre AS paciente_nombre, p.apellido AS paciente_apellido,
                   p.telefono, p.genero, u.nombre AS registrado_por,
                   c.id AS cita_id, c.fecha AS cita_fecha, c.hora AS cita_hora
            FROM muestras m
            LEFT JOIN pacientes p ON m.paciente_id = p.id
            LEFT JOIN usuarios u ON m.usuario_id = u.id
            LEFT JOIN citas c ON m.cita_id = c.id
            WHERE m.id = ?";
    $st = $conexion->prepare($sql);
    $st->bind_param("i", $id);
    $st->execute();
    $res = $st->get_result();
    
    if (!$res || $res->num_rows === 0) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-circle'></i> Muestra no encontrada.</div>";
        echo "<a href='?page=dashboard&section=muestras' class='btn btn-secondary'><i class='fas fa-arrow-left'></i> Volver</a>";
        return;
    }
    $m = $res->fetch_assoc();

    // 2. CONSULTA DE LOS EXÁMENES (Sub-muestras)
    $detalles = [];
    $sqlMuestraExamenId = muestrasSqlExtraerMuestraExamenId('r.observaciones');
    $sqlMuestraExamenIdSub = muestrasSqlExtraerMuestraExamenId('r3.observaciones');

    $sql_ex = "SELECT me.*, e.nombre AS examen_nombre,
                      (
                          SELECT MAX(r.id)
                          FROM resultados r
                          WHERE r.muestra_id = me.muestra_id
                            AND {$sqlMuestraExamenId} = me.id
                      ) AS resultado_id,
                      (
                          SELECT r2.estado
                          FROM resultados r2
                          WHERE r2.id = (
                              SELECT MAX(r3.id)
                              FROM resultados r3
                              WHERE r3.muestra_id = me.muestra_id
                                AND {$sqlMuestraExamenIdSub} = me.id
                          )
                          LIMIT 1
                      ) AS resultado_estado
               FROM muestra_examenes me
               INNER JOIN examenes e ON me.examen_id = e.id
               WHERE me.muestra_id = ?";
    $st_ex = $conexion->prepare($sql_ex);
    $st_ex->bind_param("i", $id);
    $st_ex->execute();
    $res_ex = $st_ex->get_result();
    while($row_ex = $res_ex->fetch_assoc()) {
        $detalles[] = $row_ex;
    }

    // --- PROCESAMIENTO DE FORMATOS ---
    $pac_nom = $m['paciente_nombre'] ?? '';
    $pac_ape = $m['paciente_apellido'] ?? '';
    $paciente_full = htmlspecialchars(trim($pac_nom . ' ' . $pac_ape));
    
    // Formato Cédula: Inicial-Número (V-12345678)
    $ced_tipo = strtoupper(substr($m['paciente_tipo_persona'] ?? 'V', 0, 1));
    $ced_num = $m['cedula'] ?? '-';
    $cedula_formatted = htmlspecialchars($ced_tipo . '-' . $ced_num);

    // Formato Género: Solo inicial F o M
    $gen_raw = strtoupper($m['genero'] ?? '');
    $genero_inicial = (strpos($gen_raw, 'F') !== false) ? 'F' : ((strpos($gen_raw, 'M') !== false) ? 'M' : 'N/A');

    // Alertas flash
    if (!empty($_SESSION['muestra_flash'])) {
        $flash = $_SESSION['muestra_flash'];
        unset($_SESSION['muestra_flash']);
        renderSwalFlash($flash);
    }

    echo '<style>
        .print-only { display: none; }
        @media print {
            @page { size: letter portrait; margin: 2mm; }
            html, body { margin: 0 !important; padding: 0 !important; }
            body, .main-content, .form-container { margin: 0 !important; padding: 0 !important; width: 100% !important; display: block !important; }
            .no-print, .sidebar, .top-header, .page-header, .form-actions, .section-header { display: none !important; }
            .print-only { display: block !important; width: 100% !important; }
            .hoja-carta { width: 100% !important; max-width: 100% !important; margin: 0 auto !important; padding: 2mm 4mm 4mm 4mm !important; box-sizing: border-box; }
            .header-reporte { display: flex; align-items: center; justify-content: center; border-bottom: 2px solid #000; padding-bottom: 12px; margin-bottom: 18px; width: 100%; }
            .logo-part { width: 150px; text-align: left; }
            .info-part { flex-grow: 1; text-align: center; padding-right: 150px; }
            .header-info h1 { font-size: 32pt; margin: 0; font-weight: 900; }
            .header-info p { font-size: 10pt; margin: 2px 0; text-transform: uppercase; }
            .datos-paciente-linea { width: 100%; border-top: 2px solid #000; border-bottom: 2px solid #000; padding: 12px 0; margin: 12px 0; display: flex; justify-content: space-around; font-size: 11pt; line-height: 1.4; }
            .datos-paciente-linea span { text-align: center; flex: 1; }
            .tabla-reporte { width: 100%; border-collapse: collapse; margin: 18px 0; }
            .tabla-reporte th { border-bottom: 2px solid #000; padding: 12px; font-size: 12pt; text-align: left; background-color: #dbd7d7 !important; -webkit-print-color-adjust: exact; }
            .tabla-reporte td { padding: 15px 12px; border-bottom: 1px dashed #d3c8c8; font-size: 12pt; font-family: "Courier New", monospace; }
            .watermark { display: none !important; }
            .top-toggle-bar { display: none !important; }
            .obs-container { margin-top: 20px; width: 100%; }
            .obs-box { border: 1.5px solid #000; padding: 20px; min-height: 80px; width: 100%; box-sizing: border-box; font-size: 11pt; }
            .firma-reporte { margin-top: 10px; text-align: center; width: 100%; }
            .linea-firma { border-top: 2px solid #000; width: 350px; margin: 0 auto; padding-top: 6px; font-weight: bold; font-size: 12pt; }
        }
    </style>';

    echo '<div class="form-container">';

    // 1. BLOQUE DE IMPRESIÓN (PDF)
    echo '<div class="print-only hoja-carta">
            <div class="header-reporte">
                <div class="logo-part"><img src="assets/logo/logo.png" style="width: 130px; height: auto;" alt="Logo"></div>
                <div class="info-part header-info">
                    <p style="letter-spacing: 3px; font-weight: bold;">ESPECIALIDADES BIOCLINICAS</p>
                    <h1>FUERTE CASTILLO</h1>
                    <p><b>"SERVIMOS A FAVOR DE SU SALUD"</b></p>
                    <p>RIF: V-13517816-7 | Teléf: 0243-2333187 / 0424-3759210</p>
                </div>
            </div>

            <div style="text-align: center; margin-bottom: 20px;">
                <h2 style="margin: 0; font-size: 18pt; text-decoration: underline;">COMPROBANTE DE RECEPCIÓN DE MUESTRA</h2>
            </div>

            <div class="datos-paciente-linea">
                <span><b>PACIENTE:</b> <br>'.$paciente_full.'</span>
                <span><b>C.I. / R.I.F.:</b> <br>'.$cedula_formatted.'</span>
                <span><b>GÉNERO:</b> <br>'.$genero_inicial.'</span>
                <span><b>TELÉFONO:</b> <br>'.htmlspecialchars($m['telefono'] ?? 'N/A').'</span>
                <span><b>CÓDIGO:</b> <br><strong>'.htmlspecialchars($m['codigo'] ?? '-').'</strong></span>
            </div>

            <table class="tabla-reporte">
                <thead>
                    <tr>
                        <th style="width: 40%;">ANÁLISIS A REALIZAR</th>
                        <th style="width: 30%;">TIPO DE MUESTRA</th>
                        <th style="width: 30%;">RECOLECCIÓN</th>
                    </tr>
                </thead>
                <tbody>';
                foreach ($detalles as $det) {
                    $f_rec_raw = $det['fecha_recoleccion'] ?? '';
                    $f_rec = !empty($f_rec_raw) ? date('d/m/Y h:i A', strtotime($f_rec_raw)) : date('d/m/Y h:i A');
                    echo '<tr>
                            <td style="font-weight: bold;">'.htmlspecialchars($det['examen_nombre'] ?? 'N/D').'</td>
                            <td>'.htmlspecialchars($det['tipo_muestra'] ?? '-').'</td>
                            <td>'.$f_rec.'</td>
                          </tr>';
                }
    echo '      </tbody>
            </table>

            <div class="obs-container">
                <p style="font-weight: bold; margin-bottom: 10px;">OBSERVACIONES DE LA MUESTRA:</p>
                <div class="obs-box">';
                    $obs_final = $m['observacion'] ?? '';
                    if(empty($obs_final) && !empty($detalles[0]['observacion'])){
                        $obs_final = $detalles[0]['observacion'];
                    }
                    echo (!empty($obs_final) ? nl2br(htmlspecialchars($obs_final)) : 'Muestra recibida en condiciones óptimas para su procesamiento.');
    echo '      </div>
            </div>

            <div class="firma-reporte">
                '.(function() use ($m) {
                    $firmaDataUri = muestrasObtenerFirmaDataUri();
                    if ($firmaDataUri !== '') {
                        return '<img src="' . htmlspecialchars($firmaDataUri, ENT_QUOTES, 'UTF-8') . '" alt="Firma y sello" style="max-width: 280px; width: 100%; height: auto; display: block; margin: 0 auto;">'
                             . '<div class="linea-firma"><span style="font-size: 10pt;">Sello y Firma Recepción</span></div>';
                    }
                    return '<div class="linea-firma">'
                         . 'Lcda. Deisys Castillo<br>'
                         . '<span style="font-weight: normal; font-size: 10pt;">Responsable de Laboratorio</span><br>'
                         . '<span style="font-size: 10pt;">Sello y Firma Recepción</span>'
                         . '</div>';
                })().'
            </div>
          </div>';

    // 2. BLOQUE DE VISTA WEB (no-print)
    echo '<div class="no-print">';
    echo '<div class="page-header">';
    echo '<h2><i class="fas fa-eye"></i> Detalle de la Muestra</h2>';
    echo '<a href="?page=dashboard&section=muestras" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '</div>';

    $f_reg_raw = $m['created_at'] ?? '';
    $fecha_registro_fmt = !empty($f_reg_raw) ? date('d/m/Y h:i A', strtotime($f_reg_raw)) : '-';
    $registrado_por_web = htmlspecialchars($m['registrado_por'] ?? 'Usuario ID: '.($m['usuario_id'] ?? 'N/A'));
    $genero_completo_web = htmlspecialchars($m['genero'] ?? 'N/A');

    echo '<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">';

    echo '<div style="background:#fff;padding:16px;border-radius:10px;border:1px solid #e2e8f0;">';
    echo '<h3 style="margin-bottom:12px;"><i class="fas fa-user"></i> Datos del paciente</h3>';
    echo '<div class="info-grid">';
    echo "<div class='info-item'><label>Paciente:</label><span>" . $paciente_full . "</span></div>";
    echo "<div class='info-item'><label>Cédula:</label><span>" . $cedula_formatted . "</span></div>";
    echo "<div class='info-item'><label>Género:</label><span>" . $genero_completo_web . "</span></div>";
    echo "<div class='info-item'><label>Teléfono:</label><span>" . htmlspecialchars($m['telefono'] ?? 'N/A') . "</span></div>";
    echo '</div>';
    echo '</div>';

    echo '<div style="background:#fff;padding:16px;border-radius:10px;border:1px solid #e2e8f0;">';
    echo '<h3 style="margin-bottom:12px;"><i class="fas fa-vial"></i> Datos generales de la muestra</h3>';
    echo '<div class="info-grid">';
    echo "<div class='info-item'><label>Código:</label><span>" . htmlspecialchars($m['codigo'] ?? '-') . "</span></div>";
    echo "<div class='info-item'><label>Fecha registro:</label><span>" . htmlspecialchars($fecha_registro_fmt) . "</span></div>";
    echo "<div class='info-item'><label>Registrado por:</label><span>" . $registrado_por_web . "</span></div>";

    if (!empty($m['cita_id'])) {
        $c_fecha = $m['cita_fecha'] ?? '';
        $c_hora = $m['cita_hora'] ?? '';
        $cita_fecha = !empty($c_fecha) ? date('d/m/Y', strtotime($c_fecha)) : '';
        $cita_hora = !empty($c_hora) ? date('h:i A', strtotime($c_hora)) : '';
        echo "<div class='info-item full-width'><label>Proviene de cita:</label><span>Sí · <a href='?page=dashboard&section=citas&action=view&id=" . intval($m['cita_id']) . "'>Ver cita</a> &nbsp; " . htmlspecialchars(trim($cita_fecha . ' ' . $cita_hora)) . "</span></div>";
    } else {
        echo "<div class='info-item full-width'><label>Proviene de cita:</label><span>No (ingreso directo)</span></div>";
    }

    $obs_web = $m['observacion'] ?? '';
    echo "<div class='info-item full-width'><label>Observación general:</label><span>" . (!empty($obs_web) ? nl2br(htmlspecialchars($obs_web)) : '-') . "</span></div>";
    echo '</div>';
    echo '</div>';
    echo '</div>';

    echo '<div style="margin-top:20px;">';
    echo '<h3 style="margin-bottom:10px;"><i class="fas fa-microscope"></i> Sub-muestras registradas</h3>';
    echo '<div class="table-responsive">';
    echo '<table class="users-table">';
    echo '<thead><tr>';
    echo '<th>Examen</th>';
    echo '<th>Tipo de Muestra</th>';
    echo '<th>Origen</th>';
    echo '<th>Recolección</th>';
    echo '<th>Estado</th>';
    echo '<th>Observación</th>';
    echo '<th>Acciones</th>';
    echo '</tr></thead>';
    echo '<tbody>';

    if (empty($detalles)) {
        echo '<tr><td colspan="7" class="no-data">No hay sub-muestras registradas.</td></tr>';
    } else {
        foreach ($detalles as $det) {
            $examenNombre = htmlspecialchars($det['examen_nombre'] ?? 'N/D');
            $tipoMuestra = htmlspecialchars($det['tipo_muestra'] ?? '-');
            $origenMuestra = htmlspecialchars(ucfirst($det['origen_muestra'] ?? '-'));
            $fechaRecoRaw = $det['fecha_recoleccion'] ?? '';
            $fechaReco = !empty($fechaRecoRaw) ? date('d/m/Y h:i A', strtotime($fechaRecoRaw)) : '-';
            $estadoSubRaw = strtolower(trim((string)($det['estado'] ?? 'pendiente')));
            $estadoSub = htmlspecialchars(ucfirst($det['estado'] ?? 'pendiente'));
            $observacionSub = htmlspecialchars($det['observacion'] ?? '-');
            $muestraExamenId = intval($det['id'] ?? 0);
            $resultadoId = intval($det['resultado_id'] ?? 0);
            $resultadoEstado = strtolower((string)($det['resultado_estado'] ?? ''));

            $accionResultado = '<span style="color:#718096;">No disponible</span>';
            if ($muestraExamenId > 0) {
                $urlResultado = '?page=dashboard&section=resultados&action=add&muestra_id=' . intval($m['id']) . '&muestra_examen_id=' . $muestraExamenId;
                $textoBoton = 'Cargar Resultado';

                if ($resultadoId > 0 && in_array($resultadoEstado, ['pendiente', 'rechazado'], true)) {
                    $urlResultado .= '&resultado_id=' . $resultadoId;
                    $textoBoton = 'Editar Resultado';
                }

                if (in_array($estadoSubRaw, ['procesado', 'rechazada'], true) && !in_array($resultadoEstado, ['pendiente', 'rechazado'], true)) {
                    $estadoBloqueo = ($estadoSubRaw === 'rechazada') ? 'Rechazada' : 'Procesado';
                    $accionResultado = '<span class="btn btn-secondary" style="pointer-events:none;opacity:.65;cursor:not-allowed;"><i class="fas fa-lock"></i> Resultado ' . htmlspecialchars($estadoBloqueo) . '</span>';
                } elseif ($resultadoId === 0 || in_array($resultadoEstado, ['pendiente', 'rechazado'], true)) {
                    $accionResultado = '<a href="' . $urlResultado . '" class="btn btn-primary" style="background:#27ae60;"><i class="fas fa-file-medical"></i> ' . $textoBoton . '</a>';
                } elseif (in_array($resultadoEstado, ['procesado', 'validado', 'entregado'], true)) {
                    $accionResultado = '<span class="btn btn-secondary" style="pointer-events:none;opacity:.65;cursor:not-allowed;"><i class="fas fa-lock"></i> Resultado ' . htmlspecialchars(ucfirst($resultadoEstado)) . '</span>';
                }
            }

            echo '<tr>';
            echo '<td><strong>' . $examenNombre . '</strong></td>';
            echo '<td>' . $tipoMuestra . '</td>';
            echo '<td>' . $origenMuestra . '</td>';
            echo '<td>' . $fechaReco . '</td>';
            echo '<td><span class="role_badge">' . $estadoSub . '</span></td>';
            echo '<td>' . $observacionSub . '</td>';
            echo '<td>' . $accionResultado . '</td>';
            echo '</tr>';
        }
    }

    echo '</tbody>';
    echo '</table>';
    echo '</div>';
    echo '</div>';

    echo '<div class="form-actions">
            <button onclick="window.print();" class="btn btn-primary"><i class="fas fa-print"></i> Imprimir Comprobante</button>
            <a href="?page=dashboard&section=muestras&action=edit&id='.$m['id'].'" class="btn btn-edit"><i class="fas fa-edit"></i> Editar</a>
          </div>';
    echo '</div>'; 
    echo '</div>'; 
}

/* ===========================
   EDIT MUESTRA (form) 
   =========================== */
function editMuestra($conexion, $id) {
    // 1. Obtener los datos del paciente y la muestra
    $sql = "SELECT m.*, p.cedula, p.nombre AS p_nombre, p.apellido AS p_apellido 
            FROM muestras m
            INNER JOIN pacientes p ON m.paciente_id = p.id
            WHERE m.id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $muestra = $stmt->get_result()->fetch_assoc();

    if (!$muestra) {
        echo "<div class='alert alert-danger'>Muestra no encontrada.</div>";
        return;
    }

    // 2. Obtener exámenes vinculados
    $detalles_actuales = [];
    $sql_det = "SELECT me.*, e.nombre AS examen_nombre 
                FROM muestra_examenes me
                INNER JOIN examenes e ON me.examen_id = e.id
                WHERE me.muestra_id = ?";
    $st_det = $conexion->prepare($sql_det);
    $st_det->bind_param("i", $id);
    $st_det->execute();
    $res_det = $st_det->get_result();
    while ($row = $res_det->fetch_assoc()) {
        $detalles_actuales[] = $row;
    }

    // 3. Carga de datos para el buscador de exámenes
    $categorias_res = $conexion->query("SELECT id, nombre FROM categorias_analisis WHERE activo = 1 ORDER BY nombre");
    $examenes_por_categoria = [];
    $res_ex = $conexion->query("SELECT id, nombre, categoria_id FROM examenes WHERE activo = 1 ORDER BY nombre");
    while ($row = $res_ex->fetch_assoc()) {
        $examenes_por_categoria[$row['categoria_id']][] = $row;
    }
    ?>

    <div class="form-container">
        <div class="form-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h2><i class="fas fa-edit"></i> Editar Muestra: <?= htmlspecialchars($muestra['codigo']) ?></h2>
            <a href="?page=dashboard&section=muestras" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

        <form method="POST" action="?page=dashboard&section=muestras&action=update">
            <input type="hidden" name="id" value="<?= intval($id) ?>">

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
                <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <h3 style="margin-bottom:15px;"><i class="fas fa-user"></i> Datos del Paciente</h3>
                    <div class="form-group-usuarios">
                        <label>Nombre Completo</label>
                        <input type="text" readonly value="<?= htmlspecialchars($muestra['p_nombre'].' '.$muestra['p_apellido']) ?>" class="form-control" style="background:#edf2f7; border: 1px solid #cbd5e0;">
                    </div>
                    <div class="form-group-usuarios" style="margin-top:10px;">
                        <label>Cédula / Identificación</label>
                        <input type="text" readonly value="<?= htmlspecialchars($muestra['cedula']) ?>" class="form-control" style="background:#edf2f7; border: 1px solid #cbd5e0;">
                    </div>
                </div>

                <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <h3 style="margin-bottom:15px;"><i class="fas fa-plus-circle"></i> Añadir Análisis</h3>
                    <div class="form-group-usuarios">
                        <label>Categoría</label>
                        <select id="categoria_id" class="form-control" onchange="filtrarExamenes(this.value)">
                            <option value="">-- Seleccionar Categoría --</option>
                            <?php while ($cat = $categorias_res->fetch_assoc()): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group-usuarios" style="margin-top:10px;">
                        <label>Exámenes Disponibles</label>
                        <select id="examen_selector" class="form-control" multiple style="min-height:80px;"></select>
                        <button type="button" onclick="agregarExamenesManual()" class="btn btn-sm btn-primary" style="margin-top:8px; width:100%;">
                            <i class="fas fa-plus"></i> Cargar a la Tabla
                        </button>
                    </div>
                </div>
            </div>

            <div style="margin-top:25px; background:#fff; padding:20px; border-radius:10px; border:1px solid #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                <table class="table" style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background:#edf2f7; border-bottom: 2px solid #cbd5e0;">
                            <th style="padding:12px; text-align:left;">Examen</th>
                            <th style="padding:12px; text-align:left;">Tipo de Muestra</th>
                            <th style="padding:12px; text-align:left;">Origen</th>
                            <th style="padding:12px; text-align:left;">Recolección</th>
                            <th style="padding:12px; text-align:left;">Observación</th>
                            <th style="padding:12px; text-align:left; color: #2b6cb0;">Estado Individual</th>
                            <th width="50px"></th>
                        </tr>
                    </thead>
                    <tbody id="tbodyAnalisis">
                        <?php foreach ($detalles_actuales as $det): ?>
                            <tr id="fila-<?= $det['examen_id'] ?>" style="border-bottom: 1px solid #edf2f7;">
                                <td style="padding:10px;">
                                    <strong><?= htmlspecialchars($det['examen_nombre']) ?></strong>
                                    <input type="hidden" name="examen_id[]" value="<?= $det['examen_id'] ?>">
                                    <input type="hidden" name="muestra_examen_id[]" value="<?= intval($det['id']) ?>">
                                </td>
                                <td style="padding:10px;">
                                    <select name="tipo_muestra[]" class="form-control" required>
                                        <?php 
                                        $tipos = ["Sangre total", "Suero", "Plasma", "Orinas", "Heces", "Hisopado"];
                                        foreach($tipos as $t) {
                                            $sel = ($det['tipo_muestra'] == $t) ? 'selected' : '';
                                            echo "<option value='$t' $sel>$t</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td style="padding:10px;">
                                    <select name="origen_muestra[]" class="form-control">
                                        <option value="laboratorio" <?= $det['origen_muestra'] == 'laboratorio' ? 'selected' : '' ?>>Laboratorio</option>
                                        <option value="domicilio" <?= $det['origen_muestra'] == 'domicilio' ? 'selected' : '' ?>>Domicilio</option>
                                    </select>
                                </td>
                                <td style="padding:10px;">
                                    <input type="datetime-local" 
                                           name="fecha_recoleccion[]" 
                                           class="form-control" 
                                           value="<?= !empty($det['fecha_recoleccion']) ? date('Y-m-d\TH:i', strtotime($det['fecha_recoleccion'])) : date('Y-m-d\TH:i') ?>" 
                                           readonly 
                                           style="background:#edf2f7;">
                                    <input type="hidden" name="fecha_recoleccion_original[]" value="<?= !empty($det['fecha_recoleccion']) ? date('Y-m-d\TH:i', strtotime($det['fecha_recoleccion'])) : date('Y-m-d\TH:i') ?>">
                                </td>
                                <td style="padding:10px;"><input type="text" name="observacion[]" class="form-control" value="<?= htmlspecialchars($det['observacion'] ?? '') ?>"></td>
                                <td style="padding:10px;">
                                    <select name="estado_examen[]" class="form-control" style="font-weight:bold;">
                                        <?php 
                                        $estados = ['pendiente', 'procesado', 'rechazada'];
                                        foreach($estados as $est) {
                                            $sel = ($det['estado'] == $est) ? 'selected' : '';
                                            echo "<option value='$est' $sel>" . ucfirst($est) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                                <td style="padding:10px; text-align:center;">
                                    <button type="button" class="btn btn-danger btn-sm" onclick="removerFila('<?= $det['examen_id'] ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div style="margin-top:30px; text-align:right;">
                <button type="submit" class="btn btn-success btn-lg" style="padding: 12px 30px;">
                    <i class="fas fa-save"></i> GUARDAR CAMBIOS
                </button>
            </div>
        </form>
    </div>

    <script>
    (function() {
        const examenesPorCategoria = <?= json_encode($examenes_por_categoria) ?: '{}' ?>;
        const seleccionados = new Set();
        
        window.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('input[name="examen_id[]"]').forEach(input => {
                seleccionados.add(input.value.toString());
            });
        });

        window.filtrarExamenes = function(catId) {
            const sel = document.getElementById('examen_selector');
            sel.innerHTML = '';
            if (catId && examenesPorCategoria[catId]) {
                examenesPorCategoria[catId].forEach(ex => {
                    const opt = document.createElement('option');
                    opt.value = ex.id;
                    opt.text = ex.nombre;
                    sel.appendChild(opt);
                });
            }
        };

        window.agregarExamenesManual = function() {
            const sel = document.getElementById('examen_selector');
            const tbody = document.getElementById('tbodyAnalisis');

            Array.from(sel.selectedOptions).forEach(opt => {
                const id = opt.value.toString();
                if (seleccionados.has(id)) return;

                const row = document.createElement('tr');
                const now = new Date();
                const yyyy = now.getFullYear();
                const mm = String(now.getMonth() + 1).padStart(2, '0');
                const dd = String(now.getDate()).padStart(2, '0');
                const hh = String(now.getHours()).padStart(2, '0');
                const mi = String(now.getMinutes()).padStart(2, '0');
                const fechaRecoleccion = `${yyyy}-${mm}-${dd}T${hh}:${mi}`;
                row.id = `fila-${id}`;
                row.style.borderBottom = "1px solid #edf2f7";
                row.innerHTML = `
                    <td style="padding:10px;"><strong>${opt.text}</strong><input type="hidden" name="examen_id[]" value="${id}"><input type="hidden" name="muestra_examen_id[]" value=""></td>
                    <td style="padding:10px;">
                        <select name="tipo_muestra[]" class="form-control" required>
                            <option value="Suero" selected>Suero</option>
                            <option value="Sangre total">Sangre total</option>
                            <option value="Plasma">Plasma</option>
                            <option value="Orinas">Orinas</option>
                            <option value="Heces">Heces</option>
                            <option value="Hisopado">Hisopado</option>
                        </select>
                    </td>
                    <td style="padding:10px;">
                        <select name="origen_muestra[]" class="form-control">
                            <option value="laboratorio" selected>Laboratorio</option>
                            <option value="domicilio">Domicilio</option>
                        </select>
                    </td>
                    <td style="padding:10px;">
                        <input type="datetime-local" 
                               name="fecha_recoleccion[]" 
                               class="form-control" 
                               value="${fechaRecoleccion}" 
                               readonly 
                               style="background:#edf2f7;">
                        <input type="hidden" name="fecha_recoleccion_original[]" value="${fechaRecoleccion}">
                    </td>
                    <td style="padding:10px;"><input type="text" name="observacion[]" class="form-control" placeholder="..."></td>
                    <td style="padding:10px;">
                        <select name="estado_examen[]" class="form-control" style="font-weight:bold;">
                            <option value="pendiente" selected>Pendiente</option>
                            <option value="procesado">Procesado</option>
                            <option value="rechazada">Rechazada</option>
                            <option value="validado">Validado</option>
                            <option value="entregada">Entregada</option>
                        </select>
                    </td>
                    <td style="padding:10px; text-align:center;"><button type="button" class="btn btn-danger btn-sm" onclick="removerFila('${id}')"><i class="fas fa-trash"></i></button></td>
                `;
                tbody.appendChild(row);
                seleccionados.add(id);
            });
        };

        window.removerFila = function(id) {
            const fila = document.getElementById(`fila-${id}`);
            if (fila) {
                fila.remove();
                seleccionados.delete(id.toString());
            }
        };
    })();
    </script>
    <?php
}

/* ===========================
   UPDATE MUESTRA (procesa action=update)
   =========================== */
function updateMuestra($conexion) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // 1. Validar ID
        $muestra_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($muestra_id <= 0) {
            die("Error crítico: ID de muestra no válido.");
        }

        $examenes_ids = $_POST['examen_id'] ?? [];
        $muestras_examenes_ids = $_POST['muestra_examen_id'] ?? [];
        $tipos = $_POST['tipo_muestra'] ?? [];
        $origenes = $_POST['origen_muestra'] ?? [];
        $observaciones = $_POST['observacion'] ?? [];
        $fechas_recoleccion = $_POST['fecha_recoleccion_original'] ?? $_POST['fecha_recoleccion'] ?? [];
        $estados_individuales = $_POST['estado_examen'] ?? [];

        $conexion->begin_transaction();

        try {
            $existentes = [];
            $stmtExist = $conexion->prepare("SELECT id FROM muestra_examenes WHERE muestra_id = ?");
            $stmtExist->bind_param("i", $muestra_id);
            $stmtExist->execute();
            $resExist = $stmtExist->get_result();
            while ($rowExist = $resExist->fetch_assoc()) {
                $existentes[intval($rowExist['id'])] = true;
            }

            $total_ex = count($examenes_ids);
            $listos = 0;
            $hay_procesando = false;
            $idsConservados = [];

            if ($total_ex > 0) {
                $sql_ins = "INSERT INTO muestra_examenes (muestra_id, examen_id, tipo_muestra, origen_muestra, fecha_recoleccion, observacion, estado) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt_ins = $conexion->prepare($sql_ins);
                $sql_upd = "UPDATE muestra_examenes
                            SET examen_id = ?, tipo_muestra = ?, origen_muestra = ?, fecha_recoleccion = ?, observacion = ?, estado = ?
                            WHERE id = ? AND muestra_id = ?";
                $stmt_upd = $conexion->prepare($sql_upd);

                foreach ($examenes_ids as $index => $ex_id) {
                    $id_ex = intval($ex_id);
                    $muestra_examen_id = intval($muestras_examenes_ids[$index] ?? 0);
                    $t_m = $tipos[$index] ?? 'Suero';
                    $o_m = $origenes[$index] ?? 'laboratorio';
                    $f_r = trim($fechas_recoleccion[$index] ?? '');
                    $f_r = str_replace('T', ' ', $f_r);
                    if (strlen($f_r) === 16) {
                        $f_r .= ':00';
                    }
                    if ($f_r === '') {
                        $f_r = date('Y-m-d H:i:s');
                    }
                    $obs = $observaciones[$index] ?? '';
                    $est_ind = $estados_individuales[$index] ?? 'pendiente';

                    // Lógica de conteo para estado global
                    if (in_array($est_ind, ['validado', 'entregada'])) {
                        $listos++;
                    }
                    if ($est_ind === 'procesado') {
                        $hay_procesando = true;
                    }

                    if ($muestra_examen_id > 0 && isset($existentes[$muestra_examen_id])) {
                        $stmt_upd->bind_param("isssssii", $id_ex, $t_m, $o_m, $f_r, $obs, $est_ind, $muestra_examen_id, $muestra_id);
                        if (!$stmt_upd->execute()) {
                            throw new Exception("No se pudo actualizar el examen: " . $conexion->error);
                        }
                        $idsConservados[$muestra_examen_id] = true;
                    } else {
                        $stmt_ins->bind_param("iisssss", $muestra_id, $id_ex, $t_m, $o_m, $f_r, $obs, $est_ind);
                        if (!$stmt_ins->execute()) {
                            throw new Exception("No se pudo insertar el examen: " . $conexion->error);
                        }
                        $idsConservados[intval($stmt_ins->insert_id)] = true;
                    }
                }
            }

            $idsEliminar = array_diff(array_keys($existentes), array_keys($idsConservados));
            if (!empty($idsEliminar)) {
                foreach ($idsEliminar as $idEliminar) {
                    $idEliminar = intval($idEliminar);

                    $stmtTieneResultado = $conexion->prepare("SELECT COUNT(*) AS total FROM resultados WHERE muestra_id = ? AND " . muestrasSqlExtraerMuestraExamenId('observaciones') . " = ?");
                    $stmtTieneResultado->bind_param("ii", $muestra_id, $idEliminar);
                    $stmtTieneResultado->execute();
                    $totalResultados = intval(($stmtTieneResultado->get_result()->fetch_assoc()['total'] ?? 0));

                    if ($totalResultados > 0) {
                        throw new Exception('No se puede eliminar una sub-muestra que ya tiene resultados asociados.');
                    }

                    $stmtDelConsumo = $conexion->prepare("DELETE FROM examen_inventario_consumo WHERE muestra_examen_id = ?");
                    if ($stmtDelConsumo) {
                        $stmtDelConsumo->bind_param("i", $idEliminar);
                        $stmtDelConsumo->execute();
                    }

                    $stmtDelSub = $conexion->prepare("DELETE FROM muestra_examenes WHERE id = ? AND muestra_id = ?");
                    $stmtDelSub->bind_param("ii", $idEliminar, $muestra_id);
                    if (!$stmtDelSub->execute()) {
                        throw new Exception('No se pudo eliminar una sub-muestra removida.');
                    }
                }
            }

            // B. Calcular estado global de la muestra
            $nuevo_estado_global = 'pendiente';
            if ($total_ex > 0) {
                if ($listos === $total_ex) {
                    $nuevo_estado_global = 'completada';
                } elseif ($listos > 0 || $hay_procesando) {
                    $nuevo_estado_global = 'recolectada';
                }
            }

            if (dbColumnExists($conexion, 'muestras', 'estado')) {
                $stmt_m = $conexion->prepare("UPDATE muestras SET estado = ?, updated_at = NOW() WHERE id = ?");
                $stmt_m->bind_param("si", $nuevo_estado_global, $muestra_id);
                $stmt_m->execute();
            } elseif (dbColumnExists($conexion, 'muestras', 'estatus')) {
                $stmt_m = $conexion->prepare("UPDATE muestras SET estatus = ?, updated_at = NOW() WHERE id = ?");
                $stmt_m->bind_param("si", $nuevo_estado_global, $muestra_id);
                $stmt_m->execute();
            } elseif (dbColumnExists($conexion, 'muestras', 'status')) {
                $stmt_m = $conexion->prepare("UPDATE muestras SET status = ?, updated_at = NOW() WHERE id = ?");
                $stmt_m->bind_param("si", $nuevo_estado_global, $muestra_id);
                $stmt_m->execute();
            } else {
                $stmt_m = $conexion->prepare("UPDATE muestras SET updated_at = NOW() WHERE id = ?");
                $stmt_m->bind_param("i", $muestra_id);
                $stmt_m->execute();
            }

            $conexion->commit();
            // REGISTRAR EN AUDITORÍA - MUESTRA EDITADA
            $usuario_id = $_SESSION['user_id'] ?? ($_SESSION['id'] ?? 1);
            $nombre_usuario = 'Sistema';
            if ($usuario_id) {
                $uq = $conexion->prepare("SELECT nombre FROM usuarios WHERE id = ?");
                if ($uq) {
                    $uq->bind_param('i', $usuario_id);
                    $uq->execute();
                    $ur = $uq->get_result();
                    if ($ur && $ur->num_rows > 0) $nombre_usuario = $ur->fetch_assoc()['nombre'];
                }
            }

            $nombre_paciente = '';
            $codigo_muestra = '';
            $pq = $conexion->prepare("SELECT p.nombre, p.apellido, m.codigo FROM muestras m INNER JOIN pacientes p ON m.paciente_id = p.id WHERE m.id = ?");
            if ($pq) {
                $pq->bind_param('i', $muestra_id);
                $pq->execute();
                $pr = $pq->get_result();
                if ($pr && $pr->num_rows > 0) {
                    $r = $pr->fetch_assoc();
                    $nombre_paciente = trim(($r['nombre'] ?? '') . ' ' . ($r['apellido'] ?? ''));
                    $codigo_muestra = trim((string) ($r['codigo'] ?? ''));
                }
            }

            $descripcion_auditoria = "Muestra editada - Paciente: " . ($nombre_paciente ?: $muestra_id) . " | Código: " . ($codigo_muestra !== '' ? $codigo_muestra : 'N/D');
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
            $audit_sql = "INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'muestras', 'actualizar', 'muestra', ?, ?, 0, 'actualizada', ?)";
            $audit_stmt = $conexion->prepare($audit_sql);
            if ($audit_stmt) {
                $audit_stmt->bind_param('isiss', $usuario_id, $nombre_usuario, $muestra_id, $descripcion_auditoria, $ip_address);
                $audit_stmt->execute();
            }

            // Asegúrate de que session_start() esté al inicio de tu index.php
            $_SESSION['muestra_flash'] = [
                'icon' => 'success', 
                'title' => 'Actualizado', 
                'text' => 'La muestra se guardó correctamente.'
            ];

        } catch (Exception $e) {
            $conexion->rollback();
            $_SESSION['muestra_flash'] = [
                'icon' => 'error', 
                'title' => 'Error', 
                'text' => $e->getMessage()
            ];
        }

        // Redirigir asegurando que no haya salida previa
        muestrasRedirect('?page=dashboard&section=muestras&action=list');
    }
}

/* ===========================
   DELETE MUESTRA
   =========================== */
function deleteMuestra($conexion, $id) {
    // Obtener datos antes de eliminar para auditoría
    $nombre_usuario = 'Sistema';
    $usuario_id = $_SESSION['user_id'] ?? ($_SESSION['id'] ?? 1);
    if ($usuario_id) {
        $uq = $conexion->prepare("SELECT nombre FROM usuarios WHERE id = ?");
        if ($uq) {
            $uq->bind_param('i', $usuario_id);
            $uq->execute();
            $ur = $uq->get_result();
            if ($ur && $ur->num_rows > 0) $nombre_usuario = $ur->fetch_assoc()['nombre'];
        }
    }

    $nombre_paciente = '';
    $codigo_muestra = '';
    $pq = $conexion->prepare("SELECT p.nombre, p.apellido, m.codigo FROM muestras m LEFT JOIN pacientes p ON m.paciente_id = p.id WHERE m.id = ?");
    if ($pq) {
        $pq->bind_param('i', $id);
        $pq->execute();
        $pr = $pq->get_result();
        if ($pr && $pr->num_rows > 0) {
            $r = $pr->fetch_assoc();
            $nombre_paciente = trim(($r['nombre'] ?? '') . ' ' . ($r['apellido'] ?? ''));
            $codigo_muestra = trim((string) ($r['codigo'] ?? ''));
        }
    }

    try {
        $conexion->begin_transaction();

        $stmt_resultados = $conexion->prepare("DELETE FROM resultados WHERE muestra_id = ?");
        if (!$stmt_resultados) {
            throw new Exception('No se pudo preparar la eliminación de resultados asociados.');
        }
        $stmt_resultados->bind_param("i", $id);
        if (!$stmt_resultados->execute()) {
            throw new Exception('No se pudieron eliminar los resultados asociados a la muestra.');
        }
        $resultados_eliminados = $stmt_resultados->affected_rows;

        $st = $conexion->prepare("DELETE FROM muestras WHERE id = ?");
        if (!$st) {
            throw new Exception('No se pudo preparar la eliminación de la muestra.');
        }
        $st->bind_param("i", $id);
        if (!$st->execute()) {
            throw new Exception('No se pudo eliminar la muestra.');
        }
        if ($st->affected_rows <= 0) {
            throw new Exception('La muestra no existe o ya fue eliminada.');
        }

        // Registrar auditoría
        $descripcion = "Muestra eliminada - Paciente: " . ($nombre_paciente ?: $id) . " | Código: " . ($codigo_muestra !== '' ? $codigo_muestra : 'N/D');
        if ($resultados_eliminados > 0) {
            $descripcion .= " | Resultados eliminados: " . $resultados_eliminados;
        }
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        $audit_sql = "INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'muestras', 'eliminar', 'muestra', ?, ?, 0, 'eliminada', ?)";
        $audit_stmt = $conexion->prepare($audit_sql);
        if ($audit_stmt) {
            $audit_stmt->bind_param('isiss', $usuario_id, $nombre_usuario, $id, $descripcion, $ip_address);
            $audit_stmt->execute();
        }

        $conexion->commit();
        $_SESSION['muestra_flash'] = [
            'icon' => 'success',
            'title' => 'Muestra eliminada',
            'text' => $resultados_eliminados > 0
                ? 'La muestra y sus resultados asociados fueron eliminados correctamente.'
                : 'La muestra fue eliminada correctamente.',
            'redirect' => '?page=dashboard&section=muestras'
        ];
    } catch (Throwable $e) {
        $conexion->rollback();
        $_SESSION['muestra_flash'] = [
            'icon' => 'error',
            'title' => 'Error',
            'text' => $e->getMessage(),
            'redirect' => '?page=dashboard&section=muestras'
        ];
    }
    muestrasRedirect('?page=dashboard&section=muestras');
}

// Alias para compatibilidad si tu dashboard usa otros nombres
if (!function_exists('editMuestraForm')) {
    function editMuestraForm($conexion, $id) { return editMuestra($conexion, $id); }
}
?>