
<?php

session_start();

if (
    !isset($_SESSION["usuario_id"]) ||
    !isset($_SESSION["usuario_rol"]) ||
    $_SESSION["usuario_rol"] !== "admin"
) {
    header("Location: index.php");
    exit;
}

require_once "config/conexion.php";

$nombre = htmlspecialchars(
    $_SESSION["usuario_nombre"] ?? "Administrador",
    ENT_QUOTES,
    "UTF-8"
);

$paginaActiva = "clientes";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: clientes.php?error=1");
    exit;
}

$sql = "SELECT * FROM clientes WHERE id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$cliente = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$cliente) {
    header("Location: clientes.php?error=1");
    exit;
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar cliente</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>

<div class="app-layout">

    <?php require_once "includes/menu.php"; ?>

    <main class="app-main">

        <div class="app-header">
            <div>
                <h1>Editar cliente</h1>
                <p>Modifica la información del cliente registrado.</p>
            </div>
        </div>

        <section class="seccion-panel">

            <h2>Información del cliente</h2>

            <form
                class="formulario-registro"
                action="acciones/actualizar_cliente.php"
                method="POST"
            >

                <input
                    type="hidden"
                    name="id"
                    value="<?php echo (int)$cliente["id"]; ?>"
                >

                <div class="campo-formulario">
                    <label>Nombre completo</label>

                    <input
                        type="text"
                        name="nombre"
                        maxlength="100"
                        value="<?php echo htmlspecialchars($cliente["nombre"]); ?>"
                        required
                    >
                </div>

                <div class="campo-formulario">
                    <label>Teléfono</label>

                    <input
                        type="tel"
                        name="telefono"
                        maxlength="20"
                        value="<?php echo htmlspecialchars($cliente["telefono"]); ?>"
                        required
                    >
                </div>

                <div class="campo-formulario campo-completo">
                    <label>Correo electrónico</label>

                    <input
                        type="email"
                        name="correo"
                        maxlength="150"
                        value="<?php echo htmlspecialchars($cliente["correo"] ?? ""); ?>"
                    >
                </div>

                <button type="submit" class="boton-guardar">
                    Guardar cambios
                </button>

                <a class="boton" href="clientes.php">
                    Cancelar
                </a>

            </form>

        </section>

    </main>

</div>

</body>
</html>
