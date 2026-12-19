# 🎨 Cheat Sheet - Componentes Disponibles

## 🔘 Botones

```html
<!-- Primario (Azul Gradiente) -->
<button class="btn btn-primary">Guardar</button>

<!-- Secundario (Neutro) -->
<button class="btn btn-secondary">Cancelar</button>

<!-- Outline -->
<button class="btn btn-outline-primary">Editar</button>

<!-- Deshabilitado -->
<button class="btn btn-primary" disabled>Deshabilitado</button>

<!-- Tamaños -->
<button class="btn btn-sm btn-primary">Pequeño</button>
<button class="btn btn-primary">Normal</button>
<button class="btn btn-lg btn-primary">Grande</button>

<!-- Con Icono -->
<button class="btn btn-primary">
    <i class="fas fa-save"></i>
    Guardar
</button>

<!-- Circular (Icon Button) -->
<button class="btn btn-icon btn-primary">
    <i class="fas fa-plus"></i>
</button>
```

---

## 📝 Formularios

```html
<!-- Grupo de Formulario -->
<div class="form-group">
    <label for="nombre">Nombre Completo</label>
    <input type="text" id="nombre" class="form-control" placeholder="Ingresa tu nombre">
    <small class="form-help">Debe incluir nombre y apellido</small>
</div>

<!-- Email -->
<div class="form-group">
    <label for="email">Correo Electrónico</label>
    <input type="email" id="email" class="form-control" required>
</div>

<!-- Select -->
<div class="form-group">
    <label for="pais">País</label>
    <select id="pais" class="form-control">
        <option value="">Selecciona un país</option>
        <option value="mx">México</option>
        <option value="ar">Argentina</option>
    </select>
</div>

<!-- Textarea -->
<div class="form-group">
    <label for="comentarios">Comentarios</label>
    <textarea id="comentarios" class="form-control" placeholder="Escribe aquí..."></textarea>
</div>

<!-- Checkbox -->
<div class="form-group">
    <label>
        <input type="checkbox">
        Acepto los términos y condiciones
    </label>
</div>

<!-- Radio -->
<div class="form-group">
    <label>
        <input type="radio" name="opcion">
        Opción 1
    </label>
    <label>
        <input type="radio" name="opcion">
        Opción 2
    </label>
</div>

<!-- Con Error -->
<div class="form-group">
    <label for="campo">Campo</label>
    <input type="text" id="campo" class="form-control" value="Valor inválido">
    <small class="form-error">Este campo es requerido</small>
</div>
```

---

## 🃏 Cards

```html
<!-- Card Simple -->
<div class="card">
    <div class="card-body">
        Contenido simple
    </div>
</div>

<!-- Card Completa -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Título de la Card</h2>
    </div>
    <div class="card-body">
        Contenido principal aquí
    </div>
    <div class="card-footer">
        <button class="btn btn-primary">Acción</button>
    </div>
</div>

<!-- Card con Icono -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-users" style="color: var(--color-primary-600);"></i>
            Clientes Activos
        </h3>
    </div>
    <div class="card-body">
        <div style="font-size: 2rem; font-weight: bold; color: var(--color-primary-600);">
            245
        </div>
    </div>
</div>

<!-- Card Hover (Se eleva automáticamente) -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Interactiva</h3>
    </div>
    <div class="card-body">Pasa el mouse sobre mí</div>
</div>
```

---

## ⚠️ Alerts

```html
<!-- Éxito (Verde) -->
<div class="alert alert-success" role="alert">
    <i class="fas fa-check-circle"></i>
    <span>¡Operación completada exitosamente!</span>
</div>

<!-- Peligro/Error (Rojo) -->
<div class="alert alert-danger" role="alert">
    <i class="fas fa-times-circle"></i>
    <span>Ocurrió un error durante la operación</span>
</div>

<!-- Advertencia (Ámbar) -->
<div class="alert alert-warning" role="alert">
    <i class="fas fa-exclamation-circle"></i>
    <span>Por favor revisa los datos antes de continuar</span>
</div>

<!-- Información (Azul) -->
<div class="alert alert-info" role="alert">
    <i class="fas fa-info-circle"></i>
    <span>Esta es una información importante</span>
</div>

<!-- Sin icono -->
<div class="alert alert-success">Mensaje simple</div>
```

---

## 🏷️ Badges y Chips

```html
<!-- Badge Azul (Primario) -->
<span class="badge">Pendiente</span>

<!-- Badges Colores -->
<span class="badge badge-success">Completado</span>
<span class="badge badge-warning">En Proceso</span>
<span class="badge badge-danger">Cancelado</span>

<!-- Con Icono -->
<span class="badge badge-success">
    <i class="fas fa-check"></i>
    Aprobado
</span>

<!-- En tabla -->
<td>
    <span class="badge badge-success">Activo</span>
</td>
```

---

## 📊 Tablas

```html
<table class="dataTable">
    <thead>
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Email</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>#1001</td>
            <td>Juan Pérez</td>
            <td>juan@example.com</td>
            <td><span class="badge badge-success">Activo</span></td>
            <td>
                <button class="btn btn-sm btn-outline-primary">Editar</button>
            </td>
        </tr>
        <tr>
            <td>#1002</td>
            <td>María García</td>
            <td>maria@example.com</td>
            <td><span class="badge badge-warning">Pendiente</span></td>
            <td>
                <button class="btn btn-sm btn-outline-primary">Editar</button>
            </td>
        </tr>
    </tbody>
</table>
```

