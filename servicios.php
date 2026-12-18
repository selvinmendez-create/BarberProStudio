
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

$paginaActiva = "servicios";

$sql = "SELECT * FROM servicios ORDER BY id DESC";
$resultado = $conexion->query($sql);

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de servicios</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>

<div class="app-layout">

    <?php require_once "includes/menu.php"; ?>

    <main class="app-main">

        <div class="app-header">
            <div>
                <h1>Administración de servicios</h1>
                <p>Administra los tipos de corte y sus precios.</p>
            </div>
        </div>

        <?php if (isset($_GET["guardado"])): ?>
            <p class="mensaje">Servicio registrado correctamente.</p>
        <?php endif; ?>

        <?php if (isset($_GET["actualizado"])): ?>
            <p class="mensaje">Servicio actualizado correctamente.</p>
        <?php endif; ?>

        <?php if (isset($_GET["estado"])): ?>
            <p class="mensaje">Estado del servicio actualizado correctamente.</p>
        <?php endif; ?>

        <?php if (isset($_GET["error"])): ?>
            <p class="mensaje">No se pudo completar la operación. Revisa los datos.</p>
        <?php endif; ?>


        <!-- FORMULARIO PARA REGISTRAR SERVICIOS -->

        <section class="seccion-panel">

            <h2>Agregar nuevo servicio</h2>

            <form
                class="formulario-registro"
                action="acciones/guardar_servicio.php"
                method="POST"
            >

                <div class="campo-formulario">
                    <label>Nombre del servicio</label>

                    <input
                        type="text"
                        name="nombre"
                        maxlength="100"
                        placeholder="Ej. Corte clásico"
                        required
                    >
                </div>

                <div class="campo-formulario">
                    <label>Precio en lempiras (L)</label>

                    <input
                        type="number"
                        name="precio"
                        min="0.01"
                        max="99999999.99"
                        step="0.01"
                        placeholder="Ej. 100.00"
                        required
                    >
                </div>

                <div class="campo-formulario campo-completo">
                    <label>Descripción (opcional)</label>

                    <textarea
                        name="descripcion"
                        maxlength="255"
                        placeholder="Describe brevemente el servicio"
                    ></textarea>
                </div>

                <button type="submit" class="boton-guardar">
                    Guardar servicio
                </button>

            </form>

        </section>


        <!-- LISTADO DE SERVICIOS -->

        <section class="seccion-panel">

            <h2>Servicios registrados</h2>

            <div class="registros-lista">

                <?php if ($resultado && $resultado->num_rows > 0): ?>

                    <?php while ($servicio = $resultado->fetch_assoc()): ?>

                        <div class="registro-card">

                            <h3>
                                <?php echo htmlspecialchars($servicio["nombre"]); ?>
                            </h3>

                            <p>
                                <strong>Precio:</strong>
                                <span class="precio-servicio">
                                    L <?php echo number_format((float)$servicio["precio"], 2); ?>
                                </span>
                            </p>

                            <p>
                                <strong>Descripción:</strong>
                                <?php echo htmlspecialchars($servicio["descripcion"] ?? "Sin descripción"); ?>
                            </p>

                            <p>
                                <strong>Estado:</strong>

                                <?php if ($servicio["estado"] === "Activo"): ?>
                                    <span class="estado-servicio activo">Activo</span>
                                <?php else: ?>
                                    <span class="estado-servicio inactivo">Inactivo</span>
                                <?php endif; ?>

                            </p>

                            <div class="acciones-registro">

                                <a
                                    class="boton"
                                    href="editar_servicio.php?id=<?php echo (int)$servicio["id"]; ?>"
                                >
                                    Editar servicio
                                </a>

                                <form
                                    action="acciones/cambiar_estado_servicio.php"
                                    method="POST"
                                    onsubmit="return confirm('¿Deseas cambiar el estado de este servicio?');"
                                >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?php echo (int)$servicio["id"]; ?>"
                                    >

                                    <button type="submit" class="boton-eliminar">
                                        <?php echo $servicio["estado"] === "Activo" ? "Desactivar" : "Activar"; ?>
                                    </button>

                                </form>

                            </div>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p>Aún no hay servicios registrados.</p>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>

</body>
</html>
