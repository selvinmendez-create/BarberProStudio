<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$mensaje = "";

if (isset($_GET['registro'])) {
    $mensaje = "¡Cuenta creada correctamente! Ahora puedes iniciar sesión.";
}

if (isset($_GET['error'])) {
    $mensaje = "Correo o contraseña incorrectos.";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

    <div class="contenedor">
        <h1>Iniciar sesión</h1>

        <?php if ($mensaje != ""): ?>
            <p class="mensaje"><?php echo htmlspecialchars($mensaje); ?></p>
        <?php endif; ?>

        <form action="acciones/procesar_login.php" method="POST">

            <label>Correo electrónico</label>
            <input type="email" name="correo" required>

            <label>Contraseña</label>
            <input type="password" name="contrasena" required>

            <button type="submit">Ingresar</button>

        </form>

        <p>¿No tienes una cuenta?</p>
        <a href="registro.php">Registrarse</a>
    </div>

</body>
</html>
