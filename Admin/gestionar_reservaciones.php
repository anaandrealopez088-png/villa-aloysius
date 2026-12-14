<?php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'admin') { header("Location: ../auth/loginAdmin.php"); exit; }
require_once '../config/conexion.php';
require_once '../config/aplicar_tema.php';
require_once 'includes/paginador.php';

// ===== AJAX INFO (AL INICIO) =====
if (isset($_GET['ajax_info']) && isset($_GET['id'])) {
    header('Content-Type: application/json');
    try {
        $id = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT g.*, CONCAT(u.nombre,' ',COALESCE(u.apellido_paterno,''),' ',COALESCE(u.apellido_materno,'')) AS nombre_completo, u.correo, u.telefono, u.nacionalidad FROM grupos_reservacion g JOIN usuarios u ON g.usuario_id=u.id WHERE g.id=:id");
        $stmt->execute(['id'=>$id]); $grupo = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$grupo) { echo json_encode(['error'=>'No encontrada']); exit; }
        $e = $pdo->prepare("SELECT r.*, e.nombre, e.tipo FROM reservaciones r JOIN espacios e ON r.espacio_id=e.id WHERE r.grupo_id=:id"); $e->execute(['id'=>$id]); $espacios = $e->fetchAll(PDO::FETCH_ASSOC);
        $m = $pdo->prepare("SELECT m.nombre, m.precio, rm.cantidad FROM reservacion_menus rm JOIN menus m ON rm.menu_id=m.id WHERE rm.grupo_id=:id"); $m->execute(['id'=>$id]); $menus = $m->fetchAll(PDO::FETCH_ASSOC);
        $tipos = ['egresado'=>'Egresado','visitante'=>'Visitante','benefactor'=>'Benefactor','interno'=>'Interno'];
        echo json_encode([
            'id'=>$grupo['id'],'folio'=>$grupo['folio'],'estado'=>$grupo['estado'],
            'nombre_completo'=>trim($grupo['nombre_completo']),'correo'=>$grupo['correo'],'telefono'=>$grupo['telefono'],
            'nacionalidad'=>$grupo['nacionalidad']??'No especificada','tipo_visitante'=>$tipos[$grupo['tipo_visitante']]??ucfirst($grupo['tipo_visitante']),
            'cantidad_personas'=>$grupo['cantidad_personas'],
            'fecha'=>$grupo['fecha']?date('d/m/Y',strtotime($grupo['fecha'])):'No especificada',
            'fecha_opcion_2'=>!empty($grupo['fecha_opcion_2'])?date('d/m/Y',strtotime($grupo['fecha_opcion_2'])):null,
            'fecha_opcion_3'=>!empty($grupo['fecha_opcion_3'])?date('d/m/Y',strtotime($grupo['fecha_opcion_3'])):null,
            'fecha_confirmada'=>!empty($grupo['fecha_confirmada'])?date('d/m/Y',strtotime($grupo['fecha_confirmada'])):null,
            'creado_en'=>date('d/m/Y H:i',strtotime($grupo['creado_en'])),
            'notas'=>$grupo['notas'],'motivo_rechazo'=>$grupo['motivo_rechazo']??null,
            'aprobado_por'=>$grupo['aprobado_por'],'fecha_aprobacion'=>!empty($grupo['fecha_aprobacion'])?date('d/m/Y H:i',strtotime($grupo['fecha_aprobacion'])):null,
            'espacios'=>$espacios,'menus'=>$menus
        ]); exit;
    } catch (Exception $ex) { echo json_encode(['error'=>$ex->getMessage()]); exit; }
}

$mensaje=''; $tipo_msg=''; $admin_id=$_SESSION['usuario_id']; $admin_nombre=$_SESSION['usuario_nombre'];

