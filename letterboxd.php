<?php
// letterboxd.php — film terakhir yang ditonton, via RSS publik Letterboxd.
// Konfigurasi di .env: LETTERBOXD_USER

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
$cacheFile = __DIR__ . '/letterboxd_cache.json';
if (file_exists($cacheFile) && time() - filemtime($cacheFile) < 3600) {
    echo file_get_contents($cacheFile);
    exit;
}
if (empty($env['LETTERBOXD_USER'])) {
    http_response_code(503);
    echo json_encode(['error' => 'Letterboxd belum dikonfigurasi.']);
    exit;
}
$user = urlencode($env['LETTERBOXD_USER']);
$ch = curl_init("https://letterboxd.com/$user/rss/");
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => ['User-Agent: neonal.my.id (personal website)']]);
$xml = curl_exec($ch);
curl_close($ch);
$films = []; $seen = [];
if ($xml) {
    $rss = @simplexml_load_string($xml);
    foreach ($rss->channel->item ?? [] as $item) {
        $title = trim((string)$item->title);
        // Format: "Judul, Tahun - ★★★★" atau "Judul, Tahun"
        if (!preg_match('/^(.*),\s*(\d{4})(?:\s*-\s*(.+))?$/u', $title, $m)) continue;
        [, $film, $year, $rating] = $m + [3 => ''];
        if (isset($seen[$film . $year])) continue;
        $seen[$film . $year] = true;
        $image = '';
        if (preg_match('/<img src="([^"]+)"/', (string)$item->description, $im)) $image = $im[1];
        $films[] = ['film' => $film, 'sub' => $year . ($rating ? " · $rating" : ''),
            'image' => $image, 'url' => trim((string)$item->link)];
        if (count($films) >= 12) break;
    }
}
if (!$films) {
    http_response_code(502);
    echo json_encode(['error' => 'Tidak ada data Letterboxd.']);
    exit;
}
$out = json_encode($films);
file_put_contents($cacheFile, $out, LOCK_EX);
echo $out;
