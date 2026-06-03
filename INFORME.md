# Informe de Proyecto: Laboratorio 2FA

## Autores
- **Edward Magallon**
- **Cristian Gonzalez**

---

## Descripción del Proyecto

Sistema de autenticación de dos factores (2FA) desarrollado en PHP utilizando Google Authenticator. El proyecto implementa un flujo seguro de registro, login y verificación de código TOTP.

---

## Archivos Documentados

Se han agregado los nombres de los autores (Edward Magallon y Cristian Gonzalez) como comentarios en los siguientes documentos importantes del proyecto:

### 1. **verify_2fa.php**
- Archivo de verificación de códigos 2FA
- Fase: Solicitar y verificar el código QR
- Gestiona la validación del código TOTP ingresado por el usuario

### 2. **login.php**
- Módulo de autenticación de usuarios
- Valida credenciales e inicia el flujo 2FA
- Implementa protección CSRF

### 3. **register.php**
- Módulo de registro de nuevos usuarios
- Genera el código QR para Google Authenticator
- Almacena el secreto 2FA en la base de datos

### 4. **dashboard.php**
- Panel de control principal del usuario autenticado
- Requiere verificación exitosa de 2FA
- Acceso restringido a usuarios autenticados

### 5. **CSRFProtection.php**
- Clase de protección contra ataques CSRF
- Versión 2.0 - Actualizada y mejorada
- Genera, valida y regenera tokens de seguridad

### 6. **classes/Registrese.php**
- Clase principal de registro de usuarios
- Maneja la lógica de creación de cuentas
- Integración con Google Authenticator

### 7. **classes/Sanitizar.php**
- Clase de sanitización de datos
- Previene inyección de código malicioso
- Valida y limpia entrada de usuarios

---

## Componentes Externos Utilizados

- **Sonata Google Authenticator**: Generación y validación de códigos TOTP
- **Endroid QR Code**: Generación de códigos QR para configuración de 2FA
- **Bacon QR Code**: Librería alternativa de QR
- **DasRID Enum**: Utilidades de enumeraciones

---

## Características de Seguridad

✅ Autenticación de dos factores (2FA)  
✅ Protección CSRF con tokens  
✅ Sanitización de datos de entrada  
✅ Manejo seguro de sesiones  
✅ Códigos TOTP con Google Authenticator  
✅ Generación de códigos QR para configuración  

---

## Estructura de Base de Datos

- Tabla: `usuarios` - Almacena información de usuarios y secretos 2FA
- Tabla: `sesiones_2fa` - Gestiona el estado de verificación 2FA

---

## Flujo de Autenticación

```
1. Usuario accede a login.php
   ↓
2. Ingresa credenciales
   ↓
3. Si es correcto → sesión pendiente de 2FA
   ↓
4. Accede a verify_2fa.php
   ↓
5. Ingresa código de Google Authenticator
   ↓
6. Si es válido → acceso a dashboard.php
   ↓
7. Sesión completamente autenticada
```

---

## Fecha de Documentación
**3 de Junio de 2026**

---

*Este informe documenta los módulos principales del sistema 2FA y los autores responsables del proyecto.*
