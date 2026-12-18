
<?php

session_start();

// =====================================
// VERIFICAR ADMINISTRADOR
// =====================================

if (
    !isset($_SESSION["usuario_id"]) ||
    !isset($_SESSION["usuario_rol"]) ||
    $_SESSION["usuario_rol"] !== "admin"
) {
    header("Location: index.php");
    exit;
}

require_once "config/conexion.php";

// Datos del administrador
$nombre = htmlspecialchars(
    $_SESSION["usuario_nombre"] ?? "Administrador",
    ENT_QUOTES,
    "UTF-8"
);

$paginaActiva = "dashboard";

// =====================================
// VALIDAR FILTRO DE FECHAS
// =====================================

function validarFecha($fecha) {
    $objetoFecha = DateTime::createFromFormat("!Y-m-d", $fecha);

    return $objetoFecha &&
           $objetoFecha->format("Y-m-d") === $fecha;
}

$fechaHoy = date("Y-m-d");

$fechaInicioPredeterminada = date(
    "Y-m-d",
    strtotime("-29 days")
);

$fechaInicio = $_GET["fecha_inicio"] ?? $fechaInicioPredeterminada;
$fechaFin = $_GET["fecha_fin"] ?? $fechaHoy;

if (!validarFecha($fechaInicio)) {
    $fechaInicio = $fechaInicioPredeterminada;
}

if (!validarFecha($fechaFin)) {
    $fechaFin = $fechaHoy;
}

if ($fechaInicio > $fechaFin) {
    $fechaInicio = $fechaInicioPredeterminada;
    $fechaFin = $fechaHoy;
}

// =====================================
// 1. CITAS DEL PERÍODO
// =====================================

$sqlCitas = "SELECT COUNT(*) AS total
             FROM citas
             WHERE fecha BETWEEN ? AND ?
             AND estado <> 'Cancelada'";

$stmt = $conexion->prepare($sqlCitas);
$stmt->bind_param("ss", $fechaInicio, $fechaFin);
$stmt->execute();

$citasPeriodo = (int)$stmt->get_result()->fetch_assoc()["total"];

// =====================================
// 2. CITAS CANCELADAS
// =====================================

$sqlCanceladas = "SELECT COUNT(*) AS total
                  FROM citas
                  WHERE fecha BETWEEN ? AND ?
                  AND estado = 'Cancelada'";

$stmt = $conexion->prepare($sqlCanceladas);
$stmt->bind_param("ss", $fechaInicio, $fechaFin);
$stmt->execute();

$citasCanceladas = (int)$stmt->get_result()->fetch_assoc()["total"];

// =====================================
// 3. SERVICIO MÁS SOLICITADO
// =====================================

$sqlServicio = "SELECT servicio, COUNT(*) AS total
                FROM citas
                WHERE fecha BETWEEN ? AND ?
                AND estado <> 'Cancelada'
                AND servicio IS NOT NULL
                AND servicio <> ''
                GROUP BY servicio
                ORDER BY total DESC
                LIMIT 1";

$stmt = $conexion->prepare($sqlServicio);
$stmt->bind_param("ss", $fechaInicio, $fechaFin);
$stmt->execute();

$resultadoServicio = $stmt->get_result();

$servicioPopular = "Sin registros";
$totalServicio = 0;

if ($resultadoServicio->num_rows > 0) {
    $datosServicio = $resultadoServicio->fetch_assoc();

    $servicioPopular = $datosServicio["servicio"];
    $totalServicio = (int)$datosServicio["total"];
}

// =====================================
// 4. BARBERO MÁS SOLICITADO
// =====================================

$sqlBarbero = "SELECT b.nombre, COUNT(*) AS total
               FROM citas c
               INNER JOIN barberos b ON c.barbero_id = b.id
               WHERE c.fecha BETWEEN ? AND ?
               AND c.estado <> 'Cancelada'
               GROUP BY b.id, b.nombre
               ORDER BY total DESC
               LIMIT 1";

$stmt = $conexion->prepare($sqlBarbero);
$stmt->bind_param("ss", $fechaInicio, $fechaFin);
$stmt->execute();

$resultadoBarbero = $stmt->get_result();

$barberoPopular = "Sin registros";
$totalBarbero = 0;

if ($resultadoBarbero->num_rows > 0) {
    $datosBarbero = $resultadoBarbero->fetch_assoc();

    $barberoPopular = $datosBarbero["nombre"];
    $totalBarbero = (int)$datosBarbero["total"];
}

// =====================================
// 5. INGRESOS DEL PERÍODO
// =====================================

$sqlIngresos = "SELECT COALESCE(SUM(precio), 0) AS total
                FROM citas
                WHERE fecha BETWEEN ? AND ?
                AND estado = 'Completada'
                AND estado_pago = 'Pagado'";

