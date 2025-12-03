async function loadProducts() {
  try {
    const r = await fetch('products.php');
    const data = await r.json();
    const container = document.getElementById('products');
    if (!container) return;

    container.innerHTML = '';
    (data.products || []).forEach(p => {
      const div = document.createElement('div');
      div.className = 'snack';
      div.innerHTML = `
        <img src="${p.image || ''}">
        <h3>${p.name} - ₱${Number(p.price).toFixed(2)}</h3>
        <form class="snackForm" data-snack="${p.name}" data-price="${p.price}">
          <input type="number" name="cash" placeholder="Enter cash" required><br>
          <input type="number" name="quantity" placeholder="Enter quantity" required><br>
          <button type="submit">Buy</button>
        </form>
        <div class="result"></div>
      `;
      container.appendChild(div);
    });
    bindSnackForms();
  } catch (e) {
    console.error('Failed to load products', e);
  }
}

function bindSnackForms() {
  document.querySelectorAll('.snackForm').forEach(form => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      const cash = form.querySelector('input[name="cash"]').value;
      const quantity = form.querySelector('input[name="quantity"]').value;
      const snack = form.dataset.snack;
      const price = form.dataset.price;
      const resultDiv = form.nextElementSibling;

      try {
        const response = await fetch('api.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ snack, price, cash, quantity })
        });

        const data = await response.json();

        if (data.success) {
          resultDiv.style.color = "green";
          resultDiv.innerHTML = `✅ Transaction successful! Your change is ₱${data.change}.`;
        } else {
          resultDiv.style.color = "red";
          resultDiv.innerHTML = `❌ ${data.message}`;
        }
      } catch (error) {
        resultDiv.style.color = "red";
        resultDiv.innerHTML = "⚠️ Server error — please try again.";
      }
    });
  });
}
