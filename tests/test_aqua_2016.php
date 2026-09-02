<?php
/**
 * tests/test_aqua_2016.php
 * Automated Test: Validates Toyota Aqua 2016 Min Floor Threshold & Partial LC Under-Valuation logic.
 */

require_once __DIR__ . '/../src/ValuationEngine.php';
require_once __DIR__ . '/../src/TaxEngine.php';
require_once __DIR__ . '/../src/LCEngine.php';
require_once __DIR__ . '/../config/db.php';

$tariffs = Storage::getTariffs();
$valEngine = new ValuationEngine($tariffs['settings']);
$taxEngine = new TaxEngine($tariffs);
$lcEngine  = new LCEngine($tariffs['settings']);

echo "========================================================\n";
echo " TOYOTA AQUA 2016 (1,496cc Hybrid, NHP10) TEST\n";
echo "========================================================\n\n";

// Scenario A: Standard declared CIF (Rs. 3,250,000)
$cif = 3250000;
$taxes = $taxEngine->calculateTaxes($cif, 'hybrid_petrol', 1496, 'official_cusdec');

echo "--- 1. STANDARD VALUATION (CIF: Rs. 3,250,000) ---\n";
echo "CID (30%): Rs. " . number_format($taxes['taxes']['CID']['amount']) . "\n";
echo "SUR (50%): Rs. " . number_format($taxes['taxes']['SUR']['amount']) . "\n";
echo "XID (1496 cc x Rs. 3,450): Rs. " . number_format($taxes['taxes']['XID']['amount']) . "\n";
echo "PAL (10%): Rs. " . number_format($taxes['taxes']['PAL']['amount']) . "\n";
echo "VAT (18%): Rs. " . number_format($taxes['taxes']['VAT']['amount']) . "\n";
echo "SSL (2.5%): Rs. " . number_format($taxes['taxes']['SSL']['amount']) . "\n";
echo "TOTAL CUSTOMS TAX: Rs. " . number_format($taxes['total_customs_tax']) . "\n\n";

// Scenario B: Partial LC / Under-Valuation Case
echo "--- 2. PARTIAL LC & UNDER-VALUATION CASE ---\n";
echo "Declared LC Invoice Amount: JPY 1,200,000\n";
echo "Outside Balance Settled: JPY 450,000\n";
echo "Customs Floor Reference: Rs. 3,000,000\n";

$val = $valEngine->computeValuation(1200000, 'JPY', true, 600, 50, 2.1204, null, 3000000, 4200000);
echo "Declared CIF (from LC): Rs. " . number_format($val['declared_cif_lkr']) . "\n";
echo "Customs Assessed CIF (Floor Enforced): Rs. " . number_format($val['cif_lkr']) . "\n";
echo "Under-Valuation Uplift Triggered: " . ($val['is_under_valued'] ? "YES" : "NO") . "\n";

$taxesFloor = $taxEngine->calculateTaxes($val['cif_lkr'], 'hybrid_petrol', 1496);
$landed = $lcEngine->calculateLandedCost(1200000, 'JPY', $taxesFloor['total_customs_tax'], 2.1550, null, 450000, true);

echo "--------------------------------------------------------\n";
echo "Customs Taxes (on Floor): Rs. " . number_format($taxesFloor['total_customs_tax']) . "\n";
echo "Bank LC Principal (Declared): Rs. " . number_format($landed['lc_principal_lkr']) . "\n";
echo "Outside Balance (Non-LC): Rs. " . number_format($landed['outside_balance_lkr']) . "\n";
echo "Bank Charges (on LC): Rs. " . number_format($landed['bank_charges']['total_bank_fees']) . "\n";
echo "Port & Logistics: Rs. " . number_format($landed['port_logistics']['total_port_clearing']) . "\n";
echo "--------------------------------------------------------\n";
echo "FINAL TOTAL LANDED COST: Rs. " . number_format($landed['total_landed_cost']) . " LKR\n";
echo "========================================================\n";
