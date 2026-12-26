# 06 — Borradores de TikTok para noticias y clima (RC77)

La integración **TikTok Drafts RC77** envía ediciones MP4 compatibles a la bandeja de TikTok mediante `video.upload` y `PULL_FROM_URL`. No utiliza Direct Post ni publica automáticamente. El creador abre la notificación de TikTok, revisa y edita el video, y decide cuándo publicarlo.

Hay dos instalaciones separadas. **Primero se instala solamente el paquete de prueba independiente; el parche completo queda bloqueado hasta que esa prueba termine correctamente.**

## 1. Requisitos previos

- Plugin **Ojo Jarocho Informa y Reels V4 RC82.1** activo y funcionando en `ojojarocho.online`.
- Aplicación **Ojojarocho Noticias**, tipo **Otros**, con Login Kit Web y Content Posting API.
- Scopes `user.info.basic` y `video.upload`; **Direct Post apagado**.
- Redirect URI `https://ojojarocho.online/tiktok-oauth/`.
- Dominio `ojojarocho.online` verificado y páginas legales publicadas.
- Página de WordPress publicada con slug `tiktok-oauth`, si todavía no existe.

Referencias oficiales: [carga de borradores](https://developers.tiktok.com/docs/en/content-posting-api-get-started-upload-content), [Login Kit Web](https://developers.tiktok.com/docs/en/login-kit-web), [Sandbox](https://developers.tiktok.com/docs/en/add-a-sandbox) y [transferencia de medios](https://developers.tiktok.com/docs/en/content-posting-api-media-transfer-guide).

## 2. Etapa A — paquete de prueba independiente

Archivo: `tiktok-rc82/ojojarocho-tiktok-test.zip`.

Este ZIP **solamente agrega cuatro archivos nuevos** al extraerlo en `wp-content/plugins/`:

```text
ojojarocho-tiktok-test/ojojarocho-tiktok-test.php
ojojarocho-informa-beta/core/tiktok77.php
ojojarocho-informa-beta/tiktok-media/media.php
ojojarocho-informa-beta/tiktok-media/.htaccess
```

No reemplaza el archivo principal, `cycle.php`, `web53.php`, `video54.php` ni `official56.php`. No modifica el cron, OneSignal, Facebook, Instagram ni la configuración RC82.1. Solamente añade el cargador **Ojo Jarocho TikTok Test RC77**, un submenú propio y el endpoint de medios.

HostGator respondió HTTP 406 a las descargas de TikTok con `Go-http-client/1.1`. Por eso `.htaccess` desactiva mod_security **solamente para `tiktok-media/media.php`**, no para el sitio. El endpoint conserva la firma HMAC, expiración, identidad, hash del MP4 y soporte de rangos; una solicitud sin firma válida devuelve 404.

Instalación en cPanel:

1. Respalda archivos y base de datos.
2. En **File Manager**, abre `wp-content/plugins/` y sube el ZIP de prueba.
3. Extráelo allí y comprueba que aparecen exactamente los cuatro archivos anteriores.
4. En **Plugins**, activa **Ojo Jarocho TikTok Test RC77**, sin desactivar Ojo Jarocho Informa.
5. Si aparece un aviso, revisa que RC82.1 siga activo y que `core/tiktok77.php` exista. No instales el parche completo para silenciar el aviso.

## 3. Sandbox y credenciales de prueba

1. En TikTok Developers cambia la aplicación de **Production** a **Sandbox**.
2. Pulsa **Create Sandbox**, por ejemplo `Ojo Jarocho Drafts Test`; puedes clonar la configuración draft de Production.
3. Revisa Login Kit, Content Posting API, scopes, Redirect URI y **Direct Post OFF**. Pulsa **Apply changes**.
4. En **Sandbox settings → Target users → Add account**, autoriza `@ojojarocho` y acepta los términos para desarrolladores. La cuenta puede tardar hasta una hora en aparecer.
5. Si Sandbox solicita otra verificación de URL, complete ese requisito; no des por hecho que la verificación de Production cubre todos los entornos.
6. Usa el **Client key y Client secret que muestre el entorno Sandbox**. Pueden ser diferentes de Production.

Edita `wp-config.php` manualmente y agrega antes de `require_once ABSPATH.'wp-settings.php';`:

```php
define('OJ4_WEB_TIKTOK_CLIENT_KEY','AQUI_LA_CLIENT_KEY_SANDBOX');
define('OJ4_WEB_TIKTOK_CLIENT_SECRET','AQUI_EL_CLIENT_SECRET_SANDBOX');
```

**No compartas estos valores en el chat, GitHub, capturas o registros.** Los tokens OAuth se guardan en opciones separadas y sin autocarga; las copias de la base de datos también deben protegerse.

## 4. Autorización y carga manual de prueba

1. Confirma que `https://ojojarocho.online/tiktok-oauth/` existe.
2. Abre **Ojo Jarocho Web → TikTok Drafts RC77**.
3. Pulsa **Autorizar cuenta TikTok**, entra con `@ojojarocho` y autoriza los dos scopes.
4. La autorización deja todo desactivado. Marca **Habilitar borradores TikTok**, deja **carga automática desmarcada** y confirma la revisión para permitir cargas manuales.
5. Abre una edición compatible, descarga el MP4 y revisa video, texto y fuentes.
6. Marca **Revisé este video y autorizo subirlo como borrador a TikTok** y pulsa **Enviar edición a bandeja TikTok**. La confirmación es obligatoria para cada edición.
7. Pulsa **Actualizar estados de borradores**. El estado debe pasar de `pendiente` a `enviada` cuando TikTok devuelve `SEND_TO_USER_INBOX`.
8. Abre la bandeja de TikTok y comprueba que el borrador se puede reproducir y editar. **No publiques contenido real durante esta prueba técnica.**

Si una carga queda en `error` pero tiene `publish_id`, **Actualizar estados de borradores** también puede consultar ese error existente sin crear otra subida. El panel muestra `downloaded_bytes` junto al tamaño del MP4 local y el `log_id` de TikTok para distinguir una descarga incompleta de un fallo posterior. Estos datos no incluyen tokens ni credenciales.

Para aislar un fallo `internal`, el panel de prueba ofrece una sola prueba con el **MP4 oficial publicado en la guía de TikTok**, mediante una URL fija y confirmación administrativa. Si el video oficial llega a `enviada` pero los MP4 locales fallan, debe revisarse la entrega local; si también falla con `internal`, debe escalarse a TikTok con los `log_id`. Esta prueba tiene un registro independiente, no utiliza `general` ni `clima` y no se puede repetir accidentalmente.

Después, solamente si decides hacer la demostración completa para App Review, el creador puede publicar manualmente y el estado siguiente será `publicado` al consultar `PUBLISH_COMPLETE`.

Para desconectar, usa **Desconectar TikTok** y revoca también el acceso desde la cuenta TikTok. No actives la carga automática en esta etapa.

## 5. Etapa B — parche completo, solamente después de la prueba

Archivo: `tiktok-rc82/ojojarocho-tiktok-drafts-rc82.1.zip`.

Cuando la carga manual y la consulta de estado hayan funcionado, desconecta TikTok, desactiva y elimina el cargador de prueba y conserva un respaldo. Después extrae el ZIP completo sobre RC82.1. Contiene solamente:

```text
ojojarocho-informa-beta/ojojarocho-informa-beta.php
ojojarocho-informa-beta/core/cycle.php
ojojarocho-informa-beta/core/tiktok77.php
ojojarocho-informa-beta/tiktok-media/media.php
ojojarocho-informa-beta/tiktok-media/.htaccess
```

El archivo principal pasa a identificarse como **4.0.0-rc.82.1-tiktok77** y el ciclo incorpora consulta de estados y carga automática desactivada por defecto. `web53.php`, `video54.php` y `official56.php` permanecen intactos.

Vuelve a autorizar con las credenciales del entorno que vayas a usar. La opción **Subir automáticamente ediciones nuevas como borradores** debe permanecer apagada hasta otra aprobación expresa. Las cargas automáticas solo consideran ediciones y eventos posteriores a la autorización y no reintentan errores automáticamente.

## 6. Video para App Review

No envíes **Submit for review** hasta completar la integración y la demostración. Graba un video que muestre:

1. El dominio `ojojarocho.online`.
2. La autorización con Login Kit.
3. La vista previa y confirmación de una edición en el panel.
4. La llegada del borrador a la bandeja de TikTok.
5. La edición y publicación manual por el creador, cuando TikTok la solicite para la demostración.

Oculta Client secret, tokens, datos personales y cualquier información sensible. TikTok solicita MP4 o MOV, máximo cinco archivos y hasta 50 MB por archivo. Completa también icono, URLs legales y explicación antes de enviar la revisión.

## 7. Límites y compatibilidad

- Máximo **5 borradores pendientes por 24 horas**; TikTok aplica además su límite global.
- Videos verticales MP4 H.264/AAC de **3 a 180 segundos** y aproximadamente 24 fps.
- URLs HTTPS firmadas, válidas por una hora, sin redirecciones y con soporte de rangos HTTP.
- Consulta manual o de hasta tres estados por ciclo y como máximo una carga automática nueva por ciclo.
- Reintentos automáticos detenidos; los errores se revisan manualmente, con un máximo de tres intentos.

## 8. Errores frecuentes

| Error | Acción |
|---|---|
| `scope_not_authorized` | Confirmar `video.upload` en el entorno usado y repetir OAuth con la cuenta correcta. |
| `url_ownership_unverified` | Verificar el dominio o prefijo exacto en URL properties del entorno. |
| `spam_risk_too_many_pending_share` | Revisar o descartar borradores en TikTok y esperar a que se libere el límite. |
| `access_token_invalid` | Revisar la renovación y repetir OAuth si el refresh token expiró. |
| `rate_limit_exceeded` | Esperar; no reintentar de inmediato. |
| `internal` | TikTok lo marca como reintentable. Consultar `downloaded_bytes` y `log_id` antes de otro intento manual. |
| `video_pull_failed` | Revisar acceso público, redirecciones, rangos HTTP y límites de ancho de banda de la URL firmada. |
| HTTP 0 o respuesta ambigua | Revisar historial y bandeja antes de reintentar para evitar duplicados. |

## 9. Verificación automatizada

GitHub Actions ejecuta lint PHP 8.3, pruebas PHP con HTTP simulado y pruebas Python. Los comandos equivalentes son:

```bash
python -m unittest discover -s tests -v
php tiktok-rc82/tests/tiktok77_test.php
unzip -t tiktok-rc82/ojojarocho-tiktok-test.zip
unzip -t tiktok-rc82/ojojarocho-tiktok-drafts-rc82.1.zip
```

Las pruebas no contactan a TikTok ni sustituyen la prueba real en Sandbox.
