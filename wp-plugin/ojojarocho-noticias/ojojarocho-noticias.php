<?php
/**
 * Plugin Name: Ojo Jarocho Noticias
 * Description: Bot de noticias locales de Veracruz (Cardel, Xalapa, Puerto) dentro de WordPress. Lee RSS cada 30 min (WP-Cron), filtra por zona, clasifica, publica en la categoria "Noticias locales" con tarjeta propia, y cross-postea a Facebook/Instagram/X. No requiere terminal ni SSH. Shortcodes: [noticias_hoy limite="12"] y [noticias_recientes n="5"].
 * Version: 3.13.0
 * Requires at least: 5.5
 * Requires PHP: 7.4
 * Author: ojojarocho.online
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('cron_schedules', function ($schedules) {
    $schedules['ojn_30min'] = array('interval' => 1800, 'display' => 'Cada 30 minutos (Ojo Jarocho Noticias)');
    return $schedules;
});

register_activation_hook(__FILE__, function () {
    if (!wp_next_scheduled('ojn_fetch_news')) {
        wp_schedule_event(time() + 60, 'ojn_30min', 'ojn_fetch_news');
    }
    if (get_option('ojn_auto_types') === false) { update_option('ojn_auto_types', ojn_default_auto_types()); }
    ojn_ensure_category();
});

register_deactivation_hook(__FILE__, function () {
    wp_clear_scheduled_hook('ojn_fetch_news');
});

add_action('ojn_fetch_news', function () {
    ojn_run_bot(false);
});

// Seguridad: si el cron se perdio al actualizar el plugin, se re-programa solo
add_action('init', function () {
    if (!wp_next_scheduled('ojn_fetch_news')) {
        wp_schedule_event(time() + 60, 'ojn_30min', 'ojn_fetch_news');
    }
});

/* ==================== CONFIG ==================== */
function ojn_feeds() {
    $gn = '?hl=es-419&gl=MX&ceid=MX:es-419';
    return array(
        array('name' => 'Notiver Sucesos (alta prioridad)', 'url' => 'https://www.notiver.com/sucesos/rss/', 'publisher' => 'Notiver'),
        array('name' => 'Notiver Sucesos feed alt', 'url' => 'https://www.notiver.com/sucesos/feed/', 'publisher' => 'Notiver'),
        array('name' => 'Google News: Notiver sucesos', 'url' => 'https://news.google.com/rss/search?q=site%3Anotiver.com%20sucesos%20Veracruz' . $gn),
        array('name' => 'Palabras Claras (Veracruz)', 'url' => 'https://palabrasclaras.mx/feed/', 'publisher' => 'Palabras Claras'),
        array('name' => 'AVC Noticias (RSS directo)', 'url' => 'https://avcnoticias.com.mx/feed/', 'publisher' => 'AVC Noticias'),
        array('name' => 'Google News: Cardel', 'url' => 'https://news.google.com/rss/search?q=Cardel%20Veracruz&hl=es-419&gl=MX&ceid=MX:es-419'),
        array('name' => 'Google News: alrededores Cardel', 'url' => 'https://news.google.com/rss/search?q=Alto%20Lucero%20Veracruz%20OR%20La%20Antigua%20Veracruz%20OR%20Puente%20Nacional%20Veracruz%20OR%20Emiliano%20Zapata%20Veracruz' . $gn),
        array('name' => 'Google News: Xalapa', 'url' => 'https://news.google.com/rss/search?q=Xalapa%20Veracruz' . $gn),
        array('name' => 'Google News: Veracruz puerto', 'url' => 'https://news.google.com/rss/search?q=Veracruz%20puerto%20OR%20Boca%20del%20R%C3%ADo%20OR%20Medell%C3%ADn' . $gn),
        array('name' => 'Google News: carretera Xalapa-Veracruz', 'url' => 'https://news.google.com/rss/search?q=carretera%20Xalapa%20Veracruz%20accidente%20OR%20cierre%20OR%20bloqueo%20OR%20tr%C3%A1fico%20OR%20carretera%20140' . $gn),
        array('name' => 'Google News: vialidad zona centro', 'url' => 'https://news.google.com/rss/search?q=accidente%20OR%20choque%20OR%20volcadura%20OR%20cierre%20carretera%20Veracruz%20Xalapa%20Cardel' . $gn),
        array('name' => 'Google News: nota roja zona', 'url' => 'https://news.google.com/rss/search?q=homicidio%20OR%20balacera%20OR%20asesinato%20OR%20secuestro%20Xalapa%20OR%20Veracruz%20OR%20Cardel%20OR%20Alto%20Lucero' . $gn),
        array('name' => 'Google News: clima Veracruz', 'url' => 'https://news.google.com/rss/search?q=frente%20fr%C3%ADo%20OR%20alerta%20OR%20inundaci%C3%B3n%20OR%20deslave%20OR%20derrumbes%20Veracruz' . $gn),
        array('name' => 'Google News: norte Veracruz', 'url' => 'https://news.google.com/rss/search?q=Poza%20Rica%20OR%20Tuxpan%20OR%20Mart%C3%ADnez%20de%20la%20Torre%20OR%20Papantla' . $gn),
        array('name' => 'Google News: Córdoba-Orizaba-Fortín', 'url' => 'https://news.google.com/rss/search?q=C%C3%B3rdoba%20Veracruz%20OR%20Orizaba%20OR%20Fort%C3%ADn%20de%20las%20Hinojosa%20OR%20Huatusco' . $gn),
        array('name' => 'Google News: sur Veracruz', 'url' => 'https://news.google.com/rss/search?q=Coatzacoalcos%20OR%20Minatitl%C3%A1n%20OR%20Tierra%20Blanca%20OR%20Cosamaloapan%20OR%20Las%20Choapas' . $gn),
        array('name' => 'Google News: costa sur', 'url' => 'https://news.google.com/rss/search?q=Alvarado%20Veracruz%20OR%20Lerdo%20de%20Tejada%20OR%20Tlalixcoyan%20OR%20Ignacio%20de%20la%20Llave' . $gn),
        array('name' => 'Google News: carreteras norte', 'url' => 'https://news.google.com/rss/search?q=carretera%20federal%20180%20OR%20carretera%20185%20OR%20carretera%20200%20accidente%20OR%20cierre%20OR%20bloqueo%20Veracruz' . $gn),
        array('name' => 'Bing News: Cardel', 'url' => 'https://www.bing.com/news/search?q=Cardel+Veracruz&format=rss&hl=es-MX&gl=MX&cc=MX'),
        array('name' => 'Bing News: Alto Lucero', 'url' => 'https://www.bing.com/news/search?q=%22Alto+Lucero%22+Veracruz&format=rss&hl=es-MX&gl=MX&cc=MX'),
        array('name' => 'Bing News: Puente Nacional', 'url' => 'https://www.bing.com/news/search?q=%22Puente+Nacional%22+Veracruz&format=rss&hl=es-MX&gl=MX&cc=MX'),
        array('name' => 'Bing News: carretera Xalapa-Veracruz', 'url' => 'https://www.bing.com/news/search?q=carretera+Xalapa+Veracruz+accidente&format=rss&hl=es-MX&gl=MX&cc=MX'),
        array('name' => 'Bing News: nota roja zona', 'url' => 'https://www.bing.com/news/search?q=homicidio+Veracruz+Xalapa&format=rss&hl=es-MX&gl=MX&cc=MX'),
        array('name' => 'Bing News: Xalapa', 'url' => 'https://www.bing.com/news/search?q=Xalapa+Veracruz&format=rss&hl=es-MX&gl=MX&cc=MX'),
        array('name' => 'Bing News: Veracruz puerto', 'url' => 'https://www.bing.com/news/search?q=Veracruz+puerto+Boca+del+R%C3%ADo&format=rss&hl=es-MX&gl=MX&cc=MX'),
    );
}

function ojn_geo() {
    return array(
        array('key' => 'cardel', 'name' => 'Cardel'),
        array('key' => 'alto lucero', 'name' => 'Alto Lucero'),
        array('key' => 'la antigua', 'name' => 'La Antigua'),
        array('key' => 'puente nacional', 'name' => 'Puente Nacional'),
        array('key' => 'emiliano zapata', 'name' => 'Emiliano Zapata'),
        array('key' => 'el lencero', 'name' => 'El Lencero, Emiliano Zapata'),
        array('key' => 'las trancas', 'name' => 'Las Trancas'),
        array('key' => 'plan del rio', 'name' => 'Plan del Río'),
        array('key' => 'xalapa-veracruz', 'name' => 'Carretera Xalapa–Veracruz'),
        array('key' => 'veracruz-xalapa', 'name' => 'Carretera Veracruz–Xalapa'),
        array('key' => 'carretera 140', 'name' => 'Carretera federal 140'),
        array('key' => 'ruta 140', 'name' => 'Carretera federal 140'),
        array('key' => 'xalapa', 'name' => 'Xalapa'),
        array('key' => 'coatepec', 'name' => 'Coatepec'),
        array('key' => 'xico', 'name' => 'Xico'),
        array('key' => 'teocelo', 'name' => 'Teocelo'),
        array('key' => 'las vigas', 'name' => 'Las Vigas'),
        array('key' => 'perote', 'name' => 'Perote'),
        array('key' => 'naolinco', 'name' => 'Naolinco'),
        array('key' => 'banderilla', 'name' => 'Banderilla'),
        array('key' => 'misantla', 'name' => 'Misantla'),
        array('key' => 'actopan', 'name' => 'Actopan'),
        array('key' => 'veracruz', 'name' => 'Veracruz'),
        array('key' => 'boca del rio', 'name' => 'Boca del Río'),
        array('key' => 'medellin', 'name' => 'Medellín'),
        array('key' => 'soledad de doblado', 'name' => 'Soledad de Doblado'),
        array('key' => 'alvarado', 'name' => 'Alvarado'),
        array('key' => 'lerdo de tejada', 'name' => 'Lerdo de Tejada'),
        array('key' => 'ignacio de la llave', 'name' => 'Ignacio de la Llave'),
        array('key' => 'puerto de veracruz', 'name' => 'Puerto de Veracruz'),
        array('key' => 'zona conurbada', 'name' => 'Zona conurbada Veracruz–Boca del Río'),
        array('key' => 'zona centro', 'name' => 'Zona centro de Veracruz'),
        array('key' => 'cordoba', 'name' => 'Córdoba'),
        array('key' => 'orizaba', 'name' => 'Orizaba'),
        array('key' => 'fortin', 'name' => 'Fortín'),
        array('key' => 'poza rica', 'name' => 'Poza Rica'),
        array('key' => 'martinez de la torre', 'name' => 'Martínez de la Torre'),
        array('key' => 'tuxpan', 'name' => 'Tuxpan'),
        array('key' => 'papantla', 'name' => 'Papantla'),
    );
}

