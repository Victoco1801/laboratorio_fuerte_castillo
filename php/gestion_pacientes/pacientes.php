<?php
require_once 'includes/database.php';
require_once 'includes/auth.php';

function pacientesAuditUserInfo($conexion) {
    $usuario_id = intval($_SESSION['user_id'] ?? ($_SESSION['id'] ?? 0));
    $nombre_usuario = 'Sistema';

    if ($usuario_id > 0) {
        $st = $conexion->prepare("SELECT nombre FROM usuarios WHERE id = ? LIMIT 1");
        if ($st) {
            $st->bind_param('i', $usuario_id);
            $st->execute();
            $rs = $st->get_result();
            if ($rs && $rs->num_rows > 0) {
                $nombre_usuario = (string)$rs->fetch_assoc()['nombre'];
            }
            $st->close();
        }
    }

    return [$usuario_id, $nombre_usuario];
}

function pacientesRegistrarAuditoria($conexion, $accion, $entidadId, $descripcion, $estado = 'activo', $cantidad = 0) {
    [$usuario_id, $nombre_usuario] = pacientesAuditUserInfo($conexion);
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;

    $sql = "INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'pacientes', ?, 'paciente', ?, ?, ?, ?, ?)";
    $st = $conexion->prepare($sql);
    if ($st) {
        $st->bind_param('issisdss', $usuario_id, $nombre_usuario, $accion, $entidadId, $descripcion, $cantidad, $estado, $ip_address);
        $st->execute();
        $st->close();
    }
}

/* ============================================================
   LISTAR PACIENTES (NO TOCAR)
   ============================================================ */
function listPacientes($conexion) {

    $busqueda = $_GET['busqueda'] ?? '';
    $resultado = $conexion->query("SELECT * FROM pacientes ORDER BY cedula");
    $pacientes_js = [];

    echo '<div class="users-container">';
    echo '<div class="page-header">';
    echo '<h2><i class="fas fa-user-injured"></i> Gestión de Pacientes</h2>';
    echo '<a href="?page=dashboard&section=pacientes&action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Agregar Paciente</a>';
    echo '</div>';
    echo '<p class="user-tip">Consulta pacientes por cédula, nombre o apellido.</p><br>';

    echo '<div id="form-buscador-pacientes" class="filter-toolbar" style="background:#fff;padding:16px;border-radius:12px;margin-bottom:16px;border:1px solid #edf2f7;">';
    echo '<div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;">';

    echo '<div style="min-width:340px;flex:1">';
    echo '<label for="buscador_paciente" style="display:block;margin-bottom:6px;font-weight:700;">BUSCADOR</label>';
    echo '<input type="text" name="busqueda" id="buscador_paciente" placeholder="Buscar por cédula, nombre o apellido..." autocomplete="off" value="'.htmlspecialchars($busqueda).'" style="width:100%;height:42px;border-radius:8px;border:2px solid #e2e8f0;padding:0 12px;">';
    echo '</div>';

    echo '<div style="margin-top:24px;">';
    echo '<button type="button" id="limpiar_filtros_paciente" class="btn btn-secondary" style="height:42px;display:inline-flex;align-items:center;">Limpiar</button>';
    echo '</div>';

    echo '</div>';
    echo '</div>';


    echo '<div class="table-responsive">';
    echo '<table class="users-table">';
    echo '<thead>
            <tr>
                <th>Cédula</th>
                <th>Nombre</th>
                <th>Apellido</th>
                <th>Género</th>
                <th>Edad</th>
                <th>Teléfono</th>
                <th>Email</th>
                <th>Acciones</th>
            </tr>
          </thead><tbody id="tbodyPacientes">';

    if ($resultado && $resultado->num_rows > 0) {
        while ($p = $resultado->fetch_assoc()) {
            $inicial_genero = !empty($p['genero']) ? $p['genero'][0] : '-'; // Toma la letra en la posición 0
            $letra = "?";
            switch ($p['tipo_persona']) {
                case "Venezolano": $letra = "V"; break;
                case "Extranjero": $letra = "E"; break;
                case "Jurídico":   $letra = "J"; break;
                case "Pasaporte":  $letra = "P"; break;
                case "Menor sin cédula": $letra = "M"; break;
            }

            $cedula_final = $letra . " - " . $p['cedula'];

            $pacientes_js[] = [
                'id' => (int)$p['id'],
                'cedula_raw' => (string)$p['cedula'],
                'cedula_final' => (string)$cedula_final,
                'nombre' => (string)($p['nombre'] ?? ''),
                'apellido' => (string)($p['apellido'] ?? ''),
                'genero_inicial' => (string)$inicial_genero,
                'edad' => ($p['edad'] !== null && $p['edad'] !== '') ? (string)$p['edad'] : 'N/D',
                'telefono' => (string)($p['telefono'] ?? ''),
                'email' => (string)($p['email'] ?? '')
            ];

            echo "<tr>
                    <td>$cedula_final</td>
                    <td>".htmlspecialchars($p['nombre'])."</td>
                    <td>".htmlspecialchars($p['apellido'])."</td>
                    <td>$inicial_genero</td>
                    <td>".($p['edad'] ?: 'N/D')."</td>
                    <td>".htmlspecialchars($p['telefono'])."</td>
                    <td>".htmlspecialchars($p['email'])."</td>

                    <td class='actions'>
                        <a href='?page=dashboard&section=pacientes&action=view&id={$p['id']}'
                           class='btn-action btn-view'><i class='fas fa-eye'></i></a>

                        <a href='?page=dashboard&section=pacientes&action=edit&id={$p['id']}'
                           class='btn-action btn-edit'><i class='fas fa-edit'></i></a>

                    </td>
                  </tr>";
        }
    } else {
        echo '<tr><td colspan="7" class="no-data">No se encontraron pacientes.</td></tr>';
    }

    echo '</tbody></table>';
    echo '</div>';
    echo '<div id="paginacion-pacientes" class="pagination-container" style="display:flex;justify-content:center;margin:20px 0;"></div>';
    echo '</div>';

    $pacientes_json = json_encode($pacientes_js, JSON_UNESCAPED_UNICODE);

    $GLOBALS['globalJS'] .= "
        (function() {
            const PACIENTES = " . $pacientes_json . ";
            const porPagina = 5;
            let paginaActual = 1;

            const formBuscador = document.getElementById('form-buscador-pacientes');
            const inputBusqueda = document.getElementById('buscador_paciente');
            const btnLimpiar = document.getElementById('limpiar_filtros_paciente');
            const tbody = document.getElementById('tbodyPacientes');
            const paginacion = document.getElementById('paginacion-pacientes');

            function escaparHtml(texto) {
                return String(texto ?? '').replace(/[&<>]/g, function(m) {
                    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[m];
                });
            }

            function renderPacientes() {
                if (!tbody || !paginacion || !inputBusqueda) return;

                const q = inputBusqueda.value.trim().toLowerCase();
                const filtrados = PACIENTES.filter(function(p) {
                    return (
                        (p.cedula_raw || '').toLowerCase().includes(q) ||
                        (p.nombre || '').toLowerCase().includes(q) ||
                        (p.apellido || '').toLowerCase().includes(q)
                    );
                });

                const totalPaginas = Math.max(1, Math.ceil(filtrados.length / porPagina));
                if (paginaActual > totalPaginas) paginaActual = totalPaginas;
                if (paginaActual < 1) paginaActual = 1;

                const inicio = (paginaActual - 1) * porPagina;
                const pagina = filtrados.slice(inicio, inicio + porPagina);

                if (pagina.length === 0) {
                    tbody.innerHTML = '<tr><td colspan=\"8\" class=\"no-data\">No se encontraron pacientes.</td></tr>';
                } else {
                    tbody.innerHTML = pagina.map(function(p) {
                        const telefono = p.telefono ? escaparHtml(p.telefono) : 'N/D';
                        const email = p.email ? escaparHtml(p.email) : 'N/D';
                        return '<tr>' +
                            '<td>' + escaparHtml(p.cedula_final) + '</td>' +
                            '<td>' + escaparHtml(p.nombre) + '</td>' +
                            '<td>' + escaparHtml(p.apellido) + '</td>' +
                            '<td>' + escaparHtml(p.genero_inicial || '-') + '</td>' +
                            '<td>' + escaparHtml(p.edad || 'N/D') + '</td>' +
                            '<td>' + telefono + '</td>' +
                            '<td>' + email + '</td>' +
                            '<td class=\"actions\">' +
                                '<a href=\"?page=dashboard&section=pacientes&action=view&id=' + p.id + '\" class=\"btn-action btn-view\"><i class=\"fas fa-eye\"></i></a>' +
                                '<a href=\"?page=dashboard&section=pacientes&action=edit&id=' + p.id + '\" class=\"btn-action btn-edit\"><i class=\"fas fa-edit\"></i></a>' +
                            '</td>' +
                        '</tr>';
                    }).join('');
                }

                let htmlPag = '<nav class=\"pagination-nav\">';
                if (paginaActual > 1) {
                    htmlPag += '<button type=\"button\" class=\"pagination-btn\" data-pag=\"' + (paginaActual - 1) + '\">&laquo; Anterior</button>';
                } else {
                    htmlPag += '<span class=\"pagination-btn disabled\">&laquo; Anterior</span>';
                }

                const rango = 2;
                const ini = Math.max(1, paginaActual - rango);
                const fin = Math.min(totalPaginas, paginaActual + rango);
                for (let i = ini; i <= fin; i++) {
                    if (i === paginaActual) {
                        htmlPag += '<span class=\"pagination-btn current\">' + i + '</span>';
                    } else {
                        htmlPag += '<button type=\"button\" class=\"pagination-btn\" data-pag=\"' + i + '\">' + i + '</button>';
                    }
                }

                if (paginaActual < totalPaginas) {
                    htmlPag += '<button type=\"button\" class=\"pagination-btn\" data-pag=\"' + (paginaActual + 1) + '\">Siguiente &raquo;</button>';
                } else {
                    htmlPag += '<span class=\"pagination-btn disabled\">Siguiente &raquo;</span>';
                }
                htmlPag += '</nav>';

                paginacion.innerHTML = htmlPag;
                paginacion.querySelectorAll('button[data-pag]').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        paginaActual = parseInt(this.dataset.pag, 10);
                        renderPacientes();
                    });
                });
            }

            if (formBuscador) {
                formBuscador.addEventListener('submit', function(e) {
                    e.preventDefault();
                    paginaActual = 1;
                    renderPacientes();
                });
            }
            if (inputBusqueda) {
                inputBusqueda.addEventListener('input', function() {
                    paginaActual = 1;
                    renderPacientes();
                });
            }
            if (btnLimpiar) {
                btnLimpiar.addEventListener('click', function() {
                    if (inputBusqueda) inputBusqueda.value = '';
                    paginaActual = 1;
                    renderPacientes();
                });
            }

            renderPacientes();
        })();

        document.querySelectorAll('.deletePacienteBtn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                let id = this.dataset.id;

                Swal.fire({
                    title: '¿Eliminar paciente?',
                    text: 'Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                }).then(result => {
                    if (result.isConfirmed) {
                        window.location.href = '?page=dashboard&section=pacientes&action=delete&id=' + id;
                    }
                });
            });
        });
    ";
}

