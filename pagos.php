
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
$nombre = htmlspecialchars(
    $_SESSION["usuario_nombre"] ?? "Administrador",
    ENT_QUOTES,
    "UTF-8"
);

$paginaActiva = "pagos";

// Consultar resumen de pagos
$sqlResumen = "SELECT
    COALESCE(SUM(CASE
        WHEN estado_pago = 'Pagado' THEN precio
        ELSE 0
    END), 0) AS ingresos,
    COALESCE(SUM(CASE
        WHEN estado_pago = 'Pagado' THEN 1
        ELSE 0
    END), 0) AS pagos_realizados,
    COALESCE(SUM(CASE
        WHEN estado_pago = 'Pendiente' THEN 1
        ELSE 0
    END), 0) AS pagos_pendientes
    FROM citas
    WHERE estado = 'Completada'";

$resumen = $conexion->query($sqlResumen)->fetch_assoc();

// Consultar citas completadas y su información de pago
$sql = "SELECT
            c.id,
            cl.nombre AS cliente,
            b.nombre AS barbero,
            c.fecha,
            c.hora,
            c.servicio,
            c.precio,
            c.estado_pago,
            c.fecha_pago
        FROM citas c
        INNER JOIN clientes cl ON c.cliente_id = cl.id
        INNER JOIN barberos b ON c.barbero_id = b.id
        WHERE c.estado = 'Completada'
        ORDER BY c.fecha DESC, c.hora DESC";

$resultado = $conexion->query($sql);
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de pagos - BarberProStudio</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>

<div class="app-layout">

    <?php require_once "includes/menu.php"; ?>

    <main class="app-main">

        <!-- ENCABEZADO -->

        <header class="app-header">
            <div>
                <h1>Administración de pagos</h1>
                <p>Consulta los ingresos y el estado de los pagos de la barbería.</p>
            </div>
        </header>

        <!-- RESUMEN FINANCIERO -->

        <section class="seccion-panel">

            <h2>Resumen financiero</h2>

            <div class="pagos-resumen">

                <div class="pago-estadistica">
                    <p>Ingresos recibidos</p>
                    <h3>
                        L <?php echo number_format((float)$resumen["ingresos"], 2); ?>
                    </h3>
                </div>

                <div class="pago-estadistica">
                    <p>Pagos realizados</p>
                    <h3>
                        <?php echo (int)$resumen["pagos_realizados"]; ?>
                    </h3>
                </div>

                <div class="pago-estadistica">
                    <p>Pagos pendientes</p>
                    <h3>
                        <?php echo (int)$resumen["pagos_pendientes"]; ?>
                    </h3>
                </div>

            </div>

        </section>

        <!-- HISTORIAL DE PAGOS -->

        <section class="seccion-panel">

            <h2>Historial de pagos</h2>

            <div class="registros-lista">

                <?php if ($resultado && $resultado->num_rows > 0): ?>

                    <?php while ($pago = $resultado->fetch_assoc()): ?>

                        <article class="registro-card">

                            <h3>
                                Cita #<?php echo (int)$pago["id"]; ?>
                            </h3>

                            <p>
                                <strong>Cliente:</strong>
                                <?php echo htmlspecialchars($pago["cliente"], ENT_QUOTES, "UTF-8"); ?>
                            </p>

                            <p>
                                <strong>Barbero:</strong>
                                <?php echo htmlspecialchars($pago["barbero"], ENT_QUOTES, "UTF-8"); ?>
                            </p>

                            <p>
                                <strong>Servicio:</strong>
                                <?php echo htmlspecialchars($pago["servicio"] ?? "", ENT_QUOTES, "UTF-8"); ?>
                            </p>

                            <p>
                                <strong>Fecha:</strong>
                                <?php echo htmlspecialchars($pago["fecha"], ENT_QUOTES, "UTF-8"); ?>
                            </p>

                            <p>
                                <strong>Hora:</strong>
                                <?php echo htmlspecialchars($pago["hora"], ENT_QUOTES, "UTF-8"); ?>
                            </p>

                            <p>
                                <strong>Total:</strong>
                                <span class="precio-servicio">
                                    L <?php echo number_format((float)$pago["precio"], 2); ?>
                                </span>
                            </p>

                            <p>
                                <strong>Estado del pago:</strong>

                                <?php if ($pago["estado_pago"] === "Pagado"): ?>

                                    <span class="estado-servicio activo">
                                        Pagado
                                    </span>

                                <?php else: ?>

                                    <span class="estado-servicio inactivo">
                                        Pendiente
                                    </span>

                                <?php endif; ?>

                            </p>

                            <?php if (!empty($pago["fecha_pago"])): ?>

                                <p>
                                    <strong>Fecha de pago:</strong>
                                    <?php echo htmlspecialchars($pago["fecha_pago"], ENT_QUOTES, "UTF-8"); ?>
                                </p>

                            <?php endif; ?>

                            <?php if ($pago["estado_pago"] === "Pendiente"): ?>

                                <p class="mensaje-pendiente">
                                    Esta cita todavía no tiene un pago registrado.
                                </p>

                            <?php else: ?>

                                <p class="mensaje-pagado">
                                    Pago registrado correctamente.
                                </p>

                            <?php endif; ?>

                        </article>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p>Aún no hay citas completadas para mostrar.</p>

                <?php endif; ?>

            </div>

        </section>

    </main>

</div>

</body>
</html>
