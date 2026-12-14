<?php
// config/detectar_idioma.php
function detectarIdiomaPorNacionalidad($nacionalidad) {
    $n = strtolower(trim($nacionalidad));
    $hispanohablantes = [
        'mexicana','guatemalteca','hondureña','salvadoreña','nicaragüense',
        'costarricense','panameña','cubana','colombiana','argentina',
        'chilena','peruana','española'
    ];
    return in_array($n, $hispanohablantes) ? 'es' : 'en';
}

function obtenerIdiomaActivo($pdo, $usuario_id) {
    if (isset($_SESSION['idioma_preferido']) && $_SESSION['idioma_preferido'] !== '') {
        return $_SESSION['idioma_preferido'];
    }
    try {
        $stmt = $pdo->prepare("SELECT nacionalidad, idioma FROM usuarios WHERE id = :id");
        $stmt->execute(['id' => $usuario_id]);
        $u = $stmt->fetch();
        if ($u) {
            if (!empty($u['idioma']) && $u['idioma'] !== 'auto') {
                $_SESSION['idioma_preferido'] = $u['idioma'];
                return $u['idioma'];
            }
            $det = detectarIdiomaPorNacionalidad($u['nacionalidad'] ?? '');
            $_SESSION['idioma_preferido'] = $det;
            return $det;
        }
    } catch (PDOException $e) {}
    return 'es';
}
?>