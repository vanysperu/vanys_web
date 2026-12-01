<?php
/* Copia este archivo como config.php (en esta misma carpeta, en el hosting) y complétalo.
   config.php tiene la API key: no se sube al repositorio (.gitignore) ni se puede abrir desde el navegador. */
return [
    'base_url' => 'https://gestor.vanysperu.com',
    'api_key' => 'vnk_PEGA_AQUI_LA_KEY',
    // Segundos que se reutiliza la copia del catálogo antes de volver a leer el sistema.
    'ttl' => 600,
    // Para ver un cambio al instante: api/productos.php?refrescar=<este texto>. Vacío = desactivado.
    'refresh_token' => '',
    // Proveedores cuyos colores se leyeron de la foto: la ficha avisa que el tono puede variar.
    'colors_from_photo_suppliers' => ['BEQ Partners'],
    // Zonas de anuncios (Ventas → Anuncios del sistema) que puede pedir la web: mer = merchandising.html,
    // tec = sistemas-web.html. Si la empresa cambia el código de una zona, cámbialo aquí y en esa página.
    'zonas_anuncios' => ['mer', 'tec'],
    // Segundos que se reutiliza la copia de los anuncios (10 a 120; un anuncio eliminado borra su imagen).
    'ttl_anuncios' => 60,
    // Pedidos de cotización que acepta cotizar.php por conexión cada 10 minutos.
    'limite_cotizaciones' => 6,
    // Búsqueda por texto en el sistema (api/buscar.php). Ponlo en true solo cuando el sistema tenga la
    // versión 1.5.9 o superior; con false el catálogo busca en el navegador. Tras cambiarlo, el catálogo lo
    // nota cuando se renueva la copia (ttl) o al abrir api/productos.php?refrescar=<refresh_token>.
    'busqueda_api' => false,
    // Búsquedas nuevas que buscar.php puede enviar al sistema por minuto, entre todas las visitas. Al
    // superarlo, el catálogo busca en el navegador hasta el minuto siguiente.
    'limite_busquedas' => 60,
    // SKU que no se muestran en la web aunque sigan activos en el sistema.
    'skus_ocultos' => ['DELIVERY'],
];
