<?php
// includes/recomendacion_engine.php

/**
 * Sistema de Recomendación Inteligente para Coffee Experience
 * Algoritmo: Filtrado colaborativo híbrido + Content-based
 */

class RecommendationEngine {
    private $db;
    private $userId;
    
    // Pesos para el algoritmo de scoring
    private const PESOS = [
        'sabor_match' => 0.30,
        'intensidad_match' => 0.25,
        'metodo_match' => 0.15,
        'acidez_preferencia' => 0.15,
        'popularidad' => 0.10,
        'diversidad' => 0.05
    ];
    
    // Mapeo de sabores a perfiles
    private const SABORES_PERFIL = [
        'chocolate' => ['cacao', 'chocolate', 'avellana', 'nuez', 'caramelo'],
        'frutal' => ['maracuyá', 'frutos rojos', 'mora', 'higo', 'durazno', 'naranja', 'mandarina', 'lima'],
        'floral' => ['jazmín', 'flores', 'azahar', 'bergamota', 'acacia'],
        'especias' => ['canela', 'nuez moscada', 'vainilla', 'especias'],
        'citrico' => ['limón', 'naranja', 'mandarina', 'lima', 'bergamota'],
        'avellana' => ['avellana', 'nuez', 'almendra', 'cacao']
    ];
    
    public function __construct($userId = null) {
        $this->db = getDB();
        $this->userId = $userId;
    }
    
    /**
     * Obtiene recomendaciones basadas en preferencias del usuario
     */
    public function getRecommendations(array $preferencias, int $limit = 3): array {
        // 1. Obtener todos los cafés activos
        $cafes = $this->getAllActiveCafes();
        
        // 2. Calcular score para cada café
        $scoredCafes = [];
        foreach ($cafes as $cafe) {
            $score = $this->calculateScore($cafe, $preferencias);
            $scoredCafes[] = array_merge($cafe, [
                'score' => $score,
                'match_details' => $this->getMatchDetails($cafe, $preferencias)
            ]);
        }
        
        // 3. Ordenar por score descendente
        usort($scoredCafes, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });
        
        // 4. Aplicar diversidad (no recomendar cafés muy similares)
        $diversified = $this->applyDiversity($scoredCafes, $limit);
        
        // 5. Guardar en historial para analytics
        if ($this->userId) {
            $this->saveRecommendationHistory($preferencias, $diversified);
        }
        
