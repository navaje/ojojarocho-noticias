# ojojarocho-noticias

Sistema automático de **noticias locales** para [ojojarocho.online](https://ojojarocho.online).

Lee RSS de medios de Veracruz, filtra por proximidad a **Cardel, Xalapa, Veracruz y alrededores**, clasifica el tipo de noticia (alerta vial, clima, seguridad, general), evita duplicados y publica en WordPress (entradas de la categoría **Noticias locales** + página **Noticias de hoy**). Las noticias de vialidad y clima se publican solas; las de seguridad y otras quedan como **pendientes** para tu revisión. Las publicadas se cross-postean a tu página de **Facebook**, **Instagram** y **X (Twitter)**.

## ⭐ Instalación recomendada (plugin WordPress v3, sin SSH)

Todo el sistema vive en **un solo archivo PHP** dentro de WordPress:

```
wp-plugin/ojojarocho-noticias/ojojarocho-noticias.php
```

- **Bot integrado**: lee los feeds cada 30 min con **WP-Cron** (no requiere cron del hosting ni Python).
- **Panel "Noticias"** en el escritorio: ejecutar ahora, feeds activos, tipos automáticos, log de corridas y tabla de publicadas/pendientes.
- **Redes sociales**: configuración de Facebook, Instagram y X (Twitter) desde el mismo panel.
- **Página rediseñada**: ticker "ÚLTIMA HORA", filtros por tipo, nota destacada y tarjetas con borde de color por categoría. Shortcodes: `[noticias_hoy limite="12"]` y `[noticias_recientes n="5"]`.
- **Créditos de fuente**: cada nota enlaza al medio original (`rel="nofollow"`); la imagen destacada es una tarjeta PNG propia generada por el bot (evita usar fotos con derechos de autor).

Pasos:

1. Descarga [wp-plugin/ojojarocho-noticias/ojojarocho-noticias.php](wp-plugin/ojojarocho-noticias/ojojarocho-noticias.php) (botón **Raw**).
2. Crea la carpeta `wp-content/plugins/ojojarocho-noticias/` y sube ahí el archivo (o reinstálalo vía Plugin File Editor si ya estaba instalado).
3. Activa el plugin. Menú **Noticias** aparecerá en el escritorio.
4. Crea la página "Noticias de hoy" con `[noticias_hoy limite="12"]` y añádela al menú; usa `[noticias_recientes n="5"]` en la portada.
5. Noticias → Panel del bot → Configuración: Facebook Page ID + token, Instagram ID, llaves de X y hashtags.
6. Prueba con **"Buscar noticias y publicar ahora"** y revisa el log.

Guía detallada: [docs/05-INSTALACION_PLUGIN_V3.md](docs/05-INSTALACION_PLUGIN_V3.md)

## Cómo funciona

```
RSS de medios de Veracruz ──► filtro geográfico (Cardel, Xalapa, Veracruz...)
      │                        filtro por tipo (vialidad / clima / seguridad / general)
      │                        anti-duplicados (opción ojn_seen en WP)
      ▼
tarjeta PNG propia (GD) ──► entrada en "Noticias locales" + página "Noticias de hoy"
                              │  publish (vialidad/clima → cross-post automático)
                              │  pending (seguridad/otros → tú apruebas)
                              ▼
                  Facebook Page + Instagram (Graph API) + X (API v2)
```

El bot corre con **WP-Cron cada 30 minutos**. Si el sitio recibe poco tráfico, configura un cron externo que llame a `https://TU-SITIO/wp-cron.php` cada 30 min.

## Estructura del repo

```
wp-plugin/ojojarocho-noticias/ojojarocho-noticias.php   ★ plugin completo v3 (recomendado)
bot/                  código Python del bot (alternativa legada, corre por cron del hosting)
tests/                pruebas unitarias + fixture RSS de ejemplo (para el bot Python)
docs/                 guías paso a paso de instalación y configuración
```

## Alternativa legada (bot Python por SSH/cron)

Si prefieres correr el bot en Python en lugar del plugin dentro de WordPress:

1. [docs/01-INSTALACION_HOSTING.md](docs/01-INSTALACION_HOSTING.md) — entorno virtual, `.env`, prueba en seco y cron.
2. [docs/02-CONFIG_WORDPRESS.md](docs/02-CONFIG_WORDPRESS.md) — Application Password, plugin, página "Noticias de hoy".
3. [docs/03-CONFIG_META_FACEBOOK_INSTAGRAM.md](docs/03-CONFIG_META_FACEBOOK_INSTAGRAM.md) — app de Meta, token de página, Instagram.
4. [docs/04-REGLAS_Y_SEGURIDAD.md](docs/04-REGLAS_Y_SEGURIDAD.md) — reglas de publicación, nota roja, derechos de autor, credenciales.

```bash
python3 -m venv venv && source venv/bin/activate
pip install -r requirements.txt
python -m unittest discover -s tests -v
python -m bot --dry-run --local-feeds tests/fixtures/sample_feed.xml
```

> Importante: usa **uno de los dos métodos**, no ambos, para no duplicar publicaciones.

## Reglas de publicación

| Tipo | Ejemplos | Estado automático |
|---|---|---|
| 🚧 Alerta vial | accidentes, cierres, bloqueos, tráfico en carretera | `publish` |
| ⛈️ Clima | frentes fríos, lluvias, alertas de Protección Civil | `publish` |
| 🚨 Seguridad | homicidios, baleos, secuestros | `pending` (tú apruebas en WP) |
| 📰 General local | cualquier otra noticia con lugar de la zona | `pending` |

Solo se publican noticias donde aparece un lugar de la lista geográfica (Cardel primero). Nunca se copian textos completos de los medios: solo titular + resumen corto + enlace a la fuente original.

## Seguridad

- Las credenciales del plugin viven en opciones de WordPress (`wp_options`), nunca en git.
- Tokens de Meta: usar **System User** para que no expiren (ver guía de Meta).
- Llaves de X: app con permisos **Read and Write** en [developer.x.com](https://developer.x.com).
- El bot de Python (si lo usas) se instala **fuera de `public_html`**; `.env` está en `.gitignore`.
