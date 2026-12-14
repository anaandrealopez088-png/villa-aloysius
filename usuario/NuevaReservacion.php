<?php
// usuario/NuevaReservacion.php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'usuario') { header("Location: ../auth/login.php"); exit; }
require_once '../config/conexion.php';
require_once '../config/aplicar_tema.php';
require_once '../config/detectar_idioma.php';

$usuario_id = $_SESSION['usuario_id'];
$usuario_nombre = $_SESSION['usuario_nombre'];
$idioma_usuario = obtenerIdiomaActivo($pdo, $usuario_id);
$es_ingles = ($idioma_usuario === 'en');

$stmtUser = $pdo->prepare("SELECT nacionalidad FROM usuarios WHERE id = :id");
$stmtUser->execute(['id' => $usuario_id]);
$nacionalidad_usuario = $stmtUser->fetchColumn();

if ($nacionalidad_usuario === 'Mexicana') {
    $alerta_html = '<div class="alert-info">🇲🇽 <strong>Atención:</strong> Al ser nacional, recuerda que las reservaciones se deben hacer con <strong>3 meses de anticipación</strong>.</div>';
} elseif ($nacionalidad_usuario === 'Estadounidense' || $nacionalidad_usuario === 'Canadiense') {
    $alerta_html = '<div class="alert-warning">🌎 <strong>Attention:</strong> As a guest from North America, reservations must be made at least <strong>3 years in advance</strong>.</div>';
} else {
    $alerta_html = $es_ingles
        ? '<div class="alert-warning">🌍 <strong>Attention:</strong> As an international guest, reservations must be made at least <strong>6 months in advance</strong>.</div>'
        : '<div class="alert-warning">🌍 <strong>Atención:</strong> Como visitante internacional, recuerda que las reservaciones se deben hacer con <strong>6 meses de anticipación</strong>.</div>';
}

function validarAnticipacion($fecha, $nacionalidad, $es_ingles) {
    $fecha_dt = new DateTime($fecha); $hoy = new DateTime(); $hoy->setTime(0,0,0);
    if ($fecha_dt < $hoy) return $es_ingles ? "The date cannot be in the past." : "La fecha no puede ser en el pasado.";
    $d = $hoy->diff($fecha_dt);
    if ($nacionalidad === 'Mexicana') { $m = ($d->y*12)+$d->m; if ($m < 3) return "Como nacional, necesitas al menos 3 meses de anticipación."; }
    elseif ($nacionalidad === 'Estadounidense' || $nacionalidad === 'Canadiense') { if ($d->y < 3) return "As a guest from North America, you need at least 3 years in advance."; }
    else { $m = ($d->y*12)+$d->m; if ($m < 6) return $es_ingles ? "As an international guest, you need at least 6 months in advance." : "Como visitante internacional, necesitas al menos 6 meses de anticipación."; }
    return null;
}

$mensaje=''; $tipo_msg=''; $folio_generado=''; $hoy=date('Y-m-d');
$datos_form = ['tipo_visitante'=>'','cantidad_personas'=>'','fecha_1'=>'','fecha_2'=>'','fecha_3'=>'','hora'=>'','duracion'=>'','unidad_duracion'=>'dias','notas'=>'','espacios'=>[],'menus'=>[]];

