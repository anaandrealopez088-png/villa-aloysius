<?php
/**
 * usuario/includes/bootstrap.php
 * Archivo de inicialización centralizado para todas las páginas del panel de usuario
 */

// 1. Iniciar sesión (si no está iniciada)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Verificar que el usuario esté autenticado
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'usuario') {
    header("Location: ../auth/login.php");
    exit;
}

// 3. Cargar configuraciones
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/aplicar_tema.php';
require_once __DIR__ . '/../../config/detectar_idioma.php';

// 4. ✅ PRIMERO definir variables de sesión
$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['usuario_nombre'];

// 5. ✅ DESPUÉS obtener idioma (ahora sí existe $usuario_id)
$idioma_usuario = obtenerIdiomaActivo($pdo, $usuario_id);

// 6. Cargar archivo de idioma con fallback
$archivo_idioma = __DIR__ . '/../../assets/lang/' . $idioma_usuario . '.php';
if (file_exists($archivo_idioma)) {
    $lang = require $archivo_idioma;
} else {
    $lang = require __DIR__ . '/../../assets/lang/es.php';
}
?>