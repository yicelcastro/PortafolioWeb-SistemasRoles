# Portafolio Web y Sistema de Control de Roles (SistemaRoles)

Aplicación web desarrollada en **PHP 8, MySQL (PDO), HTML5, CSS3 y JavaScript** que integra el portafolio profesional de **Yicel Castro** con gestión de sesiones, autenticación segura mediante **bcrypt**, control de acceso basado en roles (**Administrador** y **Usuario estándar**), protección de rutas con `middleware.php` y envío de correos mediante **PHPMailer**.

## Requisitos y Dependencias

* PHP 8.x con extensión PDO para MySQL.
* Servidor MySQL / MariaDB.
* **Composer** (dependencias definidas en `composer.json` y `composer.lock`).
  * `phpmailer/phpmailer`: librería para el envío de correos electrónicos.

## Variables de Entorno

Para ejecutar el proyecto en producción, crea un archivo `.env` en la raíz del proyecto con la siguiente estructura (este archivo está excluido de Git mediante `.gitignore`):

```env
DB_HOST=tu_host_mysql
DB_PORT=3306
DB_NAME=nombre_base_datos
DB_USER=usuario_mysql
DB_PASS=tu_contraseña