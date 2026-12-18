
<?php
session_start();

// Verificar que el usuario sea administrador
if (
    !isset($_SESSION["usuario_id"]) ||
    !isset($_SESSION["usuario_rol"]) ||
    $_SESSION["usuario_rol"] !== "admin"
) {
    header("Location: index.php");
    exit;
}

require_once "config/conexion.php";

// Datos del administrador y sección activa
$paginaActiva = "servicios";

$nombre = htmlspecialchars(
    $_SESSION["usuario_nombre"] ?? "Administrador",
    ENT_QUOTES,
    "UTF-8"
);

// Obtener el ID del servicio
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: servicios.php?error=1");
    exit;
}

// Buscar el servicio
$sql = "SELECT * FROM servicios WHERE id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

$resultado = $stmt->get_result();
$servicio = $resultado->fetch_assoc();

$stmt->close();

if (!$servicio) {
    header("Location: servicios.php?error=1");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar servicio - BarberProStudio</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>

<div class="app-layout">

    <?php require_once "includes/menu.php"; ?>

    <main class="app-main">

        <header class="app-header">
            <div>
                <h1>Editar servicio</h1>
                <p>Modifica la información y el precio del servicio.</p>
            </div>
        </header>

        <section class="seccion-panel">

            <h2>Información del servicio</h2>

            <form
                class="formulario-registro"
                action="acciones/actualizar_servicio.php"
                method="POST"
            >

                <input
                    type="hidden"
                    name="id"
                    value="<?php echo (int)$servicio["id"]; ?>"
                >

                <div class="campo-formulario">
                    <label>Nombre del servicio</label>

                    <input
                        type="text"
                        name="nombre"
                        maxlength="100"
                        value="<?php echo htmlspecialchars($servicio["nombre"], ENT_QUOTES, "UTF-8"); ?>"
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
                        value="<?php echo htmlspecialchars($servicio["precio"], ENT_QUOTES, "UTF-8"); ?>"
                        required
                    >
                </div>

                <div class="campo-formulario campo-completo">
                    <label>Descripción</label>

                    <textarea
                        name="descripcion"
                        maxlength="255"
                        placeholder="Descripción del servicio"
                    ><?php echo htmlspecialchars($servicio["descripcion"] ?? "", ENT_QUOTES, "UTF-8"); ?></textarea>
                </div>

                <div class="acciones-registro">

                    <button type="submit" class="boton-guardar">
                        Actualizar servicio
                    </button>

                    <a href="servicios.php" class="boton">
                        Cancelar
                    </a>

                </div>

            </form>

        </section>

    </main>

</div>

</body>
</html>
