<?php

session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'usuario') {
    header("Location: ../auth/login.php"); exit;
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

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: mis_reservaciones.php"); exit;
}

$grupo_id = (int)$_GET['id'];

try {
    $stmt = $pdo->prepare("SELECT * FROM grupos_reservacion WHERE id = :id AND usuario_id = :uid AND estado = 'pendiente'");
    $stmt->execute(['id' => $grupo_id, 'uid' => $usuario_id]);
    $grupo = $stmt->fetch();

    if (!$grupo) {
        header("Location: mis_reservaciones.php?error=no_editable"); exit;
    }

    // Obtener reservaciones (espacios) actuales
    $stmtRes = $pdo->prepare("SELECT espacio_id FROM reservaciones WHERE grupo_id = :gid");
    $stmtRes->execute(['gid' => $grupo_id]);
    $espacios_actuales = $stmtRes->fetchAll(PDO::FETCH_COLUMN);

    // Obtener hora y duración de la primera reservación
    $stmtDet = $pdo->prepare("SELECT hora, duracion, unidad_duracion FROM reservaciones WHERE grupo_id = :gid LIMIT 1");
    $stmtDet->execute(['gid' => $grupo_id]);
    $detalles = $stmtDet->fetch();
    $hora_actual = $detalles ? date('H:i', strtotime($detalles['hora'])) : '09:00';
    $duracion_actual = $detalles['duracion'] ?? 1;
    $unidad_actual = $detalles['unidad_duracion'] ?? 'dias';

    // Obtener menús actuales
    $stmtMenu = $pdo->prepare("SELECT menu_id FROM reservacion_menus WHERE reservacion_id = :gid");
    $stmtMenu->execute(['gid' => $grupo_id]);
    $menus_actuales = $stmtMenu->fetchAll(PDO::FETCH_COLUMN);

    // Cargar listas
    $espacios_disponibles = $pdo->query("SELECT id, nombre, tipo, descripcion, capacidad, imagen FROM espacios WHERE activo = 1 ORDER BY tipo, nombre")->fetchAll();
    $tipos_visitante = $pdo->query("SELECT clave, nombre FROM tipos_visitante WHERE activo = 1 ORDER BY orden")->fetchAll();
    $menus_disponibles = $pdo->query("SELECT id, nombre, descripcion, precio, imagen FROM menus WHERE activo = 1 ORDER BY nombre")->fetchAll();

} catch (PDOException $e) {
    die("Error al cargar los datos: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        $tipo_visitante = $_POST['tipo_visitante'];
        $cantidad_personas = (int)$_POST['cantidad_personas'];
        $notas = $_POST['notas'] ?? null;
        $fecha_1 = $_POST['fecha_1'];
        $fecha_2 = $_POST['fecha_2'] ?? null;
        $fecha_3 = $_POST['fecha_3'] ?? null;
        $hora = $_POST['hora'];
        $duracion = (int)$_POST['duracion'];
        $unidad_duracion = $_POST['unidad_duracion'];

        // A. Actualizar grupo
        $stmtUp = $pdo->prepare("
            UPDATE grupos_reservacion 
            SET tipo_visitante = :tv, cantidad_personas = :cp, notas = :notas, 
                fecha = :f1, fecha_opcion_2 = :f2, fecha_opcion_3 = :f3
            WHERE id = :id AND usuario_id = :uid
        ");
        $stmtUp->execute([
            'tv' => $tipo_visitante, 'cp' => $cantidad_personas, 'notas' => $notas,
            'f1' => $fecha_1, 'f2' => $fecha_2, 'f3' => $fecha_3,
            'id' => $grupo_id, 'uid' => $usuario_id
        ]);

        // B. Actualizar espacios
        $stmtDelEsp = $pdo->prepare("DELETE FROM reservaciones WHERE grupo_id = :gid");
        $stmtDelEsp->execute(['gid' => $grupo_id]);

        $espacios_seleccionados = $_POST['espacios'] ?? [];
        if (empty($espacios_seleccionados)) throw new Exception("Debes seleccionar al menos un espacio.");

        $fecha_hora_inicio = "$fecha_1 $hora:00";
        $fecha_fin_dt = new DateTime($fecha_hora_inicio);
        $intervalo = "PT{$duracion}H";
        if ($unidad_duracion === 'dias') $intervalo = "P{$duracion}D";
        if ($unidad_duracion === 'semanas') $intervalo = "P{$duracion}W";
        if ($unidad_duracion === 'meses') $intervalo = "P{$duracion}M";
        $fecha_fin_dt->add(new DateInterval($intervalo));
        $fecha_fin = $fecha_fin_dt->format('Y-m-d H:i:s');

        $stmtInsEsp = $pdo->prepare("INSERT INTO reservaciones (grupo_id, espacio_id, fecha, hora, duracion, unidad_duracion, fecha_fin) VALUES (:gid, :eid, :f, :h, :d, :u, :ff)");
        foreach ($espacios_seleccionados as $espacio_id) {
            $stmtInsEsp->execute([
                'gid' => $grupo_id, 'eid' => (int)$espacio_id, 
                'f' => $fecha_1, 'h' => "$hora:00", 
                'd' => $duracion, 'u' => $unidad_duracion, 'ff' => $fecha_fin
            ]);
        }

        // C. Actualizar menús
        $stmtDelMenu = $pdo->prepare("DELETE FROM reservacion_menus WHERE reservacion_id = :gid");
        $stmtDelMenu->execute(['gid' => $grupo_id]);

        if (!empty($_POST['menus'])) {
            $stmtInsMenu = $pdo->prepare("INSERT INTO reservacion_menus (reservacion_id, menu_id, cantidad) VALUES (:gid, :mid, 1)");
            foreach ($_POST['menus'] as $menu_id) { 
                $stmtInsMenu->execute(['gid' => $grupo_id, 'mid' => (int)$menu_id]); 
            }
        }

        $pdo->commit();
        header("Location: mis_reservaciones.php?exito=modificado");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $mensaje = "❌ Error al actualizar: " . $e->getMessage();
        $tipo_msg = 'error';
    }
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modificar Reservación - Villa Aloysius</title>
    <link rel="stylesheet" href="../assets/estilos.css">
    <style>
        .form-card {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            max-width: 1000px;
            margin: 2rem auto;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .form-card h2 {
            text-align: center;
            color: var(--azul-oscuro);
            margin-bottom: 0.5rem;
            font-size: 2rem;
        }

        .folio-badge {
            display: inline-block;
            background-color: var(--azul-boton);
            color: white;
            padding: 0.4rem 1.2rem;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.95rem;
            margin: 0 auto 2rem auto;
            text-align: center;
        }

        .folio-container {
            text-align: center;
            margin-bottom: 2rem;
        }

        .form-section {
            margin-bottom: 3rem;
            padding-bottom: 2rem;
            border-bottom: 2px solid #f0f0f0;
        }

        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 2rem;
        }

        .form-section h3 {
            color: var(--azul-boton);
            font-size: 1.4rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 3px solid var(--azul-boton);
        }

        .form-row {
            display: flex;
            gap: 2rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            flex: 1;
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.7rem;
            font-weight: bold;
            color: #4a5568;
            font-size: 1rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s;
            background-color: white;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--azul-boton);
            box-shadow: 0 0 0 3px rgba(90, 103, 216, 0.1);
        }

        .alert-error {
            background-color: #fed7d7;
            color: #9b2c2c;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #e53e3e;
        }

        /* Tarjetas de Espacios con imágenes */
        .espacios-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .espacio-card {
            background-color: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 3px solid transparent;
            position: relative;
        }

        .espacio-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .espacio-card.selected {
            border-color: var(--azul-boton);
            box-shadow: 0 8px 25px rgba(90, 103, 216, 0.25);
        }

        .espacio-card.selected::after {
            content: '✓';
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: var(--azul-boton);
            color: white;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.3rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        .espacio-card input[type="checkbox"] {
            display: none;
        }

        .espacio-img {
            width: 100%;
            height: 160px;
            object-fit: cover;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .espacio-info {
            padding: 1.2rem;
        }

        .espacio-tipo {
            font-size: 0.8rem;
            color: var(--azul-boton);
            text-transform: uppercase;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .espacio-nombre {
            font-size: 1.1rem;
            color: #2d3748;
            font-weight: bold;
            margin: 0.5rem 0;
        }

        .espacio-capacidad {
            font-size: 0.9rem;
            color: #718096;
            font-weight: 600;
        }

        /* Tarjetas de Menús con imágenes */
        .menus-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .menu-card {
            background-color: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 3px solid transparent;
            position: relative;
        }

        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .menu-card.selected {
            border-color: #48bb78;
            box-shadow: 0 8px 25px rgba(72, 187, 120, 0.25);
        }

        .menu-card.selected::after {
            content: '✓';
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: #48bb78;
            color: white;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.3rem;
        }

        .menu-card input[type="checkbox"] {
            display: none;
        }

        .menu-img {
            width: 100%;
            height: 140px;
            object-fit: cover;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .menu-info {
            padding: 1.2rem;
        }

        .menu-nombre {
            font-size: 1rem;
            color: #2d3748;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .menu-desc {
            font-size: 0.85rem;
            color: #718096;
            margin-bottom: 0.8rem;
            line-height: 1.4;
        }

        .menu-precio {
            font-size: 1.1rem;
            color: #48bb78;
            font-weight: bold;
        }

        /* Botones */
        .form-buttons {
            display: flex;
            gap: 1.5rem;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 2px solid #f0f0f0;
        }

        .btn-submit {
            background: var(--azul-boton);
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            flex: 1;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(90, 103, 216, 0.3);
        }

        .btn-submit:hover {
            background: var(--azul-boton-hover);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(90, 103, 216, 0.4);
        }

        .btn-cancel {
            background: #e2e8f0;
            color: #2d3748;
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            flex: 1;
            transition: all 0.3s;
        }

        .btn-cancel:hover {
            background: #cbd5e0;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .form-row { flex-direction: column; gap: 0; }
            .espacios-grid, .menus-grid { grid-template-columns: 1fr; }
            .form-card { padding: 1.5rem; }
            .form-buttons { flex-direction: column; }
        }
        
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
        <div class="form-card">
            <h2>✏️ Modificar Reservación</h2>
            <div class="folio-container">
                <span class="folio-badge">Folio: <?= htmlspecialchars($grupo['folio']) ?></span>
            </div>

            <?php if (!empty($mensaje)): ?>
                <div class="alert-error"><?= $mensaje ?></div>
            <?php endif; ?>

            <form action="editar_reservacion.php?id=<?= $grupo_id ?>" method="POST">
                
                <!-- SECCIÓN 1: Datos Generales -->
                <div class="form-section">
                    <h3>📋 Datos Generales</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tipo de Visitante *</label>
                            <select name="tipo_visitante" required>
                                <?php foreach ($tipos_visitante as $tv): ?>
                                    <option value="<?= $tv['clave'] ?>" <?= $tv['clave'] === $grupo['tipo_visitante'] ? 'selected' : '' ?>>
                                        <?= $tv['nombre'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Cantidad de Personas *</label>
                            <input type="number" name="cantidad_personas" min="1" value="<?= $grupo['cantidad_personas'] ?>" required>
                        </div>
                    </div>
                </div>

                <!-- SECCIÓN 2: Fechas y Horario -->
                <div class="form-section">
                    <h3>📅 Fechas y Horario</h3>
                    
                    <div class="form-group">
                        <label>📅 Fecha Principal *</label>
                        <input type="date" name="fecha_1" value="<?= $grupo['fecha'] ?>" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>📅 Fecha Alternativa 2</label>
                            <input type="date" name="fecha_2" value="<?= $grupo['fecha_opcion_2'] ?>">
                        </div>
                        <div class="form-group">
                            <label>📅 Fecha Alternativa 3</label>
                            <input type="date" name="fecha_3" value="<?= $grupo['fecha_opcion_3'] ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Hora de Inicio *</label>
                            <input type="time" name="hora" value="<?= $hora_actual ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Duración *</label>
                            <input type="number" name="duracion" min="1" value="<?= $duracion_actual ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Unidad de Tiempo *</label>
                            <select name="unidad_duracion" required>
                                <option value="dias" <?= $unidad_actual === 'dias' ? 'selected' : '' ?>>Días</option>
                                <option value="semanas" <?= $unidad_actual === 'semanas' ? 'selected' : '' ?>>Semanas</option>
                                <option value="meses" <?= $unidad_actual === 'meses' ? 'selected' : '' ?>>Meses</option>
                                <option value="horas" <?= $unidad_actual === 'horas' ? 'selected' : '' ?>>Horas</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- SECCIÓN 3: Espacios -->
                <div class="form-section">
                    <h3>🏠 Espacios (Selecciona los que apliquen)</h3>
                    
                    <div class="espacios-grid">
                        <?php foreach ($espacios_disponibles as $esp): 
                            $imagenMap = [
                                'auditorio' => 'auditorio.jpg',
                                'cafeteria' => 'cafeteria.jpg',
                                'capilla' => 'capilla.jpg',
                                'comedor' => 'comedor.jpg',
                                'dormitorio' => 'dormitorio1.jpg'
                            ];
                            $imagenArchivo = $imagenMap[strtolower($esp['tipo'])] ?? 'default-espacio.jpg';
                            $imgPath = '../assets/img/espacios/' . $imagenArchivo;
                            $isSelected = in_array($esp['id'], $espacios_actuales);
                        ?>
                            <label class="espacio-card <?= $isSelected ? 'selected' : '' ?>">
                                <input type="checkbox" name="espacios[]" value="<?= $esp['id'] ?>" <?= $isSelected ? 'checked' : '' ?> onchange="toggleEspacio(this)">
                                <img src="<?= $imgPath ?>" alt="<?= htmlspecialchars($esp['nombre']) ?>" class="espacio-img" onerror="this.src='../assets/img/espacios/default-espacio.jpg'">
                                <div class="espacio-info">
                                    <div class="espacio-tipo"><?= ucfirst($esp['tipo']) ?></div>
                                    <div class="espacio-nombre"><?= htmlspecialchars($esp['nombre']) ?></div>
                                    <div class="espacio-capacidad">👥 Capacidad: <?= $esp['capacidad'] ?> personas</div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- SECCIÓN 4: Menús -->
                <div class="form-section">
                    <h3>🍽️ Menús (Opcional)</h3>
                    
                    <div class="menus-grid">
                        <?php foreach ($menus_disponibles as $menu): 
                            $imgPath = '../assets/img/menus/' . ($menu['imagen'] ?: 'default-menu.jpg');
                            $isSelected = in_array($menu['id'], $menus_actuales);
                        ?>
                            <label class="menu-card <?= $isSelected ? 'selected' : '' ?>">
                                <input type="checkbox" name="menus[]" value="<?= $menu['id'] ?>" <?= $isSelected ? 'checked' : '' ?> onchange="toggleMenu(this)">
                                <img src="<?= $imgPath ?>" alt="<?= htmlspecialchars($menu['nombre']) ?>" class="menu-img" onerror="this.src='../assets/img/menus/default-menu.jpg'">
                                <div class="menu-info">
                                    <div class="menu-nombre"><?= htmlspecialchars($menu['nombre']) ?></div>
                                    <div class="menu-desc"><?= htmlspecialchars($menu['descripcion'] ?: '') ?></div>
                                    <div class="menu-precio">$<?= number_format($menu['precio'], 2) ?></div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- SECCIÓN 5: Notas -->
                <div class="form-section">
                    <h3>📝 Notas o comentarios</h3>
                    <div class="form-group">
                        <textarea name="notas" rows="4" placeholder="Ej. Necesitamos sillas extra, alguien tiene alergias..."><?= htmlspecialchars($grupo['notas']) ?></textarea>
                    </div>
                </div>

                <!-- BOTONES -->
                <div class="form-buttons">
                    <button type="submit" class="btn-submit">💾 Guardar Cambios</button>
                    <a href="mis_reservaciones.php" class="btn-cancel">Cancelar edición</a>
                </div>

            </form>
        </div>
    </div>

    <script>
        function toggleEspacio(checkbox) {
            const card = checkbox.closest('.espacio-card');
            card.classList.toggle('selected', checkbox.checked);
        }

        function toggleMenu(checkbox) {
            const card = checkbox.closest('.menu-card');
            card.classList.toggle('selected', checkbox.checked);
        }
    </script>
    <script src="../assets/js/sonidos.js"></script>
</body>
</html>