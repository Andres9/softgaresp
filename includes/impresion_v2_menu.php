<?php
$pagina_impresion_v2 = basename($_SERVER['PHP_SELF']);

$opciones_impresion_v2 = [
    [
        'nombre' => 'Registrar impresiones',
        'descripcion' => 'Registro de trabajos',
        'archivo' => 'impresion_v2.php',
        'icono' => 'fa-print'
    ],
    [
        'nombre' => 'Comprobantes',
        'descripcion' => 'Historial y comprobantes',
        'archivo' => 'impresion_v2_historial.php',
        'icono' => 'fa-file-invoice'
    ],
    [
        'nombre' => 'Contabilidad',
        'descripcion' => 'Resumen financiero V2',
        'archivo' => 'impresion_v2_contabilidad.php',
        'icono' => 'fa-chart-line'
    ],
    [
        'nombre' => 'Compras de insumos',
        'descripcion' => 'Registro de compras',
        'archivo' => 'impresion_v2_compras.php',
        'icono' => 'fa-cart-shopping'
    ],
    [
        'nombre' => 'Mantenimiento',
        'descripcion' => 'Servicios y reparaciones',
        'archivo' => 'impresion_v2_mantenimiento.php',
        'icono' => 'fa-screwdriver-wrench'
    ]
];
?>

<style>
    .impresion-v2-menu {
        max-width: 1200px;
        margin: 24px auto;
        padding: 0 20px;
    }

    .impresion-v2-menu-lista {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 14px;
    }

    .impresion-v2-menu-enlace {
        display: flex;
        align-items: center;
        gap: 14px;
        min-height: 76px;
        padding: 15px 18px;
        color: #101b32;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        text-decoration: none;
        transition: border-color .2s, background .2s, transform .2s;
    }

    .impresion-v2-menu-enlace:hover {
        color: #087f8c;
        border-color: #087f8c;
        transform: translateY(-2px);
    }

    .impresion-v2-menu-enlace.activo {
        color: #087f8c;
        background: #edf8f9;
        border-color: #087f8c;
        box-shadow: 0 2px 8px rgba(8, 127, 140, .10);
    }

    .impresion-v2-menu-icono {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        width: 42px;
        height: 42px;
        color: #087f8c;
        background: #e8f5f6;
        border-radius: 10px;
        font-size: 18px;
    }

    .impresion-v2-menu-texto {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .impresion-v2-menu-texto strong {
        font-size: 14px;
    }

    .impresion-v2-menu-texto small {
        color: #64748b;
        font-size: 12px;
    }

    @media (max-width: 700px) {
        .impresion-v2-menu {
            padding: 0 12px;
            margin: 16px auto;
        }

        .impresion-v2-menu-lista {
            grid-template-columns: 1fr;
            gap: 9px;
        }

        .impresion-v2-menu-enlace {
            min-height: 64px;
        }
    }
</style>

<nav class="impresion-v2-menu" aria-label="Menú de impresión V2">
    <div class="impresion-v2-menu-lista">
        <?php foreach ($opciones_impresion_v2 as $opcion) {
            $activo = $pagina_impresion_v2 === $opcion['archivo'];
        ?>
            <a
                href="<?= htmlspecialchars($opcion['archivo'], ENT_QUOTES, 'UTF-8') ?>"
                class="impresion-v2-menu-enlace<?= $activo ? ' activo' : '' ?>"
                <?= $activo ? 'aria-current="page"' : '' ?>>
                <span class="impresion-v2-menu-icono">
                    <i class="fa-solid <?= htmlspecialchars($opcion['icono'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                </span>

                <span class="impresion-v2-menu-texto">
                    <strong><?= htmlspecialchars($opcion['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <small><?= htmlspecialchars($opcion['descripcion'], ENT_QUOTES, 'UTF-8') ?></small>
                </span>
            </a>
        <?php } ?>
    </div>
</nav>