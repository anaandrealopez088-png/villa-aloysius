<?php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'admin') {
    header("Location: ../auth/loginAdmin.php");
    exit;
}

require_once '../config/conexion.php';
require_once '../config/aplicar_tema.php';
require_once 'includes/paginador.php';
$por_pagina = 10;
$pagina_actual = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
$offset = ($pagina_actual - 1) * $por_pagina;

$mensaje = '';
$tipo_msg = '';
$menu_editar = null;

// ============================================
// PROCESAR ACCIONES (Crear, Editar, Eliminar, Toggle)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // A. CREAR O EDITAR MENÚ
    if (isset($_POST['accion']) && in_array($_POST['accion'], ['crear', 'editar'])) {
        $nombre = trim($_POST['nombre']);
        $descripcion = trim($_POST['descripcion'] ?? '');
        $precio = (float)$_POST['precio'];
        $espacio_id = !empty($_POST['espacio_id']) ? (int)$_POST['espacio_id'] : null;
        $menu_id = isset($_POST['menu_id']) ? (int)$_POST['menu_id'] : null;
        
        // Validaciones
        if (empty($nombre)) {
            $mensaje = "⚠️ El nombre del menú es obligatorio.";
            $tipo_msg = 'error';
        } elseif ($precio <= 0) {
            $mensaje = "⚠️ El precio debe ser mayor a 0.";
            $tipo_msg = 'error';
        } else {
            // Manejo de la imagen
            $imagen_nombre = null;
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $archivo = $_FILES['imagen'];
                $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'webp'];
                $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
                
                if (in_array($extension, $extensiones_permitidas) && $archivo['size'] <= 5000000) {
                    // Crear carpeta si no existe
                    $carpeta = '../assets/img/menus/';
                    if (!is_dir($carpeta)) {
                        mkdir($carpeta, 0755, true);
                    }
                    
                    // Generar nombre único
                    $imagen_nombre = strtolower(str_replace(' ', '-', $nombre)) . '-' . time() . '.' . $extension;
                    $ruta_destino = $carpeta . $imagen_nombre;
                    
                    if (!move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                        $imagen_nombre = null;
                    }
                } else {
                    $mensaje = "⚠️ La imagen debe ser JPG, PNG o WEBP y pesar menos de 5MB.";
                    $tipo_msg = 'error';
                }
            }
            
            if (empty($mensaje)) {
                try {
                    if ($_POST['accion'] === 'crear') {
                        $stmt = $pdo->prepare("
                            INSERT INTO menus (nombre, descripcion, precio, espacio_id, imagen, activo) 
                            VALUES (:nombre, :descripcion, :precio, :espacio_id, :imagen, 1)
                        ");
                        $stmt->execute([
                            'nombre' => $nombre,
                            'descripcion' => $descripcion,
                            'precio' => $precio,
                            'espacio_id' => $espacio_id,
                            'imagen' => $imagen_nombre ?? 'default-menu.jpg'
                        ]);
                        $mensaje = "✅ Menú creado exitosamente.";
                        $tipo_msg = 'exito';
                    } else {
                        // Editar
                        if ($imagen_nombre) {
                            // Borrar imagen anterior si no es la default
                            $stmtOld = $pdo->prepare("SELECT imagen FROM menus WHERE id = :id");
                            $stmtOld->execute(['id' => $menu_id]);
                            $oldImg = $stmtOld->fetchColumn();
                            if ($oldImg && $oldImg !== 'default-menu.jpg') {
                                $rutaOld = '../assets/img/menus/' . $oldImg;
                                if (file_exists($rutaOld)) @unlink($rutaOld);
                            }
                            
                            $stmt = $pdo->prepare("
                                UPDATE menus 
                                SET nombre = :nombre, descripcion = :descripcion, 
                                    precio = :precio, espacio_id = :espacio_id, imagen = :imagen 
                                WHERE id = :id
                            ");
                            $stmt->execute([
                                'nombre' => $nombre, 'descripcion' => $descripcion,
                                'precio' => $precio, 'espacio_id' => $espacio_id, 
                                'imagen' => $imagen_nombre, 'id' => $menu_id
                            ]);
                        } else {
                            $stmt = $pdo->prepare("
                                UPDATE menus 
                                SET nombre = :nombre, descripcion = :descripcion, 
                                    precio = :precio, espacio_id = :espacio_id 
                                WHERE id = :id
                            ");
                            $stmt->execute([
                                'nombre' => $nombre, 'descripcion' => $descripcion,
                                'precio' => $precio, 'espacio_id' => $espacio_id, 'id' => $menu_id
                            ]);
                        }
                        $mensaje = "✅ Menú actualizado exitosamente.";
                        $tipo_msg = 'exito';
                    }
                } catch (PDOException $e) {
                    $mensaje = "❌ Error al guardar: " . $e->getMessage();
                    $tipo_msg = 'error';
                }
            }
        }
    }
    
    // B. ELIMINAR MENÚ
    if (isset($_POST['accion']) && $_POST['accion'] === 'eliminar') {
        $id = (int)$_POST['menu_id'];
        try {
            // Verificar si tiene reservaciones asociadas
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM reservacion_menus WHERE menu_id = :id");
            $stmtCheck->execute(['id' => $id]);
            if ($stmtCheck->fetchColumn() > 0) {
                $mensaje = "⚠️ No se puede eliminar: tiene reservaciones asociadas. Desactívalo en su lugar.";
                $tipo_msg = 'error';
            } else {
                // Borrar imagen si no es la default
                $stmtImg = $pdo->prepare("SELECT imagen FROM menus WHERE id = :id");
                $stmtImg->execute(['id' => $id]);
                $img = $stmtImg->fetchColumn();
                if ($img && $img !== 'default-menu.jpg') {
                    $rutaImg = '../assets/img/menus/' . $img;
                    if (file_exists($rutaImg)) @unlink($rutaImg);
                }
                
                $stmt = $pdo->prepare("DELETE FROM menus WHERE id = :id");
                $stmt->execute(['id' => $id]);
                $mensaje = "🗑️ Menú eliminado correctamente.";
                $tipo_msg = 'exito';
            }
        } catch (PDOException $e) {
            $mensaje = "❌ Error al eliminar.";
            $tipo_msg = 'error';
        }
    }
    
    // C. ACTIVAR/DESACTIVAR
    if (isset($_POST['accion']) && $_POST['accion'] === 'toggle') {
        $id = (int)$_POST['menu_id'];
        try {
            $stmt = $pdo->prepare("SELECT activo FROM menus WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $actual = $stmt->fetchColumn();
            $nuevo = $actual ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE menus SET activo = :activo WHERE id = :id");
            $stmt->execute(['activo' => $nuevo, 'id' => $id]);
            $mensaje = $nuevo ? "✅ Menú activado." : "⚠️ Menú desactivado.";
            $tipo_msg = 'exito';
        } catch (PDOException $e) {
            $mensaje = "❌ Error al actualizar estado.";
            $tipo_msg = 'error';
        }
    }
}

// ============================================
// CARGAR DATOS
// ============================================
try {
    // Si viene un ID para editar, cargarlo
    if (isset($_GET['editar']) && is_numeric($_GET['editar'])) {
        $stmt = $pdo->prepare("SELECT * FROM menus WHERE id = :id");
        $stmt->execute(['id' => (int)$_GET['editar']]);
        $menu_editar = $stmt->fetch();
    }
    
    // Cargar todos los menús con el nombre del espacio
    $total_registros = (int)$pdo->query("SELECT COUNT(*) FROM menus")->fetchColumn();
$total_paginas = max(1, ceil($total_registros / $por_pagina));
if ($pagina_actual > $total_paginas) $pagina_actual = $total_paginas;
$offset = ($pagina_actual - 1) * $por_pagina;
$menus = $pdo->query("
    SELECT m.*, e.nombre AS espacio_nombre 
    FROM menus m 
    LEFT JOIN espacios e ON m.espacio_id = e.id 
    ORDER BY m.id DESC LIMIT $por_pagina OFFSET $offset
")->fetchAll();
    
    // Cargar espacios para el select
    $espacios = $pdo->query("SELECT id, nombre FROM espacios WHERE activo = 1 ORDER BY nombre")->fetchAll();
} catch (PDOException $e) {
    $menus = [];
    $espacios = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Menús - Villa Aloysius</title>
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
        .page-header h1 { color: var(--azul-oscuro); font-size: 2rem; margin: 0; }
        
        .btn-volver {
            background-color: #e2e8f0;
            color: var(--azul-oscuro);
            padding: 0.7rem 1.5rem;
            border-radius: 10px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }
        .btn-volver:hover { background-color: #cbd5e0; }
        
        /* Formulario de crear/editar */
        .form-card {
            background: white;
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
            border-left: 5px solid var(--azul-boton);
        }
        .form-card h3 { color: var(--azul-boton); margin-bottom: 1.5rem; font-size: 1.4rem; }
        
        .form-group { margin-bottom: 1.2rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: bold; color: #4a5568; font-size: 0.95rem; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 0.9rem; border: 2px solid #e2e8f0;
            border-radius: 10px; font-size: 1rem; transition: border-color 0.3s;
            box-sizing: border-box;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none; border-color: var(--azul-boton);
        }
        
        .preview-imagen {
            max-width: 200px;
            max-height: 150px;
            border-radius: 10px;
            margin-top: 0.5rem;
            border: 2px solid #e2e8f0;
        }
        
        .form-buttons { display: flex; gap: 1rem; margin-top: 1.5rem; }
        .btn-guardar {
            background-color: var(--azul-boton); color: white;
            padding: 0.9rem 2rem; border: none; border-radius: 10px;
            font-size: 1rem; font-weight: bold; cursor: pointer;
            transition: all 0.3s;
        }
        .btn-guardar:hover { background-color: var(--azul-boton-hover); transform: translateY(-2px); }
        .btn-cancelar-edit {
            background-color: #e2e8f0; color: #2d3748;
            padding: 0.9rem 2rem; border: none; border-radius: 10px;
            font-size: 1rem; font-weight: bold; cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }
        .btn-cancelar-edit:hover { background-color: #cbd5e0; }
        
        /* Tabla de menús */
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead { background-color: #f7fafc; }
        th {
            padding: 1rem; text-align: left; font-weight: bold; color: var(--azul-oscuro);
            border-bottom: 2px solid #e2e8f0; font-size: 0.85rem; text-transform: uppercase;
        }
        td {
            padding: 1rem; border-bottom: 1px solid #e2e8f0; color: #2d3748; vertical-align: middle;
        }
        tr:hover td { background-color: #f8fafc; }
        
        .badge-activo { background-color: #c6f6d5; color: #276749; padding: 0.3rem 0.8rem; border-radius: 15px; font-size: 0.85rem; font-weight: bold; }
        .badge-inactivo { background-color: #fed7d7; color: #9b2c2c; padding: 0.3rem 0.8rem; border-radius: 15px; font-size: 0.85rem; font-weight: bold; }
        
        .acciones-cell { display: flex; gap: 0.5rem; flex-wrap: wrap; }
        .btn-accion {
            padding: 0.5rem 1rem; border: none; border-radius: 6px;
            font-size: 0.85rem; font-weight: bold; cursor: pointer;
            text-decoration: none; display: inline-block; transition: all 0.3s;
        }
        .btn-accion:hover { transform: translateY(-2px); }
        .btn-editar { background-color: #ed8936; color: white; }
        .btn-toggle-on { background-color: #48bb78; color: white; }
        .btn-toggle-off { background-color: #f56565; color: white; }
        .btn-eliminar { background-color: #718096; color: white; }
        
        .alert-exito { background-color: #c6f6d5; border-left: 4px solid #48bb78; color: #276749; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        .alert-error { background-color: #fed7d7; border-left: 4px solid #e53e3e; color: #9b2c2c; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        
        .section-title {
            color: var(--azul-oscuro);
            font-size: 1.5rem;
            margin: 2rem 0 1rem 0;
            padding-bottom: 0.5rem;
            border-bottom: 3px solid var(--azul-boton);
        }
        
        .menu-img-small {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
        }
        
        /* Modo oscuro */
        body.tema-oscuro .form-card, body.tema-oscuro .table-container { background: #2d3748; }
        body.tema-oscuro .form-card h3 { color: #a0aec0; }
        body.tema-oscuro .page-header h1 { color: #f7fafc; }
        body.tema-oscuro .page-header p { color: #a0aec0; }
        body.tema-oscuro th { color: #f7fafc; border-bottom-color: #4a5568; }
        body.tema-oscuro td { color: #e2e8f0; border-bottom-color: #4a5568; }
        body.tema-oscuro tr:hover td { background-color: #4a5568; }
        body.tema-oscuro .form-group label { color: #a0aec0; }
        body.tema-oscuro .form-group input,
        body.tema-oscuro .form-group select,
        body.tema-oscuro .form-group textarea {
            background: #1a202c; color: #f7fafc; border-color: #4a5568;
        }
        body.tema-oscuro .btn-cancelar-edit { background: #4a5568; color: #f7fafc; }
        body.tema-oscuro .btn-volver { background: #4a5568; color: #f7fafc; }
        body.tema-oscuro .preview-imagen { border-color: #4a5568; }
        body.tema-oscuro .menu-img-small { border-color: #4a5568; }
        body.tema-oscuro .section-title { color: #f7fafc; }
        
        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: stretch; }
            th, td { padding: 0.8rem 0.5rem; font-size: 0.85rem; }
            .acciones-cell { flex-direction: column; }
        }
           
</style>
<?php require_once '../assets/diseno.php'; ?>
</head>

<body class="dashboard-body <?= $clase_tema ?>">

    <nav class="navbar">
        <a href="dashboard.php" class="navbar-brand">🏡 Villa Aloysius <span class="badge-admin">ADMIN</span></a>
        <div class="navbar-user">
            <span class="user-name"><?= htmlspecialchars($_SESSION['usuario_nombre']) ?> 👋</span>
            <a href="../auth/logout.php" class="btn-logout">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="dashboard-container">
        
        <div class="page-header">
            <div>
                <h1>🍽️ Gestionar Menús</h1>
                <p style="color: #718096; margin-top: 0.3rem;">Administra los platillos y bebidas disponibles para las reservaciones</p>
            </div>
            <a href="dashboard.php" class="btn-volver">← Volver al Panel</a>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert-<?= $tipo_msg ?>"><?= $mensaje ?></div>
        <?php endif; ?>

        <!-- FORMULARIO CREAR/EDITAR -->
        <div class="form-card">
            <h3><?= $menu_editar ? '✏️ Editar Menú' : '➕ Agregar Nuevo Menú' ?></h3>
            
            <form method="POST" action="gestionar_menus.php<?= $menu_editar ? '?editar=' . $menu_editar['id'] : '' ?>" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="<?= $menu_editar ? 'editar' : 'crear' ?>">
                <?php if ($menu_editar): ?>
                    <input type="hidden" name="menu_id" value="<?= $menu_editar['id'] ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label>Nombre del platillo/bebida *</label>
                    <input type="text" name="nombre" required 
                           value="<?= htmlspecialchars($menu_editar['nombre'] ?? '') ?>" 
                           placeholder="Ej. Tacos al pastor, Café americano...">
                </div>
                
                <div class="form-group">
                    <label>Precio ($) *</label>
                    <input type="number" name="precio" min="0.01" step="0.01" required 
                           value="<?= $menu_editar['precio'] ?? '' ?>" 
                           placeholder="0.00">
                </div>
                
                <div class="form-group">
                    <label>Espacio asociado</label>
                    <select name="espacio_id">
                        <option value="">Selecciona un espacio...</option>
                        <?php foreach ($espacios as $esp): ?>
                            <option value="<?= $esp['id'] ?>" <?= ($menu_editar['espacio_id'] ?? '') == $esp['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($esp['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Descripción (Opcional)</label>
                    <textarea name="descripcion" rows="3" 
                              placeholder="Ej. Incluye refresco de 600ml..."><?= htmlspecialchars($menu_editar['descripcion'] ?? '') ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Imagen del menú <?= $menu_editar ? '(dejar vacío para mantener la actual)' : '' ?></label>
                    <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp">
                    <?php if ($menu_editar && $menu_editar['imagen']): ?>
                        <img src="../assets/img/menus/<?= htmlspecialchars($menu_editar['imagen']) ?>" 
                             class="preview-imagen" 
                             onerror="this.style.display='none'">
                    <?php endif; ?>
                </div>
                
                <div class="form-buttons">
                    <button type="submit" class="btn-guardar">
                        <?= $menu_editar ? '💾 Guardar Cambios' : '➕ Guardar Menú' ?>
                    </button>
                    <?php if ($menu_editar): ?>
                        <a href="gestionar_menus.php" class="btn-cancelar-edit">Cancelar edición</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- LISTA DE MENÚS EXISTENTES -->
        <h2 class="section-title">📋 Menús Registrados (<?= count($menus) ?>)</h2>
        
        <?php if (empty($menus)): ?>
            <div style="background: white; padding: 3rem; border-radius: 15px; text-align: center; color: #718096;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">📭</div>
                <p><strong>No hay menús registrados</strong></p>
                <p>Crea el primero usando el formulario de arriba.</p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Imagen</th>
                                <th>Espacio</th>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Precio</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($menus as $m): ?>
                                <tr>
                                    <td><?= $m['id'] ?></td>
                                    <td>
                                        <img src="../assets/img/menus/<?= htmlspecialchars($m['imagen'] ?: 'default-menu.jpg') ?>" 
                                             alt="<?= htmlspecialchars($m['nombre']) ?>" 
                                             class="menu-img-small"
                                             onerror="this.src='../assets/img/menus/default-menu.jpg'">
                                    </td>
                                    <td><?= htmlspecialchars($m['espacio_nombre'] ?? 'General') ?></td>
                                    <td><strong><?= htmlspecialchars($m['nombre']) ?></strong></td>
                                    <td><?= htmlspecialchars($m['descripcion'] ?: 'Sin descripción') ?></td>
                                    <td><strong>$<?= number_format($m['precio'], 2) ?></strong></td>
                                    <td>
                                        <span class="badge-<?= $m['activo'] ? 'activo' : 'inactivo' ?>">
                                            <?= $m['activo'] ? 'Activo' : 'Inactivo' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="acciones-cell">
                                            <a href="gestionar_menus.php?editar=<?= $m['id'] ?>" class="btn-accion btn-editar">✏️ Editar</a>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="menu_id" value="<?= $m['id'] ?>">
                                                <input type="hidden" name="accion" value="toggle">
                                                <button type="submit" class="btn-accion <?= $m['activo'] ? 'btn-toggle-off' : 'btn-toggle-on' ?>">
                                                    <?= $m['activo'] ? '⏸️ Desactivar' : '▶️ Activar' ?>
                                                </button>
                                            </form>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('¿Seguro que deseas eliminar este menú?');">
                                                <input type="hidden" name="menu_id" value="<?= $m['id'] ?>">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <button type="submit" class="btn-accion btn-eliminar">🗑️</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?= renderPaginador($pagina_actual, $total_paginas, 'gestionar_menus.php') ?>
        <?php endif; ?>

    </div>
    <script src="../assets/js/sonidos.js"></script>

</body>
</html>