        return $diversified;
    }
    
    /**
     * Calcula el score de matching entre un café y preferencias
     */
    private function calculateScore(array $cafe, array $prefs): float {
        $score = 0;
        $perfil = json_decode($cafe['perfil_sensorial'], true);
        
        // 1. Matching de sabores (30%)
        $saborScore = $this->calculateSaborMatch($perfil, $prefs['sabores'] ?? []);
        $score += $saborScore * self::PESOS['sabor_match'];
        
        // 2. Matching de intensidad (25%)
        $intensidadScore = $this->calculateIntensidadMatch(
            $perfil['intensidad'] ?? 5, 
            $prefs['intensidad'] ?? 'media'
        );
        $score += $intensidadScore * self::PESOS['intensidad_match'];
        
        // 3. Matching de método de preparación (15%)
        $metodoScore = $this->calculateMetodoMatch($cafe, $prefs['metodo'] ?? 'espreso');
        $score += $metodoScore * self::PESOS['metodo_match'];
        
        // 4. Preferencia de acidez (15%)
        $acidezScore = $this->calculateAcidezMatch(
            $perfil['acidez'] ?? 5,
            $prefs['acidez_preferida'] ?? 'media'
        );
        $score += $acidezScore * self::PESOS['acidez_preferencia'];
        
        // 5. Popularidad basada en valoraciones (10%)
        $popularidadScore = $this->getPopularidadScore($cafe['id']);
        $score += $popularidadScore * self::PESOS['popularidad'];
        
        return min($score, 1.0); // Max 1.0
    }
    
    /**
     * Calcula matching de sabores basado en notas de cata
     */
    private function calculateSaborMatch(array $perfil, array $saboresPreferidos): float {
        if (empty($saboresPreferidos)) return 0.5;
        
        $notasCata = strtolower($perfil['notas'] ?? '');
        $matches = 0;
        $totalKeywords = 0;
        
        foreach ($saboresPreferidos as $sabor) {
            $keywords = self::SABORES_PERFIL[$sabor] ?? [$sabor];
            foreach ($keywords as $keyword) {
                $totalKeywords++;
                if (strpos($notasCata, $keyword) !== false) {
                    $matches++;
                }
            }
        }
        
        return $totalKeywords > 0 ? min($matches / ($totalKeywords * 0.3), 1.0) : 0.5;
    }
    
    /**
     * Calcula matching de intensidad
     */
    private function calculateIntensidadMatch(int $cafeIntensidad, string $prefIntensidad): float {
        $map = ['suave' => 3, 'media' => 6, 'fuerte' => 8, 'muy_fuerte' => 10];
        $prefValor = $map[$prefIntensidad] ?? 6;
        
        $diff = abs($cafeIntensidad - $prefValor);
        return max(0, 1 - ($diff / 10));
    }
    
    /**
     * Calcula matching de método de preparación
     */
    private function calculateMetodoMatch(array $cafe, string $metodoPref): float {
        // Métodos recomendados según perfil del café
        $recomendaciones = [
            'espreso' => ['intensidad' => 7, 'cuerpo' => 7],
            'v60' => ['acidez' => 7, 'aroma' => 7],
            'prensa' => ['cuerpo' => 8, 'intensidad' => 6],
            'chemex' => ['acidez' => 8, 'aroma' => 8],
            'aeropress' => ['intensidad' => 6, 'cuerpo' => 6],
            'cold_brew' => ['intensidad' => 8, 'dulzor' => 7]
        ];
        
        $perfil = json_decode($cafe['perfil_sensorial'], true);
        $pref = $recomendaciones[$metodoPref] ?? $recomendaciones['espreso'];
        
        $score = 0;
        $count = 0;
        
        foreach ($pref as $key => $valorIdeal) {
            if (isset($perfil[$key])) {
                $diff = abs($perfil[$key] - $valorIdeal);
                $score += 1 - ($diff / 10);
                $count++;
            }
        }
        
        return $count > 0 ? $score / $count : 0.5;
    }
    
    /**
     * Calcula matching de acidez preferida
     */
    private function calculateAcidezMatch(int $cafeAcidez, string $prefAcidez): float {
        $map = ['baja' => 3, 'media' => 6, 'alta' => 9];
        $prefValor = $map[$prefAcidez] ?? 6;
        
        $diff = abs($cafeAcidez - $prefValor);
        return max(0, 1 - ($diff / 10));
    }
    
    /**
     * Obtiene score de popularidad basado en valoraciones
     */
    private function getPopularidadScore(int $cafeId): float {
        try {
            $stmt = $this->db->prepare("
                SELECT AVG(puntaje) as avg_rating, COUNT(*) as total
                FROM valoraciones WHERE cafe_id = ?
            ");
            $stmt->execute([$cafeId]);
            $result = $stmt->fetch();
            
            if ($result['total'] == 0) return 0.5; // Neutro si no hay datos
            
            // Normalizar a 0-1 (asumiendo puntaje 1-5)
            $normalized = ($result['avg_rating'] - 1) / 4;
            
            // Bonus por cantidad de valoraciones (hasta 20)
            $volumeBonus = min($result['total'] / 20, 1) * 0.2;
            
            return min($normalized + $volumeBonus, 1.0);
        } catch (Exception $e) {
            return 0.5;
        }
    }
    
    /**
     * Aplica diversidad para no recomendar cafés muy similares
     */
    private function applyDiversity(array $cafes, int $limit): array {
        $selected = [];
        $usedVarieties = [];
        $usedProcess = [];
        
        foreach ($cafes as $cafe) {
            if (count($selected) >= $limit) break;
            
            $variedad = $cafe['variedad'];
            $proceso = $cafe['proceso'];
            
            // Penalizar repetición de variedad y proceso
            $varietyPenalty = in_array($variedad, $usedVarieties) ? 0.15 : 0;
            $processPenalty = in_array($proceso, $usedProcess) ? 0.10 : 0;
            
            $cafe['score'] = max(0, $cafe['score'] - $varietyPenalty - $processPenalty);
            
            if ($cafe['score'] > 0.3) { // Mínimo threshold
                $selected[] = $cafe;
                $usedVarieties[] = $variedad;
                $usedProcess[] = $proceso;
            }
        }
        
        return $selected;
    }
    
    /**
     * Obtiene todos los cafés activos con info de finca
     */
    private function getAllActiveCafes(): array {
        $stmt = $this->db->query("
            SELECT c.*, f.nombre as finca_nombre, f.municipio, f.altitud as finca_altitud
            FROM cafes c
            JOIN fincas f ON c.finca_id = f.id
            WHERE c.activo = 1 AND c.stock > 0
            ORDER BY c.created_at DESC
        ");
        return $stmt->fetchAll();
    }
    
    /**
     * Genera explicación del porqué se recomienda
     */
    private function getMatchDetails(array $cafe, array $prefs): array {
        $details = [];
        $perfil = json_decode($cafe['perfil_sensorial'], true);
        
        // Razón principal
        if (!empty($prefs['sabores'])) {
            $matches = [];
            foreach ($prefs['sabores'] as $sabor) {
                $keywords = self::SABORES_PERFIL[$sabor] ?? [$sabor];
                foreach ($keywords as $kw) {
                    if (stripos($cafe['notas_cata'], $kw) !== false) {
                        $matches[] = $sabor;
                        break;
                    }
                }
            }
            if (!empty($matches)) {
                $details['razon_principal'] = 'Notas de ' . implode(', ', $matches) . ' que disfrutas';
            }
        }
        
        // Características destacadas
        $caracteristicas = [];
        if (($perfil['acidez'] ?? 0) >= 8) $caracteristicas[] = 'Acidez brillante';
        if (($perfil['dulzor'] ?? 0) >= 8) $caracteristicas[] = 'Dulzor excepcional';
        if (($perfil['cuerpo'] ?? 0) >= 8) $caracteristicas[] = 'Cuerpo cremoso';
        if (($perfil['aroma'] ?? 0) >= 9) $caracteristicas[] = 'Aroma intensamente floral';
        
        $details['caracteristicas'] = $caracteristicas;
        $details['proceso_destacado'] = $cafe['proceso'];
        $details['altura_ideal'] = $cafe['altitud'] >= 1800 ? 'Altura premium (>1800m)' : 'Altura estándar';
        
        return $details;
    }
    
    /**
     * Guarda historial de recomendaciones para mejorar el algoritmo
     */
    private function saveRecommendationHistory(array $prefs, array $resultados): void {
        $cafeIds = array_column($resultados, 'id');
        
        $stmt = $this->db->prepare("
            INSERT INTO recomendaciones_historial 
            (usuario_id, preferencias_input, cafes_recomendados) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([
            $this->userId,
            json_encode($prefs),
            json_encode($cafeIds)
        ]);
    }
    
    /**
     * Obtiene recomendación para "Café del Día" (sin preferencias)
     */
    public function getCafeDelDia(): ?array {
        // Café con mejor rating y disponibilidad
        $stmt = $this->db->query("
            SELECT c.*, f.nombre as finca_nombre, f.municipio,
                   AVG(v.puntaje) as rating_avg, COUNT(v.id) as num_valoraciones
            FROM cafes c
            JOIN fincas f ON c.finca_id = f.id
            LEFT JOIN valoraciones v ON v.cafe_id = c.id
            WHERE c.activo = 1 AND c.stock > 0
            GROUP BY c.id
            HAVING rating_avg >= 4 OR num_valoraciones = 0
            ORDER BY rating_avg DESC, c.stock DESC
            LIMIT 1
        ");
        return $stmt->fetch() ?: null;
    }
}
?>