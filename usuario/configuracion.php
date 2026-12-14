<?php

session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'usuario') {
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

$stmt = $pdo->prepare("SELECT idioma FROM usuarios WHERE id = :id");
$stmt->execute(['id' => $usuario_id]);
$idioma_usuario = $stmt->fetchColumn() ?: 'es';

$lang = require "../assets/lang/{$idioma_usuario}.php";

$mensaje = '';
$tipo_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    try {

        if ($accion === 'perfil') {
            $stmt = $pdo->prepare("
                UPDATE usuarios 
                SET nombre = :nombre, 
                    apellido_paterno = :ap_pat, 
                    apellido_materno = :ap_mat,
                    telefono = :telefono, 
                    correo = :correo, 
                    religion = :religion,
                    facebook = :facebook, 
                    instagram = :instagram, 
                    nacionalidad = :nacionalidad
                WHERE id = :id
            ");
            $stmt->execute([
                'nombre' => trim($_POST['nombre']),
                'ap_pat' => trim($_POST['apellido_paterno']),
                'ap_mat' => trim($_POST['apellido_materno']),
                'telefono' => trim($_POST['telefono']),
                'correo' => trim($_POST['correo']),
                'religion' => trim($_POST['religion']),
                'facebook' => trim($_POST['facebook']),
                'instagram' => trim($_POST['instagram']),
                'nacionalidad' => trim($_POST['nacionalidad']),
                'id' => $usuario_id
            ]);
            $mensaje = $lang['msg_exito'];
            $tipo_msg = 'exito';
        }

        if ($accion === 'preferencias') {
    $nuevo_idioma = $_POST['idioma'] ?? 'es';
    $nuevo_tema = $_POST['tema'] ?? 'pastel';
    $nuevo_sonido = isset($_POST['notificaciones_sonido']) ? 1 : 0;
    
    $stmt = $pdo->prepare("
        UPDATE usuarios 
        SET idioma = :idioma, 
            tema = :tema, 
            notificaciones_sonido = :sonido
        WHERE id = :id
    ");
    $stmt->execute([
        'idioma' => $nuevo_idioma,
        'tema' => $nuevo_tema,
        'sonido' => $nuevo_sonido,
        'id' => $usuario_id
    ]);
    
    // ✅ Guardar preferencia manual en sesión
    $_SESSION['idioma_preferido'] = $nuevo_idioma;
    $_SESSION['tema_usuario'] = $nuevo_tema;
    $_SESSION['notificaciones_sonido'] = $nuevo_sonido;
    
    $mensaje = $lang['msg_exito'];
    $tipo_msg = 'exito';
 
    header("Location: configuracion.php?exito=1&tema=" . urlencode($nuevo_tema));
    exit;
}
        
     
        if ($accion === 'password') {
            $password_actual = $_POST['password_actual'];
            $password_nueva = $_POST['password_nueva'];
            $password_confirmar = $_POST['password_confirmar'];
            
       
            $stmt = $pdo->prepare("SELECT password FROM usuarios WHERE id = :id");
            $stmt->execute(['id' => $usuario_id]);
            $hash_actual = $stmt->fetchColumn();
            
            if (!password_verify($password_actual, $hash_actual)) {
                $mensaje = $lang['msg_password_error'];
                $tipo_msg = 'error';
            } elseif (strlen($password_nueva) !== 8) {
                $mensaje = "⚠️ La contraseña debe tener exactamente 8 caracteres.";
                $tipo_msg = 'error';
            } elseif ($password_nueva !== $password_confirmar) {
                $mensaje = $lang['msg_password_no_coinciden'];
                $tipo_msg = 'error';
            } else {
                $nuevo_hash = password_hash($password_nueva, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE usuarios SET password = :pass WHERE id = :id");
                $stmt->execute(['pass' => $nuevo_hash, 'id' => $usuario_id]);
                $mensaje = $lang['msg_password_exito'];
                $tipo_msg = 'exito';
            }
        }
        
    } catch (PDOException $e) {
        $mensaje = $lang['msg_error'];
        $tipo_msg = 'error';
    }
}


$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id");
$stmt->execute(['id' => $usuario_id]);
$usuario = $stmt->fetch();

if (isset($_GET['exito'])) {
    $mensaje = $lang['msg_exito'];
    $tipo_msg = 'exito';
}
?>

<!DOCTYPE html>
<html lang="<?= $idioma_usuario ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $lang['config_titulo'] ?> - Villa Aloysius</title>
    <link rel="stylesheet" href="../assets/estilos.css">
    <style>
        .config-container {
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .config-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .config-header h1 {
            color: var(--azul-oscuro);
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
        }
        
        .config-header p {
            color: #718096;
            font-size: 1.1rem;
        }
        
        .config-section {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
            border-left: 5px solid var(--azul-boton);
        }
        
        .config-section h2 {
            color: var(--azul-boton);
            font-size: 1.4rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .form-row {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .form-group {
            flex: 1;
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: #4a5568;
            font-size: 0.95rem;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.9rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--azul-boton);
        }
        
        .btn-guardar {
            background-color: var(--azul-boton);
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(90, 103, 216, 0.3);
        }
        
        .btn-guardar:hover {
            background-color: var(--azul-boton-hover);
            transform: translateY(-2px);
        }
        
        
        .opciones-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .opcion-card {
            border: 3px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.2rem;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            background: white;
        }
        
        .opcion-card:hover {
            border-color: var(--azul-boton);
            transform: translateY(-3px);
        }
        
        .opcion-card.selected {
            border-color: var(--azul-boton);
            background-color: #ebf4ff;
            box-shadow: 0 4px 12px rgba(90, 103, 216, 0.2);
        }
        
        .opcion-card input {
            display: none;
        }
        
        .opcion-card .icono {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .opcion-card .texto {
            font-weight: bold;
            color: #2d3748;
        }
        
    
        .switch-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            background: #f7fafc;
            border-radius: 10px;
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 30px;
        }
        
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: #cbd5e0;
            transition: 0.4s;
            border-radius: 30px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 22px;
            width: 22px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: 0.4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: var(--azul-boton);
        }
        
        input:checked + .slider:before {
            transform: translateX(30px);
        }
        
        .alert-exito { background-color: #c6f6d5; border-left: 4px solid #48bb78; color: #276749; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        .alert-error { background-color: #fed7d7; border-left: 4px solid #e53e3e; color: #9b2c2c; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        
        @media (max-width: 768px) {
            .form-row { flex-direction: column; gap: 0; }
            .opciones-grid { grid-template-columns: 1fr; }
        }
    
</style>
<?php require_once '../assets/diseno.php'; ?>
</head>


<body class="dashboard-body <?= $clase_tema ?>">

    <nav class="navbar">
        <a href="dashboard.php" class="navbar-brand">🏡 Villa Aloysius</a>
        <div class="navbar-user">
            <span class="user-name"><?= htmlspecialchars($usuario_nombre) ?> 👋</span>
            <a href="../auth/logout.php" class="btn-logout"><?= $lang['nav_cerrar_sesion'] ?></a>
        </div>
    </nav>

    <div class="config-container">
        
        <div class="config-header">
            <h1><?= $lang['config_titulo'] ?></h1>
            <p><?= $lang['config_subtitulo'] ?></p>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert-<?= $tipo_msg ?>"><?= $mensaje ?></div>
        <?php endif; ?>

       
        <div class="config-section">
            <h2><?= $lang['config_perfil'] ?></h2>
            
            <form method="POST" action="configuracion.php">
                <input type="hidden" name="accion" value="perfil">
                
                <div class="form-row">
                    <div class="form-group">
                        <label><?= $lang['campo_nombre'] ?> *</label>
                        <input type="text" name="nombre" value="<?= htmlspecialchars($usuario['nombre']) ?>" pattern="[A-Za-záéíóúÁÉÍÓÚñÑ\s]+" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><?= $lang['campo_ap_pat'] ?> *</label>
                        <input type="text" name="apellido_paterno" value="<?= htmlspecialchars($usuario['apellido_paterno'] ?? '') ?>" pattern="[A-Za-záéíóúÁÉÍÓÚñÑ\s]+" required>
                    </div>
                    <div class="form-group">
                        <label><?= $lang['campo_ap_mat'] ?> *</label>
                        <input type="text" name="apellido_materno" value="<?= htmlspecialchars($usuario['apellido_materno'] ?? '') ?>" pattern="[A-Za-záéíóúÁÉÍÓÚñÑ\s]+" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><?= $lang['campo_telefono'] ?> *</label>
                        <input type="tel" name="telefono" value="<?= htmlspecialchars($usuario['telefono']) ?>" pattern="[0-9]{10}" maxlength="10" required>
                    </div>
                    <div class="form-group">
                        <label><?= $lang['campo_correo'] ?> *</label>
                        <input type="email" name="correo" value="<?= htmlspecialchars($usuario['correo']) ?>" pattern="^[a-zA-Z0-9._%+-]+@gmail\.com$" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><?= $lang['campo_religion'] ?></label>
                        <input type="text" name="religion" value="<?= htmlspecialchars($usuario['religion'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label><?= $lang['campo_nacionalidad'] ?> *</label>
                        <select name="nacionalidad" required>
                            <option value="Mexicana" <?= ($usuario['nacionalidad'] ?? '') === 'Mexicana' ? 'selected' : '' ?>>Mexicana</option>
                            <option value="Estadounidense" <?= ($usuario['nacionalidad'] ?? '') === 'Estadounidense' ? 'selected' : '' ?>>Estadounidense</option>
                            <option value="Otra" <?= ($usuario['nacionalidad'] ?? '') === 'Otra' ? 'selected' : '' ?>>Otra</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><?= $lang['campo_facebook'] ?></label>
                        <input type="text" name="facebook" value="<?= htmlspecialchars($usuario['facebook'] ?? '') ?>" placeholder="URL o usuario">
                    </div>
                    <div class="form-group">
                        <label><?= $lang['campo_instagram'] ?></label>
                        <input type="text" name="instagram" value="<?= htmlspecialchars($usuario['instagram'] ?? '') ?>" placeholder="URL o usuario">
                    </div>
                </div>
                
                <button type="submit" class="btn-guardar"><?= $lang['btn_guardar'] ?></button>
            </form>
        </div>

       
        <div class="config-section">
            <h2><?= $lang['config_idioma'] ?> & <?= $lang['config_tema'] ?></h2>
            
            <form method="POST" action="configuracion.php" id="formPreferencias">
                <input type="hidden" name="accion" value="preferencias">
                
           
                <h3 style="color: var(--azul-oscuro); margin-bottom: 1rem;"><?= $lang['config_idioma'] ?></h3>
                <div class="opciones-grid">
                    <label class="opcion-card <?= $usuario['idioma'] === 'es' ? 'selected' : '' ?>" onclick="seleccionarOpcion(this, 'idioma')">
                        <input type="radio" name="idioma" value="es" <?= $usuario['idioma'] === 'es' ? 'checked' : '' ?>>
                        <div class="icono">🇲🇽</div>
                        <div class="texto"><?= $lang['idioma_es'] ?></div>
                    </label>
                    <label class="opcion-card <?= $usuario['idioma'] === 'en' ? 'selected' : '' ?>" onclick="seleccionarOpcion(this, 'idioma')">
                        <input type="radio" name="idioma" value="en" <?= $usuario['idioma'] === 'en' ? 'checked' : '' ?>>
                        <div class="icono">🇺🇸</div>
                        <div class="texto"><?= $lang['idioma_en'] ?></div>
                    </label>
                </div>
                
              
                <h3 style="color: var(--azul-oscuro); margin: 2rem 0 1rem 0;"><?= $lang['config_tema'] ?></h3>
                <div class="opciones-grid">
                    <label class="opcion-card <?= $usuario['tema'] === 'pastel' ? 'selected' : '' ?>" onclick="seleccionarOpcion(this, 'tema')">
                        <input type="radio" name="tema" value="pastel" <?= ($usuario['tema'] ?? 'pastel') === 'pastel' ? 'checked' : '' ?>>
                        <div class="icono">🌸</div>
                        <div class="texto"><?= $lang['tema_pastel'] ?></div>
                    </label>
                    <label class="opcion-card <?= $usuario['tema'] === 'claro' ? 'selected' : '' ?>" onclick="seleccionarOpcion(this, 'tema')">
                        <input type="radio" name="tema" value="claro" <?= ($usuario['tema'] ?? '') === 'claro' ? 'checked' : '' ?>>
                        <div class="icono">☀️</div>
                        <div class="texto"><?= $lang['tema_claro'] ?></div>
                    </label>
                    <label class="opcion-card <?= $usuario['tema'] === 'oscuro' ? 'selected' : '' ?>" onclick="seleccionarOpcion(this, 'tema')">
                        <input type="radio" name="tema" value="oscuro" <?= ($usuario['tema'] ?? '') === 'oscuro' ? 'checked' : '' ?>>
                        <div class="icono">🌙</div>
                        <div class="texto"><?= $lang['tema_oscuro'] ?></div>
                    </label>
                </div>
                
               
                <h3 style="color: var(--azul-oscuro); margin: 2rem 0 1rem 0;"><?= $lang['config_notificaciones'] ?></h3>
                <div class="switch-container">
                    <div>
                        <strong style="color: #2d3748;"><?= $lang['notif_sonido'] ?></strong>
                        <p style="color: #718096; font-size: 0.9rem; margin-top: 0.3rem;"><?= $lang['notif_sonido_desc'] ?></p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="notificaciones_sonido" <?= ($usuario['notificaciones_sonido'] ?? 1) ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>
                
                <button type="submit" class="btn-guardar" style="margin-top: 2rem;"><?= $lang['btn_guardar'] ?></button>
            </form>
        </div>

        <div class="config-section">
            <h2><?= $lang['config_password'] ?></h2>
            
            <form method="POST" action="configuracion.php">
                <input type="hidden" name="accion" value="password">
                
                <div class="form-group">
                    <label><?= $lang['password_actual'] ?> *</label>
                    <input type="password" name="password_actual" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><?= $lang['password_nueva'] ?> *</label>
                        <input type="password" name="password_nueva" minlength="8" maxlength="8" required>
                    </div>
                    <div class="form-group">
                        <label><?= $lang['password_confirmar'] ?> *</label>
                        <input type="password" name="password_confirmar" minlength="8" maxlength="8" required>
                    </div>
                </div>
                
                <button type="submit" class="btn-guardar"><?= $lang['btn_cambiar_password'] ?></button>
            </form>
        </div>

    </div>

    <script>
      
        function seleccionarOpcion(card, grupo) {
           
            const todas = document.querySelectorAll(`input[name="${grupo}"]`);
            todas.forEach(input => {
                input.closest('.opcion-card').classList.remove('selected');
            });
            
            card.classList.add('selected');
            card.querySelector('input').checked = true;
        }
    </script>

</body>
</html>