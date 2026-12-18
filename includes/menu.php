
<?php
// La variable $paginaActiva indica qué sección está seleccionada.
?>

<aside class="sidebar">

    <div class="sidebar-logo">
        <h2>BarberProStudio</h2>
        <p>Barbería</p>
    </div>

    <nav class="sidebar-menu">

        <a
            href="principal.php"
            class="<?php echo ($paginaActiva === 'dashboard') ? 'activo' : ''; ?>"
        >
            <span class="sidebar-icono">▦</span>
            Dashboard
        </a>

        <a
            href="citas.php"
            class="<?php echo ($paginaActiva === 'citas') ? 'activo' : ''; ?>"
        >
            <span class="sidebar-icono">▣</span>
            Citas
        </a>

        <a
            href="clientes.php"
            class="<?php echo ($paginaActiva === 'clientes') ? 'activo' : ''; ?>"
        >
            <span class="sidebar-icono">♙</span>
            Clientes
        </a>

        <a
            href="barberos.php"
            class="<?php echo ($paginaActiva === 'barberos') ? 'activo' : ''; ?>"
        >
            <span class="sidebar-icono">✂</span>
            Barberos
        </a>

        <a
            href="servicios.php"
            class="<?php echo ($paginaActiva === 'servicios') ? 'activo' : ''; ?>"
        >
            <span class="sidebar-icono">▤</span>
            Servicios
        </a>

        <a
            href="pagos.php"
            class="<?php echo ($paginaActiva === 'pagos') ? 'activo' : ''; ?>"
        >
            <span class="sidebar-icono">＄</span>
            Pagos
        </a>

    </nav>

    <div class="sidebar-footer">
        <p>Administrador</p>
        <p><?php echo $nombre; ?></p>

        <a href="cerrar_sesion.php">
            ↪ Cerrar sesión
        </a>
    </div>

</aside>
