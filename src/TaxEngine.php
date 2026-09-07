<?php
/**
 * TaxEngine.php
 * Computes Sri Lanka Customs taxes supporting both:
 * 1. 'official_cusdec' (Matches official ASYCUDA CUSDEC Declaration Box 47 at Sri Lanka Customs)
 * 2. 'commercial_compound' (Matches Commercial Compounded Quotation format)
 */

class TaxEngine {
    private array $tariffs;
    private array $settings;

    public function __construct(array $tariffs) {
        $this->tariffs = $tariffs;
        $this->settings = $tariffs['settings'] ?? [];
    }

    /**
     * Look up gazette rate, HS code, and tier for a given category & capacity
     */
    public function resolveTariff(string $categoryId, float $capacity): array {
        $categories = $this->tariffs['gazette']['categories'] ?? [];
        foreach ($categories as $cat) {
            if ($cat['id'] === $categoryId) {
                $tiers = $cat['tiers'] ?? [];
                foreach ($tiers as $tier) {
                    $minCap = (float)($tier['min_kw'] ?? $tier['min_cc'] ?? 0);
                    $maxCap = (float)($tier['max_kw'] ?? $tier['max_cc'] ?? 99999);
                    if ($capacity >= $minCap && $capacity <= $maxCap) {
                        return [
                            'category_id' => $cat['id'],
                            'category_name' => $cat['name'],
                            'fuel_type' => $cat['fuel_type'],
                            'unit' => $cat['unit'],
                            'rate_per_unit' => (float)$tier['rate_per_unit'],
                            'min_duty' => (float)($tier['min_duty'] ?? 0),
                            'hs_code' => $tier['hs_code']
                        ];
                    }
                }
            }
        }

        // Dynamic Fallback default based on category
        $fallbackHs = '8703.40.35';
        if (strpos($categoryId, 'petrol_conventional') !== false) $fallbackHs = '8703.22.38';
        elseif (strpos($categoryId, 'diesel') !== false) $fallbackHs = '8703.32.28';
        elseif (strpos($categoryId, 'electric') !== false) $fallbackHs = '8703.80.22';
        elseif (strpos($categoryId, 'bus') !== false) $fallbackHs = '8702.10.21';
        elseif (strpos($categoryId, 'truck') !== false) $fallbackHs = '8704.21.21';
        elseif (strpos($categoryId, 'double_cab') !== false) $fallbackHs = '8704.21.51';

        return [
            'category_id' => $categoryId,
            'category_name' => 'General Vehicle',
            'fuel_type' => 'petrol',
            'unit' => 'cc',
            'rate_per_unit' => 3450.0,
            'min_duty' => 0.0,
            'hs_code' => $fallbackHs
        ];
    }

