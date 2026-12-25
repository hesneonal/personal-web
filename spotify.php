<?php
// spotify.php — rak musik: setengah album dari recent play, setengah top album,
// via stats.fm (profil publik, tanpa key). Konfigurasi di .env: STATSFM_USER

header('Content-Type: application/json');
$env = [];
$envPath = __DIR__ . '/.env';
if (file_exists($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}
$cacheFile = __DIR__ . '/spotify_cache.json';
if (file_exists($cacheFile) && time() - filemtime($cacheFile) < 900) {
    echo file_get_contents($cacheFile);
    exit;
}
if (empty($env['STATSFM_USER'])) {
    http_response_code(503);
    echo json_encode(['error' => 'stats.fm belum dikonfigurasi.']);
    exit;
}
$user = urlencode($env['STATSFM_USER']);
function getJson($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['User-Agent: neonal.my.id (personal website)']]);
    $data = json_decode(curl_exec($ch), true);
    curl_close($ch);
    return $data;
}
$albums = []; $seen = [];
$add = function ($name, $artist, $image) use (&$albums, &$seen, $user) {
    if (!$name || isset($seen[$name . '|' . $artist])) return false;
    $seen[$name . '|' . $artist] = true;
    $albums[] = ['album' => $name, 'artist' => $artist, 'image' => $image,
        'url' => "https://stats.fm/user/$user"];
    return true;
};
// Setengah pertama: album dari recent play (6)
$recent = getJson("https://api.stats.fm/api/v1/users/$user/streams/recent");
$n = 0;
foreach ($recent['items'] ?? [] as $item) {
    $t = $item['track'] ?? $item;
    $a = $t['albums'][0] ?? [];
    if ($add($a['name'] ?? '', $t['artists'][0]['name'] ?? '', $a['image'] ?? '') && ++$n >= 6) break;
}
// Setengah kedua: top album 4 minggu terakhir, sampai total 12
$top = getJson("https://api.stats.fm/api/v1/users/$user/top/albums?range=weeks&limit=24");
foreach ($top['items'] ?? [] as $item) {
    $a = $item['album'] ?? $item;
    $add($a['name'] ?? '', $a['artists'][0]['name'] ?? '', $a['image'] ?? '');
    if (count($albums) >= 12) break;
}
if (!$albums) {
    http_response_code(502);
    echo json_encode(['error' => 'Tidak ada data stats.fm.']);
    exit;
}
$out = json_encode($albums);
file_put_contents($cacheFile, $out, LOCK_EX);
echo $out;
