<?php
/**
 * Clase PDFParser
 * Extrae datos del informe RACIMA en formato PDF
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/ollama.php';
require_once __DIR__ . '/GeminiClient.php';
require_once __DIR__ . '/OllamaClient.php';

class PDFParser {
    private PDO $db;
    private string $pdfPath;
    private array $extractedData = [];
    
    public function __construct(string $pdfPath) {
        $this->db = getDBConnection();
        $this->pdfPath = $pdfPath;
    }
    
    /**
     * Procesa el PDF y extrae todos los datos
     */
    public function parse(): array {
        // Extraer texto del PDF usando pdftotext
        $text = $this->extractText();
        
        if (empty($text)) {
            throw new Exception("No se pudo extraer texto del PDF");
        }
        
        // Extraer información del encabezado
        $this->extractHeader($text);
        
        // Extraer KPIs del proyecto evolutivo
        $this->extractKPIsEvolutivo($text);
        
        // Extraer KPIs del proyecto correctivo
        $this->extractKPIsCorrectivo($text);
        
        // Extraer tiques evolutivo
        $this->extractTiquesEvolutivo($text);
        
        // Extraer tiques correctivo
        $this->extractTiquesCorrectivo($text);
        
        // Extraer tiques coordinación
        $this->extractTiquesCoordinacion($text);
        
        // Extraer resúmenes
        $this->extractResumenes($text);
        
        return $this->extractedData;
    }

    /**
     * Procesa el PDF usando IA para extracción inteligente
     * Prioridad: Ollama (local) > Gemini (cloud) > regex (fallback)
     */
    public function parseWithAI(): array {
        // Extraer texto del PDF primero
        $text = $this->extractText();

        if (empty($text)) {
            throw new Exception("No se pudo extraer texto del PDF");
        }

        // Cargar prompt de extracción
        $promptFile = __DIR__ . '/../prompts/pdf_extraction.txt';
        if (!file_exists($promptFile)) {
            error_log("Archivo de prompt no encontrado, usando método tradicional");
            return $this->parse();
        }
        $systemPrompt = file_get_contents($promptFile);

        // 1. Intentar con Ollama (local) primero
        if (OllamaClient::isAvailable()) {
            try {
                error_log("Intentando extracción con Ollama...");
                $result = $this->extractWithOllama($text, $systemPrompt);
                if ($result !== null) {
                    return $result;
                }
            } catch (Exception $e) {
                error_log("Error con Ollama: " . $e->getMessage());
            }
        }

        // 2. Intentar con Gemini como backup
        if (GeminiClient::isAvailable()) {
            try {
                error_log("Intentando extracción con Gemini...");
                $result = $this->extractWithGemini($text, $systemPrompt);
                if ($result !== null) {
                    return $result;
                }
            } catch (Exception $e) {
                error_log("Error con Gemini: " . $e->getMessage());
            }
        }

        // 3. Fallback al método tradicional regex
        error_log("Usando método tradicional de extracción");
        return $this->parse();
    }

    /**
     * Extrae datos usando Ollama
     */
    private function extractWithOllama(string $text, string $systemPrompt): ?array {
        $ollama = new OllamaClient();
        $maxTokens = defined('OLLAMA_MAX_TOKENS') ? OLLAMA_MAX_TOKENS : 4096;

        $result = $ollama->sendMessage(
            "Extrae los datos del siguiente informe RACIMA y devuelve SOLO un JSON válido:\n\n" . $text,
            $systemPrompt,
            $maxTokens
        );

        if (!$result['success']) {
            throw new Exception("Error de Ollama: " . $result['error']);
        }

        $data = OllamaClient::extractJSON($result['content']);

        if ($data === null) {
            throw new Exception("No se pudo parsear la respuesta JSON de Ollama");
        }

        if (!isset($data['semana']) || !isset($data['anio'])) {
            throw new Exception("Datos incompletos en la respuesta de Ollama");
        }

        $this->extractedData = $this->normalizeAIData($data);

        if (isset($result['usage'])) {
            error_log("Ollama PDF extraction - Tokens: " . json_encode($result['usage']));
        }

        return $this->extractedData;
    }

    /**
     * Extrae datos usando Gemini
     */
    private function extractWithGemini(string $text, string $systemPrompt): ?array {
        $gemini = new GeminiClient();
        $model = defined('GEMINI_MODEL_PDF') ? GEMINI_MODEL_PDF : 'gemini-2.0-flash';
        $maxTokens = defined('GEMINI_MAX_TOKENS_PDF') ? GEMINI_MAX_TOKENS_PDF : 4096;

        $result = $gemini->sendMessage(
            "Extrae los datos del siguiente informe:\n\n" . $text,
            $systemPrompt,
            $maxTokens,
            $model
        );

        if (!$result['success']) {
            throw new Exception("Error de Gemini: " . $result['error']);
        }

        $data = GeminiClient::extractJSON($result['content']);

        if ($data === null) {
            throw new Exception("No se pudo parsear la respuesta de Gemini");
        }

        if (!isset($data['semana']) || !isset($data['anio'])) {
            throw new Exception("Datos incompletos en la respuesta");
        }

        $this->extractedData = $this->normalizeAIData($data);

        if (isset($result['usage'])) {
            error_log("Gemini PDF extraction - Tokens: " . json_encode($result['usage']));
        }

        return $this->extractedData;
    }

    /**
     * Normaliza los datos de la IA para compatibilidad con saveToDatabase
     */
    private function normalizeAIData(array $data): array {
        // Asegurar que los tiques tengan el formato correcto
        if (isset($data['tiques_evolutivo'])) {
            foreach ($data['tiques_evolutivo'] as &$tique) {
                $tique['es_nuevo'] = ($tique['es_nuevo'] ?? false) ? 1 : 0;
                $tique['en_sprint'] = ($tique['en_sprint'] ?? false) ? 1 : 0;
                $tique['tipo'] = $tique['tipo'] ?? '';
                $tique['epica'] = $tique['epica'] ?? null;
            }
        }

        if (isset($data['tiques_correctivo'])) {
            foreach ($data['tiques_correctivo'] as &$tique) {
                $tique['es_nuevo'] = ($tique['es_nuevo'] ?? false) ? 1 : 0;
            }
        }

        if (isset($data['tiques_coordinacion'])) {
            foreach ($data['tiques_coordinacion'] as &$tique) {
                $tique['es_nuevo'] = ($tique['es_nuevo'] ?? false) ? 1 : 0;
            }
        }

        return $data;
    }

    /**
     * Extrae texto del PDF usando pdftotext
     */
    private function extractText(): string {
        $outputFile = tempnam(sys_get_temp_dir(), 'pdf_');
        $command = sprintf('pdftotext -layout %s %s 2>&1', 
            escapeshellarg($this->pdfPath), 
            escapeshellarg($outputFile)
        );
        
        exec($command, $output, $returnCode);
        
        if ($returnCode !== 0 || !file_exists($outputFile)) {
            throw new Exception("Error al ejecutar pdftotext: " . implode("\n", $output));
        }
        
        $text = file_get_contents($outputFile);
        unlink($outputFile);
        
        return $text;
    }
    
    /**
     * Extrae información del encabezado (semana, fechas)
     */
    private function extractHeader(string $text): void {
        // Extraer número de semana
        if (preg_match('/Semana\s+(\d+)/i', $text, $matches)) {
            $this->extractedData['semana'] = (int)$matches[1];
        }
        
        // Extraer rango de fechas
        if (preg_match('/del\s*(\d{2}\/\d{2}\/\d{4})\s*al\s*(\d{2}\/\d{2}\/\d{4})/i', $text, $matches)) {
            $this->extractedData['fecha_inicio'] = $this->parseDate($matches[1]);
            $this->extractedData['fecha_fin'] = $this->parseDate($matches[2]);
        }
        
        // Extraer fecha del informe
        if (preg_match('/Fecha\s+del\s*informe[:\s]*(\d{2}\/\d{2}\/\d{4})/i', $text, $matches)) {
            $this->extractedData['fecha_informe'] = $this->parseDate($matches[1]);
        }
        
        // Extraer año del rango de fechas
        if (isset($this->extractedData['fecha_inicio'])) {
            $this->extractedData['anio'] = (int)date('Y', strtotime($this->extractedData['fecha_inicio']));
        }
    }
    
    /**
     * Extrae KPIs del proyecto evolutivo
     */
    private function extractKPIsEvolutivo(string $text): void {
        $kpis = [];

        // Buscar sección de indicadores evolutivo
        if (preg_match('/Indicadores Proyecto Evolutivo.*?(?=Indicadores Proyecto Correctivo|Resumen)/si', $text, $section)) {
            $sectionText = $section[0];

            // Extraer los 7 valores principales que aparecen en orden en el PDF
            // Formato: número seguido de símbolo y variación en líneas separadas
            preg_match_all('/(\d+)\s*\n\s*([▼▲►])\s*(-?\d+)/u', $sectionText, $allMatches, PREG_SET_ORDER);

            // Los valores aparecen en este orden: pendientes, abiertos_semana, cerrados_semana, pte_cierre, espera, progreso, abiertos_proyecto
            $keys = ['tiques_pendientes', 'tiques_abiertos_semana', 'tiques_cerrados_semana',
                     'tiques_pte_cierre', 'tiques_espera', 'tiques_progreso', 'tiques_abiertos_proyecto'];

            foreach ($allMatches as $index => $match) {
                if ($index < count($keys)) {
                    $kpis[$keys[$index]] = (int)$match[1];
                    $var = (int)$match[3];
                    if ($match[2] === '▼') $var = -abs($var);
                    elseif ($match[2] === '►') $var = 0;
                    $kpis[$keys[$index] . '_var'] = $var;
                }
            }
        }

        $this->extractedData['kpis_evolutivo'] = $kpis;
    }
    
    /**
     * Extrae KPIs del proyecto correctivo
     */
    private function extractKPIsCorrectivo(string $text): void {
        $kpis = [];

        // Buscar sección de indicadores correctivo
        if (preg_match('/Indicadores Proyecto Correctivo.*?(?=Indicadores Incidencias|Resumen|Página)/si', $text, $section)) {
            $sectionText = $section[0];

            // Extraer los valores con el mismo patrón
            preg_match_all('/(\d+)\s*\n\s*([▼▲►])\s*(-?\d+)/u', $sectionText, $allMatches, PREG_SET_ORDER);

            $keys = ['tiques_pendientes', 'tiques_abiertos_semana', 'tiques_cerrados_semana',
                     'tiques_pte_cierre', 'tiques_espera', 'tiques_progreso', 'tiques_abiertos_proyecto'];

            foreach ($allMatches as $index => $match) {
                if ($index < count($keys)) {
                    $kpis[$keys[$index]] = (int)$match[1];
                    $var = (int)$match[3];
                    if ($match[2] === '▼') $var = -abs($var);
                    elseif ($match[2] === '►') $var = 0;
                    $kpis[$keys[$index] . '_var'] = $var;
                }
            }
        }

        $this->extractedData['kpis_correctivo'] = $kpis;
    }
    
    /**
     * Extrae tiques del proyecto evolutivo
     */
    private function extractTiquesEvolutivo(string $text): void {
        $tiques = [];
        $currentEpica = null;
        
        // Buscar secciones de anexos evolutivo
        $sections = [
            'general' => '/Anexo:\s*tiques\s+Proyecto\s+Evolutivo.*?Vista\s+Coordinación\s*\n(.*?)(?=Resumen|Anexo|Indicadores)/si',
            'adscripcion' => '/Épica\s+Adscripción.*?\n(.*?)(?=Anexo|Resumen)/si',
            'estadistica' => '/Épica\s+Estadística.*?\n(.*?)(?=Anexo|Resumen|Indicadores)/si',
        ];
        
        foreach ($sections as $epica => $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $sectionText = $matches[1];
                $epicaName = $epica === 'general' ? null : ($epica === 'adscripcion' ? 'Adscripción Curso 2026/27' : 'Estadística MEC Curso 2026/27');
                
                // Extraer líneas de tiques (RAC-XXXX)
                $lines = explode("\n", $sectionText);
                $currentTique = null;
                
                foreach ($lines as $line) {
                    // Detectar inicio de tique
                    if (preg_match('/^(RAC-\d+)\s+(.+)$/m', trim($line), $matches)) {
                        if ($currentTique) {
                            $tiques[] = $currentTique;
                        }
                        
                        $descripcion = trim($matches[2]);
                        $esNuevo = strpos($descripcion, '(N)') !== false;
                        $enSprint = strpos($descripcion, '(S)') !== false;
                        $descripcion = preg_replace('/^\(N\)\s*|\(S\)\s*/', '', $descripcion);
                        
                        $currentTique = [
                            'codigo' => $matches[1],
                            'descripcion' => $descripcion,
                            'estado' => '',
                            'prioridad' => 'Media',
                            'tipo' => '',
                            'fecha_creacion' => null,
                            'fecha_cierre' => null,
                            'resolucion' => null,
                            'es_nuevo' => $esNuevo ? 1 : 0,
                            'en_sprint' => $enSprint ? 1 : 0,
                            'epica' => $epicaName
                        ];
                    }
                }
                
                if ($currentTique) {
                    $tiques[] = $currentTique;
                }
            }
        }
        
        // Parsear datos adicionales de cada tique desde la tabla
        $this->extractedData['tiques_evolutivo'] = $this->parseTicketTable($text, 'evolutivo', $tiques);
    }
    
    /**
     * Extrae tiques del proyecto correctivo
     */
    private function extractTiquesCorrectivo(string $text): void {
        $tiques = [];
        
        if (preg_match('/Anexo:\s*tiques\s+Proyecto\s+Correctivo.*?\n(.*?)(?=Resumen|$)/si', $text, $matches)) {
            $sectionText = $matches[1];
            
            // Patrón para GRCAU
            preg_match_all('/^(GRCAU-\d+)\s+(.+)$/m', $sectionText, $allMatches, PREG_SET_ORDER);
            
            foreach ($allMatches as $match) {
                $descripcion = trim($match[2]);
                $esNuevo = strpos($descripcion, '(N)') !== false;
                $descripcion = preg_replace('/^\(N\)\s*/', '', $descripcion);
                
                $tiques[] = [
                    'codigo' => $match[1],
                    'descripcion' => $descripcion,
                    'estado' => '',
                    'prioridad' => 'P3',
                    'fecha_creacion' => null,
                    'fecha_cierre' => null,
                    'resolucion' => null,
                    'es_nuevo' => $esNuevo ? 1 : 0
                ];
            }
        }
        
        $this->extractedData['tiques_correctivo'] = $tiques;
    }
    
    /**
     * Extrae tiques de coordinación
     */
    private function extractTiquesCoordinacion(string $text): void {
        $tiques = [];
        
        if (preg_match('/Incidencias\s+Coordinación.*?\n(.*?)(?=Guía|$)/si', $text, $matches)) {
            $sectionText = $matches[1];
            
            preg_match_all('/^(GRCAU-\d+)\s+(.+)$/m', $sectionText, $allMatches, PREG_SET_ORDER);
            
            foreach ($allMatches as $match) {
                $descripcion = trim($match[2]);
                $esNuevo = strpos($descripcion, '(N)') !== false;
                $descripcion = preg_replace('/^\(N\)\s*/', '', $descripcion);
                
                $tiques[] = [
                    'codigo' => $match[1],
                    'descripcion' => $descripcion,
                    'estado' => '',
                    'prioridad' => 'P3',
                    'fecha_creacion' => null,
                    'fecha_cierre' => null,
                    'resolucion' => null,
                    'es_nuevo' => $esNuevo ? 1 : 0
                ];
            }
        }
        
        $this->extractedData['tiques_coordinacion'] = $tiques;
    }
    
    /**
     * Extrae tablas de resumen
     */
    private function extractResumenes(string $text): void {
        $resumenes = [];
        
        // Resumen evolutivo por estado y tipo
        if (preg_match('/Resumen\s+tiques\s+pendientes\s+por\s+estado.*?Evolutivo.*?\n(.*?)(?=Resumen\s+motivos|$)/si', $text, $matches)) {
            // Procesar tabla de resumen
            $resumenes['evolutivo'] = $this->parseResumenTable($matches[1]);
        }
        
        // Resumen correctivo por estado
        if (preg_match('/Resumen\s+tiques\s+pendientes\s+por\s+estado.*?Correctivo.*?\n(.*?)(?=Resumen\s+motivos|El\s+estado|$)/si', $text, $matches)) {
            $resumenes['correctivo'] = $this->parseResumenTable($matches[1]);
        }
        
        $this->extractedData['resumenes'] = $resumenes;
    }
    
    /**
     * Parsea tabla de tiques
     */
    private function parseTicketTable(string $text, string $proyecto, array $tiques): array {
        // Mejorar extracción buscando datos en el texto completo
        foreach ($tiques as &$tique) {
            $codigo = preg_quote($tique['codigo'], '/');
            
            // Buscar estado
            $estados = ['Cerrada', 'En progreso', 'Por estimar', 'En espera', 'Estimado', 
                       'Por planificar', 'Pte. despliegue PRO', 'En Pruebas', 'En Revisión',
                       'Abierta', 'Cerrado', 'Resuelto'];
            
            foreach ($estados as $estado) {
                if (preg_match("/$codigo.*?" . preg_quote($estado, '/') . "/si", $text)) {
                    $tique['estado'] = $estado;
                    break;
                }
            }
            
            // Buscar prioridad
            if (preg_match("/$codigo.*?(P[123]|Mayor|Media|Menor)/si", $text, $matches)) {
                $tique['prioridad'] = $matches[1];
            }
            
            // Buscar tipo
            $tipos = ['MF-Mejoras funcionales', 'ML-Mantenimiento legal', 'NM-Nuevos módulos', 
                     'NP-Funcionalidades no previstas'];
            foreach ($tipos as $tipo) {
                if (preg_match("/$codigo.*?" . preg_quote($tipo, '/') . "/si", $text)) {
                    $tique['tipo'] = $tipo;
                    break;
                }
            }
            
            // Buscar fechas
            if (preg_match("/$codigo.*?(\d{2}\/\d{2}\/\d{4})/si", $text, $matches)) {
                $tique['fecha_creacion'] = $this->parseDate($matches[1]);
            }
            
            // Buscar resolución
            if (preg_match("/$codigo.*?(Realizado|Cancelado|Duplicado)/si", $text, $matches)) {
                $tique['resolucion'] = $matches[1];
            }
        }
        
        return $tiques;
    }
    
    /**
     * Parsea tabla de resumen
     */
    private function parseResumenTable(string $text): array {
        $resumen = [];
        $lines = explode("\n", $text);
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (preg_match('/^(\w[\w\s\.]+?)\s+(\d+)$/m', $line, $matches)) {
                $resumen[$matches[1]] = (int)$matches[2];
            }
        }
        
        return $resumen;
    }
    
    /**
     * Convierte fecha dd/mm/yyyy a yyyy-mm-dd
     */
    private function parseDate(string $date): string {
        $parts = explode('/', $date);
        if (count($parts) === 3) {
            return sprintf('%s-%s-%s', $parts[2], $parts[1], $parts[0]);
        }
        return $date;
    }
    
    /**
     * Guarda los datos extraídos en la base de datos
     */
    public function saveToDatabase(int $userId, string $originalFilename): int {
        $data = $this->extractedData;
        
        $this->db->beginTransaction();
        
        try {
            // Verificar si ya existe un informe para esta semana
            $stmt = $this->db->prepare("SELECT id FROM informes WHERE semana = ? AND anio = ?");
            $stmt->execute([$data['semana'], $data['anio']]);
            
            if ($stmt->fetch()) {
                // Actualizar: eliminar el anterior
                $stmt = $this->db->prepare("DELETE FROM informes WHERE semana = ? AND anio = ?");
                $stmt->execute([$data['semana'], $data['anio']]);
            }
            
            // Insertar informe
            $stmt = $this->db->prepare("
                INSERT INTO informes (semana, anio, fecha_inicio, fecha_fin, fecha_informe, archivo_original, subido_por)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['semana'],
                $data['anio'],
                $data['fecha_inicio'],
                $data['fecha_fin'],
                $data['fecha_informe'],
                $originalFilename,
                $userId
            ]);
            
            $informeId = $this->db->lastInsertId();
            
            // Insertar KPIs evolutivo
            if (!empty($data['kpis_evolutivo'])) {
                $kpi = $data['kpis_evolutivo'];
                $stmt = $this->db->prepare("
                    INSERT INTO kpis_evolutivo (
                        informe_id, tiques_pendientes, tiques_pendientes_var,
                        tiques_abiertos_semana, tiques_abiertos_semana_var,
                        tiques_cerrados_semana, tiques_cerrados_semana_var,
                        tiques_pte_cierre, tiques_pte_cierre_var,
                        tiques_espera, tiques_espera_var,
                        tiques_progreso, tiques_progreso_var,
                        tiques_abiertos_proyecto, tiques_abiertos_proyecto_var
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $informeId,
                    $kpi['tiques_pendientes'] ?? 0, $kpi['tiques_pendientes_var'] ?? 0,
                    $kpi['tiques_abiertos_semana'] ?? 0, $kpi['tiques_abiertos_semana_var'] ?? 0,
                    $kpi['tiques_cerrados_semana'] ?? 0, $kpi['tiques_cerrados_semana_var'] ?? 0,
                    $kpi['tiques_pte_cierre'] ?? 0, $kpi['tiques_pte_cierre_var'] ?? 0,
                    $kpi['tiques_espera'] ?? 0, $kpi['tiques_espera_var'] ?? 0,
                    $kpi['tiques_progreso'] ?? 0, $kpi['tiques_progreso_var'] ?? 0,
                    $kpi['tiques_abiertos_proyecto'] ?? 0, $kpi['tiques_abiertos_proyecto_var'] ?? 0
                ]);
            }
            
            // Insertar KPIs correctivo
            if (!empty($data['kpis_correctivo'])) {
                $kpi = $data['kpis_correctivo'];
                $stmt = $this->db->prepare("
                    INSERT INTO kpis_correctivo (
                        informe_id, tiques_pendientes, tiques_pendientes_var,
                        tiques_abiertos_semana, tiques_abiertos_semana_var,
                        tiques_cerrados_semana, tiques_cerrados_semana_var,
                        tiques_pte_cierre, tiques_pte_cierre_var,
                        tiques_espera, tiques_espera_var,
                        tiques_progreso, tiques_progreso_var,
                        tiques_abiertos_proyecto, tiques_abiertos_proyecto_var
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $informeId,
                    $kpi['tiques_pendientes'] ?? 0, $kpi['tiques_pendientes_var'] ?? 0,
                    $kpi['tiques_abiertos_semana'] ?? 0, $kpi['tiques_abiertos_semana_var'] ?? 0,
                    $kpi['tiques_cerrados_semana'] ?? 0, $kpi['tiques_cerrados_semana_var'] ?? 0,
                    $kpi['tiques_pte_cierre'] ?? 0, $kpi['tiques_pte_cierre_var'] ?? 0,
                    $kpi['tiques_espera'] ?? 0, $kpi['tiques_espera_var'] ?? 0,
                    $kpi['tiques_progreso'] ?? 0, $kpi['tiques_progreso_var'] ?? 0,
                    $kpi['tiques_abiertos_proyecto'] ?? 0, $kpi['tiques_abiertos_proyecto_var'] ?? 0
                ]);
            }
            
            // Insertar tiques evolutivo
            if (!empty($data['tiques_evolutivo'])) {
                $stmt = $this->db->prepare("
                    INSERT INTO tiques_evolutivo (
                        informe_id, codigo, descripcion, estado, prioridad, tipo,
                        fecha_creacion, fecha_cierre, resolucion, es_nuevo, en_sprint, epica
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                foreach ($data['tiques_evolutivo'] as $tique) {
                    $stmt->execute([
                        $informeId,
                        $tique['codigo'],
                        $tique['descripcion'],
                        $tique['estado'],
                        $tique['prioridad'],
                        $tique['tipo'] ?? '',
                        $tique['fecha_creacion'],
                        $tique['fecha_cierre'],
                        $tique['resolucion'],
                        $tique['es_nuevo'],
                        $tique['en_sprint'],
                        $tique['epica']
                    ]);
                }
            }
            
            // Insertar tiques correctivo
            if (!empty($data['tiques_correctivo'])) {
                $stmt = $this->db->prepare("
                    INSERT INTO tiques_correctivo (
                        informe_id, codigo, descripcion, estado, prioridad,
                        fecha_creacion, fecha_cierre, resolucion, es_nuevo
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                foreach ($data['tiques_correctivo'] as $tique) {
                    $stmt->execute([
                        $informeId,
                        $tique['codigo'],
                        $tique['descripcion'],
                        $tique['estado'],
                        $tique['prioridad'],
                        $tique['fecha_creacion'],
                        $tique['fecha_cierre'],
                        $tique['resolucion'],
                        $tique['es_nuevo']
                    ]);
                }
            }
            
            // Insertar tiques coordinación
            if (!empty($data['tiques_coordinacion'])) {
                $stmt = $this->db->prepare("
                    INSERT INTO tiques_coordinacion (
                        informe_id, codigo, descripcion, estado, prioridad,
                        fecha_creacion, fecha_cierre, resolucion, es_nuevo
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                foreach ($data['tiques_coordinacion'] as $tique) {
                    $stmt->execute([
                        $informeId,
                        $tique['codigo'],
                        $tique['descripcion'],
                        $tique['estado'],
                        $tique['prioridad'],
                        $tique['fecha_creacion'],
                        $tique['fecha_cierre'],
                        $tique['resolucion'],
                        $tique['es_nuevo']
                    ]);
                }
            }
            
            $this->db->commit();
            return $informeId;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
