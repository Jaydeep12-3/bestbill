/**
 * billing.js - POS Billing Controller
 * Manages active carts, item calculations, offline invoicing, inventory stock adjustments,
 * and thermal print receipt rendering.
 */

let productsList = [];
let customersList = [];
let cart = [];

document.addEventListener('DOMContentLoaded', () => {
    loadBillingData();
    initBillingEvents();
    
    window.addEventListener('sync-completed', () => {
        loadBillingData();
    });
});

// ==========================================
// 1. Data Loader
// ==========================================
async function loadBillingData() {
    showLoader(true);
    
    // Load Products
    if (navigator.onLine) {
        try {
            const response = await fetch('api/products.php');
            const result = await response.json();
            if (result.success) {
                productsList = result.products;
                DB_CACHE.set('cached_products', productsList);
            }
        } catch (err) {
            console.error("Failed to load products, using cache: ", err);
            productsList = DB_CACHE.get('cached_products');
        }
    } else {
        productsList = DB_CACHE.get('cached_products');
    }
    
    // Load Customers
    if (navigator.onLine) {
        try {
            const response = await fetch('api/customers.php');
            const result = await response.json();
            if (result.success) {
                customersList = result.customers;
                DB_CACHE.set('cached_customers', customersList);
            }
        } catch (err) {
            console.error("Failed to load customers, using cache: ", err);
            customersList = DB_CACHE.get('cached_customers');
        }
    } else {
        customersList = DB_CACHE.get('cached_customers');
    }
    
    applyOfflineSalesToInventory();
    showLoader(false);
    
    populateCustomerDropdown();
    populateCategoryFilter();
    renderBillingGrid();
}

// Adjusts local inventory counts by subtracting items sold in unsynced bills
function applyOfflineSalesToInventory() {
    const queue = getSyncQueue();
    queue.bills.forEach(bill => {
        bill.items.forEach(item => {
            if (item.product_id) {
                const prod = productsList.find(p => p.id == item.product_id);
                if (prod) {
                    prod.stock = Math.max(0, prod.stock - item.quantity);
                }
            }
        });
    });
}

function populateCustomerDropdown() {
    const select = document.getElementById('bill-customer-select');
    if (!select) return;
    
    let html = '<option value="">Walk-in Customer</option>';
    customersList.forEach(c => {
        const isOfflineOnly = isNaN(c.id) || String(c.id).startsWith('off-');
        const offlineLabel = isOfflineOnly ? ' (local)' : '';
        html += `<option value="${c.id}">${escapeHtml(c.name)}${offlineLabel}</option>`;
    });
    select.innerHTML = html;
}

function populateCategoryFilter() {
    const select = document.getElementById('billing-cat-filter');
    if (!select) return;
    
    const categories = [...new Set(productsList.map(p => p.category).filter(Boolean))];
    let html = '<option value="">All Categories</option>';
    categories.forEach(cat => {
        html += `<option value="${escapeHtml(cat)}">${escapeHtml(cat)}</option>`;
    });
    select.innerHTML = html;
}

