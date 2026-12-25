<?php
// spotify.php — album dari recently played Spotify pemilik situs.
// Kredensial di .env: SPOTIFY_CLIENT_ID, SPOTIFY_CLIENT_SECRET, SPOTIFY_REFRESH_TOKEN.
// Setup sekali: set SPOTIFY_SETUP=1 di .env, buka spotify.php?action=login,
// authorize, callback menyimpan refresh token dan menghapus flag setup.

$envPath = __DIR__ . '/.env';
$env = [];
if (file_exists($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}
$clientId = $env['SPOTIFY_CLIENT_ID'] ?? '';
$clientSecret = $env['SPOTIFY_CLIENT_SECRET'] ?? '';
$redirectUri = 'https://neonal.my.id/spotify.php';

function httpPost($url, $data, $headers) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($data),
        CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $res = curl_exec($ch); curl_close($ch);
    return json_decode($res, true);
}
function httpGet($url, $token) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token],
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $res = curl_exec($ch); curl_close($ch);
    return json_decode($res, true);
}

if (($_GET['action'] ?? '') === 'login') {
    if (($env['SPOTIFY_SETUP'] ?? '') !== '1' || !$clientId) { http_response_code(403); exit('Setup tidak aktif.'); }
    $q = http_build_query(['response_type' => 'code', 'client_id' => $clientId,
        'scope' => 'user-read-recently-played user-top-read', 'redirect_uri' => $redirectUri]);
    header('Location: https://accounts.spotify.com/authorize?' . $q);
    exit;
}

if (isset($_GET['code'])) {
    if (($env['SPOTIFY_SETUP'] ?? '') !== '1') { http_response_code(403); exit('Setup tidak aktif.'); }
    $tok = httpPost('https://accounts.spotify.com/api/token',
        ['grant_type' => 'authorization_code', 'code' => $_GET['code'], 'redirect_uri' => $redirectUri],
        ['Authorization: Basic ' . base64_encode("$clientId:$clientSecret")]);
    if (empty($tok['refresh_token'])) { http_response_code(500); exit('Gagal tukar code. Coba lagi dari action=login.'); }
    $lines = array_filter(file($envPath, FILE_IGNORE_NEW_LINES), fn($l) =>
        strpos($l, 'SPOTIFY_REFRESH_TOKEN=') !== 0 && strpos($l, 'SPOTIFY_SETUP=') !== 0);
    $lines[] = 'SPOTIFY_REFRESH_TOKEN=' . $tok['refresh_token'];
    file_put_contents($envPath, implode("\n", $lines) . "\n", LOCK_EX);
    echo 'Spotify terhubung. Refresh token tersimpan, flag setup dihapus. Balik ke https://neonal.my.id';
    exit;
}

header('Content-Type: application/json');
$cacheFile = __DIR__ . '/spotify_cache.json';
if (file_exists($cacheFile) && time() - filemtime($cacheFile) < 1800) {
    echo file_get_contents($cacheFile);
    exit;
}
if (!$clientId || !$clientSecret || empty($env['SPOTIFY_REFRESH_TOKEN'])) {
    http_response_code(503);
    echo json_encode(['error' => 'Spotify belum dikonfigurasi.']);
    exit;
}
$tok = httpPost('https://accounts.spotify.com/api/token',
    ['grant_type' => 'refresh_token', 'refresh_token' => $env['SPOTIFY_REFRESH_TOKEN']],
    ['Authorization: Basic ' . base64_encode("$clientId:$clientSecret")]);
if (empty($tok['access_token'])) {
    http_response_code(502);
    echo json_encode(['error' => 'Gagal refresh token Spotify.']);
    exit;
}
$data = httpGet('https://api.spotify.com/v1/me/player/recently-played?limit=50', $tok['access_token']);
$albums = []; $seen = [];
foreach ($data['items'] ?? [] as $item) {
    $a = $item['track']['album'] ?? null;
    if (!$a || isset($seen[$a['id']])) continue;
    $seen[$a['id']] = true;
    $albums[] = ['album' => $a['name'],
        'artist' => implode(', ', array_column($a['artists'], 'name')),
        'image' => $a['images'][0]['url'] ?? '',
        'url' => $a['external_urls']['spotify'] ?? ''];
    if (count($albums) >= 12) break;
}
$out = json_encode($albums);
file_put_contents($cacheFile, $out, LOCK_EX);
echo $out;