    /**
     * Compute Customs Taxes
     */
    public function calculateTaxes(
        float $cifLkr,
        string $categoryId,
        float $capacity, // cc for ICE/Hybrid, kW for EV
        string $formulaMode = 'official_cusdec', // 'official_cusdec' or 'commercial_compound'
        ?float $customCidRate = null,
        ?float $customSurRate = null,
        ?float $customPalRate = null,
        ?float $customVatRate = null,
        ?float $customSslRate = null,
        ?float $customXidRate = null,
        ?float $customLuxuryThreshold = null,
        ?float $customLuxuryRate = null
    ): array {
        $cidRate = $customCidRate ?? (float)($this->settings['default_cid_rate'] ?? 30.0);
        $surRate = $customSurRate ?? (float)($this->settings['default_sur_rate'] ?? 50.0);
        $palRate = $customPalRate ?? (float)($this->settings['default_pal_rate'] ?? 10.0);
        $vatRate = $customVatRate ?? (float)($this->settings['default_vat_rate'] ?? 18.0);
        $sslRate = $customSslRate ?? (float)($this->settings['default_ssl_rate'] ?? 2.5);
        $velFee  = (float)($this->settings['default_vel_fee'] ?? 15000);
        $comFee  = (float)($this->settings['default_com_fee'] ?? 4000);

        $tariff = $this->resolveTariff($categoryId, $capacity);
        $xidUnitRate = $customXidRate ?? $tariff['rate_per_unit'];

        // 1. CID (Customs Import Duty)
        $cidTaxBase = $cifLkr;
        $cidAmount  = (int)ceil($cidTaxBase * ($cidRate / 100.0));

        // 2. SUR (50% Surcharge on CID)
        $surTaxBase = $cidAmount;
        $surAmount  = (int)ceil($surTaxBase * ($surRate / 100.0));

        // 3. XID (Excise Duty Special Provisions)
        $unitType = $tariff['unit'] ?? 'cc';
        if ($unitType === 'unit') {
            $xidTaxBase = 1;
            $calculatedXid = (int)round($xidUnitRate);
        } elseif ($unitType === 'seat') {
            $xidTaxBase = ($capacity > 0) ? $capacity : 29; // default seats if 0
            $calculatedXid = (int)round($xidTaxBase * $xidUnitRate);
        } else {
            $xidTaxBase = $capacity;
            $calculatedXid = (int)round($xidTaxBase * $xidUnitRate);
        }
        $xidAmount = max($calculatedXid, (int)$tariff['min_duty']);

        // 4. PAL (Port and Airport Development Levy: 10% standard of CIF)
        $palTaxBase = $cifLkr;
        $palAmount  = ($palRate > 0) ? (int)round($palTaxBase * ($palRate / 100.0)) : 0;

        // 5. Luxury Tax (LXT - Front-end tax applied on luxury excess CIF)
        $fuelType = $tariff['fuel_type'] ?? 'petrol';
        $thresholds = $this->settings['luxury_tax_thresholds'] ?? [
            'petrol' => 5000000,
            'diesel' => 6000000,
            'hybrid_petrol' => 5500000,
            'phev_petrol' => 5500000,
            'hybrid_diesel' => 6500000,
            'dhev_diesel' => 6500000,
            'electric' => 12000000
        ];
        $rates = $this->settings['luxury_tax_rates'] ?? [
            'petrol' => 100.0,
            'diesel' => 120.0,
            'hybrid_petrol' => 80.0,
            'phev_petrol' => 80.0,
            'hybrid_diesel' => 90.0,
            'dhev_diesel' => 90.0,
            'electric' => 60.0
        ];

        $threshold = $customLuxuryThreshold ?? ($thresholds[$fuelType] ?? 5000000);
        $luxuryTaxRate = $customLuxuryRate ?? ($rates[$fuelType] ?? 100.0);
        $excessCif = max(0.0, $cifLkr - $threshold);
        $luxuryTaxAmount = ($excessCif > 0) ? (int)round($excessCif * ($luxuryTaxRate / 100.0), 0, PHP_ROUND_HALF_UP) : 0;
        $lxtTaxBase = $excessCif;

        // 6. Base Calculation & Compounding (ASYCUDA Cascade: Base = CIF + CID + SUR + XID + PAL + LXT)
        if ($formulaMode === 'commercial_compound') {
            // Mode 2: Commercial Compounded Quotation format
            // SSCL Base = (CIF x 1.10) + Total CID + Excise + PAL + Luxury Tax
            $ssclBase = ($cifLkr * 1.10) + $cidAmount + $surAmount + $xidAmount + $palAmount + $luxuryTaxAmount;
            $sslAmount = (int)round($ssclBase * ($sslRate / 100.0), 0, PHP_ROUND_HALF_UP);

            // VAT Base = SSCL Base + SSCL Amount
            $vatTaxBase = $ssclBase + $sslAmount;
            $vatAmount  = (int)round($vatTaxBase * ($vatRate / 100.0), 0, PHP_ROUND_HALF_UP);
            $statutoryBase = $ssclBase;
        } else {
            // Mode 1: Official Sri Lanka Customs CUSDEC (ASYCUDA)
            // Statutory Base = CIF + CID + SUR + XID + PAL + LXT
            $statutoryBase = (int)round($cifLkr) + $cidAmount + $surAmount + $xidAmount + $palAmount + $luxuryTaxAmount;
            $vatTaxBase = $statutoryBase;
            $vatAmount  = (int)ceil($vatTaxBase * ($vatRate / 100.0));
            $sslTaxBase = $statutoryBase;
            $sslAmount  = (int)round($sslTaxBase * ($sslRate / 100.0));
        }

        // Total Customs Tax Payable (Sum of all payable lines)
        $totalCustomsTax = $cidAmount + $surAmount + $xidAmount + $palAmount + $vatAmount + $sslAmount + $luxuryTaxAmount + (int)$velFee + (int)$comFee;

        return [
            'formula_mode' => $formulaMode,
            'formula_label' => ($formulaMode === 'commercial_compound') ? 'Commercial Compounded Quotation Standard' : 'Official Port CUSDEC Standard (ASYCUDA)',
            'tariff_info' => $tariff,
            'gazette_number' => $this->tariffs['gazette']['current_gazette_number'] ?? '2421/44',
            'cif_lkr' => $cifLkr,
            'statutory_base' => $statutoryBase,
            'taxes' => [
                'CID' => [
                    'code' => 'CID',
                    'name' => 'Customs Import Duty',
                    'tax_base' => $cidTaxBase,
                    'rate_str' => $cidRate . '%',
                    'rate_val' => $cidRate,
                    'amount' => $cidAmount
                ],
                'SUR' => [
                    'code' => 'SUR',
                    'name' => 'Customs Duty Surcharge',
                    'tax_base' => $surTaxBase,
                    'rate_str' => $surRate . '%',
                    'rate_val' => $surRate,
                    'amount' => $surAmount
                ],
                'XID' => [
                    'code' => 'XID',
                    'name' => 'Excise Duty (Special Provisions)',
                    'tax_base' => $xidTaxBase,
                    'rate_str' => 'Rs. ' . number_format($xidUnitRate) . '/' . $tariff['unit'],
                    'rate_val' => $xidUnitRate,
                    'amount' => $xidAmount
                ],
                'PAL' => [
                    'code' => 'PAL',
                    'name' => 'Port & Airport Development Levy',
                    'tax_base' => $palTaxBase,
                    'rate_str' => $palRate . '%',
                    'rate_val' => $palRate,
                    'amount' => $palAmount,
                    'is_in_base' => true
                ],
                'VAT' => [
                    'code' => 'VAT',
                    'name' => 'Value Added Tax',
                    'tax_base' => $vatTaxBase,
                    'rate_str' => $vatRate . '%',
                    'rate_val' => $vatRate,
                    'amount' => $vatAmount
                ],
                'SSL' => [
                    'code' => 'SSL',
                    'name' => 'Social Security Contribution Levy',
                    'tax_base' => ($formulaMode === 'commercial_compound') ? $statutoryBase : $sslTaxBase,
                    'rate_str' => $sslRate . '%',
                    'rate_val' => $sslRate,
                    'amount' => $sslAmount
                ],
                'LXT' => [
                    'code' => 'LXT',
                    'name' => 'Luxury Tax (Finance Act)',
                    'tax_base' => $excessCif,
                    'rate_str' => ($excessCif > 0) ? $luxuryTaxRate . '%' : 'Exempt',
                    'threshold' => $threshold,
                    'rate_val' => $luxuryTaxRate,
                    'amount' => $luxuryTaxAmount
                ],
                'VEL' => [
                    'code' => 'VEL',
                    'name' => 'Vehicle Emission / Entry Levy',
                    'tax_base' => 1,
                    'rate_str' => 'Rs. ' . number_format($velFee) . '/UN',
                    'rate_val' => $velFee,
                    'amount' => $velFee
                ],
                'COM' => [
                    'code' => 'COM/EXAM/SEL',
                    'name' => 'Customs Processing & Computer Fee',
                    'tax_base' => 1,
                    'rate_str' => 'Fixed Fee',
                    'rate_val' => $comFee,
                    'amount' => $comFee
                ]
            ],
            'total_customs_tax' => $totalCustomsTax
        ];
    }
}
