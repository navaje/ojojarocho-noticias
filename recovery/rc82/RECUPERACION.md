# Recuperación manual de RC82

## Estado conocido

- La publicación está detenida y los canales aparecen inactivos.
- Las entradas y el historial de distribución conservé su contenido.
- El worker de OneSignal responde HTTP 200 y el inventario lo marca compatible.
- El respaldo de UpdraftPlus del 14 de diciembre no contiene `ojc53_web`.
- El registro del 24 de diciembre identifica cuatro fuentes activas, con límite 4 por fuente: Notiver, Ayuntamiento de Veracruz, Palabras Claras y e-veracruz.

## Contenido para «Fuentes con redacción local»

Copia el contenido de [`fuentes-recuperacion.json`](fuentes-recuperacion.json):

```json
{
    "www.notiver.com": {
        "feed": "https://www.notiver.com/sucesos/rss/",
        "article": false
    },
    "veracruzmunicipio.gob.mx": {
        "feed": "https://veracruzmunicipio.gob.mx/feed/",
        "article": false
    },
    "palabrasclaras.mx": {
        "feed": "https://palabrasclaras.mx/feed/",
        "article": true
    },
    "e-veracruz.mx": {
        "feed": "https://e-veracruz.mx/sitemap-news.xml",
        "article": true
    }
}
```

### Criterios y límites de esta reconstrucción

- `www.notiver.com` está aliasado expresamente en `web53.php`. Se eligió `/sucesos/rss/`, que respondió HTTP 200; `/sucesos/feed/` respondió 301 hacia esa misma URL.
- Los feeds del Ayuntamiento, Palabras Claras y e-veracruz coinciden con `defaults.php`.
- `article: true` en Palabras Claras y e-veracruz es coherente con las pausas de consulta del registro; Notiver quedó en `false`, coherente con sus descartes por ubicación y cero consultas.
- El historial del Ayuntamiento solo muestra duplicados, por lo que no permite demostrar su valor anterior. Quedó en `false`, la opción más conservadora y con menos consultas externas. Revísalo antes de guardar.
- El 403 que e-veracruz devuelve a una petición genérica de `curl` no se corrige cambiando el feed: el registro de hoy demuestra que el motor sí lo leyó con su transporte y políticas propias.

## Guardado sin habilitar publicación ni envíos

1. Aplica primero el parche RC82.1 siguiendo `LEEME-RC82.1.txt`, sin desactivar el plugin. El parche protege configuraciones futuras, pero no recupera esta.
2. Confirma que **Publicación automática · Detenida**.
3. Pega el JSON anterior en **Fuentes con redacción local**.
4. Para reproducir el estado del registro, marca **Clima** y **Generar Reels**. La IA permanece apagada y **Modo agregador** marcado.
5. Deja desmarcados OneSignal, Facebook, Instagram y **Autorizo los envíos reales**.
6. Deja desmarcada la casilla final que comienza **«Confirmo la revisión de las fuentes…»**.
7. Pulsa una sola vez **«Habilitar web y canales seleccionados»**. Aunque el botón tiene ese nombre, el código RC82 guarda las fuentes con `enabled = false` cuando la casilla final está desmarcada.
8. El resultado esperado es: **«Fuentes guardadas (4), pero NO habilitado: falta marcar la casilla de confirmación final»**. También debe seguir diciendo **«Publicación automática · Detenida»**.
9. Si arriba aparece **«Habilitada»** por cualquier motivo, pulsa inmediatamente **«Detener publicación y envíos»**, sin marcar canales. Recarga y confirma que vuelva a decir **«Detenida»**. La detención conserva las fuentes guardadas.
10. Si aparecen fuentes descartadas, una cantidad distinta de 4 o las fuentes desaparecen después de detener, no reintentes ni marques la confirmación final. Conserva la captura y revísala antes de continuar.

## Después de recuperar

No marques la confirmación final ni los canales hasta revisar esta recuperación. Las autorizaciones anteriores de distribución no se pueden reconstruir desde el historial; cualquier reactivación posterior creará una autorización nueva y solo deberá afectar entradas posteriores. La carpeta `reference/` contiene evidencia RC82 para revisión y **no debe instalarse**.
