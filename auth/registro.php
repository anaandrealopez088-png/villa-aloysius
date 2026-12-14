<?php
session_start();
require_once '../config/conexion.php';
require_once '../config/aplicar_tema.php';

$error = '';
$exito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido_paterno = trim($_POST['apellido_paterno'] ?? '');
    $apellido_materno = trim($_POST['apellido_materno'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $religion = trim($_POST['religion'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $facebook = trim($_POST['facebook'] ?? '');
    $instagram = trim($_POST['instagram'] ?? '');
    $nacionalidad = trim($_POST['nacionalidad'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirmar = $_POST['password_confirmar'] ?? '';

    // ==========================================
    // VALIDACIONES
    // ==========================================
    if (empty($nombre) || empty($apellido_paterno) || empty($telefono) || empty($correo) || empty($nacionalidad)) {
        $error = "⚠️ Todos los campos obligatorios deben estar llenos.";
    }
    elseif (!preg_match('/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/', $nombre)) {
        $error = "⚠️ El nombre solo debe contener letras.";
    }
    elseif (!preg_match('/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/', $apellido_paterno)) {
        $error = "⚠️ El apellido paterno solo debe contener letras.";
    }
    elseif (!preg_match('/^\d{10}$/', $telefono)) {
        $error = "⚠️ El teléfono debe tener exactamente 10 dígitos.";
    }
    elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "⚠️ El correo electrónico no es válido.";
    }
    elseif ($password !== $password_confirmar) {
        $error = "⚠️ Las contraseñas no coinciden.";
    }
    elseif (strlen($password) !== 8) {
        $error = "⚠️ La contraseña debe tener exactamente 8 caracteres.";
    }
    elseif (!preg_match('/[A-Z]/', $password)) {
        $error = "⚠️ La contraseña debe tener al menos una letra MAYÚSCULA.";
    }
    elseif (!preg_match('/[a-z]/', $password)) {
        $error = "⚠️ La contraseña debe tener al menos una letra minúscula.";
    }
    elseif (!preg_match('/\d/', $password)) {
        $error = "⚠️ La contraseña debe tener al menos un número.";
    }
    elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $error = "⚠️ La contraseña debe tener al menos un carácter especial (!@#$%^&*).";
    }
    else {
        $contrasenas_faciles = [
            '12345678', '87654321', '11111111', '00000000', '22222222',
            '33333333', '44444444', '55555555', '66666666', '77777777',
            '88888888', '99999999', 'abcdefgh', 'qwertyui', 'asdfghjk',
            'zxcvbnm1', 'password', 'iloveyou', 'letmein1', 'welcome1',
            'monkey12', 'dragon12', 'master12', 'login123', 'abc12345',
            'admin123', 'pass1234', 'test1234', 'user1234', '1q2w3e4r',
            'q1w2e3r4', 'a1b2c3d4', 'abcd1234', '1234abcd', '1qaz2wsx',
            'zaq1xsw2', 'p@ssw0rd', 'P@ssw0rd', 'changeme', 'secret12',
            'trustno1', 'access12', 'hello123', 'charlie1', 'donald12',
            'football', 'baseball', 'shadow12', 'sunshine1', 'princess',
            'michael1', 'superman', 'batman12', 'spider12', 'villaa12',
            'aloy1234', 'villaalo', 'aloysius', 'dios1234', 'jesus123',
            'maria123', 'juan1234', 'pedro123', 'casa1234', 'amor1234',
            'sol12345', 'luna1234', 'estrella',
        ];
        
        if (in_array(strtolower($password), $contrasenas_faciles)) {
            $error = "⚠️ Esta contraseña es demasiado fácil. Por favor elige una más segura.";
        }
        elseif (preg_match('/^(.)\1{7}$/', $password)) {
            $error = "⚠️ No uses contraseñas con caracteres repetidos (ej: aaaaaaaa).";
        }
        elseif (preg_match('/^(01234567|12345678|23456789|abcdefgh|abcdefg)$/', strtolower($password))) {
            $error = "⚠️ No uses secuencias consecutivas como contraseña.";
        }
    }

    // ==========================================
    // GUARDAR EN BASE DE DATOS
    // ==========================================
    if (empty($error)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE correo = :correo");
            $stmt->execute(['correo' => $correo]);
            
            if ($stmt->fetch()) {
                $error = "⚠️ Este correo electrónico ya está registrado.";
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                // Detectar idioma automáticamente según nacionalidad
                require_once '../config/detectar_idioma.php';
                $idioma_automatico = detectarIdiomaPorNacionalidad($nacionalidad);
                
                $stmt = $pdo->prepare("
                    INSERT INTO usuarios (nombre, apellido_paterno, apellido_materno, telefono, religion, correo, facebook, instagram, nacionalidad, password, idioma, creado_en)
                    VALUES (:nombre, :ap_pat, :ap_mat, :telefono, :religion, :correo, :facebook, :instagram, :nacionalidad, :password, :idioma, NOW())
                ");
                
                $stmt->execute([
                    'nombre' => $nombre,
                    'ap_pat' => $apellido_paterno,
                    'ap_mat' => $apellido_materno,
                    'telefono' => $telefono,
                    'religion' => $religion,
                    'correo' => $correo,
                    'facebook' => $facebook,
                    'instagram' => $instagram,
                    'nacionalidad' => $nacionalidad,
                    'password' => $password_hash,
                    'idioma' => $idioma_automatico
                ]);
                
                $exito = "✅ ¡Registro exitoso! Ya puedes iniciar sesión.";
            }
        } catch (PDOException $e) {
            $error = "❌ Error al registrar: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Villa Aloysius</title>
    <link rel="stylesheet" href="../assets/estilos.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e8ecf1 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .registro-container {
            background: white;
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            max-width: 600px;
            width: 100%;
        }
        .registro-header { text-align: center; margin-bottom: 2rem; }
        .registro-header h1 { color: var(--azul-oscuro); font-size: 2rem; margin-bottom: 0.5rem; }
        .registro-header p { color: #718096; font-size: 1rem; }
        .form-group { margin-bottom: 1.2rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 600; color: #2d3748; font-size: 0.95rem; }
        .form-group label .required { color: #e53e3e; }
        .form-group input, .form-group select {
            width: 100%; padding: 0.9rem 1rem; border: 2px solid #e2e8f0;
            border-radius: 10px; font-size: 1rem; transition: all 0.3s; box-sizing: border-box;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none; border-color: var(--azul-boton);
            box-shadow: 0 0 0 3px rgba(90, 103, 216, 0.1);
        }
        .form-row { display: flex; gap: 1rem; }
        .form-row .form-group { flex: 1; }
        
        .password-container { position: relative; display: flex; align-items: center; }
        .password-container input { width: 100%; padding-right: 3rem; }
        .toggle-password {
            position: absolute; right: 10px; background: none; border: none;
            cursor: pointer; font-size: 1.3rem; padding: 0.5rem; border-radius: 50%;
            transition: all 0.3s; display: flex; align-items: center; justify-content: center;
        }
        .toggle-password:hover { background-color: rgba(90, 103, 216, 0.1); transform: scale(1.1); }
        
        .password-strength { margin-top: 0.5rem; height: 6px; background: #e2e8f0; border-radius: 3px; overflow: hidden; }
        .password-strength-bar { height: 100%; width: 0%; transition: all 0.3s; border-radius: 3px; }
        .strength-weak { background: #e53e3e; width: 25%; }
        .strength-fair { background: #ed8936; width: 50%; }
        .strength-good { background: #ecc94b; width: 75%; }
        .strength-strong { background: #48bb78; width: 100%; }
        .strength-text { font-size: 0.8rem; margin-top: 0.3rem; font-weight: 600; }
        .text-weak { color: #e53e3e; }
        .text-fair { color: #ed8936; }
        .text-good { color: #d69e2e; }
        .text-strong { color: #48bb78; }
        
        .password-rules { background: #f7fafc; padding: 0.8rem; border-radius: 8px; margin-top: 0.5rem; font-size: 0.85rem; }
        .password-rules ul { margin: 0; padding-left: 1.2rem; color: #4a5568; }
        .password-rules li { margin-bottom: 0.3rem; }
        .rule-valid { color: #48bb78; font-weight: 600; }
        .rule-invalid { color: #a0aec0; }
        
        .btn-registro {
            width: 100%; padding: 1rem; background: var(--azul-boton); color: white;
            border: none; border-radius: 10px; font-size: 1.1rem; font-weight: bold;
            cursor: pointer; transition: all 0.3s; margin-top: 1rem;
        }
        .btn-registro:hover {
            background: var(--azul-boton-hover); transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(90, 103, 216, 0.4);
        }
        .login-link { text-align: center; margin-top: 1.5rem; color: #718096; }
        .login-link a { color: var(--azul-boton); text-decoration: none; font-weight: 600; }
        .login-link a:hover { text-decoration: underline; }
        .alert-error { background: #fed7d7; border-left: 4px solid #e53e3e; color: #9b2c2c; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        .alert-exito { background: #c6f6d5; border-left: 4px solid #48bb78; color: #276749; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        
        @media (max-width: 600px) { .form-row { flex-direction: column; gap: 0; } .registro-container { padding: 1.5rem; } }
       
</style>
<?php require_once '../assets/diseno.php'; ?>
</head>
<body>
    <div class="registro-container">
        <div class="registro-header">
            <h1>🏡 Crear Cuenta</h1>
            <p>Únete a la comunidad de Villa Aloysius</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert-error"><?= $error ?></div>
        <?php endif; ?>

        <?php if (!empty($exito)): ?>
            <div class="alert-exito"><?= $exito ?></div>
            <div style="text-align: center; margin-top: 1rem;">
                <a href="login.php" style="color: var(--azul-boton); font-weight: bold;">Ir a Iniciar Sesión →</a>
            </div>
        <?php else: ?>

        <form method="POST" action="registro.php" id="registroForm">
            <div class="form-group">
                <label>Nombre <span class="required">*</span></label>
                <input type="text" name="nombre" required value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" placeholder="Tu nombre">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Apellido Paterno <span class="required">*</span></label>
                    <input type="text" name="apellido_paterno" required value="<?= htmlspecialchars($_POST['apellido_paterno'] ?? '') ?>" placeholder="Apellido paterno">
                </div>
                <div class="form-group">
                    <label>Apellido Materno</label>
                    <input type="text" name="apellido_materno" value="<?= htmlspecialchars($_POST['apellido_materno'] ?? '') ?>" placeholder="Apellido materno">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Teléfono <span class="required">*</span></label>
                    <input type="tel" name="telefono" required pattern="\d{10}" maxlength="10" value="<?= htmlspecialchars($_POST['telefono'] ?? '') ?>" placeholder="10 dígitos">
                </div>
                <div class="form-group">
                    <label>Religión</label>
                    <input type="text" name="religion" value="<?= htmlspecialchars($_POST['religion'] ?? '') ?>" placeholder="Ej. Católica, Cristiana...">
                </div>
            </div>

            <div class="form-group">
                <label>Correo electrónico <span class="required">*</span></label>
                <input type="email" name="correo" required value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>" placeholder="ejemplo@correo.com">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Facebook (Opcional)</label>
                    <input type="text" name="facebook" value="<?= htmlspecialchars($_POST['facebook'] ?? '') ?>" placeholder="URL o usuario">
                </div>
                <div class="form-group">
                    <label>Instagram (Opcional)</label>
                    <input type="text" name="instagram" value="<?= htmlspecialchars($_POST['instagram'] ?? '') ?>" placeholder="Usuario">
                </div>
            </div>

            <div class="form-group">
                <label>Nacionalidad <span class="required">*</span></label>
                <select name="nacionalidad" required>
                    <option value="">Selecciona tu país...</option>
                    <option value="Mexicana" <?= ($_POST['nacionalidad'] ?? '') === 'Mexicana' ? 'selected' : '' ?>>🇲🇽 Mexicana</option>
                    <option value="Estadounidense" <?= ($_POST['nacionalidad'] ?? '') === 'Estadounidense' ? 'selected' : '' ?>>🇺🇸 Estadounidense</option>
                    <option value="Canadiense" <?= ($_POST['nacionalidad'] ?? '') === 'Canadiense' ? 'selected' : '' ?>>🇨🇦 Canadiense</option>
                    <option value="Guatemalteca" <?= ($_POST['nacionalidad'] ?? '') === 'Guatemalteca' ? 'selected' : '' ?>>🇬🇹 Guatemalteca</option>
                    <option value="Hondureña" <?= ($_POST['nacionalidad'] ?? '') === 'Hondureña' ? 'selected' : '' ?>>🇭🇳 Hondureña</option>
                    <option value="Salvadoreña" <?= ($_POST['nacionalidad'] ?? '') === 'Salvadoreña' ? 'selected' : '' ?>>🇸🇻 Salvadoreña</option>
                    <option value="Nicaragüense" <?= ($_POST['nacionalidad'] ?? '') === 'Nicaragüense' ? 'selected' : '' ?>>🇳🇮 Nicaragüense</option>
                    <option value="Costarricense" <?= ($_POST['nacionalidad'] ?? '') === 'Costarricense' ? 'selected' : '' ?>>🇨🇷 Costarricense</option>
                    <option value="Panameña" <?= ($_POST['nacionalidad'] ?? '') === 'Panameña' ? 'selected' : '' ?>>🇵🇦 Panameña</option>
                    <option value="Cubana" <?= ($_POST['nacionalidad'] ?? '') === 'Cubana' ? 'selected' : '' ?>>🇨🇺 Cubana</option>
                    <option value="Colombiana" <?= ($_POST['nacionalidad'] ?? '') === 'Colombiana' ? 'selected' : '' ?>>🇨🇴 Colombiana</option>
                    <option value="Argentina" <?= ($_POST['nacionalidad'] ?? '') === 'Argentina' ? 'selected' : '' ?>>🇦🇷 Argentina</option>
                    <option value="Brasileña" <?= ($_POST['nacionalidad'] ?? '') === 'Brasileña' ? 'selected' : '' ?>>🇧🇷 Brasileña</option>
                    <option value="Chilena" <?= ($_POST['nacionalidad'] ?? '') === 'Chilena' ? 'selected' : '' ?>>🇨🇱 Chilena</option>
                    <option value="Peruana" <?= ($_POST['nacionalidad'] ?? '') === 'Peruana' ? 'selected' : '' ?>>🇵🇪 Peruana</option>
                    <option value="Española" <?= ($_POST['nacionalidad'] ?? '') === 'Española' ? 'selected' : '' ?>>🇪🇸 Española</option>
                    <option value="Francesa" <?= ($_POST['nacionalidad'] ?? '') === 'Francesa' ? 'selected' : '' ?>>🇫🇷 Francesa</option>
                    <option value="Alemana" <?= ($_POST['nacionalidad'] ?? '') === 'Alemana' ? 'selected' : '' ?>>🇩🇪 Alemana</option>
                    <option value="Italiana" <?= ($_POST['nacionalidad'] ?? '') === 'Italiana' ? 'selected' : '' ?>>🇮🇹 Italiana</option>
                    <option value="Británica" <?= ($_POST['nacionalidad'] ?? '') === 'Británica' ? 'selected' : '' ?>>🇬🇧 Británica</option>
                    <option value="Japonesa" <?= ($_POST['nacionalidad'] ?? '') === 'Japonesa' ? 'selected' : '' ?>>🇯🇵 Japonesa</option>
                    <option value="China" <?= ($_POST['nacionalidad'] ?? '') === 'China' ? 'selected' : '' ?>>🇨🇳 China</option>
                    <option value="Coreana" <?= ($_POST['nacionalidad'] ?? '') === 'Coreana' ? 'selected' : '' ?>>🇰🇷 Coreana</option>
                    <option value="Otra" <?= ($_POST['nacionalidad'] ?? '') === 'Otra' ? 'selected' : '' ?>>🌍 Otra</option>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Contraseña (8 caracteres) <span class="required">*</span></label>
                    <div class="password-container">
                        <input type="password" name="password" id="password" required minlength="8" maxlength="8" placeholder="••••••••">
                        <button type="button" class="toggle-password" onclick="togglePassword('password', 'eye1')">
                            <span id="eye1">👁️</span>
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="password-strength-bar" id="strengthBar"></div>
                    </div>
                    <div class="strength-text" id="strengthText"></div>
                    <div class="password-rules">
                        <ul>
                            <li id="rule-length" class="rule-invalid">✓ Exactamente 8 caracteres</li>
                            <li id="rule-upper" class="rule-invalid">✓ Al menos una MAYÚSCULA</li>
                            <li id="rule-lower" class="rule-invalid">✓ Al menos una minúscula</li>
                            <li id="rule-number" class="rule-invalid">✓ Al menos un número</li>
                            <li id="rule-special" class="rule-invalid">✓ Al menos un carácter especial (!@#$...)</li>
                        </ul>
                    </div>
                </div>
                <div class="form-group">
                    <label>Confirmar <span class="required">*</span></label>
                    <div class="password-container">
                        <input type="password" name="password_confirmar" id="password_confirmar" required minlength="8" maxlength="8" placeholder="••••••••">
                        <button type="button" class="toggle-password" onclick="togglePassword('password_confirmar', 'eye2')">
                            <span id="eye2">👁️</span>
                        </button>
                    </div>
                    <div class="strength-text" id="matchText" style="margin-top: 0.5rem;"></div>
                </div>
            </div>

            <button type="submit" class="btn-registro">Registrarme</button>
        </form>

        <div class="login-link">
            ¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a>
        </div>

        <?php endif; ?>
    </div>

    <script>
        function togglePassword(inputId, eyeId) {
            const input = document.getElementById(inputId);
            const eye = document.getElementById(eyeId);
            if (input.type === 'password') {
                input.type = 'text';
                eye.textContent = '🙈';
            } else {
                input.type = 'password';
                eye.textContent = '👁️';
            }
        }

        const passwordInput = document.getElementById('password');
        const confirmInput = document.getElementById('password_confirmar');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');
        const matchText = document.getElementById('matchText');

        const rules = {
            length: document.getElementById('rule-length'),
            upper: document.getElementById('rule-upper'),
            lower: document.getElementById('rule-lower'),
            number: document.getElementById('rule-number'),
            special: document.getElementById('rule-special')
        };

        passwordInput.addEventListener('input', function() {
            const value = this.value;
            let score = 0;
            const hasLength = value.length === 8;
            const hasUpper = /[A-Z]/.test(value);
            const hasLower = /[a-z]/.test(value);
            const hasNumber = /\d/.test(value);
            const hasSpecial = /[^a-zA-Z0-9]/.test(value);

            rules.length.className = hasLength ? 'rule-valid' : 'rule-invalid';
            rules.upper.className = hasUpper ? 'rule-valid' : 'rule-invalid';
            rules.lower.className = hasLower ? 'rule-valid' : 'rule-invalid';
            rules.number.className = hasNumber ? 'rule-valid' : 'rule-invalid';
            rules.special.className = hasSpecial ? 'rule-valid' : 'rule-invalid';

            if (hasLength) score++;
            if (hasUpper) score++;
            if (hasLower) score++;
            if (hasNumber) score++;
            if (hasSpecial) score++;

            strengthBar.className = 'password-strength-bar';
            if (value.length === 0) {
                strengthBar.style.width = '0%';
                strengthText.textContent = '';
            } else if (score <= 2) {
                strengthBar.classList.add('strength-weak');
                strengthText.textContent = '🔴 Débil';
                strengthText.className = 'strength-text text-weak';
            } else if (score === 3) {
                strengthBar.classList.add('strength-fair');
                strengthText.textContent = '🟠 Regular';
                strengthText.className = 'strength-text text-fair';
            } else if (score === 4) {
                strengthBar.classList.add('strength-good');
                strengthText.textContent = '🟡 Buena';
                strengthText.className = 'strength-text text-good';
            } else if (score === 5) {
                strengthBar.classList.add('strength-strong');
                strengthText.textContent = '🟢 Fuerte';
                strengthText.className = 'strength-text text-strong';
            }
            checkMatch();
        });

        confirmInput.addEventListener('input', checkMatch);

        function checkMatch() {
            const pass = passwordInput.value;
            const confirm = confirmInput.value;
            if (confirm.length === 0) {
                matchText.textContent = '';
            } else if (pass === confirm) {
                matchText.textContent = '✅ Las contraseñas coinciden';
                matchText.style.color = '#48bb78';
            } else {
                matchText.textContent = '❌ Las contraseñas NO coinciden';
                matchText.style.color = '#e53e3e';
            }
        }

        document.getElementById('registroForm').addEventListener('submit', function(e) {
            const password = passwordInput.value;
            const confirm = confirmInput.value;
            if (password.length !== 8) {
                e.preventDefault();
                alert('⚠️ La contraseña debe tener exactamente 8 caracteres.');
                return false;
            }
            if (password !== confirm) {
                e.preventDefault();
                alert('⚠️ Las contraseñas no coinciden.');
                return false;
            }
        });
    </script>
</body>
</html>