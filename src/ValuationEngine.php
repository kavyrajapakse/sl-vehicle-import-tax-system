<?php
/**
 * ValuationEngine.php
 * Handles Japanese Consumption Tax deduction, 85% Appraised Value rule,
 * freight & marine insurance cross-currency conversions, and Customs Min/Max floor threshold enforcement.
 */

class ValuationEngine {
    private array $settings;

    public function __construct(array $settings) {
        $this->settings = $settings;
    }

    /**
     * Compute CIF in LKR from foreign auction / invoice parameters with floor threshold checking
     */
    public function computeValuation(
        float $websitePrice,
        string $currency = 'JPY',
        bool $isUsed = true,
        float $freightUsd = 0.0,
        float $insuranceUsd = 0.0,
        ?float $customsExchangeRate = null,
        ?float $usdExchangeRate = null,
        ?float $minFloorCifLkr = null,
        ?float $maxThresholdCifLkr = null
    ): array {
        $japanTaxRate = (float)($this->settings['japan_tax_rate'] ?? 10.0);
        $usedValuationFactor = (float)($this->settings['used_valuation_factor'] ?? 85.0) / 100.0;
        
        $jpyRate = $customsExchangeRate ?? (float)($this->settings['exchange_rates']['JPY_TO_LKR_CUSTOMS'] ?? 2.1204);
        $usdRate = $usdExchangeRate ?? (float)($this->settings['exchange_rates']['USD_TO_LKR_CUSTOMS'] ?? 304.50);

        if ($currency === 'JPY') {
            // Deduct 10% Japanese domestic consumption tax: Price / 1.10
            $taxFreeFob = $websitePrice / (1 + ($japanTaxRate / 100.0));
            // Appraised Value: 85% for used, 100% for brand new
            $appraisedFob = $isUsed ? ($taxFreeFob * $usedValuationFactor) : $taxFreeFob;

            // Convert USD Freight to JPY using cross currency rate
            $freightJpy = ($usdRate > 0 && $jpyRate > 0) ? ($freightUsd * $usdRate / $jpyRate) : 0.0;
            $insuranceJpy = ($usdRate > 0 && $jpyRate > 0) ? ($insuranceUsd * $usdRate / $jpyRate) : 0.0;

            $totalCifForeign = $appraisedFob + $freightJpy + $insuranceJpy;
            $declaredCifLkr = round($totalCifForeign * $jpyRate);

            // Min-Max Floor Valuation Rule
            $isUnderValued = false;
            $effectiveCifLkr = $declaredCifLkr;
            if ($minFloorCifLkr !== null && $minFloorCifLkr > 0 && $declaredCifLkr < $minFloorCifLkr) {
                $effectiveCifLkr = $minFloorCifLkr;
                $isUnderValued = true;
            }

            return [
                'currency' => 'JPY',
                'website_price' => $websitePrice,
                'tax_free_fob' => round($taxFreeFob, 2),
                'is_used' => $isUsed,
                'valuation_factor_pct' => $isUsed ? ($usedValuationFactor * 100) : 100.0,
                'appraised_fob' => round($appraisedFob, 2),
                'freight_usd' => $freightUsd,
                'freight_foreign' => round($freightJpy, 2),
                'insurance_usd' => $insuranceUsd,
                'insurance_foreign' => round($insuranceJpy, 2),
                'total_cif_foreign' => round($totalCifForeign, 2),
                'exchange_rate' => $jpyRate,
                'declared_cif_lkr' => (float)$declaredCifLkr,
                'cif_lkr' => (float)$effectiveCifLkr,
                'min_floor_cif_lkr' => $minFloorCifLkr,
                'max_threshold_cif_lkr' => $maxThresholdCifLkr,
                'is_under_valued' => $isUnderValued
            ];
        } else {
            $totalCifForeign = $websitePrice + $freightUsd + $insuranceUsd;
            $rate = $customsExchangeRate ?? $usdRate;
            $declaredCifLkr = round($totalCifForeign * $rate);

            $isUnderValued = false;
            $effectiveCifLkr = $declaredCifLkr;
            if ($minFloorCifLkr !== null && $minFloorCifLkr > 0 && $declaredCifLkr < $minFloorCifLkr) {
                $effectiveCifLkr = $minFloorCifLkr;
                $isUnderValued = true;
            }

            return [
                'currency' => $currency,
                'website_price' => $websitePrice,
                'tax_free_fob' => $websitePrice,
                'is_used' => $isUsed,
                'valuation_factor_pct' => 100.0,
                'appraised_fob' => $websitePrice,
                'freight_usd' => $freightUsd,
                'freight_foreign' => $freightUsd,
                'insurance_usd' => $insuranceUsd,
                'insurance_foreign' => $insuranceUsd,
                'total_cif_foreign' => $totalCifForeign,
                'exchange_rate' => $rate,
                'declared_cif_lkr' => (float)$declaredCifLkr,
                'cif_lkr' => (float)$effectiveCifLkr,
                'min_floor_cif_lkr' => $minFloorCifLkr,
                'max_threshold_cif_lkr' => $maxThresholdCifLkr,
                'is_under_valued' => $isUnderValued
            ];
        }
    }
}