/* ============================================================
   VALIDACIÓN DE FECHA
   ============================================================ */
function validar_fecha($fecha) {
    if (!$fecha) return false;

    $hoy = date("Y-m-d");

    // formato válido YYYY-MM-DD
    if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $fecha)) {
        return false;
    }

    // No permitir fechas futuras
    if ($fecha > $hoy) {
        return false;
    }

    return true;
}

function cedulaExiste($conexion, $cedula, $exceptoId = null) {
    if ($exceptoId === null) {
        $stmt = $conexion->prepare("SELECT id FROM pacientes WHERE cedula = ? LIMIT 1");
        $stmt->bind_param("s", $cedula);
    } else {
        $stmt = $conexion->prepare("SELECT id FROM pacientes WHERE cedula = ? AND id <> ? LIMIT 1");
        $stmt->bind_param("si", $cedula, $exceptoId);
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $existe = $res && $res->num_rows > 0;
    $stmt->close();

    return $existe;
}

function pacientesTieneColumna($conexion, $nombreColumna) {
    static $cacheColumnas = [];

    if (array_key_exists($nombreColumna, $cacheColumnas)) {
        return $cacheColumnas[$nombreColumna];
    }

    $dbName = '';
    if ($resDb = $conexion->query("SELECT DATABASE() AS db_name")) {
        $rowDb = $resDb->fetch_assoc();
        $dbName = (string)($rowDb['db_name'] ?? '');
        $resDb->close();
    }

    if ($dbName === '') {
        $cacheColumnas[$nombreColumna] = false;
        return false;
    }

    $sql = "SELECT 1
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = ?
              AND TABLE_NAME = 'pacientes'
              AND COLUMN_NAME = ?
            LIMIT 1";
    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        $cacheColumnas[$nombreColumna] = false;
        return false;
    }

    $stmt->bind_param("ss", $dbName, $nombreColumna);
    $stmt->execute();
    $res = $stmt->get_result();
    $existe = $res && $res->num_rows > 0;
    $stmt->close();

    $cacheColumnas[$nombreColumna] = $existe;
    return $existe;
}