function ojn_tipos() {
    return array(
        'seguridad' => array(
            'label' => 'Seguridad', 'emoji' => '🚨',
            'keywords' => array('asesinato','homicidio','feminicidio','feminicida','baleo','balacera','ejecutado','ejecucion','secuestro','desaparecido','desaparicion','levanton','narco','cartel','crimen organizado','asalto','robo a mano armada','sicario','extorsion','sin vida','hallan cuerpo','cadaver','fosa clandestina','violencia','delictivo'),
        ),
        'vialidad' => array(
            'label' => 'Alerta vial', 'emoji' => '🚧',
            'keywords' => array('accidente','choque','carambola','volcadura','volcado','atropellado','lesionado','cierre de circulacion','carretera cerrada','via cerrada','cierre vehicular','bloqueo','manifestacion en carretera','trafico','transito','congestion vial','derrumbes','deslizamiento','socavon','bache','puente danado','vialidad','carretera','carretero','autopista','sale del camino','sale de la carretera','km '),
        ),
        'clima' => array(
            'label' => 'Clima', 'emoji' => '⛈️',
            'keywords' => array('frente frio','evento de norte','lluvias','lluvia','inundacion','granizo','huracan','tormenta','ola de calor','nevada','conagua','smn','alerta gris','alerta amarilla','contingencia','vientos','deslave','crecida de rio','rio desborda'),
        ),
        'general' => array('label' => 'Noticia local', 'emoji' => '📰', 'keywords' => array()),
    );
}

function ojn_tipo_order() {
    return array('seguridad', 'vialidad', 'clima', 'general');
}

function ojn_default_auto_types() {
    return array('vialidad', 'clima');
}

function ojn_official_keywords() {
    return array('proteccion civil','gobierno del estado','secretaria de seguridad publica','seguridad publica del estado','policia','vialidad','transito','c5','911','fiscalia','fge','conagua','smn');
}

function ojn_coords() {
    return array(
        'Cardel' => array(19.4308, -96.3692),
        'Alto Lucero' => array(19.5667, -96.4333),
        'La Antigua' => array(19.35, -96.13),
        'Puente Nacional' => array(19.3236, -96.4964),
        'Emiliano Zapata' => array(19.4167, -96.75),
        'Xalapa' => array(19.5438, -96.9103),
        'Veracruz' => array(19.1738, -96.1342),
        'Boca del Río' => array(19.1069, -96.1044),
        'Medellín' => array(18.9553, -96.1689),
        'Soledad de Doblado' => array(19.4167, -96.4167),
        'Actopan' => array(19.4961, -96.6261),
        'Coatepec' => array(19.4581, -96.9328),
        'Córdoba' => array(18.8939, -96.9347),
        'Orizaba' => array(18.8489, -97.1006),
        'Poza Rica' => array(20.5389, -97.4594),
        'Carretera Xalapa–Veracruz' => array(19.35, -96.6),
        'Carretera federal 140' => array(19.35, -96.6),
    );
}

/* ==================== BOT ==================== */
function ojn_log($msg) {
    $log = get_option('ojn_log', array());
    array_unshift($log, current_time('Y-m-d H:i:s') . '  ' . $msg);
    update_option('ojn_log', array_slice($log, 0, 120));
}

function ojn_normalize($s) {
    $s = mb_strtolower(trim((string) $s), 'UTF-8');
    $s = strtr($s, array('á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n','¡'=>'','¿'=>''));
    return trim(preg_replace('/\s+/u', ' ', $s));
}

function ojn_utf8($text) {
    $text = (string) $text;
    if (!mb_check_encoding($text, 'UTF-8')) {
        $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }
    // Repair common UTF-8 bytes that arrived as printable Windows-1252 characters.
    $continuation = '[\x{0080}-\x{00BF}€‚ƒ„…†‡ˆ‰Š‹ŒŽ‘’“”•–—˜™š›œžŸ]';
    return preg_replace_callback('/[ÃÂ]' . $continuation . '|â[€‚]' . $continuation . '/u', function ($match) {
        $bytes = mb_convert_encoding($match[0], 'Windows-1252', 'UTF-8');
        return mb_check_encoding($bytes, 'UTF-8') ? $bytes : $match[0];
    }, $text);
}

function ojn_clean_html($html) {
    $text = ojn_utf8($html);
    // A feed can escape the markup inside a CDATA section.
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('~<(script|style|noscript|iframe|svg|template)\b[^>]*>.*?(?:</\1\s*>|$)~is', ' ', $text);
    $text = preg_replace('~<!--.*?(?:-->|$)|</?[a-z][^>]*>~is', ' ', $text);
    $text = trim(preg_replace('/\s+/u', ' ', ojn_utf8($text)));
    if (preg_match('/^(?:window\.|document\.|var\s+|(?:gtag|dataLayer\.push)\s*\()/i', $text)) { return ''; }
    return $text;
}

function ojn_resumen($html, $max = 600) {
    $text = ojn_clean_html($html);
    if (mb_strlen($text, 'UTF-8') <= $max) { return $text; }
    $cut = mb_substr($text, 0, $max, 'UTF-8');
    $end = mb_strrpos($cut, '. ', 0, 'UTF-8');
    if ($end !== false && $end >= $max * 0.65) { return mb_substr($cut, 0, $end + 1, 'UTF-8'); }
    $cut = mb_substr($cut, 0, $max - 1, 'UTF-8');
    $space = mb_strrpos($cut, ' ', 0, 'UTF-8');
    if ($space !== false && $space >= $max * 0.65) { $cut = mb_substr($cut, 0, $space, 'UTF-8'); }
    return rtrim($cut, " ,;:") . '…';
}

function ojn_imported_lead_pattern() {
    // Older imports begin with the map pin and then an optional summary paragraph.
    return '~\A(\s*<p><strong>📍[^<]*</strong></p>)(\s*<p>(.*?)</p>)?~s';
}

function ojn_post_summary($post, $max) {
    if (!$post || !function_exists('mb_check_encoding')) { return ''; }
    $editorial = ojn_resumen($post->post_excerpt ?? '', $max);
    if ($editorial !== '') { return $editorial; }
    if (!get_post_meta($post->ID, '_oj_url_fuente', true)) { return ''; }
    if (preg_match(ojn_imported_lead_pattern(), $post->post_content ?? '', $parts) && !empty($parts[3])) {
        $lead = ojn_resumen($parts[3], $max);
        if ($lead !== '' && !preg_match('/^(?:Fuente:|✅ Fuente oficial|Noticia en desarrollo)/u', $lead)) {
            return $lead;
        }
    }
    return ojn_resumen(get_post_meta($post->ID, '_oj_resumen', true), $max);
}

function ojn_apply_editorial_lead($content, $post) {
    if (!$post || !function_exists('mb_check_encoding')) { return $content; }
    $lead = ojn_resumen($post->post_excerpt ?? '', 760);
    if ($lead === '') { return $content; }
    return preg_replace_callback(ojn_imported_lead_pattern(), function ($parts) use ($lead) {
        $existing = ojn_clean_html($parts[3] ?? '');
        $insert = $parts[1] . "\n" . '<p class="ojn-editorial-lead">' . esc_html($lead) . '</p>';
        if (preg_match('/^(?:Fuente:|✅ Fuente oficial|Noticia en desarrollo)/u', $existing)) {
            $insert .= $parts[2];
        }
        return $insert;
    }, $content, 1);
}

function ojn_match($text, $key) {
    $key = ojn_normalize($key);
    if ($key === '') { return false; }
    if (substr($key, -1) === ' ') { return mb_strpos($text, $key) !== false; }
    return preg_match('/\b' . preg_quote($key, '/') . '(?:s|es)?\b/u', $text) === 1;
}

function ojn_classify($title, $body) {
    $text = ojn_normalize($title . ' ' . $body);
    $lugar = null;
    foreach (ojn_geo() as $g) {
        if (ojn_match($text, $g['key'])) { $lugar = $g['name']; break; }
    }
    $tipos = ojn_tipos();
    $tipo = 'general';
    foreach (ojn_tipo_order() as $name) {
        $kws = isset($tipos[$name]) ? $tipos[$name]['keywords'] : array();
        foreach ($kws as $k) {
            if (ojn_match($text, $k)) { $tipo = $name; break 2; }
        }
    }
    $auto_types = get_option('ojn_auto_types', ojn_default_auto_types());
    $auto = in_array($tipo, (array) $auto_types, true) && $tipo !== 'seguridad';
    return array(
        'local' => $lugar !== null,
        'lugar' => $lugar,
        'tipo' => $tipo,
        'label' => $tipos[$tipo]['label'],
        'emoji' => $tipos[$tipo]['emoji'],
        'auto' => $auto,
        'status' => $auto ? 'publish' : 'pending',
    );
}

function ojn_is_official($source_name) {
    $n = ojn_normalize($source_name);
    foreach (ojn_official_keywords() as $k) {
        if (mb_strpos($n, ojn_normalize($k)) !== false) { return true; }
    }
    return false;
}

function ojn_fetch($url, $max_bytes = 2097152, $accept = '*/*', $timeout = 8) {
    $response = wp_safe_remote_get($url, array(
        'timeout' => $timeout,
        'redirection' => 4,
        'limit_response_size' => $max_bytes,
        'headers' => array('Accept' => $accept),
        'user-agent' => 'Mozilla/5.0 (compatible; OjoJarochoNoticias/3.12; +https://ojojarocho.online/)',
    ));
    if (is_wp_error($response)) {
        ojn_log('HTTP: ' . $response->get_error_message() . ' · ' . $url);
        return null;
    }
    $code = (int) wp_remote_retrieve_response_code($response);
    if ($code < 200 || $code >= 300) {
        ojn_log('HTTP ' . $code . ' · ' . $url);
        return null;
    }
    return wp_remote_retrieve_body($response);
}

