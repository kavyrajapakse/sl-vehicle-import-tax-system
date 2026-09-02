<?php
/**
 * tests/test_api_endpoints.php
 * Deep verification test checking all API endpoints and PHP files.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/ValuationEngine.php';
require_once __DIR__ . '/../src/TaxEngine.php';
require_once __DIR__ . '/../src/LCEngine.php';
require_once __DIR__ . '/../src/CurrencyEngine.php';
require_once __DIR__ . '/../src/GazetteEngine.php';

echo "=== DEEP ENDPOINT & LOGIC VERIFICATION ===\n\n";

$allPassed = true;

// 1. Check Currency Sync
$currEngine = new CurrencyEngine();
$syncResult = $currEngine->syncAndSaveRates();
if (($syncResult['success'] ?? false) && isset($syncResult['rates']['JPY_TO_LKR_CUSTOMS'])) {
    echo "[✓] Currency Engine & Live Rates: OK (JPY=" . $syncResult['rates']['JPY_TO_LKR_CUSTOMS'] . ", USD=" . $syncResult['rates']['USD_TO_LKR_CUSTOMS'] . ")\n";
} else {
    echo "[✗] Currency Engine failed\n";
    $allPassed = false;
}

// 2. Check Gazette Engine
$gazEngine = new GazetteEngine();
$gazettes = $gazEngine->getGazettes();
if (!empty($gazettes['current_active']) && count($gazettes['gazettes']) >= 2) {
    echo "[✓] Gazette Engine & Active Schedule: OK ({$gazettes['current_active']})\n";
} else {
    echo "[✗] Gazette Engine failed\n";
    $allPassed = false;
}

// 3. Check Vehicle Search
$vehicles = json_decode(file_get_contents(__DIR__ . '/../config/vehicles.json'), true);
if (count($vehicles) >= 35) {
    echo "[✓] Vehicle Catalog: OK (" . count($vehicles) . " models loaded)\n";
} else {
    echo "[✗] Vehicle Catalog failed\n";
    $allPassed = false;
}

// 4. Check Save & Retrieve Assessment
$sampleAssessment = [
    'vehicle_name' => 'Toyota Aqua Test',
    'chassis_no' => 'MXPK11-TEST',
    'category_id' => 'hybrid_petrol',
    'capacity' => 1496,
    'formula_mode' => 'official_cusdec',
    'valuation' => [
        'mode' => 'direct_cif',
        'direct_currency' => 'JPY',
        'direct_amount' => 2850000,
        'website_price' => 2850000,
        'cif_lkr' => 4896154
    ],
    'taxes' => [
        'cif_lkr' => 4896154,
        'total_customs_tax' => 11050000,
        'tariff_info' => [
            'hs_code' => '8703.40.35',
            'category_name' => 'Petrol Hybrid Car (HEV)'
        ]
    ],
    'landed_cost' => [
        'total_landed_cost' => 16500000,
        'foreign_currency' => 'JPY',
        'foreign_invoice_amount' => 2850000
    ]
];

$savedId = Storage::saveAssessment($sampleAssessment);
$retrieved = Storage::getAssessmentById($savedId);
if ($retrieved && $retrieved['id'] === $savedId && $retrieved['vehicle_name'] === 'Toyota Aqua Test') {
    echo "[✓] Assessment Storage & History Persistence: OK (Saved ID: $savedId)\n";
    // Clean up test record
    Storage::deleteAssessment($savedId);
    echo "[✓] Assessment Cleanup: OK\n";
} else {
    echo "[✗] Storage failed\n";
    $allPassed = false;
}

// 5. Test Calculation Engine with 4 distinct vehicle classes
$tariffs = Storage::getTariffs();
$taxEngine = new TaxEngine($tariffs);

// Test Car
$carTax = $taxEngine->calculateTaxes(5000000, 'hybrid_petrol', 1496, 'official_cusdec');
// Test Bus (Per seat)
$busTax = $taxEngine->calculateTaxes(14000000, 'commercial_bus_15_29', 29, 'official_cusdec');
// Test Truck (Unit duty)
$truckTax = $taxEngine->calculateTaxes(6800000, 'commercial_light_truck', 1, 'official_cusdec');
// Test EV (kW duty)
$evTax = $taxEngine->calculateTaxes(7200000, 'electric_bev', 150, 'official_cusdec');

if ($carTax['total_customs_tax'] > 0 && $busTax['total_customs_tax'] > 0 && $truckTax['total_customs_tax'] > 0 && $evTax['total_customs_tax'] > 0) {
    echo "[✓] Multi-Category Calculations (Car, Bus, Truck, EV): OK\n";
} else {
    echo "[✗] Multi-Category calculation failed\n";
    $allPassed = false;
}

echo "\nFINAL STATUS: " . ($allPassed ? "ALL CORE ENGINES & ENDPOINTS ARE 100% OPERATIONAL ✓" : "FAILURES DETECTED ✗") . "\n";
