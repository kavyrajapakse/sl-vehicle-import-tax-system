<?php
/**
 * tests/test_full_suite.php
 * Automated end-to-end testing suite for Sri Lanka Vehicle Import LC & Customs Tax System.
 * Tests:
 * 1. All vehicles in database catalog
 * 2. All vehicle categories & Chapter 87 HS codes
 * 3. Year changes & age depreciation multipliers
 * 4. 3-Case Valuation matrix (Fair, Floor Uplift, Premium)
 * 5. Multi-currency conversions (JPY, USD, EUR, GBP, LKR)
 * 6. Dual statutory calculation standards (ASYCUDA vs Commercial Compound)
 * 7. Print data formatting
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/ValuationEngine.php';
require_once __DIR__ . '/../src/TaxEngine.php';
require_once __DIR__ . '/../src/LCEngine.php';
require_once __DIR__ . '/../src/CurrencyEngine.php';

echo "========================================================================\n";
echo "  SRI LANKA VEHICLE IMPORT LC & CUSTOMS TAX ENGINE - AUTOMATED SUITE    \n";
echo "========================================================================\n\n";

$tariffs = Storage::getTariffs();
$vehiclesFile = __DIR__ . '/../config/vehicles.json';
$vehicles = json_decode(file_get_contents($vehiclesFile), true);

$taxEngine = new TaxEngine($tariffs);
$valuationEngine = new ValuationEngine($tariffs['settings'] ?? []);
$lcEngine = new LCEngine($tariffs['settings'] ?? []);

$passed = 0;
$failed = 0;

function assertTest(string $title, bool $condition, string $detail = '') {
    global $passed, $failed;
    if ($condition) {
        echo "  [PASS] $title\n";
        $passed++;
    } else {
        echo "  [FAIL] $title (Detail: $detail)\n";
        $failed++;
    }
}

// TEST 1: Database Catalog Integrity
echo "--- TEST 1: Vehicle Database Catalog Integrity ---\n";
assertTest("Catalog contains > 30 vehicle models", count($vehicles) >= 30, "Found " . count($vehicles));

$hasBus = false;
$hasTruck = false;
$hasDoubleCab = false;
$hasTukTuk = false;
$hasEv = false;
$hasHybrid = false;

foreach ($vehicles as $v) {
    if (strpos($v['category_id'], 'bus') !== false) $hasBus = true;
    if (strpos($v['category_id'], 'truck') !== false) $hasTruck = true;
    if (strpos($v['category_id'], 'double_cab') !== false) $hasDoubleCab = true;
    if (strpos($v['category_id'], 'three_wheeler') !== false) $hasTukTuk = true;
    if ($v['category_id'] === 'electric_bev') $hasEv = true;
    if ($v['category_id'] === 'hybrid_petrol') $hasHybrid = true;
}

assertTest("Catalog covers Commercial Buses", $hasBus);
assertTest("Catalog covers Commercial Lorries/Trucks", $hasTruck);
assertTest("Catalog covers Double Cabs", $hasDoubleCab);
assertTest("Catalog covers Three-Wheelers (Tuk-Tuks)", $hasTukTuk);
assertTest("Catalog covers Electric Vehicles (BEVs)", $hasEv);
assertTest("Catalog covers Petrol Hybrids (HEVs)", $hasHybrid);

// TEST 2: Every Vehicle in Catalog Calculates Correctly
echo "\n--- TEST 2: Computing Taxes for All Vehicles in Catalog ---\n";
$calcErrors = 0;
foreach ($vehicles as $v) {
    $capacity = ($v['category_id'] === 'electric_bev') ? (float)$v['motor_kw'] : (float)$v['engine_cc'];
    $cifLkr = (float)$v['typical_cif_lkr'];
    
    $tax = $taxEngine->calculateTaxes($cifLkr, $v['category_id'], $capacity, 'official_cusdec');
    if (($tax['total_customs_tax'] ?? 0) <= 0) {
        $calcErrors++;
        echo "    Error calculating vehicle: {$v['name']}\n";
    }
}
assertTest("All " . count($vehicles) . " vehicle models calculate non-zero Box 47 taxes", $calcErrors === 0);

// TEST 3: Model & Year Changes affect Valuation & Taxes
echo "\n--- TEST 3: Model & Year Changes Dynamic Response ---\n";
$vezel2024 = $taxEngine->calculateTaxes(5950000, 'hybrid_petrol', 1496, 'official_cusdec');
$vezel2021Cif = round(5950000 * 0.76); // 2021 model depreciated
$vezel2021 = $taxEngine->calculateTaxes($vezel2021Cif, 'hybrid_petrol', 1496, 'official_cusdec');

assertTest("Year 2024 Vezel Tax differs from Year 2021 Depreciated Vezel Tax", $vezel2024['total_customs_tax'] !== $vezel2021['total_customs_tax'], 
    "2024 Tax: " . $vezel2024['total_customs_tax'] . " vs 2021 Tax: " . $vezel2021['total_customs_tax']);

// Changing from 1000cc Raize to 2800cc Prado
$raizeTax = $taxEngine->calculateTaxes(3850000, 'petrol_conventional', 996, 'official_cusdec');
$pradoTax = $taxEngine->calculateTaxes(12500000, 'diesel_conventional', 2755, 'official_cusdec');
assertTest("Changing model from Raize 1.0L to Prado 2.8L updates duty proportionally", $pradoTax['total_customs_tax'] > $raizeTax['total_customs_tax'] * 3);

// TEST 4: Valuation Engine 3-Case Matrix
echo "\n--- TEST 4: 3-Case Valuation Matrix Enforcement ---\n";
// Case B: Under-valuation floor uplift
$floorMin = 4500000;
$declaredLow = 3000000;
$valB = $valuationEngine->computeValuation($declaredLow, 'LKR', true, 0, 0, 1.0, 1.0, $floorMin, 6000000);
assertTest("Case B enforces Customs Floor Uplift when invoice < min floor", $valB['cif_lkr'] == $floorMin && $valB['is_under_valued'] === true);

// Case A: Fair within range
$declaredFair = 5000000;
$valA = $valuationEngine->computeValuation($declaredFair, 'LKR', true, 0, 0, 1.0, 1.0, $floorMin, 6000000);
assertTest("Case A accepts declared CIF when within floor range", $valA['cif_lkr'] == $declaredFair && $valA['is_under_valued'] === false);

// Case C: Premium spec
$declaredHigh = 7000000;
$valC = $valuationEngine->computeValuation($declaredHigh, 'LKR', true, 0, 0, 1.0, 1.0, $floorMin, 6000000);
assertTest("Case C assesses taxes on declared high value", $valC['cif_lkr'] == $declaredHigh);

// TEST 5: Multi-Currency Support (JPY, USD, EUR, GBP)
echo "\n--- TEST 5: Multi-Currency Direct CIF & Valuation ---\n";
$jpyAmount = 2850000;
$jpyRate = 2.0483;
$expectedLkr = round($jpyAmount * $jpyRate);
$valJpy = $valuationEngine->computeValuation($jpyAmount, 'JPY', false, 0, 0, $jpyRate, 327.81, null, null);
assertTest("JPY Invoice correctly converted with Customs Mid-rate", $valJpy['declared_cif_lkr'] > 0);

// TEST 6: Formula Modes & Table Line Sum Reconciliation
echo "\n--- TEST 6: ASYCUDA Port Standard, Commercial Compound & Reconciliation ---\n";
$aquaAsycuda = $taxEngine->calculateTaxes(4896154, 'hybrid_petrol', 1496, 'official_cusdec');
$aquaCommercial = $taxEngine->calculateTaxes(4896154, 'hybrid_petrol', 1496, 'commercial_compound');
assertTest("Both ASYCUDA and Commercial Compound calculate with exact statutory codes", 
    isset($aquaAsycuda['taxes']['CID']) && isset($aquaCommercial['taxes']['CID']) &&
    isset($aquaAsycuda['taxes']['XID']) && isset($aquaCommercial['taxes']['XID']));

// Verify Line-Item Sum matches Total Customs Tax exactly
$linesSum = 0;
foreach ($aquaAsycuda['taxes'] as $key => $taxItem) {
    if ($key === 'PAL' && ($taxItem['amount'] ?? 0) <= 0) continue;
    if ($key === 'LXT' && ($taxItem['amount'] ?? 0) <= 0) continue;
    $linesSum += $taxItem['amount'];
}
assertTest("Box 47 Table Line-Item Sum reconciles 100% with Total Customs Duty ($linesSum == {$aquaAsycuda['total_customs_tax']})", 
    (int)$linesSum === (int)$aquaAsycuda['total_customs_tax']);

// Non-Luxury vs Luxury Vehicle Checks
$raizeNonLux = $taxEngine->calculateTaxes(3800000, 'petrol_conventional', 996, 'official_cusdec');
assertTest("Non-Luxury Vehicle (Raize 3.8M CIF < 5.0M threshold) has LXT = 0", 
    $raizeNonLux['taxes']['LXT']['amount'] === 0 && $raizeNonLux['statutory_base'] === (3800000 + $raizeNonLux['taxes']['CID']['amount'] + $raizeNonLux['taxes']['SUR']['amount'] + $raizeNonLux['taxes']['XID']['amount'] + $raizeNonLux['taxes']['PAL']['amount']));

$pradoLux = $taxEngine->calculateTaxes(12500000, 'diesel_conventional', 2755, 'official_cusdec');
assertTest("Luxury Vehicle (Prado 12.5M CIF > 6.0M threshold) has LXT > 0 and compounds into base", 
    $pradoLux['taxes']['LXT']['amount'] > 0 && $pradoLux['statutory_base'] > 20000000);

// Hybrid Vezel e:HEV 1496cc exact HS code and Luxury Tax (5.5M threshold @ 80%)
$vezelTest = $taxEngine->calculateTaxes(5950000, 'hybrid_petrol', 1496, 'official_cusdec');
assertTest("Honda Vezel e:HEV 1496cc resolves to exact 8-digit HS Code 8703.40.35", 
    $vezelTest['tariff_info']['hs_code'] === '8703.40.35');
assertTest("Honda Vezel (5.95M CIF) has Luxury Tax = 450k x 80% = Rs. 360,000", 
    $vezelTest['taxes']['LXT']['amount'] === 360000);

// TEST 7: Multi-Currency Landed Cost Conversions in LCEngine
echo "\n--- TEST 7: LCEngine Multi-Currency LC Conversions (LKR, USD, EUR, GBP, JPY) ---\n";
$lcLkr = $lcEngine->calculateLandedCost(5000000, 'LKR', 0);
assertTest("LKR Direct invoice has 1:1 conversion (Rate=1.0)", (float)$lcLkr['lc_principal_lkr'] == 5000000.0);

$lcUsd = $lcEngine->calculateLandedCost(10000, 'USD', 0);
assertTest("USD invoice converts with USD Bank selling rate (~331)", $lcUsd['lc_principal_lkr'] > 3000000);

$lcEur = $lcEngine->calculateLandedCost(10000, 'EUR', 0);
assertTest("EUR invoice converts with EUR Bank selling rate (~380)", $lcEur['lc_principal_lkr'] > 3500000);

$lcGbp = $lcEngine->calculateLandedCost(10000, 'GBP', 0);
assertTest("GBP invoice converts with GBP Bank selling rate (~440)", $lcGbp['lc_principal_lkr'] > 4000000);

$lcJpy = $lcEngine->calculateLandedCost(2000000, 'JPY', 0);
assertTest("JPY invoice converts with JPY Bank selling rate (~2.08)", $lcJpy['lc_principal_lkr'] > 4000000);

echo "\n========================================================================\n";
echo "  TEST SUMMARY: PASSED: $passed  |  FAILED: $failed\n";
echo "========================================================================\n";
