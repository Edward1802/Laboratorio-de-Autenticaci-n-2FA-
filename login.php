<?php
// login.php
// Autores: Edward Magallon, Cristian Gonzalez
session_start();

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/classes/Sanitizar.php';
require_once __DIR__ . '/CSRFProtection.php';

use Sonata\GoogleAuthenticator\GoogleAuthenticator;

// Generar token CSRF
CSRFProtection::generarToken();

$errores = [];
$fase    = $_SESSION['login_fase'] ?? 'credenciales';  // 'credenciales' | 'otp'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validar CSRF
    if (!CSRFProtection::validarToken($_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token CSRF inválido.';
    } else {

        $db = getDB();

        // ── FASE 1: verificar usuario + contraseña ───────────
        if ($fase === 'credenciales') {
            $usuario = Sanitizar::usuario($_POST['usuario'] ?? '');
            $pass    = $_POST['password'] ?? '';

            if (empty($usuario) || empty($pass)) {
                $errores[] = 'Completa todos los campos.';
            } else {
                $stmt = $db->prepare("SELECT id, hash_password, secreto_2fa FROM usuarios WHERE usuario = ?");
                $stmt->execute([$usuario]);
                $row  = $stmt->fetch();

                if ($row && password_verify($pass, $row['hash_password'])) {
                    // Contraseña OK → pasar a fase OTP
                    $_SESSION['login_fase']    = 'otp';
                    $_SESSION['login_user_id'] = $row['id'];
                    $_SESSION['login_secreto'] = $row['secreto_2fa'];
                    CSRFProtection::regenerarToken();
                    $fase = 'otp';
                } else {
                    $errores[] = 'Usuario o contraseña incorrectos.';
                }
            }

        // ── FASE 2: verificar código OTP ─────────────────────
        } elseif ($fase === 'otp') {
            $codigo = trim($_POST['codigo'] ?? '');
            $ga     = new GoogleAuthenticator();

            if ($ga->checkCode($_SESSION['login_secreto'], $codigo)) {
                // OTP OK → sesión autenticada completamente
                $userId = (int) $_SESSION['login_user_id'];

                // Guardar sesión 2FA como verificada
                $token = bin2hex(random_bytes(32));
                $db->prepare(
                    "INSERT INTO sesiones_2fa (usuario_id, token, fase) VALUES (?, ?, 'verificado')"
                )->execute([$userId, $token]);

                $_SESSION['usuario_id']     = $userId;
                $_SESSION['2fa_verificado'] = true;
                $_SESSION['2fa_fase']       = 'verificado';

                unset($_SESSION['login_fase'], $_SESSION['login_user_id'], $_SESSION['login_secreto']);

                header('Location: dashboard.php');
                exit;
            } else {
                $errores[] = 'Código 2FA incorrecto. Intenta de nuevo.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión — Lab 2FA</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="brand">
        <div class="brand-badge">🔐 2FA Auth Lab</div>
        <h1>Iniciar sesión</h1>
        <p><?= $fase === 'otp' ? 'Ingresa el código de Google Authenticator' : 'Accede a tu cuenta' ?></p>
    </div>

    <div class="card">
        <?php if (!empty($errores)): ?>
            <div class="alert alert-error">
                <?php foreach ($errores as $e): ?>
                    <div>• <?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <?php echo CSRFProtection::campoHidden(); ?>

            <?php if ($fase === 'credenciales'): ?>
                <div class="form-group">
                    <label for="usuario">Usuario</label>
                    <input type="text" id="usuario" name="usuario"
                           placeholder="tu_usuario" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password"
                           placeholder="••••••••" required autocomplete="off">
                </div>
                <button type="submit" class="btn btn-primary">Continuar →</button>

            <?php else: ?>
                <p style="color:var(--muted);font-size:.88rem;margin-bottom:1.2rem;text-align:center;">
                    🔑 Paso 2 de 2 — Abre Google Authenticator y escribe el código
                </p>
                <div class="form-group">
                    <label for="codigo">Código TOTP</label>
                    <input type="text" id="codigo" name="codigo"
                           class="otp-input"
                           maxlength="6" pattern="\d{6}"
                           placeholder="000000"
                           inputmode="numeric"
                           autocomplete="one-time-code" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary">Verificar →</button>
                <a href="login.php?reset=1" class="btn btn-secondary" style="text-decoration:none;text-align:center;margin-top:.75rem;display:block;">
                    ← Volver
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card-footer">
        ¿No tienes cuenta? <a href="register.php">Regístrate</a>
        &nbsp;|&nbsp; <a href="hash_tool.php">Herramienta de Hash</a>
    </div>
</div>

<?php
// Resetear fase si se pide
if (isset($_GET['reset'])) {
    unset($_SESSION['login_fase'], $_SESSION['login_user_id'], $_SESSION['login_secreto']);
    header('Location: login.php');
    exit;
}
?>
</body>
</html>
