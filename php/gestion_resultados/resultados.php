<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/auth.php';

/**
 * Obtiene el nombre del usuario actual desde la sesión o la base de datos.
 */
function getCurrentUserName($conexion, $user_id) {
    static $name = null;

    if ($name === null) {
        if (isset($_SESSION['user_nombre'])) {
            $name = $_SESSION['user_nombre'];
        } else {
            $stmt = $conexion->prepare("SELECT nombre FROM usuarios WHERE id = ?");
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $name = $result->fetch_assoc()['nombre'] ?? 'Sistema';
        }
    }
    return $name;
}

function renderResultadosFlash() {
    if (empty($_SESSION['muestra_flash'])) {
        return;
    }
    $f = $_SESSION['muestra_flash'];
    unset($_SESSION['muestra_flash']);
    $icon = addslashes($f['icon'] ?? 'info');
    $title = addslashes($f['title'] ?? '');
    $text = addslashes($f['text'] ?? '');
    echo "<script>document.addEventListener('DOMContentLoaded',function(){Swal.fire({icon:'{$icon}',title:'{$title}',text:'{$text}'});});</script>";
}

function resultadosRedirect($url) {
    if (!headers_sent()) {
        header('Location: ' . $url);
        exit;
    }

    echo "<script>window.location.href=" . json_encode($url) . ";</script>";
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"></noscript>';
    exit;
}

function resultadosNormalizarFiltrosListado($source = null) {
    if (!is_array($source)) {
        $source = $_GET;
    }

    $campos = ['busqueda', 'fecha', 'fecha_desde', 'fecha_hasta'];
    $filtros = [];

    foreach ($campos as $campo) {
        $valor = trim((string)($source[$campo] ?? ''));
        if (in_array($campo, ['fecha', 'fecha_desde', 'fecha_hasta'], true) && $valor !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            $valor = '';
        }
        $filtros[$campo] = $valor;
    }

    return $filtros;
}

function resultadosObtenerFiltrosEntregaRequest($source = null) {
    return resultadosNormalizarFiltrosListado($source);
}

function resultadosObtenerFiltrosIngresoRequest($source = null) {
    return resultadosNormalizarFiltrosListado($source);
}

function resultadosConstruirUrlResultados($action, $params = [], $filtrosEntrega = null) {
    if ($filtrosEntrega === null) {
        $filtrosEntrega = resultadosObtenerFiltrosEntregaRequest();
    }

    $query = [
        'page' => 'dashboard',
        'section' => 'resultados',
        'action' => $action,
    ];

    foreach ($filtrosEntrega as $clave => $valor) {
        if ($valor !== '') {
            $query[$clave] = $valor;
        }
    }

    foreach ($params as $clave => $valor) {
        if ($valor === null || $valor === '') {
            continue;
        }
        $query[$clave] = $valor;
    }

    return '?' . http_build_query($query);
}

function resultadosConstruirUrlEntrega($pagina = 1, $filtrosEntrega = null) {
    return resultadosConstruirUrlResultados('entrega', ['pagina' => max(1, intval($pagina))], $filtrosEntrega);
}

function resultadosConstruirUrlIngreso($params = [], $filtrosIngreso = null) {
    if ($filtrosIngreso === null) {
        $filtrosIngreso = resultadosObtenerFiltrosIngresoRequest();
    }

    return resultadosConstruirUrlResultados('ingreso', $params, $filtrosIngreso);
}

function parseMuestraExamenIdFromObservaciones($observaciones) {
    if (!is_string($observaciones)) {
        return 0;
    }
    if (preg_match('/muestra_examen_id:(\d+)/', $observaciones, $m)) {
        return intval($m[1]);
    }
    return 0;
}

function resultadosSqlExtraerMuestraExamenId($observacionesField) {
    return "CAST(TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(CONCAT(" . $observacionesField . ", '|'), 'muestra_examen_id:', -1), '|', 1)) AS UNSIGNED)";
}

function resultadosActualizarObservacionesMuestraExamen($observaciones, $muestraExamenId) {
    $token = 'muestra_examen_id:' . intval($muestraExamenId);
    $observaciones = trim((string)$observaciones);

    if ($observaciones === '') {
        return $token;
    }

    if (preg_match('/muestra_examen_id:\d+/', $observaciones)) {
        return preg_replace('/muestra_examen_id:\d+/', $token, $observaciones, 1);
    }

    return $token . ' | ' . $observaciones;
}

