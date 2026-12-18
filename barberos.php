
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

$paginaActiva = "barberos";

$sql = "SELECT
            b.*,
            (
                SELECT COUNT(*)
                FROM citas c
                WHERE c.barbero_id = b.id
                AND c.estado = 'Pendiente'
            ) AS citas_pendientes
        FROM barberos b
        ORDER BY b.id DESC";

$resultado = $conexion->query($sql);

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de barberos</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>

<div class="app-layout">

    <?php require_once "includes/menu.php"; ?>

    <main class="app-main">

        <div class="app-header">
            <div>
                <h1>Administración de barberos</h1>
                <p>Registra y administra el personal de la barbería.</p>
            </div>
        </div>

        <?php if (isset($_GET["guardado"])): ?>
            <p class="mensaje">Barbero registrado correctamente.</p>
        <?php endif; ?>

        <?php if (isset($_GET["eliminado"])): ?>
            <p class="mensaje">Barbero eliminado correctamente.</p>
        <?php endif; ?>

        <?php if (isset($_GET["actualizado"])): ?>
            <p class="mensaje">Barbero actualizado correctamente.</p>
        <?php endif; ?>

        <?php if (isset($_GET["error"])): ?>
            <p class="mensaje">No se pudo completar la operación.</p>
        <?php endif; ?>


        <!-- FORMULARIO PARA AGREGAR BARBEROS -->

        <section class="seccion-panel">

            <h2>Agregar barbero</h2>

            <form
                class="formulario-registro"
                action="acciones/guardar_barbero.php"
                method="POST"
            >

                <div class="campo-formulario">
                    <label>Nombre completo</label>

                    <input
                        type="text"
                        name="nombre"
                        maxlength="100"
                        placeholder="Ingrese el nombre del barbero"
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
                    <label>Especialidad</label>

                    <input
                        type="text"
                        name="especialidad"
                        maxlength="100"
                        placeholder="Ingrese la especialidad"
                    >
                </div>

                <button type="submit" class="boton-guardar">
                    Guardar barbero
                </button>

            </form>

        </section>


        <!-- LISTADO DE BARBEROS -->

        <section class="seccion-panel">

            <h2>Barberos registrados</h2>

            <div class="registros-lista">

                <?php if ($resultado && $resultado->num_rows > 0): ?>

                    <?php while ($barbero = $resultado->fetch_assoc()): ?>

                        <div class="registro-card">

                            <h3>
                                <?php echo htmlspecialchars($barbero["nombre"]); ?>
                            </h3>

                            <p>
                                <strong>Teléfono:</strong>
                                <?php echo htmlspecialchars($barbero["telefono"]); ?>
                            </p>

                            <p>
                                <strong>Especialidad:</strong>
                                <?php echo htmlspecialchars($barbero["especialidad"] ?? "No registrada"); ?>
                            </p>

                            <p class="contador-citas">
                                <strong>Citas pendientes:</strong>

                                <span>
                                    <?php echo (int)$barbero["citas_pendientes"]; ?>
                                </span>
                            </p>

                            <div class="acciones-registro">

                                <a
                                    class="boton"
                                    href="editar_barbero.php?id=<?php echo (int)$barbero["id"]; ?>"
                                >
                                    Editar barbero
                                </a>

                                <form
                                    action="acciones/eliminar_barbero.php"
                                    method="POST"
                                    onsubmit="return confirm('¿Seguro que deseas eliminar este barbero?');"
                                >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?php echo (int)$barbero["id"]; ?>"
                                    >

                                    <button type="submit" class="boton-eliminar">
                                        Eliminar barbero
                                    </button>

                                </form>

                            </div>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p>Aún no hay barberos registrados.</p>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>

</body>
</html>
