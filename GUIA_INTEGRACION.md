# 📋 Guía de Integración - Nuevos Estilos CSS

## ¿Qué he cambiado?

Se han creado **5 nuevos archivos CSS** que mejoran completamente el diseño e interfaz de SoftGaresp, manteniendo el **azul como color principal**:

```
✅ css/design-system.css    - Sistema de variables y colores
✅ css/components.css       - Botones, inputs, cards, etc.
✅ css/layout.css          - Header, navegación, estructura
✅ css/dashboard.css       - Estilos del dashboard
✅ css/login-modern.css    - Página de login rediseñada
```

## ✅ Ya Actualizado

La página **index.php** (login) ya está usando los nuevos estilos.

## 🔄 Próximos Pasos: Integrar en Otras Páginas

### Opción Recomendada: Incluir en Template Base

Si tienes un archivo de cabecera común (header.php), incluye allí los estilos:

```php
<?php
// En includes/header.php o donde declares los estilos
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo ?? 'SoftGaresp'; ?></title>
    
    <!-- Nuevo Sistema de Diseño -->
    <link rel="stylesheet" href="css/design-system.css?v=<?= (int) @filemtime(__DIR__ . '/../css/design-system.css') ?>">
    <link rel="stylesheet" href="css/components.css?v=<?= (int) @filemtime(__DIR__ . '/../css/components.css') ?>">
    <link rel="stylesheet" href="css/layout.css?v=<?= (int) @filemtime(__DIR__ . '/../css/layout.css') ?>">
    <link rel="stylesheet" href="css/dashboard.css?v=<?= (int) @filemtime(__DIR__ . '/../css/dashboard.css') ?>">
    
    <!-- Bootstrap (si lo usas) -->
    <link rel="stylesheet" href="css/bootstrap.min.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="fontawesome-free-6.5.1-web/css/all.min.css">
</head>
<body class="sistema-app">
    <!-- Tu contenido aquí -->
</body>
</html>
```

### Opción Individual: Actualizar Cada Página

Para cada archivo PHP que uses, actualiza la sección `<head>`:

#### Antes:
```php
<head>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/sistema.css">
    <link rel="stylesheet" href="css/login.css">
</head>
```

#### Ahora:
```php
<head>
    <link rel="stylesheet" href="css/design-system.css">
    <link rel="stylesheet" href="css/components.css">
    <link rel="stylesheet" href="css/layout.css">
    <link rel="stylesheet" href="css/dashboard.css">
    
    <!-- Bootstrap (opcional) -->
    <link rel="stylesheet" href="css/bootstrap.min.css">
</head>
```

---

## 📝 Archivos Recomendados para Actualizar

Prioritarios:
1. **clientes.php** - Tabla de clientes
2. **ventas.php** - Panel de ventas
3. **inventario.php** - Stock y productos
4. **reportes.php** - Reportes y análisis
5. **cotizacion.php** - Cotizaciones

Secundarios:
6. **pedido.php** - Gestión de pedidos
7. **comercial.php** - Área comercial
8. **contabilidad.php** - Contabilidad
9. **usuarios.php** - Gestión de usuarios
10. **configuraciones.php** - Configuraciones

---

## 🎨 Cómo Aprovechar los Nuevos Estilos

### Ejemplo 1: Mejorar un Botón

**Antes:**
```html
<button type="submit">Guardar</button>
```

**Ahora:**
```html
<button type="submit" class="btn btn-primary">Guardar</button>
```

### Ejemplo 2: Card de Panel

**Antes:**
```html
<div style="border: 1px solid #ccc; padding: 20px;">
    <h3>Título</h3>
    <p>Contenido</p>
</div>
```

**Ahora:**
```html
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Título</h3>
    </div>
    <div class="card-body">Contenido</div>
</div>
```

### Ejemplo 3: Formulario Mejorado

**Antes:**
```html
<input type="text" style="padding: 10px; border: 1px solid #ccc;">
```

**Ahora:**
```html
<div class="form-group">
    <label>Campo de Texto</label>
    <input type="text" class="form-control">
</div>
```

---

## 🎯 Clases CSS Disponibles

### Botones
```
.btn              - Botón base
.btn-primary      - Azul (primario)
.btn-secondary    - Neutro
.btn-outline-primary - Borde azul
.btn-sm           - Pequeño
.btn-lg           - Grande
.btn-icon         - Circular
```

### Inputs & Formularios
```
.form-group       - Grupo de formulario
.form-control     - Input/textarea/select
.form-help        - Texto de ayuda
.form-error       - Texto de error
```

### Cards
```
.card             - Card contenedor
.card-header      - Encabezado
.card-title       - Título de card
.card-body        - Cuerpo
.card-footer      - Pie de card
```

