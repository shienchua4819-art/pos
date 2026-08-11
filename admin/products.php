<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'Product Management';
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0"><i class="bi bi-box-seam"></i> Product Management</h4>
  <button class="btn btn-primary" id="btnNewProduct"><i class="bi bi-plus-circle"></i> New Product</button>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <input type="text" class="form-control" id="productSearch" placeholder="Search by name, barcode, or SKU...">
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <table class="table mb-0 align-middle">
      <thead class="table-light">
        <tr><th></th><th>Barcode</th><th>SKU</th><th>Name</th><th>Category</th><th>Price</th><th>Cost</th><th>Status</th><th class="text-end">Actions</th></tr>
      </thead>
      <tbody id="productsBody"><tr><td colspan="9" class="text-center text-muted py-4">Loading...</td></tr></tbody>
    </table>
  </div>
</div>

<!-- Product form modal -->
<div class="modal fade" id="productFormModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title" id="productFormTitle">New Product</h6>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="productForm" enctype="multipart/form-data">
          <input type="hidden" id="productId">
          <div class="row g-2">
            <div class="col-md-6">
              <label class="form-label">Barcode <small class="text-muted">(leave blank to auto-generate)</small></label>
              <input type="text" class="form-control" id="productBarcode">
            </div>
            <div class="col-md-6">
              <label class="form-label">SKU</label>
              <input type="text" class="form-control" id="productSku">
            </div>
            <div class="col-md-12">
              <label class="form-label">Product Name *</label>
              <input type="text" class="form-control" id="productName">
            </div>
            <div class="col-md-6">
              <label class="form-label">Category</label>
              <input type="text" class="form-control" id="productCategory">
            </div>
            <div class="col-md-6">
              <label class="form-label">Brand</label>
              <input type="text" class="form-control" id="productBrand">
            </div>
            <div class="col-md-4">
              <label class="form-label">Selling Price (RM) *</label>
              <input type="number" step="0.01" min="0" class="form-control" id="productSellingPrice">
            </div>
            <div class="col-md-4">
              <label class="form-label">Cost Price (RM)</label>
              <input type="number" step="0.01" min="0" class="form-control" id="productCostPrice">
            </div>
            <div class="col-md-4">
              <label class="form-label">Unit</label>
              <input type="text" class="form-control" id="productUnit" placeholder="pcs / kg / pack">
            </div>
            <div class="col-md-6">
              <label class="form-label">Image</label>
              <input type="file" class="form-control" id="productImage" accept="image/*">
            </div>
            <div class="col-md-6">
              <label class="form-label">Status</label>
              <select class="form-select" id="productStatus">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </select>
            </div>
          </div>
        </form>
        <div class="text-danger small mt-2" id="productFormError"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary" id="btnSaveProduct">Save</button>
      </div>
    </div>
  </div>
</div>

<script>
const API = <?= json_encode(APP_URL) ?> + 'api/admin_products.php';
let editingProduct = null;

function get(url){ return fetch(url).then(r=>r.json()); }
function postForm(url, formEl, extra){
  const fd = new FormData(formEl);
  for (const k in extra) fd.append(k, extra[k]);
  return fetch(url, {method:'POST', body: fd}).then(r=>r.json());
}

function loadProducts(q){
  get(API + '?action=list&q=' + encodeURIComponent(q||'')).then(res => {
    const body = document.getElementById('productsBody');
    body.innerHTML = '';
    if (!res.products.length) {
      body.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No products found</td></tr>';
      return;
    }
    res.products.forEach(p => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${p.image ? `<img src="${p.image}" style="width:36px;height:36px;object-fit:cover;">` : '<i class="bi bi-box-seam text-muted"></i>'}</td>
        <td>${p.barcode}</td>
        <td>${p.sku||''}</td>
        <td>${p.product_name}</td>
        <td>${p.category||''}</td>
        <td>${Number(p.selling_price).toFixed(2)}</td>
        <td>${Number(p.cost_price).toFixed(2)}</td>
        <td><span class="badge badge-status-${p.status}">${p.status}</span></td>
        <td class="text-end">
          <button class="btn btn-sm btn-outline-secondary edit-btn">Edit</button>
          <button class="btn btn-sm btn-outline-danger del-btn">Delete</button>
        </td>`;
      tr.querySelector('.edit-btn').addEventListener('click', () => openEdit(p));
      tr.querySelector('.del-btn').addEventListener('click', () => deleteProduct(p.id, p.product_name));
      body.appendChild(tr);
    });
  });
}

document.getElementById('productSearch').addEventListener('input', (e) => loadProducts(e.target.value));

document.getElementById('btnNewProduct').addEventListener('click', () => {
  editingProduct = null;
  document.getElementById('productFormTitle').textContent = 'New Product';
  document.getElementById('productForm').reset();
  document.getElementById('productId').value = '';
  document.getElementById('productFormError').textContent = '';
  new bootstrap.Modal('#productFormModal').show();
});

function openEdit(p){
  editingProduct = p;
  document.getElementById('productFormTitle').textContent = 'Edit: ' + p.product_name;
  document.getElementById('productId').value = p.id;
  document.getElementById('productBarcode').value = p.barcode;
  document.getElementById('productSku').value = p.sku||'';
  document.getElementById('productName').value = p.product_name;
  document.getElementById('productCategory').value = p.category||'';
  document.getElementById('productBrand').value = p.brand||'';
  document.getElementById('productSellingPrice').value = p.selling_price;
  document.getElementById('productCostPrice').value = p.cost_price;
  document.getElementById('productUnit').value = p.unit||'';
  document.getElementById('productStatus').value = p.status;
  document.getElementById('productFormError').textContent = '';
  new bootstrap.Modal('#productFormModal').show();
}

document.getElementById('btnSaveProduct').addEventListener('click', () => {
  const err = document.getElementById('productFormError');
  err.textContent = '';
  const extra = {
    action: editingProduct ? 'update' : 'create',
    barcode: document.getElementById('productBarcode').value,
    sku: document.getElementById('productSku').value,
    product_name: document.getElementById('productName').value,
    category: document.getElementById('productCategory').value,
    brand: document.getElementById('productBrand').value,
    selling_price: document.getElementById('productSellingPrice').value,
    cost_price: document.getElementById('productCostPrice').value,
    unit: document.getElementById('productUnit').value,
    status: document.getElementById('productStatus').value,
  };
  if (editingProduct) extra.id = editingProduct.id;
  if (!extra.product_name || !extra.selling_price) {
    err.textContent = 'Product name and selling price are required.';
    return;
  }
  postForm(API, document.getElementById('productForm'), extra).then(res => {
    if (!res.success) { err.textContent = res.message; return; }
    bootstrap.Modal.getInstance(document.getElementById('productFormModal')).hide();
    loadProducts(document.getElementById('productSearch').value);
  });
});

function deleteProduct(id, name){
  if (!confirm(`Delete product "${name}"? If it has transaction history it will be set Inactive instead.`)) return;
  const fd = new FormData();
  fd.append('action', 'delete');
  fd.append('id', id);
  fetch(API, {method:'POST', body: fd}).then(r=>r.json()).then(res => {
    alert(res.message);
    loadProducts(document.getElementById('productSearch').value);
  });
}

loadProducts('');
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
