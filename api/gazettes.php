<?php
/**
 * api/gazettes.php
 * API endpoint to get registered gazettes or set active gazette.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../src/GazetteEngine.php';

$engine = new GazetteEngine();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = $input['action'] ?? 'set_active';

    if ($action === 'set_active') {
        $gazetteNumber = $input['gazette_number'] ?? '';
        if ($engine->setActiveGazette($gazetteNumber)) {
            echo json_encode(['status' => 'success', 'message' => "Active Gazette switched to {$gazetteNumber}"]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to switch gazette.']);
        }
    } elseif ($action === 'add_gazette') {
        $newGazette = [
            'id' => 'gazette_' . preg_replace('/[^a-z0-9_]/i', '_', strtolower($input['gazette_number'] ?? uniqid())),
            'gazette_number' => $input['gazette_number'] ?? 'NEW GAZETTE',
            'title' => $input['title'] ?? 'Newly Gazetted Schedule',
            'effective_date' => $input['effective_date'] ?? date('Y-m-d'),
            'description' => $input['description'] ?? 'Statutory vehicle tariff revision'
        ];
        if ($engine->addNewGazette($newGazette)) {
            echo json_encode(['status' => 'success', 'message' => 'New gazette published and activated successfully!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to publish new gazette.']);
        }
    }
} else {
    echo json_encode([
        'status' => 'success',
        'data' => $engine->getGazettes()
    ]);
}
