<?php
session_start();
if (!isset($_SESSION['usuario_id']) || $_SESSION['rol'] !== 'admin') {
    header("Location: ../auth/loginAdmin.php");
    exit;
}

require_once '../config/conexion.php';
require_once '../config/aplicar_tema.php';
require_once 'includes/paginador.php';
$por_pagina = 10;
$pagina_actual = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
$offset = ($pagina_actual - 1) * $por_pagina;

$mensaje = '';
$tipo_msg = '';

// Procesar acciones (eliminar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $usuario_id = (int)($_POST['usuario_id'] ?? 0);
    
    if ($usuario_id > 0 && $accion === 'eliminar') {
        try {
            // Verificar si tiene reservaciones
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM grupos_reservacion WHERE usuario_id = :id");
            $stmt->execute(['id' => $usuario_id]);
            
            if ($stmt->fetchColumn() > 0) {
                $mensaje = "⚠️ No se puede eliminar: tiene reservaciones asociadas.";
                $tipo_msg = 'error';
            } else {
                $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = :id");
                $stmt->execute(['id' => $usuario_id]);
                $mensaje = "🗑️ Usuario eliminado correctamente.";
                $tipo_msg = 'exito';
            }
        } catch (PDOException $e) {
            $mensaje = "❌ Error al procesar: " . $e->getMessage();
            $tipo_msg = 'error';
        }
    }
}

