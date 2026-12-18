
<?php
session_start();

if (isset($_SESSION['usuario_id'])) {
    if ($_SESSION['usuario_rol'] === 'admin') {
        header("Location: principal.php");
    } else {
        header("Location: cliente.php");
    }
    exit;
}

$mensaje = "";

if (isset($_GET['error'])) {
    $mensaje = "No se pudo completar el registro. Comprueba los datos o si el correo ya existe.";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

    <div class="contenedor">
        <h1>Crear cuenta</h1>

        <?php if ($mensaje != ""): ?>
            <p class="mensaje">
                <?php echo htmlspecialchars($mensaje); ?>
            </p>
        <?php endif; ?>

        <form action="acciones/procesar_registro.php" method="POST">

            <label>Nombre completo</label>
            <input type="text" name="nombre" maxlength="100" required>

            <label>Teléfono</label>
            <input type="tel" name="telefono" maxlength="20" required>

            <label>Correo electrónico</label>
            <input type="email" name="correo" maxlength="150" required>

            <label>Contraseña</label>
            <input type="password" name="contrasena" minlength="8" required>

            <button type="submit">Registrarme</button>

        </form>

        <p>¿Ya tienes una cuenta?</p>
        <a href="index.php">Iniciar sesión</a>
    </div>

</body>
</html>
