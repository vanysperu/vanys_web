<?php
/* VANYS · Catálogo digital · Búsqueda por texto en el sistema
   api/buscar.php?q=termo acero  →  { success, q, skus: ["MTA0001", …] }
   Pasa el texto al buscador del sistema (GET /api/public/products?search=…), que entiende plurales, acentos,
   palabras a medias y busca también en categoría, subcategoría y descripción. Devuelve solo los SKU que
   coinciden: el catálogo ya tiene los productos (productos.php) y solo los cruza con esta lista.
   Solo funciona con "busqueda_api" => true en config.php (requiere el sistema 1.5.9 o superior).
   Cada texto se guarda en cache/ unos minutos. Para no saturar el sistema, buscar.php le envía como máximo
   "limite_busquedas" búsquedas nuevas por minuto entre todas las visitas; si se supera o el sistema no
   responde, el catálogo busca en el navegador como antes.  */
declare(strict_types=1);
require __DIR__ . '/comun.php';

$cfg = config();
if (empty($cfg['busqueda_api'])) fail(404, 'La búsqueda en el sistema está desactivada.');

$q = trim((string)preg_replace('/\s+/u', ' ', (string)($_GET['q'] ?? '')));
$q = mb_substr($q, 0, 100); // el sistema acepta hasta 100 caracteres
if ($q === '') fail(400, 'Falta el texto a buscar.');

$dir = cacheDir();
$ttl = min(300, max(60, (int)($cfg['ttl'] ?? 600)));
$name = 'busqueda-' . substr(hash('sha256', mb_strtolower($q)), 0, 24);

if (mt_rand(1, 50) === 1) { // limpieza de vez en cuando: copias de búsquedas viejas
    foreach (glob($dir . '/busqueda-*') ?: [] as $f) if (time() - filemtime($f) > 3600) @unlink($f);
}

cachedJson($cfg, $name, $ttl, 60, function () use ($cfg, $q, $dir): array {
    // Tope global de búsquedas nuevas al sistema por minuto (no depende de la IP: detrás del CDN todas
    // las visitas podrían llegar con la misma).
    $max = max(10, (int)($cfg['limite_busquedas'] ?? 60));
    $fh = fopen($dir . '/busquedas.limite', 'c+');
    if ($fh) {
        flock($fh, LOCK_EX);
        $now = time();
        $hits = array_filter((array)json_decode((string)stream_get_contents($fh), true), fn($t) => is_int($t) && $now - $t < 60);
        $over = count($hits) >= $max;
        if (!$over) {
            $hits[] = $now;
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode(array_values($hits)));
        }
        flock($fh, LOCK_UN);
        fclose($fh);
        if ($over) throw new RuntimeException('Límite de búsquedas por minuto alcanzado.');
    }

    $skus = [];
    $page = 1;
    do {
        $data = getSystem($cfg, '/api/public/products', [
            'search' => $q, 'page' => $page, 'limit' => 100, 'orderBy' => 'sku', 'orderDir' => 'asc',
        ], 6); // poco tiempo: la persona espera el resultado
        foreach ($data['data'] ?? [] as $p) {
            $sku = strtoupper(trim((string)($p['sku'] ?? '')));
            if ($sku !== '') $skus[$sku] = true;
        }
        $totalPages = (int)($data['meta']['totalPages'] ?? 1);
        $page++;
    } while ($page <= $totalPages && $page <= 10);

    return ['success' => true, 'generated' => gmdate('c'), 'q' => $q, 'skus' => array_keys($skus)];
});
