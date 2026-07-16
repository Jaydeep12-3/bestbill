<?php
// footer.php - Sticky bottom mobile navigation and javascript loader
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = $_GET['page'] ?? 'dashboard';
?>
        </main> <!-- End Main Content -->

        <!-- Mobile Sticky Bottom Navigation (Visible on mobile screens) -->
        <nav class="md:hidden fixed bottom-0 left-0 right-0 h-16 bg-white dark:bg-darkbg-100 border-t border-slate-200 dark:border-slate-800 flex items-center justify-around px-2 z-20 shadow-lg">
            <a href="index.php?page=dashboard" class="flex flex-col items-center justify-center w-14 h-full transition-all duration-200 <?php echo $current_page === 'dashboard' ? 'text-emerald-500 font-semibold' : 'text-slate-400 dark:text-slate-500'; ?>">
                <i class="fa-solid fa-chart-pie text-lg mb-0.5"></i>
                <span class="text-[10px] tracking-tight">Home</span>
            </a>
            
            <a href="index.php?page=billing" class="flex flex-col items-center justify-center w-14 h-full transition-all duration-200 <?php echo $current_page === 'billing' ? 'text-emerald-500 font-semibold' : 'text-slate-400 dark:text-slate-500'; ?>">
                <i class="fa-solid fa-file-invoice-dollar text-lg mb-0.5"></i>
                <span class="text-[10px] tracking-tight">POS</span>
            </a>
            
            <a href="index.php?page=products" class="flex flex-col items-center justify-center w-14 h-full transition-all duration-200 <?php echo $current_page === 'products' ? 'text-emerald-500 font-semibold' : 'text-slate-400 dark:text-slate-500'; ?>">
                <i class="fa-solid fa-box-open text-lg mb-0.5"></i>
                <span class="text-[10px] tracking-tight">Products</span>
            </a>
            
            <a href="index.php?page=khata" class="flex flex-col items-center justify-center w-14 h-full transition-all duration-200 <?php echo $current_page === 'khata' ? 'text-emerald-500 font-semibold' : 'text-slate-400 dark:text-slate-500'; ?>">
                <i class="fa-solid fa-book text-lg mb-0.5"></i>
                <span class="text-[10px] tracking-tight">Khata</span>
            </a>
            
            <a href="index.php?page=sync" class="relative flex flex-col items-center justify-center w-14 h-full transition-all duration-200 <?php echo $current_page === 'sync' ? 'text-emerald-500 font-semibold' : 'text-slate-400 dark:text-slate-500'; ?>">
                <i class="fa-solid fa-arrows-rotate text-lg mb-0.5"></i>
                <span class="text-[10px] tracking-tight">Sync</span>
                <!-- Offline pending badge count (mobile) -->
                <span id="sync-badge-mobile" class="absolute top-2 right-1.5 hidden bg-amber-500 text-white text-[8px] font-bold w-4 h-4 flex items-center justify-center rounded-full scale-90">0</span>
            </a>
        </nav>

    </div> <!-- End Main Content Wrapper -->

    <!-- Load Global JS Asset -->
    <script src="assets/js/app.js"></script>

    <!-- Load Page-Specific JS Assets Dynamically -->
    <?php if ($current_page === 'dashboard'): ?>
        <!-- Chart.js CDN -->
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script src="assets/js/dashboard.js"></script>
    <?php elseif ($current_page === 'billing'): ?>
        <script src="assets/js/billing.js"></script>
    <?php elseif ($current_page === 'products'): ?>
        <script src="assets/js/products.js"></script>
    <?php elseif ($current_page === 'khata'): ?>
        <script src="assets/js/khata.js"></script>
    <?php elseif ($current_page === 'sync'): ?>
        <script src="assets/js/sync.js"></script>
    <?php endif; ?>

</body>
</html>
