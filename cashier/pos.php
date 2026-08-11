<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cart.php';

require_once __DIR__ . '/../config/db.php';
requireLogin();

$pageTitle = 'POS Dashboard';
$user = currentUser();
$storeName = getSetting('store_name', 'My Supermarket');
$taxRate = (float)getSetting('tax_rate', 0);
$discountLimit = (float)getSetting('cashier_discount_limit_percent', 10);

include __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
  <!-- LEFT: Product search / scan -->
  <div class="col-lg-7">
    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <div class="input-group mb-2">
          <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
          <input type="text" id="barcodeInput" class="form-control form-control-lg" placeholder="Scan barcode or type SKU, then press Enter" autofocus>
          <button class="btn btn-primary" id="btnScanAdd"><i class="bi bi-plus-circle"></i> Add</button>
        </div>
        <input type="text" id="productSearchInput" class="form-control" placeholder="Search product by name / barcode / SKU...">
      </div>
    </div>

    <div id="productGrid" class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-2"></div>
  </div>

  <!-- RIGHT: Cart & payment -->
  <div class="col-lg-5">
    <div class="card shadow-sm mb-3">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-cart3"></i> Cart</span>
        <div>
          <button class="btn btn-sm btn-outline-secondary" id="btnHold"><i class="bi bi-pause-circle"></i> Hold</button>
          <button class="btn btn-sm btn-outline-secondary" id="btnResumeList"><i class="bi bi-list-check"></i> Holds</button>
          <button class="btn btn-sm btn-outline-danger" id="btnClearCart"><i class="bi bi-x-circle"></i> Cancel</button>
        </div>
      </div>
      <div class="card-body p-0" style="max-height: 320px; overflow-y:auto;">
        <table class="table table-sm pos-cart-table mb-0">
          <thead class="table-light">
            <tr>
              <th>Item</th>
              <th style="width:100px;">Qty</th>
              <th style="width:80px;">Price</th>
              <th style="width:80px;">Total</th>
              <th style="width:36px;"></th>
            </tr>
          </thead>
          <tbody id="cartBody">
            <tr><td colspan="5" class="text-center text-muted py-4">Cart is empty</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <div class="row mb-2">
          <div class="col-6">
            <label class="form-label small mb-0">Overall Discount</label>
            <div class="input-group input-group-sm">
              <select class="form-select" id="overallDiscountType" style="max-width:80px;">
                <option value="amount">RM</option>
                <option value="percent">%</option>
              </select>
              <input type="number" min="0" step="0.01" class="form-control" id="overallDiscountValue" value="0">
              <button class="btn btn-outline-primary" id="btnApplyOverallDiscount">Apply</button>
            </div>
            <small class="text-muted">Cashier limit: <?= e((string)$discountLimit) ?>%</small>
          </div>
          <div class="col-6 text-end">
            <table class="table table-sm mb-0">
              <tr><td>Subtotal</td><td class="text-end" id="sumSubtotal">0.00</td></tr>
              <tr><td>Discount</td><td class="text-end" id="sumDiscount">0.00</td></tr>
              <tr><td>Tax (<span id="sumTaxRate"><?= e((string)$taxRate) ?></span>%)</td><td class="text-end" id="sumTax">0.00</td></tr>
            </table>
          </div>
        </div>
        <hr>
        <div class="d-flex justify-content-between align-items-center">
          <span class="fw-bold">GRAND TOTAL</span>
          <span id="grandTotalBox" class="text-primary">RM 0.00</span>
        </div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <label class="form-label">Payment Method</label>
        <div class="row row-cols-4 g-2 mb-3" id="paymentMethods">
          <div class="col"><button class="btn btn-outline-success w-100 pay-method-btn" data-method="CASH"><i class="bi bi-cash"></i><br>Cash</button></div>
          <div class="col"><button class="btn btn-outline-primary w-100 pay-method-btn" data-method="CREDIT_CARD"><i class="bi bi-credit-card"></i><br>Credit</button></div>
          <div class="col"><button class="btn btn-outline-primary w-100 pay-method-btn" data-method="DEBIT_CARD"><i class="bi bi-credit-card-2-front"></i><br>Debit</button></div>
          <div class="col"><button class="btn btn-outline-info w-100 pay-method-btn" data-method="DUITNOW_QR"><i class="bi bi-qr-code"></i><br>DuitNow</button></div>
          <div class="col"><button class="btn btn-outline-secondary w-100 pay-method-btn" data-method="TNG_EWALLET"><i class="bi bi-wallet2"></i><br>TNG</button></div>
          <div class="col"><button class="btn btn-outline-success w-100 pay-method-btn" data-method="GRABPAY"><i class="bi bi-wallet2"></i><br>GrabPay</button></div>
          <div class="col"><button class="btn btn-outline-warning w-100 pay-method-btn" data-method="BOOST"><i class="bi bi-wallet2"></i><br>Boost</button></div>
        </div>

        <div id="cashPaymentBox" class="d-none mb-3">
          <label class="form-label">Cash Received (RM)</label>
          <input type="number" min="0" step="0.01" class="form-control form-control-lg" id="cashReceivedInput">
          <div class="mt-2 fs-5">Change: <span id="changeDue" class="fw-bold text-success">0.00</span></div>
        </div>

        <button class="btn btn-lg btn-success w-100" id="btnConfirmPayment" disabled>
          <i class="bi bi-check-circle"></i> Confirm Payment
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Admin approval modal (item removal / manual drawer) -->
<div class="modal fade" id="adminApprovalModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title"><i class="bi bi-shield-lock"></i> Admin Approval Required</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted" id="approvalContextMsg">This action requires admin approval.</p>
        <div class="mb-2">
          <label class="form-label small">Admin Username</label>
          <input type="text" class="form-control" id="approvalAdminUsername">
        </div>
        <div class="mb-2">
          <label class="form-label small">Admin Password</label>
          <input type="password" class="form-control" id="approvalAdminPassword">
        </div>
        <div class="text-danger small" id="approvalError"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary btn-sm" id="btnApprovalSubmit">Approve</button>
      </div>
    </div>
  </div>
</div>

<!-- Hold orders modal -->
<div class="modal fade" id="holdsModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title"><i class="bi bi-pause-circle"></i> Held Orders</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <table class="table table-sm">
          <thead><tr><th>#</th><th>Name</th><th>Items</th><th>Time</th><th></th></tr></thead>
          <tbody id="holdsBody"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Cancel confirm modal -->
<div class="modal fade" id="cancelConfirmModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title">Cancel Transaction</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">Are you sure you want to clear the current cart?</div>
      <div class="modal-footer">
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">No</button>
        <button class="btn btn-danger btn-sm" id="btnConfirmCancel">Yes, Cancel</button>
      </div>
    </div>
  </div>
</div>

<!-- Receipt / success modal -->
<div class="modal fade" id="receiptModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title"><i class="bi bi-receipt"></i> Payment Successful</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="receiptFrame"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
        <button class="btn btn-primary btn-sm" id="btnPrintReceipt"><i class="bi bi-printer"></i> Print Receipt</button>
      </div>
    </div>
  </div>
</div>

<script>
window.CASHIER_NAME = <?= json_encode($user['full_name'] ?: $user['username']) ?>;
window.APP_URL = <?= json_encode(APP_URL) ?>;
</script>
<script src="<?= APP_URL ?>assets/js/pos.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
