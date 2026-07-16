/**
 * products.js - Client-Side Controller for Product Inventory Module
 * Fully handles online/offline states, search filtering, and synchronization queuing.
 */

let productsList = [];
let categoriesList = [];

document.addEventListener('DOMContentLoaded', () => {
    loadProducts();
    initProductEvents();
    
    // Listen for global sync completed event to reload
    window.addEventListener('sync-completed', () => {
        loadProducts();
    });
});

// ==========================================
// 1. Data Loader (Hybrid Local/Server)
// ==========================================
async function loadProducts() {
    showLoader(true);
    
    if (navigator.onLine) {
        try {
            const response = await fetch('api/products.php');
            const result = await response.json();
            
            if (result.success) {
                productsList = result.products;
                // Sync Local Cache
                DB_CACHE.set('cached_products', productsList);
            }
        } catch (err) {
            console.error("Failed to load products from server, falling back to cache: ", err);
            productsList = DB_CACHE.get('cached_products');
        }
    } else {
        // Offline mode: load from cache
        productsList = DB_CACHE.get('cached_products');
    }
    
    // Inject any items in the local sync queue (not yet synced) so the user sees their changes
    applySyncQueueChanges();
    
    showLoader(false);
    renderProducts();
    populateCategoryFilters();
}

// Incorporates unsynced products in current view
function applySyncQueueChanges() {
    const queue = getSyncQueue();
    
    // Handle offline creations
    queue.products.forEach(qItem => {
        if (qItem.action === 'create') {
            // Check if already in productsList
            if (!productsList.some(p => p.id === qItem.id)) {
                productsList.push(qItem);
            }
        } else if (qItem.action === 'update') {
            const idx = productsList.findIndex(p => p.id == qItem.id);
            if (idx !== -1) {
                productsList[idx] = { ...productsList[idx], ...qItem };
            }
        } else if (qItem.action === 'delete') {
            productsList = productsList.filter(p => p.id != qItem.id);
        }
    });
}

