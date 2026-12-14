<?php
// admin/comprobante.php
session_start();

// Seguridad: Solo usuarios logueados
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once '../config/conexion.php';
require_once '../config/aplicar_tema.php';
require_once '../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Verificar que se haya pasado un grupo_id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: gestionar_reservaciones.php");
    exit;
}

$grupo_id = (int)$_GET['id'];
$usuario_id = (int)$_SESSION['usuario_id'];

// ✅ CORREGIDO: Verificación flexible de rol de administrador
$rol = strtolower($_SESSION['rol'] ?? '');
$es_admin = in_array($rol, ['admin', 'administrador', 'administrative']);

// Si no se detectó como admin por el rol, verificar en la tabla de administradores
if (!$es_admin) {
    try {
        $stmtCheck = $pdo->prepare("SELECT id FROM administradores WHERE id = :id");
        $stmtCheck->execute(['id' => $usuario_id]);
        if ($stmtCheck->fetch()) {
            $es_admin = true;
        }
    } catch (PDOException $e) {
        // Si no existe la tabla, ignorar
    }
}

// ============================================
// OBTENER DATOS DEL GRUPO (con validación de propiedad)
// ============================================
try {
    $stmt = $pdo->prepare("
        SELECT g.*, 
               u.nombre AS usuario_nombre, 
               CONCAT(u.apellido_paterno, ' ', u.apellido_materno) AS usuario_apellidos,
               u.correo AS usuario_correo, 
               u.telefono AS usuario_telefono,
               u.nacionalidad
        FROM grupos_reservacion g
        JOIN usuarios u ON g.usuario_id = u.id
        WHERE g.id = :id
    ");
    $stmt->execute(['id' => $grupo_id]);
    $grupo = $stmt->fetch();

    if (!$grupo) {
        die("⚠️ La reservación solicitada no existe.");
    }

    // SEGURIDAD: Solo admin o dueño pueden ver el comprobante
    if (!$es_admin && (int)$grupo['usuario_id'] !== $usuario_id) {
        die("⛔ No tienes permiso para ver este comprobante.");
    }

    // Verificar que esté aprobada
    if ($grupo['estado'] !== 'aprobada') {
        die("⚠️ Solo se pueden generar comprobantes de reservaciones aprobadas.");
    }

    // Obtener reservaciones (espacios) del grupo
    $stmtRes = $pdo->prepare("
        SELECT r.*, e.nombre AS espacio_nombre, e.tipo AS espacio_tipo
        FROM reservaciones r
        JOIN espacios e ON r.espacio_id = e.id
        WHERE r.grupo_id = :grupo_id
    ");
    $stmtRes->execute(['grupo_id' => $grupo_id]);
    $reservaciones = $stmtRes->fetchAll();

    // ✅ CORREGIDO: Los menús se buscan por grupo_id
    $stmtMenus = $pdo->prepare("
        SELECT m.nombre, m.precio, rm.cantidad
        FROM reservacion_menus rm
        JOIN menus m ON rm.menu_id = m.id
        WHERE rm.grupo_id = :grupo_id
    ");
    $stmtMenus->execute(['grupo_id' => $grupo_id]);
    $menus = $stmtMenus->fetchAll();

    $total_menus = 0;
    foreach ($menus as $m) {
        $total_menus += $m['precio'] * $m['cantidad'];
    }

    // Formatear datos
    $tipos_visitante_texto = [
        'egresado' => 'Egresado', 'visitante' => 'Visitante',
        'benefactor' => 'Benefactor', 'interno' => 'Interno'
    ];
    $tipo_visitante_texto = $tipos_visitante_texto[$grupo['tipo_visitante']] ?? ucfirst($grupo['tipo_visitante']);
    
    $unidad_texto = ['horas' => 'hora(s)', 'dias' => 'día(s)', 'semanas' => 'semana(s)', 'meses' => 'mes(es)'];

    // Nombre del admin que aprobó
    $admin_nombre = 'Administrador';
    if (!empty($grupo['aprobado_por'])) {
        try {
            $stmtAdmin = $pdo->prepare("SELECT nombre FROM administradores WHERE id = :id");
            $stmtAdmin->execute(['id' => $grupo['aprobado_por']]);
            $admin_nombre = $stmtAdmin->fetchColumn() ?: 'Administrador';
        } catch (PDOException $e) {
            $admin_nombre = 'Administrador';
        }
    }

} catch (PDOException $e) {
    die("Error al cargar los datos: " . $e->getMessage());
}

// ============================================
// GENERAR Y DESCARGAR PDF
// ============================================
if (isset($_GET['descargar']) && $_GET['descargar'] === '1') {
    try {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #333; margin: 20px; }
                .header { text-align: center; border-bottom: 3px solid #5a67d8; padding-bottom: 15px; margin-bottom: 20px; }
                .header h1 { color: #5a67d8; font-size: 22px; margin: 0 0 5px 0; }
                .header .subtitle { color: #718096; font-size: 10px; margin: 0 0 10px 0; }
                .folio-box { display: inline-block; background-color: #5a67d8; color: white; padding: 5px 15px; border-radius: 15px; font-weight: bold; font-size: 12px; }
                .estado-badge { display: inline-block; background-color: #c6f6d5; color: #276749; padding: 4px 10px; border-radius: 15px; font-weight: bold; font-size: 10px; margin-top: 10px; }
                .section { margin-bottom: 18px; }
                .section h3 { color: #5a67d8; font-size: 13px; margin-bottom: 8px; padding-bottom: 4px; border-bottom: 2px solid #e2e8f0; }
                .info-grid { width: 100%; }
                .info-row { display: table-row; }
                .info-item { display: table-cell; width: 50%; padding: 6px; background-color: #f7fafc; border-left: 3px solid #5a67d8; vertical-align: top; box-sizing: border-box; }
                .info-item label { display: block; font-size: 8px; color: #718096; text-transform: uppercase; font-weight: bold; margin-bottom: 2px; }
                .info-item span { display: block; font-size: 10px; color: #2d3748; font-weight: 600; }
                .espacios-lista, .menus-lista { list-style: none; padding: 0; margin: 0; }
                .espacios-lista li, .menus-lista li { padding: 6px; background-color: #f7fafc; border-radius: 4px; margin-bottom: 4px; font-size: 10px; }
                .espacios-lista li strong { color: #2d3748; }
                .espacios-lista li small { color: #718096; text-transform: uppercase; font-size: 8px; }
                .total-box { background-color: #5a67d8; color: white; padding: 8px 12px; border-radius: 6px; text-align: right; margin-top: 8px; }
                .total-box strong { font-size: 12px; }
                .aprobacion-box { background-color: #c6f6d5; border: 2px solid #48bb78; padding: 12px; border-radius: 6px; margin-top: 15px; text-align: center; }
                .aprobacion-box h3 { color: #276749; border: none; margin-bottom: 4px; font-size: 12px; }
                .aprobacion-box p { color: #2f855a; margin: 2px 0; font-size: 10px; }
                .notas-box { background-color: #fefcbf; border-left: 3px solid #d69e2e; padding: 8px; border-radius: 4px; margin-top: 8px; }
                .notas-box label { font-weight: bold; color: #975a16; display: block; margin-bottom: 3px; font-size: 9px; }
                .notas-box p { color: #744210; margin: 0; font-size: 10px; }
                .footer { text-align: center; margin-top: 25px; padding-top: 12px; border-top: 2px dashed #e2e8f0; color: #718096; font-size: 8px; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>Villa Aloysius</h1>
                <p class="subtitle">Sistema de Gestión de Reservaciones</p>
                <p class="subtitle" style="font-weight: bold; color: #2d3748;">COMPROBANTE DE RESERVACIÓN APROBADA</p>
                <div class="folio-box">Folio: ' . htmlspecialchars($grupo['folio']) . '</div>
                <br>
                <span class="estado-badge">APROBADA</span>
            </div>

            <div class="section">
                <h3>Datos del Solicitante</h3>
                <table class="info-grid">
                    <tr class="info-row">
                        <td class="info-item">
                            <label>Nombre Completo</label>
                            <span>' . htmlspecialchars($grupo['usuario_nombre'] . ' ' . $grupo['usuario_apellidos']) . '</span>
                        </td>
                        <td class="info-item">
                            <label>Correo Electrónico</label>
                            <span>' . htmlspecialchars($grupo['usuario_correo']) . '</span>
                        </td>
                    </tr>
                    <tr class="info-row">
                        <td class="info-item">
                            <label>Teléfono</label>
                            <span>' . htmlspecialchars($grupo['usuario_telefono']) . '</span>
                        </td>
                        <td class="info-item">
                            <label>Tipo de Visitante</label>
                            <span>' . htmlspecialchars($tipo_visitante_texto) . '</span>
                        </td>
                    </tr>
                    <tr class="info-row">
                        <td class="info-item">
                            <label>Cantidad de Personas</label>
                            <span>' . $grupo['cantidad_personas'] . ' persona(s)</span>
                        </td>
                        <td class="info-item">
                            <label>Nacionalidad</label>
                            <span>' . htmlspecialchars($grupo['nacionalidad'] ?? 'No especificada') . '</span>
                        </td>
                    </tr>
                    <tr class="info-row">
                        <td class="info-item">
                            <label>Fecha de Solicitud</label>
                            <span>' . date('d/m/Y H:i', strtotime($grupo['creado_en'])) . '</span>
                        </td>
                        <td class="info-item">
                            <label>Fecha de Reservación</label>
                            <span>' . date('d/m/Y', strtotime($grupo['fecha'])) . '</span>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="section">
                <h3>Espacios Reservados</h3>
                <ul class="espacios-lista">';
        
        foreach ($reservaciones as $res) {
            $html .= '
                <li>
                    <strong>' . htmlspecialchars($res['espacio_nombre']) . '</strong> <small>(' . htmlspecialchars($res['espacio_tipo']) . ')</small><br>
                    Fecha: ' . date('d/m/Y', strtotime($res['fecha'])) . ' | Hora: ' . date('H:i', strtotime($res['hora'])) . ' | Duración: ' . $res['duracion'] . ' ' . ($unidad_texto[$res['unidad_duracion']] ?? $res['unidad_duracion']) . '
                </li>';
        }
        
        $html .= '
                </ul>
            </div>';

        if (!empty($menus)) {
            $html .= '
            <div class="section">
                <h3>Servicio de Menú</h3>
                <ul class="menus-lista">';
            
            foreach ($menus as $m) {
                $html .= '
                    <li>' . htmlspecialchars($m['nombre']) . ' x' . $m['cantidad'] . ' - <strong>$' . number_format($m['precio'] * $m['cantidad'], 2) . '</strong></li>';
            }
            
            $html .= '
                </ul>
                <div class="total-box">Total Menús: <strong>$' . number_format($total_menus, 2) . '</strong></div>
            </div>';
        }

        if (!empty($grupo['notas'])) {
            $html .= '
            <div class="section">
                <h3>Notas Adicionales</h3>
                <div class="notas-box">
                    <label>Comentarios del solicitante:</label>
                    <p>' . nl2br(htmlspecialchars($grupo['notas'])) . '</p>
                </div>
            </div>';
        }

        $html .= '
            <div class="aprobacion-box">
                <h3>Reservación Aprobada Por</h3>
                <p><strong>Administrador:</strong> ' . htmlspecialchars($admin_nombre) . '</p>
                <p><strong>Fecha de aprobación:</strong> ' . ($grupo['fecha_aprobacion'] ? date('d/m/Y H:i:s', strtotime($grupo['fecha_aprobacion'])) : 'No registrada') . '</p>
                <p style="font-size: 8px; margin-top: 5px;">Este comprobante es válido como confirmación oficial de la reservación.</p>
            </div>

            <div class="footer">
                <p><strong>Villa Aloysius</strong> - Sistema de Gestión de Reservaciones</p>
                <p>Comprobante generado el ' . date('d/m/Y') . ' a las ' . date('H:i') . ' hrs</p>
                <p style="margin-top: 5px; font-size: 7px;">Este documento fue generado electrónicamente y es válido sin firma.</p>
            </div>
        </body>
        </html>';

        // Configurar dompdf
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        
        // Descargar el PDF
        $dompdf->stream('comprobante_' . $grupo['folio'] . '.pdf', array('Attachment' => 1));
        exit;

    } catch (Exception $e) {
        die("Error al generar el PDF: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobante - <?= htmlspecialchars($grupo['folio']) ?></title>
    <link rel="stylesheet" href="../assets/css/estilos.css">
    <style>
        body { background-color: #f0f2f5; padding: 2rem; }
        .comprobante-container { max-width: 800px; margin: 0 auto; background: white; padding: 3rem; border-radius: 10px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        .comprobante-header { text-align: center; border-bottom: 3px solid var(--azul-boton); padding-bottom: 1.5rem; margin-bottom: 2rem; }
        .comprobante-header h1 { color: var(--azul-boton); font-size: 2rem; margin-bottom: 0.5rem; }
        .comprobante-header .subtitle { color: #718096; font-size: 1rem; margin-bottom: 1rem; }
        .comprobante-header .folio-box { display: inline-block; background-color: var(--azul-boton); color: white; padding: 0.5rem 1.5rem; border-radius: 20px; font-weight: bold; font-size: 1.1rem; margin-top: 0.5rem; }
        .estado-badge { display: inline-block; padding: 0.4rem 1rem; border-radius: 20px; font-weight: bold; font-size: 0.9rem; margin-top: 1rem; background-color: #c6f6d5; color: #276749; }
        .comprobante-section { margin-bottom: 2rem; }
        .comprobante-section h3 { color: var(--azul-boton); font-size: 1.2rem; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #e2e8f0; }
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; }
        .info-item { padding: 0.8rem; background-color: #f7fafc; border-radius: 8px; border-left: 4px solid var(--azul-boton); }
        .info-item label { display: block; font-size: 0.8rem; color: #718096; text-transform: uppercase; font-weight: bold; margin-bottom: 0.3rem; }
        .info-item span { display: block; font-size: 1rem; color: var(--azul-oscuro); font-weight: 600; }
        .espacios-lista, .menus-lista { list-style: none; padding: 0; }
        .espacios-lista li, .menus-lista li { padding: 0.8rem; background-color: #f7fafc; border-radius: 8px; margin-bottom: 0.5rem; display: flex; justify-content: space-between; align-items: center; }
        .espacios-lista li strong { color: var(--azul-oscuro); }
        .espacios-lista li small { color: #718096; text-transform: uppercase; }
        .total-box { background-color: var(--azul-boton); color: white; padding: 1rem 1.5rem; border-radius: 10px; text-align: right; margin-top: 1rem; }
        .total-box strong { font-size: 1.3rem; }
        .aprobacion-box { background-color: #c6f6d5; border: 2px solid #48bb78; padding: 1.5rem; border-radius: 10px; margin-top: 2rem; text-align: center; }
        .aprobacion-box h3 { color: #276749; border: none; margin-bottom: 0.5rem; }
        .aprobacion-box p { color: #2f855a; margin: 0.3rem 0; }
        .notas-box { background-color: #fefcbf; border-left: 4px solid #d69e2e; padding: 1rem; border-radius: 8px; margin-top: 1rem; }
        .notas-box label { font-weight: bold; color: #975a16; display: block; margin-bottom: 0.5rem; }
        .notas-box p { color: #744210; margin: 0; }
        .comprobante-footer { text-align: center; margin-top: 3rem; padding-top: 1.5rem; border-top: 2px dashed #e2e8f0; color: #718096; font-size: 0.85rem; }
        .acciones-comprobante { max-width: 800px; margin: 1.5rem auto; display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; }
        .btn-accion-comp { padding: 0.9rem 2rem; border: none; border-radius: 10px; font-size: 1rem; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; transition: all 0.3s ease; }
        .btn-descargar { background-color: #48bb78; color: white; }
        .btn-descargar:hover { background-color: #38a169; transform: translateY(-2px); }
        .btn-imprimir { background-color: #48bb78; color: white; }
        .btn-imprimir:hover { background-color: #38a169; transform: translateY(-2px); }
        .btn-volver { background-color: #a9c7ee; color: var(--azul-oscuro); }
        .btn-volver:hover { background-color: #aacdf1; }
        
        body.tema-oscuro .comprobante-container { background: #2d3748; }
        body.tema-oscuro .info-item { background: #1a202c; }
        body.tema-oscuro .info-item span { color: #cbe2f1; }
        body.tema-oscuro .espacios-lista li, body.tema-oscuro .menus-lista li { background: #1a202c; }
        body.tema-oscuro .espacios-lista li strong { color: #d2eafa; }
        body.tema-oscuro .btn-volver { background: #4a5568; color: #f7fafc; }
        
        @media print {
            body { background: white; padding: 0; }
            .acciones-comprobante { display: none !important; }
            .comprobante-container { box-shadow: none; padding: 1rem; max-width: 100%; }
        }
        
</style>
<?php require_once '../assets/diseno.php'; ?>
</head>
<body class="<?= $clase_tema ?>">

    <div class="acciones-comprobante">
        <a href="comprobante.php?id=<?= $grupo_id ?>&descargar=1" class="btn-accion-comp btn-descargar">
            📥 Descargar PDF
        </a>
        <button onclick="window.print()" class="btn-accion-comp btn-imprimir">
            🖨️ Imprimir
        </button>
        <a href="<?= $es_admin ? 'gestionar_reservaciones.php' : 'mis_reservaciones.php' ?>" class="btn-accion-comp btn-volver">
            ← Volver
        </a>
    </div>

    <div class="comprobante-container">
        <div class="comprobante-header">
            <h1>🏡 Villa Aloysius</h1>
            <p class="subtitle">Sistema de Gestión de Reservaciones</p>
            <p class="subtitle" style="font-weight: bold; color: var(--azul-oscuro);">COMPROBANTE DE RESERVACIÓN APROBADA</p>
            <div class="folio-box">Folio: <?= htmlspecialchars($grupo['folio']) ?></div>
            <br>
            <span class="estado-badge">✅ APROBADA</span>
        </div>

        <div class="comprobante-section">
            <h3>👤 Datos del Solicitante</h3>
            <div class="info-grid">
                <div class="info-item">
                    <label>Nombre Completo</label>
                    <span><?= htmlspecialchars($grupo['usuario_nombre'] . ' ' . $grupo['usuario_apellidos']) ?></span>
                </div>
                <div class="info-item">
                    <label>Correo Electrónico</label>
                    <span><?= htmlspecialchars($grupo['usuario_correo']) ?></span>
                </div>
                <div class="info-item">
                    <label>Teléfono</label>
                    <span><?= htmlspecialchars($grupo['usuario_telefono']) ?></span>
                </div>
                <div class="info-item">
                    <label>Tipo de Visitante</label>
                    <span><?= htmlspecialchars($tipo_visitante_texto) ?></span>
                </div>
                <div class="info-item">
                    <label>Cantidad de Personas</label>
                    <span><?= $grupo['cantidad_personas'] ?> persona(s)</span>
                </div>
                <div class="info-item">
                    <label>Nacionalidad</label>
                    <span><?= htmlspecialchars($grupo['nacionalidad'] ?? 'No especificada') ?></span>
                </div>
                <div class="info-item">
                    <label>Fecha de Solicitud</label>
                    <span><?= date('d/m/Y H:i', strtotime($grupo['creado_en'])) ?></span>
                </div>
                <div class="info-item">
                    <label>Fecha de Reservación</label>
                    <span><?= date('d/m/Y', strtotime($grupo['fecha'])) ?></span>
                </div>
            </div>
        </div>

        <div class="comprobante-section">
            <h3>🏠 Espacios Reservados</h3>
            <ul class="espacios-lista">
                <?php foreach ($reservaciones as $res): ?>
                    <li>
                        <div>
                            <strong><?= htmlspecialchars($res['espacio_nombre']) ?></strong><br>
                            <small><?= htmlspecialchars($res['espacio_tipo']) ?></small>
                        </div>
                        <div style="text-align: right;">
                            <strong>📅 <?= date('d/m/Y', strtotime($res['fecha'])) ?></strong><br>
                            <small>🕐 <?= date('H:i', strtotime($res['hora'])) ?> | ⏱️ <?= $res['duracion'] ?> <?= $unidad_texto[$res['unidad_duracion']] ?? $res['unidad_duracion'] ?></small>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <?php if (!empty($menus)): ?>
        <div class="comprobante-section">
            <h3>🍽️ Servicio de Menú</h3>
            <ul class="menus-lista">
                <?php foreach ($menus as $m): ?>
                    <li>
                        <span><?= htmlspecialchars($m['nombre']) ?> x<?= $m['cantidad'] ?></span>
                        <strong>$<?= number_format($m['precio'] * $m['cantidad'], 2) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="total-box">
                Total Menús: <strong>$<?= number_format($total_menus, 2) ?></strong>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($grupo['notas'])): ?>
        <div class="comprobante-section">
            <h3>📝 Notas Adicionales</h3>
            <div class="notas-box">
                <label>Comentarios del solicitante:</label>
                <p><?= nl2br(htmlspecialchars($grupo['notas'])) ?></p>
            </div>
        </div>
        <?php endif; ?>

        <div class="aprobacion-box">
            <h3>✅ Reservación Aprobada Por</h3>
            <p><strong>Administrador:</strong> <?= htmlspecialchars($admin_nombre) ?></p>
            <p><strong>Fecha de aprobación:</strong> <?= $grupo['fecha_aprobacion'] ? date('d/m/Y H:i:s', strtotime($grupo['fecha_aprobacion'])) : 'No registrada' ?></p>
            <p style="font-size: 0.85rem; margin-top: 0.5rem;">
                Este comprobante es válido como confirmación oficial de la reservación.
            </p>
        </div>

        <div class="comprobante-footer">
            <p><strong>Villa Aloysius</strong> - Sistema de Gestión de Reservaciones</p>
            <p>Comprobante generado el <?= date('d/m/Y') ?> a las <?= date('H:i') ?> hrs</p>
            <p style="margin-top: 0.5rem; font-size: 0.75rem;">
                Este documento fue generado electrónicamente y es válido sin firma.
            </p>
        </div>
    </div>

    <script src="../assets/js/sonidos.js"></script>
</body>
</html>