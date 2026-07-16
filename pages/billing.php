<?php
// billing.php - POS Billing Screen
require_once __DIR__ . '/../includes/auth.php';
require_login();
?>

<!-- Mobile Tab Switcher (Visible on mobile only) -->
<div class="lg:hidden flex border border-slate-200 dark:border-slate-800 bg-white dark:bg-darkbg-100 rounded-2xl p-1 mb-4 flex-shrink-0">
    <button id="mobile-tab-catalog" class="flex-1 py-2.5 text-center text-xs font-bold text-emerald-500 bg-emerald-50 dark:bg-emerald-950/20 rounded-xl transition-all duration-200">
        <i class="fa-solid fa-table-cells mr-1"></i>Products Catalog
    </button>
    <button id="mobile-tab-cart" class="flex-1 py-2.5 text-center text-xs font-bold text-slate-400 dark:text-slate-500 hover:text-slate-700 rounded-xl transition-all duration-200 relative">
        <i class="fa-solid fa-cart-shopping mr-1"></i>Active Cart
        <span id="mobile-cart-badge" class="hidden absolute top-2 right-4 bg-emerald-500 text-white text-[8px] font-extrabold w-4 h-4 flex items-center justify-center rounded-full">0</span>
    </button>
</div>

<div class="max-w-7xl mx-auto flex flex-col lg:flex-row gap-6 h-[calc(100vh-13.5rem)] lg:h-[calc(100vh-10rem)] items-stretch animate-fade-in-up overflow-hidden">
    
    <!-- LEFT PANEL: CART & CHECKOUT (Full on mobile, 40% on desktop) -->
    <div id="billing-cart-panel" class="hidden lg:flex w-full lg:w-5/12 bg-white dark:bg-darkbg-100 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex-col overflow-hidden h-full">
        <!-- Panel Title -->
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center bg-slate-50/50 dark:bg-darkbg-100/50">
            <h3 class="font-bold text-slate-850 dark:text-white flex items-center">
                <i class="fa-solid fa-cart-shopping text-emerald-500 mr-2 text-sm"></i>Cart Items
            </h3>
            <button id="clear-cart-btn" class="text-xs font-semibold text-rose-500 hover:text-rose-600 flex items-center space-x-1">
                <i class="fa-solid fa-trash-can"></i>
                <span>Clear All</span>
            </button>
        </div>
        
        <!-- Cart Items Scroll Area -->
        <div id="cart-container" class="flex-1 overflow-y-auto p-4 space-y-3">
            <!-- Empty Cart state -->
            <div id="cart-empty" class="h-full flex flex-col items-center justify-center text-center text-slate-450 p-6">
                <i class="fa-solid fa-basket-shopping text-3xl text-slate-200 dark:text-slate-800 mb-3 animate-pulse"></i>
                <p class="text-xs font-semibold">Your cart is empty</p>
                <p class="text-[10px] max-w-[200px] mt-0.5">Click product cards on the right side to build an invoice.</p>
            </div>
            
            <!-- Cart items populated here -->
        </div>
        
        <!-- Checkout Section -->
        <div class="p-5 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-darkbg-100/50 space-y-4">
            
            <!-- Customer & Payment Options -->
            <div class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <!-- Payment Type Selection -->
                    <div>
                        <label for="payment-type" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Method</label>
                        <select id="payment-type" class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-350 focus:ring-2 focus:ring-emerald-500">
                            <option value="cash">Cash Payment</option>
                            <option value="khata">Khata (Udhar)</option>
                        </select>
                    </div>
                    
                    <!-- Customer Selection dropdown -->
                    <div>
                        <label for="bill-customer-select" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Customer</label>
                        <select id="bill-customer-select" class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-700 dark:text-slate-350 focus:ring-2 focus:ring-emerald-500">
                            <option value="">Walk-in Customer</option>
                            <!-- Customers populated dynamically -->
                        </select>
                    </div>
                </div>
            </div>

            <!-- Pricing Summary -->
            <div class="border-t border-dashed border-slate-200 dark:border-slate-800 pt-3 space-y-1.5 text-sm">
                <div class="flex justify-between text-slate-550 dark:text-slate-400 text-xs">
                    <span>Subtotal</span>
                    <span id="cart-subtotal">$0.00</span>
                </div>
                <div class="flex justify-between font-bold text-slate-800 dark:text-white text-base">
                    <span>Total Amount</span>
                    <span id="cart-total" class="text-emerald-500">$0.00</span>
                </div>
            </div>
            
            <!-- Checkout Action Button -->
            <button id="checkout-btn" disabled class="w-full flex items-center justify-center space-x-2 py-3.5 bg-slate-300 dark:bg-slate-800 text-slate-500 dark:text-slate-500 rounded-2xl font-bold cursor-not-allowed transition-all duration-200 text-sm">
                <i class="fa-solid fa-file-invoice"></i>
                <span>Complete Bill &amp; Print</span>
            </button>
        </div>
    </div>
    
    <!-- RIGHT PANEL: PRODUCT GRID (Full on mobile, 60% on desktop) -->
    <div id="billing-catalog-panel" class="flex w-full lg:w-7/12 bg-white dark:bg-darkbg-100 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex-col overflow-hidden h-full">
        <!-- Search bar -->
        <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" id="billing-product-search" class="w-full pl-9 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="Search item catalog...">
            </div>
            <!-- Quick Category Selection filter -->
            <select id="billing-cat-filter" class="px-3 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-750 dark:text-slate-350 focus:ring-2 focus:ring-emerald-500">
                <option value="">All Categories</option>
            </select>
        </div>
        
        <!-- Products Grid catalog -->
        <div id="billing-grid" class="flex-1 overflow-y-auto p-4 grid grid-cols-2 sm:grid-cols-3 gap-3 perspective-1000">
            <!-- Loader -->
            <div id="billing-loader" class="col-span-full py-12 text-center text-slate-400">
                <i class="fa-solid fa-circle-notch animate-spin text-2xl text-emerald-500 mb-2"></i>
                <p class="text-xs">Fetching items...</p>
            </div>
            <!-- Grid cards loaded dynamically -->
        </div>
    </div>
