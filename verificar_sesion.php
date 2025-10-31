<?php
// verificar_sesion.php

// 1. Reanudar la sesión que ya debería existir (iniciada en login.php)
session_start();

// 2. Comprobar si las variables de sesión clave NO están definidas
if (!isset($_SESSION['id_usuario']) || !isset($_SESSION['nombre_usuario'])) {
    
    // 3. Si no existen, el usuario no ha iniciado sesión.
    
    // (Opcional) Guardar un mensaje de error para mostrar en el login
    $_SESSION['error_login'] = "Acceso denegado. Por favor, inicie sesión.";
    
    // 4. Redirigir al usuario de vuelta a la página de login
    header('Location: login.php');
    
    // 5. Detener la ejecución de la página actual (ej. index.php)
    // Esto es crucial para que no se muestre nada más.
    exit;
}

// Si el script llega hasta aquí, significa que el usuario SÍ tiene una sesión válida.
// La página que incluyó este archivo (index.php) continuará cargándose normalmente.
?>