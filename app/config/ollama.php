<?php
/**
 * Configuración de Ollama (IA Local)
 * RACIMA Tracker
 */

// URL del servidor Ollama (dentro de Docker)
define('OLLAMA_API_URL', getenv('OLLAMA_API_URL') ?: 'http://ollama:11434');

// Modelo a utilizar
// Opciones recomendadas: qwen2.5:3b (equilibrado), qwen2.5:7b (potente), llama3.2, mistral
define('OLLAMA_MODEL', getenv('OLLAMA_MODEL') ?: 'qwen2.5:3b');

// Timeouts
define('OLLAMA_TIMEOUT', 180); // Segundos (los modelos locales pueden tardar más)

// Configuración de generación
define('OLLAMA_TEMPERATURE', 0.1); // Más bajo = más determinista para JSON
define('OLLAMA_MAX_TOKENS', 8192); // Más tokens para informes largos

// Habilitar Ollama como proveedor principal
define('USE_OLLAMA', true);
