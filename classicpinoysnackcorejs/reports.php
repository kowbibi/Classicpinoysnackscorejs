<?php
$ordersFile = __DIR__ . '/orders.json';
$orders = file_exists($ordersFile) ? (json_decode(file_get_contents($ordersFile), true) ?: []) : [];

// Get unique product names from orders
$productNames = [];
foreach ($orders as $order) {
  if (!empty($order['snack']) && !in_array($order['snack'], $productNames)) {
    $productNames[] = $order['snack'];
  }
}
sort($productNames);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Reports</title>
  <style>
    body { font-family: Arial, sans-serif; padding:20px; }
    input { padding:6px; margin:6px; }
    .filters { margin-bottom: 20px; }
    .date-filters { margin-bottom: 15px; }
    .product-filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 15px; }
    .product-filter-btn {
      padding: 8px 16px;
      border: 2px solid #3498db;
      background: white;
      color: #3498db;
      border-radius: 6px;
      cursor: pointer;
      transition: all 0.3s;
    }
    .product-filter-btn:hover {
      background: #ecf0f1;
    }
    .product-filter-btn.active {
      background: #3498db;
      color: white;
    }
    .product-filter-btn.all-products {
      border-color: #27ae60;
      color: #27ae60;
    }
    .product-filter-btn.all-products.active {
      background: #27ae60;
      color: white;
    }
    table { width:100%; border-collapse: collapse; margin-top:10px; }
    th, td { border:1px solid #ddd; padding:8px; }
    tfoot td { font-weight: bold; }
    @media print {
      button, .filters { display:none; }
    }
  </style>
</head>
<body>
  <h2>Transaction Reports</h2>
  <div class="filters">
    <div class="date-filters">
      <label>From <input type="date" id="fromDate"></label>
      <label>To <input type="date" id="toDate"></label>
      <button id="applyFilterBtn">Filter by Date</button>
      <button id="printBtn">Print</button>
    </div>
    <div class="product-filters">
      <button
        class="product-filter-btn all-products active"
        data-product=""
      >
        All Products
      </button>
      <?php foreach ($productNames as $product): ?>
      <button
        class="product-filter-btn"
        data-product="<?= htmlspecialchars($product) ?>"
      >
        <?= htmlspecialchars($product) ?>
      </button>
      <?php endforeach; ?>
    </div>
  </div>
  <table id="tbl">
    <thead>
      <tr>
        <th>Date</th><th>Snack</th><th>Qty</th><th>Price</th><th>Total</th><th>Cash</th><th>Change</th><th>Added By</th>
      </tr>
    </thead>
    <tbody id="reportsBody">
    </tbody>
    <tfoot>
      <tr>
        <td colspan="4">TOTAL</td>
        <td id="totalCell">₱0.00</td>
        <td colspan="3"></td>
      </tr>
    </tfoot>
  </table>
<script>
(function() {
  const allOrders = <?php echo json_encode($orders); ?> || [];

  const bodyEl = document.getElementById('reportsBody');
  const totalCell = document.getElementById('totalCell');
  const fromInput = document.getElementById('fromDate');
  const toInput = document.getElementById('toDate');
  const applyFilterBtn = document.getElementById('applyFilterBtn');
  const printBtn = document.getElementById('printBtn');
  const productButtons = Array.from(document.querySelectorAll('.product-filter-btn'));

  let selectedProduct = '';

  function applyAllFilters() {
    let dateFrom = null;
    let dateTo = null;

    if (fromInput.value) {
      dateFrom = new Date(fromInput.value + 'T00:00:00');
    }
    if (toInput.value) {
      dateTo = new Date(toInput.value + 'T23:59:59');
    }

    const result = allOrders.filter(o => {
      const d = new Date(o.created_at);
      const dateMatch =
        (!dateFrom || d >= dateFrom) &&
        (!dateTo || d <= dateTo);
      const productMatch = !selectedProduct || o.snack === selectedProduct;
      return dateMatch && productMatch;
    });

    renderTable(result);
  }

  function renderTable(orders) {
    bodyEl.innerHTML = '';

    if (!orders.length) {
      const tr = document.createElement('tr');
      tr.innerHTML = '<td colspan="8" style="text-align:center; padding:20px;">No transactions found</td>';
      bodyEl.appendChild(tr);
      totalCell.textContent = '₱0.00';
      return;
    }

    let total = 0;

    orders.forEach(o => {
      const tr = document.createElement('tr');
      const price = Number(o.price);
      const lineTotal = Number(o.total);
      const cash = Number(o.cash);
      const change = Number(o.change);

      total += lineTotal;

      tr.innerHTML = `
        <td>${new Date(o.created_at).toLocaleString()}</td>
        <td>${o.snack}</td>
        <td>${o.quantity}</td>
        <td>₱${price.toFixed(2)}</td>
        <td>₱${lineTotal.toFixed(2)}</td>
        <td>₱${cash.toFixed(2)}</td>
        <td>₱${change.toFixed(2)}</td>
        <td>${o.added_by || ''}</td>
      `;
      bodyEl.appendChild(tr);
    });

    totalCell.textContent = `₱${total.toFixed(2)}`;
  }

  function setSelectedProduct(product) {
    selectedProduct = product;
    productButtons.forEach(btn => {
      const p = btn.getAttribute('data-product') || '';
      if (p === product) {
        btn.classList.add('active');
      } else {
        btn.classList.remove('active');
      }
    });
    applyAllFilters();
  }

  applyFilterBtn.addEventListener('click', () => {
    applyAllFilters();
  });

  printBtn.addEventListener('click', () => {
    window.print();
  });

  productButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      const product = btn.getAttribute('data-product') || '';
      setSelectedProduct(product);
    });
  });

  // Initial render
  applyAllFilters();
})();
</script>
</body>
</html>
