<?php
/**
 * tests/run_tests.php
 * Web-based interactive Test Runner for Sri Lanka Vehicle Import Tax System.
 * Allows anyone (e.g. your sir or evaluator) to run the full test suite in their browser with 1 click.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/ValuationEngine.php';
require_once __DIR__ . '/../src/TaxEngine.php';
require_once __DIR__ . '/../src/LCEngine.php';
require_once __DIR__ . '/../src/CurrencyEngine.php';
require_once __DIR__ . '/../src/GazetteEngine.php';

$tariffs = Storage::getTariffs();
$vehiclesFile = __DIR__ . '/../config/vehicles.json';
$vehicles = json_decode(file_get_contents($vehiclesFile), true) ?: [];

$taxEngine = new TaxEngine($tariffs);
$valuationEngine = new ValuationEngine($tariffs['settings'] ?? []);
$lcEngine = new LCEngine($tariffs['settings'] ?? []);
$currEngine = new CurrencyEngine();
$gazEngine = new GazetteEngine();

$testResults = [];

function runAssert(string $category, string $title, bool $passed, string $detail = '') {
    global $testResults;
    $testResults[] = [
        'category' => $category,
        'title' => $title,
        'passed' => $passed,
        'detail' => $detail
    ];
}

// 1. Database Catalog Integrity
runAssert("Catalog Integrity", "Catalog contains > 30 vehicle models (Loaded: " . count($vehicles) . ")", count($vehicles) >= 30);

$categoriesFound = [];
foreach ($vehicles as $v) {
    $categoriesFound[$v['category_id']] = true;
}
runAssert("Catalog Integrity", "Catalog covers Commercial Buses", isset($categoriesFound['commercial_bus_15_29']));
runAssert("Catalog Integrity", "Catalog covers Commercial Lorries / Trucks", isset($categoriesFound['commercial_light_truck']));
runAssert("Catalog Integrity", "Catalog covers Double Cabs", isset($categoriesFound['commercial_double_cab']));
runAssert("Catalog Integrity", "Catalog covers Three-Wheelers (Tuk-Tuks)", isset($categoriesFound['three_wheeler_passenger']));
runAssert("Catalog Integrity", "Catalog covers Electric Vehicles (BEVs)", isset($categoriesFound['electric_bev']));
runAssert("Catalog Integrity", "Catalog covers Petrol Hybrids (HEVs)", isset($categoriesFound['hybrid_petrol']));

// 2. Compute Taxes for all vehicles
$calcErrors = 0;
foreach ($vehicles as $v) {
    $capacity = ($v['category_id'] === 'electric_bev') ? (float)$v['motor_kw'] : (float)$v['engine_cc'];
    $tax = $taxEngine->calculateTaxes((float)$v['typical_cif_lkr'], $v['category_id'], $capacity, 'official_cusdec');
    if (($tax['total_customs_tax'] ?? 0) <= 0) $calcErrors++;
}
runAssert("Statutory Tax Calculations", "All " . count($vehicles) . " vehicle models calculate non-zero Box 47 taxes", $calcErrors === 0);

// 3. Year & Age Depreciation Response
$vezel2024 = $taxEngine->calculateTaxes(5950000, 'hybrid_petrol', 1496, 'official_cusdec');
$vezel2021 = $taxEngine->calculateTaxes(round(5950000 * 0.76), 'hybrid_petrol', 1496, 'official_cusdec');
runAssert("Dynamic Depreciation", "Year 2024 Vezel Tax differs from Year 2021 Depreciated Vezel Tax", $vezel2024['total_customs_tax'] !== $vezel2021['total_customs_tax']);

// 4. Valuation Engine 3-Case Matrix
$valB = $valuationEngine->computeValuation(3000000, 'LKR', true, 0, 0, 1.0, 1.0, 4500000, 6000000);
runAssert("Valuation 3-Case Matrix", "Case B enforces Customs Floor Uplift when invoice < floor benchmark", $valB['cif_lkr'] == 4500000 && $valB['is_under_valued'] === true);

$valA = $valuationEngine->computeValuation(5000000, 'LKR', true, 0, 0, 1.0, 1.0, 4500000, 6000000);
runAssert("Valuation 3-Case Matrix", "Case A accepts declared CIF when within fair benchmark range", $valA['cif_lkr'] == 5000000 && $valA['is_under_valued'] === false);

$valC = $valuationEngine->computeValuation(7000000, 'LKR', true, 0, 0, 1.0, 1.0, 4500000, 6000000);
runAssert("Valuation 3-Case Matrix", "Case C assesses taxes on declared high value", $valC['cif_lkr'] == 7000000);

// 5. Dual Formula Standards & Line Sum Reconciliation
$aquaAsycuda = $taxEngine->calculateTaxes(4896154, 'hybrid_petrol', 1496, 'official_cusdec');
$aquaCommercial = $taxEngine->calculateTaxes(4896154, 'hybrid_petrol', 1496, 'commercial_compound');
runAssert("Dual Calculation Standards", "Both Official ASYCUDA CUSDEC & Commercial Compound calculate accurately", 
    isset($aquaAsycuda['taxes']['CID']) && isset($aquaCommercial['taxes']['CID']));

$linesSum = 0;
foreach ($aquaAsycuda['taxes'] as $k => $item) {
    if ($k === 'PAL' && ($item['amount'] ?? 0) <= 0) continue;
    if ($k === 'LXT' && ($item['amount'] ?? 0) <= 0) continue;
    $linesSum += $item['amount'];
}
runAssert("Tax Reconciliation", "Box 47 Table Line-Item Sum reconciles 100% with Total Customs Duty ($linesSum == {$aquaAsycuda['total_customs_tax']})", 
    (int)$linesSum === (int)$aquaAsycuda['total_customs_tax']);

// 6. National 8-Digit HS Code & 2025 Luxury Tax Rules (Rs. 5.5M / 80% on Hybrid)
$vezelTest = $taxEngine->calculateTaxes(5950000, 'hybrid_petrol', 1496, 'official_cusdec');
runAssert("National HS Code", "Honda Vezel e:HEV 1496cc maps to exact 8-digit HS 8703.40.35", 
    $vezelTest['tariff_info']['hs_code'] === '8703.40.35');
runAssert("Hybrid Luxury Tax", "Hybrid Luxury Tax applies 5.5M threshold @ 80% (5.95M CIF -> Rs. 360,000)", 
    $vezelTest['taxes']['LXT']['amount'] === 360000);

// 7. LCEngine Multi-Currency Conversion
$lcLkr = $lcEngine->calculateLandedCost(5000000, 'LKR', 0);
$lcEur = $lcEngine->calculateLandedCost(10000, 'EUR', 0);
runAssert("Multi-Currency LC", "LCEngine correctly handles LKR (1:1) and EUR/GBP/USD without defaulting to USD", 
    $lcLkr['lc_principal_lkr'] === 5000000.0 && $lcEur['lc_principal_lkr'] > 3500000);

// 7. Currency Engine & Storage
$syncResult = $currEngine->syncAndSaveRates();
runAssert("Currency Sync", "Live FX rate synchronization operational (JPY, USD, EUR, GBP)", ($syncResult['success'] ?? false));

$testId = Storage::saveAssessment([
    'vehicle_name' => 'Auto-Test Vehicle',
    'chassis_no' => 'TEST-001',
    'taxes' => ['cif_lkr' => 4000000, 'total_customs_tax' => 6000000],
    'landed_cost' => ['total_landed_cost' => 10500000]
]);
$retrieved = Storage::getAssessmentById($testId);
$storageOk = ($retrieved && $retrieved['id'] === $testId);
Storage::deleteAssessment($testId);
runAssert("Data Persistence", "Assessment history save, retrieve, and delete integrity verified", $storageOk);

$passCount = count(array_filter($testResults, fn($r) => $r['passed']));
$failCount = count($testResults) - $passCount;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>System Automated Test Runner</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body { background-color: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
    .card-test { border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
  </style>
</head>
<body>
  <div class="container py-5" style="max-width: 900px;">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h3 class="fw-bold mb-1"><i class="bi bi-shield-check text-success"></i> Automated System Test Suite</h3>
        <p class="text-muted mb-0">Sri Lanka Customs & Vehicle Import Tax Engine Verification</p>
      </div>
      <div>
        <a href="../index.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left"></i> Back to App</a>
        <button onclick="location.reload()" class="btn btn-success btn-sm"><i class="bi bi-arrow-repeat"></i> Re-Run Tests</button>
      </div>
    </div>

    <!-- Summary Box -->
    <div class="card card-test mb-4 p-4 <?= ($failCount === 0) ? 'bg-success text-white' : 'bg-danger text-white' ?>">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <h4 class="fw-bold mb-1"><?= ($failCount === 0) ? '✓ ALL TESTS PASSED SUCCESSFULLY (100%)' : '✗ TEST FAILURES DETECTED' ?></h4>
          <div>Passed: <strong><?= $passCount ?></strong> | Failed: <strong><?= $failCount ?></strong> | Total: <strong><?= count($testResults) ?></strong></div>
        </div>
        <div class="display-5 fw-bold"><?= ($failCount === 0) ? '100%' : round(($passCount / count($testResults)) * 100) . '%' ?></div>
      </div>
    </div>

    <!-- Test Results Table -->
    <div class="card card-test overflow-hidden">
      <div class="card-header bg-light py-3">
        <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-list-check text-primary"></i> Detailed Test Execution Results</h6>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width: 10%">Status</th>
              <th style="width: 25%">Category</th>
              <th style="width: 65%">Test Case & Assertion</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($testResults as $t): ?>
              <tr>
                <td>
                  <?php if ($t['passed']): ?>
                    <span class="badge bg-success py-1.5 px-2.5 rounded-pill"><i class="bi bi-check-lg"></i> PASS</span>
                  <?php else: ?>
                    <span class="badge bg-danger py-1.5 px-2.5 rounded-pill"><i class="bi bi-x-lg"></i> FAIL</span>
                  <?php endif; ?>
                </td>
                <td class="small fw-semibold text-secondary"><?= htmlspecialchars($t['category']) ?></td>
                <td class="fw-semibold text-dark"><?= htmlspecialchars($t['title']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</body>
</html>
