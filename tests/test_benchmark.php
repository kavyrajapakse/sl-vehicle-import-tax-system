<?php
/**
 * tests/test_benchmark.php
 * Automated Unit Test: Validates calculation against authentic Toyota Aqua CUSDEC sheet (Budget 2025).
 */

require_once __DIR__ . '/../src/TaxEngine.php';
require_once __DIR__ . '/../src/LCEngine.php';
require_once __DIR__ . '/../config/db.php';

$tariffs = Storage::getTariffs();
$taxEngine = new TaxEngine($tariffs);
$lcEngine = new LCEngine($tariffs['settings'] ?? []);

// Test Benchmark: Toyota Aqua 1496cc Hybrid
// CIF = 4,896,154
$cif = 4896154;
$res = $taxEngine->calculateTaxes($cif, 'hybrid_petrol', 1496);

echo "========================================================\n";
echo " SRI LANKA CUSTOMS CUSDEC STATUTORY BENCHMARK TEST\n";
echo "========================================================\n";
echo "Vehicle: Toyota Aqua (1,496 cc Hybrid) | Gazette 2421/44\n";
echo "CIF Assessed Base: Rs. " . number_format($res['cif_lkr']) . "\n";
echo "--------------------------------------------------------\n";
echo "CID (30%): Rs. " . number_format($res['taxes']['CID']['amount']) . "\n";
echo "SUR (50% on CID): Rs. " . number_format($res['taxes']['SUR']['amount']) . "\n";
echo "XID (1,496 cc x Rs. 3,450): Rs. " . number_format($res['taxes']['XID']['amount']) . "\n";
echo "PAL (10% on CIF): Rs. " . number_format($res['taxes']['PAL']['amount']) . "\n";
echo "Statutory Base for VAT & SSL: Rs. " . number_format($res['statutory_base']) . "\n";
echo "VAT (18%): Rs. " . number_format($res['taxes']['VAT']['amount']) . "\n";
echo "SSL (2.5%): Rs. " . number_format($res['taxes']['SSL']['amount']) . "\n";
echo "VEL (Fixed): Rs. " . number_format($res['taxes']['VEL']['amount']) . "\n";
echo "COM (Fixed): Rs. " . number_format($res['taxes']['COM']['amount']) . "\n";
echo "--------------------------------------------------------\n";
echo "TOTAL CUSTOMS TAX: Rs. " . number_format($res['total_customs_tax']) . " LKR\n";

$expected = 9997271;
if ($res['total_customs_tax'] == $expected) {
    echo "\n>>> [PASSED] EXACT MATCH WITH OFFICIAL CUSDEC DECLARATION (9,997,271 LKR)! <<<\n\n";
} else {
    echo "\n>>> [FAILED] MISMATCH: {$res['total_customs_tax']} vs Expected {$expected} <<<\n\n";
}
