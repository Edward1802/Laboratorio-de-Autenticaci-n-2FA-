<?php
// dashboard.php
// Autores: Edward Magallon, Cristian Gonzalez
session_start();
require_once __DIR__ . '/config/db.php';

// Verificar que el usuario esté autenticado Y que haya pasado el 2FA
if (empty($_SESSION['usuario_id']) || empty($_SESSION['2fa_verificado'])) {
    header('Location: login.php');
    exit;
}

$db     = getDB();
$userId = (int) $_SESSION['usuario_id'];

$stmt = $db->prepare("SELECT nombre, apellido, usuario, correo, sexo, fecha_sistema FROM usuarios WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Verificar que la fase en sesiones_2fa sea 'verificado'
$stmt2 = $db->prepare(
    "SELECT fase, creado_en FROM sesiones_2fa WHERE usuario_id = ? ORDER BY id DESC LIMIT 1"
);
$stmt2->execute([$userId]);
$sesion2fa = $stmt2->fetch();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard — Lab 2FA</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container" style="max-width:700px">

    <div class="nav-bar">
        <span class="nav-brand">🔐 Lab 2FA</span>
        <span class="nav-user">
            👤 <?= htmlspecialchars($user['usuario']) ?>
            &nbsp;|&nbsp;
            <a href="logout.php" style="color:var(--danger);text-decoration:none;font-size:.85rem;">Cerrar sesión</a>
        </span>
    </div>

    <div class="brand" style="text-align:left;margin-bottom:1.5rem;">
        <div class="brand-badge">✅ Autenticado</div>
        <h1 style="font-size:1.4rem;">Bienvenido, <?= htmlspecialchars($user['nombre']) ?></h1>
    </div>

    <!-- Alerta de sesión 2FA confirmada -->
    <?php if ($sesion2fa && $sesion2fa['fase'] === 'verificado'): ?>
    <div class="alert alert-success" style="margin-bottom:1.5rem;">
        🔑 Fase 2FA: <strong>verificado</strong> — Sesión confirmada el <?= htmlspecialchars($sesion2fa['creado_en']) ?>
    </div>
    <?php endif; ?>

    <!-- Datos del usuario -->
    <div class="card" style="margin-bottom:1.5rem;">
        <h2 style="font-size:1rem;margin-bottom:1rem;color:var(--muted);text-transform:uppercase;letter-spacing:.06em;">
            Datos del perfil
        </h2>
        <div class="dashboard-grid">
            <div class="stat-card">
                <h3>Nombre completo</h3>
                <p><?= htmlspecialchars($user['nombre'] . ' ' . $user['apellido']) ?></p>
            </div>
            <div class="stat-card">
                <h3>Usuario</h3>
                <p><?= htmlspecialchars($user['usuario']) ?></p>
            </div>
            <div class="stat-card">
                <h3>Correo</h3>
                <p style="font-size:.9rem;"><?= htmlspecialchars($user['correo']) ?></p>
            </div>
            <div class="stat-card">
                <h3>Sexo</h3>
                <p><?= htmlspecialchars($user['sexo']) ?></p>
            </div>
            <div class="stat-card">
                <h3>Registrado</h3>
                <p style="font-size:.85rem;"><?= htmlspecialchars($user['fecha_sistema']) ?></p>
            </div>
            <div class="stat-card">
                <h3>Estado 2FA</h3>
                <p style="color:var(--success);">✅ Activo</p>
            </div>
        </div>
    </div>

    <div style="display:flex;gap:1rem;flex-wrap:wrap;">
        <a href="hash_tool.php" class="btn btn-secondary" style="text-decoration:none;text-align:center;flex:1;">
            🔒 Herramienta de Hash
        </a>
        <a href="logout.php" class="btn btn-secondary" style="text-decoration:none;text-align:center;flex:1;color:var(--danger);">
            Cerrar sesión
        </a>
    </div>

</div>
</body>
</html>
