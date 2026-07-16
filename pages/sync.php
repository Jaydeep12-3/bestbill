<?php
// sync.php - Sync Center Dashboard UI
require_once __DIR__ . '/../includes/auth.php';
require_login();
?>

<div class="max-w-4xl mx-auto space-y-6 animate-fade-in-up">
    <!-- Header status card -->
    <div class="bg-white dark:bg-darkbg-100 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h3 class="text-xl font-bold text-slate-800 dark:text-white flex items-center">
                <i class="fa-solid fa-arrows-rotate text-emerald-500 mr-2.5"></i>Sync Center
            </h3>
            <p class="text-sm text-slate-500 dark:text-slate-400">Review and sync offline sales, products, and ledgers with the main database.</p>
        </div>
        <div class="flex gap-2 w-full sm:w-auto">
            <button id="discard-queue-btn" class="flex-1 sm:flex-none flex items-center justify-center space-x-1.5 px-4 py-3 border border-rose-200 dark:border-rose-900/50 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/20 text-sm font-semibold rounded-2xl transition-colors">
                <i class="fa-solid fa-trash-can"></i>
                <span>Discard Queue</span>
            </button>
            <button id="sync-now-btn" class="flex-1 sm:flex-none flex items-center justify-center space-x-1.5 px-5 py-3 bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-bold rounded-2xl shadow-lg shadow-emerald-500/20 transition-all duration-200">
                <i class="fa-solid fa-arrows-rotate"></i>
                <span>Sync Now</span>
            </button>
        </div>
    </div>

    <!-- Overview Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-darkbg-100 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm text-center">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">New Products</span>
            <h4 id="stat-products" class="text-xl font-extrabold text-slate-800 dark:text-white mt-1">0</h4>
        </div>
        <div class="bg-white dark:bg-darkbg-100 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm text-center">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">New Customers</span>
            <h4 id="stat-customers" class="text-xl font-extrabold text-slate-800 dark:text-white mt-1">0</h4>
        </div>
        <div class="bg-white dark:bg-darkbg-100 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm text-center">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Pending Invoices</span>
            <h4 id="stat-bills" class="text-xl font-extrabold text-slate-800 dark:text-white mt-1">0</h4>
        </div>
        <div class="bg-white dark:bg-darkbg-100 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm text-center">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Ledger Logs</span>
            <h4 id="stat-transactions" class="text-xl font-extrabold text-slate-800 dark:text-white mt-1">0</h4>
        </div>
    </div>

    <!-- Sync Queue Itemized Details -->
    <div class="bg-white dark:bg-darkbg-100 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col min-h-[300px]">
        <!-- Queue Header -->
        <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-darkbg-100/50 flex justify-between items-center">
            <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider">Queue Contents Summary</h4>
            <span id="queue-status-text" class="text-xs text-slate-400 font-semibold">0 pending records total</span>
        </div>
        
        <!-- Queue Details Scroll Area -->
        <div id="queue-items-container" class="flex-1 p-5 divide-y divide-slate-150 dark:divide-slate-850 space-y-4 overflow-y-auto">
            <!-- Loaded dynamically -->
        </div>
    </div>
</div>
