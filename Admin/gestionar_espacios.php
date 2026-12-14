<?php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'admin') {
    header("Location: ../auth/loginAdmin.php");
    exit;
}

require_once '../config/conexion.php';
require_once '../config/aplicar_tema.php';
require_once 'includes/paginador.php';
$por_pagina = 8;
$pagina_actual = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
$offset = ($pagina_actual - 1) * $por_pagina;

$mensaje = '';
$tipo_msg = '';
$espacio_editar = null;

// ============================================
// PROCESAR ACCIONES (Crear, Editar, Eliminar, Toggle)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // A. CREAR O EDITAR ESPACIO
    if (isset($_POST['accion']) && in_array($_POST['accion'], ['crear', 'editar'])) {
        $nombre = trim($_POST['nombre']);
        $tipo = trim($_POST['tipo']);
        $descripcion = trim($_POST['descripcion']);
        $capacidad = (int)$_POST['capacidad'];
        $espacio_id = isset($_POST['espacio_id']) ? (int)$_POST['espacio_id'] : null;
        
        // Manejo de la imagen
        $imagen_nombre = null;
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $archivo = $_FILES['imagen'];
            $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'webp'];
            $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            
            if (in_array($extension, $extensiones_permitidas) && $archivo['size'] <= 5000000) {
                // Crear carpeta si no existe
                $carpeta = '../assets/img/espacios/';
                if (!is_dir($carpeta)) {
                    mkdir($carpeta, 0755, true);
                }
                
                // Generar nombre único
                $imagen_nombre = strtolower(str_replace(' ', '-', $tipo)) . '-' . time() . '.' . $extension;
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
                        INSERT INTO espacios (tipo, nombre, descripcion, capacidad, imagen, activo) 
                        VALUES (:tipo, :nombre, :descripcion, :capacidad, :imagen, 1)
                    ");
                    $stmt->execute([
                        'tipo' => $tipo,
                        'nombre' => $nombre,
                        'descripcion' => $descripcion,
                        'capacidad' => $capacidad,
                        'imagen' => $imagen_nombre ?? 'default-espacio.jpg'
                    ]);
                    $mensaje = "✅ Espacio creado exitosamente.";
                    $tipo_msg = 'exito';
                } else {
                    // Editar
                    if ($imagen_nombre) {
                        // Borrar imagen anterior si no es la default
                        $stmtOld = $pdo->prepare("SELECT imagen FROM espacios WHERE id = :id");
                        $stmtOld->execute(['id' => $espacio_id]);
                        $oldImg = $stmtOld->fetchColumn();
                        if ($oldImg && $oldImg !== 'default-espacio.jpg') {
                            $rutaOld = '../assets/img/espacios/' . $oldImg;
                            if (file_exists($rutaOld)) @unlink($rutaOld);
                        }
                        
                        $stmt = $pdo->prepare("
                            UPDATE espacios 
                            SET tipo = :tipo, nombre = :nombre, descripcion = :descripcion, 
                                capacidad = :capacidad, imagen = :imagen 
                            WHERE id = :id
                        ");
                        $stmt->execute([
                            'tipo' => $tipo, 'nombre' => $nombre, 'descripcion' => $descripcion,
                            'capacidad' => $capacidad, 'imagen' => $imagen_nombre, 'id' => $espacio_id
                        ]);
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE espacios 
                            SET tipo = :tipo, nombre = :nombre, descripcion = :descripcion, 
                                capacidad = :capacidad 
                            WHERE id = :id
                        ");
                        $stmt->execute([
                            'tipo' => $tipo, 'nombre' => $nombre, 'descripcion' => $descripcion,
                            'capacidad' => $capacidad, 'id' => $espacio_id
                        ]);
                    }
                    $mensaje = "✅ Espacio actualizado exitosamente.";
                    $tipo_msg = 'exito';
                }
            } catch (PDOException $e) {
                $mensaje = "❌ Error al guardar: " . $e->getMessage();
                $tipo_msg = 'error';
            }
        }
    }
    
    // B. ELIMINAR ESPACIO
    if (isset($_POST['accion']) && $_POST['accion'] === 'eliminar') {
        $id = (int)$_POST['espacio_id'];
        try {
            // Verificar si tiene reservaciones asociadas
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM reservaciones WHERE espacio_id = :id");
            $stmtCheck->execute(['id' => $id]);
            if ($stmtCheck->fetchColumn() > 0) {
                $mensaje = "⚠️ No se puede eliminar: tiene reservaciones asociadas. Desactívalo en su lugar.";
                $tipo_msg = 'error';
            } else {
                $stmt = $pdo->prepare("DELETE FROM espacios WHERE id = :id");
                $stmt->execute(['id' => $id]);
                $mensaje = "🗑️ Espacio eliminado correctamente.";
                $tipo_msg = 'exito';
            }
        } catch (PDOException $e) {
            $mensaje = "❌ Error al eliminar.";
            $tipo_msg = 'error';
        }
    }
    
    // C. ACTIVAR/DESACTIVAR
    if (isset($_POST['accion']) && $_POST['accion'] === 'toggle') {
        $id = (int)$_POST['espacio_id'];
        try {
            $stmt = $pdo->prepare("SELECT activo FROM espacios WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $actual = $stmt->fetchColumn();
            $nuevo = $actual ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE espacios SET activo = :activo WHERE id = :id");
            $stmt->execute(['activo' => $nuevo, 'id' => $id]);
            $mensaje = $nuevo ? "✅ Espacio activado." : "⚠️ Espacio desactivado.";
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
        $stmt = $pdo->prepare("SELECT * FROM espacios WHERE id = :id");
        $stmt->execute(['id' => (int)$_GET['editar']]);
        $espacio_editar = $stmt->fetch();
    }
    
    $total_registros = (int)$pdo->query("SELECT COUNT(*) FROM espacios")->fetchColumn();
$total_paginas = max(1, ceil($total_registros / $por_pagina));
if ($pagina_actual > $total_paginas) $pagina_actual = $total_paginas;
$offset = ($pagina_actual - 1) * $por_pagina;
$espacios = $pdo->query("SELECT * FROM espacios ORDER BY FIELD(tipo, 'dormitorio', 'auditorio', 'capilla', 'cafeteria', 'comedor'), nombre LIMIT $por_pagina OFFSET $offset")->fetchAll();
} catch (PDOException $e) {
    $espacios = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Espacios - Villa Aloysius</title>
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
        
        .btn-agregar {
            background-color: var(--azul-boton);
            color: white;
            padding: 0.9rem 1.8rem;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(90, 103, 216, 0.3);
        }
        .btn-agregar:hover { background-color: var(--azul-boton-hover); transform: translateY(-2px); }
        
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
        
        .form-row { display: flex; gap: 1.5rem; margin-bottom: 1rem; }
        .form-group { flex: 1; margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: bold; color: #4a5568; font-size: 0.95rem; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 0.9rem; border: 2px solid #e2e8f0;
            border-radius: 10px; font-size: 1rem; transition: border-color 0.3s;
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
        
        .form-buttons { display: flex; gap: 1rem; margin-top: 1rem; }
        .btn-guardar {
            background-color: var(--azul-boton); color: white;
            padding: 0.9rem 2rem; border: none; border-radius: 10px;
            font-size: 1rem; font-weight: bold; cursor: pointer;
        }
        .btn-guardar:hover { background-color: var(--azul-boton-hover); }
        .btn-cancelar-edit {
            background-color: #e2e8f0; color: #2d3748;
            padding: 0.9rem 2rem; border: none; border-radius: 10px;
            font-size: 1rem; font-weight: bold; cursor: pointer;
            text-decoration: none;
        }
        
        /* Grid de espacios existentes */
        .espacios-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .espacio-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            position: relative;
        }
        .espacio-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.12); }
        
        .espacio-card.inactivo { opacity: 0.6; }
        .espacio-card.inactivo::before {
            content: 'INACTIVO';
            position: absolute;
            top: 10px; left: 10px;
            background: #f56565; color: white;
            padding: 0.3rem 0.8rem; border-radius: 15px;
            font-size: 0.75rem; font-weight: bold;
            z-index: 2;
        }
        
        .espacio-img {
            width: 100%; height: 180px; object-fit: cover;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .espacio-info { padding: 1.2rem; }
        .espacio-tipo { font-size: 0.8rem; color: var(--azul-boton); text-transform: uppercase; font-weight: bold; }
        .espacio-nombre { font-size: 1.2rem; color: #2d3748; font-weight: bold; margin: 0.3rem 0; }
        .espacio-desc { font-size: 0.85rem; color: #718096; margin-bottom: 0.5rem; line-height: 1.4; min-height: 40px; }
        .espacio-capacidad { font-size: 0.9rem; color: var(--azul-boton); font-weight: 600; margin-bottom: 1rem; }
        
        .espacio-acciones {
            display: flex;
            gap: 0.5rem;
            padding: 0 1.2rem 1.2rem 1.2rem;
        }
        .btn-espacio {
            flex: 1;
            padding: 0.6rem;
            border: none;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
        }
        .btn-espacio:hover { transform: translateY(-2px); }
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
        
        /* Modo oscuro */
        body.tema-oscuro .form-card { background: #2d3748; }
        body.tema-oscuro .form-card h3 { color: #a0aec0; }
        body.tema-oscuro .espacio-card { background: #2d3748; }
        body.tema-oscuro .espacio-info { background: #2d3748; }
        body.tema-oscuro .espacio-nombre { color: #f7fafc; }
        body.tema-oscuro .espacio-desc { color: #a0aec0; }
        body.tema-oscuro .espacio-tipo,
        body.tema-oscuro .espacio-capacidad { color: #90cdf4; }
        body.tema-oscuro .form-group label { color: #a0aec0; }
        body.tema-oscuro .form-group input,
        body.tema-oscuro .form-group select,
        body.tema-oscuro .form-group textarea {
            background: #1a202c; color: #f7fafc; border-color: #4a5568;
        }
        body.tema-oscuro .btn-cancelar-edit { background: #4a5568; color: #f7fafc; }
        body.tema-oscuro .section-title { color: #f7fafc; }
        body.tema-oscuro .preview-imagen { border-color: #4a5568; }
        body.tema-oscuro .page-header h1 { color: #f7fafc; }
        body.tema-oscuro .page-header p { color: #a0aec0; }
        
        @media (max-width: 768px) {
            .form-row { flex-direction: column; gap: 0; }
            .espacios-grid { grid-template-columns: 1fr; }
            .page-header { flex-direction: column; align-items: stretch; }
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
                <h1>🏠 Gestionar Espacios</h1>
                <p style="color: #718096; margin-top: 0.3rem;">Administra los espacios disponibles para reservaciones</p>
            </div>
            <a href="gestionar_espacios.php" class="btn-agregar">➕ Agregar Nuevo Espacio</a>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert-<?= $tipo_msg ?>"><?= $mensaje ?></div>
        <?php endif; ?>

        <!-- FORMULARIO CREAR/EDITAR -->
        <div class="form-card">
            <h3><?= $espacio_editar ? '✏️ Editar Espacio' : '➕ Agregar Nuevo Espacio' ?></h3>
            
            <form method="POST" action="gestionar_espacios.php<?= $espacio_editar ? '?editar=' . $espacio_editar['id'] : '' ?>" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="<?= $espacio_editar ? 'editar' : 'crear' ?>">
                <?php if ($espacio_editar): ?>
                    <input type="hidden" name="espacio_id" value="<?= $espacio_editar['id'] ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Tipo de Espacio *</label>
                        <select name="tipo" required>
                            <option value="">Selecciona...</option>
                            <option value="dormitorio" <?= ($espacio_editar['tipo'] ?? '') === 'dormitorio' ? 'selected' : '' ?>>Dormitorio</option>
                            <option value="auditorio" <?= ($espacio_editar['tipo'] ?? '') === 'auditorio' ? 'selected' : '' ?>>Auditorio</option>
                            <option value="capilla" <?= ($espacio_editar['tipo'] ?? '') === 'capilla' ? 'selected' : '' ?>>Capilla</option>
                            <option value="cafeteria" <?= ($espacio_editar['tipo'] ?? '') === 'cafeteria' ? 'selected' : '' ?>>Cafetería</option>
                            <option value="comedor" <?= ($espacio_editar['tipo'] ?? '') === 'comedor' ? 'selected' : '' ?>>Comedor</option>
                            <option value="otro" <?= ($espacio_editar['tipo'] ?? '') === 'otro' ? 'selected' : '' ?>>Otro</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Nombre del Espacio *</label>
                        <input type="text" name="nombre" required 
                               value="<?= htmlspecialchars($espacio_editar['nombre'] ?? '') ?>" 
                               placeholder="Ej. Dormitorio 1, Auditorio Principal...">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Capacidad (personas) *</label>
                        <input type="number" name="capacidad" min="1" required 
                               value="<?= $espacio_editar['capacidad'] ?? '' ?>">
                    </div>
                    <div class="form-group">
                        <label>Imagen del Espacio <?= $espacio_editar ? '(dejar vacío para mantener la actual)' : '*' ?></label>
                        <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp" 
                               <?= !$espacio_editar ? 'required' : '' ?>>
                        <?php if ($espacio_editar && $espacio_editar['imagen']): ?>
                            <img src="../assets/img/espacios/<?= htmlspecialchars($espacio_editar['imagen']) ?>" 
                                 class="preview-imagen" 
                                 onerror="this.style.display='none'">
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Descripción *</label>
                    <textarea name="descripcion" rows="3" required 
                              placeholder="Describe el espacio, sus características, equipamiento..."><?= htmlspecialchars($espacio_editar['descripcion'] ?? '') ?></textarea>
                </div>
                
                <div class="form-buttons">
                    <button type="submit" class="btn-guardar">
                        <?= $espacio_editar ? '💾 Guardar Cambios' : '➕ Crear Espacio' ?>
                    </button>
                    <?php if ($espacio_editar): ?>
                        <a href="gestionar_espacios.php" class="btn-cancelar-edit">Cancelar edición</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- LISTA DE ESPACIOS EXISTENTES -->
        <h2 class="section-title">📋 Espacios Registrados (<?= count($espacios) ?>)</h2>
        
        <?php if (empty($espacios)): ?>
            <div style="background: white; padding: 3rem; border-radius: 15px; text-align: center; color: #718096;">
                <div style="font-size: 3rem; margin-bottom: 1rem;">📭</div>
                <p><strong>No hay espacios registrados</strong></p>
                <p>Crea el primero usando el formulario de arriba.</p>
            </div>
        <?php else: ?>
            <div class="espacios-grid">
                <?php foreach ($espacios as $esp): 
                    $imgPath = '../assets/img/espacios/' . ($esp['imagen'] ?: 'default-espacio.jpg');
                ?>
                    <div class="espacio-card <?= !$esp['activo'] ? 'inactivo' : '' ?>">
                        <img src="<?= $imgPath ?>" alt="<?= htmlspecialchars($esp['nombre']) ?>" 
                             class="espacio-img" 
                             onerror="this.style.background='linear-gradient(135deg, #667eea 0%, #764ba2 100%)'">
                        <div class="espacio-info">
                            <div class="espacio-tipo"><?= ucfirst($esp['tipo']) ?></div>
                            <div class="espacio-nombre"><?= htmlspecialchars($esp['nombre']) ?></div>
                            <div class="espacio-desc"><?= htmlspecialchars($esp['descripcion'] ?: 'Sin descripción') ?></div>
                            <div class="espacio-capacidad">👥 Capacidad: <?= $esp['capacidad'] ?> personas</div>
                        </div>
                        <div class="espacio-acciones">
                            <a href="gestionar_espacios.php?editar=<?= $esp['id'] ?>" class="btn-espacio btn-editar">✏️ Editar</a>
                            <form method="POST" style="flex: 1;">
                                <input type="hidden" name="espacio_id" value="<?= $esp['id'] ?>">
                                <input type="hidden" name="accion" value="toggle">
                                <button type="submit" class="btn-espacio <?= $esp['activo'] ? 'btn-toggle-off' : 'btn-toggle-on' ?>">
                                    <?= $esp['activo'] ? '⏸️ Desactivar' : '▶️ Activar' ?>
                                </button>
                            </form>
                            <form method="POST" style="flex: 1;" onsubmit="return confirm('¿Seguro que deseas eliminar este espacio?');">
                                <input type="hidden" name="espacio_id" value="<?= $esp['id'] ?>">
                                <input type="hidden" name="accion" value="eliminar">
                                <button type="submit" class="btn-espacio btn-eliminar">🗑️</button>
                            </form>
                        </div>
                    </div>

                <?php endforeach; ?>
            </div>
            <?= renderPaginador($pagina_actual, $total_paginas, 'gestionar_espacios.php') ?>
        <?php endif; ?>

    </div>
    <script src="../assets/js/sonidos.js"></script>

</body>
</html>