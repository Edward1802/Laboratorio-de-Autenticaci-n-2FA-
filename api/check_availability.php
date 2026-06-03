<?php
/**
 * API AJAX para validar disponibilidad de usuario y correo
 * Ubicación: /api/check_availability.php
 */

header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../classes/Sanitizar.php';

// Solo aceptar POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Obtener parámetros
$tipo = $_POST['tipo'] ?? ''; // 'usuario' o 'correo'
$valor = $_POST['valor'] ?? '';

// Validar entrada
if (empty($tipo) || empty($valor)) {
    echo json_encode([
        'disponible' => false,
        'mensaje' => 'Parámetros inválidos'
    ]);
    exit;
}

// Sanitizar según el tipo
if ($tipo === 'usuario') {
    $valor = Sanitizar::usuario($valor);
    if (strlen($valor) < 3) {
        echo json_encode([
            'disponible' => false,
            'mensaje' => 'El usuario debe tener al menos 3 caracteres'
        ]);
        exit;
    }
    $campo = 'usuario';
} elseif ($tipo === 'correo') {
    $valor = Sanitizar::correo($valor);
    if (empty($valor)) {
        echo json_encode([
            'disponible' => false,
            'mensaje' => 'El correo no es válido'
        ]);
        exit;
    }
    $campo = 'correo';
} else {
    echo json_encode([
        'disponible' => false,
        'mensaje' => 'Tipo de validación inválido'
    ]);
    exit;
}

// Consultar base de datos
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM usuarios WHERE $campo = ?");
    $stmt->execute([$valor]);
    $existe = $stmt->fetchColumn() > 0;

    if ($existe) {
        echo json_encode([
            'disponible' => false,
            'mensaje' => ucfirst($tipo) . ' ya está registrado'
        ]);
    } else {
        echo json_encode([
            'disponible' => true,
            'mensaje' => '✅ ' . ucfirst($tipo) . ' disponible'
        ]);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'disponible' => false,
        'mensaje' => 'Error en la base de datos'
    ]);
}
?>
