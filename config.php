<?php
// config.php
// Archivo de configuración de la base de datos

// 1. Configuración del entorno (desarrollo o producción)
// Poner en 'true' para ver errores detallados de PHP y SQL
// Poner en 'false' cuando el sistema esté en internet (producción)
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(0);
}

// 2. Credenciales de la Base de Datos
// (Reemplaza estos valores si los tuyos son diferentes)

define('DB_HOST', 'localhost');         // Servidor (suele ser 'localhost' o '127.0.0.1')
define('DB_NAME', 'sistema_ventas');    // El nombre de la base de datos que creamos
define('DB_USER', 'root');             // Usuario de MySQL (suele ser 'root')
define('DB_PASS', '');              // Contraseña de MySQL (suele estar vacía en XAMPP)
define('DB_CHARSET', 'utf8mb4');        // Codificación de caracteres

?>