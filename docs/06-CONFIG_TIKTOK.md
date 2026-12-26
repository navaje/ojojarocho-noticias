# 06 — Borradores de TikTok para noticias y clima (RC77)

La integración **TikTok Drafts RC77** envía ediciones MP4 compatibles a la bandeja de TikTok mediante `video.upload` y `PULL_FROM_URL`. No utiliza Direct Post ni publica automáticamente. El creador abre la notificación de TikTok, revisa y edita el video, y decide cuándo publicarlo.

## 1. Requisitos previos

- Plugin **Ojo Jarocho Informa y Reels V4 RC82.1** activo y funcionando.
- Una copia actual de archivos y base de datos.
- Aplicación **Otros** registrada en TikTok Developers con:
  - **Login Kit Web**.
  - **Content Posting API** con carga de borradores habilitada y **Direct Post apagado**.
  - Scopes `user.info.basic` y `video.upload` aprobados.
  - Redirect URI estático `https://ojojarocho.online/tiktok-oauth/`.
  - Dominio `ojojarocho.online` verificado en **URL properties**.
- Página de WordPress publicada con slug `tiktok-oauth`.
- Client key y Client secret disponibles solamente en el servidor.

Referencias oficiales: [carga de borradores](https://developers.tiktok.com/docs/en/content-posting-api-get-started-upload-content), [endpoint de video](https://developers.tiktok.com/docs/en/content-posting-api-reference-upload-video), [Login Kit Web](https://developers.tiktok.com/docs/en/login-kit-web) y [transferencia de medios](https://developers.tiktok.com/docs/en/content-posting-api-media-transfer-guide).

## 2. Instalar el parche aditivo

El ZIP `ojojarocho-tiktok-drafts-rc82.1.zip` **no es un instalador completo**. Debe extraerse sobre una instalación RC82.1 existente en `wp-content/plugins/`, sin desactivar el plugin. Solamente reemplaza o agrega:

```text
ojojarocho-informa-beta/ojojarocho-informa-beta.php
ojojarocho-informa-beta/core/web53.php
ojojarocho-informa-beta/core/video54.php
ojojarocho-informa-beta/core/cycle.php
ojojarocho-informa-beta/core/tiktok77.php
```

No modifica `official56.php`; OneSignal, Facebook e Instagram conservan su implementación. En **Plugins**, la versión debe identificarse como **4.0.0-rc.82.1-tiktok77**.

## 3. Configurar las credenciales en el servidor

Edita `wp-config.php` manualmente y agrega, antes de `require_once ABSPATH.'wp-settings.php';`:

```php
define('OJ4_WEB_TIKTOK_CLIENT_KEY','AQUI_LA_CLIENT_KEY');
define('OJ4_WEB_TIKTOK_CLIENT_SECRET','AQUI_EL_CLIENT_SECRET');
```

Sustituye los marcadores por los valores de TikTok Developers. **No compartas estos valores en el chat, en GitHub, en capturas ni en registros.** El Client secret no se guarda en el repositorio ni en el panel.

Los tokens OAuth se guardan en opciones de WordPress separadas y sin autocarga. Las copias de la base de datos pueden contenerlos: protégelas y no las publiques.

## 4. Autorizar la cuenta

1. Confirma que existe la página `https://ojojarocho.online/tiktok-oauth/`.
2. Abre **Ojo Jarocho Web → TikTok · borradores RC77**.
3. Pulsa **Autorizar cuenta TikTok**.
4. Inicia sesión con la cuenta **@ojojarocho** y autoriza `user.info.basic` y `video.upload`.
5. El callback valida el estado OAuth, intercambia el código y muestra la cuenta vinculada.

La autorización deja los borradores **desactivados** inicialmente. Después puedes:

- Marcar **Habilitar borradores TikTok** y confirmar la revisión para permitir cargas manuales.
- Marcar además **Subir automáticamente ediciones nuevas como borradores** solamente después de probar el flujo manual. La opción automática nace desactivada y no reintenta errores automáticamente.

Para desconectar, usa **Desconectar TikTok** y revoca también el acceso desde la configuración de la cuenta TikTok.

## 5. Probar una edición

1. En el panel, abre una edición compatible y descarga el MP4 para revisarlo.
2. Comprueba el texto y las fuentes.
3. Marca **Revisé este video y autorizo subirlo como borrador a TikTok**.
4. Pulsa **Enviar edición a bandeja TikTok**.
5. Abre la bandeja de TikTok, revisa el borrador y publícalo manualmente cuando estés conforme.

Las cargas manuales permiten ediciones existentes que hayas revisado. La carga automática solamente considera ediciones y eventos posteriores a la autorización.

Estados registrados:

- `pendiente`: solicitud iniciada o procesamiento en curso.
- `enviada`: TikTok devuelve `SEND_TO_USER_INBOX`; la notificación llegó a la bandeja.
- `publicado`: TikTok devuelve `PUBLISH_COMPLETE` después de que el creador completa la publicación.
- `error`: requiere revisión antes de un reintento manual.

## 6. Sandbox y video para App Review

Antes de que la app esté aprobada, utiliza la pestaña **Sandbox** de TikTok Developers y una cuenta de prueba autorizada. Configura allí los mismos productos, scopes y Redirect URI que exija el entorno. No uses contenido privado ni credenciales reales en el video demo.

Para la revisión de TikTok, graba un video que muestre:

1. El dominio `ojojarocho.online`.
2. La autorización con Login Kit.
3. La vista previa y confirmación de una edición en el panel.
4. La llegada del borrador a la bandeja de TikTok.
5. La edición y publicación manual por el creador.

Oculta Client secret, tokens, datos personales y cualquier información sensible. TikTok solicita un video del flujo completo en MP4 o MOV, con un máximo de 50 MB por archivo. No envíes **Submit for review** hasta completar también icono, URLs legales verificadas, explicación y demás campos obligatorios.

## 7. Límites y compatibilidad

- Máximo **5 borradores pendientes por 24 horas**. El módulo cuenta los suyos y TikTok aplica además su límite global.
- Videos verticales MP4 H.264/AAC de **3 a 180 segundos**, límite conservador para cuentas que solo admiten videos de tres minutos.
- Ediciones de hasta cinco noticias, generadas por el motor RC82 existente.
- URLs HTTPS firmadas, válidas por una hora, sin redirecciones y con soporte de rangos HTTP.
- Consulta de estado de hasta tres elementos por ciclo y como máximo una carga automática nueva por ciclo.
- Reintentos automáticos detenidos; los errores se revisan manualmente, con un máximo de tres intentos.

## 8. Errores frecuentes

| Error | Acción |
|---|---|
| `scope_not_authorized` | Confirmar aprobación de `video.upload` y repetir OAuth con la cuenta correcta. |
| `url_ownership_unverified` | Verificar el dominio o prefijo exacto en URL properties. |
| `spam_risk_too_many_pending_share` | Publicar o descartar borradores en TikTok y esperar a que se libere el límite de 24 horas. |
| `access_token_invalid` | Revisar la renovación y repetir OAuth si el refresh token también expiró. |
| `rate_limit_exceeded` | Esperar al siguiente ciclo; no reintentar manualmente de inmediato. |
| HTTP 0 o respuesta ambigua | Revisar historial y bandeja antes de reintentar para evitar duplicados. |

## 9. Verificación local

```bash
python -m unittest discover -s tests -v
php tiktok-rc82/tests/tiktok77_test.php
unzip -t tiktok-rc82/ojojarocho-tiktok-drafts-rc82.1.zip
```

La prueba PHP utiliza HTTP simulado y no contacta a TikTok. Requiere PHP 7.4 o superior.
