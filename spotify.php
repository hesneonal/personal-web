<?php
// spotify.php — album terakhir yang diputar, via ListenBrainz (scrobble dari Spotify).
// Spotify Web API butuh Premium dan Last.fm API butuh Pro; ListenBrainz gratis, baca tanpa key.
// Konfigurasi di .env: LISTENBRAINZ_USER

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
if (empty($env['LISTENBRAINZ_USER'])) {
    http_response_code(503);
    echo json_encode(['error' => 'ListenBrainz belum dikonfigurasi.']);
    exit;
}
$user = urlencode($env['LISTENBRAINZ_USER']);
$ch = curl_init("https://api.listenbrainz.org/1/user/$user/listens?count=50");
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => ['User-Agent: neonal.my.id (personal website)']]);
$data = json_decode(curl_exec($ch), true);
curl_close($ch);
$albums = []; $seen = [];
foreach ($data['payload']['listens'] ?? [] as $l) {
    $m = $l['track_metadata'] ?? [];
    $album = $m['release_name'] ?? '';
    $artist = $m['artist_name'] ?? '';
    if (!$album || isset($seen[$album . '|' . $artist])) continue;
    $seen[$album . '|' . $artist] = true;
    $mbid = $m['mbid_mapping']['caa_release_mbid'] ?? ($m['additional_info']['release_mbid'] ?? '');
    $albums[] = ['album' => $album, 'artist' => $artist,
        'image' => $mbid ? "https://coverartarchive.org/release/$mbid/front-500" : '',
        'url' => "https://listenbrainz.org/user/$user/"];
    if (count($albums) >= 12) break;
}
if (!$albums) {
    http_response_code(502);
    echo json_encode(['error' => 'Tidak ada data ListenBrainz.']);
    exit;
}
$out = json_encode($albums);
file_put_contents($cacheFile, $out, LOCK_EX);
echo $out;
