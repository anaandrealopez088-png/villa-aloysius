<?php
// usuario/dashboard.php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'usuario') { header("Location: ../auth/login.php"); exit; }
require_once '../config/conexion.php';
require_once '../config/aplicar_tema.php';
require_once '../config/detectar_idioma.php';

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['usuario_nombre'];
$idioma_usuario = obtenerIdiomaActivo($pdo, $usuario_id);
$es_ingles = ($idioma_usuario === 'en');

$stats = ['total'=>0,'pendientes'=>0,'aprobadas'=>0];
$recientes = [];
try {
    $s = $pdo->prepare("SELECT COUNT(*) total, SUM(estado='pendiente') pendientes, SUM(estado='aprobada') aprobadas FROM grupos_reservacion WHERE usuario_id=:id");
    $s->execute(['id'=>$usuario_id]); $stats = $s->fetch() ?: $stats;
    $r = $pdo->prepare("SELECT folio, fecha, estado, cantidad_personas FROM grupos_reservacion WHERE usuario_id=:id ORDER BY id DESC LIMIT 6");
    $r->execute(['id'=>$usuario_id]); $recientes = $r->fetchAll();
} catch (PDOException $e) {}

$badges = [
    'pendiente'=>['#fefcbf','#b7791f','⏳'],
    'aprobada'=>['#c6f6d5','#276749','✅'],
    'rechazada'=>['#fed7d7','#9b2c2c','❌'],
    'cancelada'=>['#fed7d7','#9b2c2c','🚫']
];
?>
<!DOCTYPE html>
<html lang="<?= $es_ingles?'en':'es' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $es_ingles?'My Dashboard':'Mi Panel' ?> - Villa Aloysius</title>
<link rel="stylesheet" href="../assets/css/estilos.css">
<?php require_once '../assets/diseno.php'; ?>
<style>
    /* ===== Lienzo amplio: nada amontonado ===== */
    .panel-wrap{max-width:1440px; margin:0 auto; padding:3.4rem 2.6rem 4rem}
    .bloque{margin-bottom:3.6rem}
    .bloque:last-of-type{margin-bottom:2.4rem}

    /* Encabezado de sección con respiración */
    .sec-head{display:flex; align-items:flex-end; justify-content:space-between; gap:1.5rem; flex-wrap:wrap; margin-bottom:1.8rem}
    .sec-head .eyebrow{display:block; font-size:.76rem; font-weight:700; letter-spacing:1.6px; text-transform:uppercase; color:var(--azul-boton); margin-bottom:.5rem}
    .sec-head h2{font-size:clamp(1.5rem,2.6vw,2rem); margin:0; line-height:1.2}
    .sec-head .sub{color:var(--va-suave); font-size:.98rem; margin:.5rem 0 0; max-width:60ch; line-height:1.6}

    /* ===== Hero espacioso ===== */
    .hero-panel{display:grid; grid-template-columns:1.5fr 1fr; gap:2.6rem; align-items:center;
        background:linear-gradient(135deg,rgba(255,255,255,.9),rgba(238,240,255,.85));
        border:2px solid var(--va-borde); border-radius:26px; padding:3rem 3rem;
        box-shadow:0 16px 44px rgba(45,55,72,.09); position:relative; overflow:hidden}
    .hero-panel::after{content:"🏡"; position:absolute; right:-1.4rem; bottom:-2.2rem; font-size:9rem; opacity:.07; pointer-events:none}
    .hero-panel h1{font-size:clamp(2.2rem,4.6vw,3.2rem); margin:0 0 1rem; line-height:1.12}
    .hero-panel p{color:var(--va-suave); font-size:1.1rem; line-height:1.75; margin:0; max-width:52ch}
    .hero-lado{display:flex; flex-direction:column; gap:1.1rem; align-items:flex-start}
    .chip-fecha{display:inline-flex; align-items:center; gap:.6rem; background:#fff; border:1.5px solid var(--va-borde);
        padding:.75rem 1.4rem; border-radius:999px; font-weight:600; color:var(--va-suave); font-size:.95rem; box-shadow:0 8px 20px rgba(45,55,72,.08)}
    .hero-nota{background:rgba(90,103,216,.08); border-left:4px solid var(--azul-boton); border-radius:12px; padding:1rem 1.2rem; color:var(--va-tinta); font-size:.94rem; line-height:1.6}

    /* ===== Tarjetas de estadística con aire ===== */
    .stats-grid{display:grid; grid-template-columns:repeat(3,1fr); gap:2rem}
    .stat-card{position:relative; overflow:hidden; background:var(--va-superficie); border:2px solid var(--va-borde);
        border-radius:22px; padding:2.2rem 2rem 2rem; box-shadow:0 12px 32px rgba(45,55,72,.08);
        transition:transform .3s,box-shadow .3s,border-color .3s}
    .stat-card:hover{transform:translateY(-6px); box-shadow:0 20px 46px rgba(90,103,216,.2)}
    .stat-card::before{content:""; position:absolute; inset:0 auto 0 0; width:6px; background:var(--acento)}
    .stat-card .etiqueta{display:flex; align-items:center; gap:.6rem; font-size:.8rem; font-weight:700; letter-spacing:1px; text-transform:uppercase; color:var(--va-suave)}
    .stat-card .numero{font-family:var(--va-serif); font-size:3.4rem; font-weight:700; color:var(--acento); line-height:1.05; margin:.9rem 0 .5rem}
    .stat-card .detalle{font-size:.92rem; color:var(--va-suave); line-height:1.5}
    .stat-card .icono-fondo{position:absolute; right:.8rem; bottom:.4rem; font-size:4.6rem; opacity:.12; pointer-events:none}

    /* ===== Acciones rápidas ===== */
    .actions-grid{display:grid; grid-template-columns:repeat(4,1fr); gap:1.8rem}
    .action-btn{display:flex; flex-direction:column; gap:.7rem; align-items:flex-start; background:var(--va-superficie);
        border:2px solid var(--va-borde); border-radius:20px; padding:2rem 1.7rem; text-decoration:none; color:var(--va-tinta);
        box-shadow:0 10px 26px rgba(45,55,72,.07); transition:transform .3s,box-shadow .3s,border-color .3s; min-height:210px}
    .action-btn:hover{transform:translateY(-6px); border-color:var(--azul-boton); box-shadow:0 18px 40px rgba(90,103,216,.22)}
    .action-btn .ico{font-size:2rem; width:56px; height:56px; display:grid; place-items:center; border-radius:16px;
        background:linear-gradient(145deg,var(--va-lila),var(--va-rosa))}
    .action-btn .tit{font-weight:700; font-size:1.1rem}
    .action-btn .desc{color:var(--va-suave); font-size:.92rem; line-height:1.6}
    .action-btn .flecha{margin-top:auto; color:var(--azul-boton); font-weight:700; font-size:.92rem}

    /* ===== Zona inferior: tabla + guía, en dos columnas ===== */
    .zona-inferior{display:grid; grid-template-columns:2fr 1fr; gap:2rem; align-items:start}
    .tabla-card{background:var(--va-superficie); border:2px solid var(--va-borde); border-radius:22px; overflow:hidden; box-shadow:0 12px 32px rgba(45,55,72,.08)}
    .tabla-card .tabla-head{display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:1.5rem 1.8rem; border-bottom:2px solid var(--va-borde)}
    .tabla-card .tabla-head h3{margin:0; font-size:1.2rem}
    .tabla-scroll{overflow-x:auto}
    .tabla-card table{width:100%; border-collapse:collapse}
    .tabla-card th{background:#f7fafc; text-align:left; padding:1.1rem 1.8rem; font-size:.76rem; letter-spacing:1px; text-transform:uppercase; color:var(--va-suave); border-bottom:2px solid var(--va-borde)}
    .tabla-card td{padding:1.25rem 1.8rem; border-bottom:1px solid var(--va-borde); font-size:.96rem}
    .tabla-card tbody tr:last-child td{border-bottom:none}
    .tabla-card tbody tr{transition:background .2s}
    .tabla-card tbody tr:hover{background:#f8fafc}
    .badge-estado{display:inline-flex; align-items:center; gap:.45rem; padding:.45rem 1rem; border-radius:999px; font-size:.84rem; font-weight:700; white-space:nowrap}
    .vacio{padding:3.4rem 1.8rem; text-align:center; color:var(--va-suave); line-height:1.7}
    .vacio .emo{font-size:2.8rem; display:block; margin-bottom:.9rem}
    .enlace-ver{color:var(--azul-boton); font-weight:700; text-decoration:none; font-size:.94rem; white-space:nowrap}
    .enlace-ver:hover{text-decoration:underline}

    .guia-card{background:linear-gradient(160deg,rgba(255,255,255,.95),rgba(253,238,249,.9)); border:2px solid var(--va-borde);
        border-radius:22px; padding:2.2rem 2rem; box-shadow:0 12px 32px rgba(45,55,72,.08)}
    .guia-card h3{margin:0 0 1.4rem; font-size:1.25rem}
    .paso-guia{display:flex; gap:1rem; align-items:flex-start; padding:1rem 0; border-bottom:1px dashed var(--va-borde)}
    .paso-guia:last-of-type{border-bottom:none}
    .paso-guia .num{flex:0 0 34px; height:34px; border-radius:50%; background:var(--azul-boton); color:#fff; display:grid; place-items:center; font-weight:700; font-size:.95rem}
    .paso-guia .txt strong{display:block; font-size:.98rem; margin-bottom:.25rem}
    .paso-guia .txt span{color:var(--va-suave); font-size:.88rem; line-height:1.6}
    .guia-enlace{display:inline-block; margin-top:1.4rem; color:var(--azul-boton); font-weight:700; text-decoration:none; font-size:.94rem}
    .guia-enlace:hover{text-decoration:underline}

    .panel-pie{margin-top:3rem; text-align:center; color:var(--va-suave); font-size:.88rem; font-family:var(--va-serif)}

    /* ===== Oscuro ===== */
    body.tema-oscuro .hero-panel{background:linear-gradient(135deg,rgba(45,55,72,.92),rgba(35,44,61,.9))}
    body.tema-oscuro .hero-panel p,body.tema-oscuro .sec-head .sub,body.tema-oscuro .stat-card .detalle,
    body.tema-oscuro .action-btn .desc,body.tema-oscuro .paso-guia .txt span{color:#a0aec0}
    body.tema-oscuro .hero-nota{background:rgba(144,205,244,.1); color:#e2e8f0}
    body.tema-oscuro .chip-fecha{background:#2d3748; border-color:#4a5568; color:#a0aec0}
    body.tema-oscuro .stat-card,body.tema-oscuro .action-btn,body.tema-oscuro .tabla-card,body.tema-oscuro .guia-card{background:#2d3748; border-color:#4a5568}
    body.tema-oscuro .action-btn .tit,body.tema-oscuro .tabla-card td,body.tema-oscuro .paso-guia .txt strong{color:#f7fafc}
    body.tema-oscuro .action-btn .ico{background:linear-gradient(145deg,#4a5568,#2d3748)}
    body.tema-oscuro .tabla-card th{background:#1a202c; color:#a0aec0; border-bottom-color:#4a5568}
    body.tema-oscuro .tabla-card td,body.tema-oscuro .tabla-card .tabla-head,body.tema-oscuro .paso-guia{border-bottom-color:#4a5568}
    body.tema-oscuro .tabla-card tbody tr:hover{background:#374151}
    body.tema-oscuro .guia-card{background:linear-gradient(160deg,rgba(45,55,72,.95),rgba(35,44,61,.92))}

    /* ===== Responsive: se apila con aire, nunca amontonado ===== */
    @media (max-width:1100px){
        .actions-grid{grid-template-columns:repeat(2,1fr)}
        .zona-inferior{grid-template-columns:1fr}
        .hero-panel{grid-template-columns:1fr}
    }
    @media (max-width:768px){
        .panel-wrap{padding:2.2rem 1.2rem 3rem}
        .bloque{margin-bottom:2.6rem}
        .stats-grid{grid-template-columns:1fr}
        .actions-grid{grid-template-columns:1fr}
        .hero-panel{padding:2rem 1.5rem}
        .tabla-card th:nth-child(4),.tabla-card td:nth-child(4){display:none}
        .tabla-card th,.tabla-card td{padding:1rem 1.1rem}
    }
</style>
</head>
<body class="dashboard-body <?= $clase_tema ?>">
<nav class="navbar">
    <a href="dashboard.php" class="navbar-brand">🏡 Villa Aloysius</a>
    <div class="navbar-user">
        <span class="user-name"><?= $es_ingles?'Hello':'Hola' ?>, <?= htmlspecialchars($usuario_nombre) ?> 👋</span>
        <a href="../auth/logout.php" class="btn-logout"><?= $es_ingles?'Sign Out':'Cerrar Sesión' ?></a>
    </div>
</nav>

<div class="panel-wrap">

    <!-- Hero -->
    <section class="bloque">
        <div class="hero-panel">
            <div>
                <h1><?= $es_ingles?'Welcome to your dashboard':'Bienvenid@ a tu panel' ?></h1>
                <p><?= $es_ingles?'Manage your reservations and track the status of every request from here, at your own pace.':'Aquí puedes gestionar tus reservaciones y ver el estado de tus solicitudes, con calma y en un solo lugar.' ?></p>
            </div>
            <div class="hero-lado">
                <span class="chip-fecha">📅 <?= date('d/m/Y') ?></span>
                <div class="hero-nota"><?= $es_ingles?'Tip: approved reservations can download their PDF receipt from "My reservations".':'Consejo: las reservaciones aprobadas pueden descargar su comprobante en PDF desde "Mis reservaciones".' ?></div>
            </div>
        </div>
    </section>

    <!-- Estadísticas -->
    <section class="bloque">
        <div class="sec-head">
            <div>
                <span class="eyebrow"><?= $es_ingles?'Overview':'Resumen' ?></span>
                <h2><?= $es_ingles?'Your numbers at a glance':'Tus números de un vistazo' ?></h2>
            </div>
        </div>
        <div class="stats-grid">
            <div class="stat-card" style="--acento:#5a67d8">
                <span class="etiqueta">📂 <?= $es_ingles?'Total reservations':'Total reservaciones' ?></span>
                <div class="numero"><?= (int)$stats['total'] ?></div>
                <span class="detalle"><?= $es_ingles?'All your requests':'Todas tus solicitudes' ?></span>
                <span class="icono-fondo">📂</span>
            </div>
            <div class="stat-card" style="--acento:#d69e2e">
                <span class="etiqueta">⏳ <?= $es_ingles?'Pending':'Pendientes' ?></span>
                <div class="numero"><?= (int)$stats['pendientes'] ?></div>
                <span class="detalle"><?= $es_ingles?'Awaiting review':'En espera de revisión' ?></span>
                <span class="icono-fondo">⏳</span>
            </div>
            <div class="stat-card" style="--acento:#48bb78">
                <span class="etiqueta">✅ <?= $es_ingles?'Approved':'Aprobadas' ?></span>
                <div class="numero"><?= (int)$stats['aprobadas'] ?></div>
                <span class="detalle"><?= $es_ingles?'Ready to enjoy':'Listas para disfrutar' ?></span>
                <span class="icono-fondo">✅</span>
            </div>
        </div>
    </section>

    <!-- Acciones -->
    <section class="bloque">
        <div class="sec-head">
            <div>
                <span class="eyebrow"><?= $es_ingles?'Shortcuts':'Atajos' ?></span>
                <h2><?= $es_ingles?'Quick actions':'Acciones rápidas' ?></h2>
                <p class="sub"><?= $es_ingles?'Everything you need, one click away.':'Todo lo que necesitas, a un clic de distancia.' ?></p>
            </div>
        </div>
        <div class="actions-grid">
            <a href="NuevaReservacion.php" class="action-btn">
                <span class="ico">📝</span>
                <span class="tit"><?= $es_ingles?'New reservation':'Nueva reservación' ?></span>
                <span class="desc"><?= $es_ingles?'Start a request in two guided steps.':'Inicia una solicitud en dos pasos guiados.' ?></span>
                <span class="flecha"><?= $es_ingles?'Start →':'Comenzar →' ?></span>
            </a>
            <a href="mis_reservaciones.php" class="action-btn">
                <span class="ico">📅</span>
                <span class="tit"><?= $es_ingles?'My reservations':'Mis reservaciones' ?></span>
                <span class="desc"><?= $es_ingles?'Check statuses and download receipts.':'Consulta estados y descarga comprobantes.' ?></span>
                <span class="flecha"><?= $es_ingles?'View →':'Ver →' ?></span>
            </a>
            <a href="configuracion.php" class="action-btn">
                <span class="ico">⚙️</span>
                <span class="tit"><?= $es_ingles?'Settings':'Configuración' ?></span>
                <span class="desc"><?= $es_ingles?'Profile, language, theme and password.':'Perfil, idioma, tema y contraseña.' ?></span>
                <span class="flecha"><?= $es_ingles?'Adjust →':'Ajustar →' ?></span>
            </a>
            <a href="../index.php" class="action-btn">
                <span class="ico">🏠</span>
                <span class="tit"><?= $es_ingles?'Go home':'Ir al inicio' ?></span>
                <span class="desc"><?= $es_ingles?'Return to the welcome page.':'Vuelve a la página de bienvenida.' ?></span>
                <span class="flecha"><?= $es_ingles?'Go →':'Ir →' ?></span>
            </a>
        </div>
    </section>

    <!-- Actividad + guía -->
    <section class="bloque">
        <div class="zona-inferior">
            <div class="tabla-card">
                <div class="tabla-head">
                    <h3><?= $es_ingles?'Latest requests':'Últimas solicitudes' ?></h3>
                    <a class="enlace-ver" href="mis_reservaciones.php"><?= $es_ingles?'View all →':'Ver todas →' ?></a>
                </div>
                <?php if (empty($recientes)): ?>
                    <div class="vacio"><span class="emo">📭</span><?= $es_ingles?'No requests yet. Create your first reservation!':'Aún no hay solicitudes. ¡Crea tu primera reservación!' ?></div>
                <?php else: ?>
                <div class="tabla-scroll">
                <table>
                    <thead><tr>
                        <th><?= $es_ingles?'Folio':'Folio' ?></th>
                        <th><?= $es_ingles?'Date':'Fecha' ?></th>
                        <th><?= $es_ingles?'Status':'Estado' ?></th>
                        <th><?= $es_ingles?'People':'Personas' ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($recientes as $r): $b = $badges[$r['estado']] ?? ['#e2e8f0','#4a5568','•']; ?>
                        <tr>
                            <td><strong style="color:var(--azul-boton)"><?= htmlspecialchars($r['folio']) ?></strong></td>
                            <td><?= $r['fecha'] ? date('d/m/Y', strtotime($r['fecha'])) : '—' ?></td>
                            <td><span class="badge-estado" style="background:<?= $b[0] ?>;color:<?= $b[1] ?>"><?= $b[2] ?> <?= ucfirst($r['estado']) ?></span></td>
                            <td><?= (int)$r['cantidad_personas'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php endif; ?>
            </div>

            <aside class="guia-card">
                <h3><?= $es_ingles?'How it works':'¿Cómo funciona?' ?></h3>
                <div class="paso-guia">
                    <span class="num">1</span>
                    <span class="txt"><strong><?= $es_ingles?'Request':'Solicita' ?></strong><span><?= $es_ingles?'Pick dates, spaces and optional menu.':'Elige fechas, espacios y menú opcional.' ?></span></span>
                </div>
                <div class="paso-guia">
                    <span class="num">2</span>
                    <span class="txt"><strong><?= $es_ingles?'Review':'Revisión' ?></strong><span><?= $es_ingles?'An administrator approves or rejects with a reason.':'Un administrador aprueba o rechaza con motivo.' ?></span></span>
                </div>
                <div class="paso-guia">
                    <span class="num">3</span>
                    <span class="txt"><strong><?= $es_ingles?'Enjoy':'Disfruta' ?></strong><span><?= $es_ingles?'Download your PDF receipt once approved.':'Descarga tu comprobante PDF al ser aprobada.' ?></span></span>
                </div>
                <a class="guia-enlace" href="../informacion.php"><?= $es_ingles?'Learn more about the villa →':'Conoce más de la villa →' ?></a>
            </aside>
        </div>
    </section>

    <p class="panel-pie">© <?= date('Y') ?> Villa Aloysius · <?= $es_ingles?'Reservation management system':'Sistema de gestión de reservaciones' ?></p>
</div>

<script src="../assets/js/sonidos.js"></script>
</body>
</html>