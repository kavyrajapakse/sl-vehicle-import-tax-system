<?php
/**
 * tests/test_comparison.php
 * Automated Test: Side-by-side comparison between Official Port CUSDEC and Commercial Quotation Standards.
 */

require_once __DIR__ . '/../src/TaxEngine.php';
require_once __DIR__ . '/../config/db.php';

$tariffs = Storage::getTariffs();
$taxEngine = new TaxEngine($tariffs);

// Test Honda Vezel (CIF: 5,950,000 | 1496cc Hybrid)
$cif = 5950000;

echo "========================================================\n";
echo " DUAL FORMULA COMPARISON TEST (CIF: Rs. 5,950,000 | 1496cc)\n";
echo "========================================================\n\n";

echo "--- 1. OFFICIAL PORT CUSDEC STANDARD (ASYCUDA) ---\n";
$res1 = $taxEngine->calculateTaxes($cif, 'hybrid_petrol', 1496, 'official_cusdec');
foreach ($res1['taxes'] as $k => $t) {
    if ($t['amount'] > 0 || $k !== 'LXT') {
        echo "{$t['code']}: Base " . number_format($t['tax_base']) . " @ {$t['rate_str']} = Rs. " . number_format($t['amount']) . "\n";
    }
}
echo "TOTAL CUSTOMS TAX: Rs. " . number_format($res1['total_customs_tax']) . "\n\n";

echo "--- 2. COMMERCIAL COMPOUNDED QUOTATION STANDARD ---\n";
$res2 = $taxEngine->calculateTaxes($cif, 'hybrid_petrol', 1496, 'commercial_compound');
foreach ($res2['taxes'] as $k => $t) {
    if ($t['amount'] > 0 || $k !== 'LXT') {
        echo "{$t['code']}: Base " . number_format($t['tax_base']) . " @ {$t['rate_str']} = Rs. " . number_format($t['amount']) . "\n";
    }
}
echo "TOTAL CUSTOMS TAX: Rs. " . number_format($res2['total_customs_tax']) . "\n";
echo "========================================================\n";