try {
    $espacios = $pdo->query("SELECT id,nombre,tipo,descripcion,capacidad,imagen FROM espacios WHERE activo=1 ORDER BY tipo,nombre")->fetchAll();
    $tipos_visitante = $pdo->query("SELECT clave,nombre FROM tipos_visitante WHERE activo=1 ORDER BY orden")->fetchAll();
    $menus = $pdo->query("SELECT id,nombre,descripcion,precio,imagen FROM menus WHERE activo=1 ORDER BY nombre")->fetchAll();
} catch (PDOException $e) { $mensaje="Error al cargar datos."; $tipo_msg='error'; }

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $datos_form = [
        'tipo_visitante'=>$_POST['tipo_visitante']??'','cantidad_personas'=>$_POST['cantidad_personas']??'',
        'fecha_1'=>$_POST['fecha_1']??'','fecha_2'=>$_POST['fecha_2']??'','fecha_3'=>$_POST['fecha_3']??'',
        'hora'=>$_POST['hora']??'','duracion'=>$_POST['duracion']??'','unidad_duracion'=>$_POST['unidad_duracion']??'dias',
        'notas'=>$_POST['notas']??'','espacios'=>$_POST['espacios']??[],'menus'=>$_POST['menus']??[]
    ];
    try {
        $pdo->beginTransaction();
        $folio = 'VA-'.date('Ymd').'-'.rand(1000,9999);
        $tipo_visitante=$_POST['tipo_visitante']; $cantidad_personas=(int)$_POST['cantidad_personas']; $notas=$_POST['notas']??null;
        $fecha_1=$_POST['fecha_1']; $fecha_2=!empty($_POST['fecha_2'])?$_POST['fecha_2']:null; $fecha_3=!empty($_POST['fecha_3'])?$_POST['fecha_3']:null;

        $e1=validarAnticipacion($fecha_1,$nacionalidad_usuario,$es_ingles); if($e1) throw new Exception("📅 ".($es_ingles?"Main date: ":"Fecha principal: ").$e1);
        if($fecha_2){$e2=validarAnticipacion($fecha_2,$nacionalidad_usuario,$es_ingles); if($e2) throw new Exception("📅 ".($es_ingles?"Alternative date 2: ":"Fecha alternativa 2: ").$e2);}
        if($fecha_3){$e3=validarAnticipacion($fecha_3,$nacionalidad_usuario,$es_ingles); if($e3) throw new Exception("📅 ".($es_ingles?"Alternative date 3: ":"Fecha alternativa 3: ").$e3);}

        $stmtGrupo=$pdo->prepare("INSERT INTO grupos_reservacion (usuario_id,folio,tipo_visitante,cantidad_personas,estado,notas,fecha,fecha_opcion_2,fecha_opcion_3) VALUES (:uid,:folio,:tv,:cp,'pendiente',:notas,:f1,:f2,:f3)");
        $stmtGrupo->execute(['uid'=>$usuario_id,'folio'=>$folio,'tv'=>$tipo_visitante,'cp'=>$cantidad_personas,'notas'=>$notas,'f1'=>$fecha_1,'f2'=>$fecha_2,'f3'=>$fecha_3]);
        $grupo_id=$pdo->lastInsertId();

        $hora=$_POST['hora']; $duracion=(int)$_POST['duracion']; $unidad=$_POST['unidad_duracion'];
        $fin_dt=new DateTime("$fecha_1 $hora:00");
        $int="PT{$duracion}H"; if($unidad==='dias')$int="P{$duracion}D"; if($unidad==='semanas')$int="P{$duracion}W"; if($unidad==='meses')$int="P{$duracion}M";
        $fin_dt->add(new DateInterval($int)); $fecha_fin=$fin_dt->format('Y-m-d H:i:s');

        $sel=$_POST['espacios']??[]; if(empty($sel)) throw new Exception($es_ingles?"Select at least one space.":"Selecciona al menos un espacio.");
        $stmtRes=$pdo->prepare("INSERT INTO reservaciones (grupo_id,espacio_id,fecha,hora,duracion,unidad_duracion,fecha_fin) VALUES (:gid,:eid,:f,:h,:d,:u,:ff)");
        foreach($sel as $eid){$stmtRes->execute(['gid'=>$grupo_id,'eid'=>(int)$eid,'f'=>$fecha_1,'h'=>"$hora:00",'d'=>$duracion,'u'=>$unidad,'ff'=>$fecha_fin]);}

        if(!empty($_POST['menus'])){
            $stmtMenu=$pdo->prepare("INSERT INTO reservacion_menus (grupo_id,menu_id,cantidad) VALUES (:gid,:mid,1)");
            foreach($_POST['menus'] as $mid){$stmtMenu->execute(['gid'=>$grupo_id,'mid'=>(int)$mid]);}
        }
        $pdo->commit(); $folio_generado=$folio; $tipo_msg='exito';
    } catch (Exception $e) { $pdo->rollBack(); $mensaje="❌ ".$e->getMessage(); $tipo_msg='error'; }
}
?>
<!DOCTYPE html>
<html lang="<?= $es_ingles?'en':'es' ?>">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $es_ingles?'New Reservation':'Nueva Reservación' ?> - Villa Aloysius</title>
<link rel="stylesheet" href="../assets/estilos.css">
<style>
.form-card{background:#fff;padding:3rem;border-radius:20px;max-width:950px;margin:2rem auto;box-shadow:0 4px 20px rgba(0,0,0,.08);min-height:700px}
.form-card h2{text-align:center;color:var(--azul-oscuro);margin-bottom:2rem;font-size:2rem}
.wizard-steps{display:flex;justify-content:center;align-items:center;margin-bottom:3rem;gap:1.5rem}.step-indicator{display:flex;align-items:center;gap:1rem}
.step-circle{width:50px;height:50px;border-radius:50%;background:#e2e8f0;color:#718096;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:1.3rem;border:3px solid transparent}
.step-circle.active{background:var(--azul-boton);color:#fff;border-color:#c3dafe}.step-circle.completed{background:#48bb78;color:#fff;border-color:#c6f6d5}
.step-label{font-size:1rem;color:#718096;font-weight:600}.step-label.active{color:var(--azul-boton)}.step-line{width:100px;height:4px;background:#e2e8f0}.step-line.completed{background:#48bb78}
.wizard-step{display:none;animation:fadeIn .4s ease}.wizard-step.active{display:block}@keyframes fadeIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
.form-section{margin-bottom:2.5rem;padding-bottom:2rem;border-bottom:2px solid #f0f0f0}.form-section h3{color:var(--azul-boton);font-size:1.4rem;margin-bottom:1.5rem;padding-bottom:.5rem;border-bottom:3px solid var(--azul-boton)}
.form-row{display:flex;gap:2rem;margin-bottom:1.5rem}.form-group{flex:1;margin-bottom:1.5rem}.form-group label{display:block;margin-bottom:.7rem;font-weight:bold;color:#4a5568}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:1rem;border:2px solid #e2e8f0;border-radius:10px;font-size:1rem;background:#fff}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{outline:none;border-color:var(--azul-boton);box-shadow:0 0 0 3px rgba(90,103,216,.1)}
.alert-info{background:#ebf8ff;border-left:4px solid #3182ce;color:#2c5282;padding:1.2rem;border-radius:8px;margin-bottom:2rem;font-weight:bold}
.alert-warning{background:#fffaf0;border-left:4px solid #dd6b20;color:#c05621;padding:1.2rem;border-radius:8px;margin-bottom:2rem;font-weight:bold}
.alert-error-custom{background:#fed7d7;border-left:4px solid #e53e3e;color:#9b2c2c;padding:1.5rem;border-radius:8px;margin-bottom:1.5rem;font-weight:bold}
.success-screen{text-align:center;padding:2rem 1rem}.success-icon{width:100px;height:100px;background:linear-gradient(135deg,#48bb78,#38a169);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;font-size:3.5rem;color:#fff;animation:pulse 2s infinite}
@keyframes pulse{0%,100%{transform:scale(1)}50%{transform:scale(1.05)}}
.success-screen h3{color:#276749;font-size:1.8rem;margin-bottom:1rem}.success-screen>p{color:#4a5568;font-size:1.1rem;margin-bottom:2rem}
.folio-box{background:linear-gradient(135deg,#5a67d8,#9f7aea);color:#fff;padding:1.5rem 2rem;border-radius:15px;display:inline-block;margin-bottom:2rem}
.folio-box small{display:block;font-size:.85rem;opacity:.9;margin-bottom:.3rem;text-transform:uppercase;letter-spacing:1px}.folio-box strong{font-size:1.8rem;letter-spacing:2px;font-family:'Courier New',monospace}
.info-espera{background:#fefcbf;border-left:4px solid #d69e2e;padding:1.2rem;border-radius:10px;margin:0 auto 2rem;max-width:600px;text-align:left}.info-espera h4{color:#975a16;margin-bottom:.5rem}.info-espera p{color:#744210;font-size:.95rem;margin:0}
.success-buttons{display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;margin-top:2rem}
.espacios-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1.5rem;margin-bottom:2rem}
.espacio-card{background:#fff;border-radius:15px;overflow:hidden;box-shadow:0 4px 15px rgba(0,0,0,.08);cursor:pointer;border:3px solid transparent;position:relative;display:block}
.espacio-card:hover{transform:translateY(-5px)}.espacio-card.selected{border-color:var(--azul-boton)}
.espacio-card.selected::after{content:'✓';position:absolute;top:10px;right:10px;background:var(--azul-boton);color:#fff;width:35px;height:35px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:1.3rem;z-index:5}
.espacio-card input[type=checkbox]{display:none}
.espacio-card.disabled-space{opacity:.5;filter:grayscale(100%);cursor:not-allowed;pointer-events:none}
.espacio-card.disabled-space::before{content:'⚠️ <?= $es_ingles?"Insufficient capacity":"Capacidad insuficiente" ?>';position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);background:rgba(229,62,62,.9);color:#fff;padding:.5rem 1rem;border-radius:8px;font-size:.85rem;font-weight:bold;z-index:10;text-align:center;width:80%}
.espacio-img{width:100%;height:180px;object-fit:cover;background:linear-gradient(135deg,#667eea,#764ba2);display:block}.espacio-info{padding:1.2rem}
.espacio-tipo{font-size:.8rem;color:var(--azul-boton);text-transform:uppercase;font-weight:bold}.espacio-nombre{font-size:1.2rem;color:#2d3748;font-weight:bold;margin:.5rem 0}.espacio-capacidad{font-size:.9rem;color:#718096;font-weight:600;margin-bottom:.8rem}
.btn-mas-info{background:#fff;border:2px solid var(--azul-boton);color:var(--azul-boton);padding:.6rem 1.2rem;border-radius:25px;font-size:.9rem;font-weight:bold;cursor:pointer;width:100%}.btn-mas-info:hover{background:var(--azul-boton);color:#fff}
.menus-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:1.5rem;margin-bottom:2rem}
.menu-card{background:#fff;border-radius:15px;overflow:hidden;box-shadow:0 4px 15px rgba(0,0,0,.08);cursor:pointer;border:3px solid transparent;position:relative;display:block}
.menu-card:hover{transform:translateY(-5px)}.menu-card.selected{border-color:#48bb78}
.menu-card.selected::after{content:'✓';position:absolute;top:10px;right:10px;background:#48bb78;color:#fff;width:35px;height:35px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:1.3rem}
.menu-card input[type=checkbox]{display:none}.menu-img{width:100%;height:160px;object-fit:cover;background:linear-gradient(135deg,#f093fb,#f5576c);display:block}.menu-info{padding:1.2rem}
.menu-nombre{font-size:1.1rem;color:#2d3748;font-weight:bold;margin-bottom:.5rem}.menu-desc{font-size:.9rem;color:#718096;margin-bottom:.8rem}.menu-precio{font-size:1.2rem;color:#48bb78;font-weight:bold}
.wizard-buttons{display:flex;justify-content:space-between;gap:1.5rem;margin-top:3rem;padding-top:2rem;border-top:2px solid #f0f0f0}
.btn-secondary{background:#e2e8f0;color:#2d3748;padding:1rem 2.5rem;border:none;border-radius:10px;font-size:1.1rem;font-weight:bold;cursor:pointer;text-decoration:none;text-align:center}
.btn-next{background:var(--azul-boton);color:#fff;padding:1rem 2.5rem;border:none;border-radius:10px;font-size:1.1rem;font-weight:bold;cursor:pointer}
.btn-submit{background:#48bb78;color:#fff;padding:1rem 2.5rem;border:none;border-radius:10px;font-size:1.1rem;font-weight:bold;cursor:pointer}
.btn-modificar-fechas{background:#ed8936;color:#fff;padding:1rem 2.5rem;border:none;border-radius:10px;font-size:1.1rem;font-weight:bold;cursor:pointer}
.resumen-box{background:#f7fafc;border-left:4px solid var(--azul-boton);padding:1.5rem;border-radius:10px;margin-bottom:2rem}.resumen-box h4{color:#2d3748;margin-bottom:1rem}
.resumen-item{display:flex;justify-content:space-between;padding:.6rem 0;border-bottom:1px dashed #e2e8f0}.resumen-item:last-child{border-bottom:none}.resumen-item strong{color:var(--azul-boton)}
.seleccion-info{background:#ebf8ff;padding:1rem 1.5rem;border-radius:10px;margin-bottom:1.5rem;color:var(--azul-boton);font-weight:600}
.modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.6);z-index:1000;justify-content:center;align-items:center}.modal-overlay.active{display:flex}
.modal-content{background:#fff;padding:2rem;border-radius:15px;max-width:500px;width:90%;position:relative}.modal-close{position:absolute;top:10px;right:15px;background:none;border:none;font-size:1.5rem;cursor:pointer;color:#718096}
.modal-img{width:100%;height:200px;object-fit:cover;border-radius:10px;margin-bottom:1rem}.modal-content h3{color:var(--azul-boton);margin-bottom:.5rem}.modal-content p{color:#4a5568;line-height:1.6;margin-bottom:.5rem}
body.tema-oscuro .form-card,body.tema-oscuro .modal-content{background:#2d3748}body.tema-oscuro .form-card h2{color:#f7fafc}body.tema-oscuro .form-section h3{color:#90cdf4}body.tema-oscuro .form-group label{color:#a0aec0}
body.tema-oscuro .form-group input,body.tema-oscuro .form-group select,body.tema-oscuro .form-group textarea{background:#1a202c;color:#f7fafc;border-color:#4a5568}
body.tema-oscuro .espacio-card,body.tema-oscuro .menu-card{background:#2d3748}body.tema-oscuro .espacio-nombre,body.tema-oscuro .menu-nombre{color:#f7fafc}body.tema-oscuro .resumen-box{background:#1a202c}body.tema-oscuro .btn-secondary{background:#4a5568;color:#f7fafc}
@media(max-width:768px){.form-row{flex-direction:column;gap:0}.espacios-grid,.menus-grid{grid-template-columns:1fr}.wizard-steps{flex-direction:column}.step-line{width:4px;height:40px}.form-card{padding:1.5rem}}
    .
</style>
<?php require_once '../assets/diseno.php'; ?>
</head>
<body class="dashboard-body <?= $clase_tema ?>">
<nav class="navbar"><a href="dashboard.php" class="navbar-brand">🏡 Villa Aloysius</a><div class="navbar-user"><span class="user-name"><?= htmlspecialchars($usuario_nombre) ?> 👋</span><a href="../auth/logout.php" class="btn-logout"><?= $es_ingles?'Sign Out':'Cerrar Sesión' ?></a></div></nav>
<div class="dashboard-container"><div class="form-card">
<?php if ($tipo_msg==='exito' && $folio_generado): ?>
<div class="success-screen"><div class="success-icon">✓</div>
<h3><?= $es_ingles?'Request submitted successfully! 🎉':'¡Solicitud enviada con éxito! 🎉' ?></h3>
<p><?= $es_ingles?'Your reservation has been registered.':'Tu reservación ha sido registrada correctamente en el sistema de <strong>Villa Aloysius</strong>.' ?></p>
<div class="folio-box"><small>📋 <?= $es_ingles?'Your reservation number:':'Tu folio de reservación es:' ?></small><strong><?= htmlspecialchars($folio_generado) ?></strong></div>
<div class="info-espera"><h4>⏳ <?= $es_ingles?"What's next?":'¿Qué sigue?' ?></h4><p><?= $es_ingles?'Your request is PENDING. Wait for administrator approval. Check "My Reservations".':'Tu solicitud está en estado <strong>PENDIENTE</strong>. Espera a que un administrador la apruebe. Consulta el estado en <strong>"Mis Reservaciones"</strong>.' ?></p></div>
<div class="success-buttons"><a href="mis_reservaciones.php" class="btn-next"><?= $es_ingles?'📋 My Reservations':'📋 Ver Mis Reservaciones' ?></a><a href="dashboard.php" class="btn-secondary"><?= $es_ingles?'🏠 Dashboard':'🏠 Volver al Panel' ?></a></div></div>
<?php else: ?>
<h2><?= $es_ingles?'📝 Request New Reservation':'📝 Solicitar Nueva Reservación' ?></h2>
<?php if ($tipo_msg==='error' && $mensaje): ?><div class="alert-error-custom"><?= $mensaje ?></div><div style="text-align:center;margin-top:1.5rem"><button type="button" class="btn-modificar-fechas" onclick="irAPaso1YFechas()">📅 <?= $es_ingles?'Modify Dates':'Modificar Fechas' ?></button></div><?php endif; ?>
<div class="wizard-steps"><div class="step-indicator"><div class="step-circle active" id="circle1">1</div><span class="step-label active" id="label1"><?= $es_ingles?'Data & Spaces':'Datos y Espacios' ?></span></div><div class="step-line" id="line1"></div><div class="step-indicator"><div class="step-circle" id="circle2">2</div><span class="step-label" id="label2"><?= $es_ingles?'Menus & Confirmation':'Menús y Confirmación' ?></span></div></div>
<form action="NuevaReservacion.php" method="POST" id="reservacionForm">
<div class="wizard-step active" id="step1">
<?= $alerta_html ?>
<div class="form-section" id="seccion-fechas"><h3>📋 <?= $es_ingles?'Reservation Data':'Datos de la Reserva' ?></h3>
<div class="form-row"><div class="form-group"><label><?= $es_ingles?'Visitor Type':'Tipo de Visitante' ?> *</label><select name="tipo_visitante" required><option value=""><?= $es_ingles?'Select...':'Selecciona...' ?></option><?php foreach($tipos_visitante as $tv): ?><option value="<?= $tv['clave'] ?>" <?= $datos_form['tipo_visitante']===$tv['clave']?'selected':'' ?>><?= $tv['nombre'] ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label><?= $es_ingles?'Number of People':'Cantidad de Personas' ?> *</label><input type="number" name="cantidad_personas" id="cantidad_personas" min="1" value="<?= htmlspecialchars($datos_form['cantidad_personas']) ?>" required oninput="filtrarEspaciosPorCapacidad()"></div></div>
<div class="form-group"><label>📅 <?= $es_ingles?'Preferred Date 1 (Main)':'Fecha de Preferencia 1 (Principal)' ?> *</label><input type="date" name="fecha_1" min="<?= $hoy ?>" value="<?= htmlspecialchars($datos_form['fecha_1']) ?>" required></div>
<div class="form-row"><div class="form-group"><label>📅 <?= $es_ingles?'Preferred Date 2':'Fecha de Preferencia 2 (Alternativa)' ?></label><input type="date" name="fecha_2" min="<?= $hoy ?>" value="<?= htmlspecialchars($datos_form['fecha_2']) ?>"></div>
<div class="form-group"><label>📅 <?= $es_ingles?'Preferred Date 3':'Fecha de Preferencia 3 (Alternativa)' ?></label><input type="date" name="fecha_3" min="<?= $hoy ?>" value="<?= htmlspecialchars($datos_form['fecha_3']) ?>"></div></div>
<div class="form-row"><div class="form-group"><label><?= $es_ingles?'Start Time':'Hora de Inicio' ?> *</label><input type="time" name="hora" value="<?= htmlspecialchars($datos_form['hora']) ?>" required></div>
<div class="form-group"><label><?= $es_ingles?'Duration':'Duración' ?> *</label><input type="number" name="duracion" min="1" value="<?= htmlspecialchars($datos_form['duracion']) ?>" required></div>
<div class="form-group"><label><?= $es_ingles?'Time Unit':'Unidad de Tiempo' ?> *</label><select name="unidad_duracion" id="unidad_duracion" required><option value="dias" <?= $datos_form['unidad_duracion']==='dias'?'selected':'' ?>><?= $es_ingles?'Days':'Días' ?></option><option value="semanas" <?= $datos_form['unidad_duracion']==='semanas'?'selected':'' ?>><?= $es_ingles?'Weeks':'Semanas' ?></option><option value="meses" <?= $datos_form['unidad_duracion']==='meses'?'selected':'' ?>><?= $es_ingles?'Months':'Meses' ?></option><option value="horas" id="opt_horas" <?= $datos_form['unidad_duracion']==='horas'?'selected':'' ?>><?= $es_ingles?'Hours':'Horas' ?></option></select></div></div></div>
<div class="form-section"><h3>🏠 <?= $es_ingles?'Select Spaces':'Selecciona los Espacios' ?></h3>
<div class="seleccion-info" id="espaciosSeleccionados">📌 <?= $es_ingles?'Selected:':'Has seleccionado:' ?> <strong>0 <?= $es_ingles?'space(s)':'espacio(s)' ?></strong></div>
<div class="espacios-grid"><?php foreach($espacios as $esp): $map=['auditorio'=>'auditorio.jpg','cafeteria'=>'cafeteria.jpg','capilla'=>'capilla.jpg','comedor'=>'comedor.jpg','dormitorio'=>'dormitorio1.jpg']; $img='../assets/img/espacios/'.($map[strtolower($esp['tipo'])]??'default-espacio.jpg'); $sel=in_array($esp['id'],$datos_form['espacios']); ?>
<label class="espacio-card <?= $sel?'selected':'' ?>" data-capacidad="<?= $esp['capacidad'] ?>"><input type="checkbox" name="espacios[]" value="<?= $esp['id'] ?>" <?= $sel?'checked':'' ?> onchange="toggleEspacio(this)">
<img src="<?= $img ?>" class="espacio-img" onerror="this.src='../assets/img/espacios/default-espacio.jpg'">
<div class="espacio-info"><div class="espacio-tipo"><?= ucfirst($esp['tipo']) ?></div><div class="espacio-nombre"><?= htmlspecialchars($esp['nombre']) ?></div><div class="espacio-capacidad">👥 <?= $es_ingles?'Capacity':'Capacidad' ?>: <?= $esp['capacidad'] ?></div>
<button type="button" class="btn-mas-info" onclick="event.stopPropagation();mostrarInfo('<?= addslashes($esp['nombre']) ?>','<?= addslashes($esp['descripcion']) ?>','<?= $esp['capacidad'] ?>','<?= $img ?>')"><?= $es_ingles?'More info':'Más información' ?></button></div></label>
<?php endforeach; ?></div></div>
<div class="wizard-buttons"><a href="dashboard.php" class="btn-secondary"><?= $es_ingles?'← Cancel':'← Cancelar' ?></a><button type="button" class="btn-next" onclick="irAlPaso2()"><?= $es_ingles?'Next →':'Siguiente →' ?></button></div></div>
<div class="wizard-step" id="step2"><div class="form-section"><h3>🍽️ <?= $es_ingles?'Menu & Confirmation':'Menú y Confirmación' ?></h3>
<div class="resumen-box"><h4>📋 <?= $es_ingles?'Summary':'Resumen de tu reserva' ?></h4>
<div class="resumen-item"><span><?= $es_ingles?'Visitor:':'Tipo de visitante:' ?></span><strong id="res_tipo">-</strong></div>
<div class="resumen-item"><span><?= $es_ingles?'People:':'Personas:' ?></span><strong id="res_personas">-</strong></div>
<div class="resumen-item"><span><?= $es_ingles?'Main date:':'Fecha principal:' ?></span><strong id="res_fecha">-</strong></div>
<div class="resumen-item"><span><?= $es_ingles?'Date 2:':'Fecha alternativa 2:' ?></span><strong id="res_fecha2">-</strong></div>
<div class="resumen-item"><span><?= $es_ingles?'Date 3:':'Fecha alternativa 3:' ?></span><strong id="res_fecha3">-</strong></div>
<div class="resumen-item"><span><?= $es_ingles?'Time:':'Hora:' ?></span><strong id="res_hora">-</strong></div>
<div class="resumen-item"><span><?= $es_ingles?'Duration:':'Duración:' ?></span><strong id="res_duracion">-</strong></div>
<div class="resumen-item"><span><?= $es_ingles?'Spaces:':'Espacios seleccionados:' ?></span><strong id="res_espacios">-</strong></div></div>
<h4 style="color:#2d3748;margin:2rem 0 1.5rem;font-size:1.3rem">🍽️ <?= $es_ingles?'Menu Service (Optional)':'Servicio de Menú (Opcional)' ?></h4>
<div class="menus-grid"><?php foreach($menus as $m): $img='../assets/img/menus/'.($m['imagen']?:'default-menu.jpg'); $sel=in_array($m['id'],$datos_form['menus']); ?>
<label class="menu-card <?= $sel?'selected':'' ?>"><input type="checkbox" name="menus[]" value="<?= $m['id'] ?>" <?= $sel?'checked':'' ?> onchange="toggleMenu(this)">
<img src="<?= $img ?>" class="menu-img" onerror="this.src='../assets/img/menus/default-menu.jpg'">
<div class="menu-info"><div class="menu-nombre"><?= htmlspecialchars($m['nombre']) ?></div><div class="menu-desc"><?= htmlspecialchars($m['descripcion']?:'') ?></div><div class="menu-precio">$<?= number_format($m['precio'],2) ?></div></div></label>
<?php endforeach; ?></div>
<div class="form-group" style="margin-top:2rem"><label><?= $es_ingles?'Additional notes':'Notas o comentarios adicionales' ?></label><textarea name="notas" rows="4"><?= htmlspecialchars($datos_form['notas']) ?></textarea></div></div>
<div class="wizard-buttons"><button type="button" class="btn-secondary" onclick="volverAlPaso1()"><?= $es_ingles?'← Back':'← Anterior' ?></button><button type="submit" class="btn-submit"><?= $es_ingles?'✅ Submit':'✅ Enviar Solicitud' ?></button></div></div>
</form><?php endif; ?>
</div></div>
<div class="modal-overlay" id="modalInfo"><div class="modal-content"><button class="modal-close" onclick="cerrarModal()">✕</button><img id="modalImg" src="" class="modal-img"><h3 id="modalTitulo"></h3><p><strong>👥 <?= $es_ingles?'Capacity':'Capacidad' ?>:</strong> <span id="modalCapacidad"></span></p><p id="modalDescripcion"></p></div></div>
<script>
function irAPaso1YFechas(){document.getElementById('step2').classList.remove('active');document.getElementById('step1').classList.add('active');document.getElementById('circle1').classList.add('active');document.getElementById('circle1').classList.remove('completed');document.getElementById('circle1').innerHTML='1';document.getElementById('label1').classList.add('active');document.getElementById('line1').classList.remove('completed');document.getElementById('circle2').classList.remove('active');document.getElementById('label2').classList.remove('active');setTimeout(()=>{const s=document.getElementById('seccion-fechas');if(s)s.scrollIntoView({behavior:'smooth',block:'start'});},100);}
function filtrarEspaciosPorCapacidad(){const p=parseInt(document.getElementById('cantidad_personas').value)||0;document.querySelectorAll('.espacio-card').forEach(c=>{const cap=parseInt(c.getAttribute('data-capacidad'))||0;const cb=c.querySelector('input[type=checkbox]');if(p>0&&p>cap){cb.disabled=true;cb.checked=false;c.classList.add('disabled-space');c.classList.remove('selected');}else{cb.disabled=false;c.classList.remove('disabled-space');}});actualizarContadorEspacios();}
function irAlPaso2(){const t=document.querySelector('select[name=tipo_visitante]').value,p=document.querySelector('input[name=cantidad_personas]').value,f=document.querySelector('input[name=fecha_1]').value,h=document.querySelector('input[name=hora]').value,d=document.querySelector('input[name=duracion]').value,esp=document.querySelectorAll('input[name="espacios[]"]:checked');
if(!t||!p||!f||!h||!d){alert('⚠️ <?= $es_ingles?"Complete all required fields.":"Completa todos los campos obligatorios." ?>');return;}
if(esp.length===0){alert('⚠️ <?= $es_ingles?"Select at least one space.":"Selecciona al menos un espacio." ?>');return;}
const ts=document.querySelector('select[name=tipo_visitante]');document.getElementById('res_tipo').textContent=ts.options[ts.selectedIndex].text;document.getElementById('res_personas').textContent=p;document.getElementById('res_fecha').textContent=f;document.getElementById('res_fecha2').textContent=document.querySelector('input[name=fecha_2]').value||'<?= $es_ingles?"Not specified":"No especificada" ?>';document.getElementById('res_fecha3').textContent=document.querySelector('input[name=fecha_3]').value||'<?= $es_ingles?"Not specified":"No especificada" ?>';document.getElementById('res_hora').textContent=h;document.getElementById('res_duracion').textContent=d+' '+document.querySelector('select[name=unidad_duracion]').value;
const n=[];esp.forEach(cb=>n.push(cb.closest('.espacio-card').querySelector('.espacio-nombre').textContent));document.getElementById('res_espacios').textContent=n.join(', ');
document.getElementById('step1').classList.remove('active');document.getElementById('step2').classList.add('active');document.getElementById('circle1').classList.remove('active');document.getElementById('circle1').classList.add('completed');document.getElementById('circle1').innerHTML='✓';document.getElementById('label1').classList.remove('active');document.getElementById('line1').classList.add('completed');document.getElementById('circle2').classList.add('active');document.getElementById('label2').classList.add('active');window.scrollTo({top:0,behavior:'smooth'});}
function volverAlPaso1(){document.getElementById('step2').classList.remove('active');document.getElementById('step1').classList.add('active');document.getElementById('circle1').classList.add('active');document.getElementById('circle1').classList.remove('completed');document.getElementById('circle1').innerHTML='1';document.getElementById('label1').classList.add('active');document.getElementById('line1').classList.remove('completed');document.getElementById('circle2').classList.remove('active');document.getElementById('label2').classList.remove('active');window.scrollTo({top:0,behavior:'smooth'});}
function toggleEspacio(cb){cb.closest('.espacio-card').classList.toggle('selected',cb.checked);actualizarContadorEspacios();verificarDormitorios();}
function toggleMenu(cb){cb.closest('.menu-card').classList.toggle('selected',cb.checked);}
function actualizarContadorEspacios(){const n=document.querySelectorAll('input[name="espacios[]"]:checked').length;document.getElementById('espaciosSeleccionados').innerHTML='📌 <?= $es_ingles?"Selected:":"Has seleccionado:" ?> <strong>'+n+' <?= $es_ingles?"space(s)":"espacio(s)" ?></strong>';}
function verificarDormitorios(){let h=false;document.querySelectorAll('input[name="espacios[]"]:checked').forEach(cb=>{if(cb.closest('.espacio-card').querySelector('.espacio-tipo').textContent.toLowerCase().includes('dormitorio'))h=true;});const o=document.getElementById('opt_horas');if(h){o.disabled=true;if(o.selected)document.getElementById('unidad_duracion').value='dias';}else o.disabled=false;}
function mostrarInfo(n,d,c,i){document.getElementById('modalImg').src=i;document.getElementById('modalTitulo').textContent=n;document.getElementById('modalCapacidad').textContent=c;document.getElementById('modalDescripcion').textContent=d||'<?= $es_ingles?"No description":"Sin descripción" ?>';document.getElementById('modalInfo').classList.add('active');}
function cerrarModal(){document.getElementById('modalInfo').classList.remove('active');}
document.getElementById('modalInfo').addEventListener('click',e=>{if(e.target===e.currentTarget)cerrarModal();});
window.addEventListener('DOMContentLoaded',()=>filtrarEspaciosPorCapacidad());
</script>
<script src="../assets/js/sonidos.js"></script>
</body>
</html>