$stmt = $conexion->prepare($sqlIngresos);
$stmt->bind_param("ss", $fechaInicio, $fechaFin);
$stmt->execute();

$ingresos = (float)$stmt->get_result()->fetch_assoc()["total"];

// =====================================
// 6. PAGOS REALIZADOS
// =====================================

$sqlPagos = "SELECT COUNT(*) AS total
             FROM citas
             WHERE fecha BETWEEN ? AND ?
             AND estado = 'Completada'
             AND estado_pago = 'Pagado'";

$stmt = $conexion->prepare($sqlPagos);
$stmt->bind_param("ss", $fechaInicio, $fechaFin);
$stmt->execute();

$totalPagos = (int)$stmt->get_result()->fetch_assoc()["total"];

// =====================================
// 7. DATOS PARA GRÁFICO DE CITAS
// =====================================

$sqlGraficoCitas = "SELECT fecha, COUNT(*) AS total
                    FROM citas
                    WHERE fecha BETWEEN ? AND ?
                    AND estado <> 'Cancelada'
                    GROUP BY fecha
                    ORDER BY fecha ASC";

$stmt = $conexion->prepare($sqlGraficoCitas);
$stmt->bind_param("ss", $fechaInicio, $fechaFin);
$stmt->execute();

$resultadoGraficoCitas = $stmt->get_result();

$etiquetasCitas = [];
$datosCitas = [];

while ($fila = $resultadoGraficoCitas->fetch_assoc()) {
    $etiquetasCitas[] = date("d/m", strtotime($fila["fecha"]));
    $datosCitas[] = (int)$fila["total"];
}

// =====================================
// 8. DATOS PARA GRÁFICO DE INGRESOS
// =====================================

$sqlGraficoIngresos = "SELECT fecha, SUM(precio) AS total
                       FROM citas
                       WHERE fecha BETWEEN ? AND ?
                       AND estado = 'Completada'
                       AND estado_pago = 'Pagado'
                       GROUP BY fecha
                       ORDER BY fecha ASC";

$stmt = $conexion->prepare($sqlGraficoIngresos);
$stmt->bind_param("ss", $fechaInicio, $fechaFin);
$stmt->execute();

$resultadoGraficoIngresos = $stmt->get_result();

$etiquetasIngresos = [];
$datosIngresos = [];

