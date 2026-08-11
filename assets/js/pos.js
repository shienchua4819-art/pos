(function () {
  const API = window.APP_URL + 'api/';
  let pendingApprovalAction = null; // {type: 'remove'|'drawer', payload: {...}}
  let selectedPaymentMethod = null;
  let lastCartTotals = null;
  let lastTransaction = null;

  const $ = (sel) => document.querySelector(sel);
  const $$ = (sel) => document.querySelectorAll(sel);

  function money(n) {
    return Number(n || 0).toFixed(2);
  }

  function post(url, data) {
    const formData = new FormData();
    for (const key in data) {
      if (data[key] !== undefined && data[key] !== null) formData.append(key, data[key]);
    }
    return fetch(url, { method: 'POST', body: formData, credentials: 'same-origin' })
      .then((r) => r.json());
  }

  function get(url) {
    return fetch(url, { credentials: 'same-origin' }).then((r) => r.json());
  }

  // ---------------- Product grid / search ----------------
  function loadProducts(query) {
    get(API + 'product_search.php?q=' + encodeURIComponent(query || ''))
      .then((res) => {
        if (!res.success) return;
        renderProductGrid(res.products);
      });
  }

  function renderProductGrid(products) {
    const grid = $('#productGrid');
    grid.innerHTML = '';
    if (!products.length) {
      grid.innerHTML = '<div class="col-12 text-center text-muted py-4">No products found</div>';
      return;
    }
    products.forEach((p) => {
      const col = document.createElement('div');
      col.className = 'col';
      col.innerHTML = `
        <div class="card product-tile h-100" data-id="${p.id}">
          <div class="card-body p-2 text-center">
            <div class="mb-1" style="height:60px; display:flex; align-items:center; justify-content:center;">
              ${p.image ? `<img src="${p.image}" style="max-height:60px;max-width:100%;">` : '<i class="bi bi-box-seam fs-1 text-muted"></i>'}
            </div>
            <div class="small fw-semibold text-truncate" title="${p.product_name}">${p.product_name}</div>
            <div class="small text-muted">RM ${money(p.selling_price)}</div>
          </div>
        </div>`;
      col.querySelector('.product-tile').addEventListener('click', () => addByProductId(p.id));
      grid.appendChild(col);
    });
  }

  let searchTimer = null;
  $('#productSearchInput').addEventListener('input', (e) => {
    clearTimeout(searchTimer);
    const val = e.target.value;
    searchTimer = setTimeout(() => loadProducts(val), 250);
  });

  // ---------------- Barcode scan ----------------
  function scanCode(code) {
    if (!code) return;
    post(API + 'cart.php', { action: 'scan', code }).then(handleCartResponse);
    $('#barcodeInput').value = '';
  }
  $('#barcodeInput').addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      scanCode(e.target.value.trim());
    }
  });
  $('#btnScanAdd').addEventListener('click', () => scanCode($('#barcodeInput').value.trim()));

  function addByProductId(id) {
    post(API + 'cart.php', { action: 'add_by_id', product_id: id }).then(handleCartResponse);
  }

  // ---------------- Cart rendering ----------------
  function handleCartResponse(res) {
    if (res.cart) renderCart(res.cart);
    if (!res.success && res.message) {
      showToast(res.message, res.pending_approval ? 'warning' : 'danger');
    } else if (res.message && res.message !== 'Item added') {
      showToast(res.message, 'success');
    }
    if (res.pending_approval) {
      openApprovalModal('remove', { product_id: res.product_id }, 'Removing this item requires admin approval.');
    }
  }

  function renderCart(cart) {
    const body = $('#cartBody');
    body.innerHTML = '';
    if (!cart.items.length) {
      body.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Cart is empty</td></tr>';
    } else {
      cart.items.forEach((item) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>
            <div class="small fw-semibold">${item.name}</div>
            ${item.item_discount > 0 ? `<div class="small text-success">-RM ${money(item.item_discount)} disc</div>` : ''}
            <button class="btn btn-link btn-sm p-0 text-decoration-none discount-item-btn" data-id="${item.product_id}">Add discount</button>
          </td>
          <td>
            <div class="input-group input-group-sm">
              <button class="btn btn-outline-secondary qty-btn dec-btn" data-id="${item.product_id}">-</button>
              <input type="text" class="form-control text-center" value="${item.qty}" readonly>
              <button class="btn btn-outline-secondary qty-btn inc-btn" data-id="${item.product_id}">+</button>
            </div>
          </td>
          <td>${money(item.price)}</td>
          <td>${money(item.line_total)}</td>
          <td><button class="btn btn-sm btn-outline-danger remove-btn" data-id="${item.product_id}"><i class="bi bi-trash"></i></button></td>
        `;
        body.appendChild(tr);
      });
    }

    body.querySelectorAll('.inc-btn').forEach((b) => b.addEventListener('click', () =>
      post(API + 'cart.php', { action: 'inc', product_id: b.dataset.id }).then(handleCartResponse)));
    body.querySelectorAll('.dec-btn').forEach((b) => b.addEventListener('click', () =>
      post(API + 'cart.php', { action: 'dec', product_id: b.dataset.id }).then(handleCartResponse)));
    body.querySelectorAll('.remove-btn').forEach((b) => b.addEventListener('click', () =>
      post(API + 'cart.php', { action: 'remove_request', product_id: b.dataset.id }).then(handleCartResponse)));
    body.querySelectorAll('.discount-item-btn').forEach((b) => b.addEventListener('click', () => promptItemDiscount(b.dataset.id)));

    renderTotals(cart.totals);
    lastCartTotals = cart.totals;
    $('#btnConfirmPayment').disabled = !cart.items.length || !selectedPaymentMethod;
  }

  function renderTotals(totals) {
    $('#sumSubtotal').textContent = money(totals.subtotal);
    $('#sumDiscount').textContent = money(totals.discount);
    $('#sumTax').textContent = money(totals.tax);
    $('#sumTaxRate').textContent = totals.tax_rate;
    $('#grandTotalBox').textContent = 'RM ' + money(totals.grand_total);
    recalcChange();
  }

  function promptItemDiscount(productId) {
    const value = prompt('Enter discount amount (RM). To use percent instead, enter like "10%"');
    if (value === null) return;
    let type = 'amount', val = parseFloat(value);
    if (value.trim().endsWith('%')) {
      type = 'percent';
      val = parseFloat(value.trim().replace('%', ''));
    }
    if (isNaN(val)) return;
    post(API + 'cart.php', { action: 'item_discount', product_id: productId, type, value: val }).then(handleCartResponse);
  }

  $('#btnApplyOverallDiscount').addEventListener('click', () => {
    const type = $('#overallDiscountType').value;
    const value = parseFloat($('#overallDiscountValue').value) || 0;
    post(API + 'cart.php', { action: 'overall_discount', type, value }).then(handleCartResponse);
  });

  // ---------------- Clear / Cancel ----------------
  $('#btnClearCart').addEventListener('click', () => new bootstrap.Modal('#cancelConfirmModal').show());
  $('#btnConfirmCancel').addEventListener('click', () => {
    post(API + 'cart.php', { action: 'clear' }).then((res) => {
      handleCartResponse(res);
      bootstrap.Modal.getInstance($('#cancelConfirmModal')).hide();
    });
  });

  // ---------------- Hold / resume ----------------
  $('#btnHold').addEventListener('click', () => {
    const name = prompt('Name this held order (optional):', '');
    if (name === null) return;
    post(API + 'cart.php', { action: 'hold', hold_name: name }).then((res) => {
      handleCartResponse(res);
    });
  });

  $('#btnResumeList').addEventListener('click', () => {
    get(API + 'cart.php?action=list_holds').then((res) => {
      const body = $('#holdsBody');
      body.innerHTML = '';
      (res.holds || []).forEach((h) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `<td>${h.id}</td><td>${h.hold_name || ''}</td><td>${h.item_count}</td><td>${h.created_at}</td>
          <td><button class="btn btn-sm btn-primary resume-btn" data-id="${h.id}">Resume</button></td>`;
        body.appendChild(tr);
      });
      body.querySelectorAll('.resume-btn').forEach((b) => b.addEventListener('click', () => {
        post(API + 'cart.php', { action: 'resume_hold', hold_id: b.dataset.id }).then((res2) => {
          handleCartResponse(res2);
          bootstrap.Modal.getInstance($('#holdsModal'))?.hide();
        });
      }));
      new bootstrap.Modal('#holdsModal').show();
    });
  });

  // ---------------- Payment ----------------
  $$('.pay-method-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      $$('.pay-method-btn').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      selectedPaymentMethod = btn.dataset.method;
      $('#cashPaymentBox').classList.toggle('d-none', selectedPaymentMethod !== 'CASH');
      $('#btnConfirmPayment').disabled = !lastCartTotals || lastCartTotals.grand_total <= 0;
      recalcChange();
    });
  });

  $('#cashReceivedInput').addEventListener('input', recalcChange);
  function recalcChange() {
    if (selectedPaymentMethod !== 'CASH' || !lastCartTotals) return;
    const received = parseFloat($('#cashReceivedInput').value) || 0;
    const change = received - lastCartTotals.grand_total;
    $('#changeDue').textContent = money(Math.max(0, change));
    $('#changeDue').className = change < 0 ? 'fw-bold text-danger' : 'fw-bold text-success';
  }

  $('#btnConfirmPayment').addEventListener('click', () => {
    if (!selectedPaymentMethod) {
      showToast('Please select a payment method.', 'warning');
      return;
    }
    const payload = { payment_method: selectedPaymentMethod };
    if (selectedPaymentMethod === 'CASH') {
      const received = parseFloat($('#cashReceivedInput').value) || 0;
      if (received < lastCartTotals.grand_total) {
        showToast('Insufficient cash received.', 'danger');
        return;
      }
      payload.cash_received = received;
    }
    $('#btnConfirmPayment').disabled = true;
    post(API + 'checkout.php', payload).then((res) => {
      if (!res.success) {
        showToast(res.message, 'danger');
        $('#btnConfirmPayment').disabled = false;
        return;
      }
      lastTransaction = res;
      renderCart(res.cart);
      resetPaymentUI();
      showReceipt(res);
    });
  });

  function resetPaymentUI() {
    selectedPaymentMethod = null;
    $$('.pay-method-btn').forEach((b) => b.classList.remove('active'));
    $('#cashPaymentBox').classList.add('d-none');
    $('#cashReceivedInput').value = '';
  }

  function showReceipt(res) {
    const frame = $('#receiptFrame');
    frame.innerHTML = `<iframe src="${API.replace('api/', '')}print/receipt.php?id=${res.transaction_id}" style="width:100%;height:420px;border:0;"></iframe>`;
    if (res.drawer && res.drawer.triggered) {
      showToast('Cash drawer opened.', 'info');
    }
    new bootstrap.Modal('#receiptModal').show();
  }

  $('#btnPrintReceipt').addEventListener('click', () => {
    if (!lastTransaction) return;
    window.open((window.APP_URL) + 'print/receipt.php?id=' + lastTransaction.transaction_id + '&print=1', '_blank');
  });

  // ---------------- Admin approval modal ----------------
  function openApprovalModal(type, payload, message) {
    pendingApprovalAction = { type, payload };
    $('#approvalContextMsg').textContent = message;
    $('#approvalAdminUsername').value = '';
    $('#approvalAdminPassword').value = '';
    $('#approvalError').textContent = '';
    new bootstrap.Modal('#adminApprovalModal').show();
  }

  $('#btnApprovalSubmit').addEventListener('click', () => {
    if (!pendingApprovalAction) return;
    const username = $('#approvalAdminUsername').value.trim();
    const password = $('#approvalAdminPassword').value;
    if (!username || !password) {
      $('#approvalError').textContent = 'Please enter admin username and password.';
      return;
    }
    if (pendingApprovalAction.type === 'remove') {
      post(API + 'cart.php', {
        action: 'remove_confirm',
        product_id: pendingApprovalAction.payload.product_id,
        admin_username: username,
        admin_password: password,
      }).then((res) => {
        if (!res.success) {
          $('#approvalError').textContent = res.message;
          return;
        }
        renderCart(res.cart);
        bootstrap.Modal.getInstance($('#adminApprovalModal')).hide();
        showToast('Item removed.', 'success');
      });
    }
  });

  // ---------------- Toasts ----------------
  function showToast(message, type) {
    let container = $('#toastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toastContainer';
      container.style.position = 'fixed';
      container.style.top = '70px';
      container.style.right = '16px';
      container.style.zIndex = 2000;
      document.body.appendChild(container);
    }
    const div = document.createElement('div');
    div.className = `alert alert-${type || 'info'} shadow-sm py-2`;
    div.style.minWidth = '260px';
    div.textContent = message;
    container.appendChild(div);
    setTimeout(() => div.remove(), 3500);
  }

  // ---------------- Init ----------------
  loadProducts('');
  get(API + 'cart.php?action=view').then((res) => { if (res.cart) renderCart(res.cart); });
})();