// ==========================================
// 2. Rendering Products Grid
// ==========================================
function renderBillingGrid() {
    const grid = document.getElementById('billing-grid');
    const searchVal = document.getElementById('billing-product-search').value.toLowerCase();
    const catVal = document.getElementById('billing-cat-filter').value;
    
    const filtered = productsList.filter(p => {
        const matchSearch = p.name.toLowerCase().includes(searchVal) || 
                            (p.category && p.category.toLowerCase().includes(searchVal));
        const matchCat = catVal === "" || p.category === catVal;
        return matchSearch && matchCat;
    });
    
    if (filtered.length === 0) {
        grid.innerHTML = `
            <div class="col-span-full py-12 text-center text-slate-450">
                <i class="fa-solid fa-face-frown text-3xl mb-2 text-slate-305"></i>
                <p class="text-xs">No matching products in catalog</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    filtered.forEach(p => {
        const stockInt = parseInt(p.stock);
        let stockLabel = '';
        let isOutOfStock = false;
        
        if (stockInt === 0) {
            stockLabel = '<span class="text-[9px] font-bold text-rose-500"><i class="fa-solid fa-triangle-exclamation"></i> Out</span>';
            isOutOfStock = true;
        } else if (stockInt < 5) {
            stockLabel = `<span class="text-[9px] font-bold text-amber-500">Low (${stockInt})</span>`;
        } else {
            stockLabel = `<span class="text-[9px] text-slate-400">Stock: ${stockInt}</span>`;
        }
        
        const cardBg = isOutOfStock ? 'opacity-85' : 'cursor-pointer';
        
        html += `
            <div onclick="addProductToCart(${p.id})" class="card-3d tilt-3d p-3 flex flex-col justify-between h-28 select-none transition-all duration-150 ${cardBg}">
                <div>
                    <h4 class="font-bold text-slate-800 dark:text-white text-xs truncate" title="${escapeHtml(p.name)}">${escapeHtml(p.name)}</h4>
                    <span class="text-[9px] text-slate-450 dark:text-slate-500 uppercase font-semibold">${p.category ? escapeHtml(p.category) : 'General'}</span>
                </div>
                <div class="flex justify-between items-center mt-2">
                    <span class="text-sm font-extrabold text-emerald-500">$${parseFloat(p.price).toFixed(2)}</span>
                    <div class="text-right flex flex-col items-end">
                        <span class="text-[8px] text-slate-400 capitalize">${p.unit}</span>
                        ${stockLabel}
                    </div>
                </div>
            </div>
        `;
    });
    grid.innerHTML = html;
}

// ==========================================
// 3. Cart Management Engine
// ==========================================
window.addProductToCart = function(productId) {
    const product = productsList.find(p => p.id == productId);
    if (!product) return;
    
    // Check if item is already in cart
    const cartIdx = cart.findIndex(item => item.product_id == productId);
    
    if (cartIdx !== -1) {
        // Increment quantity
        const newQty = cart[cartIdx].quantity + 1;
        if (newQty > product.stock && product.stock > 0) {
            showToast(`Selling quantity exceeds current stock level (${product.stock}).`, "warning");
        }
        cart[cartIdx].quantity = newQty;
        cart[cartIdx].total = newQty * cart[cartIdx].price;
    } else {
        // Add new cart record
        if (parseInt(product.stock) === 0) {
            showToast("Item is out of stock. Proceeding anyway.", "info");
        }
        cart.push({
            product_id: product.id,
            product_name: product.name,
            quantity: 1,
            price: parseFloat(product.price),
            unit: product.unit,
            total: parseFloat(product.price)
        });
    }
    
    renderCart();
    calculateCartTotals();
};

function renderCart() {
    const container = document.getElementById('cart-container');
    const emptyState = document.getElementById('cart-empty');
    
    if (cart.length === 0) {
        container.innerHTML = '';
        emptyState.classList.remove('hidden');
        return;
    }
    
    emptyState.classList.add('hidden');
    
    let html = '';
    cart.forEach((item, index) => {
        html += `
            <div class="p-3 bg-slate-50 dark:bg-darkbg-50/50 rounded-2xl border border-slate-100 dark:border-slate-800/80 flex items-center justify-between hover:scale-[1.01] transition-transform">
                <div class="flex-1 min-w-0 pr-3">
                    <h5 class="font-bold text-xs text-slate-850 dark:text-slate-200 truncate" title="${escapeHtml(item.product_name)}">${escapeHtml(item.product_name)}</h5>
                    <span class="text-[10px] font-semibold text-emerald-500">$${item.price.toFixed(2)} / ${item.unit}</span>
                </div>
                
                <!-- Qty selectors -->
                <div class="flex items-center space-x-2 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl px-1.5 py-1">
                    <button onclick="decrementCartItem(${index})" class="w-5 h-5 rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-750 flex items-center justify-center font-bold text-xs">-</button>
                    <span class="text-xs font-extrabold text-slate-800 dark:text-white min-w-[16px] text-center">${item.quantity}</span>
                    <button onclick="incrementCartItem(${index})" class="w-5 h-5 rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-750 flex items-center justify-center font-bold text-xs">+</button>
                </div>
                
                <!-- Item Total & Actions -->
                <div class="text-right pl-4 min-w-[70px] flex items-center justify-end space-x-2">
                    <span class="text-xs font-bold text-slate-800 dark:text-slate-100">$${item.total.toFixed(2)}</span>
                    <button onclick="removeCartItem(${index})" class="text-rose-500 hover:text-rose-600 p-1.5 rounded-lg transition-colors">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

window.incrementCartItem = function(index) {
    const item = cart[index];
    const product = productsList.find(p => p.id == item.product_id);
    const newQty = item.quantity + 1;
    
    if (product && newQty > product.stock && product.stock > 0) {
        showToast("Selling quantity exceeds current stock level.", "warning");
    }
    
    item.quantity = newQty;
    item.total = newQty * item.price;
    renderCart();
    calculateCartTotals();
};

window.decrementCartItem = function(index) {
    if (cart[index].quantity > 1) {
        cart[index].quantity -= 1;
        cart[index].total = cart[index].quantity * cart[index].price;
    } else {
        cart.splice(index, 1);
    }
    renderCart();
    calculateCartTotals();
};

window.removeCartItem = function(index) {
    cart.splice(index, 1);
    renderCart();
    calculateCartTotals();
};

function calculateCartTotals() {
    let subtotal = 0;
    let totalQty = 0;
    cart.forEach(item => {
        subtotal += item.total;
        totalQty += item.quantity;
    });
    
    document.getElementById('cart-subtotal').textContent = `$${subtotal.toFixed(2)}`;
    document.getElementById('cart-total').textContent = `$${subtotal.toFixed(2)}`;
    
    // Update PWA Mobile Cart badge
    const badge = document.getElementById('mobile-cart-badge');
    if (badge) {
        if (totalQty > 0) {
            badge.textContent = totalQty;
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    }
    
    const checkoutBtn = document.getElementById('checkout-btn');
    if (cart.length > 0) {
        checkoutBtn.disabled = false;
        checkoutBtn.className = "w-full flex items-center justify-center space-x-2 py-3.5 bg-gradient-to-r from-emerald-500 to-teal-600 text-white rounded-2xl font-extrabold shadow-lg shadow-emerald-500/20 hover:from-emerald-600 hover:to-teal-700 active:scale-98 transition-all cursor-pointer text-sm";
    } else {
        checkoutBtn.disabled = true;
        checkoutBtn.className = "w-full flex items-center justify-center space-x-2 py-3.5 bg-slate-200 dark:bg-slate-800 text-slate-400 dark:text-slate-500 rounded-2xl font-bold cursor-not-allowed transition-all duration-200 text-sm";
    }
}

// ==========================================
// 4. Invoicing Checkout & Receipt Generator
// ==========================================
async function handleCheckout() {
    if (cart.length === 0) return;
    
    const customerSelect = document.getElementById('bill-customer-select');
    const customerId = customerSelect.value;
    const paymentType = document.getElementById('payment-type').value;
    
    if (paymentType === 'khata' && !customerId) {
        showToast("Please select a registered customer to log a Khata (Udhar) bill.", "warning");
        customerSelect.focus();
        return;
    }
    
    const totalAmount = cart.reduce((acc, item) => acc + item.total, 0);
    const billNumber = 'BILL-' + Date.now() + '-' + Math.floor(1000 + Math.random() * 9000);
    
    const payload = {
        bill_number: billNumber,
        customer_id: customerId,
        payment_type: paymentType,
        total_amount: totalAmount,
        items: cart
    };
    
    const checkoutBtn = document.getElementById('checkout-btn');
    checkoutBtn.disabled = true;
    checkoutBtn.querySelector('span').textContent = "Processing...";
    
    const isTempCustomer = isNaN(customerId) || String(customerId).startsWith('off-c-');
    
    if (navigator.onLine && !isTempCustomer) {
        try {
            const response = await fetch('api/bills.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const result = await response.json();
            
            if (result.success) {
                showToast("Invoice processed successfully!", "success");
                displayReceipt(billNumber, paymentType, customerId, totalAmount, cart);
                clearCart();
            } else {
                showToast(result.message, "error");
                checkoutBtn.disabled = false;
                checkoutBtn.querySelector('span').textContent = "Complete Bill & Print";
            }
        } catch (err) {
            console.error("Server invoice save failed, fallback offline: ", err);
            saveOfflineBill(billNumber, paymentType, customerId, totalAmount, cart);
        }
    } else {
        saveOfflineBill(billNumber, paymentType, customerId, totalAmount, cart);
    }
}

function saveOfflineBill(billNumber, paymentType, customerId, totalAmount, items) {
    const payload = {
        bill_number: billNumber,
        customer_id: customerId,
        payment_type: paymentType,
        total_amount: totalAmount,
        items: items
    };
    
    // Add bill to sync queue
    addToSyncQueue('bills', payload);
    
    // If Khata: log transaction locally as well
    if (paymentType === 'khata' && customerId) {
        const txPayload = {
            action: 'add_transaction',
            id: `off-t-${Date.now()}`,
            customer_id: customerId,
            type: 'credit',
            amount: totalAmount,
            description: `Debit for Invoice #${billNumber}`,
            created_at: new Date().toISOString()
        };
        addToSyncQueue('transactions', txPayload);
        
        // Update customer balance local cache
        const custIdx = customersList.findIndex(c => c.id == customerId);
        if (custIdx !== -1) {
            customersList[custIdx].balance = parseFloat(customersList[custIdx].balance || 0) + totalAmount;
            DB_CACHE.set('cached_customers', customersList);
        }
    }
    
    // Update local products cache inventory to prevent double selling
    items.forEach(item => {
        const idx = productsList.findIndex(p => p.id == item.product_id);
        if (idx !== -1) {
            productsList[idx].stock = Math.max(0, productsList[idx].stock - item.quantity);
        }
    });
    DB_CACHE.set('cached_products', productsList);
    
    showToast("Bill recorded locally (offline status, pending sync).", "success");
    displayReceipt(billNumber, paymentType, customerId, totalAmount, items);
    clearCart();
    
    // Refresh catalog grids
    renderBillingGrid();
    populateCustomerDropdown();
}

function displayReceipt(billNumber, paymentType, customerId, totalAmount, items) {
    const modal = document.getElementById('receipt-modal');
    
    // Populate Shop Name from brand title
    const shopTitle = document.title.split(' - ')[0] || "BESTBILL";
    document.getElementById('receipt-shop-name').textContent = shopTitle;
    
    // Info
    document.getElementById('receipt-bill-number').textContent = billNumber;
    document.getElementById('receipt-date').textContent = new Date().toLocaleString();
    document.getElementById('receipt-pay-method').textContent = paymentType === 'khata' ? 'KHATA (UDHAR)' : 'CASH';
    
    const customerRow = document.getElementById('receipt-customer-row');
    if (customerId) {
        const customer = customersList.find(c => c.id == customerId);
        if (customer) {
            customerRow.classList.remove('hidden');
            document.getElementById('receipt-customer-name').textContent = customer.name;
        }
    } else {
        customerRow.classList.add('hidden');
    }
    
    // Items
    const itemsContainer = document.getElementById('receipt-items-container');
    let html = '';
    items.forEach(item => {
        html += `
            <div class="grid grid-cols-12 text-[10px] leading-tight">
                <div class="col-span-6 font-semibold">${escapeHtml(item.product_name)}</div>
                <div class="col-span-2 text-right">${item.quantity} ${item.unit}</div>
                <div class="col-span-4 text-right">$${parseFloat(item.total).toFixed(2)}</div>
            </div>
        `;
    });
    itemsContainer.innerHTML = html;
    
    // Totals
    document.getElementById('receipt-subtotal').textContent = `$${parseFloat(totalAmount).toFixed(2)}`;
    document.getElementById('receipt-grand-total').textContent = `$${parseFloat(totalAmount).toFixed(2)}`;
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function clearCart() {
    cart = [];
    renderCart();
    calculateCartTotals();
}

// ==========================================
// 5. General Events binding
// ==========================================
function initBillingEvents() {
    document.getElementById('billing-product-search').addEventListener('input', renderBillingGrid);
    document.getElementById('billing-cat-filter').addEventListener('change', renderBillingGrid);
    
    document.getElementById('clear-cart-btn').addEventListener('click', () => {
        if (cart.length > 0 && confirm("Are you sure you want to clear your active cart?")) {
            clearCart();
        }
    });
    
    document.getElementById('checkout-btn').addEventListener('click', handleCheckout);
    
    // Modal closes
    document.getElementById('close-receipt-btn').addEventListener('click', closeReceiptModal);
    document.getElementById('close-modal-done-btn').addEventListener('click', closeReceiptModal);
    
    // Print/Save PDF
    document.getElementById('download-pdf-btn').addEventListener('click', () => {
        window.print();
    });

    // PWA Mobile Tab Switches
    const tabCatalog = document.getElementById('mobile-tab-catalog');
    const tabCart = document.getElementById('mobile-tab-cart');
    const catalogPanel = document.getElementById('billing-catalog-panel');
    const cartPanel = document.getElementById('billing-cart-panel');

    if (tabCatalog && tabCart && catalogPanel && cartPanel) {
        tabCatalog.addEventListener('click', () => {
            // Style active
            tabCatalog.className = "flex-1 py-2.5 text-center text-xs font-bold text-emerald-500 bg-emerald-50 dark:bg-emerald-950/20 rounded-xl transition-all duration-200";
            tabCart.className = "flex-1 py-2.5 text-center text-xs font-bold text-slate-400 dark:text-slate-500 hover:text-slate-700 rounded-xl transition-all duration-200 relative";
            
            // Toggle view
            catalogPanel.classList.remove('hidden');
            catalogPanel.classList.add('flex');
            cartPanel.classList.remove('flex');
            cartPanel.classList.add('hidden');
        });

        tabCart.addEventListener('click', () => {
            // Style active
            tabCart.className = "flex-1 py-2.5 text-center text-xs font-bold text-emerald-500 bg-emerald-50 dark:bg-emerald-950/20 rounded-xl transition-all duration-200 relative";
            tabCatalog.className = "flex-1 py-2.5 text-center text-xs font-bold text-slate-400 dark:text-slate-500 hover:text-slate-700 rounded-xl transition-all duration-200";
            
            // Toggle view
            catalogPanel.classList.remove('flex');
            catalogPanel.classList.add('hidden');
            cartPanel.classList.remove('hidden');
            cartPanel.classList.add('flex');
        });
    }
}

function closeReceiptModal() {
    const modal = document.getElementById('receipt-modal');
    modal.classList.remove('flex');
    modal.classList.add('hidden');
}

function showLoader(visible) {
    const loader = document.getElementById('billing-loader');
    if (!loader) return;
    if (visible) loader.classList.remove('hidden');
    else loader.classList.add('hidden');
}

function escapeHtml(str) {
    if (!str) return '';
    return str
         .replace(/&/g, "&amp;")
         .replace(/</g, "&lt;")
         .replace(/>/g, "&gt;")
         .replace(/"/g, "&quot;")
         .replace(/'/g, "&#039;");
}
