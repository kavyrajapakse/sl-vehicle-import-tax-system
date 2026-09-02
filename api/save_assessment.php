<?php
/**
 * api/save_assessment.php
 * Endpoint to save an LC assessment calculation to JSON history.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

try {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    if (empty($input) || empty($input['taxes'])) {
        throw new Exception("Invalid assessment data received.");
    }

    $id = Storage::saveAssessment($input);

    echo json_encode([
        'status' => 'success',
        'id' => $id,
        'message' => "Assessment saved successfully."
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