function existeRepresentanteRegistrado($conexion, $cedulaRepresentante, $exceptoId = null) {
    if ($exceptoId === null) {
        $stmt = $conexion->prepare("SELECT id FROM pacientes WHERE cedula = ? AND tipo_persona <> 'Menor sin cédula' LIMIT 1");
        $stmt->bind_param("s", $cedulaRepresentante);
    } else {
        $stmt = $conexion->prepare("SELECT id FROM pacientes WHERE cedula = ? AND id <> ? AND tipo_persona <> 'Menor sin cédula' LIMIT 1");
        $stmt->bind_param("si", $cedulaRepresentante, $exceptoId);
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $existe = $res && $res->num_rows > 0;
    $stmt->close();

    return $existe;
}

function generarCedulaMenor($conexion, $cedulaRepresentante, $exceptoId = null, $cedulaActual = null) {
    if ($cedulaActual !== null) {
        $patronActual = '/^' . preg_quote($cedulaRepresentante, '/') . '\\d+$/';
        if (preg_match($patronActual, $cedulaActual)) {
            return $cedulaActual;
        }
    }

    $stmt = $conexion->prepare("SELECT cedula FROM pacientes WHERE tipo_persona = 'Menor sin cédula' AND cedula LIKE CONCAT(?, '%')");
    $stmt->bind_param("s", $cedulaRepresentante);
    $stmt->execute();
    $res = $stmt->get_result();

    $maxSecuencia = 0;
    while ($fila = $res->fetch_assoc()) {
        $cedulaMenor = (string)$fila['cedula'];
        if (strpos($cedulaMenor, $cedulaRepresentante) !== 0) {
            continue;
        }

        $sufijo = substr($cedulaMenor, strlen($cedulaRepresentante));
        if ($sufijo === '' || !ctype_digit($sufijo)) {
            continue;
        }

        $valorSufijo = (int)$sufijo;
        if ($valorSufijo > $maxSecuencia) {
            $maxSecuencia = $valorSufijo;
        }
    }
    $stmt->close();

    $secuencia = $maxSecuencia + 1;
    $cedulaGenerada = $cedulaRepresentante . $secuencia;

    while (cedulaExiste($conexion, $cedulaGenerada, $exceptoId)) {
        $secuencia++;
        $cedulaGenerada = $cedulaRepresentante . $secuencia;
    }

    return $cedulaGenerada;
}

/* ============================================================
   AGREGAR PACIENTE
   ============================================================ */
function addPaciente($conexion) {

    $representantes_map = [];
    $rsRepresentantes = $conexion->query("SELECT cedula, nombre, apellido FROM pacientes WHERE tipo_persona <> 'Menor sin cédula'");
    if ($rsRepresentantes) {
        while ($rep = $rsRepresentantes->fetch_assoc()) {
            $ced = (string)($rep['cedula'] ?? '');
            if ($ced === '') {
                continue;
            }
            $representantes_map[$ced] = trim((string)($rep['nombre'] ?? '') . ' ' . (string)($rep['apellido'] ?? ''));
        }
    }
    $representantes_json = json_encode($representantes_map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($representantes_json === false) {
        $representantes_json = '{}';
    }

    $GLOBALS['globalJS'] .= "
        const REPRESENTANTES_POR_CEDULA = " . $representantes_json . ";

        if (!window.actualizarSugerenciasCorreo) {
            window.actualizarSugerenciasCorreo = function(input, datalistId) {
                const lista = document.getElementById(datalistId);
                if (!lista) return;

                const dominios = ['gmail.com', 'hotmail.com', 'outlook.com', 'yahoo.com', 'icloud.com'];
                const valor = (input.value || '').trim();
                const arroba = valor.indexOf('@');

                lista.innerHTML = '';

                if (arroba <= 0) return;

                const usuario = valor.slice(0, arroba);
                const dominioParcial = valor.slice(arroba + 1).toLowerCase();

                const sugerencias = dominios.filter(d => d.startsWith(dominioParcial));

                sugerencias.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = usuario + '@' + d;
                    lista.appendChild(opt);
                });
            };
        }

        if (!window.configurarCedulaPorTipoPersona) {
            window.configurarCedulaPorTipoPersona = function(selectId, labelId, inputId, estadoId) {
                const selectTipo = document.getElementById(selectId);
                const labelCedula = document.getElementById(labelId);
                const inputCedula = document.getElementById(inputId);
                const estadoRepresentante = document.getElementById(estadoId);

                if (!selectTipo || !labelCedula || !inputCedula) return;

                const limpiarEstado = function() {
                    if (!estadoRepresentante) return;
                    estadoRepresentante.textContent = '';
                    estadoRepresentante.style.display = 'none';
                };

                const pintarEstado = function(texto, color) {
                    if (!estadoRepresentante) return;
                    estadoRepresentante.textContent = texto;
                    estadoRepresentante.style.color = color;
                    estadoRepresentante.style.display = 'block';
                };

                const actualizarRepresentante = function() {
                    const esMenor = selectTipo.value === 'M';
                    if (!esMenor) {
                        limpiarEstado();
                        return;
                    }

                    const cedulaRep = (inputCedula.value || '').trim();
                    if (!/^\d{7,9}$/.test(cedulaRep)) {
                        pintarEstado('Ingrese una cédula válida de madre/padre (7 a 9 dígitos).', '#6b7280');
                        return;
                    }

                    const nombreRep = REPRESENTANTES_POR_CEDULA[cedulaRep];
                    if (nombreRep) {
                        pintarEstado('Representante: ' + nombreRep, '#0b7a35');
                    } else {
                        pintarEstado('Madre/Padre no registrado.', '#b42318');
                    }
                };

                const aplicar = function() {
                    const esMenor = selectTipo.value === 'M';
                    if (esMenor) {
                        labelCedula.innerHTML = 'Cédula de Madre / Padre <span class=\"required-asterisk\">*</span>';
                        inputCedula.placeholder = 'Ej: 30542925';
                        inputCedula.title = 'Ingrese la cédula de la madre o padre (solo números, 7 a 9 dígitos).';
                        actualizarRepresentante();
                    } else {
                        labelCedula.innerHTML = 'Cédula <span class=\"required-asterisk\">*</span>';
                        inputCedula.placeholder = 'Ej: 12123123';
                        inputCedula.title = 'Solo números. Mínimo 7 y máximo 9 dígitos';
                        limpiarEstado();
                    }
                };

                selectTipo.addEventListener('change', aplicar);
                inputCedula.addEventListener('input', actualizarRepresentante);
                aplicar();
            };
        }

        window.configurarCedulaPorTipoPersona('tipo_persona', 'label_cedula_add', 'cedula_add', 'estado_representante_add');
    ";

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $tipo_letra = $_POST['tipo_persona'];
        $cedula_input = trim($_POST['cedula']);
        $nombre = trim($_POST['nombre']);
        $apellido = trim($_POST['apellido']);
        $genero = $_POST['genero'];
        $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? '';
        $telefono = trim($_POST['telefono']);
        $email = trim($_POST['email']);
        $direccion = trim($_POST['direccion']);

        $mapa_tipos = [
            "V" => "Venezolano",
            "E" => "Extranjero",
            "P" => "Pasaporte",
            "M" => "Menor sin cédula"
        ];

        if (!validarSoloLetras($nombre) || !validarSoloLetras($apellido)) {
            $GLOBALS['globalJS'] .= "
                Swal.fire({
                    icon:'error',
                    title:'Nombre o apellido inválido',
                    text:'Nombre y apellido solo deben contener letras y espacios.'
                });
            ";
            return;
        }

        if (!validarEmailPermitido($email)) {
            $GLOBALS['globalJS'] .= "
                Swal.fire({
                    icon:'error',
                    title:'Correo inválido',
                    text:'Solo se permiten correos con @gmail.com, @hotmail.com, @outlook.com, @yahoo.com o @icloud.com.'
                });
            ";
            goto mostrar_formulario_add;
        }

        if (!isset($mapa_tipos[$tipo_letra])) {
            $GLOBALS['globalJS'] .= "
                Swal.fire({
                    icon:'error',
                    title:'Tipo inválido',
                    text:'Seleccione un tipo de persona válido.'
                });
            ";
            return;
        }

        $tipo_persona = $mapa_tipos[$tipo_letra];

        if (!preg_match('/^\d{7,9}$/', $cedula_input)) {
            $GLOBALS['globalJS'] .= "
                Swal.fire({
                    icon:'error',
                    title:'Cédula inválida',
                    text:'La cédula debe contener solo números (mínimo 7 y máximo 9 dígitos).'
                });
            ";
            goto mostrar_formulario_add;
        }

        $cedula_representante = null;
        if ($tipo_persona === 'Menor sin cédula') {
            if (!existeRepresentanteRegistrado($conexion, $cedula_input)) {
                $GLOBALS['globalJS'] .= "
                    Swal.fire({
                        icon:'warning',
                        title:'Representante no registrado',
                        text:'La madre o el padre no está registrado en pacientes.'
                    });
                ";
                goto mostrar_formulario_add;
            }

            $cedula_representante = $cedula_input;
            $cedula = generarCedulaMenor($conexion, $cedula_input);
        } else {
            $cedula = $cedula_input;
        }

        /* VALIDAR FECHA */
        if (!validar_fecha($fecha_nacimiento)) {
            $GLOBALS['globalJS'] .= "
                Swal.fire({
                    icon:'error',
                    title:'Fecha inválida',
                    text:'La fecha de nacimiento es inválida o futura.'
                });
            ";
        } else {

            // Calcular edad
            $fn = new DateTime($fecha_nacimiento);
            $hoy = new DateTime();
            $edad = $hoy->diff($fn)->y;

            $usuario_id = $_SESSION['user_id'] ?? ($_SESSION['id'] ?? null);
            if ($usuario_id === null) {
                $GLOBALS['globalJS'] .= "
                    Swal.fire({
                        icon:'error',
                        title:'Sesión inválida',
                        text:'No se pudo identificar al usuario que registra el paciente. Inicia sesión nuevamente.'
                    }).then(()=>{window.location.href='?page=logout';});
                ";
                return;
            }

            if (cedulaExiste($conexion, $cedula)) {
                $GLOBALS['globalJS'] .= "
                    Swal.fire({
                        icon:'warning',
                        title:'Cédula ya registrada',
                        text:'Ya existe un paciente con esa cédula.'
                    });
                ";
                goto mostrar_formulario_add;
            }

            if (pacientesTieneColumna($conexion, 'cedula_representante')) {
                $sql = "INSERT INTO pacientes 
                        (tipo_persona, cedula, nombre, apellido, genero, fecha_nacimiento, edad, telefono, email, direccion, cedula_representante, usuario_id)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conexion->prepare($sql);

                $stmt->bind_param("ssssssissssi",
                    $tipo_persona, $cedula, $nombre, $apellido, $genero, $fecha_nacimiento,
                    $edad, $telefono, $email, $direccion, $cedula_representante, $usuario_id
                );
            } else {
                $sql = "INSERT INTO pacientes 
                        (tipo_persona, cedula, nombre, apellido, genero, fecha_nacimiento, edad, telefono, email, direccion, usuario_id)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conexion->prepare($sql);

                $stmt->bind_param("ssssssisssi",
                    $tipo_persona, $cedula, $nombre, $apellido, $genero, $fecha_nacimiento,
                    $edad, $telefono, $email, $direccion, $usuario_id
                );
            }

            try {
                if ($stmt->execute()) {
                    $paciente_id = intval($stmt->insert_id);
                    $descripcion_aud = "Paciente creado - " . $nombre . " " . $apellido . " | Cédula: " . $cedula;
                    pacientesRegistrarAuditoria($conexion, 'crear', $paciente_id, $descripcion_aud, 'registrado');

                    $GLOBALS['globalJS'] .= "
                        Swal.fire({
                            icon:'success',
                            title:'Registro exitoso',
                            text:'Paciente agregado correctamente.'
                        }).then(()=>{window.location.href='?page=dashboard&section=pacientes';});
                    ";
                } else {
                    $GLOBALS['globalJS'] .= "
                        Swal.fire({
                            icon:'error',
                            title:'Error',
                            text:'".$stmt->error."'
                        });
                    ";
                }
            } catch (mysqli_sql_exception $e) {
                if ((int)$e->getCode() === 1062) {
                    $GLOBALS['globalJS'] .= "
                        Swal.fire({
                            icon:'warning',
                            title:'Cédula ya registrada',
                            text:'Ya existe un paciente con esa cédula.'
                        });
                    ";
                } else {
                    $GLOBALS['globalJS'] .= "
                        Swal.fire({
                            icon:'error',
                            title:'Error',
                            text:'No se pudo guardar el paciente.'
                        });
                    ";
                }
            }
        }
    }