function ojn_parse_feed($xmlstr) {
    if (!function_exists('simplexml_load_string') || stripos($xmlstr, '<!DOCTYPE') !== false) { return array(); }
    $xml = @simplexml_load_string($xmlstr, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
    if (!$xml) { return array(); }
    $items = array();
    if (isset($xml->channel)) {
        foreach ($xml->channel->item as $it) {
            $title = ojn_clean_html((string) $it->title);
            $link = trim((string) $it->link);
            if (!$link) { $link = trim((string) $it->guid); }
            $body = (string) $it->children('http://purl.org/rss/1.0/modules/content/')->encoded;
            if (!$body) { $body = (string) $it->description; }
            $img = '';
            foreach ($it->enclosure as $en) {
                $u = trim((string) $en['url']);
                if ($u) { $img = $u; break; }
            }
            if (!$img) {
                $mrss = $it->children('http://search.yahoo.com/mrss/');
                if ($mrss) {
                    if (isset($mrss->thumbnail)) {
                        $att = $mrss->thumbnail->attributes();
                        $img = trim((string) $att['url']);
                    }
                    if (!$img && isset($mrss->content)) {
                        $att = $mrss->content->attributes();
                        $img = trim((string) $att['url']);
                    }
                }
            }
            $source = trim((string) $it->source);
            foreach ($it->getNamespaces(true) as $namespace) {
                $extra = $it->children($namespace);
                if (!$source && isset($extra->Source)) { $source = trim((string) $extra->Source); }
            }
            if ($title && $link) {
                $items[] = array(
                    'title' => $title, 'url' => $link, 'body' => $body,
                    'published' => (string) ($it->pubDate ?: $it->children('http://purl.org/dc/elements/1.1/')->date),
                    'source' => $source, 'img' => $img,
                );
            }
        }
    } else {
        $atom = $xml->children('http://www.w3.org/2005/Atom');
        foreach ($atom->entry as $it) {
            $title = ojn_clean_html((string) $it->title);
            $link = '';
            foreach ($it->link as $l) {
                $attributes = $l->attributes();
                $rel = (string) $attributes['rel'];
                if ($rel === 'alternate' || $rel === '') { $link = (string) $attributes['href']; break; }
            }
            if (!$link) { $link = trim((string) $it->id); }
            $body = (string) $it->content;
            if (!$body) { $body = (string) $it->summary; }
            if ($title && $link) {
                $items[] = array('title' => $title, 'url' => $link, 'body' => $body, 'published' => (string) ($it->published ?: $it->updated));
            }
        }
    }
    return array_slice($items, 0, 25);
}

function ojn_article_url($url) {
    $url = esc_url_raw(html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8'), array('http', 'https'));
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    if (in_array($host, array('www.bing.com', 'bing.com'), true) && strtolower((string) wp_parse_url($url, PHP_URL_PATH)) === '/news/apiclick.aspx') {
        parse_str((string) wp_parse_url($url, PHP_URL_QUERY), $query);
        if (isset($query['url']) && is_string($query['url'])) {
            $target = esc_url_raw($query['url'], array('http', 'https'));
            if (wp_parse_url($target, PHP_URL_HOST)) { return $target; }
        }
    }
    return $host ? $url : '';
}

function ojn_article_key($url) {
    $url = ojn_article_url($url);
    $parts = wp_parse_url($url);
    if (empty($parts['host'])) { return ''; }
    $host = preg_replace('/^www\./i', '', strtolower($parts['host']));
    $port = isset($parts['port']) && !in_array($parts['port'], array(80, 443), true) ? ':' . $parts['port'] : '';
    $path = rtrim($parts['path'] ?? '', '/') ?: '/';
    $query = array_filter(explode('&', $parts['query'] ?? ''), function ($entry) {
        return $entry !== '' && !preg_match('/^(?:utm_[^=]+|fbclid|gclid|msclkid|mc_cid|mc_eid)(?:=|$)/i', $entry);
    });
    sort($query, SORT_STRING);
    return hash('sha256', $host . $port . $path . ($query ? '?' . implode('&', $query) : ''));
}

function ojn_publisher($source, $url, $feed_name) {
    $source = ojn_clean_html($source);
    if ($source !== '' && !preg_match('/^(?:Google|Bing) News:/i', $source)) { return $source; }
    $host = preg_replace('/^www\./i', '', strtolower((string) wp_parse_url($url, PHP_URL_HOST)));
    return array(
        'imagendeveracruz.mx' => 'Imagen de Veracruz',
        'imagendelgolfo.mx' => 'Imagen del Golfo',
        'avcnoticias.com.mx' => 'AVC Noticias',
        'palabrasclaras.mx' => 'Palabras Claras',
    )[$host] ?? ($host && !in_array($host, array('news.google.com', 'bing.com'), true) ? $host : $feed_name);
}

function ojn_title_key($title, $source) {
    $title = ojn_normalize(ojn_clean_html($title));
    $source = ojn_normalize(ojn_clean_html($source));
    if ($source !== '') {
        $title = preg_replace('/\s+[-–—|]\s+' . preg_quote($source, '/') . '$/u', '', $title);
    }
    return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $title));
}

function ojn_recent_articles($cat_id) {
    $posts = get_posts(array(
        'post_type' => 'post',
        'post_status' => array('publish', 'pending', 'draft', 'private', 'future', 'trash'),
        'category' => $cat_id,
        'numberposts' => -1,
        'date_query' => array(array('after' => '14 days ago')),
        'orderby' => 'date',
        'order' => 'DESC',
        'meta_key' => '_oj_url_fuente',
        'update_post_term_cache' => false,
    ));
    $known = array('url' => array(), 'title' => array());
    foreach ($posts as $post) {
        $url = get_post_meta($post->ID, '_oj_url_fuente', true);
        $source = get_post_meta($post->ID, '_oj_fuente', true);
        $url_key = ojn_article_key($url);
        $title_key = ojn_title_key($post->post_title, ojn_publisher($source, ojn_article_url($url), $source));
        if ($url_key) { $known['url'][$url_key] = true; }
        if ($title_key && !isset($known['title'][$title_key])) {
            // Pending posts may have no post_date_gmt until editorial approval.
            $date = get_post_datetime($post);
            if ($date) { $known['title'][$title_key] = $date->getTimestamp(); }
        }
    }
    return $known;
}

function ojn_fonts() {
    static $fonts;
    if (isset($fonts)) { return $fonts; }
    $fonts = array(null, null);
    if (!function_exists('imagettftext') || !function_exists('imagettfbbox')) { return $fonts; }
    $dirs = array(
        WP_CONTENT_DIR . '/ojn-fonts/',
        plugin_dir_path(__FILE__) . 'assets/',
        '/usr/share/fonts/truetype/liberation2/',
        '/usr/share/fonts/truetype/liberation/',
        '/usr/share/fonts/truetype/dejavu/',
        '/usr/share/fonts/TTF/',
    );
    $usable = function ($path) {
        return is_readable($path) && @imagettfbbox(18, 0, $path, 'México, ñ, ¿Qué?') !== false;
    };
    foreach ($dirs as $dir) {
        foreach (array('LiberationSans', 'DejaVuSans') as $family) {
            $regular = $dir . $family . ($family === 'LiberationSans' ? '-Regular.ttf' : '.ttf');
            $bold = $dir . $family . '-Bold.ttf';
            $regular = $usable($regular) ? $regular : null;
            $bold = $usable($bold) ? $bold : null;
            if ($regular || $bold) { return $fonts = array($bold ?: $regular, $regular ?: $bold); }
        }
    }
    return $fonts;
}

function ojn_draw_text($img, $txt, $x, $y, $px, $color, $bold = true) {
    list($fb, $fr) = ojn_fonts();
    $font = $bold ? $fb : $fr;
    if ($font) {
        imagettftext($img, $px, 0, $x, $y, $color, $font, $txt);
        return;
    }
}

function ojn_text_width($txt, $px, $bold = true) {
    list($fb, $fr) = ojn_fonts();
    $font = $bold ? $fb : $fr;
    if ($font) {
        $box = imagettfbbox($px, 0, $font, $txt);
        return $box ? $box[2] - $box[0] : 0;
    }
    return 0;
}

function ojn_wrap_text($text, $px, $maxw, $bold = false) {
    $words = preg_split('/\s+/u', trim($text));
    $lines = array();
    $cur = '';
    foreach ($words as $w) {
        $t = trim($cur . ' ' . $w);
        if (ojn_text_width($t, $px, $bold) <= $maxw || $cur === '') { $cur = $t; } else { $lines[] = $cur; $cur = $w; }
    }
    if ($cur !== '') { $lines[] = $cur; }
    return $lines;
}

function ojn_make_card_png($tipo, $label, $lugar, $titulo, $fuente, $fecha, $site, $resumen = '') {
    if (!function_exists('imagecreatetruecolor') || !ojn_fonts()[0]) { return null; }
    $w = 1200; $h = 630;
    $colors = array(
        'seguridad' => array(array(127,29,29), array(69,10,10)),
        'vialidad' => array(array(146,64,14), array(69,26,3)),
        'clima' => array(array(30,58,138), array(23,37,84)),
        'general' => array(array(19,78,74), array(4,47,46)),
    );
    list($top, $bottom) = isset($colors[$tipo]) ? $colors[$tipo] : $colors['general'];
    $img = imagecreatetruecolor($w, $h);
    for ($y = 0; $y < $h; $y++) {
        $r = $y / $h;
        $c = imagecolorallocate($img,
            (int) ($top[0] * (1 - $r) + $bottom[0] * $r),
            (int) ($top[1] * (1 - $r) + $bottom[1] * $r),
            (int) ($top[2] * (1 - $r) + $bottom[2] * $r));
        imageline($img, 0, $y, $w, $y, $c);
    }
    $dark = imagecolorallocate($img, 11, 18, 32);
    $white = imagecolorallocate($img, 248, 250, 252);
    $yellow = imagecolorallocate($img, 253, 230, 138);
    $gray = imagecolorallocate($img, 148, 163, 184);
    imagefilledrectangle($img, 0, 0, $w, 86, $dark);
    $badge = mb_strtoupper($label, 'UTF-8');
    ojn_draw_text($img, $site, 40, 56, 28, $white, true);
    $bw = ojn_text_width($badge, 32, true) + 36;
    imagefilledrectangle($img, 40, 92, 40 + $bw, 162, $dark);
    imagerectangle($img, 40, 92, 40 + $bw, 162, $white);
    ojn_draw_text($img, $badge, 58, 148, 32, $yellow, true);
    ojn_draw_text($img, mb_strtoupper((string) ($lugar ?: 'Veracruz'), 'UTF-8'), 40, 224, 46, $yellow, true);
    $lines = array_slice(ojn_wrap_text($titulo, 30, $w - 80, false), 0, 4);
    $y = 272;
    foreach ($lines as $ln) { ojn_draw_text($img, $ln, 40, $y, 30, $white, false); $y += 42; }
    if ($resumen !== '') {
        $rlines = array_slice(ojn_wrap_text($resumen, 22, $w - 80, false), 0, 4);
        foreach ($rlines as $rl) { ojn_draw_text($img, $rl, 40, $y + 4, 22, $gray, false); $y += 30; }
    }
    imagefilledrectangle($img, 0, $h - 54, $w, $h, $dark);
    ojn_draw_text($img, 'Fuente: ' . $fuente . ($fecha !== '' ? ' · ' . $fecha : '') . ' · noticia en desarrollo', 40, $h - 22, 20, $gray, false);
    ob_start();
    imagepng($img);
    $bin = ob_get_clean();
    imagedestroy($img);
    return $bin;
}

