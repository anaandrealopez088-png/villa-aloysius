<?php
// index.php  ·  VERSIÓN RÁPIDA (blobs sin blur, grano estático, animaciones compositadas)
session_start();
require_once 'config/aplicar_tema.php';
require_once 'config/imagen_nina.php';
$chica = nina_url(true);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Villa Aloysius - Bienvenida</title>
<link rel="stylesheet" href="assets/css/estilos.css">
<style>
    :root{
        --va-rosa:#fdeef9; --va-lila:#eef0ff; --va-cielo:#eaf4ff;
        --va-tinta:#2d3748; --va-suave:#718096; --va-borde:#e2e8f0;
        --va-azul:#5a67d8; --va-azul-h:#4c51bf; --va-oro:#d69e2e; --va-oro-h:#b7791f;
        --va-superficie:#ffffff; --va-pie:#fdf2f8;
    }
    *{box-sizing:border-box}
    html{scroll-behavior:smooth}
    body.pagina-acceso{
        margin:0; min-height:100vh; display:flex; flex-direction:column;
        font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif; color:var(--va-tinta);
        background:linear-gradient(160deg,var(--va-rosa) 0%,var(--va-lila) 55%,var(--va-cielo) 100%);
        overflow-x:hidden;
    }
    /* Blobs = degradados radiales suaves SIN filter:blur; solo se mueven con transform (GPU) */
    .fondo-vivo{position:fixed; inset:0; z-index:-1; overflow:hidden; pointer-events:none}
    .fondo-vivo .blob{position:absolute; border-radius:50%; opacity:.5; will-change:transform; animation:flotar 24s ease-in-out infinite alternate}
    .blob.b1{width:420px;height:420px;left:-120px;top:-100px;background:radial-gradient(circle,#fbcfe8 0%,rgba(249,168,212,0) 70%)}
    .blob.b2{width:380px;height:380px;right:-100px;top:20%;background:radial-gradient(circle,#c7d2fe 0%,rgba(165,180,252,0) 70%);animation-delay:-8s}
    .blob.b3{width:340px;height:340px;left:30%;bottom:-140px;background:radial-gradient(circle,#bae6fd 0%,rgba(147,197,253,0) 70%);animation-delay:-16s}
    @keyframes flotar{from{transform:translate3d(0,0,0)}to{transform:translate3d(40px,26px,0)}}
    main.contenido{flex:1; display:flex; flex-direction:column; padding:2.2rem 1.4rem 3rem}
    .wizard-steps{display:flex; justify-content:center; align-items:center; gap:1.2rem; margin:0 auto 2.4rem}
    .step-indicator{display:flex; align-items:center; gap:.8rem}
    .step-circle{width:46px; height:46px; border-radius:50%; background:#e2e8f0; color:#718096;
        display:flex; align-items:center; justify-content:center; font-weight:bold; font-size:1.2rem;
        border:3px solid transparent; transition:background .3s,color .3s}
    .step-circle.active{background:var(--va-azul); color:#fff; border-color:#c3dafe}
    .step-circle.completed{background:#48bb78; color:#fff; border-color:#c6f6d5}
    .step-label{font-size:.98rem; color:#718096; font-weight:600}
    .step-label.active{color:var(--va-azul)}
    .step-line{width:90px; height:4px; background:#e2e8f0; border-radius:2px; transition:background .3s}
    .step-line.completed{background:#48bb78}
    .paso{display:none}
    .paso.active{display:block; animation:aparecer .4s ease both}
    @keyframes aparecer{from{opacity:0; transform:translateY(16px)}to{opacity:1; transform:translateY(0)}}
    .hero{display:grid; grid-template-columns:1fr 1.1fr; align-items:center; gap:2.5rem;
        max-width:1150px; margin:0 auto; width:100%; min-height:62vh}
    .hero-visual{display:flex; justify-content:center}
    .hero-visual img{max-width:100%; height:auto; max-height:540px; will-change:transform; animation:flotar-suave 7s ease-in-out infinite alternate}
    @keyframes flotar-suave{from{transform:translate3d(0,0,0)}to{transform:translate3d(0,-14px,0)}}
    .hero-texto h1{font-family:Georgia,'Times New Roman',serif; font-size:clamp(2.3rem,5vw,3.5rem);
        line-height:1.12; margin:0 0 1.4rem; color:var(--va-tinta)}
    .hero-texto p{color:var(--va-suave); font-size:1.1rem; line-height:1.7; margin:0 0 .4rem}
    .hero-acciones{display:flex; align-items:center; gap:1.4rem; flex-wrap:wrap; margin-top:2.2rem}
    .btn-comenzar{background:var(--va-superficie); color:var(--va-tinta); border:none; cursor:pointer;
        padding:1.05rem 2.8rem; border-radius:999px; font-weight:700; font-size:1.08rem; font-family:inherit;
        box-shadow:0 10px 26px rgba(45,55,72,.14); transition:transform .2s,box-shadow .2s,color .2s}
    .btn-comenzar:hover,.btn-comenzar:focus-visible{transform:translateY(-4px); color:var(--va-azul); box-shadow:0 16px 36px rgba(90,103,216,.3)}
    .btn-comenzar:focus-visible{outline:3px solid rgba(90,103,216,.5); outline-offset:3px}
    .enlace-mas{color:#6b46c1; font-weight:600; font-size:.98rem; text-decoration:underline; text-underline-offset:4px}
    .enlace-mas:hover{color:var(--va-azul)}
    .acceso{text-align:center; max-width:820px; margin:0 auto; width:100%}
    .acceso-titulo{font-family:Georgia,'Times New Roman',serif; font-size:clamp(1.8rem,4vw,2.6rem); margin:0 0 .6rem; color:var(--va-tinta)}
    .acceso-sub{color:var(--va-suave); font-size:1.05rem; margin:0 0 2.6rem}
    .tarjetas{display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:1.8rem; width:100%}
    .tarjeta{position:relative; display:flex; flex-direction:column; align-items:center; gap:.9rem;
        background:var(--va-superficie); border:2px solid var(--va-borde); border-radius:20px;
        padding:2.4rem 1.8rem 2.1rem; text-decoration:none; color:var(--va-tinta);
        box-shadow:0 10px 30px rgba(45,55,72,.08); transition:transform .2s,box-shadow .2s,border-color .2s}
    .tarjeta:hover,.tarjeta:focus-visible{transform:translateY(-6px)}
    .tarjeta.usuario:hover,.tarjeta.usuario:focus-visible{border-color:var(--va-azul); box-shadow:0 16px 36px rgba(90,103,216,.24)}
    .tarjeta.admin:hover,.tarjeta.admin:focus-visible{border-color:var(--va-oro); box-shadow:0 16px 36px rgba(214,158,46,.24)}
    .tarjeta:focus-visible{outline:3px solid rgba(90,103,216,.5); outline-offset:3px}
    .tarjeta .icono{width:86px; height:86px; display:grid; place-items:center; font-size:2.6rem; border-radius:50%;
        background:linear-gradient(145deg,var(--va-lila),var(--va-rosa)); transition:transform .2s}
    .tarjeta.admin .icono{background:linear-gradient(145deg,#fefcbf,#fbd38d)}
    .tarjeta:hover .icono{transform:scale(1.06)}
    .tarjeta h2{font-family:Georgia,'Times New Roman',serif; font-size:1.45rem; margin:.2rem 0 0}
    .tarjeta p{color:var(--va-suave); font-size:.95rem; line-height:1.55; margin:0; max-width:30ch}
    .tarjeta .cta{margin-top:.4rem; font-weight:700; font-size:.9rem; letter-spacing:.4px; text-transform:uppercase;
        padding:.5rem 1.2rem; border-radius:999px; color:#fff; background:var(--va-azul); transition:background .2s}
    .tarjeta.admin .cta{background:var(--va-oro)}
    .tarjeta.usuario:hover .cta{background:var(--va-azul-h)}
    .tarjeta.admin:hover .cta{background:var(--va-oro-h)}
    .btn-volver{margin-top:2.6rem; background:#e2e8f0; color:var(--va-tinta); border:none; cursor:pointer;
        padding:.8rem 2rem; border-radius:999px; font-weight:700; font-size:.98rem; font-family:inherit; transition:background .2s}
    .btn-volver:hover{background:#cbd5e0}
    footer.pie{margin-top:auto; background:var(--va-pie); border-top:1px solid rgba(226,232,240,.9);
        text-align:center; padding:1.6rem 1.2rem 1.8rem; font-family:Georgia,'Times New Roman',serif}
    footer.pie .linea1{margin:0 0 .45rem; font-size:1rem; color:var(--va-tinta)}
    footer.pie .linea2{margin:0; font-size:.92rem; color:var(--va-suave)}
    html{scrollbar-width:thin; scrollbar-color:rgba(90,103,216,.55) rgba(253,238,249,.6)}
    ::-webkit-scrollbar{width:11px}
    ::-webkit-scrollbar-track{background:rgba(253,238,249,.6)}
    ::-webkit-scrollbar-thumb{background:linear-gradient(180deg,var(--va-azul),#9f7aea); border-radius:8px; border:2px solid rgba(253,238,249,.9)}
    ::-webkit-scrollbar-thumb:hover{background:var(--va-azul-h)}
    body.tema-oscuro{background:linear-gradient(160deg,#1a202c,#2d3748); color:#f7fafc}
    body.tema-oscuro .hero-texto h1,body.tema-oscuro .acceso-titulo,body.tema-oscuro .tarjeta h2{color:#f7fafc}
    body.tema-oscuro .hero-texto p,body.tema-oscuro .acceso-sub,body.tema-oscuro .tarjeta p{color:#a0aec0}
    body.tema-oscuro .tarjeta{background:#2d3748; border-color:#4a5568}
    body.tema-oscuro .tarjeta .icono{background:linear-gradient(145deg,#4a5568,#2d3748)}
    body.tema-oscuro .btn-comenzar{background:#2d3748; color:#f7fafc}
    body.tema-oscuro .btn-comenzar:hover{color:#90cdf4}
    body.tema-oscuro .btn-volver{background:#4a5568; color:#f7fafc}
    body.tema-oscuro .enlace-mas{color:#b794f4}
    body.tema-oscuro .step-circle{background:#4a5568; color:#a0aec0}
    body.tema-oscuro .step-circle.active{background:var(--va-azul); color:#fff}
    body.tema-oscuro .step-circle.completed{background:#48bb78; color:#fff}
    body.tema-oscuro .step-line{background:#4a5568}
    body.tema-oscuro .step-line.completed{background:#48bb78}
    body.tema-oscuro footer.pie{background:#1a202c; border-top-color:#4a5568}
    body.tema-oscuro footer.pie .linea1{color:#f7fafc}
    body.tema-oscuro footer.pie .linea2{color:#a0aec0}
    body.tema-oscuro ::-webkit-scrollbar-track{background:#1a202c}
    body.tema-oscuro ::-webkit-scrollbar-thumb{border-color:#1a202c}
    @media (max-width:820px){
        .hero{grid-template-columns:1fr; text-align:center; min-height:auto; gap:1.5rem}
        .hero-visual img{max-height:320px}
        .hero-acciones{justify-content:center}
        .wizard-steps{gap:.7rem}
        .step-line{width:44px}
        .step-label{font-size:.85rem}
        .tarjetas{gap:1.2rem}
    }
    @media (prefers-reduced-motion:reduce){
        *,*::before,*::after{animation:none!important; transition:none!important}
        html{scroll-behavior:auto}
    }
</style>
</head>
<body class="pagina-acceso <?= $clase_tema ?>">
    <div class="fondo-vivo" aria-hidden="true">
        <div class="blob b1"></div><div class="blob b2"></div><div class="blob b3"></div>
    </div>
    <main class="contenido">
        <div class="wizard-steps">
            <div class="step-indicator">
                <div class="step-circle active" id="circle1">1</div>
                <span class="step-label active" id="label1">Bienvenida</span>
            </div>
            <div class="step-line" id="line1"></div>
            <div class="step-indicator">
                <div class="step-circle" id="circle2">2</div>
                <span class="step-label" id="label2">Tipo de acceso</span>
            </div>
        </div>
        <section class="paso active" id="paso1">
            <div class="hero">
                <div class="hero-visual">
                    <?php if ($chica !== ''): ?>
                        <img src="<?= htmlspecialchars($chica) ?>" alt="Niña de Villa Aloysius saludando">
                    <?php endif; ?>
                </div>
                <div class="hero-texto">
                    <h1>¡Bienvenid@ a Villa Aloysius!</h1>
                    <p>Estamos felices de recibirte.</p>
                    <p>¿Estás lista para comenzar?</p>
                    <div class="hero-acciones">
                        <button type="button" class="btn-comenzar" onclick="irPaso2()">Comenzar</button>
                        <a class="enlace-mas" href="informacion.php">ℹ️ Más Información</a>
                    </div>
                </div>
            </div>
        </section>
        <section class="paso" id="paso2">
            <div class="acceso">
                <h2 class="acceso-titulo">¿Cómo deseas ingresar? 🤔</h2>
                <p class="acceso-sub">Selecciona tu tipo de acceso para continuar</p>
                <div class="tarjetas">
                    <a class="tarjeta usuario" href="auth/login.php">
                        <span class="icono" aria-hidden="true">👤</span>
                        <h2>Usuario</h2>
                        <p>Para visitantes, egresados y benefactores que desean hacer una reservación.</p>
                        <span class="cta">Ingresar →</span>
                    </a>
                    <a class="tarjeta admin" href="auth/loginAdmin.php">
                        <span class="icono" aria-hidden="true">🔐</span>
                        <h2>Administrador</h2>
                        <p>Para el personal autorizado que gestiona el sistema de la villa.</p>
                        <span class="cta">Ingresar →</span>
                    </a>
                </div>
                <button type="button" class="btn-volver" onclick="volverPaso1()">← Volver a la bienvenida</button>
            </div>
        </section>
    </main>
    <footer class="pie">
        <p class="linea1">© <?= date('Y') ?> Villa Aloysius</p>
        <p class="linea2">Sistema de gestión de reservaciones</p>
    </footer>
    <script>
        function irPaso2(){
            document.getElementById('paso1').classList.remove('active');
            document.getElementById('paso2').classList.add('active');
            document.getElementById('circle1').classList.remove('active');
            document.getElementById('circle1').classList.add('completed');
            document.getElementById('circle1').innerHTML='✓';
            document.getElementById('label1').classList.remove('active');
            document.getElementById('line1').classList.add('completed');
            document.getElementById('circle2').classList.add('active');
            document.getElementById('label2').classList.add('active');
            window.scrollTo({top:0,behavior:'smooth'});
        }
        function volverPaso1(){
            document.getElementById('paso2').classList.remove('active');
            document.getElementById('paso1').classList.add('active');
            document.getElementById('circle1').classList.add('active');
            document.getElementById('circle1').classList.remove('completed');
            document.getElementById('circle1').innerHTML='1';
            document.getElementById('label1').classList.add('active');
            document.getElementById('line1').classList.remove('completed');
            document.getElementById('circle2').classList.remove('active');
            document.getElementById('label2').classList.remove('active');
            window.scrollTo({top:0,behavior:'smooth'});
        }
    </script>
    <script src="assets/js/sonidos.js"></script>
</body>
</html>