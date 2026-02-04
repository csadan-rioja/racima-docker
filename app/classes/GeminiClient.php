<?php
/**
 * Clase GeminiClient
 * Cliente para la API de Google Gemini usando cURL
 * RACIMA Tracker
 */

class GeminiClient {
    private string $apiKey;
    private string $apiUrl;
    private int $timeout;

    public function __construct() {
        $this->apiKey = defined('GEMINI_API_KEY') ? GEMINI_API_KEY : '';
        $this->apiUrl = defined('GEMINI_API_URL') ? GEMINI_API_URL : 'https://generativelanguage.googleapis.com/v1beta/models/';
        $this->timeout = defined('GEMINI_TIMEOUT') ? GEMINI_TIMEOUT : 60;

        if (empty($this->apiKey)) {
            throw new Exception("GEMINI_API_KEY no está configurada. Obtén tu API key gratuita en: https://aistudio.google.com/app/apikey");
        }
    }

    /**
     * Verifica si la API de Gemini está configurada y disponible
     */
    public static function isAvailable(): bool {
        return defined('GEMINI_API_KEY') && !empty(GEMINI_API_KEY);
    }

    /**
     * Envía un mensaje a Gemini y obtiene la respuesta
     *
     * @param string $userMessage El mensaje del usuario
     * @param string|null $systemPrompt Prompt de sistema opcional
     * @param int $maxTokens Máximo de tokens en la respuesta
     * @param string|null $model Modelo a usar (por defecto GEMINI_MODEL_CHAT)
     * @return array ['success' => bool, 'content' => string, 'usage' => array, 'error' => string|null]
     */
    public function sendMessage(
        string $userMessage,
        ?string $systemPrompt = null,
        int $maxTokens = 1024,
        ?string $model = null
    ): array {
        $model = $model ?? (defined('GEMINI_MODEL_CHAT') ? GEMINI_MODEL_CHAT : 'gemini-1.5-flash');

        $payload = [
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $userMessage]
                    ]
                ]
            ],
            'generationConfig' => [
                'maxOutputTokens' => $maxTokens,
                'temperature' => 0.7,
            ]
        ];

        // Agregar system instruction si se proporciona
        if ($systemPrompt !== null) {
            $payload['systemInstruction'] = [
                'parts' => [
                    ['text' => $systemPrompt]
                ]
            ];
        }

        // Agregar configuración de seguridad
        if (defined('GEMINI_SAFETY_SETTINGS')) {
            $payload['safetySettings'] = GEMINI_SAFETY_SETTINGS;
        }

        return $this->makeRequest($model, $payload);
    }

    /**
     * Envía una conversación con múltiples mensajes
     *
     * @param array $messages Array de mensajes [['role' => 'user|model', 'content' => '...']]
     * @param string|null $systemPrompt Prompt de sistema opcional
     * @param int $maxTokens Máximo de tokens en la respuesta
     * @param string|null $model Modelo a usar
     * @return array
     */
    public function sendConversation(
        array $messages,
        ?string $systemPrompt = null,
        int $maxTokens = 1024,
        ?string $model = null
    ): array {
        $model = $model ?? (defined('GEMINI_MODEL_CHAT') ? GEMINI_MODEL_CHAT : 'gemini-1.5-flash');

        // Convertir mensajes al formato de Gemini
        $contents = [];
        foreach ($messages as $msg) {
            $role = $msg['role'] === 'assistant' ? 'model' : $msg['role'];
            $contents[] = [
                'role' => $role,
                'parts' => [
                    ['text' => $msg['content']]
                ]
            ];
        }

        $payload = [
            'contents' => $contents,
            'generationConfig' => [
                'maxOutputTokens' => $maxTokens,
                'temperature' => 0.7,
            ]
        ];

        if ($systemPrompt !== null) {
            $payload['systemInstruction'] = [
                'parts' => [
                    ['text' => $systemPrompt]
                ]
            ];
        }

        if (defined('GEMINI_SAFETY_SETTINGS')) {
            $payload['safetySettings'] = GEMINI_SAFETY_SETTINGS;
        }

        return $this->makeRequest($model, $payload);
    }

    /**
     * Realiza la petición HTTP a la API
     */
    private function makeRequest(string $model, array $payload): array {
        $url = $this->apiUrl . $model . ':generateContent?key=' . $this->apiKey;

        $ch = curl_init($url);

        $headers = [
            'Content-Type: application/json'
        ];

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            return [
                'success' => false,
                'content' => '',
                'usage' => [],
                'error' => "Error de conexión: $curlError"
            ];
        }

        $data = json_decode($response, true);

        if ($httpCode !== 200) {
            $errorMsg = $data['error']['message'] ?? "Error HTTP $httpCode";
            return [
                'success' => false,
                'content' => '',
                'usage' => [],
                'error' => $errorMsg
            ];
        }

        // Verificar si hay contenido en la respuesta
        if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
            // Verificar si fue bloqueado por filtros de seguridad
            if (isset($data['candidates'][0]['finishReason']) &&
                $data['candidates'][0]['finishReason'] === 'SAFETY') {
                return [
                    'success' => false,
                    'content' => '',
                    'usage' => [],
                    'error' => 'Respuesta bloqueada por filtros de seguridad'
                ];
            }
            return [
                'success' => false,
                'content' => '',
                'usage' => [],
                'error' => 'Respuesta inesperada de la API'
            ];
        }

        return [
            'success' => true,
            'content' => $data['candidates'][0]['content']['parts'][0]['text'],
            'usage' => $data['usageMetadata'] ?? [],
            'error' => null
        ];
    }

    /**
     * Extrae JSON de la respuesta de Gemini
     * Gemini a veces envuelve el JSON en bloques de código
     */
    public static function extractJSON(string $content): ?array {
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

        // Buscar JSON entre llaves
        if (preg_match('/\{[\s\S]*\}/', $content, $matches)) {
            $json = json_decode($matches[0], true);
            if ($json !== null) {
                return $json;
            }
        }

        return null;
    }
}