function ojn_upload_card($png_bin, $titulo) {
    $up = wp_upload_bits('ojn-card-' . time() . '.png', null, $png_bin);
    if (!empty($up['error'])) { return null; }
    $att_id = wp_insert_attachment(array(
        'post_mime_type' => 'image/png',
        'post_title' => sanitize_text_field($titulo),
        'post_content' => '',
        'post_status' => 'inherit',
    ), $up['file']);
    if (!is_wp_error($att_id) && $att_id) {
        if (!function_exists('wp_generate_attachment_metadata')) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }
        wp_update_attachment_metadata($att_id, wp_generate_attachment_metadata($att_id, $up['file']));
    }
    return array('id' => $att_id, 'url' => $up['url']);
}

function ojn_sideload_image($img_url, $titulo) {
    $img_url = trim((string) $img_url);
    if (!$img_url || !preg_match('#^https?://#i', $img_url)) { return null; }
    $ext = strtolower(pathinfo((string) wp_parse_url($img_url, PHP_URL_PATH), PATHINFO_EXTENSION));
    if (!in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'), true)) { return null; }
    $bin = ojn_fetch($img_url, 5 * 1024 * 1024);
    if (!$bin || strlen($bin) < 500) { ojn_log('Img fuente vacia o invalida: ' . $img_url); return null; }
    $info = @getimagesizefromstring($bin);
    $expected_mime = 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext);
    if (!$info || $info['mime'] !== $expected_mime || $info[0] * $info[1] > 24000000) { return null; }
    $up = wp_upload_bits('ojn-img-' . time() . '.' . $ext, null, $bin);
    if (!empty($up['error'])) { return null; }
    $att_id = wp_insert_attachment(array(
        'post_mime_type' => $expected_mime,
        'post_title' => sanitize_text_field($titulo),
        'post_content' => '',
        'post_status' => 'inherit',
    ), $up['file']);
    if (is_wp_error($att_id) || !$att_id) { return null; }
    if (!function_exists('wp_generate_attachment_metadata')) {
        require_once ABSPATH . 'wp-admin/includes/image.php';
    }
    wp_update_attachment_metadata($att_id, wp_generate_attachment_metadata($att_id, $up['file']));
    return array('id' => $att_id, 'url' => $up['url']);
}

function ojn_ensure_category() {
    $cat = get_category_by_slug('noticias-locales');
    if ($cat) { return (int) $cat->term_id; }
    $r = wp_insert_term('Noticias locales', 'category', array('slug' => 'noticias-locales'));
    if (is_wp_error($r)) { return 0; }
    return (int) $r['term_id'];
}

function ojn_build_content($lugar, $resumen, $fuente, $url_fuente, $oficial, $emoji) {
    $oficial_html = $oficial ? '<p><strong>✅ Fuente oficial</strong></p>' : '';
    return '<p><strong>📍 ' . esc_html($lugar) . '</strong></p>'
        . ($resumen !== '' ? '<p>' . esc_html($resumen) . '</p>' : '')
        . $oficial_html
        . '<p>Fuente: <a href="' . esc_url($url_fuente) . '" target="_blank" rel="noopener nofollow">' . esc_html($fuente) . '</a></p>'
        . '<p><em>Noticia en desarrollo. Esta entrada se actualiza con la información verificada. ' . $emoji . '</em></p>';
}

require_once __DIR__ . '/social.php';

function ojn_source_description($url) {
    if (!class_exists('DOMDocument')) { return ''; }
    $html = ojn_fetch($url, 384 * 1024, 'text/html', 4);
    if (!$html) { return ''; }
    $doc = new DOMDocument();
    if (!@$doc->loadHTML('<?xml encoding="UTF-8">' . ojn_utf8($html), LIBXML_NONET)) { return ''; }
    $best = '';
    foreach ($doc->getElementsByTagName('meta') as $meta) {
        if (in_array(strtolower($meta->getAttribute('name')), array('description', 'twitter:description'), true)
            || strtolower($meta->getAttribute('property')) === 'og:description') {
            $description = ojn_resumen($meta->getAttribute('content'));
            if (mb_strlen($description, 'UTF-8') > mb_strlen($best, 'UTF-8')) { $best = $description; }
        }
    }
    return $best;
}

function ojn_run_bot($manual = false) {
    global $wpdb;
    $mutex = 'ojn:' . md5(DB_NAME . ':' . $wpdb->posts);
    $lock = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $mutex));
    if ((string) $lock !== '1') {
        $msg = (string) $lock === '0' ? 'Ya hay una corrida en curso.' : 'No se pudo obtener el bloqueo en la base de datos.';
        ojn_log($msg);
        return array('published' => 0, 'pending' => 0, 'skipped' => 0, 'msg' => $msg);
    }
    try {
        return ojn_import_news($manual);
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $mutex));
    }
}

function ojn_import_news($manual) {
    $max_total = 10;
    $published = 0; $pending = 0; $skipped = 0; $duplicate = 0;
    $cat_id = ojn_ensure_category();
    if (!$cat_id) {
        $msg = 'No se pudo abrir la categoría Noticias locales.';
        ojn_log($msg);
        return array('published' => 0, 'pending' => 0, 'skipped' => 0, 'msg' => $msg);
    }
    if (!function_exists('mb_check_encoding') || !function_exists('simplexml_load_string')) {
        $msg = 'Activa las extensiones PHP mbstring y SimpleXML para importar noticias.';
        ojn_log($msg);
        return array('published' => 0, 'pending' => 0, 'skipped' => 0, 'msg' => $msg);
    }
    $known = ojn_recent_articles($cat_id);
    $enabled = get_option('ojn_feeds_enabled', null);
    $site = parse_url(home_url(), PHP_URL_HOST);
    $now = time();
    $font = ojn_fonts()[0];
    ojn_log('Fuente TTF: ' . ($font ? basename($font) : 'sin fuente legible o sin GD/FreeType. Se omite la tarjeta generada.'));
    foreach (ojn_feeds() as $feed) {
        if ($enabled !== null && empty($enabled[$feed['name']])) { continue; }
        $ck = 'ojn_fx_' . md5($feed['url']);
        $items = array();
        $xmlstr = get_transient($ck);
        if ($xmlstr) {
            $items = ojn_parse_feed($xmlstr);
            if ($items) { ojn_log('Feed cacheado (<25 min): ' . $feed['name']); }
        }
        if (!$items) {
            $xmlstr = ojn_fetch($feed['url'], 2097152, 'application/rss+xml, application/atom+xml, application/xml, text/xml, */*');
            if ($xmlstr === null) { ojn_log('Feed falló: ' . $feed['name']); continue; }
            $items = ojn_parse_feed($xmlstr);
            if ($items) {
                set_transient($ck, $xmlstr, 25 * MINUTE_IN_SECONDS);
            }
        }
        if (!$items) { ojn_log('Feed sin entradas: ' . $feed['name']); continue; }
        foreach ($items as $item) {
            if ($published + $pending >= $max_total) { break 2; }
            $ts = !empty($item['published']) ? strtotime($item['published']) : false;
            if ($ts !== false && $ts < $now - 48 * HOUR_IN_SECONDS) { $skipped++; continue; }
            if ($ts === false || $ts > $now + 5 * MINUTE_IN_SECONDS) { $ts = 0; }
            $article_url = ojn_article_url($item['url']);
            $url_key = ojn_article_key($article_url);
            if ($url_key === '') { $skipped++; continue; }
            $fuente = ojn_publisher(($item['source'] ?? '') ?: ($feed['publisher'] ?? ''), $article_url, $feed['name']);
            $title_key = ojn_title_key($item['title'], $fuente);
            if ($title_key === '') { $skipped++; continue; }
            if (isset($known['url'][$url_key])
                || (isset($known['title'][$title_key]) && abs($now - $known['title'][$title_key]) <= 48 * HOUR_IN_SECONDS)) {
                $skipped++; $duplicate++; continue;
            }
            $body = ojn_clean_html($item['body']);
            $cls = ojn_classify($item['title'], $body);
            if (!$cls['local']) { $skipped++; continue; }
            if (preg_match('/accuweather|weather\.com|elclima|spaceref/i', $fuente)) { $skipped++; continue; }
            $fuente_host = strtolower((string) wp_parse_url($article_url, PHP_URL_HOST));
            if (preg_match('/billieparkernoticias/i', $fuente_host) || preg_match('/billie\s*parker/i', ojn_normalize($fuente))) { $skipped++; continue; }
            if ($cls['tipo'] === 'clima' && preg_match('/pronostic|estara el clima|clima en|por horas|hoy|este (lunes|martes|miercoles|jueves|viernes|sabado|domingo)/i', ojn_normalize($item['title']))) { $skipped++; continue; }
            if (get_posts(array('post_type' => 'post', 'post_status' => array('publish', 'pending', 'draft', 'private', 'future', 'trash'),
                'fields' => 'ids', 'numberposts' => 1, 'meta_key' => '_oj_articulo_key', 'meta_value' => $url_key))) {
                $skipped++; $duplicate++; continue;
            }
            $resumen = ojn_resumen($body);
            $length = mb_strlen($resumen, 'UTF-8');
            if (($length < 250 || preg_match('/(?:…|\.\.\.)$/u', $resumen))
                && !in_array(strtolower((string) wp_parse_url($article_url, PHP_URL_HOST)), array('news.google.com', 'www.bing.com', 'bing.com'), true)) {
                $source_summary = ojn_source_description($article_url);
                if ($source_summary !== '' && ($length === 0 || mb_strlen($source_summary, 'UTF-8') >= $length + 30)) {
                    $resumen = $source_summary;
                }
            }
            if (!$ts) { $cls['status'] = 'pending'; }
            $oficial = ojn_is_official($feed['name']) || ojn_is_official($fuente);
            $titulo = $cls['emoji'] . ' ' . $item['title'];
            $content = ojn_build_content($cls['lugar'], $resumen, $fuente, $article_url, $oficial, $cls['emoji']);
            $post_id = wp_insert_post(wp_slash(array(
                'post_title' => $titulo,
                'post_content' => $content,
                'post_status' => $cls['status'],
                'post_type' => 'post',
                'post_category' => array($cat_id),
                'tags_input' => array_filter(array('noticias locales', 'veracruz', $cls['lugar'], $cls['label'])),
                'post_name' => sanitize_title($item['title']) . '-' . substr(md5($item['url']), 0, 6),
                'meta_input' => array(
                    '_oj_tipo' => $cls['tipo'],
                    '_oj_label' => $cls['label'],
                    '_oj_emoji' => $cls['emoji'],
                    '_oj_lugar' => (string) $cls['lugar'],
                    '_oj_fuente' => $fuente,
                    '_oj_url_fuente' => $article_url,
                    '_oj_articulo_key' => $url_key,
                    '_oj_fecha_fuente' => (string) $ts,
                    '_oj_resumen' => $resumen,
                ),
            )), true);
            if (is_wp_error($post_id)) { ojn_log('Error al crear post: ' . $post_id->get_error_message()); continue; }
            $known['url'][$url_key] = true;
            $known['title'][$title_key] = $now;
            $media = null;
            if (!empty($item['img'])) {
                $media = ojn_sideload_image($item['img'], $titulo);
                if ($media && !empty($media['id'])) {
                    set_post_thumbnail($post_id, $media['id']);
                    ojn_log('Imagen de feed usada: ' . $item['img']);
                } else {
                    $media = null;
                }
            }
            if (!$media) {
                $fecha = $ts ? wp_date('d M Y · H:i', $ts) : '';
                $png = ojn_make_card_png($cls['tipo'], $cls['label'], $cls['lugar'], $item['title'], $fuente, $fecha, $site, $resumen);
                if ($png) {
                    $media = ojn_upload_card($png, $titulo);
                    if ($media && !empty($media['id'])) { set_post_thumbnail($post_id, $media['id']); }
                }
            }
            $post_url = get_permalink($post_id);
            if ($cls['status'] === 'publish') {
                $published++;
                ojn_log('PUBLICADO: ' . $post_url . ' (' . $cls['lugar'] . ')');
                $messages = ojn_social_messages($cls['emoji'], $cls['label'], $cls['lugar'], $item['title'], $post_url, $fuente, $resumen);
                ojn_x_post($messages['fb']);
                ojn_send_post_to_meta($post_id);
            } else {
                $pending++;
                ojn_log('PENDIENTE (revisión): ID ' . $post_id . ' — ' . $item['title'] . ($ts ? '' : ' · fecha de origen sin verificar'));
            }
        }
    }
    if ($published && function_exists('rocket_clean_files')) {
        $page = get_page_by_path('noticias-de-hoy');
        if ($page) { rocket_clean_files(get_permalink($page)); }
    }
    update_option('ojn_last_run', current_time('mysql'));
    $msg = 'Corrida ' . ($manual ? '(manual)' : '(cron)') . ": publicadas=$published pendientes=$pending omitidas=$skipped (duplicadas=$duplicate)";
    ojn_log($msg);
    return array('published' => $published, 'pending' => $pending, 'skipped' => $skipped, 'msg' => $msg);
}

