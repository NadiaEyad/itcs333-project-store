const CART_PATH = '/m3_cart/';
const currentPath = window.location.pathname;
const cartIndex = currentPath.lastIndexOf(CART_PATH);
const APP_BASE = cartIndex >= 0
    ? currentPath.slice(0, cartIndex)
    : '';

const API = `${APP_BASE}/api/cart`;
// Show messages
function showMessage(text, isError = false) {
    const message = document.getElementById('message');
    message.textContent = text;
    message.style.color = isError ? 'red' : 'green';
}

// Load cart items
async function loadCart() {
    try {
        const response = await fetch(API);
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.error || 'Failed to load cart');
        }

        const cartItems = document.getElementById('cart-items');
        const total = document.getElementById('cart-total');

        cartItems.innerHTML = '';

        if (result.data.length === 0) {
            cartItems.innerHTML = '<p class="empty">Your cart is empty.</p>';
        }

        result.data.forEach(item => {
            cartItems.innerHTML += `
                <div class="cart-item">
                    <div>
                        <strong>Product #${item.product_id}</strong>
                        <p>Price: $${Number(item.unit_price).toFixed(2)}</p>
                        <p>Subtotal: $${Number(item.subtotal).toFixed(2)}</p>
                    </div>

                    <div class="item-controls">
                        <input type="number" min="1"
                            id="qty-${item.id}" value="${item.qty}">

                        <button onclick="updateCart(${item.id})">
                            Update
                        </button>

                        <button class="remove"
                            onclick="removeCart(${item.id})">
                            Remove
                        </button>
                    </div>
                </div>
            `;
        });

        total.textContent = Number(result.total).toFixed(2);

    } catch (error) {
        showMessage(error.message, true);
    }
}

// Add product to cart
async function addToCart(event) {
    event.preventDefault();

    const productId = Number(document.getElementById('product-id').value);
    const qty = Number(document.getElementById('product-qty').value);

    if (!Number.isInteger(productId) || productId < 1 ||
        !Number.isInteger(qty) || qty < 1) {
        showMessage('Enter a valid product ID and quantity.', true);
        return;
    }

    try {
        const response = await fetch(API, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                product_id: productId,
                qty: qty
            })
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.error || 'Could not add product');
        }

        showMessage('Product added successfully!');
        document.getElementById('add-form').reset();
        document.getElementById('product-qty').value = 1;

        loadCart();

    } catch (error) {
        showMessage(error.message, true);
    }
}

// Update product quantity
async function updateCart(id) {
    const qty = Number(document.getElementById('qty-' + id).value);

    if (!Number.isInteger(qty) || qty < 1) {
        showMessage('Quantity must be at least 1.', true);
        return;
    }

    try {
        const response = await fetch(API + '/' + id, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ qty: qty })
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.error || 'Could not update quantity');
        }

        showMessage('Quantity updated successfully!');
        loadCart();

    } catch (error) {
        showMessage(error.message, true);
    }
}

// Remove product from cart
async function removeCart(id) {
    try {
        const response = await fetch(API + '/' + id, {
            method: 'DELETE'
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.error || 'Could not remove product');
        }

        showMessage('Product removed successfully!');
        loadCart();

    } catch (error) {
        showMessage(error.message, true);
    }
}


// Checkout and create order
async function checkout() {
    try {
        const response = await fetch(`${APP_BASE}/api/orders`, {
            method: 'POST'
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.error || 'Checkout failed');
        }

        showMessage(
            `Order #${result.id} created successfully!`
        );

        await loadCart();

    } catch (error) {
        showMessage(error.message, true);
    }
}

// Button events
document.getElementById('add-form').addEventListener('submit', addToCart);

document.getElementById('refresh-cart').addEventListener('click', loadCart);

document.getElementById('checkout-button')
    .addEventListener('click', checkout);

// Load cart when page opens
loadCart();
