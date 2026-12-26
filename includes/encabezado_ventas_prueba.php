<?php
require_once __DIR__ . '/auth.php';
requerir_usuario_autenticado();
include_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/usuarios_perfil_db.php';

date_default_timezone_set('America/Mexico_City');
$fecha_actual = date("Y-m-d H:i:s");
$pagina_actual = basename($_SERVER['PHP_SELF']);
$nombreMostrar = nombreParaMostrar($conn);
$esAdministradorMenu = usuario_es_administrador();
$gruposMenu = array();
if ($esAdministradorMenu) {
  $gruposMenu[] = array(
    'nombre' => 'Ventas e inventario',
    'icono' => 'fa-cash-register',
    'enlaces' => array(
      array('Ventas', 'ventas.php', 'fa-cash-register', array('ventas.php')),
      array('Inventario', 'inventario.php', 'fa-boxes-stacked', array('inventario.php'))
    )
  );
  $gruposMenu[] = array(
    'nombre' => 'Impresión',
    'icono' => 'fa-print',
    'url' => 'impresion_inicio.php',
    'paginas' => array(
      'impresion_inicio.php',
      'impresion_v2.php',
      'impresion_v2_historial.php',
      'impresion_v2_contabilidad.php',
      'impresion_v2_compras.php',
      'impresion_v2_mantenimiento.php'
    )
  );
  $gruposMenu[] = array('nombre' => 'Recargas', 'icono' => 'fa-mobile-screen-button', 'url' => 'recargas.php');
  $gruposMenu[] = array('nombre' => 'Movimientos', 'icono' => 'fa-arrow-right-arrow-left', 'url' => 'movimiento.php', 'paginas' => array('movimiento.php', 'cierre_mensual.php'));
}
$grupoClientes = array(
  'nombre' => 'Clientes y servicios',
  'icono' => 'fa-users',
  'enlaces' => array(
    array('Clientes', 'clientes.php', 'fa-users', array('clientes.php', 'editarClientes.php')),
    array('Notas de servicio', 'servicios_notas.php', 'fa-clipboard-list', array('servicios_notas.php', 'catalogo_servicios.php', 'notaCliente.php', 'reportesnotas.php', 'editarNotas.php')),
    array('Comercial', 'comercial.php', 'fa-briefcase', array('comercial.php', 'pedido.php', 'pedidoLista.php', 'catalogoPixal.php', 'guardarPedido.php', 'cotizacion.php', 'guardarCotizacion.php', 'cotizacionPDF.php'))
  )
);
if ($esAdministradorMenu) {
  $gruposMenu[] = $grupoClientes;
} else {
  foreach ($grupoClientes['enlaces'] as $enlaceMenu) {
    $gruposMenu[] = array(
      'nombre' => $enlaceMenu[0],
      'url' => $enlaceMenu[1],
      'icono' => $enlaceMenu[2],
      'paginas' => $enlaceMenu[3]
    );
  }
}
if ($esAdministradorMenu) {
  $gruposMenu[] = array(
    'nombre' => 'Finanzas',
    'icono' => 'fa-calculator',
    'enlaces' => array(
      array('Contabilidad', 'contabilidad.php', 'fa-calculator', array('contabilidad.php')),
      array('Facturación', 'facturacion.php', 'fa-file-invoice-dollar', array('facturacion.php'))
    )
  );
  $gruposMenu[] = array(
    'nombre' => 'Reportes',
    'icono' => 'fa-chart-pie',
    'enlaces' => array(
      array('Consultas personalizadas', 'consultas.php', 'fa-chart-pie', array('consultas.php')),
      array('Reporte de ventas', 'reportesventas.php', 'fa-chart-line', array('reportesventas.php')),
      array('Reporte de notas', 'reportesnotas.php', 'fa-clipboard-list', array('reportesnotas.php'))
    )
  );
  $gruposMenu[] = array(
    'nombre' => 'Configuración',
    'icono' => 'fa-gear',
    'enlaces' => array(
      array('General', 'configuraciones.php', 'fa-sliders', array('configuraciones.php')),
      array('Usuarios', 'usuarios.php', 'fa-users-gear', array('usuarios.php')),
      array('Mi perfil', 'perfil.php', 'fa-user-pen', array('perfil.php'))
    )
  );
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SoftGaresp</title>
  <link rel="icon" href="img/logotipo.png" />
  <!-- ARCHIVOS PERSONALIZADOS -->
  <link rel="stylesheet" href="css/style.css?v=<?= (int) @filemtime(__DIR__ . '/../css/style.css') ?>" />
  <?php if (in_array($pagina_actual,   array('movimiento.php', 'cierre_mensual.php', 'recargas.php', 'inventario.php'), true)) { ?>
    <link rel="stylesheet" href="css/movimiento.css?v=<?= (int) @filemtime(__DIR__ . '/../css/movimiento.css') ?>" />
  <?php } ?>
  <!-- BOOTSTRAP -->
  <link href="css/bootstrap.min.css" rel="stylesheet" />
  <?php if ($pagina_actual === 'contabilidad.php') { ?>
    <link rel="stylesheet" href="css/contabilidad.css" />
  <?php } ?>
  <?php if ($pagina_actual === 'facturacion.php') { ?>
    <link rel="stylesheet" href="css/facturacion.css?v=<?= (int) @filemtime(__DIR__ . '/../css/facturacion.css') ?>" />
  <?php } ?>
  <?php if ($pagina_actual === 'consultas.php') { ?>
    <link rel="stylesheet" href="css/consultas.css?v=<?= (int) @filemtime(__DIR__ . '/../css/consultas.css') ?>" />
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
  <link rel="stylesheet" href="css/modales.css?v=<?= (int) @filemtime(__DIR__ . '/../css/modales.css') ?>" />
  <link rel="stylesheet" href="css/sistema-ventas-prueba.css?v=<?= (int) @filemtime(__DIR__ . '/../css/sistema-ventas-prueba.css') ?>" />
  <script src="js/menu.js?v=<?= (int) @filemtime(__DIR__ . '/../js/menu.js') ?>" defer></script>
</head>

<body class="sistema-app">
  <header class="site-header">
    <div class="header-top">
      <a class="brand-link" href="<?= pagina_inicio_usuario() ?>">
        <img src="img/logos.jpg" alt="Garesp Servicio Informático" id="logo" />
        <span class="brand-producto">SoftGaresp</span>
      </a>
      <div class="user-info">
        <?php if (usuario_es_administrador()) { ?>
          <a class="user-profile-link" href="usuarios.php" aria-label="Administrar usuarios" <?= $pagina_actual === 'usuarios.php' ? ' aria-current="page"' : '' ?>>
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
        <button type="button" class="menu-movil-boton" aria-expanded="false" aria-controls="navegacion-principal" aria-label="Abrir menú de navegación" title="Menú de navegación"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
      </div>
    </div>
    <nav id="navegacion-principal" class="main-nav<?= $esAdministradorMenu ? '' : ' nav-invitado' ?>" aria-label="Navegación principal">
      <ul class="nav-list">
        <?php foreach ($gruposMenu as $grupoMenu) {
          if (isset($grupoMenu['url'])) { ?>
            <li>
              <a href="<?= htmlspecialchars($grupoMenu['url'], ENT_QUOTES, 'UTF-8') ?>" class="nav-grupo-titulo<?= in_array($pagina_actual, isset($grupoMenu['paginas']) ? $grupoMenu['paginas'] : array($grupoMenu['url']), true) ? ' active' : '' ?>" <?= $pagina_actual === $grupoMenu['url'] ? ' aria-current="page"' : '' ?>>
                <i class="fa-solid <?= $grupoMenu['icono'] ?>" aria-hidden="true"></i>
                <span><?= htmlspecialchars($grupoMenu['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
              </a>
            </li>
          <?php
            continue;
          }
          $grupoActivo = false;
          foreach ($grupoMenu['enlaces'] as $enlaceMenu) {
            if (in_array($pagina_actual, $enlaceMenu[3], true)) {
              $grupoActivo = true;
              break;
            }
          }
          ?>
          <li class="nav-grupo">
            <details>
              <summary class="nav-grupo-titulo<?= $grupoActivo ? ' active' : '' ?>">
                <i class="fa-solid <?= $grupoMenu['icono'] ?>" aria-hidden="true"></i>
                <span><?= htmlspecialchars($grupoMenu['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                <i class="fa-solid fa-chevron-down nav-flecha" aria-hidden="true"></i>
              </summary>
              <ul class="nav-submenu">
                <?php foreach ($grupoMenu['enlaces'] as $enlaceMenu) { ?>
                  <li>
                    <a href="<?= htmlspecialchars($enlaceMenu[1], ENT_QUOTES, 'UTF-8') ?>" class="<?= in_array($pagina_actual, $enlaceMenu[3], true) ? 'active' : '' ?>" <?= $pagina_actual === $enlaceMenu[1] ? ' aria-current="page"' : '' ?>>
                      <i class="fa-solid <?= $enlaceMenu[2] ?>" aria-hidden="true"></i>
                      <span><?= htmlspecialchars($enlaceMenu[0], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                  </li>
                <?php } ?>
              </ul>
            </details>
          </li>
        <?php } ?>
      </ul>
    </nav>
  </header>