function ojn_x_post($msg) {
    $ck  = get_option('ojn_x_ck', '');
    $cs  = get_option('ojn_x_cs', '');
    $at  = get_option('ojn_x_at', '');
    $ats = get_option('ojn_x_ats', '');
    if (!$ck || !$cs || !$at || !$ats) { return; }
    if (mb_strlen($msg, 'UTF-8') > 280) { $msg = mb_substr($msg, 0, 277, 'UTF-8') . '...'; }
    $url = 'https://api.twitter.com/2/tweets';
    $oauth = array(
        'oauth_consumer_key'     => $ck,
        'oauth_nonce'            => wp_generate_password(24, false, false),
        'oauth_signature_method' => 'HMAC-SHA1',
        'oauth_timestamp'        => time(),
        'oauth_token'            => $at,
        'oauth_version'          => '1.0',
    );
    $params = array_merge($oauth, array('text' => $msg));
    uksort($params, 'strcmp');
    $q = array();
    foreach ($params as $k => $v) { $q[] = rawurlencode($k) . '=' . rawurlencode($v); }
    $base = 'POST&' . rawurlencode($url) . '&' . rawurlencode(implode('&', $q));
    $key  = rawurlencode($cs) . '&' . rawurlencode($ats);
    $oauth['oauth_signature'] = base64_encode(hash_hmac('sha1', $base, $key, true));
    $parts = array();
    foreach ($oauth as $k => $v) { $parts[] = rawurlencode($k) . '="' . rawurlencode($v) . '"'; }
    $hdr = 'OAuth ' . implode(', ', $parts);
    $r = wp_remote_post($url, array(
        'timeout' => 30,
        'headers' => array('Authorization' => $hdr, 'Content-Type' => 'application/json'),
        'body'    => wp_json_encode(array('text' => $msg)),
    ));
    if (is_wp_error($r)) {
        ojn_log('Error X: ' . $r->get_error_message());
    } elseif ((int) wp_remote_retrieve_response_code($r) >= 300) {
        ojn_log('Error X API: ' . wp_remote_retrieve_body($r));
    } else {
        ojn_log('Publicado en X: OK');
    }
}

/* ==================== ADMIN ==================== */
add_action('admin_menu', function () {
    add_menu_page('Noticias Ojo Jarocho', 'Noticias', 'manage_options', 'ojn-admin', 'ojn_admin_page', 'dashicons-megaphone', 5);
    add_submenu_page('ojn-admin', 'Panel del bot', 'Panel del bot', 'manage_options', 'ojn-admin', 'ojn_admin_page');
    add_submenu_page('ojn-admin', 'Noticias publicadas', 'Noticias publicadas', 'edit_posts', 'ojn-noticias', 'ojn_news_list_page');
});

