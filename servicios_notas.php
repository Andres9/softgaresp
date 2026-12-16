<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
include __DIR__ . '/includes/encabezado.php';
?>
<main class="comercial-page">
  <section class="comercial-hero">
    <div>
      <span class="comercial-eyebrow">Gestión de servicios</span>
      <h1>Notas de servicio</h1>
      <p>Registra notas de servicio, consulta el catálogo y revisa sus reportes.</p>
    </div>
    <span class="comercial-hero-icon"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i></span>
  </section>

  <?php include __DIR__ . '/app/Views/notas_subnav.php'; ?>

  <form action="buscar.php" method="get" class="d-flex gap-2 my-3" role="search">
    <label for="busqueda-global" class="visually-hidden">Búsqueda global</label>
    <input id="busqueda-global" type="search" name="q" class="form-control" placeholder="Buscar clientes, notas<?= usuario_es_administrador() ? ' o ventas' : '' ?>" minlength="2" maxlength="100" required>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Buscar</button>
  </form>

  <div class="comercial-opciones">
    <a class="comercial-opcion" href="notaCliente.php">
      <span class="comercial-opcion-icon"><i class="fa-solid fa-clipboard-list" aria-hidden="true"></i></span>
      <span><strong>Nota</strong><small>Registra y consulta notas de servicio.</small></span>
      <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
    </a>
    <a class="comercial-opcion" href="catalogo_servicios.php">
      <span class="comercial-opcion-icon"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span>
      <span><strong>Catálogo de servicios</strong><small>Consulta los servicios disponibles y sus precios de referencia.</small></span>
      <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
    </a>
    <a class="comercial-opcion" href="reportesnotas.php">
      <span class="comercial-opcion-icon"><i class="fa-solid fa-note-sticky" aria-hidden="true"></i></span>
      <span><strong>Reportes de notas</strong><small>Consulta los reportes de servicios registrados.</small></span>
      <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
    </a>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
