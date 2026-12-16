<?php include_once 'includes/encabezado.php' ?>

<main class="configuracion-page">
  <header class="configuracion-encabezado">
    <div>
      <span>Administración del sistema</span>
      <h1>Configuración</h1>
    </div>
  </header>

  <section class="configuracion-acciones" aria-label="Acciones de configuración">
    <article class="configuracion-accion">
      <span class="configuracion-accion-icono" aria-hidden="true"><i class="fa-solid fa-users-gear"></i></span>
      <div class="configuracion-accion-contenido">
        <h2>Usuarios</h2>
        <p>Administra las cuentas, sus permisos y su estado. Las cuentas desactivadas conservan sus registros.</p>
        <a class="configuracion-boton configuracion-boton-secundario configuracion-boton-blanco" href="usuarios.php" aria-label="Administrar usuarios" style="color:#FFFFFF !important;">
          <i class="fa-solid fa-users-gear" aria-hidden="true"></i>
          Administrar usuarios
        </a>
      </div>
    </article>

    <article class="configuracion-accion">
      <span class="configuracion-accion-icono configuracion-accion-icono-respaldo" aria-hidden="true"><i class="fa-solid fa-database"></i></span>
      <div class="configuracion-accion-contenido">
        <h2>Respaldo</h2>
        <p>Descarga un respaldo de la estructura y los datos de la base de datos.</p>
        <form action="respaldo.php" method="post">
          <button id="btnRespaldo" class="configuracion-boton configuracion-boton-principal configuracion-boton-blanco" type="submit" aria-label="Descargar respaldo SQL" style="color:#FFFFFF !important;">
            <i class="fa-solid fa-download" aria-hidden="true"></i>
            Descargar respaldo SQL
          </button>
        </form>
      </div>
    </article>
  </section>

  <section class="configuracion-seguridad">
    <h2><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Datos de acceso de equipos</h2>
    <p>Las contraseñas y patrones de las notas se guardan cifrados, no se incluyen en el PDF y se conservan tras la entrega. Los respaldos pueden contener copias cifradas.</p>
    <p>Respalda por separado la clave <code>C:\xampp\softgaresp-secrets\notas.key</code> en un lugar seguro. Sin ella no podrán recuperarse las credenciales guardadas. Si se usa otra ubicación, configura la variable <code>SOFTGARESP_NOTAS_KEY_FILE</code> para el servidor.</p>
    <p>Las credenciales solo se pueden consultar o modificar desde este equipo mediante localhost o mediante una conexión HTTPS.</p>
  </section>
</main>

<?php include_once 'includes/footer.php'; ?>