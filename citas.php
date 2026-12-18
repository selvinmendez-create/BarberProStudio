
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

$nombre = htmlspecialchars(
    $_SESSION["usuario_nombre"],
    ENT_QUOTES,
    "UTF-8"
);

$paginaActiva = "citas";

// =====================================
// OBTENER CLIENTES
// =====================================

$clientes = $conexion->query(
    "SELECT id, nombre FROM clientes ORDER BY nombre ASC"
);

// =====================================
// OBTENER BARBEROS
// =====================================

$barberos = $conexion->query(
    "SELECT id, nombre FROM barberos ORDER BY nombre ASC"
);

// =====================================
// OBTENER SERVICIOS ACTIVOS
// =====================================

$servicios = $conexion->query(
    "SELECT id, nombre, precio
     FROM servicios
     WHERE estado = 'Activo'
     ORDER BY nombre ASC"
);

$listaClientes = $clientes->fetch_all(MYSQLI_ASSOC);
$listaBarberos = $barberos->fetch_all(MYSQLI_ASSOC);
$listaServicios = $servicios->fetch_all(MYSQLI_ASSOC);

// =====================================
// OBTENER FILTROS
// =====================================

$fechaFiltro = trim($_GET["fecha"] ?? "");
$barberoFiltro = filter_input(INPUT_GET, "barbero_id", FILTER_VALIDATE_INT);
$estadoFiltro = $_GET["estado"] ?? "";

// Validar fecha

$fechaValida = DateTime::createFromFormat("!Y-m-d", $fechaFiltro);

if (
    $fechaFiltro !== "" &&
    (
        !$fechaValida ||
        $fechaValida->format("Y-m-d") !== $fechaFiltro
    )
) {
    $fechaFiltro = "";
}

// Validar barbero

if (!$barberoFiltro || $barberoFiltro < 1) {
    $barberoFiltro = 0;
}

// Validar estado

if (!in_array($estadoFiltro, ["Pendiente", "Completada", "Cancelada"], true)) {
    $estadoFiltro = "";
}

// =====================================
// CONSULTAR CITAS
// =====================================

$sql = "SELECT
            c.id,
            cl.nombre AS cliente,
            b.nombre AS barbero,
            c.fecha,
            c.hora,
            c.servicio,
            c.precio,
            c.estado,
            c.estado_pago,
            c.fecha_pago
        FROM citas c
        INNER JOIN clientes cl ON c.cliente_id = cl.id
        INNER JOIN barberos b ON c.barbero_id = b.id
        WHERE
            (? = '' OR c.fecha = ?)
            AND (? = 0 OR c.barbero_id = ?)
            AND (? = '' OR c.estado = ?)
        ORDER BY c.fecha DESC, c.hora DESC";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "ssiiss",
    $fechaFiltro,
    $fechaFiltro,
    $barberoFiltro,
    $barberoFiltro,
    $estadoFiltro,
    $estadoFiltro
);

$stmt->execute();

$citas = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Citas - BarberProStudio</title>

    <link rel="stylesheet" href="css/estilos.css">

</head>

