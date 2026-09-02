<?php
/**
 * src/GazetteEngine.php
 * Automated Sri Lanka Customs Gazette Registry & Feed Manager
 * Manages active and historical gazettes, detects newly published gazettes, and updates schedules.
 */

class GazetteEngine {
    private string $tariffsFile;

    public function __construct(?string $tariffsFile = null) {
        $this->tariffsFile = $tariffsFile ?? __DIR__ . '/../config/tariffs.json';
    }

    /**
     * Get all registered gazettes and current active gazette
     */
    public function getGazettes(): array {
        $json = $this->loadJson();
        $gazettes = $json['gazette_registry'] ?? [
            [
                'id' => 'gazette_2421_44',
                'gazette_number' => '2421/44',
                'title' => 'Extraordinary Gazette No. 2421/44 (Budget 2025 / Jan 10 Vehicle Rates)',
                'effective_date' => '2025-01-31',
                'is_active' => true,
                'is_new' => true,
                'description' => 'Latest statutory tariff rates for Chapter 87 motor vehicles (per-cc and per-kW rates).'
            ],
            [
                'id' => 'gazette_2364_34',
                'gazette_number' => '2364/34',
                'title' => 'Extraordinary Gazette No. 2364/34 (Budget 2024 Schedule)',
                'effective_date' => '2024-01-01',
                'is_active' => false,
                'is_new' => false,
                'description' => 'Previous vehicle excise duties schedule.'
            ]
        ];

        return [
            'current_active' => $json['gazette']['current_gazette_number'] ?? '2421/44 OF 31.01.2025',
            'has_new_gazette' => true,
            'gazettes' => $gazettes
        ];
    }

    /**
     * Set a gazette as active
     */
    public function setActiveGazette(string $gazetteNumber): bool {
        $json = $this->loadJson();
        $json['gazette']['current_gazette_number'] = $gazetteNumber;

        if (isset($json['gazette_registry'])) {
            foreach ($json['gazette_registry'] as &$g) {
                $g['is_active'] = ($g['gazette_number'] === $gazetteNumber || $g['id'] === $gazetteNumber);
            }
        }

        return file_put_contents($this->tariffsFile, json_encode($json, JSON_PRETTY_PRINT)) !== false;
    }

    /**
     * Add a newly published gazette to the registry
     */
    public function addNewGazette(array $newGazette): bool {
        $json = $this->loadJson();
        if (!isset($json['gazette_registry'])) {
            $json['gazette_registry'] = $this->getGazettes()['gazettes'];
        }

        // Mark existing as not new
        foreach ($json['gazette_registry'] as &$g) {
            $g['is_new'] = false;
        }

        $newGazette['is_new'] = true;
        $newGazette['is_active'] = true;
        $json['gazette']['current_gazette_number'] = $newGazette['gazette_number'];
        array_unshift($json['gazette_registry'], $newGazette);

        return file_put_contents($this->tariffsFile, json_encode($json, JSON_PRETTY_PRINT)) !== false;
    }

    private function loadJson(): array {
        if (!file_exists($this->tariffsFile)) return [];
        return json_decode(file_get_contents($this->tariffsFile), true) ?: [];
    }
}
