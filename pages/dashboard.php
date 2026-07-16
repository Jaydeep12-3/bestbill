<?php
// dashboard.php - Shop Dashboard UI
require_once __DIR__ . '/../includes/auth.php';
require_login();
?>

<div class="max-w-7xl mx-auto space-y-6 animate-fade-in-up">
    <!-- Welcome Header banner -->
    <div class="relative bg-gradient-to-r from-emerald-500 to-teal-600 rounded-3xl p-6 md:p-8 text-white overflow-hidden shadow-lg shadow-emerald-500/10">
        <!-- Background graphics -->
        <div class="absolute right-0 top-0 translate-x-10 -translate-y-10 w-44 h-44 rounded-full bg-white/10 blur-xl"></div>
        <div class="absolute right-1/4 bottom-0 translate-y-10 w-32 h-32 rounded-full bg-white/10 blur-lg"></div>
        
        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <span class="text-xs font-semibold text-emerald-100 uppercase tracking-widest">Dashboard Overview</span>
                <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight mt-1">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
                <p class="text-sm text-emerald-50 mt-1.5 opacity-90 max-w-xl">
                    Here is what is happening at <strong class="underline decoration-emerald-250"><?php echo htmlspecialchars(get_current_shop_name()); ?></strong> today. Review sales metrics and manage debt ledger entries.
                </p>
            </div>
            
            <!-- Quick POS Checkout shortcut link -->
            <a href="index.php?page=billing" class="flex items-center space-x-2 px-5 py-3.5 bg-white text-emerald-600 dark:bg-slate-900 dark:text-emerald-450 hover:bg-slate-50 rounded-2xl font-bold text-sm shadow-md transition-transform hover:scale-[1.03] active:scale-97">
                <i class="fa-solid fa-cash-register"></i>
                <span>Open POS Terminal</span>
            </a>
        </div>
    </div>

    <!-- Metrics Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 perspective-1000">
        <!-- Sales amount card -->
        <div class="card-3d tilt-3d p-5 flex items-center space-x-4 cursor-default">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/20 text-emerald-500 flex items-center justify-center flex-shrink-0 text-xl">
                <i class="fa-solid fa-circle-dollar-to-slot"></i>
            </div>
            <div>
                <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Today's Sales</span>
                <h3 id="dash-sales" class="text-xl font-extrabold text-slate-800 dark:text-white mt-0.5">$0.00</h3>
                <span class="text-[9px] text-slate-450 block" id="dash-bills-count">0 tickets processed</span>
            </div>
        </div>

        <!-- Cash sales split -->
        <div class="card-3d tilt-3d p-5 flex items-center space-x-4 cursor-default">
            <div class="w-12 h-12 rounded-2xl bg-sky-50 dark:bg-sky-950/20 text-sky-500 flex items-center justify-center flex-shrink-0 text-xl">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <div>
                <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Cash Collected</span>
                <h3 id="dash-cash" class="text-xl font-extrabold text-slate-800 dark:text-white mt-0.5">$0.00</h3>
                <span class="text-[9px] text-slate-450 block">Received in physical cash</span>
            </div>
        </div>

        <!-- Khata sales split -->
        <div class="card-3d tilt-3d p-5 flex items-center space-x-4 cursor-default">
            <div class="w-12 h-12 rounded-2xl bg-rose-50 dark:bg-rose-950/20 text-rose-500 flex items-center justify-center flex-shrink-0 text-xl">
                <i class="fa-solid fa-book"></i>
            </div>
            <div>
                <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Udhar Logged</span>
                <h3 id="dash-khata" class="text-xl font-extrabold text-slate-800 dark:text-white mt-0.5">$0.00</h3>
                <span class="text-[9px] text-slate-450 block">Sold on customer credit</span>
            </div>
        </div>

        <!-- Total outstanding debts -->
        <div class="card-3d tilt-3d p-5 flex items-center space-x-4 cursor-default">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-950/20 text-amber-500 flex items-center justify-center flex-shrink-0 text-xl">
                <i class="fa-solid fa-hand-holding-dollar"></i>
            </div>
            <div>
                <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block">Total Outstanding Udhar</span>
                <h3 id="dash-outstanding" class="text-xl font-extrabold text-slate-800 dark:text-white mt-0.5">$0.00</h3>
                <span class="text-[9px] text-slate-450 block">Total debt across all customers</span>
            </div>
        </div>
    </div>

    <!-- Analytics Dashboard Panels -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
        
        <!-- Sales Trend Line Chart (2/3 width) -->
        <div class="lg:col-span-2 bg-white dark:bg-darkbg-100 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col h-[380px]">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h4 class="font-bold text-slate-800 dark:text-white text-sm">7-Day Sales Trend</h4>
                    <p class="text-[10px] text-slate-400">Total invoice volumes per day</p>
                </div>
                <!-- Status icon indicator -->
                <span class="text-[10px] text-emerald-500 font-semibold bg-emerald-50 dark:bg-emerald-950/20 px-2 py-0.5 rounded-md">Live Update</span>
            </div>
            <div class="flex-1 relative min-h-0">
                <canvas id="salesTrendChart"></canvas>
            </div>
        </div>

        <!-- Low Stock Alerts Panel (1/3 width) -->
        <div class="bg-white dark:bg-darkbg-100 p-6 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col h-[380px] overflow-hidden">
            <h4 class="font-bold text-slate-800 dark:text-white text-sm mb-1">Low Stock Alerts</h4>
            <p class="text-[10px] text-slate-400 mb-4">Inventory items requiring restock soon</p>
            
            <!-- List Container -->
            <div id="dash-lowstock-container" class="flex-1 overflow-y-auto space-y-2.5">
                <!-- Loader -->
                <div class="py-12 text-center text-slate-400">
                    <i class="fa-solid fa-circle-notch animate-spin text-lg text-emerald-500 mb-1"></i>
                    <p class="text-[10px]">Evaluating stocks...</p>
                </div>
            </div>
        </div>

    </div>
</div>
