function resultadosObtenerLogoDataUri() {
    static $logoDataUri = null;

    if ($logoDataUri !== null) {
        return $logoDataUri;
    }

    if (!function_exists('imagecreatefrompng')) {
        $logoDataUri = '';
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
