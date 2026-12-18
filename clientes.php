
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

$sql = "SELECT * FROM clientes ORDER BY id DESC";
$resultado = $conexion->query($sql);

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de clientes</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>

<div class="app-layout">

    <?php require_once "includes/menu.php"; ?>

    <main class="app-main">

        <div class="app-header">
            <div>
                <h1>Administración de clientes</h1>
                <p>Registra, consulta y administra los clientes de la barbería.</p>
            </div>
        </div>

        <?php if (isset($_GET["guardado"])): ?>
            <p class="mensaje">Cliente registrado correctamente.</p>
        <?php endif; ?>

        <?php if (isset($_GET["eliminado"])): ?>
            <p class="mensaje">Cliente eliminado correctamente.</p>
        <?php endif; ?>

        <?php if (isset($_GET["actualizado"])): ?>
            <p class="mensaje">Cliente actualizado correctamente.</p>
        <?php endif; ?>

        <?php if (isset($_GET["error"])): ?>
            <p class="mensaje">No se pudo completar la operación. Revisa los datos.</p>
        <?php endif; ?>


        <!-- FORMULARIO PARA AGREGAR CLIENTES -->

        <section class="seccion-panel">

            <h2>Agregar cliente</h2>

            <form
                class="formulario-registro"
                action="acciones/guardar_cliente.php"
                method="POST"
            >

                <div class="campo-formulario">
                    <label>Nombre completo</label>

                    <input
                        type="text"
                        name="nombre"
                        maxlength="100"
                        placeholder="Ingrese el nombre del cliente"
                        required
                    >
                </div>

                <div class="campo-formulario">
                    <label>Teléfono</label>

                    <input
                        type="tel"
                        name="telefono"
                        maxlength="20"
                        placeholder="Ingrese el teléfono"
                        required
                    >
                </div>

                <div class="campo-formulario campo-completo">
                    <label>Correo electrónico (opcional)</label>

                    <input
                        type="email"
                        name="correo"
                        maxlength="150"
                        placeholder="Ingrese el correo electrónico"
                    >
                </div>

                <button type="submit" class="boton-guardar">
                    Guardar cliente
                </button>

            </form>

        </section>


        <!-- LISTADO DE CLIENTES -->

        <section class="seccion-panel">

            <h2>Clientes registrados</h2>

            <div class="registros-lista">

                <?php if ($resultado && $resultado->num_rows > 0): ?>

                    <?php while ($cliente = $resultado->fetch_assoc()): ?>

                        <div class="registro-card">

                            <h3>
                                <?php echo htmlspecialchars($cliente["nombre"]); ?>
                            </h3>

                            <p>
                                <strong>Teléfono:</strong>
                                <?php echo htmlspecialchars($cliente["telefono"]); ?>
                            </p>

                            <p>
                                <strong>Correo:</strong>
                                <?php echo htmlspecialchars($cliente["correo"] ?? "No registrado"); ?>
                            </p>

                            <div class="acciones-registro">

                                <a
                                    class="boton"
                                    href="editar_cliente.php?id=<?php echo (int)$cliente["id"]; ?>"
                                >
                                    Editar cliente
                                </a>

                                <form
                                    action="acciones/eliminar_cliente.php"
                                    method="POST"
                                    onsubmit="return confirm('¿Seguro que deseas eliminar este cliente?');"
                                >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?php echo (int)$cliente["id"]; ?>"
                                    >

                                    <button type="submit" class="boton-eliminar">
                                        Eliminar cliente
                                    </button>

                                </form>

                            </div>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p>Aún no hay clientes registrados.</p>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>

</body>
</html>
