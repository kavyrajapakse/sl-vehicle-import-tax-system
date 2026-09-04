<?php
/**
 * LCEngine.php
 * Handles Bank LC financial settlement, bank commissions, port wharfage,
 * customs house agent clearing fees, Partial LC vs Full LC settlements, and net landed costing.
 */

class LCEngine {
    private array $settings;

    public function __construct(array $settings) {
        $this->settings = $settings;
    }

    /**
     * Calculate post-LC settlement costs and total landed costing
     * Supports Partial LC / Under-valuation scenarios.
     */
    public function calculateLandedCost(
        float $lcInvoiceForeign,
        string $currency,
        float $totalCustomsTax,
        ?float $bankExchangeRate = null,
        ?array $customBankCharges = null,
        float $outsideBalanceForeign = 0.0,
        bool $isPartialLC = false
    ): array {
        $bankRates = $this->settings['exchange_rates'] ?? [];
        $defaultCharges = $this->settings['default_bank_charges'] ?? [];
        $charges = array_merge($defaultCharges, $customBankCharges ?? []);

        // Bank Commercial Selling Rate per Currency
        $currUpper = strtoupper($currency);
        if ($currUpper === 'LKR') {
            $effectiveBankRate = 1.0;
        } elseif ($bankExchangeRate !== null && $bankExchangeRate > 0) {
            $effectiveBankRate = $bankExchangeRate;
        } else {
            if ($currUpper === 'JPY') {
                $effectiveBankRate = (float)($bankRates['JPY_TO_LKR_BANK'] ?? round((float)($bankRates['JPY_TO_LKR_CUSTOMS'] ?? 2.0483) * 1.016, 4));
            } elseif ($currUpper === 'EUR') {
                $effectiveBankRate = (float)($bankRates['EUR_TO_LKR_BANK'] ?? round((float)($bankRates['EUR_TO_LKR_CUSTOMS'] ?? 380.16) * 1.012, 2));
            } elseif ($currUpper === 'GBP') {
                $effectiveBankRate = (float)($bankRates['GBP_TO_LKR_BANK'] ?? round((float)($bankRates['GBP_TO_LKR_CUSTOMS'] ?? 444.04) * 1.012, 2));
            } else {
                $effectiveBankRate = (float)($bankRates['USD_TO_LKR_BANK'] ?? round((float)($bankRates['USD_TO_LKR_CUSTOMS'] ?? 327.81) * 1.012, 2));
            }
        }

        // 1. LC Principal Settlement Paid to Exporter via Bank
        $lcPrincipalLkr = round($lcInvoiceForeign * $effectiveBankRate);

        // 2. Non-LC / Outside Balance Paid (in partial LC / under-valuation cases)
        $outsideBalanceLkr = round($outsideBalanceForeign * $effectiveBankRate);
        $totalVehiclePurchaseLkr = $lcPrincipalLkr + $outsideBalanceLkr;

        // 3. Bank Financial Charges (Applied on the Declared LC Principal)
        $openingCommPct = (float)($charges['lc_opening_commission_pct'] ?? 0.25) / 100.0;
        $stampDutyPct   = (float)($charges['stamp_duty_pct'] ?? 0.10) / 100.0;
        $acceptancePct  = (float)($charges['acceptance_commission_pct'] ?? 0.15) / 100.0;
        $swiftFee       = (float)($charges['swift_charges'] ?? 6500);

        $openingCommission = round($lcPrincipalLkr * $openingCommPct);
        $stampDuty         = round($lcPrincipalLkr * $stampDutyPct);
        $acceptanceComm    = round($lcPrincipalLkr * $acceptancePct);
        $totalBankFees     = $openingCommission + $stampDuty + $acceptanceComm + $swiftFee;

        // 4. Port, Clearing & Logistics Expenses
        $wharfage   = (float)($charges['port_wharfage'] ?? 45000);
        $chaFee     = (float)($charges['clearing_agent_fee'] ?? 35000);
        $demurrage  = (float)($charges['demurrage_est'] ?? 0);
        $transport  = (float)($charges['transport_to_showroom'] ?? 25000);
        $dmtFee     = (float)($charges['dmt_inspection_fee'] ?? 15000);
        $totalPortClearing = $wharfage + $chaFee + $demurrage + $transport + $dmtFee;

        // 5. Total Net Landed Cost
        $totalLandedCost = $totalVehiclePurchaseLkr + $totalBankFees + $totalCustomsTax + $totalPortClearing;

        return [
            'currency' => $currency,
            'lc_invoice_foreign' => $lcInvoiceForeign,
            'is_partial_lc' => $isPartialLC,
            'outside_balance_foreign' => $outsideBalanceForeign,
            'bank_exchange_rate' => $effectiveBankRate,
            'lc_principal_lkr' => $lcPrincipalLkr,
            'outside_balance_lkr' => $outsideBalanceLkr,
            'total_vehicle_purchase_lkr' => $totalVehiclePurchaseLkr,
            'bank_charges' => [
                'opening_commission' => $openingCommission,
                'swift_fee' => $swiftFee,
                'stamp_duty' => $stampDuty,
                'acceptance_commission' => $acceptanceComm,
                'total_bank_fees' => $totalBankFees
            ],
            'port_logistics' => [
                'port_wharfage' => $wharfage,
                'clearing_agent_fee' => $chaFee,
                'demurrage' => $demurrage,
                'transport_to_showroom' => $transport,
                'dmt_inspection_fee' => $dmtFee,
                'total_port_clearing' => $totalPortClearing
            ],
            'total_customs_tax' => $totalCustomsTax,
            'total_landed_cost' => $totalLandedCost,
            'cost_breakdown_percentages' => [
                'vehicle_purchase_pct' => ($totalLandedCost > 0) ? round(($totalVehiclePurchaseLkr / $totalLandedCost) * 100, 1) : 0,
                'customs_tax_pct' => ($totalLandedCost > 0) ? round(($totalCustomsTax / $totalLandedCost) * 100, 1) : 0,
                'bank_fees_pct' => ($totalLandedCost > 0) ? round(($totalBankFees / $totalLandedCost) * 100, 1) : 0,
                'port_clearing_pct' => ($totalLandedCost > 0) ? round(($totalPortClearing / $totalLandedCost) * 100, 1) : 0
            ]
        ];
    }
}