while ($fila = $resultadoGraficoIngresos->fetch_assoc()) {
    $etiquetasIngresos[] = date("d/m", strtotime($fila["fecha"]));
    $datosIngresos[] = (float)$fila["total"];
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - BarberProStudio</title>

    <link rel="stylesheet" href="css/estilos.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>

<body>

<div class="app-layout">

    <?php require_once "includes/menu.php"; ?>

    <main class="app-main">

        <!-- ENCABEZADO -->

        <header class="app-header">

            <div>

                <h1>Bienvenido, <?php echo $nombre; ?>!</h1>

                <p>
                    Panel de administración de la barbería
                </p>

            </div>

            <a class="boton" href="citas.php">
                📅 Ver citas
            </a>

        </header>

        <!-- FILTRO DE FECHAS -->

        <section class="dashboard-filtros">

            <h2>Consultar indicadores</h2>

            <p>
                Selecciona un período para consultar las estadísticas.
            </p>

            <form method="GET" action="principal.php" class="form-filtros-dashboard">

                <div>
                    <label for="fecha_inicio">Fecha inicial</label>

                    <input
                        type="date"
                        id="fecha_inicio"
                        name="fecha_inicio"
                        value="<?php echo htmlspecialchars($fechaInicio); ?>"
                        required
                    >
                </div>

                <div>
                    <label for="fecha_fin">Fecha final</label>

                    <input
                        type="date"
                        id="fecha_fin"
                        name="fecha_fin"
                        value="<?php echo htmlspecialchars($fechaFin); ?>"
                        required
                    >
                </div>

                <button type="submit" class="boton">
                    🔍 Consultar
                </button>

                <a href="principal.php" class="boton boton-secundario">
                    Restablecer
                </a>

            </form>

            <p class="periodo-seleccionado">

                Período consultado:
                <?php echo date("d/m/Y", strtotime($fechaInicio)); ?>
                al
                <?php echo date("d/m/Y", strtotime($fechaFin)); ?>

            </p>

        </section>

        <!-- ESTADÍSTICAS -->

        <section class="estadisticas-contenedor">

            <h2>Análisis y estadísticas</h2>

            <p>Resumen general del negocio según el período seleccionado.</p>

            <div class="estadisticas-grid">

                <!-- CITAS -->

                <div class="estadistica-card">

                    <span class="estadistica-icono">📅</span>

                    <h3>Citas del período</h3>

                    <strong><?php echo $citasPeriodo; ?></strong>

                    <p>Citas no canceladas</p>

                </div>

                <!-- SERVICIO POPULAR -->

                <div class="estadistica-card">

                    <span class="estadistica-icono">✂️</span>

                    <h3>Corte más solicitado</h3>

                    <strong class="estadistica-texto">

                        <?php echo htmlspecialchars(
                            $servicioPopular,
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>

                    </strong>

                    <p><?php echo $totalServicio; ?> solicitudes</p>

                </div>

                <!-- BARBERO POPULAR -->

                <div class="estadistica-card">

                    <span class="estadistica-icono">💈</span>

                    <h3>Barbero más solicitado</h3>

                    <strong class="estadistica-texto">

                        <?php echo htmlspecialchars(
                            $barberoPopular,
                            ENT_QUOTES,
                            "UTF-8"
                        ); ?>

                    </strong>

                    <p><?php echo $totalBarbero; ?> citas</p>

                </div>

                <!-- INGRESOS -->

                <div class="estadistica-card">

                    <span class="estadistica-icono">💰</span>

                    <h3>Ingresos del período</h3>

                    <strong>
                        L <?php echo number_format($ingresos, 2); ?>
                    </strong>

                    <p>Pagos recibidos</p>

                </div>

                <!-- PAGOS -->

                <div class="estadistica-card">

                    <span class="estadistica-icono">💳</span>

                    <h3>Pagos realizados</h3>

                    <strong><?php echo $totalPagos; ?></strong>

                    <p>Citas completadas y pagadas</p>

                </div>

                <!-- CANCELADAS -->

                <div class="estadistica-card">

                    <span class="estadistica-icono">❌</span>

                    <h3>Citas canceladas</h3>

                    <strong><?php echo $citasCanceladas; ?></strong>

                    <p>Total del período</p>

                </div>

            </div>

        </section>

        <!-- GRÁFICOS -->

        <section class="dashboard-graficos">

            <h2>Gráficos estadísticos</h2>

            <p>
                Visualización de citas e ingresos durante el período seleccionado.
            </p>

            <div class="dashboard-graficos-grid">

                <div class="grafico-card">

                    <h3>Citas por día</h3>

                    <canvas id="graficoCitas"></canvas>

                </div>

                <div class="grafico-card">

                    <h3>Ingresos por día</h3>

                    <canvas id="graficoIngresos"></canvas>

                </div>

            </div>

        </section>

    </main>

</div>

<script>

// =====================================
// DATOS PROCEDENTES DE PHP
// =====================================

const etiquetasCitas = <?php
echo json_encode($etiquetasCitas);
?>;

const datosCitas = <?php
echo json_encode($datosCitas);
?>;

const etiquetasIngresos = <?php
echo json_encode($etiquetasIngresos);
?>;

const datosIngresos = <?php
echo json_encode($datosIngresos);
?>;

// =====================================
// GRÁFICO DE CITAS
// =====================================

const contextoCitas = document
    .getElementById("graficoCitas")
    .getContext("2d");

new Chart(contextoCitas, {

    type: "bar",

    data: {

        labels: etiquetasCitas,

        datasets: [{

            label: "Citas registradas",

            data: datosCitas,

            backgroundColor: "rgba(212, 175, 55, 0.65)",

            borderColor: "#d4af37",

            borderWidth: 2,

            borderRadius: 6

        }]

    },

    options: {

        responsive: true,

        maintainAspectRatio: true,

        plugins: {

            legend: {
                labels: {
                    color: "#eeeeee"
                }
            }

        },

        scales: {

            x: {
                ticks: {
                    color: "#cccccc"
                },
                grid: {
                    color: "#333333"
                }
            },

            y: {
                beginAtZero: true,

                ticks: {
                    color: "#cccccc",
                    precision: 0
                },

                grid: {
                    color: "#333333"
                }
            }

        }

    }

});

// =====================================
// GRÁFICO DE INGRESOS
// =====================================

const contextoIngresos = document
    .getElementById("graficoIngresos")
    .getContext("2d");

new Chart(contextoIngresos, {

    type: "line",

    data: {

        labels: etiquetasIngresos,

        datasets: [{

            label: "Ingresos en lempiras",

            data: datosIngresos,

            backgroundColor: "rgba(212, 175, 55, 0.15)",

            borderColor: "#d4af37",

            borderWidth: 3,

            fill: true,

            tension: 0.3,

            pointBackgroundColor: "#f0c443",

            pointRadius: 5

        }]

    },

    options: {

        responsive: true,

        maintainAspectRatio: true,

        plugins: {

            legend: {
                labels: {
                    color: "#eeeeee"
                }
            }

        },

        scales: {

            x: {
                ticks: {
                    color: "#cccccc"
                },
                grid: {
                    color: "#333333"
                }
            },

            y: {
                beginAtZero: true,

                ticks: {
                    color: "#cccccc",

                    callback: function(valor) {
                        return "L " + valor;
                    }

                },

                grid: {
                    color: "#333333"
                }
            }

        }

    }

});

</script>

</body>
</html>
