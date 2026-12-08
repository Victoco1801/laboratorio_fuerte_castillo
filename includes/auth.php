<?php
// includes/auth.php
// Manejo de autenticación (login, sesión, logout)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

function obtenerDireccionIpCliente() {
    $headers = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];

    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            $ip = trim(explode(',', $_SERVER[$header])[0]);
            return $ip !== '' ? $ip : null;
        }
    }

    return null;
}

function registrarSesionUsuario($usuario_id, $conexion = null) {
    if (!$conexion) {
        require_once __DIR__ . '/database.php';
        global $conexion;
    }

    $token_sesion = session_id();
    if ($token_sesion === '') {
        return false;
    }

    $direccion_ip = obtenerDireccionIpCliente();
    $agente_usuario = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $fecha_expiracion = date('Y-m-d H:i:s', strtotime('+8 hours'));

    $sql = "INSERT INTO sesiones_usuario (usuario_id, token_sesion, direccion_ip, agente_usuario, fecha_inicio, ultima_actividad, fecha_expiracion, activa) VALUES (?, ?, ?, ?, NOW(), NOW(), ?, 1)";
    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("issss", $usuario_id, $token_sesion, $direccion_ip, $agente_usuario, $fecha_expiracion);
    if (!$stmt->execute()) {
        return false;
    }

    $_SESSION['sesion_usuario_id'] = $conexion->insert_id;
    return true;
}

function cerrarSesionUsuarioActiva($conexion = null) {
    if (!$conexion) {
        require_once __DIR__ . '/database.php';
        global $conexion;
    }

    $sesion_usuario_id = $_SESSION['sesion_usuario_id'] ?? null;
    $token_sesion = session_id();

    if ($sesion_usuario_id) {
        $sql = "UPDATE sesiones_usuario SET activa = 0, fecha_cierre = NOW(), ultima_actividad = NOW() WHERE id = ? AND activa = 1";
        $stmt = $conexion->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $sesion_usuario_id);
            $stmt->execute();
        }
        unset($_SESSION['sesion_usuario_id']);
        return true;
    }

    if ($token_sesion !== '') {
        $sql = "UPDATE sesiones_usuario SET activa = 0, fecha_cierre = NOW(), ultima_actividad = NOW() WHERE token_sesion = ? AND activa = 1 ORDER BY id DESC LIMIT 1";
        $stmt = $conexion->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("s", $token_sesion);
            $stmt->execute();
            return true;
        }
    }

    return false;
}

