<?php

session_start();


if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../config/conexion.php';
require_once '../config/aplicar_tema_admin.php'; 

$admin_nombre = $_SESSION['usuario_nombre'];

try {
    
    $stmtPendientes = $pdo->query("SELECT COUNT(*) as total FROM grupos_reservacion WHERE estado = 'pendiente'");
    $pendientes = $stmtPendientes->fetch()['total'];


    $stmtTotal = $pdo->query("SELECT COUNT(*) as total FROM grupos_reservacion");
    $totalReservas = $stmtTotal->fetch()['total'];

    $stmtUsuarios = $pdo->query("SELECT COUNT(*) as total FROM usuarios");
    $totalUsuarios = $stmtUsuarios->fetch()['total'];

} catch (PDOException $e) {
    $pendientes = 0;
    $totalReservas = 0;
    $totalUsuarios = 0;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrativo - Villa Aloysius</title>
    <link rel="stylesheet" href="../assets/estilos.css">
</head>
<body class="dashboard-body <?= $clase_tema ?>">

   
    <nav class="navbar">
        <a href="dashboard.php" class="navbar-brand">🏡 Villa Aloysius <span class="badge-admin">ADMIN</span></a>
        <div class="navbar-user">
            <span class="user-name">Hola, <?= htmlspecialchars($admin_nombre) ?> 👋</span>
            <a href="../auth/logout.php" class="btn-logout">Cerrar Sesión</a>
        </div>
    </nav>

   
    <div class="dashboard-container">
        
        <div class="welcome-section">
            <h1>Panel de Control</h1>
            <p>Bienvenido al centro de administración. Aquí puedes gestionar las reservaciones y usuarios.</p>
        </div>


        <div class="stats-grid">
            <div class="stat-card">
                <h3>Reservaciones Pendientes</h3>
                <div class="number" style="color: #d69e2e;"><?= $pendientes ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Reservaciones</h3>
                <div class="number"><?= $totalReservas ?></div>
            </div>
            <div class="stat-card">
                <h3>Usuarios Registrados</h3>
                <div class="number"><?= $totalUsuarios ?></div>
            </div>
        </div>

        <h2 style="color: var(--azul-oscuro); margin-bottom: 1rem;">Gestión del Sistema</h2>
        <div class="actions-grid">
            <a href="gestionar_reservaciones.php" class="action-btn">
                📋 Gestionar Reservaciones
            </a>
            <a href="gestionar_usuarios.php" class="action-btn">
                👥 Gestionar Usuarios
            </a>
            <a href="gestionar_espacios.php" class="action-btn">
                🏠 Gestionar Espacios
            </a>
            <a href="gestionar_menus.php" class="action-btn">
                🍽️ Gestionar Menús
            
            </a>
            <a href="configuracion.php" class="action-btn">
    <span class="icon">⚙️</span>
    <span>Configuración</span>
</a>
        
        </div>

    </div>
    <script src="../assets/js/sonidos.js"></script>

</body>
</html>