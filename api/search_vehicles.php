<?php
/**
 * api/search_vehicles.php
 * Real-time searchable vehicle database endpoint.
 * Allows instant search by make, model, chassis code, or keyword and returns full preset details.
 */

header('Content-Type: application/json');

$vehiclesFile = __DIR__ . '/../config/vehicles.json';
$vehicles = file_exists($vehiclesFile) ? json_decode(file_get_contents($vehiclesFile), true) : [];

$query = trim($_GET['q'] ?? '');

if ($query === '') {
    // Return all vehicles (or top 20)
    echo json_encode([
        'status' => 'success',
        'count' => count($vehicles),
        'data' => array_slice($vehicles, 0, 20)
    ]);
    exit;
}

$queryLower = strtolower($query);
$results = [];

foreach ($vehicles as $v) {
    $match = false;
    $haystack = strtolower(
        ($v['make'] ?? '') . ' ' .
        ($v['name'] ?? '') . ' ' .
        ($v['chassis_code'] ?? '') . ' ' .
        ($v['fuel_type'] ?? '') . ' ' .
        ($v['description'] ?? '') . ' ' .
        ($v['mfg_year'] ?? '')
    );

    // Check if all search tokens match
    $tokens = explode(' ', $queryLower);
    $allMatch = true;
    foreach ($tokens as $token) {
        if ($token !== '' && strpos($haystack, $token) === false) {
            $allMatch = false;
            break;
        }
    }

    if ($allMatch) {
        $results[] = $v;
    }
}

echo json_encode([
    'status' => 'success',
    'query' => $query,
    'count' => count($results),
    'data' => $results
]);