// ==========================================
// 2. Rendering Engines (Desktop & Mobile)
// ==========================================
function renderProducts() {
    const tableBody = document.getElementById('products-table-body');
    const mobileGrid = document.getElementById('products-mobile-grid');
    const emptyState = document.getElementById('products-empty');
    
    const searchVal = document.getElementById('product-search').value.toLowerCase();
    const catVal = document.getElementById('category-filter').value;
    const stockVal = document.getElementById('stock-filter').value;
    
    // Filtered List
    const filtered = productsList.filter(p => {
        const matchesSearch = p.name.toLowerCase().includes(searchVal) || 
                              (p.category && p.category.toLowerCase().includes(searchVal));
        const matchesCategory = catVal === "" || p.category === catVal;
        
        let matchesStock = true;
        if (stockVal === 'low') {
            matchesStock = p.stock > 0 && p.stock < 5;
        } else if (stockVal === 'out') {
            matchesStock = parseInt(p.stock) === 0;
        }
        
        return matchesSearch && matchesCategory && matchesStock;
    });
    
    // Empty State Check
    if (filtered.length === 0) {
        tableBody.innerHTML = '';
        mobileGrid.innerHTML = '';
        emptyState.classList.remove('hidden');
        return;
    }
    
    emptyState.classList.add('hidden');
    
    // Render Desktop Table
    let tableHtml = '';
    // Render Mobile Cards
    let mobileHtml = '';
    
    filtered.forEach(p => {
        // Stock Badge styling
        let stockBadge = '';
        const stockInt = parseInt(p.stock);
        if (stockInt === 0) {
            stockBadge = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-600 dark:bg-rose-950/30 dark:text-rose-450 border border-rose-100 dark:border-rose-900/50"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Out of Stock</span>`;
        } else if (stockInt < 5) {
            stockBadge = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-600 dark:bg-amber-950/30 dark:text-amber-450 border border-amber-100 dark:border-amber-900/50"><i class="fa-solid fa-circle-exclamation mr-1"></i>Low Stock (${p.stock})</span>`;
        } else {
            stockBadge = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-600 dark:bg-emerald-950/30 dark:text-emerald-450 border border-emerald-100 dark:border-emerald-900/50">${p.stock} ${p.unit}s</span>`;
        }
        
        const isOfflineOnly = isNaN(p.id) || String(p.id).startsWith('off-');
        const offlineIndicator = isOfflineOnly ? ` <span class="bg-amber-150 text-amber-800 dark:bg-amber-950/40 dark:text-amber-400 border border-amber-300/40 text-[9px] font-bold px-1.5 py-0.5 rounded-full">Offline Local</span>` : '';
        
        // Table row
        tableHtml += `
            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-all duration-150">
                <td class="px-6 py-4">
                    <div class="font-semibold text-slate-850 dark:text-white flex items-center">${escapeHtml(p.name)}${offlineIndicator}</div>
                    <span class="text-xs text-slate-400">${p.unit}</span>
                </td>
                <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">
                    ${p.category ? escapeHtml(p.category) : '<span class="italic text-slate-300 dark:text-slate-600">Uncategorized</span>'}
                </td>
                <td class="px-6 py-4 font-bold text-slate-800 dark:text-slate-200">
                    $${parseFloat(p.price).toFixed(2)}
                </td>
                <td class="px-6 py-4 text-sm">
                    ${stockBadge}
                </td>
                <td class="px-6 py-4 text-right space-x-1">
                    <button onclick="editProduct(${p.id})" class="p-2 text-emerald-500 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 rounded-lg transition-colors" title="Edit">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </button>
                    <button onclick="deleteProduct(${p.id})" class="p-2 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/30 rounded-lg transition-colors" title="Delete">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </td>
            </tr>
        `;
        
        // Mobile cards
        mobileHtml += `
            <div class="p-4 flex justify-between items-center bg-white dark:bg-darkbg-100 hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors">
                <div class="space-y-1">
                    <div class="font-bold text-slate-800 dark:text-white text-sm flex items-center">${escapeHtml(p.name)}${offlineIndicator}</div>
                    <div class="flex items-center space-x-2 text-xs">
                        <span class="font-semibold text-emerald-500">$${parseFloat(p.price).toFixed(2)} / ${p.unit}</span>
                        <span class="text-slate-300 dark:text-slate-700">|</span>
                        <span class="text-slate-400">${p.category ? escapeHtml(p.category) : 'General'}</span>
                    </div>
                    <div class="pt-0.5">${stockBadge}</div>
                </div>
                <div class="flex items-center space-x-1">
                    <button onclick="editProduct(${p.id})" class="p-2.5 text-emerald-500 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 rounded-xl">
                        <i class="fa-solid fa-pen"></i>
                    </button>
                    <button onclick="deleteProduct(${p.id})" class="p-2.5 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/20 rounded-xl">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
    });
    
    tableBody.innerHTML = tableHtml;
    mobileGrid.innerHTML = mobileHtml;
}

// Populates unique categories into filters
function populateCategoryFilters() {
    const select = document.getElementById('category-filter');
    const datalist = document.getElementById('categories-list');
    
    const categories = [...new Set(productsList.map(p => p.category).filter(Boolean))];
    
    // Select filter
    let selectHtml = '<option value="">All Categories</option>';
    categories.forEach(cat => {
        selectHtml += `<option value="${escapeHtml(cat)}">${escapeHtml(cat)}</option>`;
    });
    select.innerHTML = selectHtml;
    
    // Modal autocomplete datalist
    let datalistHtml = '';
    categories.forEach(cat => {
        datalistHtml += `<option value="${escapeHtml(cat)}">`;
    });
    datalist.innerHTML = datalistHtml;
}

// ==========================================
// 3. UI Interactions & Event Handlers
// ==========================================
function initProductEvents() {
    // Add Product button triggers modal
    document.getElementById('add-product-btn').addEventListener('click', () => {
        openModal();
    });
    
    // Close Modal triggers
    document.getElementById('close-modal-btn').addEventListener('click', closeModal);
    document.getElementById('cancel-modal-btn').addEventListener('click', closeModal);
    
    // Search & Filter event bindings
    document.getElementById('product-search').addEventListener('input', renderProducts);
    document.getElementById('category-filter').addEventListener('change', renderProducts);
    document.getElementById('stock-filter').addEventListener('change', renderProducts);
    
    // Form Submission
    document.getElementById('product-form').addEventListener('submit', handleFormSubmit);
}

function openModal(product = null) {
    const modal = document.getElementById('product-modal');
    const form = document.getElementById('product-form');
    const title = document.getElementById('modal-title');
    
    form.reset();
    
    if (product) {
        title.textContent = "Edit Product Details";
        document.getElementById('product-id').value = product.id;
        document.getElementById('modal-product-name').value = product.name;
        document.getElementById('modal-product-price').value = product.price;
        document.getElementById('modal-product-unit').value = product.unit;
        document.getElementById('modal-product-category').value = product.category || '';
        document.getElementById('modal-product-stock').value = product.stock;
    } else {
        title.textContent = "Add New Product";
        document.getElementById('product-id').value = '';
    }
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeModal() {
    const modal = document.getElementById('product-modal');
    modal.classList.remove('flex');
    modal.classList.add('hidden');
}

// Form Submission handling (Offline vs Online)
async function handleFormSubmit(e) {
    e.preventDefault();
    
    const form = e.target;
    const id = document.getElementById('product-id').value;
    const name = document.getElementById('modal-product-name').value.trim();
    const price = parseFloat(document.getElementById('modal-product-price').value);
    const unit = document.getElementById('modal-product-unit').value;
    const category = document.getElementById('modal-product-category').value.trim();
    const stock = parseInt(document.getElementById('modal-product-stock').value) || 0;
    
    const action = id ? 'update' : 'create';
    
    if (navigator.onLine) {
        // ONLINE SUBMISSION
        const payload = { action, id, name, price, unit, category, stock };
        
        try {
            const response = await fetch('api/products.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const result = await response.json();
            
            if (result.success) {
                showToast(result.message, "success");
                closeModal();
                loadProducts();
            } else {
                showToast(result.message, "error");
            }
        } catch (err) {
            console.error("Server creation failed, queuing offline: ", err);
            saveOfflineProduct(action, id, name, price, unit, category, stock);
        }
    } else {
        // OFFLINE SUBMISSION
        saveOfflineProduct(action, id, name, price, unit, category, stock);
    }
}

// Saves operation offline in local queue
function saveOfflineProduct(action, id, name, price, unit, category, stock) {
    const tempId = id ? id : `off-p-${Date.now()}`;
    const payload = {
        action,
        id: tempId,
        name,
        price,
        unit,
        category,
        stock
    };
    
    // Add to Local Sync Queue
    addToSyncQueue('products', payload);
    
    showToast(id ? "Product updates saved locally (pending sync)." : "Product added locally (pending sync).", "success");
    closeModal();
    
    // Reload items locally from combined list
    loadProducts();
}

// ==========================================
// 4. Edit & Delete Action Triggers
// ==========================================
window.editProduct = function(productId) {
    const product = productsList.find(p => p.id == productId);
    if (product) {
        openModal(product);
    }
};

window.deleteProduct = async function(productId) {
    if (!confirm("Are you sure you want to delete this product? This will remove it from catalog immediately.")) return;
    
    if (navigator.onLine && !isNaN(productId)) {
        // ONLINE DELETE
        try {
            const response = await fetch('api/products.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id: productId })
            });
            const result = await response.json();
            if (result.success) {
                showToast(result.message, "success");
                loadProducts();
            } else {
                showToast(result.message, "error");
            }
        } catch (err) {
            console.error("Delete failed, queuing offline: ", err);
            queueOfflineDelete(productId);
        }
    } else {
        // OFFLINE DELETE
        queueOfflineDelete(productId);
    }
};

function queueOfflineDelete(productId) {
    // If it's a temporary product not yet on the server, just remove it from the queues
    const isTemp = isNaN(productId) || String(productId).startsWith('off-');
    
    if (isTemp) {
        // Remove from products sync queue
        let queueKey = 'sync_queue_products';
        let pQueue = DB_CACHE.get(queueKey);
        pQueue = pQueue.filter(p => p.id != productId);
        DB_CACHE.set(queueKey, pQueue);
    } else {
        // Server product - queue a delete operation
        addToSyncQueue('products', { action: 'delete', id: productId });
    }
    
    showToast("Product deleted locally (pending sync).", "success");
    loadProducts();
}

// ==========================================
// 5. Utility Helpers
// ==========================================
function showLoader(visible) {
    const loader = document.getElementById('products-loader');
    if (!loader) return;
    
    if (visible) {
        loader.classList.remove('hidden');
    } else {
        loader.classList.add('hidden');
    }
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
