<?php
// login.php
require 'conexion.php';
session_start(); // Iniciar la sesión

$error_login = '';

// 1. Si el usuario ya está logueado, redirigir al index
if (isset($_SESSION['id_usuario'])) {
    header('Location: index.php');
    exit;
}

// 2. Procesar el formulario de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = $_POST['admin'];
    $password = $_POST['1234'];

    try {
        // 3. Buscar al usuario en la BD
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ?");
        $stmt->execute([$usuario]);
        $user = $stmt->fetch();

        // 4. Verificar la contraseña
        // password_verify() compara la contraseña '1234' con el hash en la BD
        if ($user && password_verify($password, $user['password_hash'])) {
            
            // ¡Contraseña correcta! Guardamos los datos en la sesión
            $_SESSION['id_usuario'] = $user['id'];
            $_SESSION['nombre_usuario'] = $user['nombre_completo'];
            $_SESSION['rol'] = $user['rol']; // 'admin' o 'vendedor'
            
            // 5. Redirigir al menú principal
            header('Location: index.php');
            exit;

        } else {
            // Error de credenciales
            $error_login = 'Usuario o contraseña incorrectos.';
        }
    } catch (\PDOException $e) {
        // --- AQUÍ ESTABA EL ERROR ---
        // Se corrigió el error de sintaxis (una 'T' sobrante)
        $error_login = 'Error de base de datos: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - sistema_ventas</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-container { background: #fff; padding: 2.5rem; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 300px; text-align: center; }
        h1 { margin-top: 0; color: #333; }
        .form-group { margin-bottom: 15px; text-align: left; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn-login { background-color: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 1em; }
        .error { color: #dc3545; background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 5px; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="login-container">
        <h1>Iniciar Sesión</h1>
        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="usuario">Usuario:</label>
                <input type="text" id="usuario" name="usuario" required>
            </div>
            <div class="form-group">
                <label for="password">Contraseña:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn-login">Ingresar</button>
        </form>

        <?php if ($error_login): ?>
            <div class="error"><?php echo $error_login; ?></div>
        <?php endif; ?>
    </div>
</body>
</html>