function obtenerUltimoAccesoUsuario($usuario_id, $conexion = null) {
    if (!$conexion) {
        require_once __DIR__ . '/database.php';
        global $conexion;
    }

    $sesion_actual_id = $_SESSION['sesion_usuario_id'] ?? 0;
    $sql = "SELECT fecha_inicio FROM sesiones_usuario WHERE usuario_id = ? AND id <> ? ORDER BY fecha_inicio DESC LIMIT 1";
    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param("ii", $usuario_id, $sesion_actual_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $sesion = $resultado ? $resultado->fetch_assoc() : null;

    return $sesion['fecha_inicio'] ?? null;
}

// ---------- FUNCIÓN: login ----------
// ---------- FUNCIÓN: login (Con Bloqueo de Seguridad) ----------
function login($usuario, $password) {
    global $conexion;

    // 1. Buscamos al usuario (estatus: 1=activo, 0=inactivo admin, 2=bloqueado por intentos)
    $sql = "SELECT id, nombre, usuario, password, id_rol, estatus, intentos_fallidos FROM usuarios WHERE usuario = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $user = $resultado->fetch_assoc();

    if ($user) {
        // 2. Validar estado de cuenta
        if ((int)$user['estatus'] === 0) {
            $_SESSION['error_login'] = "Cuenta inactiva por administración. Contacta al administrador para habilitar el acceso.";
            return false;
        }

        if ((int)$user['estatus'] === 2) {
            $_SESSION['error_login'] = "Cuenta bloqueada por intentos fallidos. Recupera tu acceso desde '¿Olvidaste tu contraseña?'.";
            return false;
        }

        // 3. Verificar si la contraseña es correcta
        if (password_verify($password, $user['password'])) {
            // --- ÉXITO ---
            // Limpiamos los intentos fallidos por si tenía errores previos
            $reset = $conexion->prepare("UPDATE usuarios SET intentos_fallidos = 0 WHERE id = ?");
            $reset->bind_param("i", $user['id']);
            $reset->execute();

            session_regenerate_id(true);

            // Seteamos las variables de sesión que ya usas
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nombre'] = $user['nombre'];  
            $_SESSION['usuario'] = $user['usuario'];
            $_SESSION['id_rol'] = $user['id_rol'];
            registrarSesionUsuario($user['id'], $conexion);
            return true;

        } else {
            // --- CONTRASEÑA INCORRECTA ---
            $nuevos_intentos = $user['intentos_fallidos'] + 1;

            if ($nuevos_intentos >= 3) {
                // BLOQUEO RECUPERABLE (estatus 2)
                $bloquear = $conexion->prepare("UPDATE usuarios SET estatus = 2, intentos_fallidos = 3 WHERE id = ?");
                $bloquear->bind_param("i", $user['id']);
                $bloquear->execute();
                $_SESSION['error_login'] = "Acceso denegado. Has agotado tus 3 intentos. Recupera la cuenta con '¿Olvidaste tu contraseña?'.";
            } else {
                // INCREMENTAR FALLO
                $sumar = $conexion->prepare("UPDATE usuarios SET intentos_fallidos = ? WHERE id = ?");
                $sumar->bind_param("ii", $nuevos_intentos, $user['id']);
                $sumar->execute();
                
                $restantes = 3 - $nuevos_intentos;
                $_SESSION['error_login'] = "Contraseña incorrecta. Te quedan $restantes intentos.";
            }
            return false;
        }
    } else {
        // El usuario no existe
        $_SESSION['error_login'] = "El usuario ingresado no está registrado.";
        return false;
    }
}

// ---------- FUNCIÓN: isLoggedIn ----------
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// ---------- FUNCIÓN: currentUser ----------
function currentUser() {
    return isLoggedIn() ? $_SESSION['usuario'] : null;
}

function getResetTokenLifetimeMinutes() {
    return 3;
}

function getActiveResetTokenData($user_id, $conexion = null, $token = null) {
    if (!$conexion) {
        require_once __DIR__ . '/database.php';
        global $conexion;
    }

    $max_remaining_seconds = getResetTokenLifetimeMinutes() * 60;
    $sql = "SELECT reset_token, token_expiracion FROM usuarios WHERE id = ? AND reset_token IS NOT NULL AND token_expiracion IS NOT NULL AND token_expiracion > NOW() AND TIMESTAMPDIFF(SECOND, NOW(), token_expiracion) <= ?";
    if ($token !== null && $token !== '') {
        $sql .= " AND reset_token = ?";
    }
    $sql .= " LIMIT 1";

    $stmt = $conexion->prepare($sql);
    if ($token !== null && $token !== '') {
        $stmt->bind_param("iis", $user_id, $max_remaining_seconds, $token);
    } else {
        $stmt->bind_param("ii", $user_id, $max_remaining_seconds);
    }
    $stmt->execute();
    $resultado = $stmt->get_result();
    $token_data = $resultado->fetch_assoc();

    return $token_data ?: null;
}

function createResetToken($user_id, $conexion = null) {
    if (!$conexion) {
        require_once __DIR__ . '/database.php';
        global $conexion;
    }

    $token = sprintf('%06d', random_int(0, 999999));
    $expiracion = date('Y-m-d H:i:s', strtotime('+' . getResetTokenLifetimeMinutes() . ' minutes'));

    $sql = "UPDATE usuarios SET reset_token = ?, token_expiracion = ? WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ssi", $token, $expiracion, $user_id);

    if (!$stmt->execute()) {
        return null;
    }

    return [
        'reset_token' => $token,
        'token_expiracion' => $expiracion,
    ];
}

function getResetTokenMinutesRemaining($token_expiracion) {
    $remaining_seconds = strtotime($token_expiracion) - time();
    if ($remaining_seconds <= 0) {
        return 0;
    }

    return (int)ceil($remaining_seconds / 60);
}

