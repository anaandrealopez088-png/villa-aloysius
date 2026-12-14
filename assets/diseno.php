<?php
// assets/diseno.php  ·  VERSIÓN RÁPIDA (sin blur animado, sin backdrop-filter, sin capas repintadas)
?>
<style>
:root{
    --azul-boton:#5a67d8; --azul-boton-hover:#4c51bf; --azul-oscuro:#2d3748;
    --va-rosa:#fdeef9; --va-lila:#eef0ff; --va-cielo:#eaf4ff;
    --va-tinta:#2d3748; --va-suave:#718096; --va-borde:#e2e8f0;
    --va-oro:#d69e2e; --va-superficie:#ffffff; --va-pie:#fdf2f8;
    --va-serif:Georgia,'Times New Roman',serif;
    --va-sans:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
/* Fondo estático: se pinta UNA vez, no se repinta al hacer scroll */
body{
    margin:0; min-height:100vh; overflow-x:hidden;
    font-family:var(--va-sans) !important; color:var(--va-tinta);
    background:
        url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='120' height='120'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='2'/%3E%3C/filter%3E%3Crect width='120' height='120' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E"),
        linear-gradient(160deg,var(--va-rosa) 0%,var(--va-lila) 55%,var(--va-cielo) 100%) !important;
}
/* Blobs suaves SIN filter:blur y SIN animación: coste cero por frame */
body:not(.pagina-acceso)::before{
    content:""; position:fixed; inset:0; z-index:-1; pointer-events:none;
    background:
        radial-gradient(420px 420px at 8% 6%, rgba(249,168,212,.45), transparent 70%),
        radial-gradient(380px 380px at 92% 24%, rgba(165,180,252,.4), transparent 70%),
        radial-gradient(340px 340px at 38% 96%, rgba(147,197,253,.4), transparent 70%);
}
h1,h2,h3,.navbar-brand{font-family:var(--va-serif) !important; letter-spacing:.2px}
h1,h2,h3{color:var(--va-tinta)}
::selection{background:rgba(90,103,216,.25)}
:focus-visible{outline:3px solid rgba(90,103,216,.5); outline-offset:2px; border-radius:6px}
html{scrollbar-width:thin; scrollbar-color:rgba(90,103,216,.55) rgba(253,238,249,.6)}
::-webkit-scrollbar{width:11px}
::-webkit-scrollbar-track{background:rgba(253,238,249,.6)}
::-webkit-scrollbar-thumb{background:linear-gradient(180deg,var(--azul-boton),#9f7aea); border-radius:8px; border:2px solid rgba(253,238,249,.9)}
::-webkit-scrollbar-thumb:hover{background:var(--azul-boton-hover)}
/* Navbar sin backdrop-filter (era lo que más costaba al hacer scroll) */
.navbar{
    position:sticky; top:0; z-index:100; display:flex; align-items:center; justify-content:space-between; gap:1rem;
    padding:.85rem 1.6rem; background:rgba(255,255,255,.96) !important;
    border-bottom:1px solid rgba(226,232,240,.9); box-shadow:0 2px 10px rgba(45,55,72,.05);
}
.navbar-brand{display:flex; align-items:center; gap:.5rem; font-weight:700; font-size:1.15rem; color:var(--va-tinta); text-decoration:none}
.navbar-user{display:flex; align-items:center; gap:1rem}
.user-name{color:var(--va-suave); font-weight:600; font-size:.95rem}
.btn-logout{background:#f56565 !important; color:#fff !important; text-decoration:none; font-weight:700; font-size:.9rem; padding:.55rem 1.3rem !important; border-radius:999px !important; transition:background .2s; border:none; cursor:pointer}
.btn-logout:hover{background:#e53e3e !important}
.badge-admin{background:var(--azul-boton); color:#fff; font-size:.7rem; font-weight:700; padding:.2rem .6rem; border-radius:999px; letter-spacing:.5px}
.dashboard-container{max-width:1200px; margin:0 auto; padding:2rem 1.4rem 3rem}
/* Entradas de una sola vez (no infinitas) */
@keyframes va-aparecer{from{opacity:0; transform:translateY(16px)}to{opacity:1; transform:translateY(0)}}
.form-card,.table-container,.stat-card,.config-section,.login-container,.registro-container,
.comprobante-container,.tabs-container,.espacio-card,.menu-card,.tarjeta,.welcome-section{animation:va-aparecer .45s ease both}
.stats-grid .stat-card:nth-child(2),.espacios-grid .espacio-card:nth-child(2),.menus-grid .menu-card:nth-child(2){animation-delay:.08s}
.stats-grid .stat-card:nth-child(3),.espacios-grid .espacio-card:nth-child(3),.menus-grid .menu-card:nth-child(3){animation-delay:.16s}
/* Hover solo con transform/opacity (compositado, sin repintado) */
.action-btn,.btn-guardar,.btn-primary,.btn-registro,.btn-next,.btn-submit{transition:transform .2s,box-shadow .2s,background .2s}
.action-btn:hover,.btn-guardar:hover,.btn-primary:hover,.btn-registro:hover,.btn-next:hover,.btn-submit:hover{transform:translateY(-3px); box-shadow:0 10px 24px rgba(90,103,216,.22)}
input,select,textarea{transition:border-color .2s}
input:focus,select:focus,textarea:focus{border-color:var(--azul-boton) !important; box-shadow:0 0 0 3px rgba(90,103,216,.12) !important; outline:none}
body.tema-oscuro{background:linear-gradient(160deg,#1a202c 0%,#232c3d 55%,#2d3748 100%) !important; color:#f7fafc}
body.tema-oscuro:not(.pagina-acceso)::before{opacity:.3}
body.tema-oscuro h1,body.tema-oscuro h2,body.tema-oscuro h3,body.tema-oscuro .navbar-brand{color:#f7fafc}
body.tema-oscuro .navbar{background:rgba(26,32,44,.97) !important; border-bottom-color:#4a5568}
body.tema-oscuro .user-name{color:#a0aec0}
body.tema-oscuro ::-webkit-scrollbar-track{background:#1a202c}
body.tema-oscuro ::-webkit-scrollbar-thumb{border-color:#1a202c}
body.tema-oscuro ::selection{background:rgba(144,205,244,.3)}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation:none !important; transition:none !important} html{scroll-behavior:auto}}
@media (max-width:768px){.navbar{padding:.7rem 1rem}.dashboard-container{padding:1.4rem 1rem 2.4rem}}
</style>