# 06 — Restaurar el worker de OneSignal en el perfil V4

## Síntoma

En **Ojo Jarocho Web → Distribución oficial** aparece:

- `OneSignal · noticias y clima · Falta configuración del servidor`.
- En el inventario: `Worker original local · Revisar ubicación o contenido`.

El perfil V4 conserva la aplicación y las suscripciones anteriores, pero exige el worker en esta ruta exacta:

```
wp-content/plugins/ojojarocho-noticias/push-worker/OneSignalSDKWorker.js
```

Si falta ese archivo, el canal se desactiva aunque el App ID y la clave sigan configurados.

## Restauración sin cambiar OneSignal

1. Descarga `ojojarocho-onesignal-worker.zip` del repositorio.
2. En HostGator abre **cPanel → Administrador de archivos**.
3. Entra en `public_html/wp-content/plugins`.
4. Sube el ZIP en esa carpeta y extrae su contenido. Debe quedar este archivo:

   ```
   public_html/wp-content/plugins/ojojarocho-noticias/push-worker/OneSignalSDKWorker.js
   ```

   El ZIP solo contiene el worker; no sustituye el PHP del plugin ni cambia opciones de WordPress.
5. Comprueba que esta URL pública responda HTTP 200 con una sola línea:

   ```
   https://ojojarocho.online/wp-content/plugins/ojojarocho-noticias/push-worker/OneSignalSDKWorker.js
   ```

   ```js
   importScripts('https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.sw.js');
   ```

6. Recarga **Ojo Jarocho Web**. El inventario debe mostrar `Worker original local · Compatible con V3.38` y el canal debe mostrar `Categorías elegidas en /alertas/`.
7. Si deseas reanudar los envíos, revisa la audiencia, marca OneSignal y las autorizaciones solicitadas, y guarda. No compartas el App ID, la clave REST ni tokens en el panel, el repositorio o por mensajes.

**No actives el plugin anterior `Ojo Jarocho Noticias` mientras uses el perfil web V4.** El perfil V4 está diseñado para funcionar con ese plugin inactivo; solo necesita conservar este worker en su carpeta. El ZIP completo `ojojarocho-noticias-plugin.zip` también incluye el worker para instalaciones nuevas.

## Comprobación local del paquete

El contenido del worker debe coincidir exactamente, sin espacios ni líneas adicionales, con el worker incluido en `ojojarocho-informa-beta/alertas/OneSignalSDKWorker.js`. La validación recorta el salto de línea final antes de comparar.
