<?php
/**
 * Plugin Name: Ojo Jarocho Noticias
 * Description: Muestra las noticias locales capturadas por el bot en ojojarocho.online. Shortcodes: [noticias_hoy limite="12"] y [noticias_recientes n="5"]. Añade schema NewsArticle, geolocalización y bloque de crédito a la fuente.
 * Version: 2.0.0
 * Author: ojojarocho.online
 */

if (!defined('ABSPATH')) {
    exit;
}

function ojn_labels() {
    return array(
        'seguridad' => 'Seguridad',
        'vialidad'  => 'Alerta vial',
        'clima'     => 'Clima',
        'general'   => 'Noticia local',
    );
}

function ojn_emojis() {
    return array(
        'seguridad' => '🚨',
        'vialidad'  => '🚧',
        'clima'     => '⛈️',
        'general'   => '📰',
    );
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

add_action('init', function () {
    foreach (array('_oj_tipo', '_oj_label', '_oj_emoji', '_oj_lugar', '_oj_fuente', '_oj_url_fuente') as $meta) {
        register_post_meta('post', $meta, array(
            'show_in_rest' => true,
            'single'       => true,
            'type'         => 'string',
        ));
    }
});

function ojn_estilos() {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    echo '<style>
@import url("https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Inter:wght@400;600;700&display=swap");

.ojn-wrap{margin:24px 0;font-family:"Inter",system-ui,sans-serif}
.ojn-ticker{display:flex;align-items:center;gap:12px;background:#0f172a;border-radius:10px;padding:10px 14px;margin-bottom:18px;overflow:hidden}
.ojn-ticker-label{flex:0 0 auto;background:#dc2626;color:#fff;font-size:.72rem;font-weight:800;letter-spacing:.08em;padding:4px 10px;border-radius:999px;white-space:nowrap}
.ojn-ticker-track{flex:1;overflow:hidden;white-space:nowrap}
.ojn-ticker-move{display:inline-block;padding-left:100%;animation:ojn-scroll 40s linear infinite}
.ojn-ticker-move a{color:#e2e8f0;text-decoration:none;margin-right:48px;font-size:.85rem;font-weight:600}
.ojn-ticker-move a:hover{color:#4ade80}
@keyframes ojn-scroll{from{transform:translateX(0)}to{transform:translateX(-100%)}}

.ojn-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 16px}
.ojn-tab{background:#0f172a;color:#e2e8f0;border:1px solid #1e293b;border-radius:999px;padding:7px 16px;font-size:.8rem;font-weight:700;cursor:pointer;transition:all .15s ease}
.ojn-tab:hover{border-color:#4ade80;color:#4ade80}
.ojn-tab.ojn-active{background:#166534;border-color:#166534;color:#fff}

.ojn-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:18px}
.ojn-card{display:flex;flex-direction:column;background:#0f172a;color:#e2e8f0;border-radius:14px;overflow:hidden;text-decoration:none;border:1px solid #1e293b;border-left-width:4px;transition:transform .18s ease,box-shadow .18s ease}
.ojn-card:hover{transform:translateY(-4px);box-shadow:0 12px 28px rgba(0,0,0,.25)}
.ojn-tipo-seguridad{border-left-color:#dc2626}
.ojn-tipo-vialidad{border-left-color:#f59e0b}
.ojn-tipo-clima{border-left-color:#3b82f6}
.ojn-tipo-general{border-left-color:#14b8a6}
.ojn-img-wrap{height:170px;overflow:hidden;background:#1e293b}
.ojn-img-wrap img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .3s ease}
.ojn-card:hover .ojn-img-wrap img{transform:scale(1.05)}
.ojn-body{padding:14px 16px 16px}
.ojn-badge{display:inline-block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;padding:4px 10px;border-radius:999px;margin-bottom:10px}
.ojn-seguridad{background:#7f1d1d;color:#fecaca}
.ojn-vialidad{background:#92400e;color:#fde68a}
.ojn-clima{background:#1e3a8a;color:#bfdbfe}
.ojn-general{background:#134e4a;color:#99f6e4}
.ojn-card h3{margin:0 0 10px;font-size:1.02rem;line-height:1.4;color:#f8fafc;font-family:"Playfair Display",Georgia,serif;font-weight:700}
.ojn-meta{font-size:.78rem;color:#94a3b8;margin:0;display:flex;flex-wrap:wrap;gap:6px}
.ojn-meta .ojn-hace{color:#4ade80;font-weight:600}

.ojn-hero{grid-column:1/-1;position:relative;min-height:340px;display:flex;align-items:flex-end;border-radius:16px;overflow:hidden;border:1px solid #1e293b;text-decoration:none;color:#f8fafc}
.ojn-hero-img{position:absolute;inset:0;background-size:cover;background-position:center;transition:transform .5s ease}
.ojn-hero:hover .ojn-hero-img{transform:scale(1.04)}
.ojn-hero-overlay{position:absolute;inset:0;background:linear-gradient(180deg,rgba(15,23,42,0) 0%,rgba(15,23,42,.55) 55%,rgba(15,23,42,.96) 100%)}
.ojn-hero-body{position:relative;padding:24px 28px;max-width:820px}
.ojn-hero-body h3{margin:0 0 10px;font-size:clamp(1.4rem,3vw,2.1rem);line-height:1.25;font-family:"Playfair Display",Georgia,serif;font-weight:800}

.ojn-lista{list-style:none;margin:12px 0;padding:0}
.ojn-lista li{display:flex;gap:10px;align-items:baseline;padding:10px 0;border-bottom:1px solid #e2e8f0}
.ojn-lista a{color:inherit;text-decoration:none;font-weight:600}
.ojn-lista a:hover{text-decoration:underline}
.ojn-lista .ojn-meta{white-space:nowrap;font-size:.78rem}

.ojn-fuente{background:#f0fdf4;border:1px solid #bbf7d0;border-left:4px solid #16a34a;border-radius:10px;padding:14px 18px;margin:0 0 20px;font-size:.9rem;color:#14532d}
.ojn-fuente a{color:#15803d;font-weight:700}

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
</script>';
}

function ojn_query($limite) {
    return new WP_Query(array(
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'category_name'  => 'noticias-locales',
        'posts_per_page' => max(1, intval($limite)),
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ));
}

function ojn_badge($tipo) {
    $labels = ojn_labels();
    $emojis = ojn_emojis();
    $tipo = sanitize_key($tipo ?: 'general');
    $label = isset($labels[$tipo]) ? $labels[$tipo] : $labels['general'];
    $emoji = isset($emojis[$tipo]) ? $emojis[$tipo] : $emojis['general'];
    return '<span class="ojn-badge ojn-' . esc_attr($tipo) . '">' . $emoji . ' ' . esc_html($label) . '</span>';
}

function ojn_meta_html($lugar) {
    return '<p class="ojn-meta"><span>📍 ' . esc_html($lugar ?: 'Veracruz') . '</span>'
        . '<span class="ojn-hace">🕒 hace ' . esc_html(human_time_diff(get_post_time('U', true), current_time('timestamp', true))) . '</span></p>';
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
        . '<button class="ojn-tab" data-filtro="seguridad">🚨 Seguridad</button>'
        . '<button class="ojn-tab" data-filtro="vialidad">🚧 Alerta vial</button>'
        . '<button class="ojn-tab" data-filtro="clima">⛈️ Clima</button>'
        . '<button class="ojn-tab" data-filtro="general">📰 Locales</button>'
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
    $hero .= '<div class="ojn-hero-img" style="background-image:url(' . esc_url($h['img'] ?: '') . ');background-color:#0f172a"></div>';
    $hero .= '<div class="ojn-hero-overlay"></div><div class="ojn-hero-body">'
        . ojn_badge($h['tipo'])
        . '<h3>' . esc_html($h['title']) . '</h3>'
        . ojn_meta_html($h['lugar'])
        . '</div></a>';

    // Grid con el resto
    $grid = '<div class="ojn-grid">' . $hero;
    foreach ($items as $it) {
        if ($it['url'] === $h['url']) {
            continue;
        }
        $grid .= '<a class="ojn-card ojn-tipo-' . esc_attr($it['tipo']) . '" data-tipo="' . esc_attr($it['tipo']) . '" href="' . esc_url($it['url']) . '">';
        if ($it['img']) {
            $grid .= '<div class="ojn-img-wrap"><img src="' . esc_url($it['img']) . '" alt="' . esc_attr($it['title']) . '" loading="lazy"></div>';
        }
        $grid .= '<div class="ojn-body">' . ojn_badge($it['tipo'])
            . '<h3>' . esc_html($it['title']) . '</h3>'
            . ojn_meta_html($it['lugar'])
            . '</div></a>';
    }
    $grid .= '</div>';

    return '<div class="ojn-wrap">' . $ticker . $tabs . $grid . '</div>';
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
            . '<span class="ojn-meta">📍 ' . esc_html($lugar ?: 'Veracruz')
            . ' · hace ' . esc_html(human_time_diff(get_post_time('U', true), current_time('timestamp', true))) . '</span></li>';
    }
    wp_reset_postdata();
    return $html . '</ul>';
});

// Crédito a la fuente al inicio de cada nota (enlace de atribución)
add_filter('the_content', function ($content) {
    if (!is_singular('post') || !has_category('noticias-locales')) {
        return $content;
    }
    $fuente = get_post_meta(get_the_ID(), '_oj_fuente', true);
    $url_fuente = get_post_meta(get_the_ID(), '_oj_url_fuente', true);
    if (!$fuente) {
        return $content;
    }
    $link = $url_fuente
        ? '<a href="' . esc_url($url_fuente) . '" target="_blank" rel="nofollow noopener">' . esc_html($fuente) . '</a>'
        : esc_html($fuente);
    $box = '<div class="ojn-fuente">📰 Fuente: ' . $link
        . '. Noticia original de su autor; se cita y enlaza con fines informativos.</div>';
    return $box . $content;
});

add_action('admin_menu', function () {
    add_menu_page(
        'Noticias Ojo Jarocho',
        'Noticias',
        'edit_posts',
        'ojn-noticias',
        'ojn_admin_page',
        'dashicons-megaphone',
        5
    );
});

function ojn_admin_page() {
    echo '<div class="wrap"><h1>Noticias locales</h1>';
    echo '<p>'
        . '<a class="button button-primary" href="' . esc_url(home_url('/noticias-de-hoy/')) . '" target="_blank">Ver página Noticias de hoy</a> '
        . '<a class="button" href="' . esc_url(admin_url('edit.php?category_name=noticias-locales')) . '">Gestionar entradas</a> '
        . '<a class="button" href="' . esc_url(admin_url('edit.php?post_status=pending&post_type=post')) . '">Pendientes de aprobar</a></p>';
    $q = new WP_Query(array(
        'post_type'      => 'post',
        'post_status'    => array('publish', 'pending'),
        'category_name'  => 'noticias-locales',
        'posts_per_page' => 15,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ));
    echo '<table class="widefat striped"><thead><tr><th>Título</th><th>Tipo</th><th>Estado</th><th>Lugar</th><th>Acciones</th></tr></thead><tbody>';
    while ($q->have_posts()) {
        $q->the_post();
        $tipo  = get_post_meta(get_the_ID(), '_oj_tipo', true) ?: 'general';
        $lugar = get_post_meta(get_the_ID(), '_oj_lugar', true);
        $estado = get_post_status() === 'publish' ? '✅ Publicada' : '⏳ Pendiente';
        echo '<tr><td><a href="' . esc_url(get_edit_post_link(get_the_ID())) . '">' . esc_html(get_the_title()) . '</a></td>'
            . '<td>' . esc_html($tipo) . '</td><td>' . $estado . '</td>'
            . '<td>' . esc_html($lugar ?: 'Veracruz') . '</td>'
            . '<td><a href="' . esc_url(get_permalink()) . '" target="_blank">Ver</a></td></tr>';
    }
    wp_reset_postdata();
    echo '</tbody></table></div>';
}

add_action('wp_head', function () {
    if (!is_single()) {
        return;
    }
    if (!has_category('noticias-locales')) {
        return;
    }
    $lugar = get_post_meta(get_the_ID(), '_oj_lugar', true);
    $fuente = get_post_meta(get_the_ID(), '_oj_fuente', true);
    $url_fuente = get_post_meta(get_the_ID(), '_oj_url_fuente', true);
    $coords = ojn_coords();
    $geo = isset($coords[$lugar]) ? $coords[$lugar] : $coords['Veracruz'];
    $img = get_the_post_thumbnail_url(get_the_ID(), 'full');
    $schema = array(
        '@context'    => 'https://schema.org',
        '@type'       => 'NewsArticle',
        'headline'    => get_the_title(),
        'datePublished' => get_post_time('c', true),
        'dateModified'  => get_post_modified_time('c', true),
        'image'       => $img ?: array(),
        'author'      => array('@type' => 'Organization', 'name' => 'ojojarocho.online'),
        'publisher'   => array(
            '@type' => 'Organization',
            'name'  => 'ojojarocho.online',
            'url'   => home_url('/'),
        ),
        'mainEntityOfPage' => get_permalink(),
        'articleSection'   => 'Noticias locales',
        'about' => array(
            '@type' => 'Place',
            'name'  => $lugar ?: 'Veracruz, México',
            'geo'   => array(
                '@type' => 'GeoCoordinates',
                'latitude'  => $geo[0],
                'longitude' => $geo[1],
            ),
        ),
    );
    if ($fuente && $url_fuente) {
        $schema['isBasedOn'] = $url_fuente;
    }
    echo '<script type="application/ld+json">' . wp_json_encode($schema) . '</script>' . "\n";
});