mostrar_formulario_add:

    ?>

    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-user-plus"></i> Agregar Paciente</h2>
            <a href="?page=dashboard&section=pacientes" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>

 <div class="obligatorio-text">* Campos obligatorios</div>

        <form method="POST" class="user-form">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">

                <div class="form-group-usuarios">
                <label for="tipo_persona"><i class="fas fa-id-badge"></i> Tipo <span class="required-asterisk">*</span></label>
                    <select id="tipo_persona" name="tipo_persona" required>
                        <option value="V">V - Venezolano</option>
                        <option value="E">E - Extranjero</option>
                        <option value="P">P - Pasaporte</option>
                        <option value="M">M - Menor sin cédula</option>
                    </select>
                </div>

                <div class="form-group-usuarios">
                <label id="label_cedula_add"><i class="fas fa-address-card"></i> Cédula <span class="required-asterisk">*</span></label>
                   <input type="text" id="cedula_add" name="cedula" required 
                    pattern="[0-9]{7,9}"
                    inputmode="numeric"
                    title="Solo números. Mínimo 7 y máximo 9 dígitos"
                    maxlength="9"
                    minlength="7"
                    oninput="this.value=this.value.replace(/[^0-9]/g,'');"
                    placeholder="Ej: 12123123">
                    <small id="estado_representante_add" style="display:none;margin-top:6px;font-size:12px;font-weight:600;"></small>
                </div>

                <div class="form-group-usuarios">
                <label><i class="fas fa-user"></i> Nombre <span class="required-asterisk">*</span></label>
                    <input type="text" name="nombre" required
                    pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+"
                    title="Solo letras y espacios"
                    oninput="this.value=this.value.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñ\s]/g,'');">
                </div>

                <div class="form-group-usuarios">
                <label><i class="fas fa-user-tag"></i> Apellido <span class="required-asterisk">*</span></label>
                    <input type="text" name="apellido" required
                    pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+"
                    title="Solo letras y espacios"
                    oninput="this.value=this.value.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñ\s]/g,'');">
                </div>

                <div class="form-group-usuarios">
                <label><i class="fas fa-venus-mars"></i> Género <span class="required-asterisk">*</span></label>
                    <select name="genero" required>
                        <option value="">Seleccione...</option>
                        <option value="Masculino" <?= (isset($paciente) && $paciente['genero'] == 'Masculino') ? 'selected' : '' ?>>Masculino</option>
                        <option value="Femenino" <?= (isset($paciente) && $paciente['genero'] == 'Femenino') ? 'selected' : '' ?>>Femenino</option>
                        <!-- <option value="Otro" <?= (isset($paciente) && $paciente['genero'] == 'Otro') ? 'selected' : '' ?>>Otro</option> -->
                    </select>
                </div>

                <div class="form-group-usuarios">
                <label><i class="fas fa-calendar-day"></i> Fecha de Nacimiento <span class="required-asterisk">*</span></label>
                    <input type="date" name="fecha_nacimiento" required max="<?= date('Y-m-d'); ?>">
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-phone"></i> Teléfono</label>
                    <input type="tel" name="telefono" 
                        pattern="04[0-9]{9}"
                        inputmode="numeric"
                        title="11 dígitos empezando con 04. Ej: 04121234567"
                        maxlength="11"
                        minlength="11"
                        oninput="this.value=this.value.replace(/[^0-9]/g,'');"
                        placeholder="04121234567">
                </div>

                <div class="form-group-usuarios">
                    <label><i class="fas fa-envelope"></i> Correo</label>
                    <input type="email" name="email" 
                        list="sugerencias-dominio-email"
                        pattern="[A-Za-z0-9._%+-]+@(gmail\.com|hotmail\.com|outlook\.com|yahoo\.com|icloud\.com)"
                        title="Solo se permiten: @gmail.com, @hotmail.com, @outlook.com, @yahoo.com, @icloud.com"
                        oninput="actualizarSugerenciasCorreo(this, 'sugerencias-dominio-email')"
                        maxlength="150"
                        placeholder="ejemplo@correo.com">
                    <datalist id="sugerencias-dominio-email"></datalist>
                </div>

                <div class="form-group-usuarios full-width">
                <label><i class="fas fa-map-marker-alt"></i> Dirección</label>
                    <textarea name="direccion" rows="3"></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
                <a href="?page=dashboard&section=pacientes" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>