function resultadosResolverMuestraExamenVigente($conexion, $resultadoId, $muestraId, $observaciones = '') {
    $muestraExamenId = parseMuestraExamenIdFromObservaciones($observaciones);

    if ($muestraExamenId > 0) {
        $stmtCheck = $conexion->prepare("SELECT id FROM muestra_examenes WHERE id = ? AND muestra_id = ? LIMIT 1");
        if ($stmtCheck) {
            $stmtCheck->bind_param('ii', $muestraExamenId, $muestraId);
            $stmtCheck->execute();
            $rowCheck = $stmtCheck->get_result()->fetch_assoc();
            if ($rowCheck) {
                return $muestraExamenId;
            }
        }
    }

    $stmtExam = $conexion->prepare("SELECT MIN(se.examen_id) AS examen_id, COUNT(DISTINCT se.examen_id) AS examenes_distintos
                                    FROM resultados_detalles rd
                                    INNER JOIN estudios_examenes se ON se.id = rd.estudio_id
                                    WHERE rd.resultado_id = ?");
    if (!$stmtExam) {
        return 0;
    }

    $stmtExam->bind_param('i', $resultadoId);
    $stmtExam->execute();
    $rowExam = $stmtExam->get_result()->fetch_assoc();
    $examenId = intval($rowExam['examen_id'] ?? 0);
    $examenesDistintos = intval($rowExam['examenes_distintos'] ?? 0);

    if ($examenId <= 0 || $examenesDistintos !== 1) {
        return 0;
    }

    $stmtMe = $conexion->prepare("SELECT id FROM muestra_examenes WHERE muestra_id = ? AND examen_id = ? ORDER BY id DESC LIMIT 1");
    if (!$stmtMe) {
        return 0;
    }

    $stmtMe->bind_param('ii', $muestraId, $examenId);
    $stmtMe->execute();
    $rowMe = $stmtMe->get_result()->fetch_assoc();

    return intval($rowMe['id'] ?? 0);
}

function resultadosRepararVinculoResultado($conexion, $resultadoId, $muestraId, $observaciones = '') {
    $muestraExamenVigente = resultadosResolverMuestraExamenVigente($conexion, $resultadoId, $muestraId, $observaciones);
    if ($muestraExamenVigente <= 0) {
        return 0;
    }

    $muestraExamenActual = parseMuestraExamenIdFromObservaciones($observaciones);
    if ($muestraExamenActual === $muestraExamenVigente && strpos((string)$observaciones, 'muestra_examen_id:') !== false) {
        return $muestraExamenVigente;
    }

    $observacionesActualizadas = resultadosActualizarObservacionesMuestraExamen($observaciones, $muestraExamenVigente);
    $stmtUpdate = $conexion->prepare("UPDATE resultados SET observaciones = ? WHERE id = ?");
    if ($stmtUpdate) {
        $stmtUpdate->bind_param('si', $observacionesActualizadas, $resultadoId);
        $stmtUpdate->execute();
    }

    return $muestraExamenVigente;
}

function resultadosRepararVinculoResultadoPorId($conexion, $resultadoId) {
    $stmt = $conexion->prepare("SELECT muestra_id, observaciones FROM resultados WHERE id = ? LIMIT 1");
    if (!$stmt) {
        return 0;
    }

    $stmt->bind_param('i', $resultadoId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) {
        return 0;
    }

    return resultadosRepararVinculoResultado($conexion, $resultadoId, intval($row['muestra_id'] ?? 0), (string)($row['observaciones'] ?? ''));
}

function resultadosRepararVinculosResultadosPorEstado($conexion, $estados) {
    if (empty($estados)) {
        return;
    }

    $estadosEscapados = [];
    foreach ($estados as $estado) {
        $estadosEscapados[] = "'" . $conexion->real_escape_string((string)$estado) . "'";
    }

    $sql = "SELECT id, muestra_id, observaciones FROM resultados WHERE estado IN (" . implode(', ', $estadosEscapados) . ")";
    $res = $conexion->query($sql);
    if (!$res) {
        return;
    }

    while ($row = $res->fetch_assoc()) {
        resultadosRepararVinculoResultado(
            $conexion,
            intval($row['id'] ?? 0),
            intval($row['muestra_id'] ?? 0),
            (string)($row['observaciones'] ?? '')
        );
    }
}

function resultadosTieneCampoSeccion($conexion) {
    static $hasSeccion = null;
    if ($hasSeccion !== null) {
        return $hasSeccion;
    }

    $rs = $conexion->query("SHOW COLUMNS FROM estudios_examenes LIKE 'seccion'");
    $hasSeccion = $rs && $rs->num_rows > 0;

    return $hasSeccion;
}

function resultadosNormalizarSeccion($valor) {
    $seccion = trim((string)$valor);
    return $seccion !== '' ? $seccion : 'General';
}

function resultadosTextoMayusculas($texto) {
    $texto = trim((string)$texto);
    if ($texto === '') {
        return '';
    }

    if (function_exists('mb_strtoupper')) {
        return mb_strtoupper($texto, 'UTF-8');
    }

    return strtoupper($texto);
}

function resultadosConstruirNombrePdf($paciente, $codigo) {
    $paciente = trim(preg_replace('/\s+/', ' ', (string)$paciente));
    $codigo = trim((string)$codigo);

    if ($paciente === '') {
        $paciente = 'Paciente';
    }

    if ($codigo === '') {
        $codigo = 'SIN-CODIGO';
    }

    $nombre = 'Resultado de ' . $paciente . ' - ' . $codigo;

    return preg_replace('/[\\\\\/:*?"<>|]/', '', $nombre);
}

function resultadosCargarComposerAutoload() {
    static $autoloadCargado = null;

    if ($autoloadCargado !== null) {
        return $autoloadCargado;
    }

    $autoloadPath = __DIR__ . '/../../vendor/autoload.php';
    if (!file_exists($autoloadPath)) {
        $autoloadCargado = false;
        return false;
    }

    require_once $autoloadPath;
    $autoloadCargado = class_exists('Dompdf\\Dompdf');

    return $autoloadCargado;
}

function resultadosObtenerLogoDataUri() {
    static $logoDataUri = null;

    if ($logoDataUri !== null) {
        return $logoDataUri;
    }


    $logoPath = __DIR__ . '/../../assets/logo/logo.png';
    if (!file_exists($logoPath)) {
        $logoDataUri = '';
        return $logoDataUri;
    }

    $contenido = @file_get_contents($logoPath);
    if ($contenido === false) {
        $logoDataUri = '';
        return $logoDataUri;
    }

    $mime = function_exists('mime_content_type') ? mime_content_type($logoPath) : 'image/png';
    if (!$mime) {
        $mime = 'image/png';
    }

    $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode($contenido);

    return $logoDataUri;
}

function resultadosObtenerFirmaDataUri() {
    static $firmaDataUri = null;

    if ($firmaDataUri !== null) {
        return $firmaDataUri;
    }


    $firmaPath = __DIR__ . '/../../includes/firma_sello.png';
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

function resultadosObtenerDatosComprobante($conexion, $resultado_id = 0, $muestra_id = 0) {
    $resultado_id = intval($resultado_id);
    $muestra_id = intval($muestra_id);

    if ($muestra_id <= 0 && $resultado_id <= 0) {
        return ['error' => 'Resultado inválido para comprobante.'];
    }

    if ($muestra_id <= 0 && $resultado_id > 0) {
        resultadosRepararVinculoResultadoPorId($conexion, $resultado_id);
        $stmtMuestra = $conexion->prepare("SELECT muestra_id FROM resultados WHERE id = ? LIMIT 1");
        if (!$stmtMuestra) {
            return ['error' => 'No se pudo determinar la muestra del comprobante.'];
        }
        $stmtMuestra->bind_param('i', $resultado_id);
        $stmtMuestra->execute();
        $rowMuestra = $stmtMuestra->get_result()->fetch_assoc();
        $muestra_id = intval($rowMuestra['muestra_id'] ?? 0);
    }

    if ($muestra_id <= 0) {
        return ['error' => 'No se pudo determinar la muestra del comprobante.'];
    }

    resultadosRepararVinculosResultadosPorEstado($conexion, ['validado', 'entregado']);

    $sqlMuestraExamenId = resultadosSqlExtraerMuestraExamenId('r.observaciones');
    $sql = "SELECT
                r.id AS resultado_id,
                r.estado,
                r.fecha_registro,
                r.fecha_validacion,
                r.observaciones AS resultado_observaciones,
                m.id AS muestra_id,
                m.codigo,
                p.cedula,
                p.fecha_nacimiento,
                p.edad,
                p.tipo_persona,
                p.nombre AS paciente_nombre,
                p.apellido AS paciente_apellido,
                p.telefono,
                p.email,
                p.genero,
                me.id AS muestra_examen_id,
                me.tipo_muestra,
                me.origen_muestra,
                me.fecha_recoleccion,
                me.observacion AS examen_observacion,
                e.nombre AS examen_nombre,
                ua.nombre AS analista_nombre,
                uv.nombre AS validador_nombre
            FROM resultados r
            INNER JOIN muestras m ON m.id = r.muestra_id
            INNER JOIN pacientes p ON p.id = m.paciente_id
            LEFT JOIN muestra_examenes me ON me.id = {$sqlMuestraExamenId}
                AND me.muestra_id = r.muestra_id
            LEFT JOIN examenes e ON e.id = me.examen_id
            LEFT JOIN usuarios ua ON ua.id = r.usuario_analista_id
            LEFT JOIN usuarios uv ON uv.id = r.usuario_validador_id
            WHERE r.muestra_id = ? AND r.estado IN ('validado', 'entregado')
            ORDER BY COALESCE(r.fecha_validacion, r.fecha_registro) ASC, e.nombre ASC, r.id ASC";

    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        return ['error' => 'No se pudo consultar el comprobante del resultado.'];
    }

    $stmt->bind_param('i', $muestra_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $bloquesResultados = [];
    while ($fila = $res->fetch_assoc()) {
        $detalles = resultadosObtenerDetallesResultado($conexion, intval($fila['resultado_id'] ?? 0));
        $detallesPorSeccion = resultadosAgruparDetallesPorSeccion($detalles);
        $observacionLimpia = resultadosLimpiarObservacionesTexto(
            !empty($fila['resultado_observaciones']) ? $fila['resultado_observaciones'] : ($fila['examen_observacion'] ?? '')
        );

        $fila['detalles'] = $detalles;
        $fila['detallesPorSeccion'] = $detallesPorSeccion;
        $fila['usa_diseno_compacto'] = resultadosDebeUsarDisenoCompacto($detallesPorSeccion);
        $fila['observacion_limpia'] = $observacionLimpia;
        $bloquesResultados[] = $fila;
    }

    if (empty($bloquesResultados)) {
        return ['error' => 'No hay resultados disponibles para este código.'];
    }

    $row = $bloquesResultados[0];
    $paciente_full = trim(($row['paciente_nombre'] ?? '') . ' ' . ($row['paciente_apellido'] ?? ''));
    $codigo = (string)($row['codigo'] ?? 'sin-codigo');
    $nombrePdf = resultadosConstruirNombrePdf($paciente_full, $codigo);

    $tipoPersonaRaw = trim((string)($row['tipo_persona'] ?? 'V'));
    $tipoPersonaInicial = strtoupper(substr($tipoPersonaRaw !== '' ? $tipoPersonaRaw : 'V', 0, 1));
    $cedula_formatted = ($row['tipo_persona'] ?? 'V') . '-' . ($row['cedula'] ?? '');
    $cedula_impresa = $tipoPersonaInicial . '-' . (($row['cedula'] ?? '') !== '' ? $row['cedula'] : '-');
    $edadPacienteImpresa = resultadosFormatearEdadPaciente($row['fecha_nacimiento'] ?? '', $row['edad'] ?? null);

    $gen_raw = strtoupper((string)($row['genero'] ?? ''));
    $genero_txt = (strpos($gen_raw, 'F') !== false) ? 'Femenino' : ((strpos($gen_raw, 'M') !== false) ? 'Masculino' : 'N/A');
    $genero_inicial = (strpos($gen_raw, 'F') !== false) ? 'F' : ((strpos($gen_raw, 'M') !== false) ? 'M' : 'N/A');

    $fechaMayor = 0;
    $usaDisenoCompacto = false;
    $examenesResumen = [];
    $tiposResumen = [];
    $origenesResumen = [];
    $analistasResumen = [];
    $validadoresResumen = [];
    $observacionesResumen = [];

    foreach ($bloquesResultados as $bloque) {
        $examenNombre = trim((string)($bloque['examen_nombre'] ?? 'N/D'));
        if ($examenNombre !== '' && !in_array($examenNombre, $examenesResumen, true)) {
            $examenesResumen[] = $examenNombre;
        }

        $tipoMuestra = trim((string)($bloque['tipo_muestra'] ?? ''));
        if ($tipoMuestra !== '' && !in_array($tipoMuestra, $tiposResumen, true)) {
            $tiposResumen[] = $tipoMuestra;
        }

        $origen = trim((string)($bloque['origen_muestra'] ?? ''));
        if ($origen !== '' && !in_array($origen, $origenesResumen, true)) {
            $origenesResumen[] = $origen;
        }

        $analista = trim((string)($bloque['analista_nombre'] ?? ''));
        if ($analista !== '' && !in_array($analista, $analistasResumen, true)) {
            $analistasResumen[] = $analista;
        }

        $validador = trim((string)($bloque['validador_nombre'] ?? ''));
        if ($validador !== '' && !in_array($validador, $validadoresResumen, true)) {
            $validadoresResumen[] = $validador;
        }

        if (!empty($bloque['observacion_limpia'])) {
            $observacionesResumen[] = trim($examenNombre . ': ' . $bloque['observacion_limpia']);
        }

        $timestamp = 0;
        if (!empty($bloque['fecha_validacion'])) {
            $timestamp = strtotime((string)$bloque['fecha_validacion']);
        } elseif (!empty($bloque['fecha_registro'])) {
            $timestamp = strtotime((string)$bloque['fecha_registro']);
        }
        if ($timestamp > $fechaMayor) {
            $fechaMayor = $timestamp;
        }

        if (!empty($bloque['usa_diseno_compacto'])) {
            $usaDisenoCompacto = true;
        }
    }

    return [
        'muestra_id' => $muestra_id,
        'resultado_id' => $resultado_id,
        'bloquesResultados' => $bloquesResultados,
        'paciente_full' => $paciente_full,
        'paciente_full_esc' => htmlspecialchars($paciente_full),
        'codigo' => $codigo,
        'nombre_pdf' => $nombrePdf,
        'email_paciente' => trim((string)($row['email'] ?? '')),
        'cedula_formatted' => htmlspecialchars($cedula_formatted),
        'cedula_impresa' => htmlspecialchars($cedula_impresa),
        'edad_paciente_impresa' => htmlspecialchars($edadPacienteImpresa),
        'genero_txt' => htmlspecialchars($genero_txt),
        'genero_inicial' => htmlspecialchars($genero_inicial),
        'fecha_resultado_impresa' => $fechaMayor > 0 ? date('d/m/Y', $fechaMayor) : '-',
        'f_validacion' => $fechaMayor > 0 ? date('d/m/Y h:i A', $fechaMayor) : 'No validado',
        'tipoMuestraResumen' => !empty($tiposResumen) ? implode(' / ', $tiposResumen) : '-',
        'origenResumen' => !empty($origenesResumen) ? implode(' / ', array_map('ucfirst', $origenesResumen)) : '-',
        'analistaResumen' => !empty($analistasResumen) ? implode(' / ', $analistasResumen) : 'N/D',
        'validadorResumen' => !empty($validadoresResumen) ? implode(' / ', $validadoresResumen) : 'N/D',
        'examenResumenVista' => !empty($examenesResumen) ? implode(' / ', $examenesResumen) : 'N/D',
        'obs_final' => !empty($observacionesResumen) ? implode(PHP_EOL, $observacionesResumen) : 'Sin observaciones particulares.',
        'print_mode_class' => $usaDisenoCompacto ? ' compact-print' : '',
    ];
}

function resultadosConstruirHtmlAdjuntoPdf($datosComprobante) {
    $logoDataUri = resultadosObtenerLogoDataUri();
    $logoHtml = $logoDataUri !== ''
        ? '<img src="' . $logoDataUri . '" style="width: 130px; height: auto;" alt="Logo">'
        : '<div class="logo-text-fallback">FUERTE CASTILLO</div>';

    $bloquesResultados = $datosComprobante['bloquesResultados'] ?? [];
    $paciente_full_esc = $datosComprobante['paciente_full_esc'] ?? htmlspecialchars($datosComprobante['paciente_full'] ?? 'N/D');
    $cedula_impresa = htmlspecialchars(htmlspecialchars_decode($datosComprobante['cedula_impresa'] ?? '-'));
    $edadPacienteImpresa = htmlspecialchars(htmlspecialchars_decode($datosComprobante['edad_paciente_impresa'] ?? 'N/D'));
    $genero_inicial = htmlspecialchars(htmlspecialchars_decode($datosComprobante['genero_inicial'] ?? 'N/A'));
    $codigo = htmlspecialchars($datosComprobante['codigo'] ?? '-');
    $fecha_resultado_impresa = htmlspecialchars($datosComprobante['fecha_resultado_impresa'] ?? '-');
    $printModeClass = (string)($datosComprobante['print_mode_class'] ?? '');

    $html = '<!DOCTYPE html>'
        . '<html lang="es"><head><meta charset="UTF-8">'
        . '<style>'
        . '@page { size: letter portrait; margin: 6mm 8mm 10mm 8mm; }'
        . 'body { margin: 0; padding: 0; font-family: Arial, Helvetica, sans-serif; font-size: 11pt; color: #111; }'
        . '.hoja-carta { width: 100%; box-sizing: border-box; position: relative; }'
        . '.header-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }'
        . '.header-table td { vertical-align: top; }'
        . '.logo-part { width: 150px; text-align: left; }'
        . '.logo-part img { width: 130px; height: auto; }'
        . '.logo-text-fallback { font-size: 12px; font-weight: 700; text-align: center; margin-top: 18px; }'
        . '.header-info { text-align: center; }'
        . '.header-info .sup-title { font-size: 10pt; letter-spacing: 3px; font-weight: 700; margin: 22px 0 4px; }'
        . '.header-info .main-title { font-size: 28pt; font-weight: 900; margin: 0; line-height: 1; }'
        . '.header-info .slogan { font-size: 10pt; font-weight: 700; margin: 3px 0 2px; }'
        . '.header-info .meta { font-size: 9pt; margin: 0; }'
        . '.titulo-box { text-align: center; border-top: 2px solid #000; border-bottom: 2px solid #000; padding: 3px 0 4px; margin: 8px 0 6px; }'
        . '.titulo-box span { font-size: 16pt; font-weight: 700; text-decoration: underline; letter-spacing: 0.4px; }'
        . '.datos-paciente-linea { width: 100%; border-top: 2px solid #000; border-bottom: 2px solid #000; padding: 8px 0; margin: 0 0 10px; }'
        . '.datos-paciente-table { width: 100%; border-collapse: collapse; table-layout: fixed; }'
        . '.datos-paciente-table td { text-align: center; vertical-align: top; padding: 0 4px; }'
        . '.datos-paciente-table .label { font-size: 9.2pt; font-weight: 700; margin-bottom: 2px; }'
        . '.datos-paciente-table .value { font-size: 10.2pt; }'
        . '.tabla-reporte { width: 100%; border-collapse: collapse; margin: 0; table-layout: auto; }'
        . '.tabla-reporte th { border-bottom: 2px solid #000; padding: 8px 10px; font-size: 9pt; text-align: left; background-color: transparent; line-height: 1.2; }'
        . '.tabla-reporte td { padding: 6px 8px; border-bottom: 1px solid #d7d7d7; font-size: 8.8pt; line-height: 1.35; vertical-align: top; }'
        . '.print-resultado-valor { color: #111 !important; font-weight: 700; }'
        . '.print-exam-block { margin-bottom: 14px; }'
        . '.print-exam-title { text-align: center; font-size: 12pt; font-weight: 700; text-transform: uppercase; margin: 0 0 10px; border: 1px solid #000; padding: 6px 8px; letter-spacing: 0.4px; }'
        . '.compact-layout-table { width: 100%; border-collapse: separate; border-spacing: 8px 8px; }'
        . '.compact-layout-table td { vertical-align: top; padding: 0; border: none; }'
        . '.compact-left-column { width: 50%; }'
        . '.compact-right-column { width: 50%; }'
        . '.compact-section-stack .print-section-card { margin-bottom: 8px; }'
        . '.compact-section-stack .print-section-card:last-child { margin-bottom: 0; }'
        . '.compact-full-width-stack .print-section-card { margin-top: 8px; }'
        . '.compact-full-width-stack .print-section-card:first-child { margin-top: 0; }'
        . '.print-section-card { border: 1px solid #000; background: #fff; }'
        . '.print-section-card.full-width { width: 100%; }'
        . '.print-section-title { background: transparent !important; -webkit-print-color-adjust: exact; font-size: 10pt; font-weight: 700; text-align: center; text-transform: uppercase; padding: 5px 6px; border-bottom: 1px solid #000; line-height: 1.1; }'
        . '.empty-state { text-align: center; }'
        . '.firma-reporte { margin-top: 18px; text-align: center; width: 100%; }'
        . '.linea-firma { border-top: 2px solid #000; width: 210px; margin: 0 auto; padding-top: 7px; font-weight: bold; font-size: 10pt; line-height: 1.18; }'
        . '.linea-firma span { display: block; }'
        . '.compact-print .tabla-reporte { margin: 0; }'
        . '.compact-print .tabla-reporte th { border: 1px solid #000; padding: 3px 5px; font-size: 9pt; }'
        . '.compact-print .tabla-reporte td { border: 1px solid #000; padding: 2px 4px; font-size: 8.5pt; line-height: 1.08; }'
        . '.compact-print .header-info .main-title { font-size: 22pt; }'
        . '.compact-print .header-info .sup-title, .compact-print .header-info .slogan, .compact-print .header-info .meta { font-size: 9pt; }'
        . '.compact-print .logo-part { width: 130px; }'
        . '.compact-print .logo-part img { width: 110px; }'
        . '.compact-print .titulo-box span { font-size: 13pt; }'
        . '.compact-print .datos-paciente-linea { padding: 6px 0; margin-bottom: 8px; }'
        . '.compact-print .datos-paciente-table .label { font-size: 9pt; }'
        . '.compact-print .datos-paciente-table .value { font-size: 9.5pt; }'
        . '.compact-print .print-exam-title { font-size: 10.5pt; margin: 0 0 8px; padding: 4px 6px; }'
        . '.compact-print .print-section-title { font-size: 9pt; padding: 4px 5px; }'
        . '.compact-print .compact-layout-table { border-spacing: 6px 6px; }'
        . '.compact-print .compact-section-stack .print-section-card { margin-bottom: 6px; }'
        . '.compact-print .firma-reporte { margin-top: 24px; }'
        . '.compact-print .linea-firma { width: 220px; padding-top: 5px; font-size: 9.5pt; }'
        . '.compact-print .linea-firma span { font-size: 9pt !important; }'
        . '.firma-reporte .firma-linea-texto { margin: 6px auto 0; font-size: 10pt; line-height: 1.2; font-weight: 700; text-align: center; max-width: 320px; }'
        . '.firma-reporte .firma-linea-texto span { display: block; }'
        . '.compact-print .firma-reporte .firma-linea-texto { font-size: 9pt; max-width: 260px; }'
        . '</style></head><body>';

    $html .= '<div class="hoja-carta' . $printModeClass . '">';
    $html .= '<table class="header-table"><tr>';
    $html .= '<td class="logo-part">' . $logoHtml . '</td>';
    $html .= '<td class="header-info">';
    $html .= '<div class="sup-title">ESPECIALIDADES BIOCLINICAS</div>';
    $html .= '<div class="main-title">FUERTE CASTILLO</div>';
    $html .= '<div class="slogan">"SERVIMOS A FAVOR DE SU SALUD"</div>';
    $html .= '<div class="meta">RIF: V-13517816-7 | TELÉF: 0243-2355187 / 0424-3759210</div>';
    $html .= '</td>';
    $html .= '<td class="logo-part"></td>';
    $html .= '</tr></table>';

    $html .= '<div class="titulo-box"><span>RESULTADOS DE LABORATORIO</span></div>';
    $html .= '<div class="datos-paciente-linea">';
    $html .= '<table class="datos-paciente-table"><tr>';
    $html .= '<td style="width: 24%;"><div class="label">PACIENTE</div><div class="value">' . $paciente_full_esc . '</div></td>';
    $html .= '<td style="width: 18%;"><div class="label">C.I. / R.I.F.</div><div class="value">' . $cedula_impresa . '</div></td>';
    $html .= '<td style="width: 12%;"><div class="label">EDAD</div><div class="value">' . $edadPacienteImpresa . '</div></td>';
    $html .= '<td style="width: 10%;"><div class="label">GÉNERO</div><div class="value">' . $genero_inicial . '</div></td>';
    $html .= '<td style="width: 16%;"><div class="label">CÓDIGO</div><div class="value">' . $codigo . '</div></td>';
    $html .= '<td style="width: 20%;"><div class="label">FECHA</div><div class="value">' . $fecha_resultado_impresa . '</div></td>';
    $html .= '</tr></table>';
    $html .= '</div>';

    foreach ($bloquesResultados as $bloque) {
        $html .= '<div class="print-exam-block">';
        $html .= '<div class="print-exam-title">' . htmlspecialchars($bloque['examen_nombre'] ?? 'N/D') . '</div>';

        if (!empty($bloque['usa_diseno_compacto'])) {
            $html .= resultadosConstruirLayoutCompactoSecciones($bloque['detallesPorSeccion']);
        } else {
            $html .= '<table class="tabla-reporte"><tbody>';
            if (!empty($bloque['detalles'])) {
                $seccionActual = '';
                $configSeccion = null;
                foreach ($bloque['detalles'] as $d) {
                    $seccion = resultadosNormalizarSeccion($d['seccion'] ?? '');
                    if ($seccion !== $seccionActual) {
                        $itemsSeccion = $bloque['detallesPorSeccion'][$seccion] ?? [];
                        $configSeccion = resultadosObtenerConfiguracionColumnasSeccion($seccion, $itemsSeccion);
                        $html .= '<tr><td colspan="' . intval($configSeccion['total_columnas']) . '" style="background:#dbd7d7;font-weight:bold;text-transform:uppercase;-webkit-print-color-adjust:exact;">' . htmlspecialchars('Tipo de estudio: ' . $seccion) . '</td></tr>';
                        if ($configSeccion['colspan_valor'] === 1) {
                            $html .= '<tr><th style="width: 40%;">PARÁMETRO</th><th style="width: 20%; text-align:center;">RESULTADO</th>';
                            if ($configSeccion['mostrar_unidad']) {
                                $html .= '<th style="width: 15%; text-align:center;">UNIDAD</th>';
                            }
                            if ($configSeccion['mostrar_referencia']) {
                                $referenciaColspan = max(1, intval($configSeccion['colspan_referencia'] ?? 1));
                                $html .= '<th' . ($referenciaColspan > 1 ? ' colspan="' . $referenciaColspan . '"' : '') . ' style="width: 25%;">REFERENCIA</th>';
                            }
                            $html .= '</tr>';
                        } else {
                            $html .= '<tr><th style="width: 40%;">PARÁMETRO</th><th colspan="' . intval($configSeccion['colspan_valor']) . '" style="text-align:center;">RESULTADO</th></tr>';
                        }
                        $seccionActual = $seccion;
                    }

                    if ($configSeccion['colspan_valor'] === 1) {
                        $html .= '<tr><td style="font-weight:bold;">' . htmlspecialchars(resultadosTextoMayusculas($d['nombre'] ?? '')) . '</td><td class="print-resultado-valor" style="text-align:center;">' . htmlspecialchars($d['valor'] ?? '') . '</td>';
                        if ($configSeccion['mostrar_unidad']) {
                            $html .= '<td style="text-align:center;">' . htmlspecialchars($d['unidad'] ?? '') . '</td>';
                        }
                        if ($configSeccion['mostrar_referencia']) {
                            $referenciaColspan = max(1, intval($configSeccion['colspan_referencia'] ?? 1));
                            $html .= '<td' . ($referenciaColspan > 1 ? ' colspan="' . $referenciaColspan . '"' : '') . '>' . htmlspecialchars($d['rango_referencia'] ?? '') . '</td>';
                        }
                        $html .= '</tr>';
                    } else {
                        $html .= '<tr><td style="font-weight:bold;">' . htmlspecialchars(resultadosTextoMayusculas($d['nombre'] ?? '')) . '</td><td colspan="' . intval($configSeccion['colspan_valor']) . '" class="print-resultado-valor" style="text-align:center;">' . htmlspecialchars($d['valor'] ?? '') . '</td></tr>';
                    }
                }
            } else {
                $html .= '<tr><td colspan="4" class="empty-state">No hay resultados registrados para este examen.</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        $html .= '</div>';
    }

    $firmaDataUri = resultadosObtenerFirmaDataUri();
    $html .= '<div class="firma-reporte">';
    if ($firmaDataUri !== '') {
        $html .= '<img src="' . $firmaDataUri . '" alt="Firma y sello" style="max-width: 150px; width: 100%; height: auto; display: block; margin: 0 auto;">';
    } else {
        $html .= '<div class="linea-firma">Firma y sello</div>';
    }
    $html .= '<div class="firma-linea-texto">';
    $html .= '<span>Lcda. Deisys Castillo</span>';
    $html .= '<span>MSDS: 12569 / CNB: 031091</span>';
        $html .= '<span>C.I.: V-13517816</span>';

    $html .= '<span>Sello y Firma Autorizada</span>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div></body></html>';

    return $html;
}

function resultadosGenerarAdjuntoPdf($conexion, $resultado_id = 0, $muestra_id = 0) {
    $datosComprobante = resultadosObtenerDatosComprobante($conexion, $resultado_id, $muestra_id);
    if (isset($datosComprobante['error'])) {
        return $datosComprobante;
    }

    if (!resultadosCargarComposerAutoload()) {
        return ['error' => 'La librería para generar PDFs no está disponible.'];
    }

    $options = new Dompdf\Options();
    $options->set('defaultFont', 'DejaVu Sans');
    $options->set('defaultMediaType', 'print');
    $options->set('isRemoteEnabled', true);
    $options->set('isHtml5ParserEnabled', true);

    $dompdf = new Dompdf\Dompdf($options);
    $dompdf->loadHtml(resultadosConstruirHtmlAdjuntoPdf($datosComprobante), 'UTF-8');
    $dompdf->setPaper('letter', 'portrait');
    $dompdf->render();

    return [
        'pdf_binario' => $dompdf->output(),
        'nombre_archivo' => ($datosComprobante['nombre_pdf'] ?? 'resultado') . '.pdf',
        'datos' => $datosComprobante,
    ];
}

function resultadosEnviarCorreoPdf($conexion) {
    $resultado_id = intval($_GET['resultado_id'] ?? 0);
    $muestra_id = intval($_GET['muestra_id'] ?? 0);
    $filtrosEntrega = resultadosObtenerFiltrosEntregaRequest();
    $paginaEntrega = max(1, intval($_GET['pagina'] ?? 1));

    try {
        $pdfGenerado = resultadosGenerarAdjuntoPdf($conexion, $resultado_id, $muestra_id);
        if (isset($pdfGenerado['error'])) {
            throw new Exception($pdfGenerado['error']);
        }

        $datosComprobante = $pdfGenerado['datos'] ?? [];
        $emailPaciente = trim((string)($datosComprobante['email_paciente'] ?? ''));
        $nombrePaciente = trim((string)($datosComprobante['paciente_full'] ?? 'Paciente'));
        $codigo = trim((string)($datosComprobante['codigo'] ?? ''));
        $cedulaPaciente = trim((string)htmlspecialchars_decode((string)($datosComprobante['cedula_impresa'] ?? 'N/D'), ENT_QUOTES));
        $fechaResultado = trim((string)($datosComprobante['fecha_resultado_impresa'] ?? '-'));
        $examenesCorreo = [];

        foreach (($datosComprobante['bloquesResultados'] ?? []) as $bloqueCorreo) {
            $nombreExamenCorreo = trim((string)($bloqueCorreo['examen_nombre'] ?? ''));
            if ($nombreExamenCorreo !== '' && !in_array($nombreExamenCorreo, $examenesCorreo, true)) {
                $examenesCorreo[] = $nombreExamenCorreo;
            }
        }

        if (empty($examenesCorreo)) {
            $resumenExamenes = trim((string)($datosComprobante['examenResumenVista'] ?? ''));
            if ($resumenExamenes !== '') {
                $examenesCorreo = preg_split('/\s*\/\s*/', $resumenExamenes) ?: [];
                $examenesCorreo = array_values(array_filter(array_map('trim', $examenesCorreo), static function ($valor) {
                    return $valor !== '';
                }));
            }
        }

        $examenesHtml = '';
        $examenesTexto = 'N/D';
        if (!empty($examenesCorreo)) {
            $itemsHtml = array_map(static function ($examen) {
                return '<li style="margin:0 0 6px;">' . htmlspecialchars($examen, ENT_QUOTES, 'UTF-8') . '</li>';
            }, $examenesCorreo);
            $examenesHtml = '<ul style="margin:8px 0 0 18px;padding:0;color:#1f2937;">' . implode('', $itemsHtml) . '</ul>';
            $examenesTexto = '- ' . implode("\n- ", $examenesCorreo);
        }

        if ($emailPaciente === '') {
            throw new Exception('El paciente no tiene un correo registrado.');
        }
        if (!filter_var($emailPaciente, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('El correo del paciente no tiene un formato válido.');
        }
        if (function_exists('validarEmailPermitido') && !validarEmailPermitido($emailPaciente)) {
            throw new Exception('El correo del paciente no pertenece a un dominio permitido.');
        }

        require_once __DIR__ . '/../../includes/email_config.php';

        if (!function_exists('correoSmtpConfigurado') || !correoSmtpConfigurado()) {
            throw new Exception('El correo del laboratorio no esta configurado para envios SMTP. Configure includes/email_config.local.php o las variables LAB_EMAIL_HOST, LAB_EMAIL_PORT, LAB_EMAIL_USERNAME, LAB_EMAIL_PASSWORD, LAB_EMAIL_FROM y LAB_EMAIL_FROM_NAME.');
        }

        $mail = configurarPHPMailer();
        if (!$mail) {
            throw new Exception('No se pudo inicializar el servicio de correo.');
        }

        $logoPath = __DIR__ . '/../../assets/logo/logo.png';
        if (file_exists($logoPath)) {
            $mail->AddEmbeddedImage($logoPath, 'logo_resultado_mail', 'logo_resultado_mail.png');
        }

        $mail->addAddress($emailPaciente, $nombrePaciente);
        $mail->isHTML(true);
        $mail->Subject = 'Resultados de laboratorio - ' . ($codigo !== '' ? $codigo : 'Paciente');

        $logoHtml = file_exists($logoPath)
            ? '<img src="cid:logo_resultado_mail" alt="Laboratorio Fuerte Castillo" style="max-width:220px;height:auto;">'
            : '<h2 style="margin:0;color:#0f4c81;">Laboratorio Fuerte Castillo</h2>';

        $mail->Body = "
        <!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        </head>
        <body style='margin:0;padding:24px;background:#f4f7fb;font-family:Arial, Helvetica, sans-serif;font-size:15px;color:#1f2937;'>
            <div style='max-width:680px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #dbe5f0;'>
                <div style='padding:24px;text-align:center;background:#eff6ff;border-bottom:1px solid #dbe5f0;'>
                    {$logoHtml}
                    <div style='margin-top:10px;font-size:22px;font-weight:700;color:#0f4c81;'>Resultados de laboratorio</div>
                </div>
                <div style='padding:24px;'>
                    <p style='margin-top:0;'>Hola <strong>" . htmlspecialchars($nombrePaciente, ENT_QUOTES, 'UTF-8') . "</strong>,</p>
                    <p>Adjuntamos en formato PDF sus resultados de laboratorio correspondientes al código <strong>" . htmlspecialchars($codigo !== '' ? $codigo : 'N/D', ENT_QUOTES, 'UTF-8') . "</strong>.</p>
                    <div style='margin:16px 0;padding:16px 18px;background:#f8fbff;border:1px solid #dbe5f0;border-radius:10px;'>
                        <div style='margin-bottom:8px;'><strong>Cédula:</strong> " . htmlspecialchars($cedulaPaciente !== '' ? $cedulaPaciente : 'N/D', ENT_QUOTES, 'UTF-8') . "</div>
                        <div style='margin-bottom:8px;'><strong>Fecha:</strong> " . htmlspecialchars($fechaResultado !== '' ? $fechaResultado : '-', ENT_QUOTES, 'UTF-8') . "</div>
                        <div><strong>Exámenes:</strong>" . $examenesHtml . "</div>
                    </div>
                    <p style='margin-bottom:0;'>Si necesita una nueva impresión o tiene dudas sobre el reporte, comuníquese con el laboratorio.</p>
                </div>
                <div style='padding:18px 24px;background:#0f4c81;color:#ffffff;font-size:13px;'>
                    Especialidades Bioclínicas Fuerte Castillo<br>
                    Este es un mensaje automático, por favor no responder a este correo.
                </div>
            </div>
        </body>
        </html>";

        $mail->AltBody = "Hola {$nombrePaciente},\n\nAdjuntamos sus resultados de laboratorio en formato PDF.\nCódigo: " . ($codigo !== '' ? $codigo : 'N/D') . "\nCédula: " . ($cedulaPaciente !== '' ? $cedulaPaciente : 'N/D') . "\nFecha: " . ($fechaResultado !== '' ? $fechaResultado : '-') . "\nExámenes:\n" . $examenesTexto . "\n\nLaboratorio Fuerte Castillo.";
        $mail->addStringAttachment($pdfGenerado['pdf_binario'], $pdfGenerado['nombre_archivo'], 'base64', 'application/pdf');

        if (!$mail->send()) {
            throw new Exception('No se pudo enviar el correo: ' . $mail->ErrorInfo);
        }

        $user_id = $_SESSION['user_id'] ?? ($_SESSION['id'] ?? 1);
        $user_name = getCurrentUserName($conexion, $user_id);
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        $muestraIdAudit = intval($datosComprobante['muestra_id'] ?? $muestra_id);
        $desc = 'Resultados enviados por correo a ' . $emailPaciente;
        $stmtAudit = $conexion->prepare("INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'resultados', 'enviar_correo', 'muestra', ?, ?, 1, 'enviado', ?)");
        if ($stmtAudit) {
            $stmtAudit->bind_param('isiss', $user_id, $user_name, $muestraIdAudit, $desc, $ip_address);
            $stmtAudit->execute();
        }

        $_SESSION['muestra_flash'] = ['icon' => 'success', 'title' => 'Correo enviado', 'text' => 'Los resultados fueron enviados al correo del paciente.'];
    } catch (Exception $e) {
        $_SESSION['muestra_flash'] = ['icon' => 'error', 'title' => 'Error', 'text' => $e->getMessage()];
    }

    resultadosRedirect(resultadosConstruirUrlEntrega($paginaEntrega, $filtrosEntrega));
}

function resultadosLimpiarObservacionesTexto($texto) {
    $texto = trim((string)$texto);
    $texto = preg_replace('/muestra_examen_id:\d+\s*/', '', $texto);
    $texto = preg_replace('/\|\s*muestra_examen_id:\d+/', '', $texto);
    $texto = preg_replace('/muestra_examen_id:\d+\s*\|/', '', $texto);
    $texto = trim((string)$texto, " |\t\n\r\0\x0B");
    return $texto;
}

function resultadosFormatearEdadPaciente($fechaNacimiento, $edadGuardada = null) {
    if (!empty($fechaNacimiento)) {
        try {
            $fn = new DateTime((string)$fechaNacimiento);
            $hoy = new DateTime();
            $dif = $hoy->diff($fn);

            if ($dif->y >= 1) {
                return $dif->y . ' año' . ($dif->y === 1 ? '' : 's');
            }

            if ($dif->m >= 1) {
                return $dif->m . ' mes' . ($dif->m === 1 ? '' : 'es');
            }

            return '0 meses';
        } catch (Exception $e) {
        }
    }

    if ($edadGuardada !== null && $edadGuardada !== '') {
        return intval($edadGuardada) . ' años';
    }

    return 'N/D';
}

function resultadosObtenerDetallesResultado($conexion, $resultadoId) {
    $detalles = [];
    $usaCampoSeccion = resultadosTieneCampoSeccion($conexion);
    $sql = $usaCampoSeccion
        ? "SELECT se.nombre, rd.valor, se.unidad, se.rango_referencia, COALESCE(NULLIF(se.seccion, ''), 'General') AS seccion
           FROM resultados_detalles rd
           INNER JOIN estudios_examenes se ON se.id = rd.estudio_id
           WHERE rd.resultado_id = ?
           ORDER BY CASE WHEN se.seccion IS NULL OR se.seccion = '' THEN 0 ELSE 1 END, se.seccion ASC, se.orden ASC, se.nombre ASC"
        : "SELECT se.nombre, rd.valor, se.unidad, se.rango_referencia, 'General' AS seccion
           FROM resultados_detalles rd
           INNER JOIN estudios_examenes se ON se.id = rd.estudio_id
           WHERE rd.resultado_id = ?
           ORDER BY se.orden ASC, se.nombre ASC";

    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        return $detalles;
    }

    $stmt->bind_param('i', $resultadoId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $detalles[] = $row;
    }

    return $detalles;
}

function resultadosEsSeccionGeneral($seccion) {
    return strtolower(resultadosNormalizarSeccion($seccion)) === 'general';
}

function resultadosEsSeccionDiferencial($seccion) {
    return strcasecmp(resultadosNormalizarSeccion($seccion), 'Diferencial') === 0;
}

function resultadosValorEsPlaceholder($valor) {
    $valor = trim((string)$valor);
    if ($valor === '') {
        return true;
    }

    if (function_exists('mb_strtoupper')) {
        $normalizado = mb_strtoupper($valor, 'UTF-8');
    } else {
        $normalizado = strtoupper($valor);
    }

    $normalizado = preg_replace('/\s+/', '', $normalizado);
    $normalizado = str_replace(['.', ','], '', $normalizado);

    return in_array($normalizado, ['', '-', '--', '---', 'N/A', 'NA', 'N/D', 'ND', 'NOAPLICA', 'NOAPLICABLE'], true);
}

function resultadosObtenerConfiguracionColumnasSeccion($seccion, $items = []) {
    if (resultadosEsSeccionDiferencial($seccion)) {
        return [
            'mostrar_unidad' => false,
            'mostrar_referencia' => true,
            'colspan_referencia' => 2,
            'total_columnas' => 4,
            'colspan_valor' => 1,
        ];
    }

    if (!resultadosEsSeccionGeneral($seccion)) {
        return [
            'mostrar_unidad' => false,
            'mostrar_referencia' => false,
            'colspan_referencia' => 0,
            'total_columnas' => 4,
            'colspan_valor' => 3,
        ];
    }

    $mostrarUnidad = empty($items);
    $mostrarReferencia = empty($items);

    foreach ($items as $item) {
        if (!$mostrarUnidad && !resultadosValorEsPlaceholder($item['unidad'] ?? '')) {
            $mostrarUnidad = true;
        }
        if (!$mostrarReferencia && !resultadosValorEsPlaceholder($item['rango_referencia'] ?? '')) {
            $mostrarReferencia = true;
        }
    }

    return [
        'mostrar_unidad' => $mostrarUnidad,
        'mostrar_referencia' => $mostrarReferencia,
        'colspan_referencia' => $mostrarReferencia ? 1 : 0,
        'total_columnas' => 2 + ($mostrarUnidad ? 1 : 0) + ($mostrarReferencia ? 1 : 0),
        'colspan_valor' => 1,
    ];
}

function resultadosRenderFilaSeccion($seccion, $colspan, $style = '') {
    $styleFinal = $style !== '' ? $style : 'background:#f8fafc;font-weight:700;text-transform:uppercase;';
    $titulo = 'Tipo de estudio: ' . resultadosNormalizarSeccion($seccion);
    return '<tr><td colspan="' . intval($colspan) . '" style="' . $styleFinal . '">' . htmlspecialchars($titulo) . '</td></tr>';
}

function resultadosRenderCabeceraColumnas($seccion, $itemsOrStyle = [], $style = '') {
    $items = is_string($itemsOrStyle) ? [] : $itemsOrStyle;
    $estilo = is_string($itemsOrStyle) ? $itemsOrStyle : ($style !== '' ? $style : 'background:#edf2f7;font-weight:700;');
    $config = resultadosObtenerConfiguracionColumnasSeccion($seccion, $items);

    if ($config['colspan_valor'] === 1) {
        $html = '<tr>'
            . '<td style="' . $estilo . '">Parámetro</td>'
            . '<td style="' . $estilo . '">Valor</td>';

        if ($config['mostrar_unidad']) {
            $html .= '<td style="' . $estilo . '">Unidad</td>';
        }

        if ($config['mostrar_referencia']) {
            $referenciaColspan = max(1, intval($config['colspan_referencia'] ?? 1));
            $html .= '<td' . ($referenciaColspan > 1 ? ' colspan="' . $referenciaColspan . '"' : '') . ' style="' . $estilo . '">Referencia</td>';
        }

        $html .= '</tr>';

        return $html;
    }

    return '<tr>'
        . '<td style="' . $estilo . '">Parámetro</td>'
        . '<td colspan="' . intval($config['colspan_valor']) . '" style="' . $estilo . '">Valor</td>'
        . '</tr>';
}

function resultadosAgruparDetallesPorSeccion($detalles) {
    $grupos = [];

    foreach ($detalles as $detalle) {
        $seccion = resultadosNormalizarSeccion($detalle['seccion'] ?? '');
        if (!isset($grupos[$seccion])) {
            $grupos[$seccion] = [];
        }
        $grupos[$seccion][] = $detalle;
    }

    return $grupos;
}

function resultadosContarSeccionesNoGenerales($detallesPorSeccion) {
    $cantidad = 0;

    foreach ($detallesPorSeccion as $seccion => $_items) {
        if (!resultadosEsSeccionGeneral($seccion)) {
            $cantidad++;
        }
    }

    return $cantidad;
}

function resultadosDebeMostrarSeccionesEnDosColumnas($detallesPorSeccion) {
    if (count($detallesPorSeccion) !== 2) {
        return false;
    }

    $nombresSecciones = array_map('mb_strtolower', array_keys($detallesPorSeccion));
    $macro = ['macroscópico', 'macroscopico'];
    $micro = ['microscópico', 'microscopico'];

    $tieneMacro = false;
    $tieneMicro = false;
    foreach ($nombresSecciones as $seccion) {
        if (in_array($seccion, $macro, true)) {
            $tieneMacro = true;
        }
        if (in_array($seccion, $micro, true)) {
            $tieneMicro = true;
        }
    }
    if ($tieneMacro && $tieneMicro) {
        return true;
    }

    // Comportamiento anterior: si hay una sección General
    foreach ($nombresSecciones as $seccion) {
        if ($seccion === 'general') {
            return true;
        }
    }
    return false;
}

function resultadosDebeUsarDisenoCompacto($detallesPorSeccion) {
    return resultadosContarSeccionesNoGenerales($detallesPorSeccion) > 1
        || resultadosDebeMostrarSeccionesEnDosColumnas($detallesPorSeccion);
}

function resultadosOrdenarSeccionesImpresionCompacta($detallesPorSeccion) {
    $ordenPreferido = ['General', 'Macroscópico', 'Macroscopico', 'Químico', 'Quimico', 'Microscópico', 'Microscopico'];
    $seccionesOrdenadas = [];

    foreach ($ordenPreferido as $nombreSeccion) {
        foreach ($detallesPorSeccion as $seccion => $items) {
            if (!array_key_exists($seccion, $seccionesOrdenadas) && strcasecmp($seccion, $nombreSeccion) === 0) {
                $seccionesOrdenadas[$seccion] = $items;
            }
        }
    }

    foreach ($detallesPorSeccion as $seccion => $items) {
        if (!array_key_exists($seccion, $seccionesOrdenadas)) {
            $seccionesOrdenadas[$seccion] = $items;
        }
    }

    return $seccionesOrdenadas;
}

function resultadosEsSeccionMacroscopica($seccion) {
    return strcasecmp($seccion, 'Macroscópico') === 0 || strcasecmp($seccion, 'Macroscopico') === 0;
}

function resultadosEsSeccionQuimica($seccion) {
    return strcasecmp($seccion, 'Químico') === 0 || strcasecmp($seccion, 'Quimico') === 0;
}

function resultadosEsSeccionMicroscopica($seccion) {
    return strcasecmp($seccion, 'Microscópico') === 0 || strcasecmp($seccion, 'Microscopico') === 0;
}

function resultadosConstruirTarjetaCompactaSeccion($seccion, $itemsSeccion) {
    $sectionClass = '';
    if (resultadosEsSeccionMacroscopica($seccion)) {
        $sectionClass = ' section-macroscopico';
    } elseif (resultadosEsSeccionQuimica($seccion)) {
        $sectionClass = ' section-quimico';
    } elseif (resultadosEsSeccionMicroscopica($seccion)) {
        $sectionClass = ' section-microscopico';
    }

    $html = '<div class="print-section-card' . $sectionClass . '">';
    $html .= '<div class="print-section-title">' . htmlspecialchars('Tipo de estudio: ' . $seccion) . '</div>';
    $html .= '<table class="tabla-reporte"><tbody>';

    $configSeccion = resultadosObtenerConfiguracionColumnasSeccion($seccion, $itemsSeccion);
    if ($configSeccion['colspan_valor'] === 1) {
        $html .= '<tr><th style="width: 38%;">PARÁMETRO</th><th style="width: 22%; text-align:center;">RESULTADO</th>';
        if ($configSeccion['mostrar_unidad']) {
            $html .= '<th style="width: 15%; text-align:center;">UNIDAD</th>';
        }
        if ($configSeccion['mostrar_referencia']) {
            $referenciaColspan = max(1, intval($configSeccion['colspan_referencia'] ?? 1));
            $html .= '<th' . ($referenciaColspan > 1 ? ' colspan="' . $referenciaColspan . '"' : '') . ' style="width: 25%;">REFERENCIA</th>';
        }
        $html .= '</tr>';
    } else {
        $html .= '<tr><th style="width: 52%;">PARÁMETRO</th><th style="width: 48%; text-align:center;">RESULTADO</th></tr>';
    }

    foreach ($itemsSeccion as $detalle) {
        if ($configSeccion['colspan_valor'] === 1) {
            $html .= '<tr><td style="font-weight:bold;">' . htmlspecialchars(resultadosTextoMayusculas($detalle['nombre'] ?? '')) . '</td><td class="print-resultado-valor" style="text-align:center;">' . htmlspecialchars($detalle['valor'] ?? '') . '</td>';
            if ($configSeccion['mostrar_unidad']) {
                $html .= '<td style="text-align:center;">' . htmlspecialchars($detalle['unidad'] ?? '') . '</td>';
            }
            if ($configSeccion['mostrar_referencia']) {
                $referenciaColspan = max(1, intval($configSeccion['colspan_referencia'] ?? 1));
                $html .= '<td' . ($referenciaColspan > 1 ? ' colspan="' . $referenciaColspan . '"' : '') . '>' . htmlspecialchars($detalle['rango_referencia'] ?? '') . '</td>';
            }
            $html .= '</tr>';
        } else {
            $html .= '<tr><td style="font-weight:bold;">' . htmlspecialchars(resultadosTextoMayusculas($detalle['nombre'] ?? '')) . '</td><td class="print-resultado-valor" style="text-align:center;">' . htmlspecialchars($detalle['valor'] ?? '') . '</td></tr>';
        }
    }

    $html .= '</tbody></table></div>';

    return $html;
}

function resultadosConstruirLayoutCompactoSecciones($detallesPorSeccion) {
    if (empty($detallesPorSeccion)) {
        return '<div class="print-section-card full-width"><table class="tabla-reporte"><tbody><tr><td class="empty-state">No hay resultados registrados para este examen.</td></tr></tbody></table></div>';
    }

    $seccionesCompactas = resultadosOrdenarSeccionesImpresionCompacta($detallesPorSeccion);

    if (resultadosDebeMostrarSeccionesEnDosColumnas($seccionesCompactas)) {
        $tarjetas = [];
        foreach ($seccionesCompactas as $seccion => $itemsSeccion) {
            $tarjetas[] = resultadosConstruirTarjetaCompactaSeccion($seccion, $itemsSeccion);
        }

        return '<table class="compact-layout-table"><tr>'
            . '<td class="compact-left-column"><div class="compact-section-stack">' . ($tarjetas[0] ?? '') . '</div></td>'
            . '<td class="compact-right-column"><div class="compact-section-stack">' . ($tarjetas[1] ?? '') . '</div></td>'
            . '</tr></table>';
    }

    $columnaIzquierda = [];
    $columnaDerecha = [];
    $seccionesFilaInferior = [];
    $seccionesCompletas = [];

    foreach ($seccionesCompactas as $seccion => $itemsSeccion) {
        $tarjeta = resultadosConstruirTarjetaCompactaSeccion($seccion, $itemsSeccion);

        if (resultadosEsSeccionGeneral($seccion)) {
            $seccionesCompletas[] = $tarjeta;
            continue;
        }

        if (resultadosEsSeccionMicroscopica($seccion)) {
            $seccionesFilaInferior[] = $tarjeta;
            continue;
        }

        if (resultadosEsSeccionMacroscopica($seccion)) {
            $columnaIzquierda[] = $tarjeta;
            continue;
        }

        if (resultadosEsSeccionQuimica($seccion)) {
            $columnaDerecha[] = $tarjeta;
            continue;
        }

        if (count($columnaIzquierda) <= count($columnaDerecha)) {
            $columnaIzquierda[] = $tarjeta;
        } else {
            $columnaDerecha[] = $tarjeta;
        }
    }

    $html = '';

    if (!empty($columnaIzquierda) || !empty($columnaDerecha)) {
        $html .= '<table class="compact-layout-table"><tr>';

        if (!empty($columnaIzquierda) && !empty($columnaDerecha)) {
            $html .= '<td class="compact-left-column"><div class="compact-section-stack">' . implode('', $columnaIzquierda) . '</div></td>';
            $html .= '<td class="compact-right-column"><div class="compact-section-stack">' . implode('', $columnaDerecha) . '</div></td>';
        } elseif (!empty($columnaIzquierda)) {
            $html .= '<td colspan="2"><div class="compact-section-stack">' . implode('', $columnaIzquierda) . '</div></td>';
        } else {
            $html .= '<td colspan="2"><div class="compact-section-stack">' . implode('', $columnaDerecha) . '</div></td>';
        }

        $html .= '</tr></table>';
    }

    if (!empty($seccionesFilaInferior)) {
        $html .= '<div class="compact-full-width-stack">' . implode('', $seccionesFilaInferior) . '</div>';
    }

    if (!empty($seccionesCompletas)) {
        $html .= '<div class="compact-full-width-stack">' . implode('', $seccionesCompletas) . '</div>';
    }

    return $html;
}

function resultadosCargarConsumosInventario($conexion, $muestra_examen_id) {
    $consumos = [];
    $stmtCons = $conexion->prepare("SELECT ec.id, ec.inventario_id, ec.cantidad_estimada, ec.cantidad_total,
                                           i.codigo, i.nombre_insumo, i.unidad_medida, i.stock_actual
                                    FROM examen_inventario_consumo ec
                                    INNER JOIN inventario i ON i.id = ec.inventario_id
                                    WHERE ec.muestra_examen_id = ?
                                    ORDER BY i.nombre_insumo ASC");

    if (!$stmtCons) {
        return $consumos;
    }

    $stmtCons->bind_param('i', $muestra_examen_id);
    $stmtCons->execute();
    $resCons = $stmtCons->get_result();
    while ($c = $resCons->fetch_assoc()) {
        $consumos[] = $c;
    }

    return $consumos;
}

function resultadosObtenerExamenIdsRelacionados($conexion, $examenId, $examenNombre = '') {
    $ids = [];
    $examenId = intval($examenId);

    if ($examenId > 0) {
        $ids[] = $examenId;
    }

    $nombre = trim((string)$examenNombre);
    if ($nombre === '' && $examenId > 0) {
        $stmtNombre = $conexion->prepare("SELECT nombre FROM examenes WHERE id = ? LIMIT 1");
        if ($stmtNombre) {
            $stmtNombre->bind_param('i', $examenId);
            $stmtNombre->execute();
            $rowNombre = $stmtNombre->get_result()->fetch_assoc();
            $nombre = trim((string)($rowNombre['nombre'] ?? ''));
        }
    }

    if ($nombre !== '') {
        $stmtIds = $conexion->prepare("SELECT id FROM examenes WHERE nombre = ? ORDER BY id ASC");
        if ($stmtIds) {
            $stmtIds->bind_param('s', $nombre);
            $stmtIds->execute();
            $resIds = $stmtIds->get_result();
            while ($rowId = $resIds->fetch_assoc()) {
                $altId = intval($rowId['id'] ?? 0);
                if ($altId > 0 && !in_array($altId, $ids, true)) {
                    $ids[] = $altId;
                }
            }
        }
    }

    return $ids;
}

function resultadosCargarParametrosExamen($conexion, $examenId, $usaCampoSeccion, $examenNombre = '') {
    $parametros = [];
    $examenIds = resultadosObtenerExamenIdsRelacionados($conexion, $examenId, $examenNombre);
    $consultas = $usaCampoSeccion
        ? [
            "SELECT id, nombre, unidad, rango_referencia, COALESCE(NULLIF(seccion, ''), 'General') AS seccion FROM estudios_examenes WHERE examen_id = ? AND activo = 1 ORDER BY CASE WHEN seccion IS NULL OR seccion = '' THEN 0 ELSE 1 END, seccion ASC, orden ASC, nombre ASC",
            "SELECT id, nombre, unidad, rango_referencia, COALESCE(NULLIF(seccion, ''), 'General') AS seccion FROM estudios_examenes WHERE examen_id = ? ORDER BY CASE WHEN seccion IS NULL OR seccion = '' THEN 0 ELSE 1 END, seccion ASC, orden ASC, nombre ASC",
        ]
        : [
            "SELECT id, nombre, unidad, rango_referencia, 'General' AS seccion FROM estudios_examenes WHERE examen_id = ? AND activo = 1 ORDER BY orden ASC, nombre ASC",
            "SELECT id, nombre, unidad, rango_referencia, 'General' AS seccion FROM estudios_examenes WHERE examen_id = ? ORDER BY orden ASC, nombre ASC",
        ];

    foreach ($examenIds as $examenIdActual) {
        foreach ($consultas as $sql) {
            $stmt = $conexion->prepare($sql);
            if (!$stmt) {
                continue;
            }

            $stmt->bind_param('i', $examenIdActual);
            $stmt->execute();
            $res = $stmt->get_result();

            while ($row = $res->fetch_assoc()) {
                $parametros[] = $row;
            }

            if (!empty($parametros)) {
                break;
            }
        }

        if (!empty($parametros)) {
            break;
        }
    }

    return $parametros;
}

function resultadosCargarRelacionesInventarioExamen($conexion, $examen_id, $examenNombre = '') {
    $relaciones = [];
    $examenIds = resultadosObtenerExamenIdsRelacionados($conexion, $examen_id, $examenNombre);
    $consultas = [
        "SELECT ei.inventario_id, ei.cantidad_estimada, i.nombre_insumo
         FROM examen_inventario ei
         INNER JOIN inventario i ON i.id = ei.inventario_id
         WHERE ei.examen_id = ? AND ei.activo = 1
         ORDER BY i.nombre_insumo ASC",
        "SELECT ei.inventario_id, ei.cantidad_estimada, i.nombre_insumo
         FROM examen_inventario ei
         INNER JOIN inventario i ON i.id = ei.inventario_id
         WHERE ei.examen_id = ?
         ORDER BY i.nombre_insumo ASC",
    ];

    foreach ($examenIds as $examenIdActual) {
        foreach ($consultas as $sql) {
            $stmt = $conexion->prepare($sql);
            if (!$stmt) {
                continue;
            }

            $stmt->bind_param('i', $examenIdActual);
            $stmt->execute();
            $res = $stmt->get_result();

            while ($row = $res->fetch_assoc()) {
                $relaciones[] = $row;
            }

            if (!empty($relaciones)) {
                break;
            }
        }

        if (!empty($relaciones)) {
            break;
        }
    }

    return $relaciones;
}

function resultadosSincronizarConsumosInventario($conexion, $muestra_examen_id, $examen_id, $examenNombre = '') {
    $consumos = resultadosCargarConsumosInventario($conexion, $muestra_examen_id);
    $existentesPorInventario = [];

    foreach ($consumos as $consumo) {
        $existentesPorInventario[intval($consumo['inventario_id'] ?? 0)] = true;
    }

    $relacionesFaltantes = [];
    foreach (resultadosCargarRelacionesInventarioExamen($conexion, $examen_id, $examenNombre) as $rel) {
        $inventarioId = intval($rel['inventario_id'] ?? 0);
        $cantidadEstimada = floatval($rel['cantidad_estimada'] ?? 0);
        if ($inventarioId <= 0 || $cantidadEstimada <= 0) {
            continue;
        }
        if (!isset($existentesPorInventario[$inventarioId])) {
            $relacionesFaltantes[] = $rel;
        }
    }

    if (empty($relacionesFaltantes)) {
        return [
            'consumos' => $consumos,
            'syncError' => null,
        ];
    }

    $conexion->begin_transaction();

    try {
        foreach ($relacionesFaltantes as $rel) {
            $inventarioId = intval($rel['inventario_id']);
            $cantidadEstimada = floatval($rel['cantidad_estimada']);
            $nombreInsumo = (string)($rel['nombre_insumo'] ?? ('ID ' . $inventarioId));
            $estadoConsumo = 'estimado';
            $descuentoAplicado = 0;

            $stmtInsConsumo = $conexion->prepare("INSERT INTO examen_inventario_consumo
                (muestra_examen_id, resultado_id, examen_id, inventario_id, cantidad_estimada, cantidad_total, descuento_inicial_aplicado, estado)
                VALUES (?, NULL, ?, ?, ?, ?, ?, ?)");
            if (!$stmtInsConsumo) {
                throw new Exception('No se pudo preparar la sincronización de consumos de inventario.');
            }

            $stmtInsConsumo->bind_param('iiiddis', $muestra_examen_id, $examen_id, $inventarioId, $cantidadEstimada, $cantidadEstimada, $descuentoAplicado, $estadoConsumo);
            if (!$stmtInsConsumo->execute()) {
                throw new Exception('No se pudo registrar el consumo estimado para el implemento ' . $nombreInsumo . '.');
            }

            $consumoId = intval($stmtInsConsumo->insert_id);

            $stmtDesc = $conexion->prepare("UPDATE inventario SET stock_actual = stock_actual - ? WHERE id = ? AND stock_actual >= ?");
            if (!$stmtDesc) {
                throw new Exception('No se pudo preparar el descuento de inventario.');
            }

            $stmtDesc->bind_param('did', $cantidadEstimada, $inventarioId, $cantidadEstimada);
            $stmtDesc->execute();
            if ($stmtDesc->affected_rows === 0) {
                throw new Exception('Stock insuficiente para sincronizar el implemento ' . $nombreInsumo . '.');
            }

            $descuentoAplicado = 1;
            $stmtFlag = $conexion->prepare("UPDATE examen_inventario_consumo SET descuento_inicial_aplicado = ? WHERE id = ?");
            if (!$stmtFlag) {
                throw new Exception('No se pudo actualizar la bandera de descuento inicial.');
            }

            $stmtFlag->bind_param('ii', $descuentoAplicado, $consumoId);
            if (!$stmtFlag->execute()) {
                throw new Exception('No se pudo marcar el descuento inicial del implemento ' . $nombreInsumo . '.');
            }
        }

        $conexion->commit();

        return [
            'consumos' => resultadosCargarConsumosInventario($conexion, $muestra_examen_id),
            'syncError' => null,
        ];
    } catch (Exception $e) {
        $conexion->rollback();

        return [
            'consumos' => $consumos,
            'syncError' => $e->getMessage(),
        ];
    }
}

function resultadosObtenerSubmuestrasIngreso($conexion, $muestraId = 0, $filtrosIngreso = null) {
    $registros = [];
    if ($filtrosIngreso === null) {
        $filtrosIngreso = resultadosObtenerFiltrosIngresoRequest();
    }

    $sqlMuestraExamenId = resultadosSqlExtraerMuestraExamenId('r2.observaciones');
    $sqlFechaIngreso = "DATE(COALESCE(me.fecha_recoleccion, m.created_at))";

    $sql = "SELECT
                me.id AS muestra_examen_id,
                me.muestra_id,
                me.estado,
                r.id AS resultado_id,
                r.estado AS resultado_estado,
                m.codigo,
                p.nombre,
                p.apellido,
                p.cedula,
                p.tipo_persona,
                e.nombre AS examen_nombre,
                me.tipo_muestra,
                me.fecha_recoleccion
            FROM muestra_examenes me
            INNER JOIN muestras m ON m.id = me.muestra_id
            INNER JOIN pacientes p ON p.id = m.paciente_id
            INNER JOIN examenes e ON e.id = me.examen_id
            LEFT JOIN resultados r ON r.id = (
                SELECT MAX(r2.id)
                FROM resultados r2
                WHERE r2.muestra_id = me.muestra_id
                    AND {$sqlMuestraExamenId} = me.id
            )
            WHERE me.estado = 'pendiente'
                AND (r.id IS NULL OR r.estado IN ('pendiente', 'rechazado'))";

    $params = [];
    $types = '';

    $busquedaFiltro = trim((string)($filtrosIngreso['busqueda'] ?? ''));
    if ($busquedaFiltro !== '') {
        $busquedaNormalizada = preg_replace('/\D+/', '', $busquedaFiltro);
        if ($busquedaNormalizada === '') {
            $busquedaNormalizada = $busquedaFiltro;
        }

        $sql .= " AND (m.codigo LIKE ? OR p.cedula LIKE ? OR p.nombre LIKE ? OR p.apellido LIKE ? OR e.nombre LIKE ?)";
        $busquedaLike = '%' . $busquedaFiltro . '%';
        $cedulaLike = '%' . $busquedaNormalizada . '%';
        $params[] = $busquedaLike;
        $params[] = $cedulaLike;
        $params[] = $busquedaLike;
        $params[] = $busquedaLike;
        $params[] = $busquedaLike;
        $types .= 'sssss';
    }

    if (($filtrosIngreso['fecha'] ?? '') !== '') {
        $sql .= " AND {$sqlFechaIngreso} = ?";
        $params[] = $filtrosIngreso['fecha'];
        $types .= 's';
    }

    if (($filtrosIngreso['fecha_desde'] ?? '') !== '') {
        $sql .= " AND {$sqlFechaIngreso} >= ?";
        $params[] = $filtrosIngreso['fecha_desde'];
        $types .= 's';
    }

    if (($filtrosIngreso['fecha_hasta'] ?? '') !== '') {
        $sql .= " AND {$sqlFechaIngreso} <= ?";
        $params[] = $filtrosIngreso['fecha_hasta'];
        $types .= 's';
    }

    if ($muestraId > 0) {
        $sql .= " AND me.muestra_id = ?";
        $params[] = $muestraId;
        $types .= 'i';
    }

    $sql .= " ORDER BY m.created_at ASC, me.id ASC";

    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        return $registros;
    }

    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $registros[] = $row;
    }

    return $registros;
}

function listResultadosHome($conexion) {
    renderResultadosFlash();
    resultadosRepararVinculosResultadosPorEstado($conexion, ['pendiente', 'rechazado']);
    $filtrosIngreso = resultadosObtenerFiltrosIngresoRequest();
    $registros = resultadosObtenerSubmuestrasIngreso($conexion, 0, $filtrosIngreso);

    $valorBusqueda = htmlspecialchars($filtrosIngreso['busqueda'], ENT_QUOTES, 'UTF-8');
    $valorFecha = htmlspecialchars($filtrosIngreso['fecha'], ENT_QUOTES, 'UTF-8');
    $valorFechaDesde = htmlspecialchars($filtrosIngreso['fecha_desde'], ENT_QUOTES, 'UTF-8');
    $valorFechaHasta = htmlspecialchars($filtrosIngreso['fecha_hasta'], ENT_QUOTES, 'UTF-8');
    $urlLimpiarFiltros = htmlspecialchars(resultadosConstruirUrlIngreso([], []), ENT_QUOTES, 'UTF-8');
    $hayFiltrosIngresoActivos = in_array(true, array_map(static function ($valor) {
        return $valor !== '';
    }, $filtrosIngreso), true);

        echo '<div class="users-container">
            <div class="page-header" style="display:grid;grid-template-columns:1fr auto 1fr;align-items:center;column-gap:12px;"><a href="?page=dashboard&section=resultados" class="btn btn-secondary" style="justify-self:start;"><i class="fas fa-arrow-left"></i> Volver</a><h2 style="margin:0;justify-content:center;text-align:center;"><i class="fas fa-flask"></i> Sub-muestras para Ingreso</h2><span aria-hidden="true"></span></div>';

    echo '<form method="GET" style="margin-bottom:18px;">
            <input type="hidden" name="page" value="dashboard">
            <input type="hidden" name="section" value="resultados">
            <input type="hidden" name="action" value="ingreso">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr)); align-items:end; gap:14px;">
                <div class="form-group-usuarios"><label><i class="fas fa-search"></i> Buscar</label><input type="text" name="busqueda" value="' . $valorBusqueda . '" placeholder="Código, cédula, nombre, apellido o examen"></div>
                <div class="form-group-usuarios"><label><i class="fas fa-calendar-day"></i> Fecha recolección</label><input type="date" name="fecha" value="' . $valorFecha . '"></div>
                <div class="form-group-usuarios"><label><i class="fas fa-calendar-alt"></i> Desde</label><input type="date" name="fecha_desde" value="' . $valorFechaDesde . '"></div>
                <div class="form-group-usuarios"><label><i class="fas fa-calendar-alt"></i> Hasta</label><input type="date" name="fecha_hasta" value="' . $valorFechaHasta . '"></div>
            </div>
            <div class="form-actions" style="justify-content:flex-end;margin-top:14px;">
                <a href="' . $urlLimpiarFiltros . '" class="btn btn-secondary"><i class="fas fa-eraser"></i> Limpiar</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
            </div>
          </form>
            <div class="table-responsive"><table class="users-table">
                <thead><tr><th>Código</th><th>Paciente</th><th>Exámenes</th><th>Tipo</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>';

    if (!empty($registros)) {
        $grupos = [];

        foreach ($registros as $row) {
            $muestraId = intval($row['muestra_id'] ?? 0);
            if ($muestraId <= 0) {
                continue;
            }

            if (!isset($grupos[$muestraId])) {
                $grupos[$muestraId] = [
                    'muestra_id' => $muestraId,
                    'codigo' => (string)($row['codigo'] ?? '-'),
                    'paciente' => trim((string)($row['nombre'] ?? '') . ' ' . (string)($row['apellido'] ?? '')),
                    'cedula' => formatCedulaPrefix($row['tipo_persona'] ?? '', $row['cedula'] ?? ''),
                    'tipo_muestra' => trim((string)($row['tipo_muestra'] ?? '-')),
                    'examenes' => [],
                    'tiene_rechazado' => false,
                    'tiene_pendiente' => false,
                    'total_submuestras' => 0,
                    'primer_resultado_id' => 0,
                    'primer_resultado_estado' => '',
                ];
            }

            $grupos[$muestraId]['total_submuestras']++;

            $nombreExamen = trim((string)($row['examen_nombre'] ?? 'N/D'));
            if ($nombreExamen !== '' && !in_array($nombreExamen, $grupos[$muestraId]['examenes'], true)) {
                $grupos[$muestraId]['examenes'][] = $nombreExamen;
            }

            if ($grupos[$muestraId]['primer_resultado_id'] <= 0 && intval($row['resultado_id'] ?? 0) > 0) {
                $grupos[$muestraId]['primer_resultado_id'] = intval($row['resultado_id'] ?? 0);
                $grupos[$muestraId]['primer_resultado_estado'] = strtolower((string)($row['resultado_estado'] ?? ''));
            }

            if (strtolower((string)($row['resultado_estado'] ?? '')) === 'rechazado') {
                $grupos[$muestraId]['tiene_rechazado'] = true;
            } else {
                $grupos[$muestraId]['tiene_pendiente'] = true;
            }
        }

        foreach ($grupos as $grupo) {
            $paciente = htmlspecialchars($grupo['paciente'] !== '' ? $grupo['paciente'] : 'N/D');
            $cedula = htmlspecialchars($grupo['cedula'] !== '' ? $grupo['cedula'] : '-');
            $codigo = htmlspecialchars($grupo['codigo']);
            $tipoMuestra = htmlspecialchars($grupo['tipo_muestra'] !== '' ? $grupo['tipo_muestra'] : '-');

            if (count($grupo['examenes']) > 2) {
                $examenesHtml = htmlspecialchars(count($grupo['examenes']) . ' exámenes');
            } else {
                $examenesHtml = implode('<br>', array_map('htmlspecialchars', $grupo['examenes']));
            }

            $estado = $grupo['tiene_rechazado'] ? 'Rechazado' : 'Pendiente';
            $badge = $grupo['tiene_rechazado'] ? 'role_badge' : 'role_badge role_administrador';
            $badgeStyle = $grupo['tiene_rechazado']
                ? 'background:linear-gradient(135deg,#ffebee,#ffcdd2);color:#c62828;border:2px solid #ef9a9a;'
                : '';

                $urlIngreso = resultadosConstruirUrlResultados('add', ['muestra_id' => intval($grupo['muestra_id'])], $filtrosIngreso);
                $textoIngreso = intval($grupo['total_submuestras']) > 1 ? 'Seleccionar Examen' : 'Ingresar Resultados';
                $estiloIngreso = 'background:rgb(5, 96, 148);color:#fff;border:none;';
                if (intval($grupo['total_submuestras']) === 1 && intval($grupo['primer_resultado_id']) > 0 && in_array($grupo['primer_resultado_estado'], ['pendiente', 'rechazado'], true)) {
                    $textoIngreso = 'Editar Resultados';
                    $urlIngreso = resultadosConstruirUrlResultados('add', ['muestra_id' => intval($grupo['muestra_id']), 'resultado_id' => intval($grupo['primer_resultado_id'])], $filtrosIngreso);
                    $estiloIngreso = 'background:#facc15;color:#1f2937;border:none;';
                }
                $btnIngreso = "<a class='btn' style='" . $estiloIngreso . "' href='" . htmlspecialchars($urlIngreso, ENT_QUOTES, 'UTF-8') . "'>" . $textoIngreso . "</a>";
                $btnValidar = '';
                if (intval($grupo['total_submuestras']) === 1 && intval($grupo['primer_resultado_id']) > 0 && in_array($grupo['primer_resultado_estado'], ['pendiente', 'rechazado'], true)) {
                $btnValidar = " <a class='btn' style='background:#16a34a;color:#fff;border:none;' href='" . htmlspecialchars(resultadosConstruirUrlResultados('enviar_validacion', ['resultado_id' => intval($grupo['primer_resultado_id'])], $filtrosIngreso), ENT_QUOTES, 'UTF-8') . "'>Mandar a Validar</a>";
                }

            echo "<tr>
                    <td>{$codigo}</td>
                    <td><strong>{$paciente}</strong><br><small>{$cedula}</small></td>
                    <td>{$examenesHtml}</td>
                    <td>{$tipoMuestra}</td>
                    <td><span class='{$badge}' style='{$badgeStyle}'>" . htmlspecialchars($estado) . "</span></td>
                    <td class='actions'>{$btnIngreso}{$btnValidar}</td>
                  </tr>";
        }
    } else {
        echo '<tr><td colspan="6" class="no-data">' . ($hayFiltrosIngresoActivos ? 'No hay sub-muestras pendientes para ingreso con los filtros seleccionados.' : 'No hay sub-muestras pendientes para ingreso.') . '</td></tr>';
    }

    echo '</tbody></table></div></div>';
}

function addResultadoForm($conexion, $muestra_id) {
    $muestra_id = intval($muestra_id);
    $muestra_examen_id = intval($_GET['muestra_examen_id'] ?? 0);
    $resultado_id = intval($_GET['resultado_id'] ?? 0);
    $filtrosIngreso = resultadosObtenerFiltrosIngresoRequest();

    if ($muestra_id <= 0) {
        echo "<div class='alert alert-error'>Parámetros inválidos para cargar resultados.</div>";
        return;
    }

    if ($muestra_examen_id <= 0) {
        $submuestras = resultadosObtenerSubmuestrasIngreso($conexion, $muestra_id);

        if (empty($submuestras)) {
            echo "<div class='alert alert-error'>No hay exámenes pendientes para este código.</div>";
            return;
        }

        if (count($submuestras) === 1) {
            $muestra_examen_id = intval($submuestras[0]['muestra_examen_id'] ?? 0);
            if ($resultado_id <= 0 && in_array(strtolower((string)($submuestras[0]['resultado_estado'] ?? '')), ['pendiente', 'rechazado'], true)) {
                $resultado_id = intval($submuestras[0]['resultado_id'] ?? 0);
            }
        } else {
            $paciente = htmlspecialchars(trim((string)($submuestras[0]['nombre'] ?? '') . ' ' . (string)($submuestras[0]['apellido'] ?? '')));
            $cedula = htmlspecialchars(formatCedulaPrefix($submuestras[0]['tipo_persona'] ?? '', $submuestras[0]['cedula'] ?? ''));
            $codigo = htmlspecialchars((string)($submuestras[0]['codigo'] ?? '-'));

            echo '<div class="form-container">';
            echo '<div class="form-header" style="display:grid;grid-template-columns:1fr auto 1fr;align-items:center;column-gap:12px;"><a href="' . htmlspecialchars(resultadosConstruirUrlIngreso([], $filtrosIngreso), ENT_QUOTES, 'UTF-8') . '" class="btn btn-secondary" style="justify-self:start;"><i class="fas fa-arrow-left"></i> Volver</a><h2 style="margin:0;justify-content:center;text-align:center;"><i class="fas fa-file-medical"></i> Seleccionar Examen</h2><span aria-hidden="true"></span></div>';
            echo '<div class="form-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr)); margin-bottom:20px;">';
            echo '<div class="form-group-usuarios"><label>Paciente</label><input type="text" value="' . $paciente . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
            echo '<div class="form-group-usuarios"><label>Cédula</label><input type="text" value="' . $cedula . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
            echo '<div class="form-group-usuarios"><label>Código</label><input type="text" value="' . $codigo . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
            echo '</div>';
            echo '<div class="table-responsive"><table class="users-table">';
            echo '<thead><tr><th>Examen</th><th>Tipo</th><th>Fecha recolección</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>';

            foreach ($submuestras as $submuestra) {
                $examenNombre = htmlspecialchars((string)($submuestra['examen_nombre'] ?? 'N/D'));
                $tipoMuestra = htmlspecialchars((string)($submuestra['tipo_muestra'] ?? '-'));
                $fechaReco = !empty($submuestra['fecha_recoleccion']) ? date('d/m/Y h:i A', strtotime((string)$submuestra['fecha_recoleccion'])) : '-';
                $resultadoEstado = strtolower((string)($submuestra['resultado_estado'] ?? ''));
                $estado = $resultadoEstado === 'rechazado' ? 'Rechazado' : 'Pendiente';
                $badge = $resultadoEstado === 'rechazado' ? 'role_badge' : 'role_badge role_administrador';
                $badgeStyle = $resultadoEstado === 'rechazado'
                    ? 'background:linear-gradient(135deg,#ffebee,#ffcdd2);color:#c62828;border:2px solid #ef9a9a;'
                    : '';

                $url = resultadosConstruirUrlResultados('add', ['muestra_id' => intval($muestra_id), 'muestra_examen_id' => intval($submuestra['muestra_examen_id'] ?? 0)], $filtrosIngreso);
                $textoBoton = 'Ingresar Resultados';
                $estiloBoton = 'background:rgb(5, 96, 148);color:#fff;border:none;';
                if (in_array($resultadoEstado, ['pendiente', 'rechazado'], true) && intval($submuestra['resultado_id'] ?? 0) > 0) {
                    $url = resultadosConstruirUrlResultados('add', ['muestra_id' => intval($muestra_id), 'muestra_examen_id' => intval($submuestra['muestra_examen_id'] ?? 0), 'resultado_id' => intval($submuestra['resultado_id'] ?? 0)], $filtrosIngreso);
                    $textoBoton = 'Editar Resultados';
                    $estiloBoton = 'background:#facc15;color:#1f2937;border:none;';
                }
                $btnValidar = '';
                if (intval($submuestra['resultado_id'] ?? 0) > 0 && in_array($resultadoEstado, ['pendiente', 'rechazado'], true)) {
                    $btnValidar = ' <a class="btn" style="background:#16a34a;color:#fff;border:none;" href="' . htmlspecialchars(resultadosConstruirUrlResultados('enviar_validacion', ['resultado_id' => intval($submuestra['resultado_id'] ?? 0)], $filtrosIngreso), ENT_QUOTES, 'UTF-8') . '">Mandar a Validar</a>';
                }

                echo '<tr>';
                echo '<td><strong>' . $examenNombre . '</strong></td>';
                echo '<td>' . $tipoMuestra . '</td>';
                echo '<td>' . htmlspecialchars($fechaReco) . '</td>';
                echo '<td><span class="' . $badge . '" style="' . $badgeStyle . '">' . htmlspecialchars($estado) . '</span></td>';
                echo '<td class="actions"><a class="btn" style="' . $estiloBoton . '" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($textoBoton) . '</a>' . $btnValidar . '</td>';
                echo '</tr>';
            }

            echo '</tbody></table></div></div>';
            return;
        }
    }

    if ($muestra_examen_id <= 0) {
        echo "<div class='alert alert-error'>No se pudo determinar el examen para cargar resultados.</div>";
        return;
    }

    $st = $conexion->prepare("SELECT
                                me.id AS muestra_examen_id,
                                me.muestra_id,
                                me.examen_id,
                                me.tipo_muestra,
                                me.origen_muestra,
                                me.fecha_recoleccion,
                                me.observacion,
                                me.estado,
                                m.codigo,
                                m.created_at,
                                m.updated_at,
                                m.usuario_id,
                                p.nombre,
                                p.apellido,
                                p.cedula,
                                p.tipo_persona,
                                e.nombre AS examen_nombre,
                                u.nombre AS usuario_nombre
                              FROM muestra_examenes me
                              INNER JOIN muestras m ON m.id = me.muestra_id
                              INNER JOIN pacientes p ON p.id = m.paciente_id
                              INNER JOIN examenes e ON e.id = me.examen_id
                              LEFT JOIN usuarios u ON u.id = m.usuario_id
                              WHERE me.id = ? AND me.muestra_id = ?
                              LIMIT 1");
    $st->bind_param('ii', $muestra_examen_id, $muestra_id);
    $st->execute();
    $m = $st->get_result()->fetch_assoc();

    if (!$m) {
        echo "<div class='alert alert-error'>Sub-muestra no encontrada.</div>";
        return;
    }

    $estadoActual = strtolower($m['estado'] ?? '');
    if ($estadoActual !== 'pendiente') {
        echo "<div class='alert alert-error'>Esta sub-muestra no está disponible para ingreso de resultados.</div>";
        return;
    }

    $params = [];
    $usaCampoSeccion = resultadosTieneCampoSeccion($conexion);
    $params = resultadosCargarParametrosExamen($conexion, intval($m['examen_id'] ?? 0), $usaCampoSeccion, (string)($m['examen_nombre'] ?? ''));

    $codigo = htmlspecialchars($m['codigo'] ?? '-');
    $paciente = htmlspecialchars(trim(($m['nombre'] ?? '') . ' ' . ($m['apellido'] ?? '')));
    $cedula = htmlspecialchars(formatCedulaPrefix($m['tipo_persona'] ?? '', $m['cedula'] ?? ''));
    $examen_nombre = htmlspecialchars($m['examen_nombre'] ?? 'N/D');
    $tipo_muestra = htmlspecialchars($m['tipo_muestra'] ?? '-');
    $origen = htmlspecialchars($m['origen_muestra'] ?? '-');
    $fecha_reco = !empty($m['fecha_recoleccion']) ? date('d/m/Y h:i A', strtotime($m['fecha_recoleccion'])) : '-';
    $estado = htmlspecialchars($m['estado'] ?? '-');
    $observ = htmlspecialchars($m['observacion'] ?? '-');
    $usuario_reg = htmlspecialchars($m['usuario_nombre'] ?? ($m['usuario_id'] ?? '-'));
    $created = !empty($m['created_at']) ? date('d/m/Y h:i A', strtotime($m['created_at'])) : '-';
    $updated = !empty($m['updated_at']) ? date('d/m/Y h:i A', strtotime($m['updated_at'])) : '-';

    echo '<div class="form-container">';
    echo '<div class="form-header" style="display:grid;grid-template-columns:1fr auto 1fr;align-items:center;column-gap:12px;"><a href="' . htmlspecialchars(resultadosConstruirUrlIngreso([], $filtrosIngreso), ENT_QUOTES, 'UTF-8') . '" class="btn btn-secondary" style="justify-self:start;"><i class="fas fa-arrow-left"></i> Volver</a><h2 style="margin:0;justify-content:center;text-align:center;"><i class="fas fa-file-medical"></i> Cargar Resultados</h2><span aria-hidden="true"></span></div>';
        echo '<div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-user"></i> Paciente</label><input type="text" value="' . $paciente . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-address-card"></i> Cédula</label><input type="text" value="' . $cedula . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-vial"></i> Examen</label><input type="text" value="' . $examen_nombre . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-barcode"></i> Código</label><input type="text" value="' . $codigo . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-flask"></i> Tipo muestra</label><input type="text" value="' . $tipo_muestra . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-building"></i> Origen</label><input type="text" value="' . $origen . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-calendar-day"></i> Fecha recolección</label><input type="text" value="' . $fecha_reco . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-info-circle"></i> Estado</label><input type="text" value="' . $estado . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-comment-dots"></i> Observación</label><input type="text" value="' . $observ . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
        echo '<div class="form-group-usuarios"><label><i class="fas fa-user-check"></i> Registrado por</label><input type="text" value="' . $usuario_reg . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
        echo '</div>';

    $prefill = [];
    if ($resultado_id > 0) {
        $stRes = $conexion->prepare("SELECT id, estado FROM resultados WHERE id = ? AND muestra_id = ? LIMIT 1");
        $stRes->bind_param('ii', $resultado_id, $muestra_id);
        $stRes->execute();
        $resultHead = $stRes->get_result()->fetch_assoc();
        if ($resultHead && in_array(strtolower($resultHead['estado'] ?? ''), ['pendiente', 'rechazado'], true)) {
            $stDet = $conexion->prepare("SELECT estudio_id, valor FROM resultados_detalles WHERE resultado_id = ?");
            $stDet->bind_param('i', $resultado_id);
            $stDet->execute();
            $rsDet = $stDet->get_result();
            while ($d = $rsDet->fetch_assoc()) {
                $prefill[intval($d['estudio_id'])] = $d['valor'];
            }
        } else {
            $resultado_id = 0;
        }
    }

    $syncInventario = resultadosSincronizarConsumosInventario($conexion, $muestra_examen_id, intval($m['examen_id'] ?? 0), (string)($m['examen_nombre'] ?? ''));
    $consumos = $syncInventario['consumos'] ?? [];
    $syncErrorInventario = $syncInventario['syncError'] ?? null;

    $hayConsumos = count($consumos) > 0;
    echo "";
    echo "<h3 style='margin-top:20px;text-align:center;'>Estudios del examen</h3><br>";
    echo "<form method='POST' action='?page=dashboard&section=resultados&action=save' class='user-form'>
            <input type='hidden' name='muestra_id' value='" . intval($muestra_id) . "'>
            <input type='hidden' name='muestra_examen_id' value='" . intval($muestra_examen_id) . "'>
            <input type='hidden' name='resultado_id' value='" . intval($resultado_id) . "'>";

    foreach ($filtrosIngreso as $claveFiltro => $valorFiltro) {
        if ($valorFiltro === '') {
            continue;
        }
        echo "<input type='hidden' name='" . htmlspecialchars($claveFiltro, ENT_QUOTES, 'UTF-8') . "' value='" . htmlspecialchars($valorFiltro, ENT_QUOTES, 'UTF-8') . "'>";
    }

    echo "
            <div class='table-responsive'><table class='users-table'><tbody>";

    if (empty($params)) {
        echo "<tr><td colspan='4' class='no-data'>No hay parámetros activos configurados para este examen.</td></tr>";
    } else {
        $paramsPorSeccion = resultadosAgruparDetallesPorSeccion($params);
        $seccionActual = '';
        $configSeccion = [];
        foreach ($params as $p) {
            $seccion = resultadosNormalizarSeccion($p['seccion'] ?? '');
            if ($seccion !== $seccionActual) {
                $itemsSeccion = $paramsPorSeccion[$seccion] ?? [];
                $configSeccion = resultadosObtenerConfiguracionColumnasSeccion($seccion, $itemsSeccion);
                echo resultadosRenderFilaSeccion($seccion, $configSeccion['total_columnas']);
                echo resultadosRenderCabeceraColumnas($seccion, $itemsSeccion);
                $seccionActual = $seccion;
            }

            $value = htmlspecialchars($prefill[intval($p['id'])] ?? '');
            if ($configSeccion['colspan_valor'] === 1) {
                echo "<tr>
                        <td>" . htmlspecialchars($p['nombre']) . "</td>
                        <td><input type='text' name='valores[" . intval($p['id']) . "]' class='form-control' value='" . $value . "' required></td>";
                if ($configSeccion['mostrar_unidad']) {
                    echo "<td>" . htmlspecialchars($p['unidad'] ?? '') . "</td>";
                }
                if ($configSeccion['mostrar_referencia']) {
                    $referenciaColspan = max(1, intval($configSeccion['colspan_referencia'] ?? 1));
                    echo "<td" . ($referenciaColspan > 1 ? " colspan='" . $referenciaColspan . "'" : '') . "><small>" . htmlspecialchars($p['rango_referencia'] ?? '') . "</small></td>";
                }
                echo "
                      </tr>";
            } else {
                echo "<tr>
                        <td>" . htmlspecialchars($p['nombre']) . "</td>
                        <td colspan='" . intval($configSeccion['colspan_valor']) . "'><input type='text' name='valores[" . intval($p['id']) . "]' class='form-control' value='" . $value . "' required></td>
                      </tr>";
            }
        }
    }

    echo "</tbody></table></div>";
    echo "<br><br>";

    echo "<h3 style='margin-top:20px;'>Consumo de inventario por examen</h3>";
    if ($syncErrorInventario) {
        echo "<div class='alert alert-error'><i class='fas fa-exclamation-triangle'></i> " . htmlspecialchars($syncErrorInventario) . "</div>";
    } elseif (!$hayConsumos) {
        echo "<div class='alert alert-warning'><i class='fas fa-info-circle'></i> Este examen no tiene relacion de inventario configurada. Solo se guardaran los parametros del resultado.</div>";
    } else {
        echo "<div class='table-responsive'>";
        echo "<table class='users-table' style='width:100%;'>";
        echo "<thead><tr><th>Implemento</th><th>Cantidad estimada</th><th>Cantidad total usada</th><th>Stock actual</th></tr></thead><tbody>";

        foreach ($consumos as $cons) {
            $idConsumo = intval($cons['id']);
            $nombreImp = htmlspecialchars(($cons['codigo'] ?? '') . ' - ' . ($cons['nombre_insumo'] ?? ''));
            $unidadImp = htmlspecialchars($cons['unidad_medida'] ?? '');
            $cantEst = number_format((float)$cons['cantidad_estimada'], 2, '.', '');
            $cantTotal = number_format((float)$cons['cantidad_total'], 2, '.', '');
            $stockActual = number_format((float)$cons['stock_actual'], 2, '.', '');
            $esMayor = ((float)$cons['cantidad_total'] > (float)$cons['cantidad_estimada']);
            $displayMayor = $esMayor ? 'inline-flex' : 'none';

            echo "<tr>
                    <td>{$nombreImp}</td>
                    <td>{$cantEst} {$unidadImp}</td>
                    <td>
                        <div style='display:flex;gap:8px;align-items:center;'>
                            <input type='number' name='consumo_total[{$idConsumo}]' class='form-control js-consumo-total' style='max-width:170px;' min='{$cantEst}' step='0.01' value='{$cantTotal}' data-estimada='{$cantEst}' data-icono='icono-mayor-{$idConsumo}' required>
                            <button type='button' class='btn-plus-consumo' style='background:#16a34a;color:#fff;border:none;border-radius:8px;padding:8px 12px;line-height:1;cursor:pointer;' title='Subir cantidad'>
                                <i class='fas fa-arrow-up'></i>
                            </button>
                        </div>
                        <small id='icono-mayor-{$idConsumo}' style='color:#16a34a;display:{$displayMayor};margin-top:6px;'>
                            <i class='fas fa-circle-up'></i> Gasto mayor que estimado
                        </small>
                    </td>
                    <td>{$stockActual} {$unidadImp}</td>
                  </tr>";
        }

        echo "</tbody></table>";
        echo "</div>";
        echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    var inputs = document.querySelectorAll('.js-consumo-total');

                    function actualizarIcono(input) {
                        var estimada = parseFloat(input.getAttribute('data-estimada') || '0');
                        var total = parseFloat(input.value || '0');
                        var iconoId = input.getAttribute('data-icono');
                        var icono = document.getElementById(iconoId);
                        if (!icono) return;
                        icono.style.display = total > estimada ? 'inline-flex' : 'none';
                    }

                    inputs.forEach(function(input) {
                        actualizarIcono(input);

                        input.addEventListener('input', function() {
                            actualizarIcono(this);
                        });
                    });

                    document.querySelectorAll('.btn-plus-consumo').forEach(function(btn) {
                        btn.addEventListener('click', function() {
                            var cell = this.closest('td');
                            if (!cell) return;
                            var input = cell.querySelector('.js-consumo-total');
                            if (!input) return;

                            var paso = parseFloat(input.step || '0.01');
                            if (isNaN(paso) || paso <= 0) paso = 0.01;

                            var valorActual = parseFloat(input.value || '0');
                            if (isNaN(valorActual)) valorActual = 0;

                            var nuevo = valorActual + paso;
                            input.value = nuevo.toFixed(2);
                            input.dispatchEvent(new Event('input', { bubbles: true }));
                        });
                    });
                });
              </script>";
    }

    echo "<div class='form-actions'><button type='submit' class='btn btn-primary'>Guardar Resultados</button></div>
          </form></div>";
}

function saveResultado($conexion) {
    $muestra_id = intval($_POST['muestra_id'] ?? 0);
    $muestra_examen_id = intval($_POST['muestra_examen_id'] ?? 0);
    $resultado_id = intval($_POST['resultado_id'] ?? 0);
    $filtrosIngreso = resultadosObtenerFiltrosIngresoRequest($_POST);
    $valores = $_POST['valores'] ?? [];
    $consumo_total = $_POST['consumo_total'] ?? [];
    $usuario_analista_id = $_SESSION['user_id'] ?? ($_SESSION['id'] ?? 1);

    if (!$muestra_id || !$muestra_examen_id || empty($valores)) {
        header('Location: ' . resultadosConstruirUrlIngreso([], $filtrosIngreso));
        exit;
    }

    $conexion->begin_transaction();
    try {
        // Verificar sub-muestra
        $check = $conexion->prepare("SELECT estado FROM muestra_examenes WHERE id = ? AND muestra_id = ? LIMIT 1");
        $check->bind_param('ii', $muestra_examen_id, $muestra_id);
        $check->execute();
        $rowState = $check->get_result()->fetch_assoc();

        if (!$rowState) {
            throw new Exception('Sub-muestra no encontrada.');
        }

        $estadoSub = strtolower($rowState['estado'] ?? '');
        if ($estadoSub !== 'pendiente') {
            throw new Exception('La sub-muestra no está disponible para ingreso.');
        }

        $obsInterna = 'muestra_examen_id:' . $muestra_examen_id;

        $resultadoGuardadoId = 0;
        $resultadoExistente = null;

        if ($resultado_id > 0) {
            $stRes = $conexion->prepare("SELECT id, estado FROM resultados WHERE id = ? AND muestra_id = ? LIMIT 1");
            $stRes->bind_param('ii', $resultado_id, $muestra_id);
            $stRes->execute();
            $resultadoExistente = $stRes->get_result()->fetch_assoc();
        }

        if (!$resultadoExistente) {
            $sqlMuestraExamenId = resultadosSqlExtraerMuestraExamenId('observaciones');
            $stLast = $conexion->prepare("SELECT id, estado FROM resultados WHERE muestra_id = ? AND {$sqlMuestraExamenId} = ? ORDER BY id DESC LIMIT 1");
            $stLast->bind_param('ii', $muestra_id, $muestra_examen_id);
            $stLast->execute();
            $resultadoExistente = $stLast->get_result()->fetch_assoc();
        }

        if ($resultadoExistente && in_array(strtolower($resultadoExistente['estado'] ?? ''), ['pendiente', 'rechazado'], true)) {
            $resultadoGuardadoId = intval($resultadoExistente['id']);

            $upRes = $conexion->prepare("UPDATE resultados SET usuario_analista_id = ?, observaciones = ?, estado = 'pendiente', fecha_registro = NOW() WHERE id = ?");
            $upRes->bind_param('isi', $usuario_analista_id, $obsInterna, $resultadoGuardadoId);
            if (!$upRes->execute()) {
                throw new Exception('Error al actualizar resultados: ' . $upRes->error);
            }

            $delDet = $conexion->prepare("DELETE FROM resultados_detalles WHERE resultado_id = ?");
            $delDet->bind_param('i', $resultadoGuardadoId);
            if (!$delDet->execute()) {
                throw new Exception('Error al limpiar detalles anteriores.');
            }
        } else {
            $sql_res = "INSERT INTO resultados (muestra_id, usuario_analista_id, observaciones, estado, fecha_registro)
                        VALUES (?, ?, ?, 'pendiente', NOW())";
            $stmt = $conexion->prepare($sql_res);
            if (!$stmt) {
                throw new Exception('Error en preparación (resultados): ' . $conexion->error);
            }

            $stmt->bind_param('iis', $muestra_id, $usuario_analista_id, $obsInterna);
            if (!$stmt->execute()) {
                throw new Exception('Error al insertar cabecera: ' . $stmt->error);
            }
            $resultadoGuardadoId = $conexion->insert_id;
        }

        // Insertar nuevos detalles de resultados
        $sql_det = "INSERT INTO resultados_detalles (resultado_id, estudio_id, valor) VALUES (?, ?, ?)";
        $stmt_det = $conexion->prepare($sql_det);
        if (!$stmt_det) {
            throw new Exception('Error en preparación (detalles): ' . $conexion->error);
        }

        foreach ($valores as $estudio_id => $valor) {
            $eid = intval($estudio_id);
            $v = trim($valor);
            $stmt_det->bind_param('iis', $resultadoGuardadoId, $eid, $v);
            if (!$stmt_det->execute()) {
                throw new Exception('Error en parámetro ' . $eid . ': ' . $stmt_det->error);
            }
        }

        $consumosAjustados = [];
        $stmtCons = $conexion->prepare("SELECT ec.id, ec.inventario_id, ec.cantidad_estimada, ec.cantidad_total, i.nombre_insumo, i.unidad_medida
                                       FROM examen_inventario_consumo ec
                                       INNER JOIN inventario i ON i.id = ec.inventario_id
                                       WHERE ec.muestra_examen_id = ?");
        if ($stmtCons) {
            $stmtCons->bind_param('i', $muestra_examen_id);
            $stmtCons->execute();
            $resCons = $stmtCons->get_result();

            while ($cons = $resCons->fetch_assoc()) {
                $idConsumo = intval($cons['id']);
                $inventarioId = intval($cons['inventario_id']);
                $cantidadEstimada = floatval($cons['cantidad_estimada']);
                $cantidadTotalActual = floatval($cons['cantidad_total']);
                $nombreInsumo = (string)($cons['nombre_insumo'] ?? ('ID ' . $inventarioId));

                $cantidadTotalNueva = isset($consumo_total[$idConsumo]) ? floatval($consumo_total[$idConsumo]) : $cantidadTotalActual;
                if ($cantidadTotalNueva < $cantidadEstimada) {
                    $cantidadTotalNueva = $cantidadEstimada;
                }

                // Se descuenta solo consumo adicional por encima del total ya aplicado.
                $consumoExtra = $cantidadTotalNueva - $cantidadTotalActual;
                if ($consumoExtra > 0) {
                    $stmtStock = $conexion->prepare("UPDATE inventario SET stock_actual = stock_actual - ? WHERE id = ? AND stock_actual >= ?");
                    $stmtStock->bind_param('did', $consumoExtra, $inventarioId, $consumoExtra);
                    $stmtStock->execute();
                    if ($stmtStock->affected_rows === 0) {
                        throw new Exception('Stock insuficiente para ajuste del implemento: ' . $nombreInsumo);
                    }
                }

                $estadoConsumo = ($cantidadTotalNueva > $cantidadEstimada) ? 'ajustado' : 'estimado';
                $stmtUpdCons = $conexion->prepare("UPDATE examen_inventario_consumo
                                                  SET resultado_id = ?, cantidad_total = ?, estado = ?, updated_at = NOW()
                                                  WHERE id = ?");
                $stmtUpdCons->bind_param('idsi', $resultadoGuardadoId, $cantidadTotalNueva, $estadoConsumo, $idConsumo);
                if (!$stmtUpdCons->execute()) {
                    throw new Exception('No se pudo actualizar consumo de inventario.');
                }

                $consumosAjustados[] = [
                    'inventario_id' => $inventarioId,
                    'nombre' => $nombreInsumo,
                    'extra' => $consumoExtra,
                    'unidad' => (string)($cons['unidad_medida'] ?? '')
                ];
            }
        }

        // --- AUDITORÍA ---
        $user_id = $usuario_analista_id;
        $user_name = getCurrentUserName($conexion, $user_id);

        // Preparar descripcion detallada de implementos
        $detalle_implementos = '';
        if (!empty($consumosAjustados)) {
            $partes = [];
            foreach ($consumosAjustados as $consumo) {
                if (floatval($consumo['extra']) > 0) {
                    $partes[] = $consumo['nombre'] . ' (+' . number_format((float)$consumo['extra'], 2, '.', '') . ' ' . $consumo['unidad'] . ')';
                }
            }
            if (!empty($partes)) {
                $detalle_implementos = ' Ajustes de inventario: ' . implode(', ', $partes) . '.';
            }
        }

        // Auditoría del resultado (acción 'crear' o 'editar')
        $accion_result = $resultadoExistente ? 'editar' : 'crear';
        $desc_result = $resultadoExistente ? 'Se actualizo el resultado.' : 'Se creo un resultado.';
        if ($detalle_implementos !== '') {
            $desc_result .= $detalle_implementos;
        } else {
            $desc_result .= ' Sin ajustes adicionales de inventario.';
        }
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmtAuditRes = $conexion->prepare("INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'resultados', ?, 'resultado', ?, ?, 0, 'pendiente', ?)");
        $stmtAuditRes->bind_param('ississ', $user_id, $user_name, $accion_result, $resultadoGuardadoId, $desc_result, $ip_address);
        if (!$stmtAuditRes->execute()) {
            throw new Exception('Error al registrar auditoría del resultado: ' . $stmtAuditRes->error);
        }

        foreach ($consumosAjustados as $consumo) {
            $extra = floatval($consumo['extra']);
            if ($extra <= 0) {
                continue;
            }

            $desc_inv = 'Ajuste por resultado ID ' . $resultadoGuardadoId . ': ' . $consumo['nombre'] . ' +' . number_format($extra, 2, '.', '') . ' ' . $consumo['unidad'];
            $accion_inv = 'consumo_ajuste';
            $inventarioIdAudit = intval($consumo['inventario_id']);
            $stmtAuditInv = $conexion->prepare("INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'inventario', ?, 'insumo', ?, ?, ?, 'ajustado', ?)");
            $stmtAuditInv->bind_param('issisds', $user_id, $user_name, $accion_inv, $inventarioIdAudit, $desc_inv, $extra, $ip_address);
            if (!$stmtAuditInv->execute()) {
                throw new Exception('Error al registrar auditoria de inventario: ' . $stmtAuditInv->error);
            }
        }

        $conexion->commit();
        $_SESSION['muestra_flash'] = ['icon' => 'success', 'title' => 'Guardado', 'text' => 'Resultados guardados. Puedes editarlos o mandarlos a validar.'];
        resultadosRedirect(resultadosConstruirUrlIngreso([], $filtrosIngreso));

    } catch (Exception $e) {
        $conexion->rollback();
        $_SESSION['muestra_flash'] = ['icon' => 'error', 'title' => 'Error', 'text' => $e->getMessage()];
        resultadosRedirect(resultadosConstruirUrlIngreso([], $filtrosIngreso));
    }
}
function enviarResultadoValidacion($conexion) {
    $resultado_id = intval($_GET['resultado_id'] ?? 0);
    $filtrosIngreso = resultadosObtenerFiltrosIngresoRequest();
    if ($resultado_id <= 0) {
        $_SESSION['muestra_flash'] = ['icon' => 'error', 'title' => 'Error', 'text' => 'Resultado inválido para enviar a validación.'];
        resultadosRedirect(resultadosConstruirUrlIngreso([], $filtrosIngreso));
    }

    $conexion->begin_transaction();
    try {
        $st = $conexion->prepare("SELECT id, muestra_id, observaciones, estado FROM resultados WHERE id = ? LIMIT 1");
        $st->bind_param('i', $resultado_id);
        $st->execute();
        $res = $st->get_result()->fetch_assoc();

        if (!$res) {
            throw new Exception('Resultado no encontrado.');
        }

        $estadoActual = strtolower($res['estado'] ?? '');
        if (!in_array($estadoActual, ['pendiente', 'rechazado'], true)) {
            throw new Exception('Solo resultados pendientes/rechazados pueden enviarse a validación.');
        }

        $up = $conexion->prepare("UPDATE resultados SET estado = 'procesado' WHERE id = ?");
        $up->bind_param('i', $resultado_id);
        if (!$up->execute()) {
            throw new Exception('No se pudo enviar el resultado a validación.');
        }

        $muestra_examen_id = parseMuestraExamenIdFromObservaciones($res['observaciones'] ?? '');
        if ($muestra_examen_id > 0) {
            $upSub = $conexion->prepare("UPDATE muestra_examenes SET estado = 'procesado' WHERE id = ?");
            $upSub->bind_param('i', $muestra_examen_id);
            if (!$upSub->execute()) {
                throw new Exception('No se pudo actualizar el estado de la sub-muestra.');
            }
        }

        // --- AUDITORÍA ---
        $user_id = $_SESSION['user_id'] ?? ($_SESSION['id'] ?? 1);
        $user_name = getCurrentUserName($conexion, $user_id);
        $accion = 'enviar_validacion';
        $desc = "Resultado enviado a validación";
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmtAudit = $conexion->prepare("INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'resultados', ?, 'resultado', ?, ?, 0, 'procesado', ?)");
        $stmtAudit->bind_param('ississ', $user_id, $user_name, $accion, $resultado_id, $desc, $ip_address);
        if (!$stmtAudit->execute()) {
            throw new Exception('Error al registrar auditoría: ' . $stmtAudit->error);
        }

        $conexion->commit();
        $_SESSION['muestra_flash'] = ['icon' => 'success', 'title' => 'Enviado', 'text' => 'Resultado enviado a validación correctamente.'];
    } catch (Exception $e) {
        $conexion->rollback();
        $_SESSION['muestra_flash'] = ['icon' => 'error', 'title' => 'Error', 'text' => $e->getMessage()];
    }

    resultadosRedirect(resultadosConstruirUrlIngreso([], $filtrosIngreso));
}

function listResultadosValidacion($conexion) {
    renderResultadosFlash();
    resultadosRepararVinculosResultadosPorEstado($conexion, ['procesado']);

    $sqlMuestraExamenId = resultadosSqlExtraerMuestraExamenId('r.observaciones');

    $sql = "SELECT
                r.id AS resultado_id,
                r.estado,
                r.fecha_registro,
                r.observaciones,
                m.codigo,
                p.nombre,
                p.apellido,
                p.cedula,
                p.tipo_persona,
                me.id AS muestra_examen_id,
                e.nombre AS examen_nombre
            FROM resultados r
            INNER JOIN muestras m ON m.id = r.muestra_id
            INNER JOIN pacientes p ON p.id = m.paciente_id
            LEFT JOIN muestra_examenes me ON me.id = {$sqlMuestraExamenId}
                AND me.muestra_id = r.muestra_id
            LEFT JOIN examenes e ON e.id = me.examen_id
            WHERE r.estado = 'procesado'
            ORDER BY r.fecha_registro ASC, r.id ASC";

    $res = $conexion->query($sql);

        echo '<div class="users-container">
            <div class="page-header" style="display:grid;grid-template-columns:1fr auto 1fr;align-items:center;column-gap:12px;"><a href="?page=dashboard&section=resultados" class="btn btn-secondary" style="justify-self:start;"><i class="fas fa-arrow-left"></i> Volver</a><h2 style="margin:0;justify-content:center;text-align:center;"><i class="fas fa-user-check"></i> Resultados por Validar</h2><span aria-hidden="true"></span></div>
            <div class="table-responsive"><table class="users-table">
                <thead><tr><th>Código</th><th>Paciente</th><th>Examen</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>';

    if ($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $paciente = htmlspecialchars(($row['nombre'] ?? '') . ' ' . ($row['apellido'] ?? ''));
            $cedula = htmlspecialchars(formatCedulaPrefix($row['tipo_persona'] ?? '', $row['cedula'] ?? ''));
            echo "<tr>
                    <td>" . htmlspecialchars($row['codigo']) . "</td>
                    <td><strong>{$paciente}</strong><br><small>{$cedula}</small></td>
                    <td>" . htmlspecialchars($row['examen_nombre'] ?? 'N/D') . "</td>
                    <td><span class='role_badge role_tecnico'>Procesado</span></td>
                    <td class='actions'><a class='btn btn-primary' href='?page=dashboard&section=resultados&action=validar&resultado_id=" . intval($row['resultado_id']) . "'>Ver / Validar</a></td>
                  </tr>";
        }
    } else {
        echo '<tr><td colspan="5" class="no-data">No hay resultados en estado procesado.</td></tr>';
    }

    echo '</tbody></table></div></div>';
}

function viewValidacionResultado($conexion) {
    $resultado_id = intval($_GET['resultado_id'] ?? 0);
    if ($resultado_id <= 0) {
        echo "<div class='alert alert-error'>Resultado inválido.</div>";
        return;
    }

    resultadosRepararVinculoResultadoPorId($conexion, $resultado_id);

    $sqlMuestraExamenId = resultadosSqlExtraerMuestraExamenId('r.observaciones');

    $st = $conexion->prepare("SELECT
                                r.*, 
                                m.codigo,
                                p.nombre,
                                p.apellido,
                                p.cedula,
                                p.tipo_persona,
                                me.id AS muestra_examen_id,
                                e.nombre AS examen_nombre
                              FROM resultados r
                              INNER JOIN muestras m ON m.id = r.muestra_id
                              INNER JOIN pacientes p ON p.id = m.paciente_id
                                                            LEFT JOIN muestra_examenes me ON me.id = {$sqlMuestraExamenId}
                                                                AND me.muestra_id = r.muestra_id
                              LEFT JOIN examenes e ON e.id = me.examen_id
                              WHERE r.id = ? LIMIT 1");
    $st->bind_param('i', $resultado_id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();

    if (!$row) {
        echo "<div class='alert alert-error'>Resultado no encontrado.</div>";
        return;
    }

    if (($row['estado'] ?? '') !== 'procesado') {
        echo "<div class='alert alert-error'>Este resultado ya no está disponible para validación.</div>";
        return;
    }

    $usaCampoSeccion = resultadosTieneCampoSeccion($conexion);
    $sqlDetalles = $usaCampoSeccion
        ? "SELECT se.nombre, rd.valor, se.unidad, se.rango_referencia, COALESCE(NULLIF(se.seccion, ''), 'General') AS seccion
                              FROM resultados_detalles rd
                              INNER JOIN estudios_examenes se ON se.id = rd.estudio_id
                              WHERE rd.resultado_id = ?
                              ORDER BY CASE WHEN se.seccion IS NULL OR se.seccion = '' THEN 0 ELSE 1 END, se.seccion ASC, se.orden ASC, se.nombre ASC"
        : "SELECT se.nombre, rd.valor, se.unidad, se.rango_referencia, 'General' AS seccion
                              FROM resultados_detalles rd
                              INNER JOIN estudios_examenes se ON se.id = rd.estudio_id
                              WHERE rd.resultado_id = ?
                              ORDER BY se.orden ASC, se.nombre ASC";
    $det = $conexion->prepare($sqlDetalles);
    $det->bind_param('i', $resultado_id);
    $det->execute();
    $resDet = $det->get_result();
    $detallesResultado = $resDet ? $resDet->fetch_all(MYSQLI_ASSOC) : [];
    $detallesPorSeccion = resultadosAgruparDetallesPorSeccion($detallesResultado);

    $paciente = htmlspecialchars(($row['nombre'] ?? '') . ' ' . ($row['apellido'] ?? ''));
    $cedula = htmlspecialchars(formatCedulaPrefix($row['tipo_persona'] ?? '', $row['cedula'] ?? ''));

    echo '<div class="form-container">';
    echo '<div class="form-header">';
    echo '<h2><i class="fas fa-user-check"></i> Validar Resultado</h2>';
    echo '<a href="?page=dashboard&section=resultados&action=validacion" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '</div>';

    echo "<div class='info-grid'>
            <div class='info-item'><label>Código:</label><span>" . htmlspecialchars($row['codigo']) . "</span></div>
            <div class='info-item'><label>Paciente:</label><span>{$paciente}</span></div>
            <div class='info-item'><label>Cédula:</label><span>{$cedula}</span></div>
            <div class='info-item'><label>Examen:</label><span>" . htmlspecialchars($row['examen_nombre'] ?? 'N/D') . "</span></div>
            <div class='info-item'><label>Estado:</label><span class='role_badge role_tecnico'>Procesado</span></div>
          </div>";

    echo '<div class="table-responsive" style="margin-top:15px;">';
    echo '<table class="users-table">';
    echo '<tbody>';

    if (!empty($detallesResultado)) {
        $seccionActual = '';
        $configSeccion = null;
        foreach ($detallesResultado as $d) {
            $seccion = resultadosNormalizarSeccion($d['seccion'] ?? '');
            if ($seccion !== $seccionActual) {
                $itemsSeccion = $detallesPorSeccion[$seccion] ?? [];
                $configSeccion = resultadosObtenerConfiguracionColumnasSeccion($seccion, $itemsSeccion);
                echo resultadosRenderFilaSeccion($seccion, $configSeccion['total_columnas']);
                echo resultadosRenderCabeceraColumnas($seccion, $itemsSeccion);
                $seccionActual = $seccion;
            }
            echo '<tr>';
            echo '<td><strong>' . htmlspecialchars($d['nombre'] ?? '') . '</strong></td>';
            echo '<td>' . htmlspecialchars($d['valor'] ?? '') . '</td>';
            if ($configSeccion['colspan_valor'] === 1) {
                if ($configSeccion['mostrar_unidad']) {
                    echo '<td>' . htmlspecialchars($d['unidad'] ?? '') . '</td>';
                }
                if ($configSeccion['mostrar_referencia']) {
                    $referenciaColspan = max(1, intval($configSeccion['colspan_referencia'] ?? 1));
                    echo '<td' . ($referenciaColspan > 1 ? ' colspan="' . $referenciaColspan . '"' : '') . '>' . htmlspecialchars($d['rango_referencia'] ?? '') . '</td>';
                }
            } else {
                echo '<td colspan="' . max(1, intval($configSeccion['colspan_valor']) - 1) . '"></td>';
            }
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="4" class="no-data">No hay detalles cargados para este resultado.</td></tr>';
    }

    echo '</tbody></table></div>';

    echo '<form method="POST" action="?page=dashboard&section=resultados&action=resolver_validacion" style="margin-top:15px;">';
    echo '<input type="hidden" name="resultado_id" value="' . intval($resultado_id) . '">';
    echo '<div class="form-group-usuarios">';
    echo '<label>Observación del validador (opcional)</label>';
    echo '<textarea name="observacion_validador" class="form-control" rows="3" placeholder="Motivo clínico, nota de validación o rechazo..."></textarea>';
    echo '</div>';
    echo '<div class="form-actions">';
    echo '<button type="submit" name="decision" value="rechazado" class="btn" style="background:#e74c3c;color:#fff;"><i class="fas fa-times-circle"></i> Rechazar</button>';
    echo '<button type="submit" name="decision" value="validado" class="btn btn-primary"><i class="fas fa-check-circle"></i> Validar</button>';
    echo '</div>';
    echo '</form>';

    echo '</div>';
}

function resolverValidacionResultado($conexion) {
    $resultado_id = intval($_POST['resultado_id'] ?? 0);
    $decision = strtolower(trim($_POST['decision'] ?? ''));
    $observacion_validador = trim($_POST['observacion_validador'] ?? '');
    $usuario_validador_id = $_SESSION['user_id'] ?? ($_SESSION['id'] ?? 1);

    if ($resultado_id <= 0 || !in_array($decision, ['validado', 'rechazado'], true)) {
        $_SESSION['muestra_flash'] = ['icon' => 'error', 'title' => 'Error', 'text' => 'Solicitud de validación inválida.'];
        resultadosRedirect('?page=dashboard&section=resultados&action=validacion');
    }

    $conexion->begin_transaction();
    try {
        $st = $conexion->prepare("SELECT id, observaciones, estado FROM resultados WHERE id = ? LIMIT 1");
        $st->bind_param('i', $resultado_id);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();

        if (!$row) {
            throw new Exception('Resultado no encontrado.');
        }
        if (($row['estado'] ?? '') !== 'procesado') {
            throw new Exception('El resultado ya no está en estado procesado.');
        }

        $obsBase = (string)($row['observaciones'] ?? '');
        $obsFinal = $obsBase;
        if ($observacion_validador !== '') {
            $obsFinal .= ($obsFinal !== '' ? ' | ' : '') . 'nota_validador:' . $observacion_validador;
        }

        $up = $conexion->prepare("UPDATE resultados SET estado = ?, usuario_validador_id = ?, fecha_validacion = NOW(), observaciones = ? WHERE id = ?");
        $up->bind_param('sisi', $decision, $usuario_validador_id, $obsFinal, $resultado_id);
        if (!$up->execute()) {
            throw new Exception('No se pudo actualizar el resultado.');
        }

        $muestra_examen_id = parseMuestraExamenIdFromObservaciones($obsBase);
        if ($muestra_examen_id > 0) {
            $estadoSubmuestra = ($decision === 'rechazado') ? 'pendiente' : 'procesado';
            $upSub = $conexion->prepare("UPDATE muestra_examenes SET estado = ? WHERE id = ?");
            $upSub->bind_param('si', $estadoSubmuestra, $muestra_examen_id);
            $upSub->execute();
        }

        // --- AUDITORÍA ---
        $user_id = $usuario_validador_id;
        $user_name = getCurrentUserName($conexion, $user_id);
        $accion = ($decision === 'validado') ? 'validar' : 'rechazar';
        $desc = "Resultado " . ($decision === 'validado' ? 'validado' : 'rechazado');
        if ($observacion_validador !== '') {
            $desc .= " - Nota: " . $observacion_validador;
        }
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmtAudit = $conexion->prepare("INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'resultados', ?, 'resultado', ?, ?, 0, ?, ?)");
        $stmtAudit->bind_param('ississs', $user_id, $user_name, $accion, $resultado_id, $desc, $decision, $ip_address);
        if (!$stmtAudit->execute()) {
            throw new Exception('Error al registrar auditoría: ' . $stmtAudit->error);
        }

        $conexion->commit();
        $_SESSION['muestra_flash'] = ['icon' => 'success', 'title' => 'Actualizado', 'text' => 'Resultado marcado como ' . $decision . '.'];

    } catch (Exception $e) {
        $conexion->rollback();
        $_SESSION['muestra_flash'] = ['icon' => 'error', 'title' => 'Error', 'text' => $e->getMessage()];
    }

    resultadosRedirect('?page=dashboard&section=resultados&action=validacion');
}

function listResultadosEntrega($conexion) {
    renderResultadosFlash();
    resultadosRepararVinculosResultadosPorEstado($conexion, ['validado', 'entregado']);

    $filtrosEntrega = resultadosObtenerFiltrosEntregaRequest();
    $paginaActual = max(1, intval($_GET['pagina'] ?? 1));
    $porPagina = 5;

    $sqlMuestraExamenId = resultadosSqlExtraerMuestraExamenId('r.observaciones');
    $sqlFechaResultado = "DATE(COALESCE(r.fecha_validacion, r.fecha_registro))";

    $sql = "SELECT
                r.id AS resultado_id,
                r.estado,
                r.observaciones,
                r.fecha_registro,
                r.fecha_validacion,
                m.id AS muestra_id,
                m.codigo,
                p.nombre,
                p.apellido,
                p.email,
                p.cedula,
                p.tipo_persona,
                me.id AS muestra_examen_id,
                e.nombre AS examen_nombre
            FROM resultados r
            INNER JOIN muestras m ON m.id = r.muestra_id
            INNER JOIN pacientes p ON p.id = m.paciente_id
            LEFT JOIN muestra_examenes me ON me.id = {$sqlMuestraExamenId}
                AND me.muestra_id = r.muestra_id
            LEFT JOIN examenes e ON e.id = me.examen_id
            WHERE r.estado IN ('validado', 'entregado')";

    $params = [];
    $types = '';

    $busquedaFiltro = $filtrosEntrega['busqueda'];
    if ($busquedaFiltro !== '') {
        $busquedaNormalizada = preg_replace('/\D+/', '', $busquedaFiltro);
        if ($busquedaNormalizada === '') {
            $busquedaNormalizada = $busquedaFiltro;
        }
        $sql .= " AND (p.cedula LIKE ? OR p.nombre LIKE ? OR p.apellido LIKE ?)";
        $busquedaLike = '%' . $busquedaFiltro . '%';
        $cedulaLike = '%' . $busquedaNormalizada . '%';
        $params[] = $cedulaLike;
        $params[] = $busquedaLike;
        $params[] = $busquedaLike;
        $types .= 'sss';
    }

    if ($filtrosEntrega['fecha'] !== '') {
        $sql .= " AND {$sqlFechaResultado} = ?";
        $params[] = $filtrosEntrega['fecha'];
        $types .= 's';
    }

    if ($filtrosEntrega['fecha_desde'] !== '') {
        $sql .= " AND {$sqlFechaResultado} >= ?";
        $params[] = $filtrosEntrega['fecha_desde'];
        $types .= 's';
    }

    if ($filtrosEntrega['fecha_hasta'] !== '') {
        $sql .= " AND {$sqlFechaResultado} <= ?";
        $params[] = $filtrosEntrega['fecha_hasta'];
        $types .= 's';
    }

    $sql .= "
            ORDER BY COALESCE(r.fecha_validacion, r.fecha_registro) DESC, r.id DESC";

    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        echo '<div class="users-container"><div class="alert alert-error">No se pudo preparar la lista de entrega.</div></div>';
        return;
    }

    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $res = $stmt->get_result();

    $valorBusqueda = htmlspecialchars($filtrosEntrega['busqueda'], ENT_QUOTES, 'UTF-8');
    $valorFecha = htmlspecialchars($filtrosEntrega['fecha'], ENT_QUOTES, 'UTF-8');
    $valorFechaDesde = htmlspecialchars($filtrosEntrega['fecha_desde'], ENT_QUOTES, 'UTF-8');
    $valorFechaHasta = htmlspecialchars($filtrosEntrega['fecha_hasta'], ENT_QUOTES, 'UTF-8');
    $urlLimpiarFiltros = htmlspecialchars(resultadosConstruirUrlResultados('entrega', [], []), ENT_QUOTES, 'UTF-8');

        echo '<div class="users-container">
            <div class="page-header" style="display:grid;grid-template-columns:1fr auto 1fr;align-items:center;column-gap:12px;"><a href="?page=dashboard&section=resultados" class="btn btn-secondary" style="justify-self:start;"><i class="fas fa-arrow-left"></i> Volver</a><h2 style="margin:0;justify-content:center;text-align:center;"><i class="fas fa-file-pdf"></i> Entrega de Resultados</h2><span aria-hidden="true"></span></div>';

    echo '<form method="GET" style="margin-bottom:18px;">
            <input type="hidden" name="page" value="dashboard">
            <input type="hidden" name="section" value="resultados">
            <input type="hidden" name="action" value="entrega">
            <div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr)); align-items:end; gap:14px;">
                <div class="form-group-usuarios"><label><i class="fas fa-search"></i> Buscar</label><input type="text" name="busqueda" value="' . $valorBusqueda . '" placeholder="Cédula, nombre o apellido"></div>
                <div class="form-group-usuarios"><label><i class="fas fa-calendar-day"></i> Fecha exacta</label><input type="date" name="fecha" value="' . $valorFecha . '"></div>
                <div class="form-group-usuarios"><label><i class="fas fa-calendar-alt"></i> Desde</label><input type="date" name="fecha_desde" value="' . $valorFechaDesde . '"></div>
                <div class="form-group-usuarios"><label><i class="fas fa-calendar-alt"></i> Hasta</label><input type="date" name="fecha_hasta" value="' . $valorFechaHasta . '"></div>
            </div>
            <div class="form-actions" style="justify-content:flex-end;margin-top:14px;">
                <a href="' . $urlLimpiarFiltros . '" class="btn btn-secondary"><i class="fas fa-eraser"></i> Limpiar</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
            </div>
          </form>
            <div class="table-responsive"><table class="users-table">
              
            <thead><tr><th>Código</th><th>Paciente</th><th>Exámenes</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>';

    $grupos = [];
    if ($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $muestraId = intval($row['muestra_id'] ?? 0);
            if ($muestraId <= 0) {
                continue;
            }

            if (!isset($grupos[$muestraId])) {
                $grupos[$muestraId] = [
                    'muestra_id' => $muestraId,
                    'codigo' => (string)($row['codigo'] ?? '-'),
                    'paciente' => trim((string)($row['nombre'] ?? '') . ' ' . (string)($row['apellido'] ?? '')),
                    'email' => trim((string)($row['email'] ?? '')),
                    'cedula' => formatCedulaPrefix($row['tipo_persona'] ?? '', $row['cedula'] ?? ''),
                    'examenes' => [],
                    'tiene_validado' => false,
                    'tiene_entregado' => false,
                    'fecha_orden' => 0,
                ];
            }

            $fechaOrden = 0;
            if (!empty($row['fecha_validacion'])) {
                $fechaOrden = strtotime((string)$row['fecha_validacion']);
            } elseif (!empty($row['fecha_registro'])) {
                $fechaOrden = strtotime((string)$row['fecha_registro']);
            }
            if ($fechaOrden > ($grupos[$muestraId]['fecha_orden'] ?? 0)) {
                $grupos[$muestraId]['fecha_orden'] = $fechaOrden;
            }

            $examenNombre = trim((string)($row['examen_nombre'] ?? 'N/D'));
            if ($examenNombre !== '' && !in_array($examenNombre, $grupos[$muestraId]['examenes'], true)) {
                $grupos[$muestraId]['examenes'][] = $examenNombre;
            }

            $estado = strtolower((string)($row['estado'] ?? ''));
            if ($estado === 'validado') {
                $grupos[$muestraId]['tiene_validado'] = true;
            }
            if ($estado === 'entregado') {
                $grupos[$muestraId]['tiene_entregado'] = true;
            }
        }
    }

    $grupos = array_values($grupos);
    usort($grupos, function ($a, $b) {
        $fechaA = intval($a['fecha_orden'] ?? 0);
        $fechaB = intval($b['fecha_orden'] ?? 0);
        if ($fechaA === $fechaB) {
            return intval($b['muestra_id'] ?? 0) <=> intval($a['muestra_id'] ?? 0);
        }
        return $fechaB <=> $fechaA;
    });

    $totalGrupos = count($grupos);
    $totalPaginas = max(1, (int)ceil($totalGrupos / $porPagina));
    if ($paginaActual > $totalPaginas) {
        $paginaActual = $totalPaginas;
    }
    $inicioPagina = ($paginaActual - 1) * $porPagina;
    $gruposPagina = array_slice($grupos, $inicioPagina, $porPagina);

    if (!empty($gruposPagina)) {
        foreach ($gruposPagina as $grupo) {
            $paciente = htmlspecialchars($grupo['paciente'] !== '' ? $grupo['paciente'] : 'N/D');
            $cedula = htmlspecialchars($grupo['cedula'] !== '' ? $grupo['cedula'] : '-');
            $codigo = htmlspecialchars($grupo['codigo']);

            $examenesHtml = 'N/D';
            if (!empty($grupo['examenes'])) {
                if (count($grupo['examenes']) > 2) {
                    $examenesHtml = htmlspecialchars(count($grupo['examenes']) . ' Exámenes');
                } else {
                    $examenesEscapados = array_map('htmlspecialchars', $grupo['examenes']);
                    $examenesHtml = implode('<br>', $examenesEscapados);
                }
            }

            if ($grupo['tiene_validado']) {
                $badge = "<span class='role_badge role_administrador'>Validado</span>";
                $urlEntregar = htmlspecialchars(resultadosConstruirUrlResultados('entregar', ['muestra_id' => intval($grupo['muestra_id']), 'pagina' => $paginaActual], $filtrosEntrega), ENT_QUOTES, 'UTF-8');
                $btnEntregar = "<a class='btn btn-primary' href='" . $urlEntregar . "'>Marcar Entregado</a>";
            } else {
                $badge = "<span class='role_badge role_recepcionista'>Entregado</span>";
                $btnEntregar = "<button type='button' class='btn btn-secondary' style='pointer-events:none;opacity:.65;cursor:not-allowed;'><i class='fas fa-check-circle'></i> Entregado</button>";
            }

            $urlComprobante = htmlspecialchars(resultadosConstruirUrlResultados('descargar_resultados', ['muestra_id' => intval($grupo['muestra_id']), 'pagina' => $paginaActual], $filtrosEntrega), ENT_QUOTES, 'UTF-8');
            $btnComprobante = "<a class='btn btn-secondary' href='" . $urlComprobante . "'><i class='fas fa-download'></i> Descargar Resultados</a>";

            $emailGrupo = trim((string)($grupo['email'] ?? ''));
            if ($emailGrupo !== '' && filter_var($emailGrupo, FILTER_VALIDATE_EMAIL)) {
                $urlCorreo = htmlspecialchars(resultadosConstruirUrlResultados('enviar_correo', ['muestra_id' => intval($grupo['muestra_id']), 'pagina' => $paginaActual], $filtrosEntrega), ENT_QUOTES, 'UTF-8');
                $btnCorreo = "<a class='btn btn-secondary' href='" . $urlCorreo . "'><i class='fas fa-envelope'></i> Enviar Correo</a>";
            } else {
                $btnCorreo = "<button type='button' class='btn btn-secondary' style='pointer-events:none;opacity:.65;cursor:not-allowed;' title='Paciente sin correo registrado'><i class='fas fa-envelope'></i> Sin Correo</button>";
            }

            echo "<tr>
                    <td>{$codigo}</td>
                    <td><strong>{$paciente}</strong><br><small>{$cedula}</small></td>
                    <td>{$examenesHtml}</td>
                    <td>{$badge}</td>
                    <td class='actions'>{$btnEntregar}{$btnComprobante}{$btnCorreo}</td>
                  </tr>";
        }
    } else {
        echo '<tr><td colspan="5" class="no-data">No hay resultados disponibles.</td></tr>';
    }

    echo '</tbody></table></div>';

    if ($totalGrupos > 0 && $totalPaginas > 1) {
        echo '<div class="pagination-container" style="display:flex;justify-content:center;margin-top:18px;">';
        echo '<div class="pagination-nav">';

        if ($paginaActual > 1) {
            echo '<a class="pagination-btn" href="' . htmlspecialchars(resultadosConstruirUrlEntrega($paginaActual - 1, $filtrosEntrega), ENT_QUOTES, 'UTF-8') . '">Anterior</a>';
        } else {
            echo '<span class="pagination-btn disabled">Anterior</span>';
        }

        $inicioRango = max(1, $paginaActual - 2);
        $finRango = min($totalPaginas, $paginaActual + 2);

        if ($inicioRango > 1) {
            echo '<a class="pagination-btn" href="' . htmlspecialchars(resultadosConstruirUrlEntrega(1, $filtrosEntrega), ENT_QUOTES, 'UTF-8') . '">1</a>';
            if ($inicioRango > 2) {
                echo '<span class="pagination-spacer">...</span>';
            }
        }

        for ($i = $inicioRango; $i <= $finRango; $i++) {
            if ($i === $paginaActual) {
                echo '<span class="pagination-btn current">' . $i . '</span>';
            } else {
                echo '<a class="pagination-btn" href="' . htmlspecialchars(resultadosConstruirUrlEntrega($i, $filtrosEntrega), ENT_QUOTES, 'UTF-8') . '">' . $i . '</a>';
            }
        }

        if ($finRango < $totalPaginas) {
            if ($finRango < ($totalPaginas - 1)) {
                echo '<span class="pagination-spacer">...</span>';
            }
            echo '<a class="pagination-btn" href="' . htmlspecialchars(resultadosConstruirUrlEntrega($totalPaginas, $filtrosEntrega), ENT_QUOTES, 'UTF-8') . '">' . $totalPaginas . '</a>';
        }

        if ($paginaActual < $totalPaginas) {
            echo '<a class="pagination-btn" href="' . htmlspecialchars(resultadosConstruirUrlEntrega($paginaActual + 1, $filtrosEntrega), ENT_QUOTES, 'UTF-8') . '">Siguiente</a>';
        } else {
            echo '<span class="pagination-btn disabled">Siguiente</span>';
        }

        echo '</div>';
        echo '</div>';
    }

    echo '</div>';
}
function resultadosDescargarPdf($conexion) {
    $resultado_id = intval($_GET['resultado_id'] ?? 0);
    $muestra_id = intval($_GET['muestra_id'] ?? 0);

    $pdfGenerado = resultadosGenerarAdjuntoPdf($conexion, $resultado_id, $muestra_id);
    if (isset($pdfGenerado['error'])) {
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Error: ' . $pdfGenerado['error'];
        exit;
    }

    $nombreArchivo = $pdfGenerado['nombre_archivo'] ?? 'resultado.pdf';
    if ($nombreArchivo === '') {
        $nombreArchivo = 'resultado.pdf';
    }

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . basename($nombreArchivo) . '"');
    header('Content-Length: ' . strlen($pdfGenerado['pdf_binario']));
    echo $pdfGenerado['pdf_binario'];
    exit;
}
function comprobanteEntregaPdf($conexion) {
    $resultado_id = intval($_GET['resultado_id'] ?? 0);
    $muestra_id = intval($_GET['muestra_id'] ?? 0);
    $filtrosEntrega = resultadosObtenerFiltrosEntregaRequest();
    $paginaEntrega = max(1, intval($_GET['pagina'] ?? 1));
    $urlVolverEntrega = resultadosConstruirUrlEntrega($paginaEntrega, $filtrosEntrega);
    $datosComprobante = resultadosObtenerDatosComprobante($conexion, $resultado_id, $muestra_id);
    if (isset($datosComprobante['error'])) {
        echo "<div class='alert alert-error'>" . htmlspecialchars($datosComprobante['error']) . "</div>";
        return;
    }

    $muestra_id = intval($datosComprobante['muestra_id'] ?? 0);
    $bloquesResultados = $datosComprobante['bloquesResultados'] ?? [];
    $paciente_full_esc = $datosComprobante['paciente_full_esc'] ?? '';
    $codigo = $datosComprobante['codigo'] ?? 'sin-codigo';
    $nombrePdf = $datosComprobante['nombre_pdf'] ?? 'resultado';
    $cedula_formatted = $datosComprobante['cedula_formatted'] ?? '-';
    $cedula_impresa = $datosComprobante['cedula_impresa'] ?? '-';
    $edadPacienteImpresa = $datosComprobante['edad_paciente_impresa'] ?? 'N/D';
    $genero_txt = $datosComprobante['genero_txt'] ?? 'N/A';
    $genero_inicial = $datosComprobante['genero_inicial'] ?? 'N/A';
    $fecha_resultado_impresa = $datosComprobante['fecha_resultado_impresa'] ?? '-';
    $f_validacion = $datosComprobante['f_validacion'] ?? 'No validado';
    $tipoMuestraResumen = $datosComprobante['tipoMuestraResumen'] ?? '-';
    $origenResumen = $datosComprobante['origenResumen'] ?? '-';
    $analistaResumen = $datosComprobante['analistaResumen'] ?? 'N/D';
    $validadorResumen = $datosComprobante['validadorResumen'] ?? 'N/D';
    $examenResumenVista = $datosComprobante['examenResumenVista'] ?? 'N/D';
    $obs_final = $datosComprobante['obs_final'] ?? 'Sin observaciones particulares.';
    $printModeClass = $datosComprobante['print_mode_class'] ?? '';

    echo '<script>document.addEventListener("DOMContentLoaded",function(){document.title=' . json_encode($nombrePdf) . ';});window.addEventListener("beforeprint",function(){document.title=' . json_encode($nombrePdf) . ';});</script>';

    echo '<style>
        .resultado-comprobante {
            box-shadow: none !important;
        }

        .resultado-comprobante .hoja-carta {
            box-shadow: none !important;
            filter: none !important;
        }

        .print-only { display: none; }
        .preview-exam-block { margin-top: 20px; }
        .preview-exam-title {
            margin: 0 0 10px;
            padding: 10px 12px;
            border: 1px solid #d7dee7;
            background: #f8fafc;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 700;
        }

        @media print {
            @page { size: letter portrait; margin: 1mm 10mm 10mm 10mm; }

            body, .main-content, .form-container {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                display: block !important;
            }

            .no-print, .sidebar, .top-header, .top-toggle-bar, .page-header, .form-actions { display: none !important; }

            .print-only {
                display: block !important;
                width: 100% !important;
            }

            .hoja-carta {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 auto !important;
                padding: 0 4mm 4mm 4mm !important;
                box-sizing: border-box;
                font-family: Arial, Helvetica, sans-serif !important;
                color: #111;
            }

            .header-reporte {
                display: flex;
                align-items: center;
                justify-content: center;
                border-bottom: 2px solid #000;
                padding-bottom: 8px;
                margin-bottom: 12px;
                width: 100%;
                gap: 12px;
            }

            .logo-part { width: 140px; text-align: left; flex-shrink: 0; }
            .logo-part img { width: 130px !important; height: auto; }
            .info-part { flex-grow: 1; text-align: center; padding-right: 118px; }

            .header-info h1 { font-size: 25pt; margin: 0; font-weight: 900; line-height: 1; }
            .header-info p { font-size: 9.5pt; margin: 1px 0; text-transform: uppercase; line-height: 1.15; }

            .datos-paciente-linea {
                width: 100%;
                border-top: 2px solid #000;
                border-bottom: 2px solid #000;
                padding: 8px 0;
                margin: 10px 0 12px;
                display: grid;
                grid-template-columns: 1.35fr 1fr 0.9fr 0.6fr 0.9fr 1.35fr;
                gap: 6px 10px;
                font-size: 9.5pt;
                line-height: 1.2;
                align-items: stretch;
            }

            .datos-paciente-item {
                text-align: center;
                padding: 0 4px;
                min-width: 0;
            }

            .datos-paciente-item strong {
                display: block;
                margin-bottom: 3px;
                font-size: 9pt;
                letter-spacing: 0.3px;
            }

            .datos-paciente-item div {
                word-break: break-word;
            }

            .tabla-reporte {
                width: 100%;
                border-collapse: collapse;
                margin: 0;
                table-layout: auto;
            }
            .tabla-reporte th {
                border-bottom: 2px solid #000;
                padding: 8px 10px;
                font-size: 9pt;
                text-align: left;
                background-color: transparent !important;
                -webkit-print-color-adjust: exact;
                line-height: 1.2;
            }
            .tabla-reporte td {
                padding: 6px 8px;
                border-bottom: 1px solid #d7d7d7;
                font-size: 8.6pt;
                font-family: Arial, Helvetica, sans-serif;
                line-height: 1.35;
                vertical-align: top;
            }

            .print-resultado-valor {
                color: #111 !important;
                font-weight: 700;
            }

            .print-exam-block { margin-bottom: 14px; }
            .print-exam-title {
                text-align: center;
                font-size: 12pt;
                font-weight: 700;
                text-transform: uppercase;
                margin: 0 0 10px;
                border: 1px solid #000;
                padding: 6px 8px;
                letter-spacing: 0.4px;
            }

            .print-results-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px 12px;
                align-items: start;
                margin-top: 14px;
            }

            .print-section-card {
                border: 1px solid #000;
                break-inside: avoid;
                margin-bottom: 0;
                background: #fff;
            }

            .print-section-card.section-macroscopico { order: 1; }
            .print-section-card.section-quimico { order: 2; }
            .print-section-card.section-microscopico { order: 3; }
            .print-section-card.full-width { grid-column: 1 / -1; }

            .print-section-title {
                background: transparent !important;
                -webkit-print-color-adjust: exact;
                font-size: 10pt;
                font-weight: 700;
                text-align: center;
                text-transform: uppercase;
                padding: 5px 6px;
                border-bottom: 1px solid #000;
                line-height: 1.1;
            }

            .compact-print .tabla-reporte { margin: 0; }
            .compact-print .tabla-reporte th {
                border: 1px solid #000;
                padding: 5px 8px;
                font-size: 9pt;
            }
            .compact-print .tabla-reporte td {
                border: 1px solid #000;
                padding: 3px 6px;
                font-size: 8.5pt;
                line-height: 1.12;
            }

            .compact-print .header-info h1 { font-size: 21pt; }
            .compact-print .header-info p { font-size: 9pt; margin: 1px 0; }
            .compact-print .header-reporte { padding-bottom: 6px; margin-bottom: 8px; }
            .compact-print .logo-part { width: 130px; }
            .compact-print .logo-part img { width: 120px !important; }
            .compact-print .info-part { padding-right: 96px; }
            .compact-print .datos-paciente-linea {
                padding: 6px 0;
                margin: 8px 0 10px;
                font-size: 9pt;
                gap: 4px 6px;
            }
            .compact-print .print-exam-title {
                font-size: 11pt;
                margin: 0 0 8px;
                padding: 4px 6px;
            }
            .compact-print .print-section-title {
                font-size: 9pt;
                padding: 4px 5px;
            }
            .compact-print .print-results-grid {
                gap: 6px 8px;
                margin-top: 12px;
            }

            .firma-reporte {
                margin-top: 42px;
                text-align: center;
                width: 100%;
            }

            .linea-firma {
                border-top: 2px solid #000;
                width: 280px;
                margin: 0 auto;
                padding-top: 8px;
                font-weight: bold;
                font-size: 11pt;
                line-height: 1.25;
            }

            .firma-reporte { margin-top: 18px; text-align: center; width: 100%; }
            .compact-print .firma-reporte { margin-top: 18px; }
            .compact-print .linea-firma {
                width: 220px;
                padding-top: 5px;
                font-size: 9.5pt;
            }
            .compact-print .linea-firma span { font-size: 9.5pt !important; }
        }
    </style>';

    echo '<div class="form-container resultado-comprobante">';
    echo '<div class="print-only hoja-carta' . $printModeClass . '">';
    echo '<div class="header-reporte">';
    echo '<div class="logo-part"><img src="assets/logo/logo.png" style="width: 170px; height: auto;" alt="Logo"></div>';
    echo '<div class="info-part header-info">';
    echo '<p style="letter-spacing: 3px; font-weight: bold;">ESPECIALIDADES BIOCLINICAS</p>';
    echo '<h1>FUERTE CASTILLO</h1>';
    echo '<p><b>"SERVIMOS A FAVOR DE SU SALUD"</b></p>';
    echo '<p>RIF: V-13517816-7 | Teléf: 0243-2333187 / 0424-3759210</p>';
    echo '</div></div>';
    echo '<div style="text-align: center; margin-bottom: 10px;"><h2 style="margin: 0; font-size: 13pt; text-decoration: underline; letter-spacing: 0.4px;">RESULTADOS DE LABORATORIO</h2></div>';
    echo '<div class="datos-paciente-linea">';
    echo '<div class="datos-paciente-item"><strong>PACIENTE</strong><div>' . $paciente_full_esc . '</div></div>';
    echo '<div class="datos-paciente-item"><strong>C.I. / R.I.F.</strong><div>' . $cedula_impresa . '</div></div>';
    echo '<div class="datos-paciente-item"><strong>EDAD</strong><div>' . $edadPacienteImpresa . '</div></div>';
    echo '<div class="datos-paciente-item"><strong>GÉNERO</strong><div>' . htmlspecialchars($genero_inicial) . '</div></div>';

    echo '<div class="datos-paciente-item"><strong>CÓDIGO</strong><div>' . htmlspecialchars($codigo) . '</div></div>';
    echo '<div class="datos-paciente-item"><strong>FECHA</strong><div>' . htmlspecialchars($fecha_resultado_impresa) . '</div></div>';
    echo '</div>';

    foreach ($bloquesResultados as $bloque) {
        $detalles = $bloque['detalles'];
        $detallesPorSeccion = $bloque['detallesPorSeccion'];
        echo '<div class="print-exam-block">';
        echo '<div class="print-exam-title">' . htmlspecialchars($bloque['examen_nombre'] ?? 'N/D') . '</div>';

        if (!empty($bloque['usa_diseno_compacto'])) {
            echo '<div class="print-results-grid">';
            if (!empty($detallesPorSeccion)) {
                $seccionesCompactas = resultadosOrdenarSeccionesImpresionCompacta($detallesPorSeccion);
                $mostrarDosColumnas = resultadosDebeMostrarSeccionesEnDosColumnas($seccionesCompactas);
                foreach ($seccionesCompactas as $seccion => $itemsSeccion) {
                    $fullWidth = (!$mostrarDosColumnas && resultadosEsSeccionGeneral($seccion)) ? ' full-width' : '';
                    $sectionClass = '';
                    $configSeccion = resultadosObtenerConfiguracionColumnasSeccion($seccion, $itemsSeccion);
                    if (strcasecmp($seccion, 'Macroscópico') === 0 || strcasecmp($seccion, 'Macroscopico') === 0) {
                        $sectionClass = ' section-macroscopico';
                    }
                    if (strcasecmp($seccion, 'Químico') === 0 || strcasecmp($seccion, 'Quimico') === 0) {
                        $sectionClass = ' section-quimico';
                    }
                    if (!$mostrarDosColumnas && (strcasecmp($seccion, 'Microscópico') === 0 || strcasecmp($seccion, 'Microscopico') === 0)) {
                        $fullWidth = ' full-width';
                        $sectionClass .= ' section-microscopico';
                    }

                    echo '<div class="print-section-card' . $fullWidth . $sectionClass . '">';
                    echo '<div class="print-section-title">' . htmlspecialchars('Tipo de estudio: ' . $seccion) . '</div>';
                    echo '<table class="tabla-reporte"><tbody>';
                    if ($configSeccion['colspan_valor'] === 1) {
                        echo '<tr><th style="width: 38%;">PARÁMETRO</th><th style="width: 22%; text-align:center;">RESULTADO</th>';
                        if ($configSeccion['mostrar_unidad']) {
                            echo '<th style="width: 15%; text-align:center;">UNIDAD</th>';
                        }
                        if ($configSeccion['mostrar_referencia']) {
                            $referenciaColspan = max(1, intval($configSeccion['colspan_referencia'] ?? 1));
                            echo '<th' . ($referenciaColspan > 1 ? ' colspan="' . $referenciaColspan . '"' : '') . ' style="width: 25%;">REFERENCIA</th>';
                        }
                        echo '</tr>';
                    } else {
                        echo '<tr><th style="width: 52%;">PARÁMETRO</th><th style="width: 48%; text-align:center;">RESULTADO</th></tr>';
                    }

                    foreach ($itemsSeccion as $d) {
                        if ($configSeccion['colspan_valor'] === 1) {
                            echo '<tr><td style="font-weight:bold;">' . htmlspecialchars(resultadosTextoMayusculas($d['nombre'] ?? '')) . '</td><td class="print-resultado-valor" style="text-align:center;">' . htmlspecialchars($d['valor'] ?? '') . '</td>';
                            if ($configSeccion['mostrar_unidad']) {
                                echo '<td style="text-align:center;">' . htmlspecialchars($d['unidad'] ?? '') . '</td>';
                            }
                            if ($configSeccion['mostrar_referencia']) {
                                $referenciaColspan = max(1, intval($configSeccion['colspan_referencia'] ?? 1));
                                echo '<td' . ($referenciaColspan > 1 ? ' colspan="' . $referenciaColspan . '"' : '') . '>' . htmlspecialchars($d['rango_referencia'] ?? '') . '</td>';
                            }
                            echo '</tr>';
                        } else {
                            echo '<tr><td style="font-weight:bold;">' . htmlspecialchars(resultadosTextoMayusculas($d['nombre'] ?? '')) . '</td><td class="print-resultado-valor" style="text-align:center;">' . htmlspecialchars($d['valor'] ?? '') . '</td></tr>';
                        }
                    }
                    echo '</tbody></table></div>';
                }
            } else {
                echo '<div class="print-section-card full-width"><table class="tabla-reporte"><tbody><tr><td style="text-align:center;">No hay resultados registrados para este examen.</td></tr></tbody></table></div>';
            }
            echo '</div>';
        } else {
            echo '<table class="tabla-reporte"><tbody>';
            if (!empty($detalles)) {
                $seccionActual = '';
                $configSeccion = null;
                foreach ($detalles as $d) {
                    $seccion = resultadosNormalizarSeccion($d['seccion'] ?? '');
                    if ($seccion !== $seccionActual) {
                        $itemsSeccion = $detallesPorSeccion[$seccion] ?? [];
                        $configSeccion = resultadosObtenerConfiguracionColumnasSeccion($seccion, $itemsSeccion);
                        echo '<tr><td colspan="' . intval($configSeccion['total_columnas']) . '" style="background:#dbd7d7;font-weight:bold;text-transform:uppercase;-webkit-print-color-adjust:exact;">' . htmlspecialchars('Tipo de estudio: ' . $seccion) . '</td></tr>';
                        if ($configSeccion['colspan_valor'] === 1) {
                            echo '<tr><th style="width: 40%;">PARÁMETRO</th><th style="width: 20%; text-align:center;">RESULTADO</th>';
                            if ($configSeccion['mostrar_unidad']) {
                                echo '<th style="width: 15%; text-align:center;">UNIDAD</th>';
                            }
                            if ($configSeccion['mostrar_referencia']) {
                                $referenciaColspan = max(1, intval($configSeccion['colspan_referencia'] ?? 1));
                                echo '<th' . ($referenciaColspan > 1 ? ' colspan="' . $referenciaColspan . '"' : '') . ' style="width: 25%;">REFERENCIA</th>';
                            }
                            echo '</tr>';
                        } else {
                            echo '<tr><th style="width: 40%;">PARÁMETRO</th><th colspan="' . intval($configSeccion['colspan_valor']) . '" style="text-align:center;">RESULTADO</th></tr>';
                        }
                        $seccionActual = $seccion;
                    }

                    if ($configSeccion['colspan_valor'] === 1) {
                        echo '<tr><td style="font-weight:bold;">' . htmlspecialchars(resultadosTextoMayusculas($d['nombre'] ?? '')) . '</td><td class="print-resultado-valor" style="text-align:center;">' . htmlspecialchars($d['valor'] ?? '') . '</td>';
                        if ($configSeccion['mostrar_unidad']) {
                            echo '<td style="text-align:center;">' . htmlspecialchars($d['unidad'] ?? '') . '</td>';
                        }
                        if ($configSeccion['mostrar_referencia']) {
                            $referenciaColspan = max(1, intval($configSeccion['colspan_referencia'] ?? 1));
                            echo '<td' . ($referenciaColspan > 1 ? ' colspan="' . $referenciaColspan . '"' : '') . '>' . htmlspecialchars($d['rango_referencia'] ?? '') . '</td>';
                        }
                        echo '</tr>';
                    } else {
                        echo '<tr><td style="font-weight:bold;">' . htmlspecialchars(resultadosTextoMayusculas($d['nombre'] ?? '')) . '</td><td colspan="' . intval($configSeccion['colspan_valor']) . '" class="print-resultado-valor" style="text-align:center;">' . htmlspecialchars($d['valor'] ?? '') . '</td></tr>';
                    }
                }
            } else {
                echo '<tr><td colspan="4" style="text-align:center;">No hay resultados registrados para este examen.</td></tr>';
            }
            echo '</tbody></table>';
        }

        echo '</div>';
    }

    $firmaDataUriPreview = resultadosObtenerFirmaDataUri();
    echo '<div class="firma-reporte">';
    if ($firmaDataUriPreview !== '') {
        echo '<img src="' . $firmaDataUriPreview . '" alt="Firma y sello" style="max-width: 150px; width: 100%; height: auto; display: block; margin: 0 auto;">';
    } else {
        echo '<div class="linea-firma">Firma y sello</div>';
    }
    echo '</div>';

    echo '<div class="no-print">';
    echo '<div class="page-header" style="display:grid;grid-template-columns:1fr auto 1fr;align-items:center;column-gap:12px;"><a href="' . htmlspecialchars($urlVolverEntrega, ENT_QUOTES, 'UTF-8') . '" class="btn btn-secondary" style="justify-self:start;"><i class="fas fa-arrow-left"></i> Volver</a><h2 style="margin:0;justify-content:center;text-align:center;"><i class="fas fa-file-pdf"></i> Comprobante de Entrega</h2><span aria-hidden="true"></span></div>';
    echo '<div class="form-grid" style="grid-template-columns: repeat(4, minmax(0, 1fr));">';
    echo '<div class="form-group-usuarios"><label><i class="fas fa-user"></i> Paciente</label><input type="text" value="' . $paciente_full_esc . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
    echo '<div class="form-group-usuarios"><label><i class="fas fa-address-card"></i> Cédula</label><input type="text" value="' . $cedula_formatted . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
    echo '<div class="form-group-usuarios"><label><i class="fas fa-barcode"></i> Código</label><input type="text" value="' . htmlspecialchars($codigo) . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
    echo '<div class="form-group-usuarios"><label><i class="fas fa-venus-mars"></i> Género</label><input type="text" value="' . htmlspecialchars($genero_txt) . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
    echo '<div class="form-group-usuarios"><label><i class="fas fa-vials"></i> Exámenes</label><input type="text" value="' . htmlspecialchars($examenResumenVista) . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
    echo '<div class="form-group-usuarios"><label><i class="fas fa-flask"></i> Tipo de muestra</label><input type="text" value="' . htmlspecialchars($tipoMuestraResumen) . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
    echo '<div class="form-group-usuarios"><label><i class="fas fa-building"></i> Origen</label><input type="text" value="' . htmlspecialchars($origenResumen) . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
    echo '<div class="form-group-usuarios"><label><i class="fas fa-calendar-check"></i> Fecha validación</label><input type="text" value="' . htmlspecialchars($f_validacion) . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
    echo '<div class="form-group-usuarios"><label><i class="fas fa-user-edit"></i> Analista</label><input type="text" value="' . htmlspecialchars($analistaResumen) . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
    echo '<div class="form-group-usuarios"><label><i class="fas fa-user-check"></i> Validador</label><input type="text" value="' . htmlspecialchars($validadorResumen) . '" readonly style="background-color:#f8f9fa;cursor:not-allowed;"></div>';
    echo '<div class="form-group-usuarios full-width"><label><i class="fas fa-notes-medical"></i> Observaciones</label><textarea rows="4" readonly style="background-color:#f8f9fa;cursor:not-allowed;">' . htmlspecialchars($obs_final) . '</textarea></div>';
    echo '</div>';

    foreach ($bloquesResultados as $bloque) {
        echo '<div class="preview-exam-block">';
        echo '<div class="preview-exam-title">' . htmlspecialchars($bloque['examen_nombre'] ?? 'N/D') . '</div>';
        echo '<div class="table-responsive"><table class="users-table"><tbody>';

        if (!empty($bloque['detalles'])) {
            $seccionActual = '';
            $configSeccion = null;
            foreach ($bloque['detalles'] as $d) {
                $seccion = resultadosNormalizarSeccion($d['seccion'] ?? '');
                if ($seccion !== $seccionActual) {
                    $itemsSeccion = $bloque['detallesPorSeccion'][$seccion] ?? [];
                    $configSeccion = resultadosObtenerConfiguracionColumnasSeccion($seccion, $itemsSeccion);
                    echo resultadosRenderFilaSeccion($seccion, $configSeccion['total_columnas']);
                    echo resultadosRenderCabeceraColumnas($seccion, $itemsSeccion);
                    $seccionActual = $seccion;
                }

                echo '<tr>';
                echo '<td><strong>' . htmlspecialchars(resultadosTextoMayusculas($d['nombre'] ?? '')) . '</strong></td>';
                echo '<td class="print-resultado-valor">' . htmlspecialchars($d['valor'] ?? '') . '</td>';
                if ($configSeccion['colspan_valor'] === 1) {
                    if ($configSeccion['mostrar_unidad']) {
                        echo '<td>' . htmlspecialchars($d['unidad'] ?? '') . '</td>';
                    }
                    if ($configSeccion['mostrar_referencia']) {
                            $referenciaColspan = max(1, intval($configSeccion['colspan_referencia'] ?? 1));
                            echo '<td' . ($referenciaColspan > 1 ? ' colspan="' . $referenciaColspan . '"' : '') . '>' . htmlspecialchars($d['rango_referencia'] ?? '') . '</td>';
                    }
                } else {
                    echo '<td colspan="' . max(1, intval($configSeccion['colspan_valor']) - 1) . '"></td>';
                }
                echo '</tr>';
            }
        } else {
            echo '<tr><td colspan="4" class="no-data">No hay parámetros registrados para este examen.</td></tr>';
        }

        echo '</tbody></table></div></div>';
    }

    echo '<div class="form-actions">';
    echo '<button onclick="window.print();" class="btn btn-primary"><i class="fas fa-print"></i> Imprimir Comprobante</button>';
    echo '<a href="' . htmlspecialchars($urlVolverEntrega, ENT_QUOTES, 'UTF-8') . '" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
}
function entregarResultado($conexion) {
    $resultado_id = intval($_GET['resultado_id'] ?? 0);
    $muestra_id = intval($_GET['muestra_id'] ?? 0);
    $filtrosEntrega = resultadosObtenerFiltrosEntregaRequest();
    $paginaEntrega = max(1, intval($_GET['pagina'] ?? 1));

    if ($resultado_id <= 0 && $muestra_id <= 0) {
        $_SESSION['muestra_flash'] = ['icon' => 'error', 'title' => 'Error', 'text' => 'ID de resultado inválido.'];
        resultadosRedirect(resultadosConstruirUrlEntrega($paginaEntrega, $filtrosEntrega));
    }

    $conexion->begin_transaction();
    try {
        $user_id = $_SESSION['user_id'] ?? ($_SESSION['id'] ?? 1);
        $user_name = getCurrentUserName($conexion, $user_id);
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;

        if ($muestra_id > 0) {
            resultadosRepararVinculosResultadosPorEstado($conexion, ['validado', 'entregado']);

            $stmtCheck = $conexion->prepare("SELECT COUNT(*) AS total_validado FROM resultados WHERE muestra_id = ? AND estado = 'validado'");
            $stmtCheck->bind_param('i', $muestra_id);
            $stmtCheck->execute();
            $totalValidado = intval(($stmtCheck->get_result()->fetch_assoc()['total_validado'] ?? 0));

            if ($totalValidado <= 0) {
                throw new Exception('No hay resultados validados pendientes por entregar para este código.');
            }

            $stmtUpdRes = $conexion->prepare("UPDATE resultados SET estado = 'entregado' WHERE muestra_id = ? AND estado = 'validado'");
            $stmtUpdRes->bind_param('i', $muestra_id);
            if (!$stmtUpdRes->execute()) {
                throw new Exception('No se pudieron marcar como entregados los resultados de la muestra.');
            }

            $stmtCodigo = $conexion->prepare("SELECT codigo FROM muestras WHERE id = ? LIMIT 1");
            $stmtCodigo->bind_param('i', $muestra_id);
            $stmtCodigo->execute();
            $codigoMuestra = (string)(($stmtCodigo->get_result()->fetch_assoc()['codigo'] ?? '') ?: ('ID ' . $muestra_id));

            $accion = 'entregar';
            $desc = 'Resultados marcados como entregados para el código ' . $codigoMuestra;
            $stmtAudit = $conexion->prepare("INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'resultados', ?, 'muestra', ?, ?, 0, 'entregado', ?)");
            $stmtAudit->bind_param('ississ', $user_id, $user_name, $accion, $muestra_id, $desc, $ip_address);
            if (!$stmtAudit->execute()) {
                throw new Exception('Error al registrar auditoría: ' . $stmtAudit->error);
            }
        } else {
            resultadosRepararVinculoResultadoPorId($conexion, $resultado_id);

            $st = $conexion->prepare("SELECT observaciones, estado FROM resultados WHERE id = ? LIMIT 1");
            $st->bind_param('i', $resultado_id);
            $st->execute();
            $row = $st->get_result()->fetch_assoc();

            if (!$row) {
                throw new Exception('Resultado no encontrado.');
            }
            if (($row['estado'] ?? '') !== 'validado') {
                throw new Exception('El resultado no está validado.');
            }

            $up = $conexion->prepare("UPDATE resultados SET estado = 'entregado' WHERE id = ?");
            $up->bind_param('i', $resultado_id);
            if (!$up->execute()) {
                throw new Exception('No se pudo marcar como entregado.');
            }

            $accion = 'entregar';
            $desc = 'Resultado marcado como entregado';
            $stmtAudit = $conexion->prepare("INSERT INTO auditoria (usuario_id, nombre, modulo, accion, entidad, entidad_id, descripcion, cantidad, estado, ip_address) VALUES (?, ?, 'resultados', ?, 'resultado', ?, ?, 0, 'entregado', ?)");
            $stmtAudit->bind_param('ississ', $user_id, $user_name, $accion, $resultado_id, $desc, $ip_address);
            if (!$stmtAudit->execute()) {
                throw new Exception('Error al registrar auditoría: ' . $stmtAudit->error);
            }
        }

        $conexion->commit();
        $_SESSION['muestra_flash'] = ['icon' => 'success', 'title' => 'Entregado', 'text' => 'Resultado marcado como entregado.'];

    } catch (Exception $e) {
        $conexion->rollback();
        $_SESSION['muestra_flash'] = ['icon' => 'error', 'title' => 'Error', 'text' => $e->getMessage()];
    }

    resultadosRedirect(resultadosConstruirUrlEntrega($paginaEntrega, $filtrosEntrega));
}
?>