<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'System Settings';
$settings = getAllSettings();
include __DIR__ . '/../includes/header.php';
?>
<h4 class="mb-3"><i class="bi bi-gear"></i> System Settings</h4>

<div class="card shadow-sm">
  <div class="card-body">
    <form id="settingsForm">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Store Name</label>
          <input type="text" class="form-control" name="store_name" value="<?= e($settings['store_name'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Tax Rate (%)</label>
          <input type="number" step="0.01" min="0" class="form-control" name="tax_rate" value="<?= e($settings['tax_rate'] ?? '0') ?>">
        </div>
        <div class="col-md-12">
          <label class="form-label">Receipt Footer Text</label>
          <input type="text" class="form-control" name="receipt_footer" value="<?= e($settings['receipt_footer'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Printer Name</label>
          <input type="text" class="form-control" name="printer_name" value="<?= e($settings['printer_name'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Cashier Discount Limit (%)</label>
          <input type="number" step="0.01" min="0" max="100" class="form-control" name="cashier_discount_limit_percent" value="<?= e($settings['cashier_discount_limit_percent'] ?? '10') ?>">
          <small class="text-muted">Maximum discount % a cashier can apply without admin approval.</small>
        </div>

        <div class="col-12"><hr></div>
        <h6><i class="bi bi-cash-coin"></i> Cash Drawer Control</h6>
        <div class="col-md-4">
          <div class="form-check form-switch mt-2">
            <input class="form-check-input" type="checkbox" role="switch" name="cash_drawer_auto_open" id="autoOpen" <?= ($settings['cash_drawer_auto_open'] ?? '0') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="autoOpen">Auto-open drawer after cash payment</label>
          </div>
        </div>
        <div class="col-md-4">
          <div class="form-check form-switch mt-2">
            <input class="form-check-input" type="checkbox" role="switch" name="cash_drawer_manual_allowed" id="manualAllowed" <?= ($settings['cash_drawer_manual_allowed'] ?? '0') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="manualAllowed">Allow manual drawer open</label>
          </div>
        </div>
        <div class="col-md-4">
          <label class="form-label">Drawer Cooldown (seconds)</label>
          <input type="number" min="0" class="form-control" name="drawer_cooldown_seconds" value="<?= e($settings['drawer_cooldown_seconds'] ?? '5') ?>">
        </div>
      </div>

      <div class="text-success small mt-3" id="settingsSuccess"></div>
      <button type="button" class="btn btn-primary mt-3" id="btnSaveSettings"><i class="bi bi-save"></i> Save Settings</button>
    </form>
  </div>
</div>

<script>
document.getElementById('btnSaveSettings').addEventListener('click', () => {
  const form = document.getElementById('settingsForm');
  const fd = new FormData(form);
  fetch(<?= json_encode(APP_URL) ?> + 'api/admin_settings.php', {method:'POST', body: fd})
    .then(r=>r.json())
    .then(res => {
      const msg = document.getElementById('settingsSuccess');
      msg.textContent = res.message;
      setTimeout(() => msg.textContent = '', 3000);
    });
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
