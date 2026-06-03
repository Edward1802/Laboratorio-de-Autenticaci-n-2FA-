<?php
// classes/Sanitizar.php
// Autores: Edward Magallon, Cristian Gonzalez

class Sanitizar {

    /**
     * Sanitiza texto general (nombre, apellido, etc.)
     * Elimina etiquetas HTML, espacios extremos y caracteres peligrosos.
     */
    public static function texto(string $valor): string {
        $valor = trim($valor);
        $valor = strip_tags($valor);
        $valor = htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
        // Eliminar secuencias de espacios múltiples
        $valor = preg_replace('/\s+/', ' ', $valor);
        return $valor;
    }

    /**
     * Sanitiza y valida un correo electrónico.
     * Retorna el correo limpio o cadena vacía si es inválido.
     */
    public static function correo(string $valor): string {
        $valor = trim($valor);
        $sanitizado = filter_var($valor, FILTER_SANITIZE_EMAIL);
        if (filter_var($sanitizado, FILTER_VALIDATE_EMAIL)) {
            return strtolower($sanitizado);
        }
        return '';
    }

    /**
     * Sanitiza un nombre de usuario.
     * Solo permite letras, números y guiones bajos.
     */
    public static function usuario(string $valor): string {
        $valor = trim($valor);
        // Eliminar todo lo que no sea alfanumérico o guión bajo
        $valor = preg_replace('/[^a-zA-Z0-9_]/', '', $valor);
        return strtolower($valor);
    }

    /**
     * Sanitiza un valor de tipo ENUM (sexo).
     * Solo permite los valores permitidos.
     */
    public static function sexo(string $valor): string {
        $permitidos = ['M', 'F', 'Otro'];
        $valor = trim(strtoupper($valor));
        // Normalizar "OTRO" → "Otro"
        if ($valor === 'OTRO') $valor = 'Otro';
        return in_array($valor, $permitidos) ? $valor : '';
    }

    /**
     * Sanitiza el secreto 2FA (Base32).
     * Valida que sea una cadena Base32 válida.
     */
    public static function secreto2fa(string $valor): string {
        $valor = trim(strtoupper($valor));
        if (preg_match('/^[A-Z2-7=]+$/', $valor)) {
            return $valor;
        }
        return '';
    }
}
