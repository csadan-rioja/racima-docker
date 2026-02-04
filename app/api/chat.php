<?php
/**
 * API de Chat
 * Procesa consultas en lenguaje natural
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/ChatBot.php';

$auth = new Auth();

// Verificar autenticación
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Obtener datos
$input = json_decode(file_get_contents('php://input'), true);
$query = trim($input['query'] ?? '');

if (empty($query)) {
    echo json_encode(['success' => false, 'message' => 'Consulta vacía']);
    exit;
}

// Procesar consulta
try {
    $chatBot = new ChatBot();
    $result = $chatBot->processQuery($query, $auth->getUserId());
    echo json_encode($result);
} catch (Exception $e) {
    error_log("Error en chat API: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}
