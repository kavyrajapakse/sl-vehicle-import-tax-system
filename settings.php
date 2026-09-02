<?php
/**
 * settings.php
 * Dynamic Gazette, Tax Rates & Automated Currency Exchange Rate Configuration Manager.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/src/GazetteEngine.php';

$tariffs = Storage::getTariffs();
$gazetteEngine = new GazetteEngine();
$gazetteInfo = $gazetteEngine->getGazettes();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tariffs['gazette']['current_gazette_number'] = trim($_POST['gazette_number'] ?? '2421/44 OF 31.01.2025');
    $tariffs['settings']['default_cid_rate'] = (float)($_POST['cid_rate'] ?? 30.0);
    $tariffs['settings']['default_sur_rate'] = (float)($_POST['sur_rate'] ?? 50.0);
    $tariffs['settings']['default_pal_rate'] = (float)($_POST['pal_rate'] ?? 10.0);
    $tariffs['settings']['default_vat_rate'] = (float)($_POST['vat_rate'] ?? 18.0);
    $tariffs['settings']['default_ssl_rate'] = (float)($_POST['ssl_rate'] ?? 2.5);
    $tariffs['settings']['default_vel_fee']  = (float)($_POST['vel_fee'] ?? 15000);
    $tariffs['settings']['default_com_fee']  = (float)($_POST['com_fee'] ?? 4000);

    // Exchange Rates
    $tariffs['settings']['exchange_rates']['JPY_TO_LKR_CUSTOMS'] = (float)($_POST['jpy_customs'] ?? 2.1204);
    $tariffs['settings']['exchange_rates']['USD_TO_LKR_CUSTOMS'] = (float)($_POST['usd_customs'] ?? 304.50);
    $tariffs['settings']['exchange_rates']['JPY_TO_LKR_BANK']    = (float)($_POST['jpy_bank'] ?? 2.1550);
    $tariffs['settings']['exchange_rates']['USD_TO_LKR_BANK']    = (float)($_POST['usd_bank'] ?? 308.20);

    // Bank & Port Logistics
    $tariffs['settings']['default_bank_charges']['lc_opening_commission_pct'] = (float)($_POST['bank_opening_pct'] ?? 0.25);
    $tariffs['settings']['default_bank_charges']['swift_charges']             = (float)($_POST['bank_swift'] ?? 6500);
    $tariffs['settings']['default_bank_charges']['port_wharfage']             = (float)($_POST['port_wharfage'] ?? 45000);
    $tariffs['settings']['default_bank_charges']['clearing_agent_fee']        = (float)($_POST['cha_fee'] ?? 35000);

    Storage::saveTariffs($tariffs);
    $message = 'Settings & Gazette rates saved successfully!';
}

$settings = $tariffs['settings'] ?? [];
$rates = $settings['exchange_rates'] ?? [];
$charges = $settings['default_bank_charges'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gazette & Rates Configuration - Vehicle Import Tax</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <!-- iziToast CDN -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/css/iziToast.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-dark navbar-custom py-3 no-print">
    <div class="container-fluid px-4">
      <a class="navbar-brand navbar-brand-custom text-white" href="index.php">
        <i class="bi bi-shield-check text-primary fs-4"></i>
        <span>Sri Lanka Vehicle Import LC & Tax System</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navContent">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navContent">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0 gap-2">
          <li class="nav-item">
            <a class="nav-link" href="index.php"><i class="bi bi-calculator"></i> Calculator</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="history.php"><i class="bi bi-clock-history"></i> Assessment History</a>
          </li>
          <li class="nav-item">
            <a class="nav-link active" href="settings.php"><i class="bi bi-gear"></i> Gazette & Rates</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <div class="container px-4 py-4" style="max-width: 950px;">
    
    <?php if ($message): ?>
      <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- Gazette Registry & Live Gazette Feed Card -->
    <div class="card card-custom mb-4">
      <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
        <span><i class="bi bi-newspaper text-primary"></i> Sri Lanka Customs Gazette Registry</span>
        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newGazetteModal">
          <i class="bi bi-plus-lg"></i> Register New Gazette
        </button>
      </div>
      <div class="card-body p-4">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Gazette Number</th>
                <th>Title / Publication</th>
                <th>Effective Date</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($gazetteInfo['gazettes'] as $g): ?>
                <tr class="<?= !empty($g['is_active']) ? 'table-active fw-semibold' : '' ?>">
                  <td>
                    <span class="badge <?= !empty($g['is_active']) ? 'bg-primary' : 'bg-secondary' ?> fs-6">
                      <?= htmlspecialchars($g['gazette_number']) ?>
                    </span>
                    <?php if (!empty($g['is_new'])): ?>
                      <span class="badge bg-danger ms-1">NEW</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div><?= htmlspecialchars($g['title']) ?></div>
                    <small class="text-muted"><?= htmlspecialchars($g['description'] ?? '') ?></small>
                  </td>
                  <td><?= htmlspecialchars($g['effective_date']) ?></td>
                  <td>
                    <?php if (!empty($g['is_active'])): ?>
                      <span class="badge bg-success"><i class="bi bi-check-circle"></i> ACTIVE</span>
                    <?php else: ?>
                      <span class="badge bg-light text-dark border">Historical</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <?php if (empty($g['is_active'])): ?>
                      <button class="btn btn-outline-success btn-sm btn-activate-gazette" data-gazette="<?= htmlspecialchars($g['gazette_number']) ?>">
                        Activate
                      </button>
                    <?php else: ?>
                      <span class="text-muted small"><i class="bi bi-shield-fill-check text-success"></i> Current</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Main Settings Form -->
    <div class="card card-custom">
      <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold"><i class="bi bi-sliders"></i> Statutory Tax & Exchange Rates Configuration</h5>
        <!-- Sync Rates Button -->
        <button type="button" id="btn_sync_rates" class="btn btn-success btn-sm">
          <i class="bi bi-arrow-repeat"></i> Fetch & Sync Live FX Rates
        </button>
      </div>
      <div class="card-body p-4">
        
        <form method="POST" action="settings.php" id="settings_form">
          
          <!-- Gazette Number -->
          <div class="mb-4">
            <label class="form-label fw-bold">Active Gazette Identifier</label>
            <input type="text" id="gazette_number_input" name="gazette_number" class="form-control form-control-lg" value="<?= htmlspecialchars($tariffs['gazette']['current_gazette_number'] ?? '2421/44 OF 31.01.2025') ?>" required>
            <small class="text-muted">Appears in CUSDEC Box 44 & Box 47 header reports.</small>
          </div>

          <!-- Currency Exchange Rates -->
          <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
            <h6 class="fw-bold text-primary mb-0"><i class="bi bi-currency-exchange"></i> Currency Exchange Rates (to LKR)</h6>
            <small class="text-muted" id="rates_sync_badge">Last synced: <?= htmlspecialchars($rates['last_synced_at'] ?? 'Auto-Loaded') ?></small>
          </div>
          <div class="row g-3 mb-4">
            <div class="col-md-3">
              <label class="form-label small fw-bold">Customs Rate (JPY)</label>
              <input type="number" step="0.0001" id="rate_jpy_customs" name="jpy_customs" class="form-control fw-bold text-primary" value="<?= htmlspecialchars($rates['JPY_TO_LKR_CUSTOMS'] ?? 2.1204) ?>" required>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-bold">Customs Rate (USD)</label>
              <input type="number" step="0.01" id="rate_usd_customs" name="usd_customs" class="form-control fw-bold text-primary" value="<?= htmlspecialchars($rates['USD_TO_LKR_CUSTOMS'] ?? 304.50) ?>" required>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-bold">Bank Selling Rate (JPY)</label>
              <input type="number" step="0.0001" id="rate_jpy_bank" name="jpy_bank" class="form-control fw-bold text-success" value="<?= htmlspecialchars($rates['JPY_TO_LKR_BANK'] ?? 2.1550) ?>" required>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-bold">Bank Selling Rate (USD)</label>
              <input type="number" step="0.01" id="rate_usd_bank" name="usd_bank" class="form-control fw-bold text-success" value="<?= htmlspecialchars($rates['USD_TO_LKR_BANK'] ?? 308.20) ?>" required>
            </div>
          </div>

          <!-- Statutory Rates -->
          <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="bi bi-percent"></i> Statutory Customs Tax Rates (%)</h6>
          <div class="row g-3 mb-4">
            <div class="col-md-4">
              <label class="form-label small fw-bold">Customs Duty (CID) %</label>
              <input type="number" step="0.1" name="cid_rate" class="form-control" value="<?= htmlspecialchars($settings['default_cid_rate'] ?? 30.0) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-bold">CID Surcharge (SUR) %</label>
              <input type="number" step="0.1" name="sur_rate" class="form-control" value="<?= htmlspecialchars($settings['default_sur_rate'] ?? 50.0) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-bold">Port & Airport Levy (PAL) %</label>
              <input type="number" step="0.1" name="pal_rate" class="form-control" value="<?= htmlspecialchars($settings['default_pal_rate'] ?? 10.0) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-bold">Value Added Tax (VAT) %</label>
              <input type="number" step="0.1" name="vat_rate" class="form-control" value="<?= htmlspecialchars($settings['default_vat_rate'] ?? 18.0) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-bold">Social Security Levy (SSCL) %</label>
              <input type="number" step="0.1" name="ssl_rate" class="form-control" value="<?= htmlspecialchars($settings['default_ssl_rate'] ?? 2.5) ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label small fw-bold">Vehicle Emission Levy (VEL) Rs.</label>
              <input type="number" name="vel_fee" class="form-control" value="<?= htmlspecialchars($settings['default_vel_fee'] ?? 15000) ?>" required>
            </div>
          </div>

          <!-- Bank & Clearing Default Expenses -->
          <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="bi bi-bank"></i> Default LC & Logistics Charges (LKR)</h6>
          <div class="row g-3 mb-4">
            <div class="col-md-3">
              <label class="form-label small fw-bold">LC Opening Comm. %</label>
              <input type="number" step="0.01" name="bank_opening_pct" class="form-control" value="<?= htmlspecialchars($charges['lc_opening_commission_pct'] ?? 0.25) ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-bold">SWIFT Fee (Rs.)</label>
              <input type="number" name="bank_swift" class="form-control" value="<?= htmlspecialchars($charges['swift_charges'] ?? 6500) ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-bold">Port Wharfage (Rs.)</label>
              <input type="number" name="port_wharfage" class="form-control" value="<?= htmlspecialchars($charges['port_wharfage'] ?? 45000) ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-bold">Clearing Agent Fee (Rs.)</label>
              <input type="number" name="cha_fee" class="form-control" value="<?= htmlspecialchars($charges['clearing_agent_fee'] ?? 35000) ?>">
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2">
            <a href="index.php" class="btn btn-outline-secondary px-4">Cancel</a>
            <button type="submit" class="btn btn-primary px-4 fw-semibold"><i class="bi bi-check-lg"></i> Save All Changes</button>
          </div>

        </form>

      </div>
    </div>
  </div>

  <!-- Modal to Register New Gazette -->
  <div class="modal fade" id="newGazetteModal" tabindex="-1">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-primary"></i> Register Newly Issued Gazette</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label small fw-bold">Gazette Number</label>
            <input type="text" id="new_gaz_number" class="form-control" placeholder="e.g. 2435/12 OF 2026">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Title / Schedule Name</label>
            <input type="text" id="new_gaz_title" class="form-control" placeholder="e.g. Extraordinary Gazette No. 2435/12 (Mid-Year Tariff Revision)">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Effective Date</label>
            <input type="date" id="new_gaz_date" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold">Summary of Tariff Changes</label>
            <textarea id="new_gaz_desc" class="form-control" rows="2" placeholder="e.g. Revised excise rates per cc for hybrid and electric vehicles."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="button" id="btn_save_new_gazette" class="btn btn-primary fw-semibold">Publish & Activate Gazette</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/js/iziToast.min.js"></script>
  <script>
    // Live rate sync button in settings
    document.getElementById('btn_sync_rates')?.addEventListener('click', async () => {
      const btn = document.getElementById('btn_sync_rates');
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Syncing Live Rates...';

      try {
        const res = await fetch('api/sync_rates.php');
        const json = await res.json();
        if (json.status === 'success') {
          const rates = json.data.rates;
          document.getElementById('rate_jpy_customs').value = rates.JPY_TO_LKR_CUSTOMS;
          document.getElementById('rate_usd_customs').value = rates.USD_TO_LKR_CUSTOMS;
          document.getElementById('rate_jpy_bank').value = rates.JPY_TO_LKR_BANK;
          document.getElementById('rate_usd_bank').value = rates.USD_TO_LKR_BANK;
          document.getElementById('rates_sync_badge').textContent = 'Last synced: ' + json.data.synced_at;
          if (window.iziToast) {
            iziToast.success({
              title: 'Live FX Rates Updated',
              message: `1 JPY = Rs. ${rates.JPY_TO_LKR_CUSTOMS.toFixed(4)} | 1 USD = Rs. ${rates.USD_TO_LKR_CUSTOMS.toFixed(2)}`,
              position: 'topRight',
              timeout: 4500,
              progressBar: true,
              icon: 'bi bi-currency-exchange'
            });
          }
        } else {
          if (window.iziToast) {
            iziToast.error({
              title: 'Sync Failed',
              message: json.message || 'Unable to update live rates.',
              position: 'topRight'
            });
          }
        }
      } catch (err) {
        if (window.iziToast) {
          iziToast.error({
            title: 'Connection Error',
            message: 'Failed to connect to currency API.',
            position: 'topRight'
          });
        }
      } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Fetch & Sync Live FX Rates';
      }
    });

    // Gazette activation buttons
    document.querySelectorAll('.btn-activate-gazette').forEach(btn => {
      btn.addEventListener('click', async (e) => {
        const gaz = e.target.dataset.gazette;
        const res = await fetch('api/gazettes.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'set_active', gazette_number: gaz })
        });
        const json = await res.json();
        if (json.status === 'success') {
          if (window.iziToast) {
            iziToast.success({
              title: 'Gazette Activated',
              message: `Switched active schedule to ${gaz}`,
              position: 'topRight',
              timeout: 2000,
              onClosed: () => location.reload()
            });
          } else {
            location.reload();
          }
        } else {
          if (window.iziToast) {
            iziToast.error({ title: 'Error', message: json.message, position: 'topRight' });
          }
        }
      });
    });

    // Save new gazette button
    document.getElementById('btn_save_new_gazette')?.addEventListener('click', async () => {
      const gazNumber = document.getElementById('new_gaz_number').value.trim();
      const gazTitle = document.getElementById('new_gaz_title').value.trim();
      const gazDate = document.getElementById('new_gaz_date').value;
      const gazDesc = document.getElementById('new_gaz_desc').value.trim();

      if (!gazNumber || !gazTitle) {
        if (window.iziToast) {
          iziToast.warning({
            title: 'Incomplete Details',
            message: 'Please enter a Gazette Number and Title.',
            position: 'topRight'
          });
        }
        return;
      }

      const res = await fetch('api/gazettes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: 'add_gazette',
          gazette_number: gazNumber,
          title: gazTitle,
          effective_date: gazDate,
          description: gazDesc
        })
      });
      const json = await res.json();
      if (json.status === 'success') {
        if (window.iziToast) {
          iziToast.success({
            title: 'Gazette Published',
            message: 'New Gazette registered and activated successfully!',
            position: 'topRight',
            timeout: 2000,
            onClosed: () => location.reload()
          });
        } else {
          location.reload();
        }
      } else {
        if (window.iziToast) {
          iziToast.error({ title: 'Error', message: json.message, position: 'topRight' });
        }
      }
    });
  </script>
</body>
</html>