---

## 🔄 Loaders

```html
<!-- Loader Spinning -->
<div class="loader"></div>

<!-- Con Texto -->
<div style="text-align: center;">
    <div class="loader" style="margin: 0 auto;"></div>
    <p>Cargando...</p>
</div>
```

---

## 📈 Progress Bars

```html
<!-- Progress 50% -->
<div class="progress">
    <div class="progress-bar" style="width: 50%;"></div>
</div>

<!-- Progress 100% -->
<div class="progress">
    <div class="progress-bar" style="width: 100%;"></div>
</div>

<!-- Con Label -->
<div>
    <label>Descarga: 75%</label>
    <div class="progress">
        <div class="progress-bar" style="width: 75%;"></div>
    </div>
</div>
```

---

## 🏠 Estructura de Página

```html
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Página</title>
    
    <!-- CSS del Sistema -->
    <link rel="stylesheet" href="css/design-system.css">
    <link rel="stylesheet" href="css/components.css">
    <link rel="stylesheet" href="css/layout.css">
    <link rel="stylesheet" href="css/dashboard.css">
    
    <!-- Iconos -->
    <link rel="stylesheet" href="fontawesome-free-6.5.1-web/css/all.min.css">
</head>
<body class="sistema-app">
    
    <!-- HEADER -->
    <header class="site-header">
        <div class="header-top">
            <a href="#" class="brand-link">
                <img id="logo" src="img/logonegro.png" alt="Logo">
                <span class="brand-producto">SoftGaresp</span>
            </a>
            
            <div class="user-info">
                <div class="user-avatar">JD</div>
                <div>
                    <a href="#" class="user-profile-link">Usuario</a>
                    <button class="btn btn-sm">Salir</button>
                </div>
            </div>
        </div>
        
        <!-- NAVEGACIÓN -->
        <nav class="main-nav">
            <ul class="nav-list">
                <li><a href="#" class="active"><i class="fas fa-home"></i>Inicio</a></li>
                <li><a href="#"><i class="fas fa-users"></i>Clientes</a></li>
                <li><a href="#"><i class="fas fa-shopping-cart"></i>Ventas</a></li>
            </ul>
        </nav>
    </header>
    
    <!-- CONTENIDO -->
    <main class="sistema-app">
        <section>
            <h2>Mi Sección</h2>
            
            <!-- Contenido aquí -->
            <div class="card">
                <div class="card-body">Mi contenido</div>
            </div>
        </section>
    </main>
    
    <!-- FOOTER -->
    <footer class="site-footer">
        <p>&copy; 2024 SoftGaresp</p>
    </footer>
    
</body>
</html>
```

---

## 🎨 Colores de Texto

```html
<!-- Texto Primario (Azul) -->
<p style="color: var(--color-primary-600);">Texto principal</p>

<!-- Texto Neutro -->
<p style="color: var(--color-neutral-700);">Texto normal</p>

<!-- Texto Secundario (Gris) -->
<p style="color: var(--color-neutral-500);">Texto secundario</p>

<!-- Texto de Éxito -->
<p style="color: var(--color-success);">Éxito</p>

<!-- Texto de Error -->
<p style="color: var(--color-danger);">Error</p>
```

---

## 🌈 Fondos Coloreados

```html
<!-- Fondo Azul Claro -->
<div style="background: var(--color-primary-50); padding: 1rem;">
    Contenido sobre fondo azul claro
</div>

<!-- Fondo Gradiente Primario -->
<div style="background: var(--gradient-primary); color: white; padding: 2rem;">
    Contenido sobre gradiente azul
</div>

<!-- Fondo Neutro -->
<div style="background: var(--color-neutral-100); padding: 1rem;">
    Contenido sobre fondo gris claro
</div>
```

---

## 📱 Responsivo

```html
<!-- Grid de Bootstrap (funciona con nuestros estilos) -->
<div class="row">
    <div class="col-md-6 col-lg-4">
        <div class="card">Desktop 4 col | Tablet 6 col</div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card">Desktop 4 col | Tablet 6 col</div>
    </div>
    <div class="col-md-6 col-lg-4">
        <div class="card">Desktop 4 col | Tablet 6 col</div>
    </div>
</div>

<!-- Stack en móvil automáticamente -->
```

---

## 💡 Tips Rápidos

| Situación | Usar |
|-----------|------|
| Botón importante | `.btn btn-primary` |
| Botón secundario | `.btn btn-secondary` |
| Botón de borde | `.btn btn-outline-primary` |
| Tarjeta contenedor | `.card` + `.card-header/body/footer` |
| Mensaje éxito | `.alert alert-success` |
| Mensaje error | `.alert alert-danger` |
| Campo de texto | `.form-control` |
| Tabla datos | `.dataTable` |
| Etiqueta estado | `.badge` + `.badge-success/warning/danger` |

---

**¡Listo para usar! 🚀**

Todos estos componentes están integrados en:
- `css/design-system.css`
- `css/components.css`
- `css/layout.css`
- `css/dashboard.css`