// ===== ACCIONES =====
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $res_id=(int)($_POST['reservacion_id']??0); $accion=$_POST['accion']??'';
    if ($res_id>0 && in_array($accion,['aprobar','rechazar','cancelar','eliminar_real'])) {
        try {
            $pdo->beginTransaction();
            if ($accion==='aprobar') {
                $fc=$_POST['fecha_confirmada']??null;
                $pdo->prepare("UPDATE grupos_reservacion SET estado='aprobada', aprobado_por=:a, fecha_aprobacion=NOW(), fecha_confirmada=:fc WHERE id=:id AND estado='pendiente'")->execute(['a'=>$admin_id,'fc'=>$fc,'id'=>$res_id]);
                $mensaje="✅ Aprobada. Fecha confirmada: ".($fc?date('d/m/Y',strtotime($fc)):'—');
            } elseif ($accion==='rechazar') {
                $pdo->prepare("UPDATE grupos_reservacion SET estado='rechazada', motivo_rechazo=:m, aprobado_por=:a, fecha_aprobacion=NOW(), fecha_confirmada=NULL WHERE id=:id AND estado='pendiente'")->execute(['m'=>trim($_POST['motivo']??''),'a'=>$admin_id,'id'=>$res_id]);
                $mensaje="❌ Rechazada. Ninguna fecha aceptada.";
            } elseif ($accion==='cancelar') {
                $pdo->prepare("UPDATE grupos_reservacion SET estado='cancelada' WHERE id=:id")->execute(['id'=>$res_id]); $mensaje="🚫 Cancelada.";
            } elseif ($accion==='eliminar_real') {
                $pdo->prepare("DELETE FROM reservacion_menus WHERE grupo_id=:id")->execute(['id'=>$res_id]);
                $pdo->prepare("DELETE FROM reservaciones WHERE grupo_id=:id")->execute(['id'=>$res_id]);
                $pdo->prepare("DELETE FROM grupos_reservacion WHERE id=:id")->execute(['id'=>$res_id]);
                $mensaje="🗑️ Eliminada definitivamente.";
            }
            $pdo->commit(); $tipo_msg='exito';
        } catch (PDOException $ex) { $pdo->rollBack(); $mensaje="❌ ".$ex->getMessage(); $tipo_msg='error'; }
    }
}

// ===== FILTROS + PAGINACIÓN =====
$pestaña=$_GET['tab']??'todas'; $filtro_busqueda=trim($_GET['buscar']??'');
if (!in_array($pestaña,['todas','pendiente','aprobada','rechazada','cancelada'])) $pestaña='todas';
$por_pagina=10; $pagina_actual=max(1,(int)($_GET['pagina']??1));

