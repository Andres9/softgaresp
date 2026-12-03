<?php
require_once __DIR__ . '/auth.php';
requerir_usuario_autenticado();
include_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/usuarios_perfil_db.php';

date_default_timezone_set('America/Mexico_City');
$fecha_actual = date("Y-m-d H:i:s");
$pagina_actual = basename($_SERVER['PHP_SELF']);
$nombreMostrar = nombreParaMostrar($conn);
?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SoftGaresp</title>
  <link rel="icon" href="img/logotipo.png" />
  <!-- ARCHIVOS PERSONALIZADOS -->
  <link rel="stylesheet" href="css/style.css" />
  <?php if (in_array($pagina_actual, array('movimiento.php', 'cierre_mensual.php', 'recargas.php'), true)) { ?>
  <link rel="stylesheet" href="css/movimiento.css" />
  <?php } ?>
  <!-- BOOTSTRAP -->
  <link href="css/bootstrap.min.css" rel="stylesheet" />
  <?php if ($pagina_actual === 'contabilidad.php') { ?>
  <link rel="stylesheet" href="css/contabilidad.css" />
  <?php } ?>

  <!-- DATATABLES -->
  <link rel="stylesheet" href="css/datatables.min.css" />
  <link rel="stylesheet" href="css/responsive.dataTables.min.css" />
  <?php if (in_array($pagina_actual, array('comercial.php', 'pedido.php', 'pedidoLista.php', 'cotizacion.php', 'catalogoPixal.php', 'servicios_notas.php', 'catalogo_servicios.php', 'notaCliente.php', 'reportesnotas.php'), true)) { ?>
  <link rel="stylesheet" href="css/comercial.css" />
  <?php } ?>
  <?php if ($pagina_actual === 'cotizacion.php') { ?>
  <link rel="stylesheet" href="css/cotizacion.css" />
  <?php } ?>
  <?php if (in_array($pagina_actual, array('pedido.php', 'pedidoLista.php', 'catalogoPixal.php', 'catalogo_servicios.php'), true)) { ?>
  <link rel="stylesheet" href="css/pedido.css" />
  <?php } ?>
  <?php if ($pagina_actual === 'catalogo_servicios.php') { ?>
  <link rel="stylesheet" href="css/catalogo_servicios.css" />
  <?php } ?>
  <?php if ($pagina_actual === 'notaCliente.php') { ?>
  <link rel="stylesheet" href="css/nota.css" />
  <script src="js/nota.js" defer></script>
  <script src="js/nota-servicios.js" defer></script>
  <script src="js/nota-equipos.js" defer></script>
  <?php } ?>


  <link rel="stylesheet" href="css/select2.min.css" />
  <link rel="stylesheet" href="css/selectores.css" />


  <!-- FUENTES -->
  <link rel="stylesheet" href="fontawesome-free-6.5.1-web/fontawesome-free-6.5.1-web/css/all.min.css" />
</head>

