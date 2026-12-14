<?php

session_start();
require_once '../config/conexion.php';
require_once '../config/aplicar_tema.php';

$error = '';

if (isset($_SESSION['usuario_id']) && $_SESSION['rol'] === 'admin') {
    header("Location: ../admin/dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo']);
    $password = $_POST['password'];

    if (empty($correo) || empty($password)) {
        $error = "Por favor, completa todos los campos.";
    } else {
        try {
         
            $stmt = $pdo->prepare("SELECT id, nombre, password FROM administradores WHERE correo = :correo LIMIT 1");
            $stmt->execute(['correo' => $correo]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['usuario_id'] = $admin['id'];
                $_SESSION['usuario_nombre'] = $admin['nombre'];
                $_SESSION['rol'] = 'admin';
                
                header("Location: ../admin/dashboard.php");
                exit;
            } else {
                $error = "Credenciales de administrador incorrectas.";
            }
        } catch (PDOException $e) {
            error_log("Error en login admin: " . $e->getMessage());
            $error = "Ocurrió un error al intentar iniciar sesión.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Administrativo - Villa Aloysius</title>
    <link rel="stylesheet" href="../assets/estilos.css">
</head>
<body>

    <div class="login-container">
        <h2>🔐 Acceso Administrativo</h2>
        <p>Ingresa tus credenciales de administrador</p>

        <?php if (!empty($error)): ?>
            <div class="mensaje-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form action="loginAdmin.php" method="POST">
            <div class="form-group">
                <label for="correo">Correo administrativo</label>
                <input type="email" id="correo" name="correo" placeholder="admin@villaaloysius.com" required>
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn-primary">Ingresar como Admin</button>
        </form>
        
        <p style="margin-top: 1.5rem; font-size: 0.8rem;">
            <a href="../index.php" style="color: var(--azul-boton); text-decoration: none;">← Volver al inicio</a>
        </p>
    </div>
    <script src="../assets/js/sonidos.js"></script>

</body>
</html>