function dispatchPasswordResetToken($user_id, $email, $nombre, $conexion = null, $allow_resend = false) {
    if (!$conexion) {
        require_once __DIR__ . '/database.php';
        global $conexion;
    }

    $token_data = getActiveResetTokenData($user_id, $conexion);

    if ($token_data && !$allow_resend) {
        return [
            'ok' => true,
            'status' => 'active',
            'token' => $token_data['reset_token'],
            'token_expiracion' => $token_data['token_expiracion'],
            'minutes_remaining' => getResetTokenMinutesRemaining($token_data['token_expiracion']),
        ];
    }

    if (!$token_data) {
        $token_data = createResetToken($user_id, $conexion);
        if (!$token_data) {
            return [
                'ok' => false,
                'message' => 'Error al generar el token de seguridad.',
            ];
        }
    }

    $token = $token_data['reset_token'];
    if (!enviarTokenPorEmail($email, $nombre, $token, $conexion)) {
        return [
            'ok' => false,
            'message' => 'Error al enviar el correo. Intenta nuevamente.',
        ];
    }

    return [
        'ok' => true,
        'status' => $allow_resend ? 'resent' : 'sent',
        'token' => $token,
        'token_expiracion' => $token_data['token_expiracion'],
        'minutes_remaining' => getResetTokenMinutesRemaining($token_data['token_expiracion']),
    ];
}

/*
 * Formatea la cédula mostrando la inicial según el tipo de persona.
 * Ej: tipo_persona='Venezolano', cedula='12345678' -> 'V - 12345678'
 */
function formatCedulaPrefix($tipo_persona, $cedula) {
    if (empty($cedula)) return '';

    $map = [
        'Venezolano' => 'V', 'Extranjero' => 'E', 'Jurídico' => 'J', 'Juridico' => 'J', 'Pasaporte' => 'P',
        'V' => 'V', 'E' => 'E', 'J' => 'J', 'P' => 'P'
    ];

    $key = $tipo_persona ?: '';
    // Normalizar espacios y acentos mínimos
    $key = trim($key);

    $initial = $map[$key] ?? null;
    if ($initial === null) {
        // Intentar tomar la primera letra en mayúscula si no coincide exactamente
        $initial = strtoupper(substr($key, 0, 1));
        if (!preg_match('/[A-Z]/', $initial)) {
            $initial = '';
        }
    }

    return ($initial !== '') ? ($initial . ' - ' . $cedula) : $cedula;
}

// Validar que el email pertenezca a dominios permitidos del laboratorio
function validarEmailPermitido($email) {
    $email = trim($email);
    if ($email === '') return true;

    return (bool)preg_match('/^[A-Za-z0-9._%+-]+@(gmail\.com|hotmail\.com|outlook\.com|yahoo\.com|icloud\.com)$/i', $email);
}

// Validar que un texto contenga solo letras (incluye acentos) y espacios
function validarSoloLetras($texto) {
    $texto = trim($texto);
    if ($texto === '') return false;
    return (bool)preg_match('/^[\p{L} ]+$/u', $texto);
}

// includes/auth.php
// ... (código existente de login, isLoggedIn, currentUser)

