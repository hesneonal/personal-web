<?php
// api.php
header('Content-Type: application/json');
$allowedOrigins = ['https://neonal.my.id', 'https://www.neonal.my.id'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 1. Muat konfigurasi dari file .env
$envPath = __DIR__ . '/.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\n\r\0\x0B\"'");
            $_ENV[$key] = $value;
        }
    }
}

$db_host = $_ENV['DB_HOST'] ?? 'localhost';
$db_name = $_ENV['DB_NAME'] ?? '';
$db_user = $_ENV['DB_USER'] ?? '';
$db_pass = $_ENV['DB_PASS'] ?? '';

try {
    // Gunakan PDO untuk koneksi yang lebih aman (Prepared Statements)
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Koneksi database gagal.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    try {
        // Ambil 20 pesan terbaru
        $stmt = $pdo->query("SELECT name, message, created_at FROM guestbook ORDER BY created_at DESC LIMIT 20");
        $entries = $stmt->fetchAll();
        
        // Sanitasi output untuk mencegah XSS
        foreach ($entries as &$entry) {
            $entry['name'] = htmlspecialchars($entry['name'], ENT_QUOTES, 'UTF-8');
            $entry['message'] = htmlspecialchars($entry['message'], ENT_QUOTES, 'UTF-8');
            // Format ISO 8601 untuk JS
            $entry['created_at'] = date('c', strtotime($entry['created_at'])); 
        }
        
        echo json_encode($entries);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Gagal mengambil data.']);
    }
} elseif ($method === 'POST') {
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, true);
    
    $name = isset($input['name']) ? trim($input['name']) : '';
    $message = isset($input['message']) ? trim($input['message']) : '';
    
    if (empty($name) || empty($message)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nama dan pesan wajib diisi.']);
        exit;
    }
    
    // Batasi panjang karakter di backend juga
    $name = mb_substr($name, 0, 40);
    $message = mb_substr($message, 0, 280);
    
    try {
        // Prepared Statement mencegah SQL Injection
        $stmt = $pdo->prepare("INSERT INTO guestbook (name, message) VALUES (:name, :message)");
        $stmt->execute([
            ':name' => strip_tags($name), 
            ':message' => strip_tags($message)
        ]);
        
        http_response_code(201);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Gagal menyimpan pesan.']);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
}
