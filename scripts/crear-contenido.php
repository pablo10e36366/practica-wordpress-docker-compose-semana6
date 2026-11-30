<?php
// Ejecutar dentro del contenedor de WordPress, sin incluir claves en argumentos.
require '/var/www/html/wp-load.php';
$slug = 'practica-tas6';
$titulo = 'Práctica TAS6: WordPress y MySQL con Docker Compose';
$contenido = '<!-- wp:paragraph --><p>Soy Pablo Ortega, estudiante de cuarto semestre del Instituto Sudamericano. En esta práctica desplegué WordPress y MySQL mediante Docker Compose.</p><!-- /wp:paragraph -->'
 . '<!-- wp:heading --><h2 class="wp-block-heading">Comunicación entre los servicios</h2><!-- /wp:heading -->'
 . '<!-- wp:paragraph --><p>WordPress se conecta a MySQL mediante el nombre de servicio mysql y el puerto 3306 en la red red_wordpress. El navegador accede al puerto 8086 del equipo anfitrión.</p><!-- /wp:paragraph -->'
 . '<!-- wp:heading --><h2 class="wp-block-heading">Persistencia de la información</h2><!-- /wp:heading -->'
 . '<!-- wp:paragraph --><p>El volumen mysql_data conserva la base de datos y wordpress_data conserva los archivos del sitio. Esta entrada y el archivo adjunto se utilizaron para comprobar la persistencia al recrear los contenedores.</p><!-- /wp:paragraph -->'
 . '<!-- wp:paragraph --><p>Identificador de la evidencia: TAS6-PABLO-20261130.</p><!-- /wp:paragraph -->';
$existentes = get_posts(['name' => $slug, 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1]);
if ($existentes) {
    $id = $existentes[0]->ID;
} else {
    $id = wp_insert_post(['post_title' => $titulo, 'post_name' => $slug, 'post_content' => $contenido, 'post_status' => 'publish', 'post_author' => 1], true);
}
if (is_wp_error($id)) { fwrite(STDERR, $id->get_error_message()); exit(1); }
$archivos = get_posts(['name' => 'evidencia-persistencia-tas6', 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1]);
if ($archivos) {
    $adjunto = $archivos[0]->ID;
    $ruta = get_attached_file($adjunto);
    $url = wp_get_attachment_url($adjunto);
} else {
    $carga = wp_upload_bits('evidencia-persistencia-tas6.txt', null, "Práctica TAS6 - Pablo Ortega\nIdentificador: TAS6-PABLO-20261130\nArchivo para verificar la persistencia del volumen wordpress_data.\n");
    if ($carga['error']) { fwrite(STDERR, $carga['error']); exit(1); }
    $ruta = $carga['file']; $url = $carga['url'];
    $adjunto = wp_insert_attachment(['post_title' => 'Evidencia de persistencia TAS6', 'post_name' => 'evidencia-persistencia-tas6', 'post_mime_type' => 'text/plain', 'post_status' => 'inherit', 'guid' => $url], $ruta, $id, true);
    if (is_wp_error($adjunto)) { fwrite(STDERR, $adjunto->get_error_message()); exit(1); }
}
echo wp_json_encode(['post_id' => $id, 'titulo' => get_the_title($id), 'post_url' => get_permalink($id), 'adjunto_id' => $adjunto, 'archivo_url' => $url, 'archivo_ruta' => $ruta, 'archivo_sha256' => hash_file('sha256', $ruta)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PHP_EOL;
