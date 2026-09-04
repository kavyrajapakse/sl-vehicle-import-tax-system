<?php
/**
 * db.php
 * Handles data persistence for tariffs, exchange rates, and saved LC assessments.
 * Uses JSON / SQLite flat file storage (compatible with any XAMPP installation without requiring manual SQL setup).
 */

date_default_timezone_set('Asia/Colombo');

class Storage {
    private static string $configFile = __DIR__ . '/tariffs.json';
    private static string $historyFile = __DIR__ . '/assessments.json';

    public static function getTariffs(): array {
        if (!file_exists(self::$configFile)) {
            return [];
        }
        $json = file_get_contents(self::$configFile);
        return json_decode($json, true) ?: [];
    }

    public static function saveTariffs(array $data): bool {
        return (bool)file_put_contents(self::$configFile, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
    }

    public static function getAssessments(): array {
        if (!file_exists(self::$historyFile)) {
            return [];
        }
        $json = file_get_contents(self::$historyFile);
        return json_decode($json, true) ?: [];
    }

    public static function saveAssessment(array $assessment): string {
        $history = self::getAssessments();
        $id = 'ASS-' . date('Ymd') . '-' . substr(strtoupper(uniqid()), -4);
        $assessment['id'] = $id;
        $assessment['created_at'] = date('Y-m-d h:i:s A');
        
        array_unshift($history, $assessment);
        // Keep latest 200 records
        if (count($history) > 200) {
            $history = array_slice($history, 0, 200);
        }

        file_put_contents(self::$historyFile, json_encode($history, JSON_PRETTY_PRINT), LOCK_EX);
        return $id;
    }

    public static function getAssessmentById(string $id): ?array {
        $history = self::getAssessments();
        foreach ($history as $item) {
            if (($item['id'] ?? '') === $id) {
                return $item;
            }
        }
        return null;
    }

    public static function deleteAssessment(string $id): bool {
        $history = self::getAssessments();
        $newHistory = array_values(array_filter($history, fn($item) => ($item['id'] ?? '') !== $id));
        return (bool)file_put_contents(self::$historyFile, json_encode($newHistory, JSON_PRETTY_PRINT), LOCK_EX);
    }
}
