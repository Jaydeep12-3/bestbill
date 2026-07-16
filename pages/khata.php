<?php
// khata.php - Khata (Udhar / Debit Ledger) User Interface
require_once __DIR__ . '/../includes/auth.php';
require_login();
?>

<div class="max-w-7xl mx-auto space-y-6 animate-fade-in-up">
    <!-- Summary Header Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-darkbg-100 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <span class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Total Outstanding (Udhar)</span>
            <h3 id="total-outstanding-val" class="text-2xl font-bold text-rose-500 mt-1">$0.00</h3>
            <span class="text-[10px] text-slate-450">Active credit waiting to be received</span>
        </div>
        <div class="bg-white dark:bg-darkbg-100 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <span class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Active Customers</span>
            <h3 id="total-customers-val" class="text-2xl font-bold text-slate-800 dark:text-white mt-1">0</h3>
            <span class="text-[10px] text-slate-450">Registered in your shop ledger</span>
        </div>
        <div class="bg-white dark:bg-darkbg-100 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Quick Actions</span>
                <p class="text-xs text-slate-450 mt-0.5">Register new customer account</p>
            </div>
            <button id="add-customer-btn" class="px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl font-semibold text-xs shadow-md shadow-emerald-500/10 transition-colors">
                <i class="fa-solid fa-user-plus mr-1.5"></i>Add Customer
            </button>
        </div>
    </div>

    <!-- Dual Panel Layout -->
    <div class="flex flex-col lg:flex-row gap-6 h-[calc(100vh-18.5rem)] lg:h-[calc(100vh-17rem)] items-stretch overflow-hidden">
        
        <!-- Left Panel: Customer List (Full width on mobile, 1/3 on desktop) -->
        <div id="customer-list-panel" class="w-full lg:w-1/3 bg-white dark:bg-darkbg-100 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col overflow-hidden">
            <!-- Search header -->
            <div class="p-4 border-b border-slate-100 dark:border-slate-800">
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="customer-search" class="w-full pl-9 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="Search customer...">
                </div>
            </div>
            
            <!-- List scrollable container -->
            <div id="customers-container" class="flex-1 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                <!-- Loader -->
                <div id="customers-loader" class="p-8 text-center text-slate-400">
                    <i class="fa-solid fa-circle-notch animate-spin text-2xl text-emerald-500 mb-2"></i>
                    <p class="text-xs">Fetching customers...</p>
                </div>
                
                <!-- Loaded dynamically -->
            </div>
        </div>

        <!-- Right Panel: Ledger details (Hidden on mobile by default unless selected, 2/3 on desktop) -->
        <div id="ledger-details-panel" class="hidden lg:flex flex-col flex-1 bg-white dark:bg-darkbg-100 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden relative">
            <!-- Default Empty State -->
            <div id="ledger-empty" class="absolute inset-0 flex flex-col items-center justify-center p-8 text-center text-slate-400 bg-white dark:bg-darkbg-100 z-10">
                <i class="fa-solid fa-book-open text-4xl text-slate-200 dark:text-slate-800 mb-3"></i>
                <h4 class="text-sm font-semibold text-slate-700 dark:text-slate-350">No Customer Selected</h4>
                <p class="text-xs max-w-xs mt-1">Select a customer from the left list to review history, log transactions, or send debt reminders.</p>
            </div>

            <!-- Ledger Header -->
            <div class="p-5 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-darkbg-100/50 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div class="flex items-center space-x-3">
                    <!-- Mobile Back Button -->
                    <button id="back-to-list-btn" class="lg:hidden p-2 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg">
                        <i class="fa-solid fa-arrow-left"></i>
                    </button>
                    <div>
                        <h4 id="active-customer-name" class="font-bold text-slate-850 dark:text-white">Customer Name</h4>
                        <span id="active-customer-phone" class="text-xs text-slate-400">No Phone</span>
                    </div>
                </div>
                
                <!-- Outstanding Ledger Balance -->
                <div class="text-right">
                    <span class="text-[10px] font-semibold text-slate-450 uppercase tracking-wider block">Net Balance</span>
                    <span id="active-customer-balance" class="text-lg font-extrabold text-slate-800 dark:text-white">$0.00</span>
                </div>
            </div>

            <!-- Ledger Transactions actions -->
            <div class="px-5 py-3 border-b border-slate-100 dark:border-slate-800 bg-white dark:bg-darkbg-100 flex flex-wrap gap-2">
                <button id="log-credit-btn" class="flex-1 min-w-[100px] flex items-center justify-center space-x-1.5 px-3 py-2 bg-rose-50 text-rose-600 dark:bg-rose-950/20 dark:text-rose-450 border border-rose-100 dark:border-rose-900/50 rounded-xl text-xs font-bold hover:bg-rose-100 transition-colors">
                    <i class="fa-solid fa-circle-minus"></i>
                    <span>Log Udhar (-)</span>
                </button>
                
                <button id="log-payment-btn" class="flex-1 min-w-[100px] flex items-center justify-center space-x-1.5 px-3 py-2 bg-emerald-50 text-emerald-600 dark:bg-emerald-950/20 dark:text-emerald-450 border border-emerald-100 dark:border-emerald-900/50 rounded-xl text-xs font-bold hover:bg-emerald-100 transition-colors">
                    <i class="fa-solid fa-circle-plus"></i>
                    <span>Log Payment (+)</span>
                </button>
                
                <button id="whatsapp-btn" class="flex-1 min-w-[100px] flex items-center justify-center space-x-1.5 px-3 py-2 bg-slate-55 text-slate-600 dark:bg-slate-800 dark:text-slate-350 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold hover:bg-slate-100 transition-colors">
                    <i class="fa-brands fa-whatsapp text-emerald-500"></i>
                    <span>Reminder</span>
                </button>
            </div>

            <!-- Ledger History List -->
            <div class="flex-1 overflow-y-auto p-5 space-y-3">
                <h5 class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Ledger Statement</h5>
                <div id="ledger-history-container" class="space-y-2">
                    <!-- Loaded dynamically -->
                </div>
            </div>
        </div>

    </div>
