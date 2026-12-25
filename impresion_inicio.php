<?php
include_once __DIR__ . '/includes/encabezado.php';
?>

<main class="impresion-inicio">
    <section class="impresion-inicio-encabezado">
        <span class="impresion-inicio-etiqueta">
            GARESP SERVICIO INFORMÁTICO
        </span>

        <h1>Centro de impresión</h1>

        <p>
            Selecciona el sistema que deseas utilizar para registrar
            y consultar tus trabajos de impresión.
        </p>
    </section>

    <section class="impresion-inicio-opciones">

        <a href="impresion.php" class="impresion-opcion impresion-opcion-anterior">
            <div class="impresion-opcion-icono">
                <i class="fa-solid fa-print" aria-hidden="true"></i>
            </div>

            <div class="impresion-opcion-contenido">
                <span class="impresion-opcion-etiqueta">
                    SISTEMA ORIGINAL
                </span>

                <h2>Impresión anterior</h2>

                <p>
                    Accede al sistema tradicional, con sus registros,
                    historial y reportes existentes.
                </p>

                <span class="impresion-opcion-accion">
                    Entrar al sistema
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </span>
            </div>
        </a>

        <a href="impresion_v2.php" class="impresion-opcion impresion-opcion-v2">
            <div class="impresion-opcion-icono">
                <i class="fa-solid fa-print" aria-hidden="true"></i>
            </div>

            <div class="impresion-opcion-contenido">
                <span class="impresion-opcion-etiqueta">
                    NUEVO SISTEMA
                </span>

                <h2>Impresión V2</h2>

                <p>
                    Registra trabajos por conceptos, calcula costos,
                    reservas y ganancias disponibles.
                </p>

                <span class="impresion-opcion-accion">
                    Entrar al nuevo sistema
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </span>
            </div>
        </a>

    </section>

    <p class="impresion-inicio-nota">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        Ambos sistemas mantienen sus registros, historiales y reportes
        completamente independientes.
    </p>
</main>

<style>
    .impresion-inicio {
        width: min(100% - 32px, 1050px);
        margin: 42px auto;
    }

    .impresion-inicio-encabezado {
        margin-bottom: 32px;
    }

    .impresion-inicio-etiqueta {
        color: #2877A9;
        font-size: .75rem;
        font-weight: 700;
        letter-spacing: 1.5px;
    }

    .impresion-inicio-encabezado h1 {
        margin: 8px 0;
        color: #17324D;
        font-size: clamp(1.8rem, 4vw, 2.4rem);
        font-weight: 750;
    }

    .impresion-inicio-encabezado p {
        max-width: 650px;
        color: #708092;
        line-height: 1.6;
    }

    .impresion-inicio-opciones {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .impresion-opcion {
        display: flex;
        gap: 18px;
        min-height: 230px;
        padding: 26px;
        border: 1px solid #D7E0E8;
        border-radius: 10px;
        background: #FFF;
        color: #17324D;
        text-decoration: none;
        box-shadow: 0 5px 18px rgba(16, 36, 58, .06);
        transition: transform .18s ease, box-shadow .18s ease,
            border-color .18s ease;
    }

    .impresion-opcion:hover {
        transform: translateY(-3px);
        border-color: #8CB6D2;
        box-shadow: 0 10px 25px rgba(16, 36, 58, .12);
        color: #17324D;
    }

    .impresion-opcion:focus-visible {
        outline: 3px solid #3989C5;
        outline-offset: 4px;
    }

    .impresion-opcion-icono {
        display: grid;
        flex: 0 0 58px;
        width: 58px;
        height: 58px;
        place-items: center;
        border-radius: 10px;
        background: #EAF3F9;
        color: #145789;
        font-size: 1.6rem;
    }

    .impresion-opcion-v2 .impresion-opcion-icono {
        background: #E8F5F3;
        color: #168477;
    }

    .impresion-opcion-contenido {
        min-width: 0;
    }

    .impresion-opcion-etiqueta {
        color: #708092;
        font-size: .7rem;
        font-weight: 750;
        letter-spacing: 1px;
    }

    .impresion-opcion h2 {
        margin: 8px 0;
        color: #17324D;
        font-size: 1.35rem;
        font-weight: 750;
    }

    .impresion-opcion p {
        margin: 0 0 22px;
        color: #708092;
        font-size: .9rem;
        line-height: 1.6;
    }

    .impresion-opcion-accion {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        color: #145789;
        font-size: .9rem;
        font-weight: 750;
    }

    .impresion-opcion-v2 .impresion-opcion-accion {
        color: #168477;
    }

    .impresion-inicio-nota {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-top: 25px;
        padding: 15px 18px;
        border: 1px solid #D7E5EF;
        border-radius: 8px;
        background: #F0F6FA;
        color: #526579;
        font-size: .85rem;
        line-height: 1.5;
    }

    .impresion-inicio-nota i {
        margin-top: 3px;
        color: #145789;
    }

    @media (max-width: 650px) {
        .impresion-inicio {
            margin-top: 25px;
        }

        .impresion-inicio-opciones {
            grid-template-columns: 1fr;
        }

        .impresion-opcion {
            min-height: auto;
            padding: 20px;
        }
    }
</style>

<?php include_once __DIR__ . '/includes/footer.php'; ?>