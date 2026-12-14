<?php

session_start();

// 1. Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'usuario') {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../config/conexion.php';
require_once 'includes/bootstrap.php';
require_once '../config/aplicar_tema.php';

$usuario_id = $_SESSION['usuario_id'];

// 2. Verificar que venga un ID válido por POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['reservacion_id']) || !is_numeric($_POST['reservacion_id'])) {
    header("Location: mis_reservaciones.php?error=invalido");
    exit;
}

$reservacion_id = (int)$_POST['reservacion_id'];

try {
    // 3. Verificar que la reservación exista, pertenezca al usuario y esté pendiente
    $stmt = $pdo->prepare("
        SELECT id, estado 
        FROM grupos_reservacion 
        WHERE id = :id AND usuario_id = :uid
    ");
    $stmt->execute(['id' => $reservacion_id, 'uid' => $usuario_id]);
    $reservacion = $stmt->fetch();

    // Si no existe o no le pertenece
    if (!$reservacion) {
        header("Location: mis_reservaciones.php?error=no_encontrada");
        exit;
    }

    // Si ya no está pendiente (ya fue aprobada, rechazada o cancelada)
    if ($reservacion['estado'] !== 'pendiente') {
        header("Location: mis_reservaciones.php?error=no_cancelable");
        exit;
    }

    // 4. Actualizar el estado a "cancelada"
    $stmtUpdate = $pdo->prepare("
        UPDATE grupos_reservacion 
        SET estado = 'cancelada' 
        WHERE id = :id AND usuario_id = :uid AND estado = 'pendiente'
    ");
    $stmtUpdate->execute(['id' => $reservacion_id, 'uid' => $usuario_id]);

    // 5. Redirigir con mensaje de éxito
    header("Location: mis_reservaciones.php?exito=cancelada");
    exit;

} catch (PDOException $e) {
    // En caso de error, redirigir con mensaje de error
    header("Location: mis_reservaciones.php?error=server");
    exit;
}
?>