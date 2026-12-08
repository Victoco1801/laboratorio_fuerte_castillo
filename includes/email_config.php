<?php
// includes/email_config.php
// En lugar de usar autoload, incluimos los archivos manualmente
// PHPMailer está ubicado bajo la carpeta `php/vendor` en este proyecto
require_once __DIR__ . '/../php/vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../php/vendor/phpmailer/phpmailer/src/SMTP.php';
require_once __DIR__ . '/../php/vendor/phpmailer/phpmailer/src/Exception.php';

$emailConfigLocalPath = __DIR__ . '/email_config.local.php';
if (file_exists($emailConfigLocalPath)) {
    require_once $emailConfigLocalPath;
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function emailConfigEnv($key, $default = '') {
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }

    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }

    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return $_SERVER[$key];
    }

    return $default;
}

if (!defined('EMAIL_HOST')) {
    define('EMAIL_HOST', emailConfigEnv('LAB_EMAIL_HOST', 'smtp.gmail.com'));
}

if (!defined('EMAIL_PORT')) {
    define('EMAIL_PORT', intval(emailConfigEnv('LAB_EMAIL_PORT', '587')));
}

if (!defined('EMAIL_USERNAME')) {
    define('EMAIL_USERNAME', emailConfigEnv('LAB_EMAIL_USERNAME', 'laboratoriofuertecastillo@gmail.com'));
}

if (!defined('EMAIL_PASSWORD')) {
    define('EMAIL_PASSWORD', emailConfigEnv('LAB_EMAIL_PASSWORD', ''));
}

if (!defined('EMAIL_FROM')) {
    define('EMAIL_FROM', emailConfigEnv('LAB_EMAIL_FROM', EMAIL_USERNAME));
}

if (!defined('EMAIL_FROM_NAME')) {
    define('EMAIL_FROM_NAME', emailConfigEnv('LAB_EMAIL_FROM_NAME', 'Laboratorio Fuerte Castillo'));
}

function correoSmtpConfigurado() {
    return trim((string)EMAIL_HOST) !== ''
        && intval(EMAIL_PORT) > 0
        && trim((string)EMAIL_USERNAME) !== ''
        && trim((string)EMAIL_PASSWORD) !== ''
        && trim((string)EMAIL_FROM) !== '';
}

function configurarPHPMailer() {
    if (!correoSmtpConfigurado()) {
        return false;
    }

    $mail = new PHPMailer(true);
    $password = preg_replace('/\s+/', '', (string)EMAIL_PASSWORD);
    
    try {
        // Configuración del servidor
        $mail->isSMTP();
        $mail->Host       = EMAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = EMAIL_USERNAME;
        $mail->Password   = $password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = EMAIL_PORT;
        $mail->CharSet    = 'UTF-8';
        
        // Remitente
        $mail->setFrom(EMAIL_FROM, EMAIL_FROM_NAME);
        
        return $mail;
    } catch (Exception $e) {
        error_log("Error configurando PHPMailer: " . $e->getMessage());
        return false;
    }
}