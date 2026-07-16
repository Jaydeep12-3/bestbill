<?php
// products.php - Product Inventory Management UI
require_once __DIR__ . '/../includes/auth.php';
require_login();
?>

<div class="max-w-7xl mx-auto space-y-6 animate-fade-in-up">
    <!-- Header Summary Card -->
    <div class="bg-white dark:bg-darkbg-100 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h3 class="text-xl font-bold text-slate-800 dark:text-white">Product Catalog</h3>
            <p class="text-sm text-slate-500 dark:text-slate-400">Manage and track shop inventory, stock counts, and units.</p>
        </div>
        <button id="add-product-btn" class="w-full sm:w-auto flex items-center justify-center space-x-2 px-5 py-3 bg-emerald-500 hover:bg-emerald-600 text-white rounded-2xl font-semibold shadow-lg shadow-emerald-500/20 transition-all duration-200">
            <i class="fa-solid fa-circle-plus"></i>
            <span>Add New Product</span>
        </button>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white dark:bg-darkbg-100 p-4 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col md:flex-row gap-3">
        <div class="flex-1 relative">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                <i class="fa-solid fa-magnifying-glass text-sm"></i>
            </span>
            <input type="text" id="product-search" class="w-full pl-10 pr-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="Search product name or category...">
        </div>
        <div class="flex gap-2">
            <select id="category-filter" class="px-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-700 dark:text-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <option value="">All Categories</option>
            </select>
            <select id="stock-filter" class="px-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-700 dark:text-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <option value="all">All Inventory</option>
                <option value="low">Low Stock (&lt; 5)</option>
                <option value="out">Out of Stock (0)</option>
            </select>
        </div>
    </div>

    <!-- Desktop Products Table / Mobile Grid -->
    <div class="bg-white dark:bg-darkbg-100 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <!-- Loader -->
        <div id="products-loader" class="p-12 text-center text-slate-500 dark:text-slate-400">
            <i class="fa-solid fa-circle-notch animate-spin text-3xl text-emerald-500 mb-2"></i>
            <p class="text-sm">Loading products catalog...</p>
        </div>

        <!-- Empty State -->
        <div id="products-empty" class="hidden p-12 text-center text-slate-500 dark:text-slate-400">
            <i class="fa-solid fa-box-open text-4xl text-slate-300 dark:text-slate-700 mb-3"></i>
            <p class="text-base font-semibold">No products found</p>
            <p class="text-xs mt-1">Start adding items to list them in your billing module.</p>
        </div>

        <!-- Desktop View (Table) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-darkbg-50/50 border-b border-slate-200 dark:border-slate-800 text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                        <th class="px-6 py-4">Product Name</th>
                        <th class="px-6 py-4">Category</th>
                        <th class="px-6 py-4">Price</th>
                        <th class="px-6 py-4">Stock</th>
                        <th class="px-6 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="products-table-body" class="divide-y divide-slate-100 dark:divide-slate-800">
                    <!-- Loaded dynamically -->
                </tbody>
            </table>
        </div>

        <!-- Mobile View (Cards) -->
        <div id="products-mobile-grid" class="md:hidden divide-y divide-slate-100 dark:divide-slate-800">
            <!-- Loaded dynamically -->
        </div>
    </div>
</div>

<!-- ========================================================
     MODAL: Add/Edit Product
========================================================= -->
<div id="product-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 dark:bg-black/80 backdrop-blur-sm hidden animate-fade-in">
    <div class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-3xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden animate-fade-in-up">
        <!-- Header -->
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center bg-slate-50/50 dark:bg-slate-900/50">
            <h4 id="modal-title" class="text-lg font-bold text-slate-800 dark:text-white">Add New Product</h4>
            <button id="close-modal-btn" class="text-slate-400 hover:text-slate-600 dark:hover:text-white transition-colors duration-150">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <!-- Form -->
        <form id="product-form" class="p-6 space-y-4">
            <input type="hidden" id="product-id" name="id" value="">
            
            <div>
                <label for="modal-product-name" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Product Name *</label>
                <input type="text" id="modal-product-name" name="name" required class="block w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="e.g. Milk Packet 1L">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="modal-product-price" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Selling Price *</label>
                    <input type="number" id="modal-product-price" name="price" step="0.01" min="0.01" required class="block w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="0.00">
                </div>
                <div>
                    <label for="modal-product-unit" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Measurement Unit *</label>
                    <select id="modal-product-unit" name="unit" required class="block w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-850 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <option value="piece">Piece (pc)</option>
                        <option value="kg">Kilogram (kg)</option>
                        <option value="liter">Liter (L)</option>
                        <option value="packet">Packet (pkt)</option>
                        <option value="box">Box (box)</option>
                        <option value="dozen">Dozen (dz)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="modal-product-category" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Category</label>
                    <input type="text" id="modal-product-category" name="category" list="categories-list" class="block w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="e.g. Dairy">
                    <datalist id="categories-list">
                        <!-- Filled dynamically -->
                    </datalist>
                </div>
                <div>
                    <label for="modal-product-stock" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Initial Stock Count</label>
                    <input type="number" id="modal-product-stock" name="stock" min="0" class="block w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="0">
                </div>
            </div>

            <!-- Action buttons -->
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex justify-end space-x-2">
                <button type="button" id="cancel-modal-btn" class="px-4 py-2.5 border border-slate-200 dark:border-slate-750 text-slate-700 dark:text-slate-300 text-sm font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-850">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-bold rounded-xl shadow-lg shadow-emerald-500/10">
                    Save Product
                </button>
            </div>
        </form>
    </div>
</div>
