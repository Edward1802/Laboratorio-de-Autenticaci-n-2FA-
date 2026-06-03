<?php
// verify_2fa.php  — Fase: solicitar y verificar el código QR
// Autores: Edward Magallon, Cristian Gonzalez
session_start();

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/CSRFProtection.php';

use Sonata\GoogleAuthenticator\GoogleAuthenticator;

// Debe venir de un registro reciente con fase pendiente
if (empty($_SESSION['2fa_user_id']) || ($_SESSION['2fa_fase'] ?? '') !== 'pendiente') {
    header('Location: login.php');
    exit;
}

// ── Generar token CSRF ──────────────────────────
CSRFProtection::generarToken();

$error  = '';
$exito  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ── Validar token CSRF ───────────────────────────────────
    if (!CSRFProtection::validarToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token CSRF inválido. Recarga la página e intenta de nuevo.';
    } else {
        $codigo    = trim($_POST['codigo'] ?? '');
        $db        = getDB();
        $usuarioId = (int) $_SESSION['2fa_user_id'];

    // Obtener secreto del usuario
    $stmt = $db->prepare("SELECT secreto_2fa FROM usuarios WHERE id = ?");
    $stmt->execute([$usuarioId]);
    $row  = $stmt->fetch();

        if ($row) {
            $ga = new GoogleAuthenticator();
            if ($ga->checkCode($row['secreto_2fa'], $codigo)) {

                // ── Marcar sesión 2FA como verificada ──────────────
                $db->prepare(
                    "UPDATE sesiones_2fa SET fase = 'verificado' WHERE token = ?"
                )->execute([$_SESSION['2fa_token']]);

                // ── Crear segunda sesión para confirmar éxito ──────
                $_SESSION['2fa_fase']       = 'verificado';
                $_SESSION['2fa_verificado'] = true;
                $_SESSION['usuario_id']     = $usuarioId;

                // Regenerar token CSRF
                CSRFProtection::regenerarToken();

                $exito = true;
            } else {
                $error = 'Código incorrecto. Intenta de nuevo.';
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
    <title>Verificar 2FA — Lab 2FA</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="brand">
        <div class="brand-badge">🔑 Verificación</div>
        <h1>Verificar código 2FA</h1>
        <p>Ingresa el código de 6 dígitos de Google Authenticator</p>
    </div>

    <div class="card">
        <?php if ($exito): ?>
            <div class="alert alert-success">
                ✅ Código verificado correctamente. Tu cuenta está activa.
            </div>
            <p style="color:var(--muted);font-size:.9rem;margin-bottom:1.5rem;text-align:center;">
                La fase de autenticación de dos factores fue exitosa.<br>
                Sesión confirmada como <strong style="color:var(--success)">verificado</strong>.
            </p>
            <a href="dashboard.php" class="btn btn-primary" style="text-decoration:none;text-align:center;">
                Ir al Dashboard →
            </a>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="verify_2fa.php">
                <?php echo CSRFProtection::campoHidden(); ?>
                <div class="form-group">
                    <label for="codigo">Código TOTP</label>
                    <input type="text" id="codigo" name="codigo"
                           class="otp-input"
                           maxlength="6" pattern="\d{6}"
                           placeholder="000000"
                           autocomplete="one-time-code"
                           inputmode="numeric" required>
                </div>
                <button type="submit" class="btn btn-primary">Verificar →</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="card-footer">
        <a href="login.php">← Volver al login</a>
    </div>
</div>
</body>
</html>
