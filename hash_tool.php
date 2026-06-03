<?php
// hash_tool.php — Interfaz para generar el hash y validarlo
session_start();

require_once __DIR__ . '/CSRFProtection.php';

// ── Generar token CSRF ──────────────────────────
CSRFProtection::generarToken();

$hashGenerado  = '';
$validacionMsg = '';
$validacionOk  = null;
$error_csrf    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ── Validar token CSRF ───────────────────────────────────
    if (!CSRFProtection::validarToken($_POST['csrf_token'] ?? '')) {
        $error_csrf = 'Token CSRF inválido. Recarga la página e intenta de nuevo.';
    } elseif (isset($_POST['accion'])) {

        if ($_POST['accion'] === 'generar') {
            $texto = $_POST['texto'] ?? '';
            if (!empty(trim($texto))) {
                $hashGenerado = password_hash($texto, PASSWORD_BCRYPT);
            }
        }

        if ($_POST['accion'] === 'validar') {
            $texto = $_POST['texto_validar'] ?? '';
            $hash  = $_POST['hash_validar']  ?? '';
            if (!empty($texto) && !empty($hash)) {
                $validacionOk  = password_verify($texto, $hash);
                $validacionMsg = $validacionOk
                    ? '✅ El texto coincide con el hash.'
                    : '❌ El texto NO coincide con el hash.';
            }
        }

        // Regenerar token CSRF después de procesar
        CSRFProtection::regenerarToken();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Herramienta de Hash — Lab 2FA</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container" style="max-width:540px">
    <div class="brand">
        <div class="brand-badge">🔒 Hash Tool</div>
        <h1>Herramienta de Hash</h1>
        <p>Genera y valida hashes con bcrypt</p>
    </div>

    <?php if ($error_csrf): ?>
    <div class="alert alert-error" style="margin-bottom:1.5rem;">
        <?= htmlspecialchars($error_csrf) ?>
    </div>
    <?php endif; ?>

    <!-- Generar hash -->
    <div class="card" style="margin-bottom:1.5rem;">
        <h2 style="font-size:.9rem;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:1rem;">
            Generar hash
        </h2>
        <form method="POST" action="hash_tool.php">
            <?php echo CSRFProtection::campoHidden(); ?>
            <input type="hidden" name="accion" value="generar">
            <div class="form-group">
                <label for="texto">Texto a hashear</label>
                <input type="text" id="texto" name="texto" placeholder="mi_contraseña123" required>
            </div>
            <button type="submit" class="btn btn-primary">Generar →</button>
        </form>

        <?php if ($hashGenerado): ?>
            <div style="margin-top:1.2rem;">
                <p style="font-size:.8rem;color:var(--muted);margin-bottom:.4rem;">Hash generado (bcrypt):</p>
                <div class="hash-display"><?= htmlspecialchars($hashGenerado) ?></div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Validar hash -->
    <div class="card" style="margin-bottom:1.5rem;">
        <h2 style="font-size:.9rem;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:1rem;">
            Validar hash
        </h2>
        <form method="POST" action="hash_tool.php">
            <?php echo CSRFProtection::campoHidden(); ?>
            <input type="hidden" name="accion" value="validar">
            <div class="form-group">
                <label for="texto_validar">Texto original</label>
                <input type="text" id="texto_validar" name="texto_validar"
                       placeholder="mi_contraseña123" required>
            </div>
            <div class="form-group">
                <label for="hash_validar">Hash a comparar</label>
                <input type="text" id="hash_validar" name="hash_validar"
                       placeholder='$2y$10$...' required>
            </div>
            <button type="submit" class="btn btn-primary">Validar →</button>
        </form>

        <?php if ($validacionMsg): ?>
            <div class="alert <?= $validacionOk ? 'alert-success' : 'alert-error' ?>" style="margin-top:1.2rem;">
                <?= htmlspecialchars($validacionMsg) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card-footer">
        <a href="login.php">← Volver al login</a>
        <?php if (!empty($_SESSION['usuario_id'])): ?>
            &nbsp;|&nbsp; <a href="dashboard.php">Dashboard</a>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