<?php }

/* ============================================================
   EDITAR PACIENTE
   ============================================================ */
function editPaciente($conexion, $id) {

    $representantes_map = [];
    $rsRepresentantes = $conexion->query("SELECT cedula, nombre, apellido FROM pacientes WHERE tipo_persona <> 'Menor sin cédula'");
    if ($rsRepresentantes) {
        while ($rep = $rsRepresentantes->fetch_assoc()) {
            $ced = (string)($rep['cedula'] ?? '');
            if ($ced === '') {
                continue;
            }
            $representantes_map[$ced] = trim((string)($rep['nombre'] ?? '') . ' ' . (string)($rep['apellido'] ?? ''));
        }
    }
    $representantes_json = json_encode($representantes_map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($representantes_json === false) {
        $representantes_json = '{}';
    }

    $GLOBALS['globalJS'] .= "
        const REPRESENTANTES_POR_CEDULA = " . $representantes_json . ";

        if (!window.actualizarSugerenciasCorreo) {
            window.actualizarSugerenciasCorreo = function(input, datalistId) {
                const lista = document.getElementById(datalistId);
                if (!lista) return;

                const dominios = ['gmail.com', 'hotmail.com', 'outlook.com', 'yahoo.com', 'icloud.com'];
                const valor = (input.value || '').trim();
                const arroba = valor.indexOf('@');

                lista.innerHTML = '';

                if (arroba <= 0) return;

                const usuario = valor.slice(0, arroba);
                const dominioParcial = valor.slice(arroba + 1).toLowerCase();

                const sugerencias = dominios.filter(d => d.startsWith(dominioParcial));

                sugerencias.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = usuario + '@' + d;
                    lista.appendChild(opt);
                });
            };
        }

        if (!window.configurarCedulaPorTipoPersona) {
            window.configurarCedulaPorTipoPersona = function(selectId, labelId, inputId, estadoId) {
                const selectTipo = document.getElementById(selectId);
                const labelCedula = document.getElementById(labelId);
                const inputCedula = document.getElementById(inputId);
                const estadoRepresentante = document.getElementById(estadoId);

                if (!selectTipo || !labelCedula || !inputCedula) return;

                const limpiarEstado = function() {
                    if (!estadoRepresentante) return;
                    estadoRepresentante.textContent = '';
                    estadoRepresentante.style.display = 'none';
                };

                const pintarEstado = function(texto, color) {
                    if (!estadoRepresentante) return;
                    estadoRepresentante.textContent = texto;
                    estadoRepresentante.style.color = color;
                    estadoRepresentante.style.display = 'block';
                };

                const actualizarRepresentante = function() {
                    const esMenor = selectTipo.value === 'M';
                    if (!esMenor) {
                        limpiarEstado();
                        return;
                    }

                    const cedulaRep = (inputCedula.value || '').trim();
                    if (!/^\d{6,9}$/.test(cedulaRep)) {
                        pintarEstado('Ingrese una cédula válida de madre/padre (6 a 9 dígitos).', '#6b7280');
                        return;
                    }

                    const nombreRep = REPRESENTANTES_POR_CEDULA[cedulaRep];
                    if (nombreRep) {
                        pintarEstado('Representante: ' + nombreRep, '#0b7a35');
                    } else {
                        pintarEstado('Madre/Padre no registrado.', '#b42318');
                    }
                };

                const aplicar = function() {
                    const esMenor = selectTipo.value === 'M';
                    if (esMenor) {
                        labelCedula.innerHTML = 'Documento de menor <span class=\"required-asterisk\">*</span>';
                        inputCedula.placeholder = 'Documento de menor';
                        inputCedula.title = 'Documento del menor (solo lectura en edición).';
                        actualizarRepresentante();
                    } else {
                        labelCedula.innerHTML = 'Cédula <span class=\"required-asterisk\">*</span>';
                        inputCedula.placeholder = 'Ej: 12123123';
                        inputCedula.title = 'Solo números. Mínimo 6 y máximo 9 dígitos';
                        limpiarEstado();
                    }
                };

                selectTipo.addEventListener('change', aplicar);
                inputCedula.addEventListener('input', actualizarRepresentante);
                aplicar();
            };
        }

        window.configurarCedulaPorTipoPersona('tipo_persona_edit', 'label_cedula_edit', 'cedula_edit', 'estado_representante_edit');
    ";

    $stmt = $conexion->prepare("SELECT * FROM pacientes WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $paciente = $stmt->get_result()->fetch_assoc();

    if (!$paciente) {
        $GLOBALS['globalJS'] .= "
            Swal.fire({
                icon:'error',
                title:'Paciente no encontrado'
            }).then(()=>{window.location.href='?page=dashboard&section=pacientes';});
        ";
        return;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $tipo_letra = $_POST['tipo_persona'] ?? '';
        $cedula_input = trim($_POST['cedula'] ?? '');
        $nombre = trim($_POST['nombre']);
        $apellido = trim($_POST['apellido']);
        $genero = $_POST['genero'];
        $fecha_nacimiento = $_POST['fecha_nacimiento'];
        $telefono = trim($_POST['telefono']);
        $email = trim($_POST['email']);
        $direccion = trim($_POST['direccion']);

        // Tipo y cédula son inmutables en edición: se toman desde el registro actual.
        switch ($paciente['tipo_persona'] ?? '') {
            case 'Venezolano':
                $tipo_letra = 'V';
                break;
            case 'Extranjero':
                $tipo_letra = 'E';
                break;
            case 'Pasaporte':
                $tipo_letra = 'P';
                break;
            case 'Menor sin cédula':
                $tipo_letra = 'M';
                break;
        }
        if (!empty($paciente['cedula'])) {
            $cedula_input = trim((string)$paciente['cedula']);
        }

        $mapa_tipos = [
            "V" => "Venezolano",
            "E" => "Extranjero",
            "P" => "Pasaporte",
            "M" => "Menor sin cédula"
        ];

        if (!validarSoloLetras($nombre) || !validarSoloLetras($apellido)) {
            $GLOBALS['globalJS'] .= "
                Swal.fire({
                    icon:'error',
                    title:'Nombre o apellido inválido',
                    text:'Nombre y apellido solo deben contener letras y espacios.'
                });
            ";
            return;
        }

        if (!validarEmailPermitido($email)) {
            $GLOBALS['globalJS'] .= "
                Swal.fire({
                    icon:'error',
                    title:'Correo inválido',
                    text:'Solo se permiten correos con @gmail.com, @hotmail.com, @outlook.com, @yahoo.com o @icloud.com.'
                });
            ";
            goto mostrar_formulario_edit;
        }

        // En edición, tipo y cédula permanecen fijos al valor actual del paciente.
        $tipo_persona = (string)($paciente['tipo_persona'] ?? '');
        $cedula = trim((string)($paciente['cedula'] ?? ''));

        if (!validar_fecha($fecha_nacimiento)) {
            $GLOBALS['globalJS'] .= "
                Swal.fire({
                    icon:'error',
                    title:'Fecha inválida',
                    text:'La fecha de nacimiento es inválida o futura.'
                });
            ";
        } else {

            $fn = new DateTime($fecha_nacimiento);
            $hoy = new DateTime();
            $edad = $hoy->diff($fn)->y;

            if (cedulaExiste($conexion, $cedula, $id)) {
                $GLOBALS['globalJS'] .= "
                    Swal.fire({
                        icon:'warning',
                        title:'Cédula ya registrada',
                        text:'Ya existe otro paciente con esa cédula.'
                    });
                ";
                goto mostrar_formulario_edit;
            }

$sql = "UPDATE pacientes SET 
        tipo_persona=?, cedula=?, nombre=?, apellido=?, genero=?, fecha_nacimiento=?,
        edad=?, telefono=?, email=?, direccion=?, updated_at=CURRENT_TIMESTAMP
        WHERE id=?";

// CAMBIAR: "ssssissssi" por "sssssisssi"
$stmtUp = $conexion->prepare($sql);
$stmtUp->bind_param("ssssssisssi",
    $tipo_persona, $cedula, $nombre, $apellido, $genero, $fecha_nacimiento,
    $edad, $telefono, $email, $direccion, $id
);

            try {
                if ($stmtUp->execute()) {
                    $descripcion_aud = "Paciente actualizado - " . $nombre . " " . $apellido . " | Cédula: " . $cedula;
                    pacientesRegistrarAuditoria($conexion, 'actualizar', intval($id), $descripcion_aud, 'actualizado');

                    $GLOBALS['globalJS'] .= "
                        Swal.fire({
                            icon:'success',
                            title:'Actualizado',
                            text:'Paciente actualizado correctamente.'
                        }).then(()=>{window.location.href='?page=dashboard&section=pacientes';});
                    ";

                } else {
                    $GLOBALS['globalJS'] .= "
                        Swal.fire({
                            icon:'error',
                            title:'Error',
                            text:'".$stmtUp->error."'
                        });
                    ";
                }
            } catch (mysqli_sql_exception $e) {
                if ((int)$e->getCode() === 1062) {
                    $GLOBALS['globalJS'] .= "
                        Swal.fire({
                            icon:'warning',
                            title:'Cédula ya registrada',
                            text:'Ya existe otro paciente con esa cédula.'
                        });
                    ";
                } else {
                    $GLOBALS['globalJS'] .= "
                        Swal.fire({
                            icon:'error',
                            title:'Error',
                            text:'No se pudo actualizar el paciente.'
                        });
                    ";
                }
            }
        }
    }

mostrar_formulario_edit:

    $tipo_letra_actual = 'V';
    switch ($paciente['tipo_persona'] ?? '') {
        case 'Venezolano':
            $tipo_letra_actual = 'V';
            break;
        case 'Extranjero':
            $tipo_letra_actual = 'E';
            break;
        case 'Pasaporte':
            $tipo_letra_actual = 'P';
            break;
        case 'Menor sin cédula':
            $tipo_letra_actual = 'M';
            break;
    }

    ?>

    <div class="form-container">
        <div class="form-header">
            <h2><i class="fas fa-user-edit"></i> Editar Paciente</h2>
            <a href="?page=dashboard&section=pacientes" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>
        
 <div class="obligatorio-text">* Campos obligatorios</div>

        <form method="POST" class="user-form">
            <div class="form-grid">

                <div class="form-group-usuarios">
                <label for="tipo_persona">Tipo <span class="required-asterisk">*</span></label>
                    <input type="hidden" name="tipo_persona" value="<?= htmlspecialchars($tipo_letra_actual) ?>">
                    <select id="tipo_persona_edit" disabled style="background-color: #f8f9fa; cursor: not-allowed;">
                        <option value="V" <?= ($paciente['tipo_persona']=="Venezolano"?"selected":"") ?>>V - Venezolano</option>
                        <option value="E" <?= ($paciente['tipo_persona']=="Extranjero"?"selected":"") ?>>E - Extranjero</option>
                        <option value="P" <?= ($paciente['tipo_persona']=="Pasaporte"?"selected":"") ?>>P - Pasaporte</option>
                        <option value="M" <?= ($paciente['tipo_persona']=="Menor sin cédula"?"selected":"") ?>>M - Menor sin cédula</option>
                    </select>
                    <small style="color: #666;">No se puede modificar el tipo de persona</small>
                </div>

<div class="form-group-usuarios">
    <label id="label_cedula_edit">Cédula <span class="required-asterisk">*</span></label>
    <input type="text" id="cedula_edit" name="cedula" required 
           pattern="[0-9]{7,9}"
           inputmode="numeric"
           title="Solo números. Mínimo 7 y máximo 9 dígitos"
           maxlength="9"
           minlength="7"
            readonly
            style="background-color: #f8f9fa; cursor: not-allowed;"
           oninput="this.value=this.value.replace(/[^0-9]/g,'');"
           value="<?= htmlspecialchars($paciente['cedula']) ?>">
        <small style="color: #666;">No se puede modificar la cédula</small>
</div>

                <div class="form-group-usuarios">
                <label>Nombre <span class="required-asterisk">*</span></label>
                    <input type="text" name="nombre" required
                    pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+"
                    title="Solo letras y espacios"
                    oninput="this.value=this.value.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñ\s]/g,'');"
                    value="<?= htmlspecialchars($paciente['nombre']) ?>">
                </div>

                <div class="form-group-usuarios">
                <label>Apellido <span class="required-asterisk">*</span></label>
                    <input type="text" name="apellido" required
                    pattern="[A-Za-zÁÉÍÓÚáéíóúÑñ ]+"
                    title="Solo letras y espacios"
                    oninput="this.value=this.value.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñ\s]/g,'');"
                    value="<?= htmlspecialchars($paciente['apellido']) ?>">
                </div>

                <div class="form-group-usuarios">
                    <label>Género <span class="required-asterisk">*</span></label>
                    <select name="genero" required>
                        <option value="">Seleccione...</option>
                        <option value="Masculino" <?= (isset($paciente) && $paciente['genero'] == 'Masculino') ? 'selected' : '' ?>>Masculino</option>
                        <option value="Femenino" <?= (isset($paciente) && $paciente['genero'] == 'Femenino') ? 'selected' : '' ?>>Femenino</option>
                        <option value="Otro" <?= (isset($paciente) && $paciente['genero'] == 'Otro') ? 'selected' : '' ?>>Otro</option>
                    </select>
                </div>

                <div class="form-group-usuarios">
                <label>Fecha de Nacimiento <span class="required-asterisk">*</span></label>
                    <input type="date" name="fecha_nacimiento" required max="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($paciente['fecha_nacimiento']) ?>">
                </div>

<div class="form-group-usuarios">
    <label>Teléfono</label>
    <input type="tel" name="telefono" 
           pattern="04[0-9]{9}"
           inputmode="numeric"
           title="11 dígitos empezando con 04. Ej: 04121234567"
           maxlength="11"
           minlength="11"
           oninput="this.value=this.value.replace(/[^0-9]/g,'');"
           value="<?= htmlspecialchars($paciente['telefono']) ?>">
</div>

<div class="form-group-usuarios">
    <label>Correo</label>
    <input type="email" name="email" 
           list="sugerencias-dominio-email"
           pattern="[A-Za-z0-9._%+-]+@(gmail\.com|hotmail\.com|outlook\.com|yahoo\.com|icloud\.com)"
           title="Solo se permiten: @gmail.com, @hotmail.com, @outlook.com, @yahoo.com, @icloud.com"
           oninput="actualizarSugerenciasCorreo(this, 'sugerencias-dominio-email')"
           maxlength="150"
           value="<?= htmlspecialchars($paciente['email']) ?>">
    <datalist id="sugerencias-dominio-email"></datalist>
</div>

                <div class="form-group-usuarios full-width">
                <label>Dirección<span class="required-asterisk">*</span></label>
                    <textarea name="direccion" rows="3"><?= htmlspecialchars($paciente['direccion']) ?></textarea>
                </div>

            </div>

            <div class="form-actions">
                <button class="btn btn-primary"><i class="fas fa-save"></i> Actualizar</button>
                <a href="?page=dashboard&section=pacientes" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>

<?php }

