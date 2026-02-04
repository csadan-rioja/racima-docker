<?php
/**
 * Clase OllamaClient
 * Cliente para la API de Ollama (IA Local)
 * RACIMA Tracker
 */

class OllamaClient {
    private string $apiUrl;
    private string $model;
    private int $timeout;

    public function __construct(?string $model = null) {
        $this->apiUrl = defined('OLLAMA_API_URL') ? OLLAMA_API_URL : 'http://ollama:11434';
        $this->model = $model ?? (defined('OLLAMA_MODEL') ? OLLAMA_MODEL : 'llama3.2');
        $this->timeout = defined('OLLAMA_TIMEOUT') ? OLLAMA_TIMEOUT : 120;
    }

    /**
     * Verifica si Ollama está disponible y el modelo está instalado
     */
    public static function isAvailable(): bool {
        if (!defined('USE_OLLAMA') || !USE_OLLAMA) {
            return false;
        }

        $url = (defined('OLLAMA_API_URL') ? OLLAMA_API_URL : 'http://ollama:11434') . '/api/tags';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 3
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $httpCode === 200;
    }

    /**
     * Lista los modelos disponibles en Ollama
     */
    public function listModels(): array {
        $url = $this->apiUrl . '/api/tags';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);
        return $data['models'] ?? [];
    }

    /**
     * Descarga un modelo si no está disponible
     */
    public function pullModel(string $model = null): array {
        $model = $model ?? $this->model;
        $url = $this->apiUrl . '/api/pull';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(['name' => $model]),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 600 // 10 minutos para descarga
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'success' => $httpCode === 200,
            'response' => $response
        ];
    }

    /**
     * Envía un mensaje y obtiene respuesta
     */
    public function sendMessage(
        string $userMessage,
        ?string $systemPrompt = null,
        int $maxTokens = 4096,
        ?string $model = null
    ): array {
        $model = $model ?? $this->model;
        $url = $this->apiUrl . '/api/generate';

        $prompt = '';
        if ($systemPrompt) {
            $prompt = "Sistema: $systemPrompt\n\nUsuario: $userMessage";
        } else {
            $prompt = $userMessage;
        }

        $payload = [
            'model' => $model,
            'prompt' => $prompt,
            'stream' => false,
            'options' => [
                'temperature' => defined('OLLAMA_TEMPERATURE') ? OLLAMA_TEMPERATURE : 0.3,
                'num_predict' => $maxTokens
            ]
        ];

        return $this->makeRequest($url, $payload);
    }

    /**
     * Envía una conversación con formato de chat
     */
    public function sendChat(
        array $messages,
        ?string $systemPrompt = null,
        int $maxTokens = 4096,
        ?string $model = null
    ): array {
        $model = $model ?? $this->model;
        $url = $this->apiUrl . '/api/chat';

        $chatMessages = [];

        if ($systemPrompt) {
            $chatMessages[] = [
                'role' => 'system',
                'content' => $systemPrompt
            ];
        }

        foreach ($messages as $msg) {
            $chatMessages[] = [
                'role' => $msg['role'] === 'assistant' ? 'assistant' : 'user',
                'content' => $msg['content']
            ];
        }

        $payload = [
            'model' => $model,
            'messages' => $chatMessages,
            'stream' => false,
            'options' => [
                'temperature' => defined('OLLAMA_TEMPERATURE') ? OLLAMA_TEMPERATURE : 0.3,
                'num_predict' => $maxTokens
            ]
        ];

        $result = $this->makeRequest($url, $payload);

        // Adaptar respuesta al formato esperado
        if ($result['success'] && isset($result['raw']['message']['content'])) {
            $result['content'] = $result['raw']['message']['content'];
        }

        return $result;
    }

    /**
     * Realiza la petición HTTP a Ollama
     */
    private function makeRequest(string $url, array $payload): array {
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            return [
                'success' => false,
                'content' => '',
                'error' => "Error de conexión: $curlError. Asegúrate de que Ollama está corriendo y el modelo está descargado.",
                'raw' => null
            ];
        }

        $data = json_decode($response, true);

        if ($httpCode !== 200) {
            $errorMsg = $data['error'] ?? "Error HTTP $httpCode";
            return [
                'success' => false,
                'content' => '',
                'error' => $errorMsg,
                'raw' => $data
            ];
        }

        // Extraer contenido de la respuesta
        $content = $data['response'] ?? $data['message']['content'] ?? '';

        return [
            'success' => true,
            'content' => $content,
            'error' => null,
            'raw' => $data,
            'usage' => [
                'prompt_tokens' => $data['prompt_eval_count'] ?? 0,
                'completion_tokens' => $data['eval_count'] ?? 0,
                'total_duration' => $data['total_duration'] ?? 0
            ]
        ];
    }

    /**
     * Extrae JSON de la respuesta
     */
    public static function extractJSON(string $content): ?array {
        // Limpiar caracteres de control y espacios extra
        $content = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $content);
        $content = trim($content);

        // Intentar parsear directamente
        $json = json_decode($content, true);
        if ($json !== null) {
            return $json;
        }

        // Buscar JSON en bloque de código
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/', $content, $matches)) {
            $json = json_decode($matches[1], true);
            if ($json !== null) {
                return $json;
            }
        }

        // Buscar JSON entre llaves (greedy para capturar todo el objeto)
        if (preg_match('/\{[\s\S]*\}/m', $content, $matches)) {
            // Intentar encontrar el JSON válido más largo
            $jsonStr = $matches[0];
            $json = json_decode($jsonStr, true);
            if ($json !== null) {
                return $json;
            }

            // Si falla, intentar reparar JSON común
            $jsonStr = preg_replace('/,\s*}/', '}', $jsonStr); // Quitar comas finales
            $jsonStr = preg_replace('/,\s*]/', ']', $jsonStr); // Quitar comas finales en arrays
            $json = json_decode($jsonStr, true);
            if ($json !== null) {
                return $json;
            }
        }

        // Log para debug
        error_log("extractJSON failed. Content length: " . strlen($content) . ", Preview: " . substr($content, 0, 500));

        return null;
    }
}