<body>

    <div class="app-layout">

        <!-- MENU LATERAL -->

        <?php require_once "includes/menu.php"; ?>

        <!-- CONTENIDO PRINCIPAL -->

        <main class="app-main">

            <div class="app-header">

                <div>

                    <h1>Administración de citas</h1>

                    <p>
                        Registra, consulta y administra las citas de la barbería.
                    </p>

                </div>

            </div>

            <!-- MENSAJES -->

            <?php if (isset($_GET["guardado"])): ?>
                <p class="mensaje">Cita registrada correctamente.</p>
            <?php endif; ?>

            <?php if (isset($_GET["ocupado"])): ?>
                <p class="mensaje">
                    Ese barbero ya tiene una cita en esa fecha y hora.
                </p>
            <?php endif; ?>

            <?php if (isset($_GET["error"])): ?>
                <p class="mensaje">
                    No se pudo completar la operación. Revisa los datos.
                </p>
            <?php endif; ?>

            <?php if (isset($_GET["actualizada"])): ?>
                <p class="mensaje">
                    Estado de la cita actualizado correctamente.
                </p>
            <?php endif; ?>

            <?php if (isset($_GET["reprogramada"])): ?>
                <p class="mensaje">
                    Cita reprogramada correctamente.
                </p>
            <?php endif; ?>

            <?php if (isset($_GET["pago"])): ?>
                <p class="mensaje">
                    ¡Pago registrado correctamente!
                </p>
            <?php endif; ?>

            <?php if (isset($_GET["pago_error"])): ?>
                <p class="mensaje">
                    No se pudo registrar el pago. Comprueba que la cita esté
                    completada y pendiente de pago.
                </p>
            <?php endif; ?>


            <!-- =====================================
                 CREAR UNA CITA
            ====================================== -->

            <section class="seccion-panel">

                <h2>Crear una cita</h2>

                <?php if (
                    count($listaClientes) > 0 &&
                    count($listaBarberos) > 0 &&
                    count($listaServicios) > 0
                ): ?>

                    <form action="acciones/guardar_cita.php" method="POST">

                        <label>Seleccionar cliente</label>

                        <select name="cliente_id" required>

                            <option value="">Selecciona un cliente</option>

                            <?php foreach ($listaClientes as $cliente): ?>

                                <option value="<?php echo $cliente["id"]; ?>">
                                    <?php echo htmlspecialchars($cliente["nombre"]); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <label>Seleccionar barbero</label>

                        <select name="barbero_id" required>

                            <option value="">Selecciona un barbero</option>

                            <?php foreach ($listaBarberos as $barbero): ?>

                                <option value="<?php echo $barbero["id"]; ?>">
                                    <?php echo htmlspecialchars($barbero["nombre"]); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <label>Fecha de la cita</label>

                        <input
                            type="date"
                            name="fecha"
                            min="<?php echo date('Y-m-d'); ?>"
                            required
                        >

                        <label>Hora de la cita</label>

                        <input type="time" name="hora" required>

                        <label>Seleccionar tipo de corte</label>

                        <select name="servicio_id" id="servicio_id" required>

                            <option value="">Selecciona un servicio</option>

                            <?php foreach ($listaServicios as $servicio): ?>

                                <option
                                    value="<?php echo $servicio["id"]; ?>"
                                    data-precio="<?php echo $servicio["precio"]; ?>"
                                >
                                    <?php echo htmlspecialchars($servicio["nombre"]); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <p id="precioServicio">
                            <strong>Precio:</strong> Selecciona un servicio
                        </p>

                        <button type="submit">
                            Guardar cita
                        </button>

                    </form>

                <?php else: ?>

                    <p>
                        Para crear una cita necesitas tener al menos un cliente,
                        un barbero y un servicio activo.
                    </p>

                <?php endif; ?>

            </section>


            <!-- =====================================
                 FILTROS
            ====================================== -->

            <section class="seccion-panel">

                <h2>Citas registradas</h2>

                <h3>Buscar y filtrar citas</h3>

                <form action="citas.php" method="GET">

                    <label>Buscar por fecha</label>

                    <input
                        type="date"
                        name="fecha"
                        value="<?php echo htmlspecialchars($fechaFiltro); ?>"
                    >

                    <label>Filtrar por barbero</label>

                    <select name="barbero_id">

                        <option value="0">Todos los barberos</option>

                        <?php foreach ($listaBarberos as $barbero): ?>

                            <option
                                value="<?php echo $barbero["id"]; ?>"
                                <?php echo ($barberoFiltro == $barbero["id"]) ? "selected" : ""; ?>
                            >
                                <?php echo htmlspecialchars($barbero["nombre"]); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <label>Filtrar por estado</label>

                    <select name="estado">

                        <option value="">Todos los estados</option>

                        <option
                            value="Pendiente"
                            <?php echo ($estadoFiltro === "Pendiente") ? "selected" : ""; ?>
                        >
                            Pendientes
                        </option>

                        <option
                            value="Completada"
                            <?php echo ($estadoFiltro === "Completada") ? "selected" : ""; ?>
                        >
                            Completadas
                        </option>

                        <option
                            value="Cancelada"
                            <?php echo ($estadoFiltro === "Cancelada") ? "selected" : ""; ?>
                        >
                            Canceladas
                        </option>

                    </select>

                    <button type="submit">
                        Aplicar filtros
                    </button>

                    <a class="boton" href="citas.php">
                        Limpiar filtros
                    </a>

                </form>

            </section>


            <!-- =====================================
                 LISTADO DE CITAS
            ====================================== -->

            <section class="seccion-panel">

                <h2>Listado de citas</h2>

                <div class="citas-grid">

                    <?php if ($citas->num_rows > 0): ?>

                        <?php while ($cita = $citas->fetch_assoc()): ?>

                            <?php

                            $claseEstado = "";

                            if ($cita["estado"] === "Pendiente") {
                                $claseEstado = "estado-pendiente";
                            } elseif ($cita["estado"] === "Completada") {
                                $claseEstado = "estado-completada";
                            } elseif ($cita["estado"] === "Cancelada") {
                                $claseEstado = "estado-cancelada";
                            }

                            ?>

                            <div class="cita-card" id="cita-<?php echo $cita["id"]; ?>">

                                <div class="cita-card-cabecera">

                                    <h3>
                                        Cita #<?php echo $cita["id"]; ?>
                                    </h3>

                                    <span class="estado-cita <?php echo $claseEstado; ?>">
                                        <?php echo htmlspecialchars($cita["estado"]); ?>
                                    </span>

                                </div>

                                <div class="cita-info">

                                    <p>
                                        <strong>Cliente:</strong>
                                        <?php echo htmlspecialchars($cita["cliente"]); ?>
                                    </p>

                                    <p>
                                        <strong>Barbero:</strong>
                                        <?php echo htmlspecialchars($cita["barbero"]); ?>
                                    </p>

                                    <p>
                                        <strong>Fecha:</strong>
                                        <?php echo htmlspecialchars($cita["fecha"]); ?>
                                    </p>

                                    <p>
                                        <strong>Hora:</strong>
                                        <?php echo htmlspecialchars(date("H:i", strtotime($cita["hora"]))); ?>
                                    </p>

                                    <p>
                                        <strong>Servicio:</strong>
                                        <?php echo htmlspecialchars($cita["servicio"] ?? "No especificado"); ?>
                                    </p>

                                    <p>
                                        <strong>Precio:</strong>
                                        L <?php echo number_format((float)$cita["precio"], 2); ?>
                                    </p>

                                    <p>
                                        <strong>Estado del pago:</strong>
                                        <?php echo htmlspecialchars($cita["estado_pago"]); ?>
                                    </p>

                                    <?php if (!empty($cita["fecha_pago"])): ?>

                                        <p>
                                            <strong>Fecha de pago:</strong>
                                            <?php echo htmlspecialchars($cita["fecha_pago"]); ?>
                                        </p>

                                    <?php endif; ?>

                                </div>


                                <!-- ACCIONES DE CITAS PENDIENTES -->

                                <?php if ($cita["estado"] === "Pendiente"): ?>

                                    <div class="cita-acciones">

                                        <a
                                            class="boton"
                                            href="editar_cita.php?id=<?php echo $cita["id"]; ?>"
                                        >
                                            Editar cita
                                        </a>

                                        <form
                                            action="acciones/actualizar_estado_cita.php"
                                            method="POST"
                                            onsubmit="return confirm('¿Seguro que deseas realizar este cambio?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?php echo $cita["id"]; ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="estado"
                                                value="Completada"
                                            >
                                                Completar cita
                                            </button>

                                            <button
                                                type="submit"
                                                name="estado"
                                                value="Cancelada"
                                            >
                                                Cancelar cita
                                            </button>

                                        </form>

                                    </div>

                                <?php endif; ?>


                                <!-- =====================================
                                     REGISTRAR PAGO Y GENERAR TICKET
                                ====================================== -->

                                <?php if (
                                    $cita["estado"] === "Completada" &&
                                    $cita["estado_pago"] === "Pendiente"
                                ): ?>

                                    <div
                                        class="cita-acciones"
                                        id="acciones-pago-<?php echo $cita["id"]; ?>"
                                    >

                                        <form
                                            class="form-registrar-pago"
                                            action="acciones/registrar_pago.php"
                                            method="POST"
                                            data-cita="<?php echo $cita["id"]; ?>"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?php echo $cita["id"]; ?>"
                                            >

                                            <button type="submit">
                                                Registrar pago - L <?php echo number_format((float)$cita["precio"], 2); ?>
                                            </button>

                                        </form>

                                    </div>

                                    <div
                                        id="ticket-<?php echo $cita["id"]; ?>"
                                        class="ticket-contenedor"
                                        hidden
                                    ></div>

                                <?php elseif (
                                    $cita["estado"] === "Completada" &&
                                    $cita["estado_pago"] === "Pagado"
                                ): ?>

                                    <p class="mensaje">
                                        <strong>Pago recibido correctamente.</strong>
                                    </p>

                                    <button
                                        type="button"
                                        class="boton-mostrar-ticket"
                                        data-ticket="<?php echo $cita["id"]; ?>"
                                    >
                                        Mostrar ticket
                                    </button>

                                    <div
                                        id="ticket-<?php echo $cita["id"]; ?>"
                                        class="ticket-contenedor"
                                        hidden
                                    >

                                        <div class="ticket">

                                            <h3>BarberProStudio</h3>

                                            <p class="ticket-subtitulo">
                                                Comprobante de pago
                                            </p>

                                            <hr>

                                            <p>
                                                <strong>Ticket:</strong>
                                                #<?php echo $cita["id"]; ?>
                                            </p>

                                            <p>
                                                <strong>Cliente:</strong>
                                                <?php echo htmlspecialchars($cita["cliente"]); ?>
                                            </p>

                                            <p>
                                                <strong>Barbero:</strong>
                                                <?php echo htmlspecialchars($cita["barbero"]); ?>
                                            </p>

                                            <p>
                                                <strong>Servicio:</strong>
                                                <?php echo htmlspecialchars($cita["servicio"] ?? "No especificado"); ?>
                                            </p>

                                            <p>
                                                <strong>Fecha de cita:</strong>
                                                <?php echo htmlspecialchars($cita["fecha"]); ?>
                                            </p>

                                            <p>
                                                <strong>Hora:</strong>
                                                <?php echo htmlspecialchars(date("H:i", strtotime($cita["hora"]))); ?>
                                            </p>

                                            <hr>

                                            <h2>
                                                Total pagado: L <?php echo number_format((float)$cita["precio"], 2); ?>
                                            </h2>

                                            <p><strong>Estado:</strong> PAGADO</p>

                                            <p>
                                                <strong>Fecha de pago:</strong>
                                                <?php echo htmlspecialchars($cita["fecha_pago"] ?? ""); ?>
                                            </p>

                                            <hr>

                                            <p class="ticket-final">
                                                ¡Gracias por su preferencia!
                                            </p>

                                            <button
                                                type="button"
                                                onclick="imprimirTicket(this)"
                                            >
                                                Imprimir ticket
                                            </button>

                                        </div>

                                    </div>

                                <?php endif; ?>

                            </div>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <p class="sin-citas">
                            No se encontraron citas con los filtros seleccionados.
                        </p>

                    <?php endif; ?>

                </div>

            </section>

        </main>

    </div>


    <!-- =====================================
         MOSTRAR PRECIO AUTOMATICAMENTE
    ====================================== -->

    <script>

        const selectorServicio = document.getElementById("servicio_id");
        const precioServicio = document.getElementById("precioServicio");

        if (selectorServicio && precioServicio) {

            selectorServicio.addEventListener("change", function () {

                const opcion = this.options[this.selectedIndex];

                if (opcion.value === "") {

                    precioServicio.innerHTML =
                        "<strong>Precio:</strong> Selecciona un servicio";

                    return;
                }

                const precio = parseFloat(opcion.dataset.precio);

                precioServicio.innerHTML =
                    "<strong>Precio:</strong> L " + precio.toFixed(2);

            });

        }

    </script>


    <!-- =====================================
         REGISTRAR PAGO Y GENERAR TICKET
    ====================================== -->

    <script>

        // Registrar el pago sin recargar la página

        document.querySelectorAll(".form-registrar-pago").forEach(form => {

            form.addEventListener("submit", async function(e) {

                e.preventDefault();

                const confirmar = confirm(
                    "¿Confirmas que el cliente ya realizó el pago?"
                );

                if (!confirmar) return;

                const boton = form.querySelector("button");
                const citaId = form.dataset.cita;

                boton.disabled = true;
                boton.textContent = "Registrando pago...";

                try {

                    const respuesta = await fetch(form.action, {
                        method: "POST",
                        body: new FormData(form)
                    });

                    const datos = await respuesta.json();

                    if (!respuesta.ok || !datos.success) {
                        throw new Error(
                            datos.message || "No se pudo registrar el pago."
                        );
                    }

                    const ticket = datos.ticket;

                    const acciones = document.getElementById(
                        "acciones-pago-" + citaId
                    );

                    acciones.innerHTML = `
                        <p class="mensaje">
                            <strong>Pago recibido correctamente.</strong>
                        </p>

                        <button
                            type="button"
                            class="boton-mostrar-ticket"
                            data-ticket="${citaId}"
                        >
                            Ocultar ticket
                        </button>
                    `;

                    const contenedor = document.getElementById(
                        "ticket-" + citaId
                    );

                    contenedor.innerHTML = crearContenidoTicket(ticket);
                    contenedor.hidden = false;

                } catch (error) {

                    alert(error.message);

                    boton.disabled = false;
                    boton.textContent = "Registrar pago";

                }

            });

        });


        // Escapar texto para evitar insertar HTML no deseado

        function escaparHTML(valor) {

            return String(valor ?? "").replace(/[&<>"']/g, caracter => ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            })[caracter]);

        }


        // Crear el contenido del ticket recién generado

        function crearContenidoTicket(datos) {

            const fechaPago = datos.fecha_pago
                ? new Date(
                    datos.fecha_pago.replace(" ", "T")
                ).toLocaleString("es-HN")
                : "";

            return `
                <div class="ticket">

                    <h3>BarberProStudio</h3>

                    <p class="ticket-subtitulo">
                        Comprobante de pago
                    </p>

                    <hr>

                    <p>
                        <strong>Ticket:</strong>
                        #${escaparHTML(datos.id)}
                    </p>

                    <p>
                        <strong>Cliente:</strong>
                        ${escaparHTML(datos.cliente)}
                    </p>

                    <p>
                        <strong>Barbero:</strong>
                        ${escaparHTML(datos.barbero)}
                    </p>

                    <p>
                        <strong>Servicio:</strong>
                        ${escaparHTML(datos.servicio)}
                    </p>

                    <p>
                        <strong>Fecha de cita:</strong>
                        ${escaparHTML(datos.fecha)}
                    </p>

                    <p>
                        <strong>Hora:</strong>
                        ${escaparHTML(datos.hora)}
                    </p>

                    <hr>

                    <h2>
                        Total pagado: L ${Number(datos.precio).toFixed(2)}
                    </h2>

                    <p><strong>Estado:</strong> PAGADO</p>

                    <p>
                        <strong>Fecha de pago:</strong>
                        ${escaparHTML(fechaPago)}
                    </p>

                    <hr>

                    <p class="ticket-final">
                        ¡Gracias por su preferencia!
                    </p>

                    <button
                        type="button"
                        onclick="imprimirTicket(this)"
                    >
                        Imprimir ticket
                    </button>

                </div>
            `;

        }


        // Mostrar u ocultar el ticket

        document.addEventListener("click", function(e) {

            const boton = e.target.closest(".boton-mostrar-ticket");

            if (!boton) return;

            const citaId = boton.dataset.ticket;

            const ticket = document.getElementById(
                "ticket-" + citaId
            );

            ticket.hidden = !ticket.hidden;

            boton.textContent = ticket.hidden
                ? "Mostrar ticket"
                : "Ocultar ticket";

        });


        // Imprimir solamente el ticket seleccionado

        function imprimirTicket(boton) {

            const contenido = boton.closest(".ticket").innerHTML;

            const ventana = window.open(
                "",
                "_blank",
                "width=400,height=600"
            );

            if (!ventana) {
                alert("Permite las ventanas emergentes para imprimir el ticket.");
                return;
            }

            ventana.document.write(`
                <!DOCTYPE html>
                <html lang="es">

                <head>
                    <meta charset="UTF-8">
                    <title>Ticket de pago</title>

                    <style>

                        body {
                            font-family: Arial, sans-serif;
                            padding: 20px;
                            color: #000;
                        }

                        .ticket {
                            max-width: 350px;
                            margin: auto;
                        }

                        h3, h2, .ticket-subtitulo, .ticket-final {
                            text-align: center;
                        }

                        p {
                            font-size: 13px;
                        }

                        button {
                            display: none;
                        }

                        hr {
                            border: none;
                            border-top: 1px dashed #555;
                        }

                    </style>

                </head>

                <body>

                    <div class="ticket">
                        ${contenido}
                    </div>

                </body>
                </html>
            `);

            ventana.document.close();
            ventana.focus();
            ventana.print();

        }

    </script>

</body>

</html>
