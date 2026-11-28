# Instalación del plugin v3 (un solo archivo, sin SSH)

Este plugin concentra todo el sistema de noticias dentro de WordPress: bot con WP-Cron,
panel de administración, cross-post a Facebook/Instagram/X y la página pública rediseñada.

## 1. Instalar

**Opción A — sitio con el plugin ya instalado (reemplazo):**

1. Abre `wp-plugin/ojojarocho-noticias/ojojarocho-noticias.php` en GitHub y pulsa **Raw**. Copia todo el contenido (verifica que diga `Version: 3.0.2`).
2. En WordPress: **Plugins → Plugin File Editor** → selecciona "Ojo Jarocho Noticias" → borra todo, pega el nuevo contenido → **Actualizar archivo**.
3. El editor valida la sintaxis al guardar; si acepta, activa el plugin.

**Opción B — instalación nueva:**

1. Descarga el archivo y sube a `wp-content/plugins/ojojarocho-noticias/ojojarocho-noticias.php` (por FTP o el administrador de archivos del hosting).
2. Plugins → activa "Ojo Jarocho Noticias".

## 2. Página pública

- Crea la página **Noticias de hoy** con `[noticias_hoy limite="12"]` y agrégala al menú.
- En la portada: `[noticias_recientes n="5"]`.

Incluye: ticker de titulares, filtros por tipo (Seguridad / Alerta vial / Clima / Locales),
nota destacada con imagen de fondo y tarjetas con borde de color por categoría.

## 3. Menú "Noticias" en el escritorio

- **Panel del bot**: "Buscar noticias y publicar ahora", tipos que se publican solos, feeds activos, log de corridas y configuración de redes.
- **Noticias publicadas**: tabla de las últimas 15 (publicadas y pendientes) con accesos directos.

## 4. Redes sociales

| Red | Campos | Dónde se obtienen |
|---|---|---|
| Facebook | Page ID + Page Access Token | developers.facebook.com (usa un token de **System User** para que no expire) |
| Instagram | Instagram User ID | Requiere Page ID + token de Facebook; la imagen publicada es la tarjeta PNG del bot |
| X (Twitter) | API Key, API Key Secret, Access Token, Access Token Secret | developer.x.com, app con permisos **Read and Write** |

Si un campo está vacío, esa red simplemente se omite (queda registrado en el log).

## 5. Cron

El bot corre cada 30 min con WP-Cron. En sitios con poco tráfico, crea un cron externo
(p. ej. en cron-job.org o el panel del hosting) que llame a `https://TU-SITIO/wp-cron.php`
cada 30 minutos. El plugin re-programa solo el evento si llega a perderse.

## 6. Migración desde el bot Python

Si corrías el bot en Python por cron del hosting: **desactívalo antes** de usar el plugin
(elimina la línea del crontab) para no duplicar publicaciones. Las noticias ya publicadas
y las opciones del plugin se conservan.
