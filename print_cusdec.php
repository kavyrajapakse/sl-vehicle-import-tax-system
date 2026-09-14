<?php
/**
 * print_cusdec.php
 * Official Printable CUSDEC Box 47 & LC Vehicle Landed Costing Sheet.
 * Includes Floor Valuation adjustments and Partial LC notes.
 */

date_default_timezone_set('Asia/Colombo');
require_once __DIR__ . '/config/db.php';

$assessment = null;
if (isset($_GET['id'])) {
    $assessment = Storage::getAssessmentById($_GET['id']);
} elseif (isset($_GET['data'])) {
    $assessment = json_decode($_GET['data'], true);
}

if (!$assessment) {
    die("No assessment data provided to print.");
}

$taxes = $assessment['taxes'] ?? [];
$landed = $assessment['landed_cost'] ?? [];
$valuation = $assessment['valuation'] ?? [];
$tariff = $taxes['tariff_info'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CUSDEC Assessment - <?= htmlspecialchars($assessment['vehicle_name'] ?? 'Vehicle') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    body {
      background: #fff;
      font-size: 13px;
      color: #000;
    }
    .print-container {
      max-width: 850px;
      margin: 20px auto;
      padding: 25px;
      border: 1px solid #ccc;
    }
    @media print {
      .print-container {
        border: none;
        padding: 0;
        margin: 0;
        max-width: 100%;
      }
      .no-print {
        display: none !important;
      }
    }
    .official-header {
      border-bottom: 2px solid #000;
      padding-bottom: 12px;
      margin-bottom: 20px;
    }
    .cusdec-box-print {
      border: 2px solid #000;
      font-family: 'Courier New', Courier, monospace;
      margin-bottom: 20px;
    }
    .cusdec-box-print table {
      width: 100%;
      border-collapse: collapse;
    }
    .cusdec-box-print th, .cusdec-box-print td {
      border: 1px solid #000;
      padding: 5px 8px;
    }
    .cusdec-box-print th {
      background: #f0f0f0;
    }
  </style>
</head>
<body>

  <div class="container my-3 no-print text-end" style="max-width: 850px;">
    <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer"></i> Print Sheet</button>
    <button onclick="window.close()" class="btn btn-outline-secondary btn-sm">Close</button>
  </div>

  <div class="print-container">
    
    <!-- Official Document Header -->
    <div class="official-header text-center">
      <h4 class="fw-bold mb-1 text-uppercase">SRI LANKA CUSTOMS - MOTOR VEHICLE TAX ASSESSMENT (Drafted Simulation)</h4>
      <div class="small fw-semibold text-muted">LETTER OF CREDIT (LC) & CUSTOMS DECLARATION COSTING ESTIMATE</div>
      <div class="small mt-1">Generated: <?= htmlspecialchars($assessment['created_at'] ?? date('Y-m-d h:i:s A')) ?> (Sri Lanka Time) | Ref: <?= htmlspecialchars($assessment['id'] ?? 'ASS-' . date('Ymd-His')) ?></div>
    </div>

    <!-- Valuation Under-Declaration Note if applicable -->
    <?php if (!empty($valuation['is_under_valued'])): ?>
      <div class="alert alert-warning py-2 mb-3 small border-dark">
        <strong>Customs Valuation Note:</strong> Declared CIF (Rs. <?= number_format($valuation['declared_cif_lkr'] ?? 0) ?>) is below the Customs Minimum Floor Price (Rs. <?= number_format($valuation['min_floor_cif_lkr'] ?? 0) ?>). Box 47 taxes have been assessed on the Customs Floor Valuation of <strong>Rs. <?= number_format($taxes['cif_lkr'] ?? 0) ?></strong>.
      </div>
    <?php endif; ?>

    <!-- Vehicle & Valuation Overview -->
    <?php
      $declaredCurrency = $valuation['currency'] ?? $valuation['direct_currency'] ?? $landed['foreign_currency'] ?? 'JPY';
      $declaredAmount = (float)($valuation['website_price'] ?? $valuation['direct_amount'] ?? $landed['foreign_invoice_amount'] ?? 0);
      $exchangeRateVal = (float)($valuation['customs_exchange_rate'] ?? $valuation['exchange_rate'] ?? 2.0483);
      $mfgYear = $assessment['manufacture_year'] ?? $valuation['mfg_year'] ?? 2024;
      $vehicleDisplayName = $assessment['vehicle_name'] ?? 'Vehicle';
      if (!empty($mfgYear) && preg_match('/\(\d{4}(?:-\d{4})?\)/', $vehicleDisplayName)) {
          $vehicleDisplayName = preg_replace('/\(\d{4}(?:-\d{4})?\)/', '(' . $mfgYear . ')', $vehicleDisplayName);
      }

      if ($declaredAmount <= 0 && !empty($taxes['cif_lkr'])) {
          if ($exchangeRateVal > 1.0 && $declaredCurrency !== 'LKR') {
              $declaredAmount = round((float)$taxes['cif_lkr'] / $exchangeRateVal);
          } else {
              $declaredAmount = (float)$taxes['cif_lkr'];
              $declaredCurrency = 'LKR';
          }
      }
    ?>
    <div class="row g-3 mb-4">
      <div class="col-7">
        <table class="table table-sm table-bordered mb-0">
          <tr>
            <th class="bg-light" style="width: 40%">Vehicle Description:</th>
            <td class="fw-bold"><?= htmlspecialchars($vehicleDisplayName) ?></td>
          </tr>
          <tr>
            <th class="bg-light">Year of Manufacture:</th>
            <td><span class="badge bg-secondary"><?= htmlspecialchars($mfgYear) ?></span></td>
          </tr>
          <tr>
            <th class="bg-light">Chassis / Frame No:</th>
            <td><code><?= htmlspecialchars($assessment['chassis_no'] ?? 'N/A') ?></code></td>
          </tr>
          <tr>
            <th class="bg-light">HS Classification:</th>
            <td><strong><?= htmlspecialchars($tariff['hs_code'] ?? '8703') ?></strong> (<?= htmlspecialchars($tariff['category_name'] ?? '') ?>)</td>
          </tr>
          <tr>
            <th class="bg-light">Capacity / Power:</th>
            <td><?= htmlspecialchars($tariff['unit'] === 'kW' ? ($valuation['capacity'] ?? '') . ' kW' : number_format($taxes['taxes']['XID']['tax_base'] ?? 0) . ' cc') ?></td>
          </tr>
        </table>
      </div>
      <div class="col-5">
        <table class="table table-sm table-bordered mb-0">
          <tr>
            <th class="bg-light" style="width: 45%">Statutory CIF (LKR):</th>
            <td class="fw-bold text-primary">Rs. <?= number_format($taxes['cif_lkr'] ?? 0) ?></td>
          </tr>
          <tr>
            <th class="bg-light">Customs Gazette:</th>
            <td><?= htmlspecialchars($taxes['gazette_number'] ?? '2026 Tariff Guide') ?></td>
          </tr>
          <tr>
            <th class="bg-light">Declared LC Value:</th>
            <td><strong><?= htmlspecialchars($declaredCurrency) ?></strong> <?= number_format($declaredAmount) ?></td>
          </tr>
          <tr>
            <th class="bg-light">Exchange Rate:</th>
            <td><?= ($declaredCurrency === 'LKR') ? '1.0000 (LKR Base)' : number_format($exchangeRateVal, 4) ?></td>
          </tr>
        </table>
      </div>
    </div>

    <!-- Official CUSDEC Box 47 -->
    <div class="cusdec-box-print">
      <div class="p-2 border-bottom fw-bold bg-light">
        BOX 47: CALCULATION OF TAXES (STATUTORY CUSDEC DECLARATION)
      </div>
      <table>
        <thead>
          <tr>
            <th style="width: 18%">(1) Type</th>
            <th style="width: 25%" class="text-end">(2) Tax Base (LKR)</th>
            <th style="width: 25%" class="text-center">(3) Rate</th>
            <th style="width: 25%" class="text-end">(4) Amount (LKR)</th>
            <th style="width: 7%" class="text-center">(5) MP</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          $taxList = ['CID', 'SUR', 'XID', 'PAL', 'VAT', 'SSL', 'LXT', 'VEL', 'COM'];
          foreach ($taxList as $key):
            if (!isset($taxes['taxes'][$key])) continue;
            $t = $taxes['taxes'][$key];
            if ($key === 'LXT' && ($t['amount'] ?? 0) <= 0) continue;
          ?>
            <tr>
              <td class="fw-bold"><?= htmlspecialchars($t['code']) ?></td>
              <td class="text-end"><?= is_numeric($t['tax_base']) ? number_format($t['tax_base']) : htmlspecialchars($t['tax_base']) ?></td>
              <td class="text-center"><?= htmlspecialchars($t['rate_str']) ?></td>
              <td class="text-end fw-bold"><?= number_format($t['amount']) ?></td>
              <td class="text-center">1</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr style="background: #f0f0f0; font-weight: bold;">
            <td colspan="3">TOTAL CUSTOMS DUTIES & TAXES PAYABLE</td>
            <td class="text-end text-danger" style="font-size: 14px;">Rs. <?= number_format($taxes['total_customs_tax'] ?? 0) ?></td>
            <td class="text-center">1</td>
          </tr>
        </tfoot>
      </table>
    </div>

    <!-- Post-LC Total Landed Cost Summary -->
    <h6 class="fw-bold text-uppercase border-bottom pb-1 mb-2">Post-LC Total Landed Cost Breakdown</h6>
    <table class="table table-sm table-bordered mb-4">
      <thead class="table-light">
        <tr>
          <th>Component</th>
          <th>Financial Description</th>
          <th class="text-end">Amount (LKR)</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><strong>1. Declared LC Principal Settlement</strong></td>
          <td>Foreign invoice settled via Commercial Bank LC Selling Rate</td>
          <td class="text-end fw-bold">Rs. <?= number_format($landed['lc_principal_lkr'] ?? 0) ?></td>
        </tr>
        <?php if (!empty($landed['is_partial_lc']) && ($landed['outside_balance_lkr'] ?? 0) > 0): ?>
          <tr class="table-warning">
            <td><strong>1b. Outside / Non-LC Settlement</strong></td>
            <td>Settled outside Bank LC (under-valuation balance)</td>
            <td class="text-end fw-bold">Rs. <?= number_format($landed['outside_balance_lkr'] ?? 0) ?></td>
          </tr>
        <?php endif; ?>
        <tr>
          <td><strong>2. Bank Financing Charges</strong></td>
          <td>Opening commission (0.25%), SWIFT, stamp duty & acceptance fees</td>
          <td class="text-end">Rs. <?= number_format($landed['bank_charges']['total_bank_fees'] ?? 0) ?></td>
        </tr>
        <tr>
          <td><strong>3. Sri Lanka Customs Duties</strong></td>
          <td>Total statutory CUSDEC Box 47 taxes payable to Customs</td>
          <td class="text-end fw-bold text-danger">Rs. <?= number_format($landed['total_customs_tax'] ?? 0) ?></td>
        </tr>
        <tr>
          <td><strong>4. Port Handling & Clearing</strong></td>
          <td>Wharfage, CHA clearing fees, DMT inspection and transport</td>
          <td class="text-end">Rs. <?= number_format($landed['port_logistics']['total_port_clearing'] ?? 0) ?></td>
        </tr>
        <tr class="table-dark fw-bold" style="font-size: 14px;">
          <td colspan="2">TOTAL POST-LC VEHICLE LANDED COST</td>
          <td class="text-end">Rs. <?= number_format($landed['total_landed_cost'] ?? 0) ?></td>
        </tr>
      </tbody>
    </table>

    <!-- Footer Disclaimer & Signature Block -->
    <div class="row pt-4 mt-4 border-top align-items-center">
      <div class="col-8 text-muted small" style="font-size: 11px;">
        <strong>Disclaimer:</strong> This document is a drafted simulation / costing estimate prepared for commercial Letter of Credit (LC) and vehicle landed cost planning. It is not an official tax assessment issued by Sri Lanka Customs.
      </div>
      <div class="col-4 text-center">
        <div>___________________________</div>
        <div class="mt-1 small fw-semibold text-muted">Prepared By / Importer</div>
      </div>
    </div>

  </div>

</body>
</html>