/* ============================================================
   VER PACIENTE
   ============================================================ */
/* ============================================================
   VER PACIENTE
   ============================================================ */
function viewPaciente($conexion, $id) {

    // Consulta con JOIN para traer el nombre del usuario de la tabla usuarios
    $sql = "SELECT p.*, u.nombre as registrado_por 
            FROM pacientes p 
            LEFT JOIN usuarios u ON p.usuario_id = u.id 
            WHERE p.id = ?";
            
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $paciente = $stmt->get_result()->fetch_assoc();

    if (!$paciente) {
        echo "<div class='alert alert-error'>Paciente no encontrado.</div>";
        return;
    }

    $letra = "?";
    switch ($paciente['tipo_persona']) {
        case "Venezolano": $letra = "V"; break;
        case "Extranjero": $letra = "E"; break;
        case "Jurídico":   $letra = "J"; break;
        case "Pasaporte":  $letra = "P"; break;
        case "Menor sin cédula": $letra = "M"; break;
    }

    $cedula_formateada = $letra . " - " . ($paciente['cedula'] ?? 'N/D');

    $fecha_nacimiento_mostrada = 'N/D';
    if (!empty($paciente['fecha_nacimiento'])) {
        $ts_nac = strtotime((string)$paciente['fecha_nacimiento']);
        if ($ts_nac !== false) {
            $fecha_nacimiento_mostrada = date("d/m/Y", $ts_nac);
        }
    }

    $edad_mostrada = 'N/D';
    if (!empty($paciente['fecha_nacimiento'])) {
        try {
            $fn = new DateTime($paciente['fecha_nacimiento']);
            $hoy = new DateTime();
            $dif = $hoy->diff($fn);

            if ($dif->y >= 1) {
                $edad_mostrada = $dif->y . ' año' . ($dif->y === 1 ? '' : 's');
            } elseif ($dif->m >= 1) {
                $edad_mostrada = $dif->m . ' mes' . ($dif->m === 1 ? '' : 'es');
            } else {
                $edad_mostrada = '0 meses';
            }
        } catch (Exception $e) {
            $edad_mostrada = ($paciente['edad'] !== null && $paciente['edad'] !== '')
                ? $paciente['edad'] . ' años'
                : 'N/D';
        }
    } elseif ($paciente['edad'] !== null && $paciente['edad'] !== '') {
        $edad_mostrada = $paciente['edad'] . ' años';
    }

    $telefono_mostrado = $paciente['telefono'] ?: 'N/D';
    $email_mostrado = $paciente['email'] ?: 'N/D';
    $registrado_por_mostrado = $paciente['registrado_por'] ?? 'Sistema';
    $fecha_registro_mostrada = $paciente['created_at']
        ? date('d/m/Y h:i A', strtotime($paciente['created_at']))
        : 'N/D';
    $direccion_mostrada = $paciente['direccion'] ?: 'Sin dirección';

    $representante = null;
    $cedula_representante_mostrada = 'N/D';
    if (($paciente['tipo_persona'] ?? '') === 'Menor sin cédula' && !empty($paciente['cedula'])) {
        $cedulaMenor = (string)$paciente['cedula'];
        $cedulaRepresentanteDirecta = '';
        if (pacientesTieneColumna($conexion, 'cedula_representante')) {
            $cedulaRepresentanteDirecta = trim((string)($paciente['cedula_representante'] ?? ''));
        }

        if ($cedulaRepresentanteDirecta !== '') {
            $sqlRepDirecto = "SELECT tipo_persona, cedula, nombre, apellido, telefono, email
                              FROM pacientes
                              WHERE tipo_persona <> 'Menor sin cédula' AND cedula = ?
                              LIMIT 1";
            $stmtRepDirecto = $conexion->prepare($sqlRepDirecto);
            if ($stmtRepDirecto) {
                $stmtRepDirecto->bind_param('s', $cedulaRepresentanteDirecta);
                $stmtRepDirecto->execute();
                $resRepDirecto = $stmtRepDirecto->get_result();
                if ($resRepDirecto && $resRepDirecto->num_rows > 0) {
                    $representante = $resRepDirecto->fetch_assoc();
                }
                $stmtRepDirecto->close();
            }
        }

        if (!$representante) {
            $sqlRep = "SELECT tipo_persona, cedula, nombre, apellido, telefono, email
                       FROM pacientes
                       WHERE tipo_persona <> 'Menor sin cédula'
                         AND ? LIKE CONCAT(cedula, '%')
                       ORDER BY CHAR_LENGTH(cedula) DESC
                       LIMIT 1";
            $stmtRep = $conexion->prepare($sqlRep);
            if ($stmtRep) {
                $stmtRep->bind_param('s', $cedulaMenor);
                $stmtRep->execute();
                $resRep = $stmtRep->get_result();
                if ($resRep && $resRep->num_rows > 0) {
                    $representante = $resRep->fetch_assoc();
                }
                $stmtRep->close();
            }
        }

        if ($representante) {
            $letraRep = '?';
            switch ($representante['tipo_persona']) {
                case 'Venezolano':
                    $letraRep = 'V';
                    break;
                case 'Extranjero':
                    $letraRep = 'E';
                    break;
                case 'Jurídico':
                    $letraRep = 'J';
                    break;
                case 'Pasaporte':
                    $letraRep = 'P';
                    break;
            }
            $cedula_representante_mostrada = $letraRep . ' - ' . ($representante['cedula'] ?? 'N/D');
        }
    }

    ?>

    <div class="form-container">
        <div class="page-header">
            <h2><i class="fas fa-eye"></i> Información del Paciente</h2>
            <a href="?page=dashboard&section=pacientes" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>

        <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
            <div class="form-group-usuarios">
                <label><i class="fas fa-id-badge"></i> Tipo</label>
                <input type="text" value="<?= htmlspecialchars($paciente['tipo_persona']) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-address-card"></i> Cédula</label>
                <input type="text" value="<?= htmlspecialchars($cedula_formateada) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-user"></i> Nombre</label>
                <input type="text" value="<?= htmlspecialchars($paciente['nombre']) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-user-tag"></i> Apellido</label>
                <input type="text" value="<?= htmlspecialchars($paciente['apellido']) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-venus-mars"></i> Género</label>
                <input type="text" value="<?= htmlspecialchars($paciente['genero'] ?? 'No asignado') ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-calendar-day"></i> Fecha de Nacimiento</label>
                <input type="text" value="<?= htmlspecialchars($fecha_nacimiento_mostrada) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-hourglass-half"></i> Edad</label>
                <input type="text" value="<?= htmlspecialchars($edad_mostrada) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-phone"></i> Teléfono</label>
                <input type="text" value="<?= htmlspecialchars($telefono_mostrado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-envelope"></i> Email</label>
                <input type="text" value="<?= htmlspecialchars($email_mostrado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-user-check"></i> Registrado por</label>
                <input type="text" value="<?= htmlspecialchars($registrado_por_mostrado) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios">
                <label><i class="fas fa-calendar-check"></i> Fecha de Registro</label>
                <input type="text" value="<?= htmlspecialchars($fecha_registro_mostrada) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group-usuarios full-width">
                <label><i class="fas fa-map-marker-alt"></i> Dirección</label>
                <textarea rows="3" readonly style="background-color: #f8f9fa; cursor: not-allowed;"><?= htmlspecialchars($direccion_mostrada) ?></textarea>
            </div>
        </div>

        <?php if (($paciente['tipo_persona'] ?? '') === 'Menor sin cédula'): ?>
            <div style="margin-top: 18px; padding: 16px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc;">
                <h3 style="margin: 0 0 12px 0; font-size: 1rem; color: #2d3748;">
                    <i class="fas fa-user-shield"></i> Datos de madre/padre representante
                </h3>

                <?php if ($representante): ?>
                    <div class="form-grid" style="grid-template-columns: repeat(5, minmax(0, 1fr));">
                        <div class="form-group-usuarios">
                            <label><i class="fas fa-id-badge"></i> Tipo</label>
                            <input type="text" value="<?= htmlspecialchars($representante['tipo_persona'] ?? 'N/D') ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                        </div>
                        <div class="form-group-usuarios">
                            <label><i class="fas fa-address-card"></i> Cédula</label>
                            <input type="text" value="<?= htmlspecialchars($cedula_representante_mostrada) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                        </div>
                        <div class="form-group-usuarios">
                            <label><i class="fas fa-user"></i> Nombre y Apellido</label>
                            <input type="text" value="<?= htmlspecialchars(trim(($representante['nombre'] ?? '') . ' ' . ($representante['apellido'] ?? ''))) ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                        </div>
                        <div class="form-group-usuarios">
                            <label><i class="fas fa-phone"></i> Teléfono</label>
                            <input type="text" value="<?= htmlspecialchars($representante['telefono'] ?: 'N/D') ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                        </div>
                        <div class="form-group-usuarios">
                            <label><i class="fas fa-envelope"></i> Email</label>
                            <input type="text" value="<?= htmlspecialchars($representante['email'] ?: 'N/D') ?>" readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning" style="margin: 0;">
                        <i class="fas fa-exclamation-triangle"></i>
                        No se encontraron datos de madre/padre representante para este menor.
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="form-actions">
            <a href="?page=dashboard&section=pacientes&action=edit&id=<?= $id ?>" class="btn btn-edit">
                <i class="fas fa-edit"></i> Editar Información
            </a>
        </div>
    </div>

<?php } 

