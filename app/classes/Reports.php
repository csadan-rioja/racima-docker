<?php
/**
 * Clase Reports
 * Genera reportes, estadísticas y datos para gráficos
 */

require_once __DIR__ . '/../config/database.php';

class Reports {
    private PDO $db;
    
    public function __construct() {
        $this->db = getDBConnection();
    }
    
    /**
     * Obtiene el último informe
     */
    public function getLatestReport(): ?array {
        $stmt = $this->db->query("
            SELECT i.*, 
                   ke.tiques_pendientes as evo_pendientes,
                   ke.tiques_pendientes_var as evo_pendientes_var,
                   ke.tiques_abiertos_semana as evo_abiertos,
                   ke.tiques_abiertos_semana_var as evo_abiertos_var,
                   ke.tiques_cerrados_semana as evo_cerrados,
                   ke.tiques_cerrados_semana_var as evo_cerrados_var,
                   ke.tiques_pte_cierre as evo_pte_cierre,
                   ke.tiques_espera as evo_espera,
                   ke.tiques_progreso as evo_progreso,
                   kc.tiques_pendientes as cor_pendientes,
                   kc.tiques_pendientes_var as cor_pendientes_var,
                   kc.tiques_abiertos_semana as cor_abiertos,
                   kc.tiques_abiertos_semana_var as cor_abiertos_var,
                   kc.tiques_cerrados_semana as cor_cerrados,
                   kc.tiques_cerrados_semana_var as cor_cerrados_var,
                   kc.tiques_espera as cor_espera,
                   kc.tiques_progreso as cor_progreso
            FROM informes i
            LEFT JOIN kpis_evolutivo ke ON i.id = ke.informe_id
            LEFT JOIN kpis_correctivo kc ON i.id = kc.informe_id
            ORDER BY i.anio DESC, i.semana DESC
            LIMIT 1
        ");
        
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Obtiene informe por ID
     */
    public function getReportById(int $id): ?array {
        $stmt = $this->db->prepare("
            SELECT i.*, 
                   ke.*, kc.*,
                   u.nombre as subido_por_nombre
            FROM informes i
            LEFT JOIN kpis_evolutivo ke ON i.id = ke.informe_id
            LEFT JOIN kpis_correctivo kc ON i.id = kc.informe_id
            LEFT JOIN usuarios u ON i.subido_por = u.id
            WHERE i.id = ?
        ");
        $stmt->execute([$id]);
        
        return $stmt->fetch() ?: null;
    }
    
    /**
     * Obtiene lista de todos los informes
     */
    public function getAllReports(): array {
        $stmt = $this->db->query("
            SELECT i.id, i.semana, i.anio, i.fecha_inicio, i.fecha_fin, 
                   i.fecha_informe, i.fecha_subida,
                   ke.tiques_pendientes as evo_pendientes,
                   ke.tiques_cerrados_semana as evo_cerrados,
                   kc.tiques_pendientes as cor_pendientes,
                   kc.tiques_cerrados_semana as cor_cerrados,
                   u.nombre as subido_por
            FROM informes i
            LEFT JOIN kpis_evolutivo ke ON i.id = ke.informe_id
            LEFT JOIN kpis_correctivo kc ON i.id = kc.informe_id
            LEFT JOIN usuarios u ON i.subido_por = u.id
            ORDER BY i.anio DESC, i.semana DESC
        ");
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obtiene datos históricos de KPIs para gráficos
     */
    public function getHistoricalKPIs(int $limit = 12): array {
        $stmt = $this->db->prepare("
            SELECT i.semana, i.anio, 
                   CONCAT('S', i.semana) as label,
                   ke.tiques_pendientes as evo_pendientes,
                   ke.tiques_abiertos_semana as evo_abiertos,
                   ke.tiques_cerrados_semana as evo_cerrados,
                   ke.tiques_espera as evo_espera,
                   ke.tiques_progreso as evo_progreso,
                   kc.tiques_pendientes as cor_pendientes,
                   kc.tiques_abiertos_semana as cor_abiertos,
                   kc.tiques_cerrados_semana as cor_cerrados,
                   kc.tiques_espera as cor_espera,
                   kc.tiques_progreso as cor_progreso
            FROM informes i
            LEFT JOIN kpis_evolutivo ke ON i.id = ke.informe_id
            LEFT JOIN kpis_correctivo kc ON i.id = kc.informe_id
            ORDER BY i.anio ASC, i.semana ASC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Compara dos informes
     */
    public function compareReports(int $id1, int $id2): array {
        $report1 = $this->getReportById($id1);
        $report2 = $this->getReportById($id2);
        
        if (!$report1 || !$report2) {
            return ['error' => 'Informes no encontrados'];
        }
        
        return [
            'informe1' => $report1,
            'informe2' => $report2,
            'diferencias' => $this->calculateDifferences($report1, $report2)
        ];
    }
    
    /**
     * Calcula diferencias entre dos informes
     */
    private function calculateDifferences(array $r1, array $r2): array {
        $metrics = [
            'evo_pendientes', 'evo_abiertos', 'evo_cerrados',
            'cor_pendientes', 'cor_abiertos', 'cor_cerrados'
        ];
        
        $diff = [];
        foreach ($metrics as $metric) {
            $val1 = $r1[$metric] ?? 0;
            $val2 = $r2[$metric] ?? 0;
            $diff[$metric] = [
                'valor1' => $val1,
                'valor2' => $val2,
                'diferencia' => $val2 - $val1,
                'porcentaje' => $val1 > 0 ? round((($val2 - $val1) / $val1) * 100, 2) : 0
            ];
        }
        
        return $diff;
    }
    
    /**
     * Obtiene tiques de un informe
     */
    public function getTicketsByReport(int $informeId, string $proyecto = 'evolutivo'): array {
        $table = $proyecto === 'evolutivo' ? 'tiques_evolutivo' : 
                ($proyecto === 'correctivo' ? 'tiques_correctivo' : 'tiques_coordinacion');
        
        $stmt = $this->db->prepare("SELECT * FROM $table WHERE informe_id = ? ORDER BY codigo");
        $stmt->execute([$informeId]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obtiene resumen de tiques por estado
     */
    public function getTicketsByStatus(int $informeId, string $proyecto = 'evolutivo'): array {
        $table = $proyecto === 'evolutivo' ? 'tiques_evolutivo' : 
                ($proyecto === 'correctivo' ? 'tiques_correctivo' : 'tiques_coordinacion');
        
        $stmt = $this->db->prepare("
            SELECT estado, COUNT(*) as cantidad 
            FROM $table 
            WHERE informe_id = ? 
            GROUP BY estado
            ORDER BY cantidad DESC
        ");
        $stmt->execute([$informeId]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obtiene resumen de tiques por tipo (solo evolutivo)
     */
    public function getTicketsByType(int $informeId): array {
        $stmt = $this->db->prepare("
            SELECT tipo, COUNT(*) as cantidad 
            FROM tiques_evolutivo 
            WHERE informe_id = ? AND tipo != ''
            GROUP BY tipo
            ORDER BY cantidad DESC
        ");
        $stmt->execute([$informeId]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Busca tiques por texto
     */
    public function searchTickets(string $query, ?int $informeId = null): array {
        $results = [];
        $tables = ['tiques_evolutivo', 'tiques_correctivo', 'tiques_coordinacion'];
        
        foreach ($tables as $table) {
            $sql = "SELECT t.*, i.semana, i.anio, '$table' as origen 
                    FROM $table t
                    JOIN informes i ON t.informe_id = i.id
                    WHERE (t.codigo LIKE ? OR t.descripcion LIKE ?)";
            $params = ["%$query%", "%$query%"];
            
            if ($informeId) {
                $sql .= " AND t.informe_id = ?";
                $params[] = $informeId;
            }
            
            $sql .= " ORDER BY i.anio DESC, i.semana DESC LIMIT 50";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            $results = array_merge($results, $stmt->fetchAll());
        }
        
        return $results;
    }
    
    /**
     * Obtiene estadísticas generales
     */
    public function getGeneralStats(): array {
        $stats = [];
        
        // Total de informes
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM informes");
        $stats['total_informes'] = $stmt->fetch()['total'];
        
        // Total de tiques únicos evolutivo
        $stmt = $this->db->query("
            SELECT COUNT(DISTINCT codigo) as total FROM tiques_evolutivo
        ");
        $stats['total_tiques_evolutivo'] = $stmt->fetch()['total'];
        
        // Total de tiques únicos correctivo
        $stmt = $this->db->query("
            SELECT COUNT(DISTINCT codigo) as total FROM tiques_correctivo
        ");
        $stats['total_tiques_correctivo'] = $stmt->fetch()['total'];
        
        // Promedio de tiques cerrados por semana
        $stmt = $this->db->query("
            SELECT AVG(tiques_cerrados_semana) as promedio FROM kpis_evolutivo
        ");
        $stats['promedio_cerrados_evo'] = round($stmt->fetch()['promedio'] ?? 0, 1);
        
        $stmt = $this->db->query("
            SELECT AVG(tiques_cerrados_semana) as promedio FROM kpis_correctivo
        ");
        $stats['promedio_cerrados_cor'] = round($stmt->fetch()['promedio'] ?? 0, 1);
        
        // Rango de fechas
        $stmt = $this->db->query("
            SELECT MIN(fecha_inicio) as primera, MAX(fecha_fin) as ultima FROM informes
        ");
        $dates = $stmt->fetch();
        $stats['primera_fecha'] = $dates['primera'];
        $stats['ultima_fecha'] = $dates['ultima'];
        
        return $stats;
    }
    
    /**
     * Obtiene datos para el dashboard
     */
    public function getDashboardData(): array {
        $latest = $this->getLatestReport();
        
        if (!$latest) {
            return ['error' => 'No hay informes disponibles'];
        }
        
        return [
            'ultimo_informe' => $latest,
            'historico' => $this->getHistoricalKPIs(8),
            'tiques_estado_evo' => $this->getTicketsByStatus($latest['id'], 'evolutivo'),
            'tiques_estado_cor' => $this->getTicketsByStatus($latest['id'], 'correctivo'),
            'tiques_tipo' => $this->getTicketsByType($latest['id']),
            'stats' => $this->getGeneralStats()
        ];
    }
    
    /**
     * Obtiene datos para responder preguntas del chat
     */
    public function getDataForChat(): array {
        $latest = $this->getLatestReport();
        
        if (!$latest) {
            return ['mensaje' => 'No hay datos disponibles'];
        }
        
        $data = [
            'semana_actual' => $latest['semana'],
            'anio' => $latest['anio'],
            'fecha_informe' => $latest['fecha_informe'],
            'proyecto_evolutivo' => [
                'pendientes' => $latest['evo_pendientes'],
                'pendientes_variacion' => $latest['evo_pendientes_var'],
                'abiertos_semana' => $latest['evo_abiertos'],
                'cerrados_semana' => $latest['evo_cerrados'],
                'en_espera' => $latest['evo_espera'],
                'en_progreso' => $latest['evo_progreso'],
                'pendientes_cierre' => $latest['evo_pte_cierre'],
            ],
            'proyecto_correctivo' => [
                'pendientes' => $latest['cor_pendientes'],
                'pendientes_variacion' => $latest['cor_pendientes_var'],
                'abiertos_semana' => $latest['cor_abiertos'],
                'cerrados_semana' => $latest['cor_cerrados'],
                'en_espera' => $latest['cor_espera'],
                'en_progreso' => $latest['cor_progreso'],
            ],
            'tiques_evolutivo' => $this->getTicketsByReport($latest['id'], 'evolutivo'),
            'tiques_correctivo' => $this->getTicketsByReport($latest['id'], 'correctivo'),
            'historico' => $this->getHistoricalKPIs(4),
            'stats' => $this->getGeneralStats()
        ];
        
        return $data;
    }
}