</div>

<!-- ========================================================
     MODAL: Receipt Print / PDF layout
========================================================= -->
<div id="receipt-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 dark:bg-black/80 backdrop-blur-sm hidden animate-fade-in">
    <div class="bg-white dark:bg-slate-900 w-full max-w-sm rounded-3xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden flex flex-col h-[90vh] animate-fade-in-up">
        
        <!-- Modal Toolbar (No-Print) -->
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center bg-slate-50/50 dark:bg-slate-900/50 no-print flex-shrink-0">
            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Print Invoice Receipt</h4>
            <button id="close-receipt-btn" class="text-slate-400 hover:text-slate-600 dark:hover:text-white">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>
        
        <!-- Receipt Print Frame -->
        <div class="flex-1 overflow-y-auto p-6 bg-white dark:bg-slate-900">
            
            <!-- Receipt Layout wrapper (thermal printer layout style) -->
            <div id="receipt-print-modal" class="font-mono text-xs text-black dark:text-white bg-white dark:bg-slate-900 p-2 space-y-4">
                
                <!-- Shop Details Header -->
                <div class="text-center space-y-1">
                    <h3 id="receipt-shop-name" class="font-extrabold text-base uppercase text-slate-800 dark:text-white">SHOP NAME</h3>
                    <p class="text-[10px] text-slate-450 dark:text-slate-400">Smart Shop Assistant Bill</p>
                    <div class="border-b border-dashed border-slate-350 dark:border-slate-700 py-1"></div>
                </div>
                
                <!-- Bill info -->
                <div class="space-y-1 text-[10px] text-slate-500 dark:text-slate-400">
                    <div class="flex justify-between">
                        <span>Invoice No:</span>
                        <span id="receipt-bill-number" class="font-bold text-slate-800 dark:text-white">BILL-XYZ</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Date &amp; Time:</span>
                        <span id="receipt-date">2026-07-16 10:10</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Payment:</span>
                        <span id="receipt-pay-method" class="font-semibold uppercase text-emerald-500">CASH</span>
                    </div>
                    <div id="receipt-customer-row" class="flex justify-between hidden">
                        <span>Customer:</span>
                        <span id="receipt-customer-name" class="font-semibold">Walk-in</span>
                    </div>
                    <div class="border-b border-dashed border-slate-350 dark:border-slate-700 py-1"></div>
                </div>
                
                <!-- Table Headers -->
                <div class="grid grid-cols-12 font-bold text-[10px] text-slate-650 dark:text-slate-300">
                    <div class="col-span-6">Item Description</div>
                    <div class="col-span-2 text-right">Qty</div>
                    <div class="col-span-4 text-right">Total</div>
                </div>
                <div class="border-b border-dashed border-slate-350 dark:border-slate-750"></div>
                
                <!-- Items list dynamic -->
                <div id="receipt-items-container" class="space-y-2">
                    <!-- Populated dynamically -->
                </div>
                
                <div class="border-b border-dashed border-slate-350 dark:border-slate-750"></div>
                
                <!-- Receipt Grand Total -->
                <div class="space-y-1.5 text-right font-mono">
                    <div class="flex justify-between text-[11px]">
                        <span>Subtotal</span>
                        <span id="receipt-subtotal">$0.00</span>
                    </div>
                    <div class="flex justify-between font-extrabold text-sm border-t border-slate-200 dark:border-slate-800 pt-1.5">
                        <span>GRAND TOTAL</span>
                        <span id="receipt-grand-total" class="text-emerald-500">$0.00</span>
                    </div>
                </div>
                
                <!-- Receipt footer message -->
                <div class="text-center pt-4 space-y-1 border-t border-dashed border-slate-200 dark:border-slate-800">
                    <p class="text-[10px] font-semibold">Thank you for your business!</p>
                    <p class="text-[8px] text-slate-400">Smart Shop Assistant (Offline+Online Hybrid)</p>
                </div>
            </div>
            
        </div>
        
        <!-- Modal Print Actions (No-Print) -->
        <div class="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 flex gap-2 no-print flex-shrink-0">
            <button id="download-pdf-btn" class="flex-1 flex items-center justify-center space-x-1.5 px-4 py-2.5 bg-slate-100 dark:bg-slate-800 text-slate-750 dark:text-slate-300 text-xs font-semibold rounded-xl hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors">
                <i class="fa-solid fa-file-pdf text-rose-500"></i>
                <span>Save PDF / Print</span>
            </button>
            <button id="close-modal-done-btn" class="flex-1 flex items-center justify-center space-x-1.5 px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold rounded-xl shadow-md transition-colors">
                <i class="fa-solid fa-circle-check"></i>
                <span>Done</span>
            </button>
        </div>
        
    </div>
</div>
