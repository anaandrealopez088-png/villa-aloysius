<?php
// auth/login.php
session_start();
require_once '../config/conexion.php';
require_once '../config/aplicar_tema.php';
require_once '../config/detectar_idioma.php';
require_once '../config/imagen_nina.php';

$es_ingles = (($_SESSION['idioma_preferido'] ?? 'es') === 'en');
$error = '';
$ya_logueado = isset($_SESSION['usuario_id']) && ($_SESSION['rol'] ?? '') === 'usuario';
$nombre_activo = $ya_logueado ? ($_SESSION['usuario_nombre'] ?? '') : '';
$chica = nina_url(false);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($correo === '' || $password === '') {
        $error = $es_ingles ? '⚠️ Please fill in both fields.' : '⚠️ Por favor, completa ambos campos.';
    } else {
        try {
            // Consulta mínima con columnas que siempre existen
            $stmt = $pdo->prepare("SELECT id, nombre, password, nacionalidad FROM usuarios WHERE correo = :correo LIMIT 1");
            $stmt->execute(['correo' => $correo]);
            $u = $stmt->fetch();

            if (!$u || !password_verify($password, $u['password'])) {
                $error = $es_ingles ? '⚠️ Wrong email or password.' : '⚠️ Correo o contraseña incorrectos.';
            } else {
                // Estado de la cuenta (opcional: si la columna no existe, se asume activa)
                $activo = 1;
                try {
                    $q = $pdo->prepare("SELECT activo FROM usuarios WHERE id = :id");
                    $q->execute(['id' => $u['id']]);
                    $val = $q->fetchColumn();
                    if ($val !== false && $val !== null) $activo = (int)$val;
                } catch (PDOException $e) { /* columna inexistente: continuar */ }

                if ($activo === 0) {
                    $error = $es_ingles ? '⚠️ This account is disabled. Contact an administrator.' : '⚠️ Esta cuenta está desactivada. Contacta a un administrador.';
                } else {
                    // Idioma guardado (opcional)
                    $idioma_guardado = '';
                    try {
                        $q = $pdo->prepare("SELECT idioma FROM usuarios WHERE id = :id");
                        $q->execute(['id' => $u['id']]);
                        $idioma_guardado = (string)$q->fetchColumn();
                    } catch (PDOException $e) { /* columna inexistente: detectar por nacionalidad */ }

                    session_regenerate_id(true);
                    $_SESSION['usuario_id'] = $u['id'];
                    $_SESSION['usuario_nombre'] = $u['nombre'];
                    $_SESSION['rol'] = 'usuario';
                    $_SESSION['idioma_preferido'] = (!empty($idioma_guardado) && $idioma_guardado !== 'auto')
                        ? $idioma_guardado
                        : detectarIdiomaPorNacionalidad($u['nacionalidad'] ?? '');

                    header("Location: ../usuario/dashboard.php");
                    exit;
                }
            }
        } catch (PDOException $e) {
            error_log('Error en login: ' . $e->getMessage());
            $error = $es_ingles ? '❌ Could not sign in. Try again.' : '❌ No se pudo iniciar sesión. Intenta de nuevo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $es_ingles?'en':'es' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $es_ingles?'Sign in':'Iniciar Sesión' ?> - Villa Aloysius</title>
<link rel="stylesheet" href="../assets/estilos.css">
<?php require_once '../assets/diseno.php'; ?>
<style>
    .login-wrap{max-width:1150px; margin:0 auto; padding:3rem 1.6rem 4rem; display:grid; grid-template-columns:1fr 1.05fr; gap:3rem; align-items:center; min-height:calc(100vh - 140px)}
    .login-visual{display:flex; flex-direction:column; align-items:center; gap:1.6rem; text-align:center}
    .login-visual img{max-width:100%; max-height:440px; height:auto; filter:drop-shadow(0 18px 30px rgba(90,103,216,.22)); animation:va-nina 6s ease-in-out infinite alternate}
    @keyframes va-nina{from{transform:translateY(0)}to{transform:translateY(-14px)}}
    .login-visual h2{font-size:clamp(1.6rem,3vw,2.2rem); margin:0; line-height:1.2}
    .login-visual p{color:var(--va-suave); margin:0; max-width:36ch; line-height:1.7}
    .login-card{background:var(--va-superficie); border:2px solid var(--va-borde); border-radius:26px; padding:2.8rem 2.6rem; box-shadow:0 18px 48px rgba(45,55,72,.12)}
    .login-card h1{font-size:clamp(1.8rem,3vw,2.4rem); margin:0 0 .5rem}
    .login-card .sub{color:var(--va-suave); margin:0 0 1.8rem; line-height:1.6}
    .aviso-sesion{display:flex; flex-wrap:wrap; align-items:center; gap:.8rem; justify-content:space-between;
        background:rgba(90,103,216,.09); border-left:4px solid var(--azul-boton); border-radius:12px; padding:1rem 1.2rem; margin-bottom:1.6rem}
    .aviso-sesion .txt{font-size:.94rem; color:var(--va-tinta); line-height:1.5}
    .aviso-sesion .acciones{display:flex; gap:.6rem; flex-wrap:wrap}
    .mini-btn{padding:.5rem 1.1rem; border-radius:999px; font-weight:700; font-size:.85rem; text-decoration:none; transition:all .25s}
    .mini-continuar{background:var(--azul-boton); color:#fff}
    .mini-continuar:hover{background:var(--azul-boton-hover); transform:translateY(-2px)}
    .mini-salir{background:#e2e8f0; color:var(--va-tinta)}
    .mini-salir:hover{background:#cbd5e0}
    .campo{margin-bottom:1.3rem}
    .campo label{display:block; font-weight:600; color:var(--va-tinta); margin-bottom:.5rem; font-size:.95rem}
    .campo input{width:100%; padding:1rem 1.1rem; border:2px solid var(--va-borde); border-radius:14px; font-size:1rem; background:#fff; transition:border-color .25s,box-shadow .25s}
    .campo input:focus{border-color:var(--azul-boton); box-shadow:0 0 0 4px rgba(90,103,216,.12); outline:none}
    .pass-wrap{position:relative}
    .pass-wrap input{padding-right:3.2rem}
    .ojo{position:absolute; right:.7rem; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; font-size:1.3rem; padding:.4rem; border-radius:50%; transition:background .2s}
    .ojo:hover{background:rgba(90,103,216,.12)}
    .btn-entrar{width:100%; padding:1.05rem; border:none; border-radius:999px; background:linear-gradient(135deg,var(--azul-boton),#7f5af0); color:#fff; font-weight:700; font-size:1.08rem; cursor:pointer; box-shadow:0 12px 28px rgba(90,103,216,.32); transition:transform .25s,box-shadow .25s}
    .btn-entrar:hover{transform:translateY(-3px); box-shadow:0 18px 38px rgba(90,103,216,.42)}
    .alerta{border-radius:12px; padding:1rem 1.2rem; margin-bottom:1.4rem; font-weight:600; line-height:1.5}
    .alerta-error{background:#fed7d7; border-left:4px solid #e53e3e; color:#9b2c2c}
    .pie-links{margin-top:1.6rem; display:flex; flex-direction:column; gap:.7rem; align-items:center; font-size:.94rem; color:var(--va-suave)}
    .pie-links a{color:var(--azul-boton); font-weight:700; text-decoration:none}
    .pie-links a:hover{text-decoration:underline}
    .login-pie{text-align:center; color:var(--va-suave); font-size:.85rem; font-family:var(--va-serif); padding:0 1rem 2rem}
    body.tema-oscuro .login-card{background:#2d3748; border-color:#4a5568}
    body.tema-oscuro .login-card h1,body.tema-oscuro .campo label,body.tema-oscuro .aviso-sesion .txt{color:#f7fafc}
    body.tema-oscuro .login-card .sub,body.tema-oscuro .login-visual p{color:#a0aec0}
    body.tema-oscuro .campo input{background:#1a202c; color:#f7fafc; border-color:#4a5568}
    body.tema-oscuro .mini-salir{background:#4a5568; color:#f7fafc}
    body.tema-oscuro .aviso-sesion{background:rgba(144,205,244,.1)}
    @media (max-width:900px){
        .login-wrap{grid-template-columns:1fr; gap:2rem; padding-top:2rem}
        .login-visual img{max-height:260px}
        .login-card{padding:2rem 1.5rem}
    }
</style>
</head>
<body class="dashboard-body <?= $clase_tema ?>">
<nav class="navbar">
    <a href="../index.php" class="navbar-brand">🏡 Villa Aloysius</a>
    <div class="navbar-user">
        <a href="../index.php" class="btn-logout" style="background:#e2e8f0 !important;color:#2d3748 !important">← <?= $es_ingles?'Home':'Inicio' ?></a>
    </div>
</nav>
<div class="login-wrap">
    <div class="login-visual">
        <?php if ($chica !== ''): ?>
            <img src="<?= htmlspecialchars($chica) ?>" alt="Niña de Villa Aloysius saludando">
        <?php endif; ?>
        <h2><?= $es_ingles?'Welcome back!':'¡Qué gusto verte de nuevo!' ?></h2>
        <p><?= $es_ingles?'Sign in to manage your reservations and download your receipts.':'Entra para gestionar tus reservaciones y descargar tus comprobantes.' ?></p>
    </div>
    <div class="login-card">
        <h1><?= $es_ingles?'Sign in':'Iniciar Sesión' ?></h1>
        <p class="sub"><?= $es_ingles?'Enter your email and password to access your account.':'Ingresa tu correo y contraseña para entrar a tu cuenta.' ?></p>
        <?php if ($ya_logueado): ?>
            <div class="aviso-sesion">
                <span class="txt"><?= $es_ingles?'You already have an active session as':'Ya tienes una sesión activa como' ?> <strong><?= htmlspecialchars($nombre_activo) ?></strong>.</span>
                <span class="acciones">
                    <a class="mini-btn mini-continuar" href="../usuario/dashboard.php"><?= $es_ingles?'Continue →':'Continuar →' ?></a>
                    <a class="mini-btn mini-salir" href="logout.php"><?= $es_ingles?'Sign out':'Cerrar sesión' ?></a>
                </span>
            </div>
        <?php endif; ?>
        <?php if ($error !== ''): ?><div class="alerta alerta-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST" action="login.php" novalidate>
            <div class="campo">
                <label for="correo"><?= $es_ingles?'Email':'Correo electrónico' ?></label>
                <input type="email" id="correo" name="correo" autocomplete="username" placeholder="<?= $es_ingles?'you@email.com':'tu@correo.com' ?>" required value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>">
            </div>
            <div class="campo">
                <label for="password"><?= $es_ingles?'Password':'Contraseña' ?></label>
                <div class="pass-wrap">
                    <input type="password" id="password" name="password" autocomplete="current-password" placeholder="••••••••" required>
                    <button type="button" class="ojo" onclick="togglePass()" aria-label="<?= $es_ingles?'Show password':'Mostrar contraseña' ?>"><span id="ojo-ico">👁️</span></button>
                </div>
            </div>
            <button type="submit" class="btn-entrar"><?= $es_ingles?'Sign in →':'Entrar a mi cuenta →' ?></button>
        </form>
        <div class="pie-links">
            <span><?= $es_ingles?"Don't have an account?":'¿No tienes cuenta?' ?> <a href="registro.php"><?= $es_ingles?'Register here':'Regístrate aquí' ?></a></span>
            
        </div>
    </div>
</div>
<p class="login-pie">© <?= date('Y') ?> Villa Aloysius · <?= $es_ingles?'Reservation management system':'Sistema de gestión de reservaciones' ?></p>
<script>
function togglePass(){
    var i=document.getElementById('password'), e=document.getElementById('ojo-ico');
    if(i.type==='password'){ i.type='text'; e.textContent='🙈'; } else { i.type='password'; e.textContent='👁️'; }
}
</script>
<script src="../assets/js/sonidos.js"></script>
</body>
</html>