### Alerts
```
.alert            - Alert base
.alert-success    - Éxito (verde)
.alert-warning    - Advertencia (ámbar)
.alert-danger     - Error (rojo)
.alert-info       - Información (azul)
```

### Badges
```
.badge            - Badge base
.badge-success    - Verde
.badge-warning    - Ámbar
.badge-danger     - Rojo
```

### Tablas
```
.dataTable        - Tabla con estilos
table th          - Encabezado (azul claro)
table tbody tr:nth-child(even) - Filas alternadas
```

---

## 🔧 Variables CSS Disponibles

Puedes personalizar todo con variables CSS en tu propio CSS:

```css
/* Cambiar color primario */
:root {
    --color-primary-800: #145789;  /* Cambiar aquí */
}

/* Cambiar velocidad de animaciones */
:root {
    --transition-base: 250ms ease-in-out;
}

/* Cambiar radio de bordes */
:root {
    --radius-lg: 0.75rem;
}

/* Cambiar espaciado */
:root {
    --spacing-lg: 1.5rem;
}
```

---

## 📱 Estructura HTML Recomendada

```html
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Página | SoftGaresp</title>
    
    <!-- Sistema de Diseño -->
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
        <!-- Tu header aquí -->
    </header>
    
    <!-- CONTENIDO -->
    <main class="sistema-app">
        <section>
            <h2>Título de la Sección</h2>
            <!-- Tu contenido aquí -->
        </section>
    </main>
    
    <!-- FOOTER -->
    <footer class="site-footer">
        <!-- Tu footer aquí -->
    </footer>
    
</body>
</html>
```

---

## ✨ Tips & Trucos

### 1. Usar Gradiente Primario en Elementos
```css
background: var(--gradient-primary);
color: white;
```

### 2. Efecto Hover en Elementos
```html
<div class="card">
    <!-- El card automáticamente sube 4px al hover -->
</div>
```

### 3. Colores Semánticos
```html
<!-- Éxito (Verde) -->
<div class="alert alert-success">¡Guardado!</div>

<!-- Error (Rojo) -->
<div class="alert alert-danger">Ocurrió un error</div>

<!-- Advertencia (Ámbar) -->
<div class="alert alert-warning">Atención</div>

<!-- Información (Azul) -->
<div class="alert alert-info">Información</div>
```

### 4. Iconos con Colores
```html
<i class="fas fa-check" style="color: var(--color-success);"></i>
<i class="fas fa-exclamation" style="color: var(--color-warning);"></i>
```

### 5. Responsive Classes (Bootstrap compatible)
```html
<div class="row">
    <div class="col-md-6 col-lg-4">
        <!-- Responsive automático -->
    </div>
</div>
```

---

## 🚨 Incompatibilidades a Considerar

Algunos estilos antiguos podrían conflictuar:

- ❌ Evita usar `style="color: blue"` - Usa clases en su lugar
- ❌ Evita crear botones con `<input type="button">` - Usa `<button class="btn">`
- ⚠️ Los estilos de `login.css` antiguo ya no se necesitan

---

## 📊 Checklist de Implementación

- [ ] Revisar `ejemplo-integracion.html` para ver cómo se ve todo
- [ ] Incluir los 5 CSS en las páginas principales
- [ ] Actualizar botones con clase `.btn btn-primary`
- [ ] Mejorar formularios con `.form-group` y `.form-control`
- [ ] Envolver contenedores en `.card` cuando corresponda
- [ ] Usar `.alert` para mensajes importantes
- [ ] Verificar responsivo en móvil
- [ ] Personalizar colores si es necesario

---

## 🆘 Problema: Se ve mal algo

### Solución 1: Verifica el orden de CSS
Asegúrate que los CSS estén en este orden:
1. design-system.css
2. components.css
3. layout.css
4. dashboard.css
5. Tu CSS personalizado (última)

### Solución 2: Limpia caché del navegador
Presiona `Ctrl+Shift+Delete` y limpia caché.

### Solución 3: Revisa la consola del navegador
Presiona `F12` y busca errores en la consola.

### Solución 4: Verifica rutas de archivos
Las rutas deben ser relativas desde el raíz del sitio:
```
✅ href="css/design-system.css"
❌ href="/css/design-system.css" (en XAMPP puede no funcionar)
```

---

## 📞 Documentación Completa

Para más detalles, revisa:
- 📖 `css/DESIGN_IMPROVEMENTS.md` - Documentación técnica completa
- 🎨 `ejemplo-integracion.html` - Ejemplo visual interactivo
- 📋 Este archivo - Guía de integración

---

**¿Necesitas ayuda?** Revisa los archivos:
- CSS nuevos están en `/css/`
- Ejemplo en `/ejemplo-integracion.html`
- Documentación en `/css/DESIGN_IMPROVEMENTS.md`

**¡A mejorar tu software! 🚀**
