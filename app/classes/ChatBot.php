<?php
/**
 * Clase ChatBot
 * Procesa consultas en lenguaje natural sobre el estado del proyecto
 */

require_once __DIR__ . '/Reports.php';
require_once __DIR__ . '/../config/ollama.php';
require_once __DIR__ . '/GeminiClient.php';
require_once __DIR__ . '/OllamaClient.php';

class ChatBot {
    private Reports $reports;
    private PDO $db;
    private array $projectData;
    private bool $useAI = false;
    private ?OllamaClient $ollama = null;
    private ?GeminiClient $gemini = null;
    private string $aiProvider = 'none';
    private string $systemPrompt = '';

    public function __construct() {
        $this->reports = new Reports();
        $this->db = getDBConnection();
        $this->loadProjectData();

        // Inicializar IA (Ollama primero, Gemini como backup)
        $this->initializeAI();
    }

    /**
     * Inicializa el cliente de IA si está configurado
     * Prioridad: Ollama (local) > Gemini (cloud)
     */
    private function initializeAI(): void {
        // Cargar prompt del sistema
        $promptFile = __DIR__ . '/../prompts/chat_system.txt';
        if (file_exists($promptFile)) {
            $this->systemPrompt = file_get_contents($promptFile);
        }

        // 1. Intentar Ollama primero (local, sin límites)
        if (OllamaClient::isAvailable()) {
            try {
                $this->ollama = new OllamaClient();
                $this->useAI = true;
                $this->aiProvider = 'ollama';
                error_log("ChatBot: Usando Ollama como proveedor de IA");
                return;
            } catch (Exception $e) {
                error_log("Error inicializando Ollama para chat: " . $e->getMessage());
            }
        }

        // 2. Fallback a Gemini
        if (GeminiClient::isAvailable()) {
            try {
                $this->gemini = new GeminiClient();
                $this->useAI = true;
                $this->aiProvider = 'gemini';
                error_log("ChatBot: Usando Gemini como proveedor de IA");
                return;
            } catch (Exception $e) {
                error_log("Error inicializando Gemini para chat: " . $e->getMessage());
            }
        }

        error_log("ChatBot: Sin proveedor de IA disponible, usando pattern matching");
    }
    
    /**
     * Carga datos del proyecto para responder consultas
     */
    private function loadProjectData(): void {
        $this->projectData = $this->reports->getDataForChat();
    }
    
