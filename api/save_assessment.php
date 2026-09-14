<?php
/**
 * api/save_assessment.php
 * Endpoint to save an LC assessment calculation to JSON history.
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

try {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    if (empty($input) || !is_array($input)) {
        throw new Exception("Invalid assessment data received.");
    }

    // Sanitize vehicle description and chassis code
    $sanitized = [
        'vehicle_name' => htmlspecialchars(trim($input['vehicle_name'] ?? 'Vehicle'), ENT_QUOTES, 'UTF-8'),
        'chassis_no' => htmlspecialchars(trim($input['chassis_no'] ?? '-'), ENT_QUOTES, 'UTF-8'),
        'category_id' => trim($input['category_id'] ?? 'hybrid_petrol'),
        'manufacture_year' => (int)($input['manufacture_year'] ?? 2024),
        'capacity' => (float)($input['capacity'] ?? 1496),
        'formula_mode' => trim($input['formula_mode'] ?? 'official_cusdec'),
        'valuation' => $input['valuation'] ?? [],
        'taxes' => $input['taxes'] ?? [],
        'landed_cost' => $input['landed_cost'] ?? []
    ];

    if (empty($sanitized['taxes']) || empty($sanitized['taxes']['total_customs_tax'])) {
        throw new Exception("Assessment does not contain valid computed taxes.");
    }

    $id = Storage::saveAssessment($sanitized);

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