function ojn_admin_page() {
    if (isset($_POST['ojn_run']) && current_user_can('manage_options')) {
        check_admin_referer('ojn_run');
        $r = ojn_run_bot(true);
        echo '<div class="notice notice-success"><p><strong>Ejecutado:</strong> ' . esc_html($r['msg']) . '</p></div>';
    }
    if (isset($_POST['ojn_test']) && current_user_can('manage_options')) {
        check_admin_referer('ojn_test');
        $attachment_id = 0;
        $tq = new WP_Query(array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'category_name' => 'noticias-locales',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'no_found_rows' => true,
        ));
        if ($tq->have_posts() && !empty($tq->posts[0])) {
            $attachment_id = (int) get_post_thumbnail_id((int) $tq->posts[0]);
        }
        wp_reset_postdata();
        ojn_log('PRUEBA DE REDES: enviando mensaje de prueba...');
        ojn_social_test($attachment_id);
        echo '<div class="notice notice-info"><p>Revisa el resultado de la prueba en el registro de abajo.</p></div>';
    }
    if (isset($_POST['ojn_save']) && current_user_can('manage_options')) {
        check_admin_referer('ojn_save');
        update_option('ojn_fb_page_id', sanitize_text_field($_POST['ojn_fb_page_id'] ?? ''));
        update_option('ojn_fb_token', sanitize_text_field($_POST['ojn_fb_token'] ?? ''));
        update_option('ojn_ig_id', sanitize_text_field($_POST['ojn_ig_id'] ?? ''));
        update_option('ojn_x_ck', sanitize_text_field($_POST['ojn_x_ck'] ?? ''));
        update_option('ojn_x_cs', sanitize_text_field($_POST['ojn_x_cs'] ?? ''));
        update_option('ojn_x_at', sanitize_text_field($_POST['ojn_x_at'] ?? ''));
        update_option('ojn_x_ats', sanitize_text_field($_POST['ojn_x_ats'] ?? ''));
        update_option('ojn_hashtags', sanitize_text_field($_POST['ojn_hashtags'] ?? '#Cardel #Veracruz #Xalapa #NoticiasLocales'));
        update_option('ojn_tema', ($_POST['ojn_tema'] ?? 'oscuro') === 'claro' ? 'claro' : 'oscuro');
        $c = sanitize_hex_color($_POST['ojn_color'] ?? '');
        update_option('ojn_color', $c ?: '#dc2626');
        $auto = isset($_POST['ojn_auto_types']) ? array_map('sanitize_key', (array) $_POST['ojn_auto_types']) : array();
        update_option('ojn_auto_types', $auto);
        $feeds_en = array();
        foreach (ojn_feeds() as $f) {
            if (!empty($_POST['ojn_feed_on'][$f['name']])) { $feeds_en[$f['name']] = 1; }
        }
        update_option('ojn_feeds_enabled', $feeds_en);
        echo '<div class="notice notice-success"><p>Configuración guardada.</p></div>';
    }
    $last = get_option('ojn_last_run', 'nunca');
    $fb_page = get_option('ojn_fb_page_id', '');
    $fb_tok = get_option('ojn_fb_token', '');
    $ig = get_option('ojn_ig_id', '');
    $hashtags = get_option('ojn_hashtags', '#Cardel #Veracruz #Xalapa #NoticiasLocales');
    $auto = get_option('ojn_auto_types', ojn_default_auto_types());
    $enabled = get_option('ojn_feeds_enabled', null);
    $log = get_option('ojn_log', array());
    $host = esc_html(parse_url(home_url(), PHP_URL_HOST));
    $font = ojn_fonts()[0];

    echo '<div class="wrap">';
    echo '<h1>&#128240; Noticias bot &mdash; ojojarocho.online</h1>';
    echo '<p>Última corrida: <strong>' . esc_html($last) . '</strong></p>';
    echo '<p>Fuente de tarjetas PNG: <strong>' . esc_html($font ? basename($font) : 'sin fuente legible o sin GD/FreeType') . '</strong></p>';
    echo '<p>El bot corre solo cada 30 minutos (WP-Cron). Si tu sitio recibe visitas, se ejecuta al vuelo; si no, configura un cron externo que pegue <code>https://' . $host . '/wp-cron.php</code> cada 30 min.</p>';

    echo '<h2>&#9654; Ejecutar ahora</h2>';
    echo '<form method="post">';
    wp_nonce_field('ojn_run');
    echo '<input type="hidden" name="ojn_run" value="1">';
    echo '<p><button class="button button-primary">Buscar noticias y publicar ahora</button></p>';
    echo '</form>';

    echo '<h2>&#128248; Probar redes sociales</h2>';
    echo '<form method="post">';
    wp_nonce_field('ojn_test');
    echo '<input type="hidden" name="ojn_test" value="1">';
    echo '<p><button class="button">Enviar mensaje de prueba a Facebook / Instagram / X</button></p>';
    echo '<p><span class="description">No crea noticias; solo verifica las credenciales. El resultado aparece en el log de abajo.</span></p>';
    echo '</form>';

    echo '<h2>&#9881; Configuración</h2>';
    echo '<form method="post">';
    wp_nonce_field('ojn_save');
    echo '<input type="hidden" name="ojn_save" value="1">';
    echo '<table class="form-table">';
    echo '<tr><th scope="row">Facebook Page ID</th><td><input type="text" name="ojn_fb_page_id" value="' . esc_attr($fb_page) . '" class="regular-text"></td></tr>';
    echo '<tr><th scope="row">Facebook Page Access Token</th><td><input type="password" name="ojn_fb_token" value="' . esc_attr($fb_tok) . '" class="regular-text"> <span class="description">vacío = no publica en redes</span></td></tr>';
    echo '<tr><th scope="row">Instagram User ID</th><td><input type="text" name="ojn_ig_id" value="' . esc_attr($ig) . '" class="regular-text"></td></tr>';
    echo '<tr><th scope="row">X (Twitter) API Key</th><td><input type="password" name="ojn_x_ck" value="' . esc_attr(get_option('ojn_x_ck', '')) . '" class="regular-text"></td></tr>';
    echo '<tr><th scope="row">X (Twitter) API Key Secret</th><td><input type="password" name="ojn_x_cs" value="' . esc_attr(get_option('ojn_x_cs', '')) . '" class="regular-text"></td></tr>';
    echo '<tr><th scope="row">X (Twitter) Access Token</th><td><input type="password" name="ojn_x_at" value="' . esc_attr(get_option('ojn_x_at', '')) . '" class="regular-text"></td></tr>';
    echo '<tr><th scope="row">X (Twitter) Access Token Secret</th><td><input type="password" name="ojn_x_ats" value="' . esc_attr(get_option('ojn_x_ats', '')) . '" class="regular-text"> <span class="description">vacío = no publica en X. Nota: publicar en X requiere plan de pago de la API de X (developer.x.com)</span></td></tr>';
    echo '<tr><th scope="row">Hashtags</th><td><input type="text" name="ojn_hashtags" value="' . esc_attr($hashtags) . '" class="regular-text"></td></tr>';
    echo '<tr><th scope="row">Tema de las tarjetas</th><td><select name="ojn_tema"><option value="oscuro"' . (get_option('ojn_tema', 'oscuro') === 'oscuro' ? ' selected' : '') . '>Oscuro</option><option value="claro"' . (get_option('ojn_tema', 'oscuro') === 'claro' ? ' selected' : '') . '>Claro</option></select></td></tr>';
    echo '<tr><th scope="row">Color de marca</th><td><input type="color" name="ojn_color" value="' . esc_attr(get_option('ojn_color', '#dc2626')) . '"> <span class="description">se usa en insignias, ticker y enlaces de las noticias</span></td></tr>';
    echo '</table>';

    echo '<h3>Tipos que se publican solos (el resto queda pendiente de tu revisión)</h3>';
    foreach (ojn_tipos() as $key => $t) {
        echo '<label style="margin-right:18px"><input type="checkbox" name="ojn_auto_types[]" value="' . esc_attr($key) . '"' . (in_array($key, (array) $auto, true) ? ' checked' : '') . '> ' . $t['emoji'] . ' ' . esc_html($t['label']) . '</label>';
    }
    echo '<h3>Fuentes RSS activas</h3><p>Los RSS directos se revisan primero.</p>';
    foreach (ojn_feeds() as $f) {
        $on = ($enabled === null || !empty($enabled[$f['name']]));
        echo '<label style="display:block;margin:2px 0"><input type="checkbox" name="ojn_feed_on[' . esc_attr($f['name']) . ']" value="1"' . ($on ? ' checked' : '') . '> ' . esc_html($f['name']) . ' <code>' . esc_html($f['url']) . '</code></label>';
    }
    echo '<p><button class="button button-primary">Guardar configuración</button></p>';
    echo '</form>';

    echo '<h2>&#128203; Últimas corridas (log)</h2>';
    echo '<div style="background:#0b1220;color:#cbd5e1;padding:12px;border-radius:8px;max-height:320px;overflow:auto;font-family:monospace;font-size:12px">';
    foreach ((array) $log as $line) {
        echo esc_html($line) . '<br>';
    }
    echo '</div>';
    echo '</div>';
}

function ojn_news_list_page() {
    echo '<div class="wrap"><h1>Noticias locales</h1>';
    echo '<p>'
        . '<a class="button button-primary" href="' . esc_url(home_url('/noticias-de-hoy/')) . '" target="_blank">Ver página Noticias de hoy</a> '
        . '<a class="button" href="' . esc_url(admin_url('edit.php?category_name=noticias-locales')) . '">Gestionar entradas</a> '
        . '<a class="button" href="' . esc_url(admin_url('edit.php?post_status=pending&post_type=post')) . '">Pendientes de aprobar</a></p>';
    $post_id = absint($_GET['ojn_post_id'] ?? 0);
    $args = array(
        'post_type'      => 'post',
        'post_status'    => array('publish', 'pending'),
        'category_name'  => 'noticias-locales',
        'posts_per_page' => 15,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    );
    if ($post_id) { $args['p'] = $post_id; }
    if (current_user_can('manage_options')) {
        echo '<form method="get" action="' . esc_url(admin_url('admin.php')) . '"><p>'
            . '<input type="hidden" name="page" value="ojn-noticias">'
            . '<label for="ojn_post_id">ID de la entrada </label>'
            . '<input type="number" name="ojn_post_id" id="ojn_post_id" min="1" value="' . esc_attr($post_id ?: '') . '"> '
            . '<button class="button">Buscar</button></p></form>';
    }
    if (!empty($_GET['ojn_meta_checked'])) {
        echo '<div class="notice notice-info"><p>Revisa el estado de entrega de la noticia y el registro del Panel del bot.</p></div>';
    }
    $q = new WP_Query($args);
    echo '<table class="widefat striped"><thead><tr><th>Título</th><th>Tipo</th><th>Estado</th><th>Lugar</th><th>Acciones</th></tr></thead><tbody>';
    while ($q->have_posts()) {
        $q->the_post();
        $tipo  = get_post_meta(get_the_ID(), '_oj_tipo', true) ?: 'general';
        $lugar = get_post_meta(get_the_ID(), '_oj_lugar', true);
        $estado = get_post_status() === 'publish' ? '&#9989; Publicada' : '&#9203; Pendiente';
        echo '<tr><td><a href="' . esc_url(get_edit_post_link(get_the_ID())) . '">' . esc_html(get_the_title()) . '</a></td>'
            . '<td>' . esc_html($tipo) . '</td><td>' . $estado . '</td>'
            . '<td>' . esc_html($lugar ?: 'Veracruz') . '</td>'
            . '<td><a href="' . esc_url(get_permalink()) . '" target="_blank">Ver</a>';
        if (current_user_can('manage_options') && ojn_social_post_is_public(get_post())) {
            echo ojn_social_controls(get_the_ID());
        }
        echo '</td></tr>';
    }
    wp_reset_postdata();
    echo '</tbody></table></div>';
}

add_action('save_post_post', function ($post_id, $post, $update) {
    if (!$update || !function_exists('rocket_clean_files') || !ojn_social_post_is_public($post)) { return; }
    $page = get_page_by_path('noticias-de-hoy');
    $url = $page ? get_permalink($page) : false;
    if ($url) { rocket_clean_files($url); }
}, 20, 3);