/* ============================================================
   ELIMINAR PACIENTE
   ============================================================ */
function deletePacientes($conexion, $id) {

    $roles_permitidos = [1, 2]; // Admin y Recepcionista

    if (!isset($_SESSION['id_rol']) || !in_array($_SESSION['id_rol'], $roles_permitidos)) {
        echo "<script src='assets/js/sweetalert2.min.js'></script>
        <script>
        Swal.fire({
            icon:'error',
            title:'Sin permisos',
            text:'No tienes permisos para eliminar pacientes.'
        }).then(()=>{window.location.href='?page=dashboard&section=pacientes';});
        </script>";
        exit;
    }

    $infoPaciente = null;
    $stInfo = $conexion->prepare("SELECT nombre, apellido, cedula FROM pacientes WHERE id = ? LIMIT 1");
    if ($stInfo) {
        $stInfo->bind_param('i', $id);
        $stInfo->execute();
        $rsInfo = $stInfo->get_result();
        if ($rsInfo && $rsInfo->num_rows > 0) {
            $infoPaciente = $rsInfo->fetch_assoc();
        }
        $stInfo->close();
    }

    $stmt = $conexion->prepare("DELETE FROM pacientes WHERE id=?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $descNombre = trim((string)($infoPaciente['nombre'] ?? '') . ' ' . (string)($infoPaciente['apellido'] ?? ''));
        $descCedula = (string)($infoPaciente['cedula'] ?? '-');
        $descripcion_aud = "Paciente eliminado - " . ($descNombre !== '' ? $descNombre : ('ID ' . intval($id))) . " | Cédula: " . $descCedula;
        pacientesRegistrarAuditoria($conexion, 'eliminar', intval($id), $descripcion_aud, 'eliminado');

        echo "<script src='assets/js/sweetalert2.min.js'></script>
        <script>
        Swal.fire({
            icon:'success',
            title:'Paciente eliminado',
            text:'El paciente fue eliminado correctamente.'
        }).then(()=>{window.location.href='?page=dashboard&section=pacientes';});
        </script>";
    } else {
        echo "<script src='assets/js/sweetalert2.min.js'></script>
        <script>
        Swal.fire({
            icon:'error',
            title:'Error',
            text:'No se pudo eliminar el paciente.'
        }).then(()=>{window.location.href='?page=dashboard&section=pacientes';});
        </script>";
    }

    exit;
}

?>
