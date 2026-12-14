<?php
// config/imagen_nina.php
// Localiza niña.png (o nina.png / variantes) en cualquier carpeta del proyecto
// y devuelve una URL segura lista para <img src>.
function nina_raiz() {
    $root = str_replace('\\', '/', dirname(__DIR__));
    $exts = ['png','jpg','jpeg','webp','gif'];
    $patrones = [
        '/assets/img/ni*.*',
        '/assets/img/*/ni*.*',
        '/assets/img/*/*/ni*.*',
        '/assets/ni*.*',
        '/assets/*/ni*.*',
        '/img/ni*.*',
        '/imagenes/ni*.*',
        '/ni*.*',
    ];
    foreach ($patrones as $p) {
        foreach ((glob($root . $p) ?: []) as $f) {
            $b = basename($f);
            $e = strtolower(pathinfo($b, PATHINFO_EXTENSION));
            if (in_array($e, $exts) && stripos($b, 'ni') === 0) {
                return ltrim(str_replace($root, '', $f), '/');
            }
        }
    }
    foreach ((glob($root . '/assets/img/*.*') ?: []) as $f) {
        $b = basename($f);
        $e = strtolower(pathinfo($b, PATHINFO_EXTENSION));
        if (in_array($e, $exts) && preg_match('/(ni|nina|girl|chica)/i', $b)) {
            return ltrim(str_replace($root, '', $f), '/');
        }
    }
    return '';
}
function nina_url($es_raiz = false) {
    $r = nina_raiz();
    if ($r === '') return '';
    $dir = dirname($r);
    $base = rawurlencode(basename($r));
    $rel = ($dir === '.' ? '' : $dir . '/') . $base;
    return ($es_raiz ? '' : '../') . $rel;
}