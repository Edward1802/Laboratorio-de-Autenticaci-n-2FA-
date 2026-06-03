<?php
// register.php
// Autores: Edward Magallon, Cristian Gonzalez
session_start();

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/classes/Registrese.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/CSRFProtection.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Sonata\GoogleAuthenticator\GoogleAuthenticator;
use Sonata\GoogleAuthenticator\GoogleQrUrl;

// ── Generar token CSRF ──────────────────────────
CSRFProtection::generarToken();

$errores   = [];
$exito     = false;
$qrDataUri = null;
$secreto   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ── Validar token CSRF ───────────────────────────────────
    if (!CSRFProtection::validarToken($_POST['csrf_token'] ?? '')) {
        $errores[] = 'Token CSRF inválido. Recarga la página e intenta de nuevo.';
    } else {

        $reg = new Registrese();
        $reg->procesarFormulario($_POST);

        if ($reg->validarCamposRequeridos() && $reg->validarPassword() && $reg->validarDuplicados()) {

            $hash    = $reg->generarHash();
            $secreto = $reg->generarSecreto();
            $userId  = $reg->guardarUsuario($hash, $secreto);

            // ── Crear sesión 2FA (fase pendiente) ───────────
            $token2fa = $reg->crearSesion2FA($userId);
            $_SESSION['2fa_user_id']    = $userId;
            $_SESSION['2fa_token']      = $token2fa;
            $_SESSION['2fa_fase']       = 'pendiente';
            $_SESSION['usuario_nombre'] = $reg->getDatos()['usuario'];

            // ── Generar QR ───────
            $ga      = new GoogleAuthenticator();
            $otpAuth = 'otpauth://totp/Lab2FA:' . urlencode($reg->getDatos()['usuario']) 
             . '?secret=' . $secreto . '&issuer=Lab2FA';
            $qrDataUri = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' 
         . urlencode($otpAuth);
           
            $exito   = true;
            // Regenerar token CSRF
            CSRFProtection::regenerarToken();

        } else {
            $errores = $reg->getErrores();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registro — Lab 2FA</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/validate-register.js" defer></script>
</head>
<body>
<div class="container">
    <div class="brand">
        <div class="brand-badge">🔐 2FA Auth Lab</div>
        <h1>Crear cuenta</h1>
        <p>Completa los datos para registrarte</p>
    </div>

    <div class="card">

        <?php if (!empty($errores)): ?>
            <div class="alert alert-error">
                <?php foreach ($errores as $e): ?>
                    <div>• <?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($exito): ?>
            <!-- ── Mostrar QR ── -->
            <div class="alert alert-success">✅ Usuario creado. Escanea el QR con Google Authenticator.</div>
            <div class="qr-box">
                <img src="<?= $qrDataUri ?>" alt="QR 2FA">
            </div>
            <p style="font-size:.85rem;color:var(--muted);text-align:center;margin-bottom:.5rem;">
                O ingresa el secreto manualmente:
            </p>
            <div class="secret-display"><?= htmlspecialchars($secreto) ?></div>
            <a href="verify_2fa.php" class="btn btn-primary" style="text-decoration:none;text-align:center;">
                Continuar → Verificar código
            </a>

        <?php else: ?>
        <!-- ── Formulario de Registro ── -->
        <form id="formRegistro" method="POST" action="register.php" novalidate>
            <?php echo CSRFProtection::campoHidden(); ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre"
                           value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>"
                           required autocomplete="off">
                    <div class="field-error" id="err-nombre"></div>
                </div>
                <div class="form-group">
                    <label for="apellido">Apellido</label>
                    <input type="text" id="apellido" name="apellido"
                           value="<?= htmlspecialchars($_POST['apellido'] ?? '') ?>"
                           required autocomplete="off">
                    <div class="field-error" id="err-apellido"></div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="usuario">Usuario</label>
                    <input type="text" id="usuario" name="usuario"
                           value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>"
                           required autocomplete="off">
                    <div class="field-error" id="err-usuario"></div>
                </div>
                <div class="form-group">
                    <label for="sexo">Sexo</label>
                    <select id="sexo" name="sexo" required>
                        <option value="">— Seleccionar —</option>
                        <option value="M"    <?= (($_POST['sexo'] ?? '') === 'M')    ? 'selected' : '' ?>>Masculino</option>
                        <option value="F"    <?= (($_POST['sexo'] ?? '') === 'F')    ? 'selected' : '' ?>>Femenino</option>
                        <option value="Otro" <?= (($_POST['sexo'] ?? '') === 'Otro') ? 'selected' : '' ?>>Otro</option>
                    </select>
                    <div class="field-error" id="err-sexo"></div>
                </div>
            </div>

            <div class="form-group">
                <label for="correo">Correo electrónico</label>
                <input type="email" id="correo" name="correo"
                       value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>"
                       placeholder="example@gmail.com" required autocomplete="off">
                <div class="field-error" id="err-correo"></div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password"
                           placeholder="Mín. 8 caracteres" required autocomplete="off">
                    <div class="field-error" id="err-password"></div>
                </div>
                <div class="form-group">
                    <label for="password2">Confirmar contraseña</label>
                    <input type="password" id="password2" name="password2"
                           placeholder="Repetir contraseña" required autocomplete="off">
                    <div class="field-error" id="err-password2"></div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Registrarse →</button>
        </form>
        <?php endif; ?>

    </div><!-- .card -->

    <div class="card-footer">
        ¿Ya tienes cuenta? <a href="login.php">Iniciar sesión</a>
    </div>
</div><!-- .container -->

<script>
// ── Validaciones del lado del frontend ──────────────────────
const form = document.getElementById('formRegistro');
if (form) {
    const show = (id, msg) => { document.getElementById(id).textContent = msg; };
    const clear = (id) => { document.getElementById(id).textContent = ''; };
    const markError = (el) => el.classList.add('error');
    const clearError = (el) => el.classList.remove('error');

    // Validación en tiempo real: usuario (solo alfanumérico y _)
    document.getElementById('usuario').addEventListener('input', function() {
        if (!/^[a-zA-Z0-9_]+$/.test(this.value) && this.value !== '') {
            show('err-usuario', 'Solo letras, números y guiones bajos.');
            markError(this);
        } else {
            clear('err-usuario');
            clearError(this);
        }
    });

    // Validación en tiempo real: correo
    document.getElementById('correo').addEventListener('blur', function() {
        const regex = /^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/;
        if (!regex.test(this.value)) {
            show('err-correo', 'Ingresa un correo electrónico válido.');
            markError(this);
        } else {
            clear('err-correo');
            clearError(this);
        }
    });

    // Validación en tiempo real: contraseñas coinciden
    document.getElementById('password2').addEventListener('input', function() {
        const p1 = document.getElementById('password').value;
        if (this.value !== p1) {
            show('err-password2', 'Las contraseñas no coinciden.');
            markError(this);
        } else {
            clear('err-password2');
            clearError(this);
        }
    });

    // Validación al submit
    form.addEventListener('submit', function(e) {
        let valido = true;

        const campos = ['nombre','apellido','usuario','correo','password'];
        campos.forEach(id => {
            const el = document.getElementById(id);
            if (!el.value.trim()) {
                show('err-' + id, 'Este campo es requerido.');
                markError(el);
                valido = false;
            }
        });

        const sexo = document.getElementById('sexo');
        if (!sexo.value) {
            show('err-sexo', 'Selecciona una opción.');
            markError(sexo);
            valido = false;
        }

        const p1 = document.getElementById('password');
        if (p1.value.length > 0 && p1.value.length < 8) {
            show('err-password', 'Mínimo 8 caracteres.');
            markError(p1);
            valido = false;
        }

        if (!valido) e.preventDefault();
    });
}
</script>
</body>
</html>
