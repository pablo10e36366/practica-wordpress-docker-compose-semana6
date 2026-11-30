<?php
require '/var/www/html/wp-load.php';
global $wpdb, $wp_version;
$entradas = get_posts(['name' => 'practica-tas6', 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1]);
$adjuntos = get_posts(['name' => 'evidencia-persistencia-tas6', 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1]);
$post = $entradas ? $entradas[0] : null;
$ruta = $adjuntos ? get_attached_file($adjuntos[0]->ID) : null;
$salida = [
    'wordpress_version' => $wp_version,
    'php_version' => PHP_VERSION,
    'mysql_version' => $wpdb->get_var('SELECT VERSION()'),
    'db_host' => DB_HOST,
    'db_name' => DB_NAME,
    'db_user' => DB_USER,
    'dns_mysql' => gethostbyname('mysql'),
    'sitio_instalado' => is_blog_installed(),
    'sitio_titulo' => get_option('blogname'),
    'sitio_url' => get_option('siteurl'),
    'tablas_wordpress' => (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = %s', DB_NAME)),
    'post_id' => $post ? (int) $post->ID : null,
    'post_titulo' => $post ? $post->post_title : null,
    'post_sha256' => $post ? hash('sha256', $post->post_content) : null,
    'post_contiene_marcador' => $post ? str_contains($post->post_content, 'TAS6-PABLO-20261130') : false,
    'adjunto_id' => $adjuntos ? (int) $adjuntos[0]->ID : null,
    'archivo_existe' => $ruta ? file_exists($ruta) : false,
    'archivo_sha256' => $ruta && file_exists($ruta) ? hash_file('sha256', $ruta) : null,
];
echo wp_json_encode($salida, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PHP_EOL;
exit($salida['sitio_instalado'] && $salida['post_contiene_marcador'] && $salida['archivo_existe'] ? 0 : 1);
