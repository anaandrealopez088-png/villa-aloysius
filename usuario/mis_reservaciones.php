<?php
session_start();
if (!isset($_SESSION['usuario_id'])) { 
    header("Location: ../auth/login.php"); 
    exit; 
}
require_once '../config/conexion.php';
require_once 'includes/bootstrap.php';
require_once '../config/aplicar_tema.php'; 
require_once '../config/detectar_idioma.php';
$idioma_usuario = obtenerIdiomaActivo($pdo, $usuario_id);
$lang = require "../assets/lang/{$idioma_usuario}.php";

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['usuario_nombre'];
$mensaje = '';
$tipo_msg = '';


// 1. MANEJO DE MENSAJES (Éxito / Error)

if (isset($_GET['exito'])) {
    if ($_GET['exito'] === 'modificado') {
        $mensaje = "✅ Reservación modificada exitosamente.";
        $tipo_msg = 'exito';
    } elseif ($_GET['exito'] === 'cancelada') {
        $mensaje = "✅ Reservación cancelada correctamente.";
        $tipo_msg = 'exito';
    }
}

if (isset($_GET['error'])) {
    $errores = [
        'no_editable' => "⚠️ Esta reservación no se puede editar (ya fue procesada).",
        'no_encontrada' => "⚠️ La reservación no existe o no te pertenece.",
        'no_cancelable' => "⚠️ Solo se pueden cancelar reservaciones pendientes.",
        'invalido' => "⚠️ Solicitud inválida.",
        'server' => "❌ Ocurrió un error al procesar la solicitud."
    ];
    $mensaje = $errores[$_GET['error']] ?? "⚠️ Ocurrió un error.";
    $tipo_msg = 'error';
}

// ==========================================
// 2. FILTROS: Pestaña activa y Búsqueda
// ==========================================
$pestaña = $_GET['tab'] ?? 'todas';
$filtro_busqueda = trim($_GET['buscar'] ?? '');

$pestañas_validas = ['todas', 'pendiente', 'aprobada', 'rechazada', 'cancelada'];
if (!in_array($pestaña, $pestañas_validas)) $pestaña = 'todas';