</div>

<!-- ========================================================
     MODAL: Add Customer
========================================================= -->
<div id="customer-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 dark:bg-black/80 backdrop-blur-sm hidden animate-fade-in">
    <div class="bg-white dark:bg-slate-900 w-full max-w-md rounded-3xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden animate-fade-in-up">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center bg-slate-50/50 dark:bg-slate-900/50">
            <h4 class="text-base font-bold text-slate-800 dark:text-white">Add Customer Profile</h4>
            <button id="close-customer-modal" class="text-slate-400 hover:text-slate-600 dark:hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        
        <form id="customer-form" class="p-6 space-y-4">
            <div>
                <label for="modal-customer-name" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Customer Name *</label>
                <input type="text" id="modal-customer-name" required class="block w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="e.g. John Doe">
            </div>
            
            <div>
                <label for="modal-customer-phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Phone Number (Optional)</label>
                <input type="tel" id="modal-customer-phone" class="block w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="e.g. +1234567890">
            </div>
            
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex justify-end space-x-2">
                <button type="button" id="cancel-customer-modal" class="px-4 py-2 text-slate-600 dark:text-slate-400 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold rounded-xl shadow-md">Create Customer</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================
     MODAL: Add Transaction (Udhar / Debit vs Payment / Credit)
========================================================= -->
<div id="tx-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 dark:bg-black/80 backdrop-blur-sm hidden animate-fade-in">
    <div class="bg-white dark:bg-slate-900 w-full max-w-md rounded-3xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden animate-fade-in-up">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center bg-slate-50/50 dark:bg-slate-900/50">
            <h4 id="tx-modal-title" class="text-base font-bold text-slate-800 dark:text-white">Log Transaction</h4>
            <button id="close-tx-modal" class="text-slate-400 hover:text-slate-600 dark:hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        
        <form id="tx-form" class="p-6 space-y-4">
            <input type="hidden" id="tx-type" value="credit">
            
            <div>
                <label for="tx-amount" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Amount *</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 font-bold">$</span>
                    <input type="number" id="tx-amount" step="0.01" min="0.01" required class="block w-full pl-8 pr-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="0.00">
                </div>
            </div>
            
            <div>
                <label for="tx-description" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Description / Remarks</label>
                <input type="text" id="tx-description" class="block w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500" placeholder="e.g. Bought weekly groceries / Cash paid">
            </div>
            
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex justify-end space-x-2">
                <button type="button" id="cancel-tx-modal" class="px-4 py-2 text-slate-600 dark:text-slate-400 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 rounded-xl">Cancel</button>
                <button type="submit" id="tx-submit-btn" class="px-4 py-2 text-white text-xs font-bold rounded-xl shadow-md">Confirm</button>
            </div>
        </form>
    </div>
</div>
