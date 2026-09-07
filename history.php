<?php
/**
 * history.php
 * Assessment History Log - View and print saved LC vehicle costing assessments.
 */

require_once __DIR__ . '/config/db.php';

// Handle deletion securely via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delId = trim($_POST['delete_id']);
    if ($delId !== '') {
        Storage::deleteAssessment($delId);
    }
    header('Location: history.php');
    exit;
}

$history = Storage::getAssessments();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Assessment History - Vehicle Import Tax System</title>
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
            <a class="nav-link active" href="history.php"><i class="bi bi-clock-history"></i> Assessment History</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="settings.php"><i class="bi bi-gear"></i> Gazette & Rates</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <div class="container-fluid px-4 py-4">
    <div class="card card-custom">
      <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold"><i class="bi bi-clock-history"></i> Saved LC Assessments History</h5>
        <a href="index.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> New Assessment</a>
      </div>
      <div class="card-body p-4">
        
        <?php if (empty($history)): ?>
          <div class="text-center py-5">
            <i class="bi bi-folder2-open display-3 text-muted"></i>
            <h5 class="mt-3 text-muted">No saved assessments found</h5>
            <p class="text-muted">Calculations saved from the calculator will appear here.</p>
            <a href="index.php" class="btn btn-primary mt-2">Go to Calculator</a>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle">
              <thead class="table-light">
                <tr>
                  <th>Assessment ID</th>
                  <th>Date & Time</th>
                  <th>Vehicle Details</th>
                  <th>Chassis No</th>
                  <th>HS Code</th>
                  <th class="text-end">CIF (LKR)</th>
                  <th class="text-end">Customs Tax (LKR)</th>
                  <th class="text-end">Total Landed Cost</th>
                  <th class="text-center">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($history as $item): ?>
                  <?php 
                    $taxes = $item['taxes'] ?? [];
                    $landed = $item['landed_cost'] ?? [];
                  ?>
                  <tr>
                    <td class="fw-bold text-primary"><?= htmlspecialchars($item['id'] ?? 'N/A') ?></td>
                    <td class="small text-muted"><?= htmlspecialchars($item['created_at'] ?? 'N/A') ?></td>
                    <td class="fw-semibold"><?= htmlspecialchars($item['vehicle_name'] ?? 'Vehicle') ?></td>
                    <td><code><?= htmlspecialchars($item['chassis_no'] ?? '-') ?></code></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($taxes['tariff_info']['hs_code'] ?? '8703') ?></span></td>
                    <td class="text-end fw-semibold">Rs. <?= number_format($taxes['cif_lkr'] ?? 0) ?></td>
                    <td class="text-end text-danger fw-bold">Rs. <?= number_format($taxes['total_customs_tax'] ?? 0) ?></td>
                    <td class="text-end text-success fw-bold">Rs. <?= number_format($landed['total_landed_cost'] ?? 0) ?></td>
                    <td class="text-center">
                      <a href="print_cusdec.php?id=<?= urlencode($item['id']) ?>" target="_blank" class="btn btn-outline-dark btn-sm me-1" title="Print Simulation Sheet">
                        <i class="bi bi-printer"></i>
                      </a>
                      <form method="POST" action="history.php" class="d-inline" onsubmit="return confirm('Are you sure you want to delete assessment <?= htmlspecialchars($item['id'] ?? '') ?>?');">
                        <input type="hidden" name="delete_id" value="<?= htmlspecialchars($item['id'] ?? '') ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/izitoast/1.4.0/js/iziToast.min.js"></script>
</body>
</html>