try {
    $where=" WHERE 1=1"; $bind=[];
    if ($pestaña!=='todas') { $where.=" AND g.estado=:estado"; $bind['estado']=$pestaña; }
    if ($filtro_busqueda!=='') { $where.=" AND (g.folio LIKE :b OR u.nombre LIKE :b2 OR CONCAT(u.apellido_paterno,' ',u.apellido_materno) LIKE :b3)"; $bind['b']=$bind['b2']=$bind['b3']='%'.$filtro_busqueda.'%'; }
    $c=$pdo->prepare("SELECT COUNT(*) FROM grupos_reservacion g JOIN usuarios u ON g.usuario_id=u.id".$where); $c->execute($bind);
    $total_registros=(int)$c->fetchColumn(); $total_paginas=max(1,ceil($total_registros/$por_pagina));
    if ($pagina_actual>$total_paginas) $pagina_actual=$total_paginas; $offset=($pagina_actual-1)*$por_pagina;
    $s=$pdo->prepare("SELECT g.*, u.nombre AS usuario_nombre, u.apellido_paterno, u.apellido_materno, u.correo AS usuario_correo FROM grupos_reservacion g JOIN usuarios u ON g.usuario_id=u.id".$where." ORDER BY g.id DESC LIMIT $por_pagina OFFSET $offset"); $s->execute($bind);
    $reservaciones=$s->fetchAll();
    $cont=$pdo->query("SELECT estado, COUNT(*) t FROM grupos_reservacion GROUP BY estado");
    $contadores=['pendiente'=>0,'aprobada'=>0,'rechazada'=>0,'cancelada'=>0];
    while ($r=$cont->fetch()) $contadores[$r['estado']]=(int)$r['t'];
    $contadores['todas']=array_sum($contadores);
} catch (PDOException $ex) { $reservaciones=[]; $contadores=['todas'=>0,'pendiente'=>0,'aprobada'=>0,'rechazada'=>0,'cancelada'=>0]; $total_paginas=1; }
?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gestionar Reservaciones - Villa Aloysius</title><link rel="stylesheet" href="../assets/estilos.css">
<style>
.page-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;flex-wrap:wrap;gap:1rem}.page-header h1{color:var(--azul-oscuro);font-size:2rem;margin:0}.page-header p{color:#718096;margin-top:.3rem}
.search-container{display:flex;gap:.5rem;max-width:450px;flex:1}.search-input{flex:1;padding:.9rem 1rem;border:2px solid #e2e8f0;border-radius:10px}.search-btn{background:var(--azul-boton);color:#fff;padding:.9rem 1.5rem;border:none;border-radius:10px;font-weight:bold;cursor:pointer}.clear-search{background:#e2e8f0;color:#2d3748;padding:.9rem 1rem;border-radius:10px;text-decoration:none;display:inline-flex;align-items:center}
.tabs-container{display:flex;gap:.5rem;margin-bottom:2rem;flex-wrap:wrap;background:#fff;padding:.5rem;border-radius:15px;box-shadow:0 2px 10px rgba(0,0,0,.05)}.tab-btn{flex:1;min-width:140px;padding:1rem;border:none;border-radius:10px;background:transparent;color:#718096;font-weight:bold;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.5rem;text-decoration:none}.tab-btn.active{background:var(--azul-boton);color:#fff}.tab-badge{background:rgba(255,255,255,.3);padding:.2rem .6rem;border-radius:12px;font-size:.8rem}.tab-btn:not(.active) .tab-badge{background:#e2e8f0;color:#718096}
.table-container{background:#fff;border-radius:15px;box-shadow:0 4px 15px rgba(0,0,0,.05);overflow:hidden;margin-bottom:1rem}.table-responsive{overflow-x:auto}table{width:100%;border-collapse:collapse}thead{background:#f7fafc}th{padding:1rem;text-align:left;font-weight:bold;color:var(--azul-oscuro);border-bottom:2px solid #e2e8f0;font-size:.85rem;text-transform:uppercase}td{padding:1rem;border-bottom:1px solid #e2e8f0;color:#2d3748;vertical-align:middle}
.badge{display:inline-block;padding:.4rem .8rem;border-radius:20px;font-size:.85rem;font-weight:bold;text-transform:capitalize}.badge-pendiente{background:#fefcbf;color:#b7791f}.badge-aprobada{background:#c6f6d5;color:#276749}.badge-rechazada,.badge-cancelada{background:#fed7d7;color:#9b2c2c}
.acciones-cell{display:flex;gap:.4rem;flex-wrap:wrap}.btn-accion{padding:.5rem .8rem;border:none;border-radius:6px;font-size:.8rem;font-weight:bold;cursor:pointer;text-decoration:none;display:inline-block}.btn-aprobar{background:#48bb78;color:#fff}.btn-rechazar{background:#f56565;color:#fff}.btn-ver{background:var(--azul-boton);color:#fff}.btn-info{background:#4299e1;color:#fff}.btn-eliminar-real{background:#e53e3e;color:#fff}
.admin-info{font-size:.8rem;color:#718096;margin-top:.3rem}.fecha-confirmada-info{font-size:.75rem;color:#276749;margin-top:.3rem;font-weight:bold}
.alert-exito{background:#c6f6d5;border-left:4px solid #48bb78;color:#276749;padding:1rem;border-radius:8px;margin-bottom:1.5rem}.alert-error{background:#fed7d7;border-left:4px solid #e53e3e;color:#9b2c2c;padding:1rem;border-radius:8px;margin-bottom:1.5rem}
.results-info{background:#f7fafc;padding:.8rem 1rem;border-radius:8px;margin-bottom:1rem;color:#4a5568}.no-results{text-align:center;padding:3rem;color:#718096}
.modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.5);z-index:1000;justify-content:center;align-items:center}.modal-overlay.active{display:flex}.modal-content{background:#fff;padding:2rem;border-radius:15px;max-width:600px;width:90%;max-height:85vh;overflow-y:auto;position:relative}.modal-content h3{color:var(--azul-oscuro);margin-bottom:1rem}.modal-content textarea{width:100%;padding:.8rem;border:2px solid #e2e8f0;border-radius:10px;margin-bottom:1rem}.modal-buttons{display:flex;gap:1rem;justify-content:flex-end}.modal-buttons button{padding:.8rem 1.5rem;border:none;border-radius:8px;font-weight:bold;cursor:pointer}.btn-confirmar-aprobar{background:#48bb78;color:#fff}.btn-confirmar-rechazo{background:#f56565;color:#fff}.btn-cancelar-modal{background:#e2e8f0;color:#2d3748}.modal-close-btn{position:absolute;top:10px;right:15px;background:none;border:none;font-size:1.5rem;cursor:pointer;color:#718096}
.fecha-opcion{display:flex;align-items:center;gap:.8rem;padding:.9rem 1rem;border:2px solid #e2e8f0;border-radius:10px;margin-bottom:.6rem;cursor:pointer;background:#f7fafc}.fecha-opcion:hover{border-color:var(--azul-boton);background:#ebf4ff}.fecha-opcion input{width:18px;height:18px;accent-color:var(--azul-boton)}.fecha-opcion .fecha-label{font-weight:bold;color:#4a5568;font-size:.9rem}.fecha-opcion .fecha-valor{color:var(--azul-boton);font-weight:bold}.fecha-opcion.principal{border-color:#48bb78;background:#f0fff4}.aviso-aprobacion{background:#ebf8ff;border-left:4px solid #3182ce;color:#2c5282;padding:.8rem;border-radius:8px;margin-bottom:1rem;font-size:.9rem}
.info-modal-section{margin-bottom:1.2rem;padding-bottom:1rem;border-bottom:1px solid #e2e8f0}.info-modal-section h4{color:var(--azul-boton);font-size:1rem;margin-bottom:.6rem}.info-modal-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:.6rem}.info-modal-item{background:#f7fafc;padding:.6rem;border-radius:8px;border-left:3px solid var(--azul-boton)}.info-modal-item label{display:block;font-size:.75rem;color:#718096;text-transform:uppercase;font-weight:bold;margin-bottom:.2rem}.info-modal-item span{display:block;font-size:.9rem;color:#2d3748;font-weight:600}.info-modal-item.destacado{background:#c6f6d5;border-left-color:#48bb78}.info-modal-item.destacado span{color:#276749}.info-modal-list{list-style:none;padding:0;margin:0}.info-modal-list li{padding:.5rem;background:#f7fafc;border-radius:6px;margin-bottom:.4rem;font-size:.9rem}.info-modal-notas{background:#fefcbf;padding:.8rem;border-radius:8px;border-left:3px solid #d69e2e;color:#744210;font-size:.9rem}.folio-modal{display:inline-block;background:var(--azul-boton);color:#fff;padding:.3rem 1rem;border-radius:15px;font-weight:bold;font-size:.9rem;margin-bottom:1rem}
.paginador-container{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;padding:1.2rem;background:#fff;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:2rem}.paginador-info{color:#718096}.paginador-botones{display:flex;gap:.4rem;flex-wrap:wrap;align-items:center}.pag-btn{padding:.5rem .9rem;border:2px solid #e2e8f0;border-radius:8px;background:#fff;color:#4a5568;font-weight:bold;font-size:.9rem;text-decoration:none;cursor:pointer}.pag-btn:hover{border-color:var(--azul-boton);color:var(--azul-boton)}.pag-activa{background:var(--azul-boton);color:#fff;border-color:var(--azul-boton)}.pag-disabled{opacity:.4;cursor:not-allowed}.pag-puntos{color:#a0aec0;padding:0 .3rem}
body.tema-oscuro .table-container,body.tema-oscuro .tabs-container,body.tema-oscuro .modal-content,body.tema-oscuro .paginador-container{background:#2d3748}body.tema-oscuro th{color:#f7fafc;border-bottom-color:#4a5568}body.tema-oscuro td{color:#e2e8f0;border-bottom-color:#4a5568}body.tema-oscuro .modal-content h3{color:#f7fafc}body.tema-oscuro .fecha-opcion,body.tema-oscuro .info-modal-item,body.tema-oscuro .info-modal-list li,body.tema-oscuro .pag-btn{background:#1a202c;border-color:#4a5568;color:#e2e8f0}body.tema-oscuro .pag-activa{background:var(--azul-boton);color:#fff}body.tema-oscuro .btn-cancelar-modal{background:#4a5568;color:#f7fafc}
@media(max-width:768px){.acciones-cell{flex-direction:column}.info-modal-grid{grid-template-columns:1fr}}
    
</style>
<?php require_once '../assets/diseno.php'; ?>
</head>
<body class="dashboard-body <?= $clase_tema ?>">
<nav class="navbar"><a href="dashboard.php" class="navbar-brand">🏡 Villa Aloysius <span class="badge-admin">ADMIN</span></a><div class="navbar-user"><span class="user-name"><?= htmlspecialchars($admin_nombre) ?> 👋</span><a href="../auth/logout.php" class="btn-logout">Cerrar Sesión</a></div></nav>
<div class="dashboard-container">
<div class="page-header"><div><h1>📋 Gestionar Reservaciones</h1><p>Administra todas las solicitudes</p></div>
<form method="GET" class="search-container"><input type="hidden" name="tab" value="<?= htmlspecialchars($pestaña) ?>"><input type="text" name="buscar" class="search-input" placeholder="🔍 Folio o nombre..." value="<?= htmlspecialchars($filtro_busqueda) ?>"><button class="search-btn">Buscar</button><?php if($filtro_busqueda!==''): ?><a href="gestionar_reservaciones.php?tab=<?= $pestaña ?>" class="clear-search">✕</a><?php endif; ?></form></div>
<?php if($mensaje): ?><div class="alert-<?= $tipo_msg ?>"><?= $mensaje ?></div><?php endif; ?>
<div class="tabs-container">
<?php foreach(['todas'=>'📂 Todas','pendiente'=>'⏳ Pendientes','aprobada'=>'✅ Aprobadas','rechazada'=>'❌ Rechazadas','cancelada'=>'🚫 Canceladas'] as $k=>$lbl): ?>
<a href="gestionar_reservaciones.php?tab=<?= $k ?>&buscar=<?= urlencode($filtro_busqueda) ?>" class="tab-btn <?= $pestaña===$k?'active':'' ?>"><?= $lbl ?> <span class="tab-badge"><?= $contadores[$k] ?></span></a>
<?php endforeach; ?></div>
<?php if($filtro_busqueda!==''): ?><div class="results-info">🔍 "<?= htmlspecialchars($filtro_busqueda) ?>" — <?= $total_registros ?> resultado(s)</div><?php endif; ?>
<?php if(empty($reservaciones)): ?><div class="table-container"><div class="no-results"><div style="font-size:3rem">📭</div><p><strong>No hay reservaciones</strong></p></div></div>
<?php else: ?><div class="table-container"><div class="table-responsive"><table><thead><tr><th>Folio</th><th>Solicitante</th><th>Fecha</th><th>Personas</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
<?php foreach($reservaciones as $r): $nc=trim(($r['apellido_paterno']??'').' '.($r['apellido_materno']??'').' '.($r['usuario_nombre']??'')); ?>
<tr><td><strong style="color:var(--azul-boton)"><?= htmlspecialchars($r['folio']) ?></strong></td>
<td><div><strong><?= htmlspecialchars($nc) ?></strong></div><div class="admin-info"><?= htmlspecialchars($r['usuario_correo']??'') ?></div></td>
<td><?= $r['fecha']?date('d/m/Y',strtotime($r['fecha'])):'—' ?></td><td><?= $r['cantidad_personas'] ?></td>
<td><span class="badge badge-<?= $r['estado'] ?>"><?= ucfirst($r['estado']) ?></span><?php if($r['estado']==='aprobada'&&!empty($r['fecha_confirmada'])): ?><div class="fecha-confirmada-info">📅 Confirmada: <?= date('d/m/Y',strtotime($r['fecha_confirmada'])) ?></div><?php endif; ?></td>
<td><div class="acciones-cell">
<button class="btn-accion btn-info" onclick="abrirModalInfo(<?= $r['id'] ?>)">ℹ️ Info</button>
<?php if($r['estado']==='pendiente'): ?>
<button class="btn-accion btn-aprobar" onclick="abrirModalAprobar(<?= $r['id'] ?>,'<?= $r['fecha'] ?>','<?= $r['fecha_opcion_2']??'' ?>','<?= $r['fecha_opcion_3']??'' ?>')">✅ Aprobar</button>
<button class="btn-accion btn-rechazar" onclick="abrirModalRechazo(<?= $r['id'] ?>)">❌ Rechazar</button>
<?php elseif($r['estado']==='aprobada'): ?><a href="comprobante.php?id=<?= $r['id'] ?>" target="_blank" class="btn-accion btn-ver">📄 Comprobante</a><?php endif; ?>
<?php if($r['estado']!=='pendiente'): ?><form method="POST" style="display:inline" onsubmit="return confirm('⚠️ ¿ELIMINAR DEFINITIVAMENTE?')"><input type="hidden" name="reservacion_id" value="<?= $r['id'] ?>"><input type="hidden" name="accion" value="eliminar_real"><button class="btn-accion btn-eliminar-real">🗑️ Eliminar</button></form><?php endif; ?>
</div></td></tr>
<?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<?= renderPaginador($pagina_actual,$total_paginas,'gestionar_reservaciones.php',['tab'=>$pestaña,'buscar'=>$filtro_busqueda]) ?>
</div>

<div class="modal-overlay" id="modalAprobar"><div class="modal-content"><h3>✅ Aprobar Reservación</h3><p class="aviso-aprobacion">📅 Selecciona la fecha que confirmas:</p>
<form method="POST"><input type="hidden" name="accion" value="aprobar"><input type="hidden" name="reservacion_id" id="aprobacion_id"><div id="fechas_opciones"></div>
<div class="modal-buttons"><button type="button" class="btn-cancelar-modal" onclick="cerrarModalAprobar()">Cancelar</button><button class="btn-confirmar-aprobar">✅ Confirmar</button></div></form></div></div>
<div class="modal-overlay" id="modalRechazo"><div class="modal-content"><h3>❌ Rechazar</h3><p style="color:#718096;margin-bottom:1rem">Motivo (ninguna fecha será aceptada):</p>
<form method="POST"><input type="hidden" name="accion" value="rechazar"><input type="hidden" name="reservacion_id" id="rechazo_id"><textarea name="motivo" rows="4" placeholder="Ej. Sin disponibilidad..."></textarea>
<div class="modal-buttons"><button type="button" class="btn-cancelar-modal" onclick="cerrarModalRechazo()">Cancelar</button><button class="btn-confirmar-rechazo">Confirmar Rechazo</button></div></form></div></div>
<div class="modal-overlay" id="modalInfo"><div class="modal-content"><button class="modal-close-btn" onclick="cerrarModalInfo()">✕</button><div id="modalInfoBody">Cargando...</div></div></div>

<script>
function abrirModalAprobar(id,f1,f2,f3){document.getElementById('aprobacion_id').value=id;const c=document.getElementById('fechas_opciones');c.innerHTML='';let first=true;
[{v:f1,l:'📅 Fecha 1 (Principal)'},{v:f2,l:'📅 Fecha 2 (Alt.)'},{v:f3,l:'📅 Fecha 3 (Alt.)'}].forEach(f=>{if(f.v){const p=f.v.split('-');const d=document.createElement('label');d.className='fecha-opcion'+(first?' principal':'');d.innerHTML='<input type="radio" name="fecha_confirmada" value="'+f.v+'" '+(first?'checked':'')+' required><span class="fecha-label">'+f.l+':</span><span class="fecha-valor">'+p[2]+'/'+p[1]+'/'+p[0]+'</span>';c.appendChild(d);first=false;}});
document.getElementById('modalAprobar').classList.add('active');}
function cerrarModalAprobar(){document.getElementById('modalAprobar').classList.remove('active');}
document.getElementById('modalAprobar').addEventListener('click',e=>{if(e.target===e.currentTarget)cerrarModalAprobar();});
function abrirModalRechazo(id){document.getElementById('rechazo_id').value=id;document.getElementById('modalRechazo').classList.add('active');}
function cerrarModalRechazo(){document.getElementById('modalRechazo').classList.remove('active');}
document.getElementById('modalRechazo').addEventListener('click',e=>{if(e.target===e.currentTarget)cerrarModalRechazo();});
function abrirModalInfo(id){const m=document.getElementById('modalInfo'),b=document.getElementById('modalInfoBody');m.classList.add('active');b.innerHTML='<p style="text-align:center;color:#718096">⏳ Cargando...</p>';
fetch('gestionar_reservaciones.php?ajax_info=1&id='+id).then(r=>r.json()).then(d=>{if(d.error){b.innerHTML='<p style="color:#e53e3e">❌ '+d.error+'</p>';return;}
let h='<div class="folio-modal">📋 '+d.folio+'</div><span class="badge badge-'+d.estado+'" style="display:inline-block;margin-bottom:1rem">'+d.estado.toUpperCase()+'</span>';
h+='<div class="info-modal-section"><h4>👤 Solicitante</h4><div class="info-modal-grid"><div class="info-modal-item"><label>Nombre</label><span>'+d.nombre_completo+'</span></div><div class="info-modal-item"><label>Correo</label><span>'+d.correo+'</span></div><div class="info-modal-item"><label>Teléfono</label><span>'+d.telefono+'</span></div><div class="info-modal-item"><label>Nacionalidad</label><span>'+d.nacionalidad+'</span></div><div class="info-modal-item"><label>Tipo</label><span>'+d.tipo_visitante+'</span></div><div class="info-modal-item"><label>Personas</label><span>'+d.cantidad_personas+'</span></div></div></div>';
h+='<div class="info-modal-section"><h4>📅 Fechas</h4><div class="info-modal-grid"><div class="info-modal-item"><label>Fecha 1</label><span>'+d.fecha+'</span></div><div class="info-modal-item"><label>Fecha 2</label><span>'+(d.fecha_opcion_2||'No propuesta')+'</span></div><div class="info-modal-item"><label>Fecha 3</label><span>'+(d.fecha_opcion_3||'No propuesta')+'</span></div>'+(d.fecha_confirmada?'<div class="info-modal-item destacado"><label>✅ CONFIRMADA</label><span>'+d.fecha_confirmada+'</span></div>':'')+'</div></div>';
if(d.espacios&&d.espacios.length){h+='<div class="info-modal-section"><h4>🏠 Espacios</h4><ul class="info-modal-list">'+d.espacios.map(e=>'<li><strong>'+e.nombre+'</strong> ('+e.tipo+') 🕐 '+e.hora+' ⏱️ '+e.duracion+' '+e.unidad_duracion+'</li>').join('')+'</ul></div>';}
if(d.menus&&d.menus.length){let t=0;h+='<div class="info-modal-section"><h4>🍽️ Menús</h4><ul class="info-modal-list">'+d.menus.map(m=>{t+=m.precio*m.cantidad;return '<li><strong>'+m.nombre+'</strong> x'+m.cantidad+' — $'+(m.precio*m.cantidad).toFixed(2)+'</li>';}).join('')+'</ul><div style="background:var(--azul-boton);color:#fff;padding:.6rem;border-radius:8px;text-align:right;margin-top:.5rem"><strong>Total: $'+t.toFixed(2)+'</strong></div></div>';}
if(d.notas)h+='<div class="info-modal-section"><h4>📝 Notas</h4><div class="info-modal-notas">'+d.notas+'</div></div>';
if(d.motivo_rechazo)h+='<div class="info-modal-section"><h4>❌ Motivo rechazo</h4><div class="info-modal-notas" style="background:#fed7d7;border-color:#e53e3e;color:#9b2c2c">'+d.motivo_rechazo+'</div></div>';
h+='<div style="text-align:center;margin-top:1rem"><button onclick="cerrarModalInfo()" class="btn-cancelar-modal" style="padding:.7rem 1.5rem">Cerrar</button></div>';b.innerHTML=h;}).catch(e=>{b.innerHTML='<p style="color:#e53e3e">❌ '+e.message+'</p>';});}
function cerrarModalInfo(){document.getElementById('modalInfo').classList.remove('active');}
document.getElementById('modalInfo').addEventListener('click',e=>{if(e.target===e.currentTarget)cerrarModalInfo();});
</script><script src="../assets/js/sonidos.js"></script></body></html>