<?php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dashboard</title>
  <style>
    body { font-family: Arial, sans-serif; padding:20px; }
    header { display:flex; justify-content:space-between; align-items:center; }
    section { margin-top:20px; }
    input, select { padding:6px; margin:4px; }
    table { border-collapse: collapse; width:100%; }
    th, td { border:1px solid #ddd; padding:8px; }
    .badge { background:#eee; padding:2px 6px; border-radius:4px; }
    button { padding:6px 10px; }
  </style>
</head>
<body>
  <header>
    <div>
      <strong>Dashboard</strong> — Logged in as <?= htmlspecialchars($user['username']) ?> <span class="badge"><?= htmlspecialchars($user['role']) ?></span>
    </div>
    <div>
      <a href="index.html" style="margin-right: 10px; padding: 6px 12px; background: #3498db; color: white; text-decoration: none; border-radius: 4px;">Home</a>
      <a href="logout.php" style="padding: 6px 12px; background: #e74c3c; color: white; text-decoration: none; border-radius: 4px;">Logout</a>
    </div>
  </header>

  <?php if ($user['role'] === 'superadmin'): ?>
  <section id="usersAdminSection">
    <h3>Manage Users (Super Admin)</h3>
    <form id="createUserForm">
      <input name="username" placeholder="New admin username" required>
      <input name="password" type="password" placeholder="Password" required>
      <select name="role">
        <option value="admin">admin</option>
        <option value="superadmin">superadmin</option>
      </select>
      <button type="submit">Create User</button>
    </form>
    <table id="usersTable">
      <thead>
        <tr><th>Username</th><th>Role</th><th>Status</th><th>Action</th></tr>
      </thead>
      <tbody id="usersTableBody">
      </tbody>
    </table>
  </section>
  <?php endif; ?>

  <section id="productsAdminSection">
    <h3>Manage Products</h3>
    <form id="addProductForm">
      <input name="name" placeholder="Product name" required>
      <input name="price" type="number" step="0.01" placeholder="Price" required>
      <input name="image" placeholder="Image URL (optional)">
      <button type="submit">Add Product</button>
    </form>
    <table id="productsTable">
      <thead>
        <tr><th>Name</th><th>Price</th><th>Image</th><th>Action</th></tr>
      </thead>
      <tbody id="productsTableBody">
      </tbody>
    </table>
  </section>

  <section>
    <h3>Reports</h3>
    <a href="reports.php" target="_blank">Open Reports</a>
  </section>

<script>
async function fetchJSON(url) {
  const r = await fetch(url, { credentials: 'same-origin' });
  return await r.json();
}

async function postJSON(url, body) {
  const r = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    credentials: 'same-origin',
    body: JSON.stringify(body)
  });
  return await r.json();
}

function setupUsersAdmin() {
  const section = document.getElementById('usersAdminSection');
  if (!section) return;

  const form = document.getElementById('createUserForm');
  const tbody = document.getElementById('usersTableBody');

  async function loadUsers() {
    const data = await fetchJSON('admin_api.php?action=list_users');
    const users = data.users || [];
    tbody.innerHTML = '';
    users.forEach(u => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${u.username}</td>
        <td>${u.role}</td>
        <td>${u.active ? 'active' : 'suspended'}</td>
        <td></td>
      `;
      if (u.role !== 'superadmin') {
        const actionTd = tr.lastElementChild;
        const btn = document.createElement('button');
        btn.textContent = u.active ? 'Suspend' : 'Activate';
        btn.addEventListener('click', async () => {
          const res = await postJSON('admin_api.php?action=toggle_user', { username: u.username });
          alert(res.message);
          await loadUsers();
        });
        actionTd.appendChild(btn);
      }
      tbody.appendChild(tr);
    });
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(form);
    const payload = {
      username: formData.get('username'),
      password: formData.get('password'),
      role: formData.get('role') || 'admin'
    };
    const res = await postJSON('admin_api.php?action=create_user', payload);
    alert(res.message);
    if (res.success) {
      form.reset();
      await loadUsers();
    }
  });

  loadUsers();
}

function setupProductsAdmin() {
  const section = document.getElementById('productsAdminSection');
  if (!section) return;

  const form = document.getElementById('addProductForm');
  const tbody = document.getElementById('productsTableBody');

  async function loadProductsAdmin() {
    const data = await fetchJSON('products.php');
    const products = data.products || [];
    tbody.innerHTML = '';
    products.forEach(p => {
      const tr = document.createElement('tr');
      const priceText = `₱${Number(p.price).toFixed(2)}`;
      tr.innerHTML = `
        <td>${p.name}</td>
        <td>${priceText}</td>
        <td>${p.image ? `<img src="${p.image}" width="60">` : ''}</td>
        <td></td>
      `;
      const actionTd = tr.lastElementChild;
      const btn = document.createElement('button');
      btn.textContent = 'Remove';
      btn.addEventListener('click', async () => {
        const res = await postJSON('admin_api.php?action=remove_product', { name: p.name });
        alert(res.message);
        await loadProductsAdmin();
      });
      actionTd.appendChild(btn);
      tbody.appendChild(tr);
    });
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(form);
    const payload = {
      name: formData.get('name'),
      price: formData.get('price'),
      image: formData.get('image')
    };
    const res = await postJSON('admin_api.php?action=add_product', payload);
    alert(res.message);
    if (res.success) {
      form.reset();
      await loadProductsAdmin();
    }
  });

  loadProductsAdmin();
}

document.addEventListener('DOMContentLoaded', () => {
  setupUsersAdmin();
  setupProductsAdmin();
});
</script>
</body>
</html>
