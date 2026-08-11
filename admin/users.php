<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$pageTitle = 'User Management';
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0"><i class="bi bi-people"></i> User Management</h4>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userFormModal" id="btnNewUser">
    <i class="bi bi-plus-circle"></i> New Cashier Account
  </button>
</div>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <table class="table mb-0 align-middle">
      <thead class="table-light">
        <tr><th>#</th><th>Username</th><th>Full Name</th><th>Role</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr>
      </thead>
      <tbody id="usersBody"><tr><td colspan="7" class="text-center text-muted py-4">Loading...</td></tr></tbody>
    </table>
  </div>
</div>

<!-- Create/Edit modal -->
<div class="modal fade" id="userFormModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title" id="userFormTitle">New Cashier Account</h6>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="userId">
        <div class="mb-2">
          <label class="form-label">Username</label>
          <input type="text" class="form-control" id="userUsername">
        </div>
        <div class="mb-2" id="passwordField">
          <label class="form-label">Password</label>
          <input type="password" class="form-control" id="userPassword">
          <small class="text-muted">Minimum 6 characters.</small>
        </div>
        <div class="mb-2">
          <label class="form-label">Full Name</label>
          <input type="text" class="form-control" id="userFullName">
        </div>
        <div class="mb-2" id="statusField" style="display:none;">
          <label class="form-label">Status</label>
          <select class="form-select" id="userStatus">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
        <div class="text-danger small" id="userFormError"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary" id="btnSaveUser">Save</button>
      </div>
    </div>
  </div>
</div>

<!-- Reset password modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title">Reset Password</h6>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="resetUserId">
        <input type="password" class="form-control" id="resetNewPassword" placeholder="New password (min 6 chars)">
        <div class="text-danger small mt-2" id="resetError"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary" id="btnDoReset">Reset</button>
      </div>
    </div>
  </div>
</div>

<script>
const API = <?= json_encode(APP_URL) ?> + 'api/admin_users.php';
let editingUser = null;

function money(n){ return Number(n||0).toFixed(2); }
function post(url, data){
  const fd = new FormData();
  for (const k in data) fd.append(k, data[k]);
  return fetch(url, {method:'POST', body: fd}).then(r=>r.json());
}
function get(url){ return fetch(url).then(r=>r.json()); }

function loadUsers(){
  get(API + '?action=list').then(res => {
    const body = document.getElementById('usersBody');
    body.innerHTML = '';
    if (!res.users.length) {
      body.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No users found</td></tr>';
      return;
    }
    res.users.forEach(u => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${u.id}</td>
        <td>${u.username}</td>
        <td>${u.full_name||''}</td>
        <td><span class="badge bg-${u.role==='admin'?'dark':'primary'}">${u.role}</span></td>
        <td><span class="badge badge-status-${u.status}">${u.status}</span></td>
        <td>${u.created_at}</td>
        <td class="text-end">
          <button class="btn btn-sm btn-outline-secondary edit-btn" data-id="${u.id}">Edit</button>
          <button class="btn btn-sm btn-outline-warning reset-btn" data-id="${u.id}">Reset PW</button>
          ${u.role!=='admin' ? `<button class="btn btn-sm btn-outline-danger del-btn" data-id="${u.id}">Delete</button>` : ''}
        </td>`;
      body.appendChild(tr);
      tr.querySelector('.edit-btn').addEventListener('click', () => openEdit(u));
      tr.querySelector('.reset-btn').addEventListener('click', () => openReset(u.id));
      const del = tr.querySelector('.del-btn');
      if (del) del.addEventListener('click', () => deleteUser(u.id, u.username));
    });
  });
}

document.getElementById('btnNewUser').addEventListener('click', () => {
  editingUser = null;
  document.getElementById('userFormTitle').textContent = 'New Cashier Account';
  document.getElementById('userId').value = '';
  document.getElementById('userUsername').value = '';
  document.getElementById('userUsername').disabled = false;
  document.getElementById('userPassword').value = '';
  document.getElementById('userFullName').value = '';
  document.getElementById('passwordField').style.display = 'block';
  document.getElementById('statusField').style.display = 'none';
  document.getElementById('userFormError').textContent = '';
});

function openEdit(u){
  editingUser = u;
  document.getElementById('userFormTitle').textContent = 'Edit User: ' + u.username;
  document.getElementById('userId').value = u.id;
  document.getElementById('userUsername').value = u.username;
  document.getElementById('userUsername').disabled = true;
  document.getElementById('userFullName').value = u.full_name || '';
  document.getElementById('passwordField').style.display = 'none';
  document.getElementById('statusField').style.display = 'block';
  document.getElementById('userStatus').value = u.status;
  document.getElementById('userFormError').textContent = '';
  new bootstrap.Modal('#userFormModal').show();
}

document.getElementById('btnSaveUser').addEventListener('click', () => {
  const err = document.getElementById('userFormError');
  err.textContent = '';
  if (editingUser) {
    post(API, {
      action: 'update',
      id: editingUser.id,
      full_name: document.getElementById('userFullName').value,
      status: document.getElementById('userStatus').value,
    }).then(res => {
      if (!res.success) { err.textContent = res.message; return; }
      bootstrap.Modal.getInstance(document.getElementById('userFormModal')).hide();
      loadUsers();
    });
  } else {
    post(API, {
      action: 'create',
      username: document.getElementById('userUsername').value,
      password: document.getElementById('userPassword').value,
      full_name: document.getElementById('userFullName').value,
    }).then(res => {
      if (!res.success) { err.textContent = res.message; return; }
      bootstrap.Modal.getInstance(document.getElementById('userFormModal')).hide();
      loadUsers();
    });
  }
});

function openReset(id){
  document.getElementById('resetUserId').value = id;
  document.getElementById('resetNewPassword').value = '';
  document.getElementById('resetError').textContent = '';
  new bootstrap.Modal('#resetPasswordModal').show();
}
document.getElementById('btnDoReset').addEventListener('click', () => {
  const err = document.getElementById('resetError');
  post(API, {
    action: 'reset_password',
    id: document.getElementById('resetUserId').value,
    new_password: document.getElementById('resetNewPassword').value,
  }).then(res => {
    if (!res.success) { err.textContent = res.message; return; }
    bootstrap.Modal.getInstance(document.getElementById('resetPasswordModal')).hide();
    loadUsers();
  });
});

function deleteUser(id, username){
  if (!confirm(`Delete/disable user "${username}"?`)) return;
  post(API, { action: 'delete', id }).then(res => {
    alert(res.message);
    loadUsers();
  });
}

loadUsers();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