    /**
     * Procesa una consulta y genera respuesta
     */
    public function processQuery(string $query, int $userId): array {
        $query = trim(strtolower($query));
        $response = $this->generateResponse($query);
        
        // Guardar en historial
        $this->saveToHistory($userId, $query, $response);
        
        return [
            'success' => true,
            'response' => $response,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Genera respuesta basada en la consulta
     */
    private function generateResponse(string $query): string {
        // Si no hay datos
        if (isset($this->projectData['mensaje'])) {
            return "Lo siento, no hay datos disponibles en el sistema. El administrador debe subir al menos un informe.";
        }

        // Intentar respuesta con IA primero
        if ($this->useAI) {
            $aiResponse = $this->generateAIResponse($query);
            if ($aiResponse !== null) {
                return $aiResponse;
            }
        }

        // Fallback: usar el sistema de pattern matching
        $data = $this->projectData;

        // Detectar intención de la consulta

        // Estado general / resumen
        if ($this->matchesIntent($query, ['estado', 'resumen', 'cómo está', 'como esta', 'situación', 'situacion', 'general', 'overview'])) {
            return $this->getGeneralStatus();
        }
        
        // Tiques pendientes
        if ($this->matchesIntent($query, ['pendientes', 'sin resolver', 'abiertos', 'quedan', 'faltan'])) {
            return $this->getPendingTickets($query);
        }
        
        // Tiques cerrados
        if ($this->matchesIntent($query, ['cerrados', 'resueltos', 'completados', 'terminados', 'cerrado'])) {
            return $this->getClosedTickets($query);
        }
        
        // Tiques nuevos
        if ($this->matchesIntent($query, ['nuevos', 'nuevas', 'creados', 'abiertos esta semana'])) {
            return $this->getNewTickets();
        }
        
        // Tiques en progreso
        if ($this->matchesIntent($query, ['progreso', 'trabajando', 'en curso', 'desarrollo'])) {
            return $this->getInProgressTickets();
        }
        
        // Tiques en espera
        if ($this->matchesIntent($query, ['espera', 'bloqueados', 'parados', 'esperando'])) {
            return $this->getWaitingTickets();
        }
        
        // Comparativa / evolución
        if ($this->matchesIntent($query, ['comparar', 'comparativa', 'evolución', 'evolucion', 'tendencia', 'mejorado', 'empeorado', 'histórico', 'historico'])) {
            return $this->getTrend();
        }
        
        // Proyecto evolutivo específico
        if ($this->matchesIntent($query, ['evolutivo', 'mejoras', 'funcionalidades'])) {
            return $this->getEvolutivoStatus();
        }
        
        // Proyecto correctivo específico
        if ($this->matchesIntent($query, ['correctivo', 'incidencias', 'bugs', 'errores', 'fallos'])) {
            return $this->getCorrectivoStatus();
        }
        
        // Épicas
        if ($this->matchesIntent($query, ['épica', 'epica', 'adscripción', 'adscripcion', 'estadística', 'estadistica', 'mec'])) {
            return $this->getEpicasStatus();
        }
        
        // Prioridad
        if ($this->matchesIntent($query, ['prioridad', 'urgente', 'crítico', 'critico', 'importante', 'mayor'])) {
            return $this->getPriorityTickets();
        }
        
        // Buscar tique específico
        if (preg_match('/(rac|grcau)[-\s]?(\d+)/i', $query, $matches)) {
            return $this->searchSpecificTicket(strtoupper($matches[1]) . '-' . $matches[2]);
        }
        
        // Semana / fecha
        if ($this->matchesIntent($query, ['semana', 'fecha', 'cuándo', 'cuando', 'último informe', 'ultimo informe'])) {
            return $this->getReportInfo();
        }
        
        // Estadísticas
        if ($this->matchesIntent($query, ['estadísticas', 'estadisticas', 'números', 'numeros', 'métricas', 'metricas', 'kpi'])) {
            return $this->getStatistics();
        }
        
        // Ayuda
        if ($this->matchesIntent($query, ['ayuda', 'help', 'qué puedo', 'que puedo', 'comandos', 'opciones'])) {
            return $this->getHelp();
        }
        
        // Respuesta por defecto
        return $this->getDefaultResponse();
    }
    
    /**
     * Verifica si la consulta coincide con alguna intención
     */
    private function matchesIntent(string $query, array $keywords): bool {
        foreach ($keywords as $keyword) {
            if (strpos($query, $keyword) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Genera respuesta usando IA (Ollama o Gemini)
     */
    private function generateAIResponse(string $query): ?string {
        if (!$this->useAI) {
            return null;
        }

        try {
            // Preparar contexto con datos del proyecto (limitado para no exceder tokens)
            $contextData = $this->prepareContextForAI();

            $userMessage = "DATOS DEL PROYECTO (JSON):\n" . json_encode($contextData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n" .
                           "PREGUNTA DEL USUARIO:\n" . $query;

            $result = null;

            // Usar Ollama si está disponible
            if ($this->aiProvider === 'ollama' && $this->ollama) {
                $maxTokens = defined('OLLAMA_MAX_TOKENS') ? OLLAMA_MAX_TOKENS : 2048;
                $result = $this->ollama->sendMessage(
                    $userMessage,
                    $this->systemPrompt,
                    $maxTokens
                );

                if ($result['success']) {
                    if (isset($result['usage'])) {
                        error_log("Ollama Chat - Tokens: " . json_encode($result['usage']));
                    }
                    return $result['content'];
                }
            }

            // Fallback a Gemini
            if ($this->aiProvider === 'gemini' && $this->gemini) {
                $model = defined('GEMINI_MODEL_CHAT') ? GEMINI_MODEL_CHAT : 'gemini-2.0-flash';
                $maxTokens = defined('GEMINI_MAX_TOKENS_CHAT') ? GEMINI_MAX_TOKENS_CHAT : 1024;

                $result = $this->gemini->sendMessage(
                    $userMessage,
                    $this->systemPrompt,
                    $maxTokens,
                    $model
                );

                if ($result['success']) {
                    if (isset($result['usage'])) {
                        error_log("Gemini Chat - Tokens: " . json_encode($result['usage']));
                    }
                    return $result['content'];
                }
            }

            error_log("Error en respuesta de Gemini: " . $result['error']);
            return null;

        } catch (Exception $e) {
            error_log("Exception en generateAIResponse: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Prepara los datos del proyecto para enviar a la IA (versión resumida)
     */
    private function prepareContextForAI(): array {
        $data = $this->projectData;

        // Crear versión resumida para no exceder tokens
        $context = [
            'semana_actual' => $data['semana_actual'] ?? null,
            'anio' => $data['anio'] ?? null,
            'fecha_informe' => $data['fecha_informe'] ?? null,
            'proyecto_evolutivo' => $data['proyecto_evolutivo'] ?? [],
            'proyecto_correctivo' => $data['proyecto_correctivo'] ?? [],
        ];

        // Agregar solo los primeros 10 tiques de cada tipo para no exceder tokens
        if (!empty($data['tiques_evolutivo'])) {
            $context['tiques_evolutivo'] = array_slice($data['tiques_evolutivo'], 0, 10);
            $context['total_tiques_evolutivo'] = count($data['tiques_evolutivo']);
        }

        if (!empty($data['tiques_correctivo'])) {
            $context['tiques_correctivo'] = array_slice($data['tiques_correctivo'], 0, 10);
            $context['total_tiques_correctivo'] = count($data['tiques_correctivo']);
        }

        // Agregar histórico resumido
        if (!empty($data['historico'])) {
            $context['historico'] = array_slice($data['historico'], 0, 4);
        }

        // Agregar estadísticas
        if (!empty($data['stats'])) {
            $context['stats'] = $data['stats'];
        }

        return $context;
    }

    /**
     * Estado general del proyecto
     */
    private function getGeneralStatus(): string {
        $data = $this->projectData;
        $evo = $data['proyecto_evolutivo'];
        $cor = $data['proyecto_correctivo'];
        
        $response = "📊 **Resumen del Proyecto RACIMA - Semana {$data['semana_actual']}**\n\n";
        
        $response .= "**Proyecto Evolutivo:**\n";
        $response .= "• Tiques pendientes: {$evo['pendientes']} " . $this->formatVariation($evo['pendientes_variacion']) . "\n";
        $response .= "• En progreso: {$evo['en_progreso']}\n";
        $response .= "• Cerrados esta semana: {$evo['cerrados_semana']}\n\n";
        
        $response .= "**Proyecto Correctivo:**\n";
        $response .= "• Tiques pendientes: {$cor['pendientes']} " . $this->formatVariation($cor['pendientes_variacion']) . "\n";
        $response .= "• En progreso: {$cor['en_progreso']}\n";
        $response .= "• Cerrados esta semana: {$cor['cerrados_semana']}\n\n";
        
        $total = $evo['pendientes'] + $cor['pendientes'];
        $response .= "📌 **Total pendientes:** $total tiques";
        
        return $response;
    }
    
    /**
     * Tiques pendientes
     */
    private function getPendingTickets(string $query): string {
        $data = $this->projectData;
        
        if (strpos($query, 'evolutivo') !== false) {
            $pending = $data['proyecto_evolutivo']['pendientes'];
            $var = $data['proyecto_evolutivo']['pendientes_variacion'];
            return "📋 El **Proyecto Evolutivo** tiene **$pending tiques pendientes** " . $this->formatVariation($var) . ".";
        }
        
        if (strpos($query, 'correctivo') !== false) {
            $pending = $data['proyecto_correctivo']['pendientes'];
            $var = $data['proyecto_correctivo']['pendientes_variacion'];
            return "📋 El **Proyecto Correctivo** tiene **$pending tiques pendientes** " . $this->formatVariation($var) . ".";
        }
        
        $evo = $data['proyecto_evolutivo']['pendientes'];
        $cor = $data['proyecto_correctivo']['pendientes'];
        $total = $evo + $cor;
        
        return "📋 **Tiques pendientes:**\n\n" .
               "• Proyecto Evolutivo: **$evo** " . $this->formatVariation($data['proyecto_evolutivo']['pendientes_variacion']) . "\n" .
               "• Proyecto Correctivo: **$cor** " . $this->formatVariation($data['proyecto_correctivo']['pendientes_variacion']) . "\n\n" .
               "**Total: $total tiques pendientes**";
    }
    
    /**
     * Tiques cerrados
     */
    private function getClosedTickets(string $query): string {
        $data = $this->projectData;
        $evo = $data['proyecto_evolutivo']['cerrados_semana'];
        $cor = $data['proyecto_correctivo']['cerrados_semana'];
        
        return "✅ **Tiques cerrados esta semana (Semana {$data['semana_actual']}):**\n\n" .
               "• Proyecto Evolutivo: **$evo**\n" .
               "• Proyecto Correctivo: **$cor**\n\n" .
               "**Total cerrados: " . ($evo + $cor) . " tiques**";
    }
    
    /**
     * Tiques nuevos
     */
    private function getNewTickets(): string {
        $data = $this->projectData;
        $evo = $data['proyecto_evolutivo']['abiertos_semana'];
        $cor = $data['proyecto_correctivo']['abiertos_semana'];
        
        return "🆕 **Tiques nuevos esta semana:**\n\n" .
               "• Proyecto Evolutivo: **$evo**\n" .
               "• Proyecto Correctivo: **$cor**\n\n" .
               "**Total nuevos: " . ($evo + $cor) . " tiques**";
    }
    
    /**
     * Tiques en progreso
     */
    private function getInProgressTickets(): string {
        $data = $this->projectData;
        $evo = $data['proyecto_evolutivo']['en_progreso'];
        $cor = $data['proyecto_correctivo']['en_progreso'];
        
        return "🔄 **Tiques en progreso:**\n\n" .
               "• Proyecto Evolutivo: **$evo**\n" .
               "• Proyecto Correctivo: **$cor**\n\n" .
               "Estos tiques están siendo trabajados activamente por los agentes.";
    }
    
    /**
     * Tiques en espera
     */
    private function getWaitingTickets(): string {
        $data = $this->projectData;
        $evo = $data['proyecto_evolutivo']['en_espera'];
        $cor = $data['proyecto_correctivo']['en_espera'];
        
        return "⏸️ **Tiques en espera:**\n\n" .
               "• Proyecto Evolutivo: **$evo**\n" .
               "• Proyecto Correctivo: **$cor**\n\n" .
               "Estos tiques están bloqueados o esperando información adicional.";
    }
    
    /**
     * Tendencia / Evolución
     */
    private function getTrend(): string {
        $historico = $this->projectData['historico'];
        
        if (count($historico) < 2) {
            return "📈 No hay suficientes datos históricos para mostrar tendencias. Se necesitan al menos 2 semanas de informes.";
        }
        
        $response = "📈 **Evolución de las últimas semanas:**\n\n";
        $response .= "| Semana | Pendientes Evo | Pendientes Cor | Cerrados Evo | Cerrados Cor |\n";
        $response .= "|--------|----------------|----------------|--------------|---------------|\n";
        
        foreach ($historico as $h) {
            $response .= "| S{$h['semana']} | {$h['evo_pendientes']} | {$h['cor_pendientes']} | {$h['evo_cerrados']} | {$h['cor_cerrados']} |\n";
        }
        
        // Calcular tendencia
        $first = $historico[0];
        $last = end($historico);
        $evoDiff = $last['evo_pendientes'] - $first['evo_pendientes'];
        $corDiff = $last['cor_pendientes'] - $first['cor_pendientes'];
        
        $response .= "\n**Tendencia:**\n";
        $response .= "• Evolutivo: " . ($evoDiff <= 0 ? "📉 Mejorando ($evoDiff)" : "📈 Aumentando (+$evoDiff)") . "\n";
        $response .= "• Correctivo: " . ($corDiff <= 0 ? "📉 Mejorando ($corDiff)" : "📈 Aumentando (+$corDiff)");
        
        return $response;
    }
    
    /**
     * Estado proyecto evolutivo
     */
    private function getEvolutivoStatus(): string {
        $data = $this->projectData['proyecto_evolutivo'];
        $tiques = $this->projectData['tiques_evolutivo'];
        
        $response = "🔧 **Proyecto Evolutivo - Detalle:**\n\n";
        $response .= "• Pendientes: **{$data['pendientes']}** " . $this->formatVariation($data['pendientes_variacion']) . "\n";
        $response .= "• Pendientes de cierre: **{$data['pendientes_cierre']}**\n";
        $response .= "• En progreso: **{$data['en_progreso']}**\n";
        $response .= "• En espera: **{$data['en_espera']}**\n";
        $response .= "• Abiertos esta semana: **{$data['abiertos_semana']}**\n";
        $response .= "• Cerrados esta semana: **{$data['cerrados_semana']}**\n\n";
        
        // Contar por tipo
        $tipos = [];
        foreach ($tiques as $t) {
            $tipo = $t['tipo'] ?: 'Sin clasificar';
            $tipos[$tipo] = ($tipos[$tipo] ?? 0) + 1;
        }
        
        if (!empty($tipos)) {
            $response .= "**Por tipo:**\n";
            foreach ($tipos as $tipo => $count) {
                $response .= "• $tipo: $count\n";
            }
        }
        
        return $response;
    }
    
    /**
     * Estado proyecto correctivo
     */
    private function getCorrectivoStatus(): string {
        $data = $this->projectData['proyecto_correctivo'];
        $tiques = $this->projectData['tiques_correctivo'];
        
        $response = "🐛 **Proyecto Correctivo - Detalle:**\n\n";
        $response .= "• Pendientes: **{$data['pendientes']}** " . $this->formatVariation($data['pendientes_variacion']) . "\n";
        $response .= "• En progreso: **{$data['en_progreso']}**\n";
        $response .= "• En espera: **{$data['en_espera']}**\n";
        $response .= "• Abiertos esta semana: **{$data['abiertos_semana']}**\n";
        $response .= "• Cerrados esta semana: **{$data['cerrados_semana']}**\n\n";
        
        // Contar por prioridad
        $prioridades = [];
        foreach ($tiques as $t) {
            $prio = $t['prioridad'] ?: 'P3';
            $prioridades[$prio] = ($prioridades[$prio] ?? 0) + 1;
        }
        
        if (!empty($prioridades)) {
            $response .= "**Por prioridad:**\n";
            ksort($prioridades);
            foreach ($prioridades as $prio => $count) {
                $response .= "• $prio: $count\n";
            }
        }
        
        return $response;
    }
    
    /**
     * Estado de épicas
     */
    private function getEpicasStatus(): string {
        $tiques = $this->projectData['tiques_evolutivo'];
        
        $epicas = [];
        foreach ($tiques as $t) {
            if (!empty($t['epica'])) {
                $epicas[$t['epica']][] = $t;
            }
        }
        
        if (empty($epicas)) {
            return "📦 No hay tiques asociados a épicas en el último informe.";
        }
        
        $response = "📦 **Estado de Épicas:**\n\n";
        
        foreach ($epicas as $nombre => $tickets) {
            $response .= "**$nombre:**\n";
            $estados = [];
            foreach ($tickets as $t) {
                $estados[$t['estado']] = ($estados[$t['estado']] ?? 0) + 1;
            }
            
            $total = count($tickets);
            $response .= "• Total: $total tiques\n";
            foreach ($estados as $estado => $count) {
                $response .= "  - $estado: $count\n";
            }
            $response .= "\n";
        }
        
        return $response;
    }
    
    /**
     * Tiques prioritarios
     */
    private function getPriorityTickets(): string {
        $tiques = $this->projectData['tiques_correctivo'];
        
        $urgentes = array_filter($tiques, fn($t) => in_array($t['prioridad'], ['P1', 'Mayor']));
        
        if (empty($urgentes)) {
            return "✅ No hay tiques con prioridad crítica (P1/Mayor) pendientes.";
        }
        
        $response = "🚨 **Tiques prioritarios (P1/Mayor):**\n\n";
        
        foreach ($urgentes as $t) {
            $estado = $t['estado'] ?: 'Sin estado';
            $response .= "• **{$t['codigo']}** ({$t['prioridad']}) - $estado\n";
            $response .= "  {$t['descripcion']}\n\n";
        }
        
        return $response;
    }
    
    /**
     * Busca un tique específico
     */
    private function searchSpecificTicket(string $codigo): string {
        $results = $this->reports->searchTickets($codigo);
        
        if (empty($results)) {
            return "🔍 No se encontró el tique **$codigo** en los informes disponibles.";
        }
        
        $t = $results[0];
        $response = "🔍 **Tique $codigo encontrado:**\n\n";
        $response .= "• **Descripción:** {$t['descripcion']}\n";
        $response .= "• **Estado:** " . ($t['estado'] ?: 'No especificado') . "\n";
        $response .= "• **Prioridad:** " . ($t['prioridad'] ?: 'No especificada') . "\n";
        
        if (!empty($t['tipo'])) {
            $response .= "• **Tipo:** {$t['tipo']}\n";
        }
        
        if (!empty($t['fecha_creacion'])) {
            $response .= "• **Creado:** {$t['fecha_creacion']}\n";
        }
        
        if (!empty($t['resolucion'])) {
            $response .= "• **Resolución:** {$t['resolucion']}\n";
        }
        
        $response .= "\n_Datos del informe Semana {$t['semana']} de {$t['anio']}_";
        
        return $response;
    }
    
    /**
     * Información del informe
     */
    private function getReportInfo(): string {
        $data = $this->projectData;
        
        return "📅 **Información del último informe:**\n\n" .
               "• **Semana:** {$data['semana_actual']} de {$data['anio']}\n" .
               "• **Fecha del informe:** {$data['fecha_informe']}\n\n" .
               "El informe contiene datos de los proyectos Evolutivo y Correctivo.";
    }
    
    /**
     * Estadísticas generales
     */
    private function getStatistics(): string {
        $stats = $this->projectData['stats'];
        
        return "📊 **Estadísticas generales:**\n\n" .
               "• Total de informes cargados: **{$stats['total_informes']}**\n" .
               "• Tiques evolutivo únicos: **{$stats['total_tiques_evolutivo']}**\n" .
               "• Tiques correctivo únicos: **{$stats['total_tiques_correctivo']}**\n" .
               "• Promedio cerrados/semana (evolutivo): **{$stats['promedio_cerrados_evo']}**\n" .
               "• Promedio cerrados/semana (correctivo): **{$stats['promedio_cerrados_cor']}**\n\n" .
               "📆 Rango de datos: {$stats['primera_fecha']} a {$stats['ultima_fecha']}";
    }
    
    /**
     * Ayuda
     */
    private function getHelp(): string {
        return "💡 **Puedo ayudarte con estas consultas:**\n\n" .
               "• **Estado general** - Resumen del proyecto\n" .
               "• **Tiques pendientes** - Cuántos quedan por resolver\n" .
               "• **Tiques cerrados** - Resueltos esta semana\n" .
               "• **Tiques en progreso** - En desarrollo\n" .
               "• **Tiques en espera** - Bloqueados\n" .
               "• **Proyecto evolutivo** - Detalle de mejoras\n" .
               "• **Proyecto correctivo** - Detalle de incidencias\n" .
               "• **Épicas** - Estado de las épicas\n" .
               "• **Prioridad** - Tiques urgentes\n" .
               "• **Tendencia/evolución** - Histórico\n" .
               "• **RAC-XXXX o GRCAU-XXXX** - Buscar tique específico\n" .
               "• **Estadísticas** - Métricas generales\n\n" .
               "También puedes preguntar de forma natural, por ejemplo:\n" .
               "_\"¿Cuántos tiques se cerraron esta semana?\"_\n" .
               "_\"¿Cómo va el proyecto correctivo?\"_";
    }
    
    /**
     * Respuesta por defecto
     */
    private function getDefaultResponse(): string {
        return "🤔 No he entendido tu consulta. Prueba a preguntar sobre:\n\n" .
               "• Estado general del proyecto\n" .
               "• Tiques pendientes/cerrados/en progreso\n" .
               "• Proyecto evolutivo o correctivo\n" .
               "• Un tique específico (RAC-XXXX o GRCAU-XXXX)\n\n" .
               "Escribe **ayuda** para ver todas las opciones.";
    }
    
    /**
     * Formatea variación con emoji
     */
    private function formatVariation(?int $var): string {
        if ($var === null) {
            return "➡️ (-)";
        }
        if ($var < 0) {
            return "📉 ($var)";
        } elseif ($var > 0) {
            return "📈 (+$var)";
        }
        return "➡️ (0)";
    }
    
    /**
     * Guarda consulta en historial
     */
    private function saveToHistory(int $userId, string $query, string $response): void {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO chat_historial (usuario_id, mensaje, respuesta)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$userId, $query, $response]);
        } catch (Exception $e) {
            error_log("Error al guardar historial de chat: " . $e->getMessage());
        }
    }
    
    /**
     * Obtiene historial de chat del usuario
     */
    public function getHistory(int $userId, int $limit = 20): array {
        $stmt = $this->db->prepare("
            SELECT mensaje, respuesta, fecha
            FROM chat_historial
            WHERE usuario_id = ?
            ORDER BY fecha DESC
            LIMIT ?
        ");
        $stmt->execute([$userId, $limit]);
        
        return array_reverse($stmt->fetchAll());
    }
}
