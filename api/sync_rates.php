<?php
/**
 * api/sync_rates.php
 * API endpoint to trigger live currency rate synchronization or get current rates.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../src/CurrencyEngine.php';

try {
    $engine = new CurrencyEngine();
    $result = $engine->syncAndSaveRates();
    echo json_encode([
        'status' => 'success',
        'message' => 'Live exchange rates fetched and updated successfully!',
        'data' => $result
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
