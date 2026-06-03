<?php
// classes/Registrese.php
// Autores: Edward Magallon, Cristian Gonzalez

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/Sanitizar.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Sonata\GoogleAuthenticator\GoogleAuthenticator;

class Registrese {

    private PDO $db;
    private array $errores = [];
    private array $datos   = [];

    public function __construct() {
        $this->db = getDB();
    }

    /** Recibe y sanitiza los datos del formulario */
    public function procesarFormulario(array $post): void {
        $this->datos = [
            'nombre'   => Sanitizar::texto($post['nombre']   ?? ''),
            'apellido' => Sanitizar::texto($post['apellido'] ?? ''),
            'sexo'     => Sanitizar::sexo($post['sexo']      ?? ''),
            'usuario'  => Sanitizar::usuario($post['usuario'] ?? ''),
            'correo'   => Sanitizar::correo($post['correo']  ?? ''),
            'password' => $post['password']  ?? '',
            'password2'=> $post['password2'] ?? '',
        ];
    }

    /** Valida que todos los campos requeridos estén completos */
    public function validarCamposRequeridos(): bool {
        foreach (['nombre','apellido','sexo','usuario','correo','password'] as $campo) {
            if (empty($this->datos[$campo])) {
                $this->errores[] = "El campo '$campo' es requerido.";
            }
        }
        return empty($this->errores);
    }

    /** Valida que las contraseñas coincidan y cumplan longitud mínima */
    public function validarPassword(): bool {
        if ($this->datos['password'] !== $this->datos['password2']) {
            $this->errores[] = 'Las contraseñas no coinciden.';
            return false;
        }
        if (strlen($this->datos['password']) < 8) {
            $this->errores[] = 'La contraseña debe tener al menos 8 caracteres.';
            return false;
        }
        return true;
    }

    /** Verifica que el correo y el usuario no estén duplicados en la BD */
    public function validarDuplicados(): bool {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM usuarios WHERE correo = ? OR usuario = ?"
        );
        $stmt->execute([$this->datos['correo'], $this->datos['usuario']]);
        if ($stmt->fetchColumn() > 0) {
            $this->errores[] = 'El correo o usuario ya está registrado.';
            return false;
        }
        return true;
    }

    /** Genera el hash de la contraseña */
    public function generarHash(): string {
        return password_hash($this->datos['password'], PASSWORD_BCRYPT);
    }

    /** Genera el secreto 2FA */
    public function generarSecreto(): string {
        $ga = new GoogleAuthenticator();
        return $ga->generateSecret();
    }

    /** Inserta el nuevo usuario en la base de datos */
    public function guardarUsuario(string $hash, string $secreto): int {
        $stmt = $this->db->prepare(
            "INSERT INTO usuarios (nombre, apellido, sexo, usuario, correo, hash_password, secreto_2fa)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $this->datos['nombre'],
            $this->datos['apellido'],
            $this->datos['sexo'],
            $this->datos['usuario'],
            $this->datos['correo'],
            $hash,
            $secreto,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Crea una sesión 2FA en estado 'pendiente' */
    public function crearSesion2FA(int $usuarioId): string {
        $token = bin2hex(random_bytes(32));
        $stmt  = $this->db->prepare(
            "INSERT INTO sesiones_2fa (usuario_id, token, fase) VALUES (?, ?, 'pendiente')"
        );
        $stmt->execute([$usuarioId, $token]);
        return $token;
    }

    /** Retorna los errores acumulados */
    public function getErrores(): array {
        return $this->errores;
    }

    /** Retorna los datos sanitizados */
    public function getDatos(): array {
        return $this->datos;
    }
}
