<?php
/**
 * Configuración de Google Gemini API
 * RACIMA Tracker
 *
 * Obtén tu API key gratuita en: https://aistudio.google.com/app/apikey
 */

// Cargar API key desde variable de entorno
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/');

// Modelo a utilizar
// Opciones gratuitas: gemini-1.5-flash (rápido), gemini-1.5-pro (más capaz)
define('GEMINI_MODEL_PDF', getenv('GEMINI_MODEL_PDF') ?: 'gemini-1.5-flash');
define('GEMINI_MODEL_CHAT', getenv('GEMINI_MODEL_CHAT') ?: 'gemini-1.5-flash');

// Configuración de tokens
define('GEMINI_MAX_TOKENS_PDF', 4096);    // Para extracción de PDF
define('GEMINI_MAX_TOKENS_CHAT', 1024);   // Para respuestas de chat

// Timeouts
define('GEMINI_TIMEOUT', 60);             // Segundos

// Modo fallback (si falla la API, usar método anterior)
define('GEMINI_FALLBACK_ENABLED', true);

// Configuración de seguridad (filtros de contenido)
define('GEMINI_SAFETY_SETTINGS', [
    ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'BLOCK_NONE'],
    ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'BLOCK_NONE'],
    ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_NONE'],
    ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_NONE'],
]);
