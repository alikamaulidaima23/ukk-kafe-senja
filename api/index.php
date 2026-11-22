
<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../app/config/database.php';

function response($status, $message, $data = null)
{
    http_response_code($status);
    echo json_encode([
        'success' => $status >= 200 && $status < 300,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    if ($method === 'GET' && $action === 'menu') {
        $stmt = $pdo->query("
            SELECT id, nama_menu, harga, status
            FROM menu
            ORDER BY nama_menu ASC
        ");

        response(200, 'Data menu berhasil diambil', $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    if ($method === 'GET' && $action === 'kategori') {
        $stmt = $pdo->query("
            SELECT *
            FROM kategori_menu
            ORDER BY id ASC
        ");

        response(200, 'Data kategori berhasil diambil', $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    response(404, 'Endpoint tidak ditemukan');
} catch (Throwable $e) {
    response(500, 'Terjadi kesalahan pada server');
}