try {
    // Consulta base
    $sql = "SELECT * FROM grupos_reservacion WHERE usuario_id = :uid";
    
    // Filtro por estado (pestaña)
    if ($pestaña !== 'todas') {
        $sql .= " AND estado = :estado";
    }
    
    // Filtro por búsqueda (folio)
    if (!empty($filtro_busqueda)) {
        $sql .= " AND folio LIKE :buscar";
    }
    
    $sql .= " ORDER BY id DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':uid', $usuario_id, PDO::PARAM_INT);
    
    if ($pestaña !== 'todas') {
        $stmt->bindValue(':estado', $pestaña, PDO::PARAM_STR);
    }
    
    if (!empty($filtro_busqueda)) {
        $stmt->bindValue(':buscar', '%' . $filtro_busqueda . '%', PDO::PARAM_STR);
    }
    
    $stmt->execute();
    $lista = $stmt->fetchAll();
    
    // Contadores para cada pestaña
    $contadorStmt = $pdo->prepare("SELECT estado, COUNT(*) as total FROM grupos_reservacion WHERE usuario_id = :uid GROUP BY estado");
    $contadorStmt->execute(['uid' => $usuario_id]);
    $contadores = ['pendiente' => 0, 'aprobada' => 0, 'rechazada' => 0, 'cancelada' => 0];
    while ($row = $contadorStmt->fetch()) {
        $contadores[$row['estado']] = (int)$row['total'];
    }
    $contadores['todas'] = array_sum($contadores);
    
} catch (PDOException $e) {
    $mensaje = "Error al cargar las reservaciones.";
    $tipo_msg = 'error';
    $lista = [];
    $contadores = ['todas' => 0, 'pendiente' => 0, 'aprobada' => 0, 'rechazada' => 0, 'cancelada' => 0];
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Reservaciones - Villa Aloysius</title>
    <link rel="stylesheet" href="../assets/estilos.css">
    <style>
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .page-header h2 { color: var(--azul-oscuro); font-size: 2rem; margin: 0; }
        
        /* Barra de búsqueda */
        .search-container { display: flex; gap: 0.5rem; max-width: 400px; flex: 1; }
        .search-input {
            flex: 1; padding: 0.8rem 1rem; border: 2px solid #e2e8f0;
            border-radius: 10px; font-size: 1rem; transition: border-color 0.3s;
        }
        .search-input:focus { outline: none; border-color: var(--azul-boton); box-shadow: 0 0 0 3px rgba(90, 103, 216, 0.1); }
        .search-btn {
            background-color: var(--azul-boton); color: white; padding: 0.8rem 1.5rem;
            border: none; border-radius: 10px; font-size: 1rem; font-weight: bold;
            cursor: pointer; transition: all 0.3s; white-space: nowrap;
        }
        .search-btn:hover { background-color: var(--azul-boton-hover); transform: translateY(-2px); }
        .clear-search {
            background-color: #e2e8f0; color: #2d3748; padding: 0.8rem 1rem;
            border: none; border-radius: 10px; text-decoration: none; font-size: 0.9rem;
            transition: all 0.3s; display: inline-flex; align-items: center;
        }
        .clear-search:hover { background-color: #cbd5e0; }
        
        /* PESTAÑAS */
        .tabs-container {
            display: flex; gap: 0.5rem; margin-bottom: 2rem; flex-wrap: wrap;
            background: white; padding: 0.5rem; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .tab-btn {
            flex: 1; min-width: 130px; padding: 0.9rem 1rem; border: none; border-radius: 10px;
            background: transparent; color: #718096; font-size: 0.9rem; font-weight: bold;
            cursor: pointer; transition: all 0.3s; display: flex; align-items: center;
            justify-content: center; gap: 0.5rem; text-decoration: none;
        }
        .tab-btn:hover { background-color: #f7fafc; color: var(--azul-oscuro); }
        .tab-btn.active { background-color: var(--azul-boton); color: white; box-shadow: 0 4px 12px rgba(90, 103, 216, 0.3); }
        .tab-badge { background-color: rgba(255,255,255,0.3); padding: 0.2rem 0.6rem; border-radius: 12px; font-size: 0.8rem; font-weight: bold; }
        .tab-btn:not(.active) .tab-badge { background-color: #e2e8f0; color: #718096; }
        
        /* Tabla */
        .table-container { background: white; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 2rem; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead { background-color: #f7fafc; }
        th { padding: 1rem; text-align: left; font-weight: bold; color: var(--azul-oscuro); border-bottom: 2px solid #e2e8f0; font-size: 0.85rem; text-transform: uppercase; }
        td { padding: 1rem; border-bottom: 1px solid #e2e8f0; color: #2d3748; vertical-align: middle; }
        tr:hover td { background-color: #f8fafc; }
        
        .badge { display: inline-block; padding: 0.4rem 0.8rem; border-radius: 20px; font-size: 0.85rem; font-weight: bold; text-transform: capitalize; }
        .badge-pendiente { background-color: #fefcbf; color: #b7791f; }
        .badge-aprobada { background-color: #c6f6d5; color: #276749; }
        .badge-rechazada, .badge-cancelada { background-color: #fed7d7; color: #9b2c2c; }
        
        .acciones-cell { display: flex; gap: 0.5rem; flex-wrap: wrap; }
        .btn-accion {
            padding: 0.5rem 1rem; border: none; border-radius: 6px; font-size: 0.85rem;
            font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; transition: all 0.3s;
        }
        .btn-accion:hover { transform: translateY(-2px); }
        .btn-ver { background-color: var(--azul-boton); color: white; }
        .btn-editar { background-color: #ed8936; color: white; }
        .btn-cancelar { background-color: #f56565; color: white; }
        
        .no-results { text-align: center; padding: 3rem; color: #718096; }
        .no-results-icon { font-size: 3rem; margin-bottom: 1rem; }
        
        .alert-exito { background-color: #c6f6d5; border-left: 4px solid #48bb78; color: #276749; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        .alert-error { background-color: #fed7d7; border-left: 4px solid #e53e3e; color: #9b2c2c; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        
        .results-info { background-color: #f7fafc; padding: 0.8rem 1rem; border-radius: 8px; margin-bottom: 1rem; color: #4a5568; font-size: 0.95rem; }
        
        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: stretch; }
            .search-container { max-width: 100%; }
            .tab-btn { min-width: 100px; padding: 0.8rem; font-size: 0.8rem; }
            th, td { padding: 0.8rem 0.5rem; font-size: 0.85rem; }
            .acciones-cell { flex-direction: column; }
        }

        /* Ajustes para modo oscuro */
        body.tema-oscuro .tabs-container, body.tema-oscuro .table-container { background: #2d3748; }
        body.tema-oscuro .page-header h2 { color: #f7fafc; }
        body.tema-oscuro th { color: #f7fafc; border-bottom-color: #4a5568; }
        body.tema-oscuro td { color: #e2e8f0; border-bottom-color: #4a5568; }
        body.tema-oscuro tr:hover td { background-color: #4a5568; }
        body.tema-oscuro .results-info { background-color: #4a5568; color: #e2e8f0; }
        
</style>
<?php require_once '../assets/diseno.php'; ?>
</head>
<body class="dashboard-body <?= $clase_tema ?>">

    <nav class="navbar">
        <a href="dashboard.php" class="navbar-brand">🏡 Villa Aloysius</a>
        <div class="navbar-user">
            <span class="user-name">Hola, <?= htmlspecialchars($usuario_nombre) ?> 👋</span>
            <a href="../auth/logout.php" class="btn-logout">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="dashboard-container">
        
        <?php if (!empty($mensaje)): ?>
            <div class="alert-<?= $tipo_msg ?>"><?= $mensaje ?></div>
        <?php endif; ?>

        <div class="page-header">
            <h2>📋 Mis Reservaciones</h2>
            
            <form method="GET" action="mis_reservaciones.php" class="search-container">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($pestaña) ?>">
                <input 
                    type="text" 
                    name="buscar" 
                    class="search-input" 
                    placeholder="🔍 Buscar por folio..." 
                    value="<?= htmlspecialchars($filtro_busqueda) ?>"
                >
                <button type="submit" class="search-btn">Buscar</button>
                <?php if (!empty($filtro_busqueda)): ?>
                    <a href="mis_reservaciones.php?tab=<?= $pestaña ?>" class="clear-search">✕</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- PESTAÑAS -->
        <div class="tabs-container">
            <a href="mis_reservaciones.php?tab=todas&buscar=<?= urlencode($filtro_busqueda) ?>" 
               class="tab-btn <?= $pestaña === 'todas' ? 'active' : '' ?>">
                📂 Todas <span class="tab-badge"><?= $contadores['todas'] ?></span>
            </a>
            <a href="mis_reservaciones.php?tab=pendiente&buscar=<?= urlencode($filtro_busqueda) ?>" 
               class="tab-btn <?= $pestaña === 'pendiente' ? 'active' : '' ?>">
                ⏳ Pendientes <span class="tab-badge"><?= $contadores['pendiente'] ?></span>
            </a>
            <a href="mis_reservaciones.php?tab=aprobada&buscar=<?= urlencode($filtro_busqueda) ?>" 
               class="tab-btn <?= $pestaña === 'aprobada' ? 'active' : '' ?>">
                ✅ Aprobadas <span class="tab-badge"><?= $contadores['aprobada'] ?></span>
            </a>
            <a href="mis_reservaciones.php?tab=rechazada&buscar=<?= urlencode($filtro_busqueda) ?>" 
               class="tab-btn <?= $pestaña === 'rechazada' ? 'active' : '' ?>">
                ❌ Rechazadas <span class="tab-badge"><?= $contadores['rechazada'] ?></span>
            </a>
            <a href="mis_reservaciones.php?tab=cancelada&buscar=<?= urlencode($filtro_busqueda) ?>" 
               class="tab-btn <?= $pestaña === 'cancelada' ? 'active' : '' ?>">
                🚫 Canceladas <span class="tab-badge"><?= $contadores['cancelada'] ?></span>
            </a>
        </div>

        <?php if (!empty($filtro_busqueda)): ?>
            <div class="results-info">
                🔍 Buscando folio: <strong>"<?= htmlspecialchars($filtro_busqueda) ?>"</strong> 
                en <strong><?= ucfirst($pestaña) ?></strong> → <?= count($lista) ?> resultado(s)
            </div>
        <?php endif; ?>

        <?php if (empty($lista)): ?>
            <div class="table-container">
                <div class="no-results">
                    <div class="no-results-icon">📭</div>
                    <?php if (!empty($filtro_busqueda)): ?>
                        <p><strong>No se encontraron reservaciones</strong> con ese folio en esta categoría.</p>
                        <p style="margin-top: 1rem;">
                            <a href="mis_reservaciones.php?tab=<?= $pestaña ?>" style="color: var(--azul-boton); font-weight: bold;">Limpiar búsqueda</a>
                        </p>
                    <?php else: ?>
                        <p><strong>No tienes reservaciones <?= $pestaña !== 'todas' ? 'en esta categoría' : 'aún' ?></strong></p>
                        <?php if ($pestaña === 'todas'): ?>
                            <p style="margin-top: 1rem;">
                                <a href="NuevaReservacion.php" style="color: var(--azul-boton); font-weight: bold;">➕ Crear mi primera reservación</a>
                            </p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="table-container">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Folio</th>
                                <th>Fecha Solicitada</th>
                                <th>Personas</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lista as $r): ?>
                                <tr>
                                    <td><strong style="color: var(--azul-boton);"><?= htmlspecialchars($r['folio']) ?></strong></td>
                                    <td><?= $r['fecha'] ? date('d/m/Y', strtotime($r['fecha'])) : 'No especificada' ?></td>
                                    <td><?= $r['cantidad_personas'] ?> persona(s)</td>
                                    <td><span class="badge badge-<?= $r['estado'] ?>"><?= ucfirst($r['estado']) ?></span></td>
                                    <td>
                                        <div class="acciones-cell">
                                            <?php if ($r['estado'] === 'pendiente'): ?>
                                                <a href="editar_reservacion.php?id=<?= $r['id'] ?>" class="btn-accion btn-editar">✏️ Modificar</a>
                                                <form method="POST" action="cancelar_reservacion.php" style="display:inline;" onsubmit="return confirm('¿Seguro que deseas cancelar esta reservación?');">
                                                    <input type="hidden" name="reservacion_id" value="<?= $r['id'] ?>">
                                                    <button type="submit" class="btn-accion btn-cancelar">❌ Cancelar</button>
                                                </form>
                                            <?php elseif ($r['estado'] === 'aprobada'): ?>
                                                <a href="../admin/comprobante.php?id=<?= $r['id'] ?>" class="btn-accion btn-ver" target="_blank">📄 Comprobante</a>
                                            <?php else: ?>
                                                <span style="color: #718096; font-size: 0.85rem;">—</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 2rem;">
            <a href="NuevaReservacion.php" style="display: inline-block; background-color: var(--azul-boton); color: white; padding: 1rem 2rem; border-radius: 10px; text-decoration: none; font-weight: bold; font-size: 1.1rem; box-shadow: 0 4px 15px rgba(90, 103, 216, 0.3); transition: all 0.3s;">
                ➕ Crear Nueva Reservación
            </a>
        </div>

    </div>

    <script src="../assets/js/sonidos.js"></script>
</body>
</html>