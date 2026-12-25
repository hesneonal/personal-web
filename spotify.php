<?php
// spotify.php — album terakhir yang diputar, via Last.fm (scrobble dari Spotify).
// Spotify Web API sekarang butuh Premium untuk pemilik app, Last.fm gratis.
// Kredensial di .env: LASTFM_API_KEY, LASTFM_USER.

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
if (file_exists($cacheFile) && time() - filemtime($cacheFile) < 1800) {
    echo file_get_contents($cacheFile);
    exit;
}
if (empty($env['LASTFM_API_KEY']) || empty($env['LASTFM_USER'])) {
    http_response_code(503);
    echo json_encode(['error' => 'Last.fm belum dikonfigurasi.']);
    exit;
}
$url = 'https://ws.audioscrobbler.com/2.0/?' . http_build_query([
    'method' => 'user.getrecenttracks', 'user' => $env['LASTFM_USER'],
    'api_key' => $env['LASTFM_API_KEY'], 'format' => 'json', 'limit' => 50,
]);
$ch = curl_init($url);
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
$data = json_decode(curl_exec($ch), true);
curl_close($ch);
$albums = []; $seen = [];
foreach ($data['recenttracks']['track'] ?? [] as $t) {
    $album = $t['album']['#text'] ?? '';
    $artist = $t['artist']['#text'] ?? '';
    if (!$album || isset($seen[$album . '|' . $artist])) continue;
    $seen[$album . '|' . $artist] = true;
    $image = '';
    foreach ($t['image'] ?? [] as $img) {
        if (($img['size'] ?? '') === 'extralarge') $image = $img['#text'];
    }
    if (!$image && !empty($t['image'])) $image = end($t['image'])['#text'];
    $albums[] = ['album' => $album, 'artist' => $artist, 'image' => $image,
        'url' => 'https://www.last.fm/music/' . urlencode($artist) . '/' . urlencode($album)];
    if (count($albums) >= 12) break;
}
if (!$albums) {
    http_response_code(502);
    echo json_encode(['error' => 'Tidak ada data Last.fm.']);
    exit;
}
$out = json_encode($albums);
file_put_contents($cacheFile, $out, LOCK_EX);
echo $out;
