<?php
/**
 * index.php
 * Modernized FinTech Dashboard: Sri Lanka Vehicle Import LC & Customs Tax System
 * Clean, spacious, tabbed layout with live rates and dynamic search.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/src/GazetteEngine.php';

$tariffs = Storage::getTariffs();
$presets = $tariffs['vehicle_presets'] ?? [];
$settings = $tariffs['settings'] ?? [];
$categories = $tariffs['gazette']['categories'] ?? [];
$exchangeRates = $settings['exchange_rates'] ?? [];

$gazetteEngine = new GazetteEngine();
$gazetteInfo = $gazetteEngine->getGazettes();
$activeGazette = $gazetteInfo['current_active'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Vehicle Import LC & Customs Tax System</title>
  <!-- Bootstrap 5 CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- iziToast CDN -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/css/iziToast.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>
    window.VEHICLE_PRESETS = <?= json_encode($presets) ?>;
  </script>
</head>
<body>

  <!-- Modern Top Navigation Bar -->
  <nav class="navbar navbar-expand-lg navbar-dark navbar-custom py-3 no-print">
    <div class="container-fluid px-4">
      <a class="navbar-brand navbar-brand-custom text-white" href="index.php">
        <span class="d-inline-flex align-items-center justify-content-center bg-primary rounded-3 text-white p-2" style="width: 38px; height: 38px;">
          <i class="bi bi-shield-check fs-5"></i>
        </span>
        <div class="lh-1">
          <div class="fw-bold fs-6 text-white">Vehicle Import Tax Engine</div>
          <small class="text-light opacity-75" style="font-size: 11.5px; letter-spacing: 0.2px;">Sri Lanka Customs & LC Valuation</small>
        </div>
      </a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navContent">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navContent">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0 gap-2 align-items-center">
          <li class="nav-item">
            <a class="nav-link active" href="index.php"><i class="bi bi-calculator"></i> Calculator</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="history.php"><i class="bi bi-clock-history"></i> Assessment History</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="settings.php"><i class="bi bi-gear"></i> Gazette & Rates</a>
          </li>
          <li class="nav-item ms-lg-2">
            <button id="btn_quick_sync_rates" class="btn btn-outline-info btn-sm px-3 text-white fw-semibold rounded-pill" title="Fetch latest foreign exchange rates from live market feed">
              <i class="bi bi-arrow-repeat"></i> Sync Live Rates
            </button>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Live Rate Ticker & Active Gazette Notification Bar -->
  <div class="rate-ticker-bar py-2 px-4 no-print">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div class="d-flex align-items-center gap-3">
        <span class="badge bg-danger rounded-pill px-2.5 py-1 text-uppercase" style="font-size: 10px;"><i class="bi bi-broadcast"></i> Live Rates</span>
        <span><strong>1 JPY:</strong> Rs. <span id="ticker_jpy"><?= number_format($exchangeRates['JPY_TO_LKR_CUSTOMS'] ?? 2.0483, 4) ?></span></span>
        <span class="text-secondary opacity-50">|</span>
        <span><strong>1 USD:</strong> Rs. <span id="ticker_usd"><?= number_format($exchangeRates['USD_TO_LKR_CUSTOMS'] ?? 327.81, 2) ?></span></span>
        <span class="text-secondary opacity-50">|</span>
        <span><strong>1 EUR:</strong> Rs. <span id="ticker_eur"><?= number_format($exchangeRates['EUR_TO_LKR_CUSTOMS'] ?? 380.16, 2) ?></span></span>
        <span class="text-muted ms-1" style="font-size: 11px;">(Synced: <span id="ticker_synced_at"><?= htmlspecialchars($exchangeRates['last_synced_at'] ?? 'Auto-Loaded') ?></span>)</span>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge bg-success rounded-pill px-2.5 py-1 text-uppercase" style="font-size: 10px;"><i class="bi bi-newspaper"></i> Gazette</span>
        <span class="fw-semibold text-warning" id="active_gazette_display"><?= htmlspecialchars($activeGazette) ?></span>
        <span class="badge bg-primary rounded-pill" style="font-size: 10px;">ACTIVE</span>
      </div>
    </div>
  </div>

  <!-- Main Container -->
  <div class="container-fluid px-4 py-4">
    
    <!-- Top Summary KPI Row -->
    <div class="row g-3 mb-4">
      <div class="col-md-3">
        <div class="kpi-card-modern">
          <div class="kpi-label"><i class="bi bi-cash-stack text-primary"></i> Assessed CIF (LKR)</div>
          <div class="kpi-val text-primary" id="kpi_cif_lkr">Rs. 0</div>
          <div class="mt-2" id="kpi_case_badge">
            <span class="badge bg-light text-muted border">Awaiting Input</span>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="kpi-card-modern">
          <div class="kpi-label"><i class="bi bi-file-earmark-spreadsheet text-danger"></i> Total Customs Duty (CUSDEC)</div>
          <div class="kpi-val text-danger" id="kpi_customs_tax">Rs. 0</div>
          <small class="text-muted" id="kpi_tax_ratio">0% of CIF</small>
        </div>
      </div>
      <div class="col-md-3">
        <div class="kpi-card-modern">
          <div class="kpi-label"><i class="bi bi-bank text-success"></i> Total Landed Cost (Post-LC)</div>
          <div class="kpi-val text-success" id="kpi_landed_cost">Rs. 0</div>
          <small class="text-muted">Purchase + Duty + Port</small>
        </div>
      </div>
      <div class="col-md-3">
        <div class="kpi-card-modern">
          <div class="kpi-label"><i class="bi bi-shield-check text-info"></i> Import Eligibility Status</div>
          <div class="kpi-val fs-6 mt-1 text-dark" id="kpi_age_status">
            <span class="badge bg-success text-white py-1.5 px-3 rounded-pill">🟢 Ready for Calculation</span>
          </div>
          <small class="text-muted d-block mt-1" id="kpi_age_text">Select or enter vehicle</small>
        </div>
      </div>
    </div>

    <!-- Alert Banners -->
    <div id="age_alert_banner" class="alert alert-warning border-warning d-none mb-3 shadow-sm rounded-3" role="alert">
      <div class="d-flex align-items-center">
        <i class="bi bi-exclamation-octagon-fill fs-4 me-3 text-warning"></i>
        <div class="small">
          <strong class="d-block text-dark">Import Age Limit Compliance Notice:</strong>
          <span id="age_alert_text">Vehicle age exceeds standard limit.</span>
        </div>
      </div>
    </div>

    <div id="valuation_alert_banner" class="alert d-none mb-4 shadow-sm rounded-3" role="alert">
      <div class="d-flex align-items-center">
        <i id="valuation_alert_icon" class="bi fs-4 me-3"></i>
        <div class="small">
          <strong id="valuation_alert_title" class="d-block">Valuation Status</strong>
          <span id="valuation_alert_text">Status description</span>
        </div>
      </div>
    </div>

    <!-- Main Workspace Layout -->
    <div class="row g-4">
      
      <!-- Left Column: Input Form Card with Clean Tabs -->
      <div class="col-lg-5">
        <div class="card card-modern h-100">
          
          <div class="card-modern-header">
            <div>
              <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-sliders text-primary me-1"></i> Vehicle Parameters</h5>
              <small class="text-muted">Configure vehicle details & CIF valuation</small>
            </div>
            <!-- Clean Input Mode Tabs -->
            <ul class="nav nav-pills nav-pills-modern" id="inputTab" role="tablist">
              <li class="nav-item" role="presentation">
                <button class="nav-link active" id="basic-tab" data-bs-toggle="pill" data-bs-target="#tab-basic" type="button" role="tab">
                  <i class="bi bi-car-front"></i> Basic
                </button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" id="advanced-tab" data-bs-toggle="pill" data-bs-target="#tab-advanced" type="button" role="tab">
                  <i class="bi bi-gear"></i> Advanced
                </button>
              </li>
            </ul>
          </div>

          <div class="card-body p-4">
            
            <!-- Live Vehicle Database Search & Auto-Fill -->
            <div class="mb-4 position-relative">
              <label class="form-label fw-bold small text-muted text-uppercase d-flex justify-content-between align-items-center mb-1.5">
                <span><i class="bi bi-search text-primary"></i> Smart Vehicle Search</span>
                <span class="badge bg-light text-muted border" style="font-size: 10.5px;">Make, Model, Chassis</span>
              </label>
              <div class="input-group shadow-sm">
                <span class="input-group-text bg-white text-primary border-end-0 py-2.5 px-3"><i class="bi bi-search"></i></span>
                <input type="text" id="vehicle_search_input" class="form-control border-start-0 ps-1 fw-semibold py-2.5" placeholder="Type vehicle (e.g. Aqua, Vezel, Raize, BYD, Prado, Coaster...)" autocomplete="off">
                <button class="btn btn-outline-secondary border-start-0 px-3" type="button" id="btn_clear_vehicle_search" title="Clear selection">
                  <i class="bi bi-x-lg"></i>
                </button>
              </div>

              <!-- Live Autocomplete Search Results Dropdown -->
              <div id="vehicle_search_results" class="list-group position-absolute w-100 shadow-lg d-none mt-1" style="z-index: 1050; max-height: 300px; overflow-y: auto;">
                <!-- Dynamically populated via AJAX -->
              </div>
            </div>

            <!-- Tab Content Area -->
            <div class="tab-content" id="inputTabContent">
              
              <!-- Tab 1: Basic Parameters -->
              <div class="tab-pane fade show active" id="tab-basic" role="tabpanel">
                
                <!-- Vehicle Name & Chassis -->
                <div class="row g-2 mb-3">
                  <div class="col-md-5">
                    <label class="form-label small fw-bold text-muted">Vehicle Model / Name</label>
                    <input type="text" id="vehicle_name" class="form-control live-calc-input fw-semibold" placeholder="e.g. Toyota Aqua">
                  </div>
                  <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted">Chassis / Frame No</label>
                    <input type="text" id="chassis_no" class="form-control live-calc-input fw-semibold" placeholder="e.g. 6AA-MXPK11">
                  </div>
                  <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Mfg. Year</label>
                    <select id="manufacture_year" class="form-select live-calc-input fw-semibold">
                      <option value="2026">2026</option>
                      <option value="2025">2025</option>
                      <option value="2024" selected>2024</option>
                      <option value="2023">2023</option>
                      <option value="2022">2022</option>
                      <option value="2021">2021</option>
                      <option value="2020">2020</option>
                      <option value="2019">2019</option>
                      <option value="2018">2018</option>
                      <option value="2017">2017</option>
                      <option value="2016">2016</option>
                      <option value="2015">2015</option>
                    </select>
                  </div>
                </div>

                <!-- Category & Capacity -->
                <div class="row g-2 mb-3">
                  <div class="col-md-7">
                    <label class="form-label small fw-bold text-muted">HS Classification & Category</label>
                    <select id="category_id" class="form-select live-calc-input fw-semibold">
                      <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat['id']) ?>">
                          <?= htmlspecialchars($cat['name']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-5">
                    <label class="form-label small fw-bold text-muted" id="capacity_help">Displacement (cc)</label>
                    <div class="input-group">
                      <input type="number" id="capacity" class="form-control live-calc-input fw-semibold" list="common_capacity_list" placeholder="e.g. 1496">
                      <span class="input-group-text fw-bold text-muted" id="capacity_unit_label">cc</span>
                    </div>
                    <datalist id="common_capacity_list">
                      <option value="658">658 cc (Kei Car / Wagon R)</option>
                      <option value="996">996 cc (1.0L Turbo / Raize)</option>
                      <option value="1197">1197 cc (1.2L Petrol / Swift)</option>
                      <option value="1496">1496 cc (1.5L Hybrid / Aqua / Vezel)</option>
                      <option value="1798">1798 cc (1.8L Hybrid / Prius)</option>
                      <option value="1998">1998 cc (2.0L Petrol / RAV4)</option>
                      <option value="2755">2755 cc (2.8L Diesel / Prado)</option>
                      <option value="29">29 Seats (Commercial Bus)</option>
                      <option value="14">14 Seats (Passenger Van)</option>
                      <option value="150">150 kW (Electric SUV / BYD)</option>
                    </datalist>
                  </div>
                </div>

                <!-- Workflow Selector (Direct CIF vs Full Auction Valuation) -->
                <div class="mb-3">
                  <label class="form-label small fw-bold text-muted text-uppercase">Valuation Input Mode</label>
                  <div class="btn-group w-100 shadow-sm" role="group">
                    <input type="radio" class="btn-check" name="calc_mode_radio" id="mode_direct" value="direct_cif" checked>
                    <label class="btn btn-outline-primary fw-semibold btn-sm py-2" for="mode_direct">
                      <i class="bi bi-lightning-charge"></i> Direct CIF Mode
                    </label>
                    <input type="radio" class="btn-check" name="calc_mode_radio" id="mode_valuation" value="full_valuation">
                    <label class="btn btn-outline-primary fw-semibold btn-sm py-2" for="mode_valuation">
                      <i class="bi bi-calculator"></i> Auction LC Valuation
                    </label>
                  </div>
                  <input type="hidden" id="calc_mode" value="direct_cif">
                </div>

                <!-- Direct CIF Panel (Supports Multi-Currency JPY, USD, EUR, GBP, LKR) -->
                <div id="direct_cif_panel" class="p-3 bg-light rounded-3 border mb-3">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <label class="form-label fw-bold text-primary mb-0">
                      <i class="bi bi-cash-coin"></i> Declared CIF Invoice Value
                    </label>
                    <span class="badge bg-primary text-white" id="direct_cif_rate_badge">1 JPY = Rs. <?= number_format($exchangeRates['JPY_TO_LKR_CUSTOMS'] ?? 2.0483, 4) ?></span>
                  </div>
                  <div class="row g-2 mt-1">
                    <div class="col-md-4">
                      <select id="direct_cif_currency" class="form-select form-select-lg live-calc-input fw-semibold">
                        <option value="JPY" selected>JPY (¥)</option>
                        <option value="USD">USD ($)</option>
                        <option value="EUR">EUR (€)</option>
                        <option value="GBP">GBP (£)</option>
                        <option value="LKR">LKR (Rs.)</option>
                      </select>
                    </div>
                    <div class="col-md-8">
                      <div class="input-group input-group-lg">
                        <span class="input-group-text fw-bold bg-white" id="direct_cif_symbol">¥</span>
                        <input type="number" id="cif_lkr" class="form-control live-calc-input fw-bold fs-4 text-primary" placeholder="e.g. 2850000">
                      </div>
                    </div>
                  </div>
                  <div class="d-flex justify-content-between align-items-center mt-2 small text-muted">
                    <span>Customs Base: <strong class="text-dark" id="direct_cif_lkr_converted">Rs. 0 LKR</strong></span>
                    <span style="font-size: 11px;">Auto-converted to LKR</span>
                  </div>
                </div>

                <!-- Full Valuation Panel (Hidden by default) -->
                <div id="full_valuation_panel" class="p-3 bg-light rounded-3 border mb-3 d-none">
                  <h6 class="fw-bold text-primary mb-2 small text-uppercase"><i class="bi bi-box-seam"></i> Auction Parameters</h6>
                  
                  <div class="row g-2 mb-2">
                    <div class="col-md-8">
                      <label class="form-label small fw-bold">Website / Declared LC Price</label>
                      <input type="number" id="website_price" class="form-control live-calc-input" placeholder="e.g. 2850000">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label small fw-bold">Currency</label>
                      <select id="currency" class="form-select live-calc-input">
                        <option value="JPY" selected>JPY (¥)</option>
                        <option value="USD">USD ($)</option>
                        <option value="EUR">EUR (€)</option>
                        <option value="GBP">GBP (£)</option>
                      </select>
                    </div>
                  </div>

                  <div class="row g-2 mb-2">
                    <div class="col-md-6">
                      <label class="form-label small fw-bold">Vehicle Condition</label>
                      <select id="is_used" class="form-select live-calc-input">
                        <option value="true" selected>Used / Reconditioned (85%)</option>
                        <option value="false">Brand New (100%)</option>
                      </select>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label small fw-bold">Customs Exchange Rate</label>
                      <input type="number" step="0.0001" id="customs_exchange_rate" class="form-control live-calc-input" value="<?= $exchangeRates['JPY_TO_LKR_CUSTOMS'] ?? 2.0483 ?>">
                    </div>
                  </div>

                  <div class="row g-2">
                    <div class="col-md-6">
                      <label class="form-label small fw-bold">Freight (USD)</label>
                      <input type="number" step="0.01" id="freight_usd" class="form-control live-calc-input" placeholder="e.g. 600.82">
                    </div>
                    <div class="col-md-6">
                      <label class="form-label small fw-bold">Marine Insurance (USD)</label>
                      <input type="number" step="0.01" id="insurance_usd" class="form-control live-calc-input" placeholder="e.g. 50.00">
                    </div>
                  </div>
                </div>

              </div>

              <!-- Tab 2: Advanced Options (Floor Benchmarks & Partial LC) -->
              <div class="tab-pane fade" id="tab-advanced" role="tabpanel">
                
                <!-- Formula Mode Switcher -->
                <div class="mb-3 p-3 bg-light rounded-3 border">
                  <label class="form-label fw-bold small text-muted text-uppercase mb-2">
                    <i class="bi bi-gear-wide-connected text-primary"></i> Statutory Formula Standard
                  </label>
                  <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="formula_mode_radio" id="formula_cusdec" value="official_cusdec" checked>
                    <label class="btn btn-outline-dark fw-semibold btn-sm py-2" for="formula_cusdec">
                      <i class="bi bi-file-earmark-check"></i> ASYCUDA CUSDEC Standard
                    </label>
                    <input type="radio" class="btn-check" name="formula_mode_radio" id="formula_commercial" value="commercial_compound">
                    <label class="btn btn-outline-dark fw-semibold btn-sm py-2" for="formula_commercial">
                      <i class="bi bi-diagram-3"></i> Commercial Quotation
                    </label>
                  </div>
                  <input type="hidden" id="formula_mode" value="official_cusdec">
                </div>

                <!-- Min/Max Customs Valuation Thresholds -->
                <div class="p-3 bg-light border rounded-3 mb-3">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-bold text-dark"><i class="bi bi-shield-lock text-primary"></i> Customs Floor Valuation Database</span>
                    <span class="badge bg-secondary" style="font-size: 10px;">Customs Floor</span>
                  </div>
                  <div class="row g-2">
                    <div class="col-md-6">
                      <label class="form-label small text-muted mb-1">Min Floor Benchmark (LKR)</label>
                      <input type="number" id="min_floor_cif_lkr" class="form-control form-control-sm live-calc-input fw-semibold" placeholder="e.g. 4,500,000">
                      <small class="text-muted" style="font-size: 11px;">Triggers uplift if invoice < floor</small>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label small text-muted mb-1">Max Ceiling Benchmark (LKR)</label>
                      <input type="number" id="max_threshold_cif_lkr" class="form-control form-control-sm live-calc-input fw-semibold" placeholder="e.g. 6,000,000">
                      <small class="text-muted" style="font-size: 11px;">Standard upper range</small>
                    </div>
                  </div>
                </div>

                <!-- Partial LC & Under-Valuation Settlement Panel -->
                <div class="p-3 bg-light rounded-3 border mb-3">
                  <div class="form-check form-switch mb-2">
                    <input class="form-check-input live-calc-input" type="checkbox" id="is_partial_lc">
                    <label class="form-check-label fw-bold text-dark" for="is_partial_lc">
                      <i class="bi bi-pie-chart"></i> Enable Partial LC / Under-Valuation Settlement
                    </label>
                  </div>
                  <div id="partial_lc_inputs" class="d-none mt-2">
                    <label class="form-label small fw-bold text-muted">Outside / Non-LC Settlement Amount (Foreign Currency)</label>
                    <div class="input-group">
                      <span class="input-group-text fw-bold" id="outside_currency_label">JPY</span>
                      <input type="number" id="outside_balance_foreign" class="form-control live-calc-input" placeholder="e.g. 500000">
                    </div>
                    <small class="text-muted" style="font-size: 11px;">Additional balance settled outside declared Bank LC.</small>
                  </div>
                </div>

                <!-- Bank LC Exchange Rate -->
                <div class="mb-3">
                  <label class="form-label small fw-bold text-muted">Commercial Bank LC Selling Rate (LKR)</label>
                  <input type="number" step="0.0001" id="bank_exchange_rate" class="form-control live-calc-input" value="<?= $exchangeRates['JPY_TO_LKR_BANK'] ?? 2.0811 ?>">
                  <small class="text-muted" style="font-size: 11px;">Rate used by bank to settle LC principal.</small>
                </div>

              </div>
            </div>

            <!-- Action Buttons -->
            <div class="d-flex gap-2 pt-2 border-top">
              <button type="button" id="save_assessment_btn" class="btn btn-success flex-grow-1 py-2.5 fw-semibold rounded-3 shadow-sm">
                <i class="bi bi-save"></i> Save Assessment
              </button>
              <button type="button" id="print_cusdec_btn" class="btn btn-outline-dark flex-grow-1 py-2.5 fw-semibold rounded-3">
                <i class="bi bi-printer"></i> Print Simulation Sheet
              </button>
            </div>

          </div>
        </div>
      </div>

      <!-- Right Column: Clean Hero Summary Card & Tabbed Output Views -->
      <div class="col-lg-7">
        
        <!-- Hero Tax Summary Card -->
        <div class="hero-tax-card mb-4">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <span class="badge bg-primary text-uppercase px-2.5 py-1 mb-2 rounded-pill" style="font-size: 11px;">Sri Lanka Customs Assessment</span>
              <div class="fs-6 text-light opacity-75">Total Customs Duties & Taxes Payable</div>
              <div class="display-6 fw-bold text-warning mt-1" id="hero_total_tax">Rs. 0</div>
            </div>
            <div class="text-end">
              <div class="fs-6 text-light opacity-75">Net Landed Cost</div>
              <div class="fs-3 fw-bold text-white mt-1" id="hero_total_landed">Rs. 0</div>
            </div>
          </div>

          <!-- Distribution progress bar -->
          <div class="mt-3">
            <div class="d-flex justify-content-between small opacity-75 mb-1.5" style="font-size: 12px;">
              <span><i class="bi bi-circle-fill text-primary me-1"></i> Vehicle Cost</span>
              <span><i class="bi bi-circle-fill text-danger me-1"></i> Customs Taxes</span>
              <span><i class="bi bi-circle-fill text-warning me-1"></i> Bank & Port</span>
            </div>
            <div class="progress progress-modern">
              <div id="bar_principal" class="progress-bar bg-primary" role="progressbar" style="width: 0%"></div>
              <div id="bar_tax" class="progress-bar bg-danger" role="progressbar" style="width: 0%"></div>
              <div id="bar_logistics" class="progress-bar bg-warning" role="progressbar" style="width: 0%"></div>
            </div>
          </div>
        </div>

        <!-- Output Switcher Tabs -->
        <div class="card card-modern">
          <div class="card-modern-header">
            <ul class="nav nav-pills nav-pills-modern" id="outputTab" role="tablist">
              <li class="nav-item" role="presentation">
                <button class="nav-link active" id="cusdec-view-tab" data-bs-toggle="pill" data-bs-target="#view-cusdec" type="button" role="tab">
                  <i class="bi bi-file-text"></i> Box 47 CUSDEC Declaration
                </button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" id="landed-view-tab" data-bs-toggle="pill" data-bs-target="#view-landed" type="button" role="tab">
                  <i class="bi bi-calculator"></i> Post-LC Landed Cost Breakdown
                </button>
              </li>
            </ul>
            <span class="badge bg-light text-muted border px-2 py-1" id="cusdec_gazette_info" style="font-size: 11px;">BUDGET 2025</span>
          </div>

          <div class="card-body p-4">
            
            <div class="tab-content" id="outputTabContent">
              
              <!-- View 1: Official CUSDEC Box 47 -->
              <div class="tab-pane fade show active" id="view-cusdec" role="tabpanel">
                <div class="cusdec-box mb-0">
                  <div class="cusdec-header">
                    <span><i class="bi bi-shield-check text-primary"></i> SRI LANKA CUSTOMS - BOX 47 (CALCULATION OF TAXES)</span>
                    <span class="text-muted" style="font-size: 11px;">ASYCUDA STANDARD</span>
                  </div>
                  <div class="table-responsive">
                    <table class="cusdec-table mb-0">
                      <thead>
                        <tr>
                          <th style="width: 18%">(1) Type</th>
                          <th style="width: 25%" class="text-end">(2) Tax Base (LKR)</th>
                          <th style="width: 25%" class="text-center">(3) Rate</th>
                          <th style="width: 25%" class="text-end">(4) Amount (LKR)</th>
                          <th style="width: 7%" class="text-center">(5) MP</th>
                        </tr>
                      </thead>
                      <tbody id="cusdec_table_body">
                        <!-- Dynamically populated -->
                      </tbody>
                      <tfoot>
                        <tr class="cusdec-total-row">
                          <td colspan="3" class="text-uppercase">TOTAL CUSTOMS DUTIES & TAXES PAYABLE</td>
                          <td class="text-end text-danger" id="cusdec_total_amount">Rs. 0</td>
                          <td class="text-center">1</td>
                        </tr>
                      </tfoot>
                    </table>
                  </div>
                </div>
              </div>

              <!-- View 2: Complete LC Landed Cost Breakdown -->
              <div class="tab-pane fade" id="view-landed" role="tabpanel">
                <div class="table-responsive">
                  <table class="table table-hover table-bordered align-middle mb-0" id="lc_breakdown_table">
                    <thead class="table-light">
                      <tr>
                        <th>Cost Component</th>
                        <th>Financial Description</th>
                        <th class="text-end">Amount (LKR)</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td class="fw-semibold"><i class="bi bi-currency-exchange text-primary me-1"></i> Declared LC Principal</td>
                        <td class="text-muted small">Paid to Exporter through Commercial Bank Letter of Credit</td>
                        <td class="text-end fw-bold" id="lc_val_principal">Rs. 0</td>
                      </tr>
                      <tr id="row_outside_balance" class="d-none table-warning">
                        <td class="fw-semibold"><i class="bi bi-wallet2 text-warning me-1"></i> Non-LC / Outside Balance</td>
                        <td class="text-muted small">Settled outside Bank LC (under-valuation balance)</td>
                        <td class="text-end fw-bold text-dark" id="lc_val_outside_balance">Rs. 0</td>
                      </tr>
                      <tr>
                        <td class="fw-semibold"><i class="bi bi-bank text-info me-1"></i> Bank Commissions & Charges</td>
                        <td class="text-muted small">LC opening commission, SWIFT, stamp duty & acceptance</td>
                        <td class="text-end fw-bold" id="lc_val_bank_fees">Rs. 0</td>
                      </tr>
                      <tr>
                        <td class="fw-semibold"><i class="bi bi-file-earmark-check text-danger me-1"></i> Total Customs Taxes</td>
                        <td class="text-muted small">Assessed Box 47 statutory taxes payable to Sri Lanka Customs</td>
                        <td class="text-end fw-bold text-danger" id="lc_val_customs_tax">Rs. 0</td>
                      </tr>
                      <tr>
                        <td class="fw-semibold"><i class="bi bi-truck text-warning me-1"></i> Port Handling & CHA Clearing</td>
                        <td class="text-muted small">Wharfage, CHA clearing fees, DMT inspection & transport</td>
                        <td class="text-end fw-bold" id="lc_val_port_clearing">Rs. 0</td>
                      </tr>
                    </tbody>
                    <tfoot class="table-dark fs-5">
                      <tr>
                        <th colspan="2">TOTAL POST-LC VEHICLE LANDED COST</th>
                        <th class="text-end text-warning" id="lc_val_total_landed">Rs. 0</th>
                      </tr>
                    </tfoot>
                  </table>
                </div>
              </div>

            </div>

          </div>
        </div>

      </div>

    </div>

  </div>

  <!-- Bootstrap JS & iziToast JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/js/iziToast.min.js"></script>
  <script src="assets/js/calculator.js"></script>
</body>
</html>