/* ==================== SHORTCODES ==================== */
function ojn_estilos() {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $brand = get_option('ojn_color', '#dc2626');
    echo '<style>
@import url("https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Inter:wght@400;600;700&display=swap");

:root{--ojn-brand:' . esc_attr($brand) . '}
.ojn-wrap{margin:24px 0;font-family:"Inter",system-ui,sans-serif;--ojn-card:#0f172a;--ojn-text:#f8fafc;--ojn-muted:#94a3b8;--ojn-border:#1e293b}
.ojn-wrap.ojn-claro{--ojn-card:#ffffff;--ojn-text:#0f172a;--ojn-muted:#64748b;--ojn-border:#e2e8f0}
.ojn-ticker{display:flex;align-items:center;gap:12px;background:#0f172a;border-radius:10px;padding:10px 14px;margin-bottom:18px;overflow:hidden}
.ojn-ticker-label{flex:0 0 auto;background:var(--ojn-brand);color:#fff;font-size:.72rem;font-weight:800;letter-spacing:.08em;padding:4px 10px;border-radius:999px;white-space:nowrap}
.ojn-ticker-track{flex:1;overflow:hidden;white-space:nowrap}
.ojn-ticker-move{display:inline-block;padding-left:100%;animation:ojn-scroll 40s linear infinite}
.ojn-ticker-move a{color:#e2e8f0;text-decoration:none;margin-right:48px;font-size:.85rem;font-weight:600}
.ojn-ticker-move a:hover{color:#4ade80}
@keyframes ojn-scroll{from{transform:translateX(0)}to{transform:translateX(-100%)}}

.ojn-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 16px}
.ojn-tab{background:#0f172a;color:#e2e8f0;border:1px solid #1e293b;border-radius:999px;padding:7px 16px;font-size:.8rem;font-weight:700;cursor:pointer;transition:all .15s ease}
.ojn-tab:hover{border-color:#4ade80;color:#4ade80}
.ojn-tab.ojn-active{background:var(--ojn-brand);border-color:var(--ojn-brand);color:#fff}

.ojn-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,280px),1fr));gap:18px}
.ojn-card{display:flex;flex-direction:column;background:var(--ojn-card);color:var(--ojn-text);border-radius:14px;overflow:hidden;text-decoration:none;border:1px solid var(--ojn-border);border-left-width:4px;transition:transform .18s ease,box-shadow .18s ease}
.ojn-card:hover{transform:translateY(-4px);box-shadow:0 12px 28px rgba(0,0,0,.25)}
.ojn-tipo-seguridad{border-left-color:#dc2626}
.ojn-tipo-vialidad{border-left-color:#f59e0b}
.ojn-tipo-clima{border-left-color:#3b82f6}
.ojn-tipo-general{border-left-color:#14b8a6}
.ojn-img-wrap{height:170px;overflow:hidden;background:#1e293b}
.ojn-img-wrap img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .3s ease}
.ojn-card:hover .ojn-img-wrap img{transform:scale(1.05)}
.ojn-body{padding:14px 16px 16px}
.ojn-card .ojn-summary{margin:12px 0 0;color:var(--ojn-text);font-size:.9rem;line-height:1.55;overflow-wrap:anywhere}
.ojn-ph{height:170px;display:flex;align-items:center;justify-content:center;position:relative}
.ojn-ph span{font-size:3.2rem;opacity:.95;filter:drop-shadow(0 4px 8px rgba(0,0,0,.4))}
.ojn-ph::after{content:"ojojarocho.online";position:absolute;bottom:10px;right:14px;font-size:.68rem;letter-spacing:.06em;text-transform:uppercase;color:rgba(248,250,252,.55);font-weight:700}
.ojn-ph-seguridad{background:linear-gradient(135deg,#7f1d1d,#450a0a)}
.ojn-ph-vialidad{background:linear-gradient(135deg,#b45309,#451a03)}
.ojn-ph-clima{background:linear-gradient(135deg,#1e40af,#172554)}
.ojn-ph-general{background:linear-gradient(135deg,#0f766e,#042f2e)}
.ojn-ph-hero{background-size:cover;background-position:center}
.ojn-ph-hero::after{display:none}
.ojn-card h3{display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;min-height:4.3rem}
.ojn-badge{display:inline-block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;padding:4px 10px;border-radius:999px;margin-bottom:10px}
.ojn-seguridad{background:#7f1d1d;color:#fecaca}
.ojn-vialidad{background:#92400e;color:#fde68a}
.ojn-clima{background:#1e3a8a;color:#bfdbfe}
.ojn-general{background:#134e4a;color:#99f6e4}
.ojn-card h3{margin:0 0 10px;font-size:1.02rem;line-height:1.4;color:var(--ojn-text);font-family:"Playfair Display",Georgia,serif;font-weight:700}
.ojn-meta{font-size:.78rem;color:var(--ojn-muted);margin:0;display:flex;flex-wrap:wrap;gap:6px}
.ojn-meta .ojn-hace{color:var(--ojn-brand);font-weight:700}
.ojn-claro .ojn-hace{filter:none}
.ojn-claro .ojn-card{box-shadow:0 2px 10px rgba(15,23,42,.08)}
.ojn-claro .ojn-card:hover{box-shadow:0 14px 30px rgba(15,23,42,.14)}
.ojn-claro .ojn-meta{color:var(--ojn-muted)}

.ojn-hero{grid-column:1/-1;position:relative;min-height:340px;display:flex;align-items:flex-end;border-radius:16px;overflow:hidden;border:1px solid #1e293b;text-decoration:none;color:#f8fafc}
.ojn-hero-img{position:absolute;inset:0;background-size:cover;background-position:center;transition:transform .5s ease}
.ojn-hero:hover .ojn-hero-img{transform:scale(1.04)}
.ojn-hero-overlay{position:absolute;inset:0;background:linear-gradient(180deg,rgba(15,23,42,0) 0%,rgba(15,23,42,.55) 55%,rgba(15,23,42,.96) 100%)}
.ojn-hero-body{position:relative;box-sizing:border-box;width:100%;padding:30px 32px;max-width:860px}
.ojn-hero .ojn-summary{color:#e2e8f0;font-size:clamp(.95rem,1.5vw,1.1rem);max-width:68ch}
.ojn-hero .ojn-meta{color:#e2e8f0}
.ojn-hero .ojn-meta .ojn-hace{color:#e5f8ff}
.ojn-hero-link{display:inline-block;margin-top:16px;color:#fff;font-weight:700;text-decoration:underline;text-underline-offset:3px}
.ojn-ph-hero-seguridad{background:linear-gradient(135deg,#7f1d1d,#450a0a)}
.ojn-ph-hero-vialidad{background:linear-gradient(135deg,#b45309,#451a03)}
.ojn-ph-hero-clima{background:linear-gradient(135deg,#1e40af,#172554)}
.ojn-ph-hero-general{background:linear-gradient(135deg,#0f766e,#042f2e)}
.ojn-hero .ojn-hero-body h3{margin:0 0 10px;min-height:0;color:#f8fafc;font-size:clamp(1.4rem,3vw,2.1rem);line-height:1.25;font-family:"Playfair Display",Georgia,serif;font-weight:800}

.ojn-lista{list-style:none;margin:12px 0;padding:0}
.ojn-lista li{display:flex;gap:10px;align-items:baseline;padding:10px 0;border-bottom:1px solid var(--ojn-border)}
.ojn-lista a{color:inherit;text-decoration:none;font-weight:600}
.ojn-lista a:hover{text-decoration:underline}
.ojn-lista .ojn-meta{white-space:nowrap;font-size:.78rem}

@media (max-width:600px){
    .ojn-hero{min-height:280px}
    .ojn-hero-body{padding:18px}
}
</style>' . "\n" . '<script>
document.addEventListener("DOMContentLoaded",function(){
    var tabs=document.querySelectorAll(".ojn-tab");
    if(!tabs.length){return;}
    tabs.forEach(function(t){
        t.addEventListener("click",function(){
            tabs.forEach(function(x){x.classList.remove("ojn-active")});
            t.classList.add("ojn-active");
            var f=t.getAttribute("data-filtro");
            document.querySelectorAll(".ojn-card:not(.ojn-hero)").forEach(function(c){
                if(f==="todos"||c.getAttribute("data-tipo")===f){c.style.display="flex";}
                else{c.style.display="none";}
            });
        });
    });
});
(function () {
    function updateAges() {
        document.querySelectorAll("time.ojn-hace[data-ts]").forEach(function (el) {
            var stamp = Number(el.dataset.ts);
            if (!stamp) { return; }
            var minutes = Math.max(0, Math.floor((Date.now() / 1000 - stamp) / 60));
            if (minutes < 1) { el.textContent = "🕒 Ahora"; }
            else if (minutes < 60) { el.textContent = "🕒 Hace " + minutes + " min"; }
            else if (minutes < 1440) { el.textContent = "🕒 Hace " + Math.floor(minutes / 60) + " h"; }
            else { el.textContent = "🕒 Hace " + Math.floor(minutes / 1440) + " d"; }
        });
    }
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", updateAges);
    } else {
        updateAges();
    }
    window.setInterval(updateAges, 60000);
})();
</script>';
}

function ojn_query($limite) {
    $limit = max(1, min(100, intval($limite)));
    $query = new WP_Query(array(
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'category_name'  => 'noticias-locales',
        'posts_per_page' => $limit * 3,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ));
    $posts = array();
    $urls = array();
    $titles = array();
    foreach ($query->posts as $post) {
        $url = get_post_meta($post->ID, '_oj_url_fuente', true);
        $source = get_post_meta($post->ID, '_oj_fuente', true);
        $url_key = $url ? ojn_article_key($url) : '';
        $title_key = $url && function_exists('mb_check_encoding') ? ojn_title_key($post->post_title, ojn_publisher($source, ojn_article_url($url), $source)) : '';
        $stamp = (int) get_post_time('U', true, $post);
        if (($url_key && isset($urls[$url_key]))
            || ($title_key && isset($titles[$title_key]) && abs($stamp - $titles[$title_key]) < 48 * HOUR_IN_SECONDS)) { continue; }
        if ($url_key) { $urls[$url_key] = true; }
        if ($title_key) { $titles[$title_key] = $stamp; }
        $posts[] = $post;
        if (count($posts) >= $limit) { break; }
    }
    $query->posts = $posts;
    $query->post_count = count($posts);
    return $query;
}

function ojn_badge($tipo) {
    $tipos = ojn_tipos();
    $tipo = sanitize_key($tipo ?: 'general');
    $label = isset($tipos[$tipo]) ? $tipos[$tipo]['label'] : $tipos['general']['label'];
    $emoji = isset($tipos[$tipo]) ? $tipos[$tipo]['emoji'] : $tipos['general']['emoji'];
    return '<span class="ojn-badge ojn-' . esc_attr($tipo) . '">' . $emoji . ' ' . esc_html($label) . '</span>';
}

function ojn_age_html($stamp) {
    if (!$stamp) { return ''; }
    $date = wp_date('j M Y, H:i', $stamp);
    return '<time class="ojn-hace" datetime="' . esc_attr(gmdate('c', $stamp))
        . '" data-ts="' . esc_attr($stamp) . '" title="' . esc_attr('Publicado en Ojo Jarocho · ' . $date)
        . '">&#128338; ' . esc_html($date) . '</time>';
}

function ojn_meta_html($lugar, $stamp) {
    return '<p class="ojn-meta"><span>&#128205; ' . esc_html($lugar ?: 'Veracruz') . '</span>'
        . ojn_age_html($stamp) . '</p>';
}

add_shortcode('noticias_hoy', function ($atts) {
    $atts = shortcode_atts(array('limite' => 12), $atts, 'noticias_hoy');
    ojn_estilos();
    $q = ojn_query($atts['limite']);
    if (!$q->have_posts()) {
        return '<p>No hay noticias locales por ahora. Vuelve pronto.</p>';
    }

    $items = array();
    while ($q->have_posts()) {
        $q->the_post();
        $items[] = array(
            'url'     => get_permalink(),
            'title'   => get_the_title(),
            'tipo'    => sanitize_key(get_post_meta(get_the_ID(), '_oj_tipo', true) ?: 'general'),
            'lugar'   => get_post_meta(get_the_ID(), '_oj_lugar', true),
            'img'     => get_the_post_thumbnail_url(get_the_ID(), 'large'),
            'stamp'   => (int) get_post_time('U', true, get_the_ID()),
            'summary' => ojn_post_summary(get_post(), 400),
        );
    }
    wp_reset_postdata();

    // Ticker con los titulares
    $ticker = '<div class="ojn-ticker"><span class="ojn-ticker-label">ÚLTIMA HORA</span><div class="ojn-ticker-track"><div class="ojn-ticker-move">';
    foreach (array_slice($items, 0, 6) as $it) {
        $ticker .= '<a href="' . esc_url($it['url']) . '">' . esc_html($it['title']) . '</a>';
    }
    $ticker .= '</div></div></div>';

    // Tabs de filtro
    $tabs = '<div class="ojn-tabs">'
        . '<button class="ojn-tab ojn-active" data-filtro="todos">Todas</button>'
        . '<button class="ojn-tab" data-filtro="seguridad">Seguridad</button>'
        . '<button class="ojn-tab" data-filtro="vialidad">Alerta vial</button>'
        . '<button class="ojn-tab" data-filtro="clima">Clima</button>'
        . '<button class="ojn-tab" data-filtro="general">Locales</button>'
        . '</div>';

    // Hero: la noticia más reciente que no sea un pronóstico genérico
    $h = $items[0];
    foreach ($items as $cand) {
        if (stripos($cand['title'], 'pronóstico') === false && stripos($cand['title'], 'pronostico') === false) {
            $h = $cand;
            break;
        }
    }
    $hero = '<a class="ojn-card ojn-hero ojn-tipo-' . esc_attr($h['tipo']) . '" href="' . esc_url($h['url']) . '">';
    if ($h['img'] && !preg_match('~(?:^|/)ojn-card-~', (string) wp_parse_url($h['img'], PHP_URL_PATH))) {
        $hero .= '<div class="ojn-hero-img" style="background-image:url(' . esc_url($h['img']) . ')"></div>';
    } else {
        $hero .= '<div class="ojn-hero-img ojn-ph-hero ojn-ph-hero-' . esc_attr($h['tipo']) . '"></div>';
    }
    $hero .= '<div class="ojn-hero-overlay"></div><div class="ojn-hero-body">'
        . ojn_badge($h['tipo'])
        . '<h3>' . esc_html($h['title']) . '</h3>'
        . ojn_meta_html($h['lugar'], $h['stamp'])
        . ($h['summary'] !== '' ? '<p class="ojn-summary">' . esc_html($h['summary']) . '</p>' : '')
        . '<span class="ojn-hero-link">Leer nota →</span></div></a>';

    // Grid con el resto
    $grid = '<div class="ojn-grid">' . $hero;
    foreach ($items as $it) {
        if ($it['url'] === $h['url']) {
            continue;
        }
        $grid .= '<a class="ojn-card ojn-tipo-' . esc_attr($it['tipo']) . '" data-tipo="' . esc_attr($it['tipo']) . '" href="' . esc_url($it['url']) . '">';
        if ($it['img']) {
            $grid .= '<div class="ojn-img-wrap"><img src="' . esc_url($it['img']) . '" alt="' . esc_attr($it['title']) . '" width="600" height="340" class="skip-lazy" data-no-lazy="1" data-skip-lazy="1"></div>';
        }
        $grid .= '<div class="ojn-body">' . ojn_badge($it['tipo'])
            . '<h3>' . esc_html($it['title']) . '</h3>'
            . ojn_meta_html($it['lugar'], $it['stamp'])
            . ($it['summary'] !== '' ? '<p class="ojn-summary">' . esc_html(ojn_resumen($it['summary'], 200)) . '</p>' : '')
            . '</div></a>';
    }
    $grid .= '</div>';

    $tema_cls = get_option('ojn_tema', 'oscuro') === 'claro' ? ' ojn-claro' : '';
    return '<div class="ojn-wrap' . $tema_cls . '">' . $ticker . $tabs . $grid . '</div>';
});

add_shortcode('noticias_recientes', function ($atts) {
    $atts = shortcode_atts(array('n' => 5), $atts, 'noticias_recientes');
    ojn_estilos();
    $q = ojn_query($atts['n']);
    if (!$q->have_posts()) {
        return '';
    }
    $html = '<ul class="ojn-lista">';
    while ($q->have_posts()) {
        $q->the_post();
        $tipo = get_post_meta(get_the_ID(), '_oj_tipo', true);
        $lugar = get_post_meta(get_the_ID(), '_oj_lugar', true);
        $html .= '<li>' . ojn_badge($tipo)
            . '<a href="' . esc_url(get_permalink()) . '">' . esc_html(get_the_title()) . '</a>'
            . '<span class="ojn-meta">&#128205; ' . esc_html($lugar ?: 'Veracruz')
            . ' · ' . ojn_age_html((int) get_post_time('U', true, get_the_ID())) . '</span></li>';
    }
    wp_reset_postdata();
    return $html . '</ul>';
});
/* ==================== SCHEMA ==================== */
add_action('init', function () {
    foreach (array('_oj_tipo', '_oj_label', '_oj_emoji', '_oj_lugar', '_oj_fuente', '_oj_url_fuente') as $meta) {
        register_post_meta('post', $meta, array(
            'show_in_rest' => true,
            'single' => true,
            'type' => 'string',
        ));
    }
});

add_action('wp_head', function () {
    if (!is_single()) { return; }
    if (!has_category('noticias-locales')) { return; }
    $lugar = get_post_meta(get_the_ID(), '_oj_lugar', true);
    $fuente = get_post_meta(get_the_ID(), '_oj_fuente', true);
    $url_fuente = get_post_meta(get_the_ID(), '_oj_url_fuente', true);
    $coords = ojn_coords();
    $geo = isset($coords[$lugar]) ? $coords[$lugar] : $coords['Veracruz'];
    $img = get_the_post_thumbnail_url(get_the_ID(), 'full');
    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => 'NewsArticle',
        'headline' => get_the_title(),
        'datePublished' => get_post_time('c', true),
        'dateModified' => get_post_modified_time('c', true),
        'image' => $img ? array($img) : array(),
        'author' => array('@type' => 'Organization', 'name' => 'ojojarocho.online'),
        'publisher' => array('@type' => 'Organization', 'name' => 'ojojarocho.online', 'url' => home_url('/')),
        'mainEntityOfPage' => get_permalink(),
        'articleSection' => 'Noticias locales',
        'about' => array(
            '@type' => 'Place',
            'name' => $lugar ?: 'Veracruz, México',
            'geo' => array(
                '@type' => 'GeoCoordinates',
                'latitude' => $geo[0],
                'longitude' => $geo[1],
            ),
        ),
    );
    if ($fuente && $url_fuente) { $schema['isBasedOn'] = $url_fuente; }
    echo '<script type="application/ld+json">' . wp_json_encode($schema) . '</script>' . "\n";
});

add_action('wp_head', function () {
    $css = '';
    if (is_page('noticias-de-hoy')) {
        $css .= '.entry-header .entry-title{font-family:"Playfair Display",Georgia,serif;font-weight:800;font-size:clamp(1.8rem,4vw,2.6rem);line-height:1.15;margin-bottom:6px}'
            . '.ojn-page-sub{color:#64748b;font-size:1rem;margin:0 0 8px;max-width:760px}'
            . '.ojn-page-updated{font-size:.8rem;color:#94a3b8;margin-bottom:18px}';
    }
    if (is_single() && has_category('noticias-locales')) {
        $tipo = get_post_meta(get_the_ID(), '_oj_tipo', true);
        $lugar = get_post_meta(get_the_ID(), '_oj_lugar', true);
        $fuente = get_post_meta(get_the_ID(), '_oj_fuente', true);
        $url_fuente = get_post_meta(get_the_ID(), '_oj_url_fuente', true);
        $badge = ojn_badge($tipo);
        $css .= '.single .entry-header{margin-bottom:14px}'
            . '.single .entry-title{font-family:"Playfair Display",Georgia,serif;font-weight:800;font-size:clamp(1.5rem,3.4vw,2.3rem);line-height:1.2}'
            . '.ojn-single-meta{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:10px 0 16px;font-size:.85rem;color:#64748b}'
            . '.ojn-single-meta .ojn-lugar{font-weight:700}'
            . '.single .post-thumbnail img,.single .entry-content img{max-width:100%;border-radius:14px;height:auto}'
            . '.single .entry-content{font-size:1.06rem;line-height:1.75}'
            . '.single .entry-content p{margin:0 0 1.1em}'
            . '.ojn-fuente-box{margin:22px 0;padding:14px 18px;border-left:4px solid var(--ojn-brand,#dc2626);background:rgba(127,29,29,.06);border-radius:0 10px 10px 0;font-size:.9rem}'
            . '.ojn-dev{font-size:.82rem;color:#94a3b8;font-style:italic}';
        echo '<style>' . $css . '</style>';
        return;
    }
    if ($css) { echo '<style>' . $css . '</style>'; }
});

add_filter('the_content', function ($content) {
    if (!is_single() || !has_category('noticias-locales')) { return $content; }
    $tipo = get_post_meta(get_the_ID(), '_oj_tipo', true);
    $lugar = get_post_meta(get_the_ID(), '_oj_lugar', true);
    $fuente = get_post_meta(get_the_ID(), '_oj_fuente', true);
    $url_fuente = get_post_meta(get_the_ID(), '_oj_url_fuente', true);
    $fecha_fuente = (int) get_post_meta(get_the_ID(), '_oj_fecha_fuente', true);
    if ($url_fuente) { $content = ojn_apply_editorial_lead($content, get_post()); }
    $content = '<div class="ojn-single-head" style="margin:0 0 14px">' . ojn_badge($tipo)
        . '<div class="ojn-single-meta"><span class="ojn-lugar">📍 ' . esc_html($lugar ?: 'Veracruz') . '</span><span>🕒 Publicado en Ojo Jarocho el ' . esc_html(get_the_date()) . ' a las ' . esc_html(get_the_time()) . '</span>'
        . ($fecha_fuente ? '<span>Fecha del medio · ' . esc_html(wp_date('j M Y, H:i', $fecha_fuente)) . '</span>' : '')
        . ($fuente ? '<span>Fuente: <a href="' . esc_url($url_fuente) . '" target="_blank" rel="noopener nofollow">' . esc_html($fuente) . '</a></span>' : '')
        . '</div></div>' . $content;
    if ($fuente && $url_fuente) {
        $content .= '<div class="ojn-fuente-box">📰 Esta nota se publicó automáticamente desde la cobertura de <strong>' . esc_html($fuente) . '</strong>. <a href="' . esc_url($url_fuente) . '" target="_blank" rel="noopener nofollow">Leer la nota original ↗</a></div>';
        $content .= '<p class="ojn-dev">Noticia en desarrollo: la actualizaremos con información verificada.</p>';
    }
    return $content;
}, 20);