// Cargar usuarios
try {
    $total_registros = (int)$pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$total_paginas = max(1, ceil($total_registros / $por_pagina));
if ($pagina_actual > $total_paginas) $pagina_actual = $total_paginas;
$offset = ($pagina_actual - 1) * $por_pagina;
$usuarios = $pdo->query("SELECT * FROM usuarios ORDER BY id DESC LIMIT $por_pagina OFFSET $offset")->fetchAll();
} catch (PDOException $e) {
    $usuarios = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Usuarios - Villa Aloysius</title>
    <link rel="stylesheet" href="../assets/estilos.css">
    <style>
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .page-header h1 { color: var(--azul-oscuro); font-size: 2rem; margin: 0; }
        
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead { background-color: #f7fafc; }
        th {
            padding: 1rem;
            text-align: left;
            font-weight: bold;
            color: var(--azul-oscuro);
            border-bottom: 2px solid #e2e8f0;
            font-size: 0.85rem;
            text-transform: uppercase;
        }
        td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            color: #2d3748;
            vertical-align: middle;
        }
        tr:hover td { background-color: #f8fafc; }
        
        .acciones-cell { display: flex; gap: 0.5rem; flex-wrap: wrap; }
        .btn-accion {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-accion:hover { transform: translateY(-2px); }
        .btn-info { background-color: var(--azul-boton); color: white; }
        .btn-eliminar { background-color: #f56565; color: white; }
        .btn-eliminar:hover { background-color: #e53e3e; }
        
        .alert-exito { background-color: #c6f6d5; border-left: 4px solid #48bb78; color: #276749; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        .alert-error { background-color: #fed7d7; border-left: 4px solid #e53e3e; color: #9b2c2c; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        
        /* Modal de Información */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal-overlay.active { display: flex; }
        .modal-content {
            background: white;
            padding: 2.5rem;
            border-radius: 15px;
            max-width: 600px;
            width: 90%;
            max-height: 85vh;
            overflow-y: auto;
            position: relative;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        .modal-close {
            position: absolute;
            top: 15px; right: 20px;
            background: none;
            border: none;
            font-size: 1.8rem;
            cursor: pointer;
            color: #718096;
            transition: color 0.3s;
        }
        .modal-close:hover { color: var(--azul-boton); }
        .modal-content h3 {
            color: var(--azul-boton);
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 3px solid var(--azul-boton);
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        .info-item {
            padding: 0.8rem;
            background-color: #f7fafc;
            border-radius: 8px;
            border-left: 4px solid var(--azul-boton);
        }
        .info-item label {
            display: block;
            font-size: 0.8rem;
            color: #718096;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 0.3rem;
        }
        .info-item span {
            display: block;
            font-size: 1rem;
            color: #2d3748;
            font-weight: 600;
        }
        .info-item.full-width {
            grid-column: 1 / -1;
        }
        
        @media (max-width: 768px) {
            .info-grid { grid-template-columns: 1fr; }
            .page-header { flex-direction: column; align-items: stretch; }
            th, td { padding: 0.8rem 0.5rem; font-size: 0.85rem; }
            .acciones-cell { flex-direction: column; }
        }

        /* Modo oscuro */
        body.tema-oscuro .table-container { background: #2d3748; }
        body.tema-oscuro .page-header h1 { color: #f7fafc; }
        body.tema-oscuro th { color: #f7fafc; border-bottom-color: #4a5568; }
        body.tema-oscuro td { color: #e2e8f0; border-bottom-color: #4a5568; }
        body.tema-oscuro tr:hover td { background-color: #4a5568; }
        body.tema-oscuro .modal-content { background: #2d3748; }
        body.tema-oscuro .modal-content h3 { color: #90cdf4; border-bottom-color: #90cdf4; }
        body.tema-oscuro .info-item { background: #1a202c; border-left-color: #90cdf4; }
        body.tema-oscuro .info-item label { color: #a0aec0; }
        body.tema-oscuro .info-item span { color: #f7fafc; }
      
</style>
<?php require_once '../assets/diseno.php'; ?>
</head>
<body class="dashboard-body <?= $clase_tema ?>">

    <nav class="navbar">
        <a href="dashboard.php" class="navbar-brand">🏡 Villa Aloysius <span class="badge-admin">ADMIN</span></a>
        <div class="navbar-user">
            <span class="user-name"><?= htmlspecialchars($_SESSION['usuario_nombre']) ?> 👋</span>
            <a href="../auth/logout.php" class="btn-logout">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="dashboard-container">
        
        <div class="page-header">
            <div>
                <h1>👥 Gestionar Usuarios</h1>
                <p style="color: #718096; margin-top: 0.3rem;">Administra los usuarios registrados en el sistema</p>
            </div>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alert-<?= $tipo_msg ?>"><?= $mensaje ?></div>
        <?php endif; ?>

        <?php if (empty($usuarios)): ?>
            <div class="table-container">
                <div style="text-align: center; padding: 3rem; color: #718096;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">📭</div>
                    <p><strong>No hay usuarios registrados</strong></p>
                </div>
            </div>
        <?php else: ?>
            <div class="table-container">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre Completo</th>
                                <th>Correo</th>
                                <th>Teléfono</th>
                                <th>Nacionalidad</th>
                                <th>Registro</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $u): 
                                $nombre_completo = trim(($u['apellido_paterno'] ?? '') . ' ' . ($u['apellido_materno'] ?? '') . ' ' . $u['nombre']);
                            ?>
                                <tr>
                                    <td><?= $u['id'] ?></td>
                                    <td><strong><?= htmlspecialchars($nombre_completo) ?></strong></td>
                                    <td><?= htmlspecialchars($u['correo']) ?></td>
                                    <td><?= htmlspecialchars($u['telefono']) ?></td>
                                    <td><?= htmlspecialchars($u['nacionalidad'] ?? 'No especificada') ?></td>
                                    <td><?= date('d/m/Y', strtotime($u['creado_en'])) ?></td>
                                    <td>
                                        <div class="acciones-cell">
                                            <button type="button" class="btn-accion btn-info" onclick="abrirModal(<?= $u['id'] ?>)">
                                                ℹ️ Más Info
                                            </button>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('¿Seguro que deseas eliminar este usuario?');">
                                                <input type="hidden" name="usuario_id" value="<?= $u['id'] ?>">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <button type="submit" class="btn-accion btn-eliminar">
                                                    🗑️ Eliminar
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?= renderPaginador($pagina_actual, $total_paginas, 'gestionar_usuarios.php') ?>
        <?php endif; ?>

    </div>

    <!-- Modal de Información del Usuario -->
    <div class="modal-overlay" id="modalInfo">
        <div class="modal-content">
            <button class="modal-close" onclick="cerrarModal()">✕</button>
            <h3>👤 Información del Usuario</h3>
            <div class="info-grid">
                <div class="info-item">
                    <label>Nombre</label>
                    <span id="modal_nombre"></span>
                </div>
                <div class="info-item">
                    <label>Apellido Paterno</label>
                    <span id="modal_ap_pat"></span>
                </div>
                <div class="info-item">
                    <label>Apellido Materno</label>
                    <span id="modal_ap_mat"></span>
                </div>
                <div class="info-item">
                    <label>Teléfono</label>
                    <span id="modal_telefono"></span>
                </div>
                <div class="info-item full-width">
                    <label>Correo Electrónico</label>
                    <span id="modal_correo"></span>
                </div>
                <div class="info-item">
                    <label>Religión</label>
                    <span id="modal_religion"></span>
                </div>
                <div class="info-item">
                    <label>Nacionalidad</label>
                    <span id="modal_nacionalidad"></span>
                </div>
                <div class="info-item">
                    <label>Facebook</label>
                    <span id="modal_facebook"></span>
                </div>
                <div class="info-item">
                    <label>Instagram</label>
                    <span id="modal_instagram"></span>
                </div>
                <div class="info-item">
                    <label>Idioma Preferido</label>
                    <span id="modal_idioma"></span>
                </div>
                <div class="info-item">
                    <label>Tema Visual</label>
                    <span id="modal_tema"></span>
                </div>
                <div class="info-item full-width">
                    <label>Fecha de Registro</label>
                    <span id="modal_registro"></span>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Datos de usuarios en JSON
        const usuariosData = <?= json_encode($usuarios) ?>;

        function abrirModal(id) {
            const usuario = usuariosData.find(u => u.id == id);
            if (!usuario) return;

            document.getElementById('modal_nombre').textContent = usuario.nombre || 'No especificado';
            document.getElementById('modal_ap_pat').textContent = usuario.apellido_paterno || 'No especificado';
            document.getElementById('modal_ap_mat').textContent = usuario.apellido_materno || 'No especificado';
            document.getElementById('modal_telefono').textContent = usuario.telefono || 'No especificado';
            document.getElementById('modal_correo').textContent = usuario.correo || 'No especificado';
            document.getElementById('modal_religion').textContent = usuario.religion || 'No especificada';
            document.getElementById('modal_nacionalidad').textContent = usuario.nacionalidad || 'No especificada';
            document.getElementById('modal_facebook').textContent = usuario.facebook || 'No especificado';
            document.getElementById('modal_instagram').textContent = usuario.instagram || 'No especificado';
            document.getElementById('modal_idioma').textContent = usuario.idioma === 'en' ? '🇺🇸 Inglés' : '🇲🇽 Español';
            document.getElementById('modal_tema').textContent = 
                usuario.tema === 'oscuro' ? '🌙 Modo Oscuro' : 
                usuario.tema === 'claro' ? '☀️ Modo Claro' : '🌸 Pastel';
            document.getElementById('modal_registro').textContent = 
                new Date(usuario.creado_en).toLocaleDateString('es-MX', { 
                    year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' 
                });

            document.getElementById('modalInfo').classList.add('active');
        }

        function cerrarModal() {
            document.getElementById('modalInfo').classList.remove('active');
        }

        // Cerrar modal al hacer clic fuera
        document.getElementById('modalInfo').addEventListener('click', function(e) {
            if (e.target === this) cerrarModal();
        });
    </script>

    <script src="../assets/js/sonidos.js"></script>
</body>
</html>