// ---------- FUNCIÓN: enviarTokenPorEmail ----------
function enviarTokenPorEmail($email, $nombre, $token, $conexion = null) {
    if (!$conexion) {
        require_once __DIR__ . '/database.php'; // Conexión fallback
        global $conexion;
    }
   
 require_once __DIR__ . '/email_config.php';
    
    $ttl_minutes = getResetTokenLifetimeMinutes();
    $enlace = "http://" . $_SERVER['HTTP_HOST'] . "/laboratorio_fuerte_castillo/index.php?page=login&action=enter_token&token=$token";
    
    try {
        $mail = configurarPHPMailer();
        if (!$mail) return false;
        
        // ✅ INCORPORAR IMAGEN EMBEBIDA CORRECTAMENTE
        $ruta_logo = __DIR__ . '/../assets/logo/logo.png';
        if (file_exists($ruta_logo)) {
            $mail->AddEmbeddedImage($ruta_logo, 'logoimg', 'Logo_lab_fuerte_castillo.png');
        }
        
        // Destinatario
        $mail->addAddress($email, $nombre);
        
        // Contenido
        $mail->isHTML(true);
        $mail->Subject = 'Recuperación de contraseña - Laboratorio Fuerte Castillo';
        
        $mail->Body = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <style>
                body { 
                    font-family: 'Poppins', 'Segoe UI', sans-serif; 
                    background: #f8f9fa; 
                    padding: 20px; 
                    color: #333;
                    margin: 0;
                }
                .container { 
                    max-width: 600px; 
                    margin: 0 auto; 
                    background: white; 
                    border-radius: 15px; 
                    overflow: hidden; 
                    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                }
                .header { 
                    background: #FFFFFF;
                    background: rgb(5, 96, 148);
                    padding: 20px; 
                    text-align: center;
                }
                .logo {
                    max-width: 200px;
                    height: auto;
                    
                }
                .content { 
                    padding: 30px; 
                    background: #ffffff;
                }
                .button { 
                    background: #388E3C; 
                    color: white; 
                    padding: 15px 30px; 
                    text-decoration: none; 
                    border-radius: 10px; 
                    font-weight: 600; 
                    display: inline-block;
                    margin: 15px 0;
                    transition: all 0.3s ease;
                }
                .button:hover {
                    background: #2c6fbb;
                }
                .token { 
                    background: #ffffff;
                    padding: 18px 20px; 
                    border-radius: 12px; 
                    font-family: 'Courier New', monospace; 
                    font-size: 32px; 
                    font-weight: bold;
                    color: #1f2937; 
                    text-align: center;
                    margin: 25px 0;
                    letter-spacing: 8px;
                    border: 2px solid #cfd8e3;
                    box-shadow: inset 0 2px 4px rgba(15, 23, 42, 0.08);
                }
                .token-label {
                    display: block;
                    font-family: 'Poppins', 'Segoe UI', sans-serif;
                    font-size: 12px;
                    font-weight: 600;
                    letter-spacing: 1px;
                    text-transform: uppercase;
                    color: #64748b;
                    margin-bottom: 10px;
                }
                .footer { 
                    background: #2d3748; 
                    color: white; 
                    padding: 25px; 
                    text-align: center; 
                    font-size: 12px;
                    border-top: 3px solid #FF9B58;
                }
                .warning {
                    background: #fff3cd;
                    border: 1px solid #ffeaa7;
                    border-radius: 8px;
                    padding: 15px;
                    margin: 20px 0;
                    color: #856404;
                }
                .info-text {
                    color: #6c757d;
                    font-size: 14px;
                    line-height: 1.6;
                }
                @media (max-width: 600px) {
                    .container {
                        border-radius: 10px;
                        margin: 10px;
                    }
                    .token {
                        font-size: 24px;
                        letter-spacing: 5px;
                        padding: 15px;
                    }
                    .logo {
                        max-width: 150px;
                    }
                }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    " . (file_exists($ruta_logo) ? "<img src='cid:logoimg' alt='Laboratorio Fuerte Castillo' class='logo'>" : "<h2>Laboratorio Fuerte Castillo</h2>") . "
                </div>
                
                <div class='content'>
                    <h3 style='color: black; margin-bottom: 20px;'>Hola $nombre,</h3>
                    
                    <p class='info-text'>Has solicitado restablecer tu contraseña en <strong style='color: #000000ff;'>App web de Gestión Administrativa del Laboratorio “Especialidades Bioclínicas Fuerte Castillo”</strong>.</p>
                    
                    <p class='info-text'>Tu token de seguridad es:</p>
                    <div class='token'>
                        $token
                    </div>
                    
                    <div class='warning'>
                        <p style='margin: 0;'>
                            ⚠️ <strong>Importante:</strong> Este token expirara en {$ttl_minutes} minutos.
                        </p>
                    </div>
                    
                    <p class='info-text'>
                        Si no solicitaste este cambio, ignora este mensaje.
                    </p>
                </div>
                
                <div class='footer'>
                    
                    <p style='margin: 0; font-size: 11px; opacity: 0.8;'>
                        &copy; " . date('Y') . " Especialidades Bioclínicas Fuerte Castillo.<br> Todos los derechos reservados.<br>
                        Este es un mensaje automático, por favor no respondas a este correo.
                    </p>
                </div>
            </div>
        </body>
        </html>";
        
        // Texto alternativo para clientes de email que no soportan HTML
        $mail->AltBody = "Hola $nombre,\n\nHas solicitado restablecer tu contraseña en Laboratorio Fuerte Castillo.\n\nTu token de seguridad es: $token\n\nO visita este enlace: $enlace\n\nEste token expira en {$ttl_minutes} minutos.\n\nSi no solicitaste este cambio, ignora este mensaje.\n\n--\nLivenza App - Sistema de gestión inmobiliaria";
        
        if ($mail->send()) {
            error_log("✅ Email enviado exitosamente a: $email");
            return true;
        } else {
            error_log("❌ Error al enviar email: " . $mail->ErrorInfo);
            return false;
        }
        
    } catch (Exception $e) {
        error_log("❌ Excepción al enviar email: " . $e->getMessage());
        return false;
    }
}