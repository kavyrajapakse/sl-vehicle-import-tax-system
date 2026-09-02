<?php
/**
 * api/calculate.php
 * Handles real-time calculation requests with Multi-Currency Direct CIF, Min/Max Floor Thresholds & Partial LC Valuation.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/ValuationEngine.php';
require_once __DIR__ . '/../src/TaxEngine.php';
require_once __DIR__ . '/../src/LCEngine.php';

try {
    $tariffs = Storage::getTariffs();
    $settings = $tariffs['settings'] ?? [];
    $exchangeRates = $settings['exchange_rates'] ?? [];

    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $calcMode = $input['calc_mode'] ?? 'direct_cif'; // 'direct_cif' or 'full_valuation'
    $formulaMode = $input['formula_mode'] ?? 'official_cusdec'; // 'official_cusdec' or 'commercial_compound'
    $categoryId = $input['category_id'] ?? 'hybrid_petrol';
    $capacity = (float)($input['capacity'] ?? 1496);
    $vehicleName = $input['vehicle_name'] ?? 'Toyota Aqua';
    $chassisNo = $input['chassis_no'] ?? '-';

    $minFloorCifLkr = isset($input['min_floor_cif_lkr']) && $input['min_floor_cif_lkr'] > 0 ? (float)$input['min_floor_cif_lkr'] : null;
    $maxThresholdCifLkr = isset($input['max_threshold_cif_lkr']) && $input['max_threshold_cif_lkr'] > 0 ? (float)$input['max_threshold_cif_lkr'] : null;

    $isPartialLC = filter_var($input['is_partial_lc'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $outsideBalanceForeign = (float)($input['outside_balance_foreign'] ?? 0.0);

    $valuationEngine = new ValuationEngine($settings);
    $taxEngine = new TaxEngine($tariffs);
    $lcEngine = new LCEngine($settings);

    // 1. Valuation & CIF Determination
    if ($calcMode === 'direct_cif') {
        $directCurrency = $input['direct_cif_currency'] ?? 'LKR';
        $directAmount = (float)($input['direct_cif_amount'] ?? $input['cif_lkr'] ?? 0);

        // Determine applicable Customs conversion rate
        $customsRate = 1.0;
        if ($directCurrency === 'JPY') {
            $customsRate = (float)($input['customs_exchange_rate'] ?? $exchangeRates['JPY_TO_LKR_CUSTOMS'] ?? 2.1204);
        } elseif ($directCurrency === 'USD') {
            $customsRate = (float)($input['customs_usd_rate'] ?? $exchangeRates['USD_TO_LKR_CUSTOMS'] ?? 304.50);
        } elseif ($directCurrency === 'EUR') {
            $customsRate = (float)($exchangeRates['EUR_TO_LKR_CUSTOMS'] ?? 332.80);
        } elseif ($directCurrency === 'GBP') {
            $customsRate = (float)($exchangeRates['GBP_TO_LKR_CUSTOMS'] ?? 395.20);
        }

        $declaredCifLkr = ($directCurrency === 'LKR') ? $directAmount : round($directAmount * $customsRate);

        $effectiveCifLkr = $declaredCifLkr;
        $isUnderValued = false;
        if ($minFloorCifLkr !== null && $minFloorCifLkr > 0 && $declaredCifLkr < $minFloorCifLkr) {
            $effectiveCifLkr = $minFloorCifLkr;
            $isUnderValued = true;
        }

        $valuation = [
            'mode' => 'direct_cif',
            'direct_currency' => $directCurrency,
            'direct_amount' => $directAmount,
            'website_price' => $directAmount,
            'customs_exchange_rate' => $customsRate,
            'exchange_rate' => $customsRate,
            'declared_cif_lkr' => $declaredCifLkr,
            'cif_lkr' => $effectiveCifLkr,
            'min_floor_cif_lkr' => $minFloorCifLkr,
            'max_threshold_cif_lkr' => $maxThresholdCifLkr,
            'is_under_valued' => $isUnderValued,
            'currency' => $directCurrency
        ];
        $cifLkr = $effectiveCifLkr;
        $invoiceForeign = $directAmount;
        $invoiceCurrency = $directCurrency;
    } else {
        $websitePrice = (float)($input['website_price'] ?? 0);
        $currency = $input['currency'] ?? 'JPY';
        $isUsed = filter_var($input['is_used'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $freightUsd = (float)($input['freight_usd'] ?? 600.82);
        $insuranceUsd = (float)($input['insurance_usd'] ?? 50.0);
        $customsExchangeRate = isset($input['customs_exchange_rate']) && $input['customs_exchange_rate'] > 0 ? (float)$input['customs_exchange_rate'] : null;

        $valuation = $valuationEngine->computeValuation(
            $websitePrice,
            $currency,
            $isUsed,
            $freightUsd,
            $insuranceUsd,
            $customsExchangeRate,
            null,
            $minFloorCifLkr,
            $maxThresholdCifLkr
        );
        $cifLkr = $valuation['cif_lkr'];
        $invoiceForeign = $websitePrice;
        $invoiceCurrency = $currency;
    }

    // 2. Customs Taxes (Box 47)
    $customCidRate = isset($input['custom_cid_rate']) && $input['custom_cid_rate'] !== '' ? (float)$input['custom_cid_rate'] : null;
    $customSurRate = isset($input['custom_sur_rate']) && $input['custom_sur_rate'] !== '' ? (float)$input['custom_sur_rate'] : null;
    $customPalRate = isset($input['custom_pal_rate']) && $input['custom_pal_rate'] !== '' ? (float)$input['custom_pal_rate'] : null;
    $customVatRate = isset($input['custom_vat_rate']) && $input['custom_vat_rate'] !== '' ? (float)$input['custom_vat_rate'] : null;
    $customSslRate = isset($input['custom_ssl_rate']) && $input['custom_ssl_rate'] !== '' ? (float)$input['custom_ssl_rate'] : null;
    $customXidRate = isset($input['custom_xid_rate']) && $input['custom_xid_rate'] !== '' ? (float)$input['custom_xid_rate'] : null;

    $taxesResult = $taxEngine->calculateTaxes(
        $cifLkr,
        $categoryId,
        $capacity,
        $formulaMode,
        $customCidRate,
        $customSurRate,
        $customPalRate,
        $customVatRate,
        $customSslRate,
        $customXidRate
    );

    // 3. Post-LC Bank Financing & Landed Cost
    $bankExchangeRate = isset($input['bank_exchange_rate']) && $input['bank_exchange_rate'] > 0 ? (float)$input['bank_exchange_rate'] : null;
    $customCharges = isset($input['bank_charges']) && is_array($input['bank_charges']) ? $input['bank_charges'] : null;

    $landedResult = $lcEngine->calculateLandedCost(
        $invoiceForeign,
        $invoiceCurrency,
        $taxesResult['total_customs_tax'],
        $bankExchangeRate,
        $customCharges,
        $outsideBalanceForeign,
        $isPartialLC
    );

    echo json_encode([
        'status' => 'success',
        'data' => [
            'vehicle_name' => $vehicleName,
            'chassis_no' => $chassisNo,
            'calc_mode' => $calcMode,
            'formula_mode' => $formulaMode,
            'valuation' => $valuation,
            'taxes' => $taxesResult,
            'landed_cost' => $landedResult
        ]
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
