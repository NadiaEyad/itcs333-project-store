// PROVIDED — shared frontend shell with graceful-degradation helper.
// Each module's page lives under public/<module>/; this is the shared shell.

'use strict';

// Graceful degradation: show an inline banner when a dependency endpoint errors
// (e.g., a module returns MODULE_UNAVAILABLE / 503). Never let the page crash.
function showBanner(message) {
  const banner = document.getElementById('error-banner');
  if (!banner) return;
  banner.textContent = message;
  banner.style.display = 'block';
}

function hideBanner() {
  const banner = document.getElementById('error-banner');
  if (banner) banner.style.display = 'none';
}

// Fetch wrapper that degrades gracefully on 503/network errors.
async function apiFetch(path, options) {
  try {
    const res = await fetch(path, options);
    if (res.status === 503) {
      showBanner('A service is temporarily unavailable (503). Some features may not work.');
      return null;
    }
    return res;
  } catch (e) {
    showBanner('A service is unreachable. Some features may not work.');
    return null;
  }
}

async function loadProducts() {
  const list = document.getElementById('product-list');
  if (!list) return;

  const res = await apiFetch('api/catalog/products');
  if (!res) return;
  if (!res.ok) {
    showBanner(`Unable to load products (${res.status}).`);
    return;
  }

  const body = await res.json();
  if (!body.data) return;
 list.innerHTML = body.data.map((p) =>
  `<div class="card">
    <h3>${escapeHtml(p.name)}</h3>
    <p>$${Number(p.price).toFixed(2)}</p>
    <button onclick="addProductToCart(${Number(p.id)})">
      Add to Cart
    </button>
  </div>`
).join('');}


async function addProductToCart(productId) {
  try {
    const response = await fetch('/api/cart', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        product_id: productId,
        qty: 1
      })
    });

    const result = await response.json();

    if (!response.ok) {
      throw new Error(result.error || 'Failed to add product');
    }

    alert('Product added successfully!');

  } catch (error) {
    alert(error.message);
  }
}

function escapeHtml(s) {
  return String(s).replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));
}

document.addEventListener('DOMContentLoaded', loadProducts);
