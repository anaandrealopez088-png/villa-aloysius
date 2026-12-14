<?php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'admin') { header("Location: ../auth/loginAdmin.php"); exit; }
require_once '../config/conexion.php';
require_once '../config/aplicar_tema.php';

$admin_id = $_SESSION['usuario_id'];
$mensaje = ''; $tipo_msg = '';

// Cargar datos del admin
$stmt = $pdo->prepare("SELECT * FROM administradores WHERE id = :id");
$stmt->execute(['id' => $admin_id]);
$admin = $stmt->fetch();
if (!$admin) { die("Administrador no encontrado."); }

$tema_actual = $_SESSION['tema_usuario'] ?? ($admin['tema'] ?? 'pastel');
$sonido_actual = $_SESSION['notificaciones_sonido'] ?? ($admin['notificaciones_sonido'] ?? 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    try {
        // ===== PERFIL =====
        if ($accion === 'perfil') {
            $nombre = trim($_POST['nombre']); $correo = trim($_POST['correo']);
            if (empty($nombre) || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $mensaje = "⚠️ Nombre y correo válido obligatorios."; $tipo_msg = 'error';
            } else {
                $c = $pdo->prepare("SELECT id FROM administradores WHERE correo = :c AND id != :id");
                $c->execute(['c' => $correo, 'id' => $admin_id]);
                if ($c->fetch()) { $mensaje = "⚠️ Ese correo ya lo usa otro administrador."; $tipo_msg = 'error'; }
                else {
                    $pdo->prepare("UPDATE administradores SET nombre = :n, correo = :c WHERE id = :id")->execute(['n' => $nombre, 'c' => $correo, 'id' => $admin_id]);
                    $_SESSION['usuario_nombre'] = $nombre;
                    $mensaje = "✅ Perfil actualizado."; $tipo_msg = 'exito';
                    $admin['nombre'] = $nombre; $admin['correo'] = $correo;
                }
            }
        }

        // ===== PREFERENCIAS (tema + sonido) =====
        if ($accion === 'preferencias') {
            $tema = in_array($_POST['tema'] ?? '', ['pastel','claro','oscuro']) ? $_POST['tema'] : 'pastel';
            $sonido = isset($_POST['notificaciones_sonido']) ? 1 : 0;
            $_SESSION['tema_usuario'] = $tema;
            $_SESSION['notificaciones_sonido'] = $sonido;
            // Intentar persistir en BD (si existen las columnas)
            try {
                $pdo->prepare("UPDATE administradores SET tema = :t, notificaciones_sonido = :s WHERE id = :id")->execute(['t' => $tema, 's' => $sonido, 'id' => $admin_id]);
            } catch (PDOException $e) { /* columnas no existen: se guarda solo en sesión */ }
            $tema_actual = $tema; $sonido_actual = $sonido;
            $clase_tema = 'tema-' . $tema;
            $mensaje = "✅ Preferencias guardadas."; $tipo_msg = 'exito';
        }

        // ===== CONTRASEÑA =====
        if ($accion === 'password') {
            $actual = $_POST['password_actual']; $nueva = $_POST['password_nueva']; $confirmar = $_POST['password_confirmar'];
            if (!password_verify($actual, $admin['password'])) { $mensaje = "⚠️ La contraseña actual es incorrecta."; $tipo_msg = 'error'; }
            elseif (strlen($nueva) !== 8) { $mensaje = "⚠️ La nueva contraseña debe tener exactamente 8 caracteres."; $tipo_msg = 'error'; }
            elseif (!preg_match('/[A-Z]/', $nueva) || !preg_match('/[a-z]/', $nueva) || !preg_match('/\d/', $nueva) || !preg_match('/[^a-zA-Z0-9]/', $nueva)) { $mensaje = "⚠️ Debe incluir mayúscula, minúscula, número y carácter especial."; $tipo_msg = 'error'; }
            elseif ($nueva !== $confirmar) { $mensaje = "⚠️ Las contraseñas no coinciden."; $tipo_msg = 'error'; }
            else {
                $pdo->prepare("UPDATE administradores SET password = :p WHERE id = :id")->execute(['p' => password_hash($nueva, PASSWORD_DEFAULT), 'id' => $admin_id]);
                $mensaje = "✅ Contraseña actualizada."; $tipo_msg = 'exito';
            }
        }
    } catch (PDOException $e) { $mensaje = "❌ Error: " . $e->getMessage(); $tipo_msg = 'error'; }
}
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Configuración Admin - Villa Aloysius</title><link rel="stylesheet" href="../assets/estilos.css">
<style>
.config-container{max-width:900px;margin:2rem auto;padding:0 2rem}.config-header{text-align:center;margin-bottom:2rem}.config-header h1{color:var(--azul-oscuro);font-size:2.2rem;margin-bottom:.5rem}.config-header p{color:#718096}
.config-section{background:#fff;padding:2rem;border-radius:15px;box-shadow:0 4px 15px rgba(0,0,0,.05);margin-bottom:2rem;border-left:5px solid var(--azul-boton)}.config-section h2{color:var(--azul-boton);font-size:1.4rem;margin-bottom:1.5rem;padding-bottom:.5rem;border-bottom:2px solid #e2e8f0}
.form-row{display:flex;gap:1.5rem;margin-bottom:1rem}.form-group{flex:1;margin-bottom:1rem}.form-group label{display:block;margin-bottom:.5rem;font-weight:bold;color:#4a5568}.form-group input{width:100%;padding:.9rem;border:2px solid #e2e8f0;border-radius:10px;box-sizing:border-box}
.btn-guardar{background:var(--azul-boton);color:#fff;padding:1rem 2rem;border:none;border-radius:10px;font-weight:bold;cursor:pointer;transition:all .3s}.btn-guardar:hover{background:var(--azul-boton-hover);transform:translateY(-2px)}
.opciones-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-bottom:1rem}.opcion-card{border:3px solid #e2e8f0;border-radius:12px;padding:1.2rem;cursor:pointer;text-align:center;background:#fff;transition:all .3s}.opcion-card:hover{border-color:var(--azul-boton);transform:translateY(-3px)}.opcion-card.selected{border-color:var(--azul-boton);background:#ebf4ff}.opcion-card input{display:none}.opcion-card .icono{font-size:2rem;margin-bottom:.5rem}.opcion-card .texto{font-weight:bold;color:#2d3748}
.switch-container{display:flex;align-items:center;justify-content:space-between;padding:1rem;background:#f7fafc;border-radius:10px}.switch{position:relative;display:inline-block;width:60px;height:30px}.switch input{opacity:0;width:0;height:0}.slider{position:absolute;cursor:pointer;top:0;left:0;right:0;bottom:0;background:#cbd5e0;transition:.4s;border-radius:30px}.slider:before{position:absolute;content:"";height:22px;width:22px;left:4px;bottom:4px;background:#fff;transition:.4s;border-radius:50%}input:checked + .slider{background:var(--azul-boton)}input:checked + .slider:before{transform:translateX(30px)}
.alert-exito{background:#c6f6d5;border-left:4px solid #48bb78;color:#276749;padding:1rem;border-radius:8px;margin-bottom:1.5rem}.alert-error{background:#fed7d7;border-left:4px solid #e53e3e;color:#9b2c2c;padding:1rem;border-radius:8px;margin-bottom:1.5rem}
.btn-volver{display:inline-block;background:#e2e8f0;color:var(--azul-oscuro);padding:.7rem 1.5rem;border-radius:10px;text-decoration:none;font-weight:bold;margin-bottom:1rem}
body.tema-oscuro .config-section{background:#2d3748}body.tema-oscuro .config-header h1{color:#f7fafc}body.tema-oscuro .config-header p{color:#a0aec0}body.tema-oscuro .form-group label{color:#a0aec0}body.tema-oscuro .form-group input{background:#1a202c;color:#f7fafc;border-color:#4a5568}body.tema-oscuro .opcion-card{background:#2d3748;border-color:#4a5568}body.tema-oscuro .opcion-card .texto{color:#f7fafc}body.tema-oscuro .switch-container{background:#1a202c}body.tema-oscuro .btn-volver{background:#4a5568;color:#f7fafc}
@media(max-width:768px){.form-row{flex-direction:column;gap:0}.opciones-grid{grid-template-columns:1fr}}
</style>
<?php require_once '../assets/diseno.php'; ?>
</head>
<body class="dashboard-body <?= $clase_tema ?>">
<nav class="navbar"><a href="dashboard.php" class="navbar-brand">🏡 Villa Aloysius <span class="badge-admin">ADMIN</span></a><div class="navbar-user"><span class="user-name"><?= htmlspecialchars($_SESSION['usuario_nombre']) ?> 👋</span><a href="../auth/logout.php" class="btn-logout">Cerrar Sesión</a></div></nav>
<div class="config-container">
<a href="dashboard.php" class="btn-volver">← Volver al Panel</a>
<div class="config-header"><h1>⚙️ Configuración</h1><p>Administra tu cuenta y preferencias de administrador</p></div>
<?php if ($mensaje): ?><div class="alert-<?= $tipo_msg ?>"><?= $mensaje ?></div><?php endif; ?>

<div class="config-section"><h2>👤 Mi Perfil</h2>
<form method="POST"><input type="hidden" name="accion" value="perfil">
<div class="form-row"><div class="form-group"><label>Nombre *</label><input type="text" name="nombre" required value="<?= htmlspecialchars($admin['nombre']) ?>"></div>
<div class="form-group"><label>Correo *</label><input type="email" name="correo" required value="<?= htmlspecialchars($admin['correo']) ?>"></div></div>
<button class="btn-guardar">💾 Guardar Perfil</button></form></div>

<div class="config-section"><h2>🎨 Tema y Notificaciones</h2>
<form method="POST"><input type="hidden" name="accion" value="preferencias">
<div class="opciones-grid">
<?php foreach (['pastel'=>'🌸 Pastel','claro'=>'☀️ Claro','oscuro'=>'🌙 Oscuro'] as $val=>$lbl): $p=explode(' ',$lbl); ?>
<label class="opcion-card <?= $tema_actual===$val?'selected':'' ?>" onclick="sel(this,'tema')"><input type="radio" name="tema" value="<?= $val ?>" <?= $tema_actual===$val?'checked':'' ?>><div class="icono"><?= $p[0] ?></div><div class="texto"><?= $p[1] ?></div></label>
<?php endforeach; ?></div>
<div class="switch-container"><div><strong style="color:#2d3748">🔊 Sonidos</strong><p style="color:#718096;font-size:.9rem;margin-top:.3rem">Reproducir sonidos al interactuar</p></div>
<label class="switch"><input type="checkbox" name="notificaciones_sonido" <?= $sonido_actual?'checked':'' ?>><span class="slider"></span></label></div>
<button class="btn-guardar" style="margin-top:1.5rem">💾 Guardar Preferencias</button></form></div>

<div class="config-section"><h2>🔒 Cambiar Contraseña</h2>
<form method="POST"><input type="hidden" name="accion" value="password">
<div class="form-group"><label>Contraseña actual *</label><input type="password" name="password_actual" required></div>
<div class="form-row"><div class="form-group"><label>Nueva (8 caracteres) *</label><input type="password" name="password_nueva" minlength="8" maxlength="8" required></div>
<div class="form-group"><label>Confirmar *</label><input type="password" name="password_confirmar" minlength="8" maxlength="8" required></div></div>
<button class="btn-guardar">🔒 Cambiar Contraseña</button></form></div>
</div>
<script>
function sel(card,grupo){document.querySelectorAll('input[name="'+grupo+'"]').forEach(i=>i.closest('.opcion-card').classList.remove('selected'));card.classList.add('selected');card.querySelector('input').checked=true;}
</script><script src="../assets/js/sonidos.js"></script></body></html>