<body>
  <header class="site-header">
    <div class="header-top">
      <a class="brand-link" href="<?= pagina_inicio_usuario() ?>">
        <img src="img/logos.jpg" alt="logotipo" id="logo"/>
      </a>
      <div class="user-info">
        <?php if (usuario_es_administrador()) { ?>
        <a class="user-profile-link" href="usuarios.php" aria-label="Administrar usuarios"<?= $pagina_actual === 'usuarios.php' ? ' aria-current="page"' : '' ?>>
        <?php } else { ?>
        <span class="user-profile-link">
        <?php } ?>
          <span class="user-avatar"><i class="fa-solid fa-user" aria-hidden="true"></i></span>
          <span><?= htmlspecialchars($nombreMostrar, ENT_QUOTES, 'UTF-8') ?></span>
        <?php if (usuario_es_administrador()) { ?>
        </a>
        <?php } else { ?>
        </span>
        <?php } ?>
        <form action="logout.php" method="post">
          <input type="hidden" name="token_csrf" value="<?= htmlspecialchars(token_csrf(), ENT_QUOTES, 'UTF-8') ?>">
          <button type="submit" class="btn btn-outline-primary btn-sm">Cerrar sesión</button>
        </form>
      </div>
    </div>
    <nav class="main-nav" aria-label="Navegación principal">
      <ul class="nav-list">
        <?php if (usuario_es_administrador()) { ?>
        <li>
          <a href="contabilidad.php" class="<?= $pagina_actual === 'contabilidad.php' ? 'active' : '' ?>" aria-current="<?= $pagina_actual === 'contabilidad.php' ? 'page' : 'false' ?>">
            <i class="fa-solid fa-calculator" aria-hidden="true"></i><span>Contabilidad</span></a>
        </li>
        <li>
          <a href="movimiento.php" class="<?= in_array($pagina_actual, array('movimiento.php', 'cierre_mensual.php'), true) ? 'active' : '' ?>" aria-current="<?= in_array($pagina_actual, array('movimiento.php', 'cierre_mensual.php'), true) ? 'page' : 'false' ?>">
            <i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i><span>Movimiento</span></a>
        </li>
        <li>
          <a href="recargas.php" class="<?= $pagina_actual === 'recargas.php' ? 'active' : '' ?>" <?= $pagina_actual === 'recargas.php' ? 'aria-current="page"' : '' ?>>
            <i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i><span>Recargas</span></a>
        </li>
        <li>
          <a href="impresion.php" class="<?= $pagina_actual === 'impresion.php' ? 'active' : '' ?>" aria-current="<?= $pagina_actual === 'impresion.php' ? 'page' : 'false' ?>">
            <i class="fa-solid fa-print" aria-hidden="true"></i><span>Impresión</span></a>
        </li>
        <li>
          <a href="ventas.php" class="<?= $pagina_actual === 'ventas.php' ? 'active' : '' ?>" aria-current="<?= $pagina_actual === 'ventas.php' ? 'page' : 'false' ?>">
            <i class="fa-solid fa-cash-register" aria-hidden="true"></i><span>Ventas</span></a>
        </li>
        <?php } ?>
        <li>
          <a href="clientes.php" class="<?= $pagina_actual === 'clientes.php' ? 'active' : '' ?>" aria-current="<?= $pagina_actual === 'clientes.php' ? 'page' : 'false' ?>">
            <i class="fa-solid fa-users" aria-hidden="true"></i><span>Clientes</span></a>
        </li>
        <li>
          <a href="servicios_notas.php" class="<?= in_array($pagina_actual, array('servicios_notas.php', 'catalogo_servicios.php', 'notaCliente.php', 'reportesnotas.php'), true) ? 'active' : '' ?>" <?= $pagina_actual === 'servicios_notas.php' ? 'aria-current="page"' : '' ?>>
            <i class="fa-solid fa-clipboard-list" aria-hidden="true"></i><span>Notas de servicio</span></a>
        </li>
        <li>
          <a href="comercial.php" class="<?= in_array($pagina_actual, array('comercial.php', 'pedido.php', 'pedidoLista.php', 'catalogoPixal.php', 'guardarPedido.php', 'cotizacion.php', 'guardarCotizacion.php', 'cotizacionPDF.php'), true) ? 'active' : '' ?>" <?= $pagina_actual === 'comercial.php' ? 'aria-current="page"' : '' ?>>
            <i class="fa-solid fa-briefcase" aria-hidden="true"></i><span>Comercial</span></a>
        </li>
        <?php if (usuario_es_administrador()) { ?>
        <li>
          <a href="consultas.php" class="<?= $pagina_actual === 'consultas.php' ? 'active' : '' ?>" aria-current="<?= $pagina_actual === 'consultas.php' ? 'page' : 'false' ?>">
            <i class="fa-solid fa-chart-pie" aria-hidden="true"></i><span>Reportes</span></a>
        </li>
        <?php } ?>
        <?php if (usuario_es_administrador()) { ?>
        <li>
          <a href="reportesventas.php" class="<?= $pagina_actual === 'reportesventas.php' ? 'active' : '' ?>" aria-current="<?= $pagina_actual === 'reportesventas.php' ? 'page' : 'false' ?>">
            <i class="fa-solid fa-chart-line" aria-hidden="true"></i><span>R. ventas</span></a>
        </li>
        <li>
          <a href="configuraciones.php" class="<?= $pagina_actual === 'configuraciones.php' ? 'active' : '' ?>" aria-current="<?= $pagina_actual === 'configuraciones.php' ? 'page' : 'false' ?>">
            <i class="fa-solid fa-gear" aria-hidden="true"></i><span>Configuración</span></a>
        </li>
        <?php } ?>
      </ul>
    </nav>
  </header>
