<?php
// header.php - Global UI header with sidebar navigation and status bar
require_once __DIR__ . '/auth.php';
require_login();

// Determine current page for active states
$current_page = $_GET['page'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo htmlspecialchars(get_current_shop_name()); ?> - BestBill</title>
    
    <!-- Google Fonts: Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS (v3 Play CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                    },
                    colors: {
                        emerald: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                            900: '#064e3b',
                        },
                        darkbg: {
                            50: '#1e293b',
                            100: '#0f172a',
                            200: '#020617',
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- FontAwesome for Premium Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom styles -->
    <link rel="stylesheet" href="assets/css/styles.css">
    
    <!-- PWA Manifest link -->
    <link rel="manifest" href="manifest.json">
    
    <script>
        // Apply theme immediately to prevent flashing
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
        
        // Register PWA Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('sw.js')
                    .then(reg => console.log('SW Registered in dashboard!', reg))
                    .catch(err => console.log('SW Registration failed in dashboard: ', err));
            });
        }
    </script>
</head>
<body class="h-full bg-slate-50 text-slate-900 dark:bg-darkbg-200 dark:text-slate-100 flex flex-col md:flex-row overflow-hidden font-sans transition-colors duration-300">

    <!-- Desktop Sidebar Navigation (Hidden on mobile) -->
    <aside class="hidden md:flex flex-col w-64 bg-white dark:bg-darkbg-100 border-r border-slate-200 dark:border-slate-800 h-full flex-shrink-0">
        <!-- Logo / Shop Brand -->
        <div class="h-16 flex items-center justify-between px-6 border-b border-slate-200 dark:border-slate-800">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-600 flex items-center justify-center shadow-lg shadow-emerald-500/20">
                    <i class="fa-solid fa-shop text-white text-sm"></i>
                </div>
                <div>
                    <h1 class="text-sm font-bold tracking-wide text-slate-800 dark:text-white truncate max-w-[140px]">
                        <?php echo htmlspecialchars(get_current_shop_name()); ?>
                    </h1>
                    <span class="text-[10px] text-emerald-500 font-semibold uppercase">BestBill POS</span>
                </div>
            </div>
        </div>

        <!-- Sidebar Navigation Links -->
        <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto">
            <a href="index.php?page=dashboard" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200 <?php echo $current_page === 'dashboard' ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400' : 'text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-darkbg-50 hover:text-slate-800 dark:hover:text-white'; ?>">
                <i class="fa-solid fa-chart-pie text-lg w-6"></i>
                <span>Dashboard</span>
            </a>
            
            <a href="index.php?page=billing" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200 <?php echo $current_page === 'billing' ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400' : 'text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-darkbg-50 hover:text-slate-800 dark:hover:text-white'; ?>">
                <i class="fa-solid fa-file-invoice-dollar text-lg w-6"></i>
                <span>POS Billing</span>
            </a>
            
            <a href="index.php?page=products" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200 <?php echo $current_page === 'products' ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400' : 'text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-darkbg-50 hover:text-slate-800 dark:hover:text-white'; ?>">
                <i class="fa-solid fa-box-open text-lg w-6"></i>
                <span>Products</span>
            </a>
            
            <a href="index.php?page=khata" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200 <?php echo $current_page === 'khata' ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400' : 'text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-darkbg-50 hover:text-slate-800 dark:hover:text-white'; ?>">
                <i class="fa-solid fa-book text-lg w-6"></i>
                <span>Khata (Udhar)</span>
            </a>
            
            <a href="index.php?page=sync" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-sm font-medium transition-all duration-200 <?php echo $current_page === 'sync' ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400' : 'text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-darkbg-50 hover:text-slate-800 dark:hover:text-white'; ?>">
                <div class="relative w-6 flex items-center justify-start">
                    <i class="fa-solid fa-arrows-rotate text-lg"></i>
                    <!-- Offline sync count badge -->
                    <span id="sync-badge-sidebar" class="absolute -top-1 right-0 hidden bg-amber-500 text-white text-[9px] font-bold px-1.5 py-0.5 rounded-full scale-90">0</span>
                </div>
                <span>Sync Center</span>
            </a>
        </nav>

        <!-- Sidebar Footer & Controls -->
        <div class="p-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-darkbg-100/50">
            <!-- Theme Toggle & Profile -->
            <div class="flex items-center justify-between mb-4">
                <button id="theme-toggle" class="p-2.5 rounded-xl bg-slate-100 dark:bg-darkbg-50 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-800 transition-colors duration-200" title="Toggle Theme">
                    <i class="fa-solid fa-moon dark:hidden"></i>
                    <i class="fa-solid fa-sun hidden dark:block text-amber-400"></i>
                </button>
                <div class="flex items-center space-x-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <i class="fa-solid fa-user-circle text-base"></i>
                    <span class="truncate max-w-[80px]"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>
            
            <a href="logout.php" class="flex items-center justify-center space-x-2 w-full px-4 py-2.5 bg-rose-50 text-rose-600 dark:bg-rose-950/20 dark:text-rose-400 rounded-xl text-sm font-semibold hover:bg-rose-100 dark:hover:bg-rose-900/30 transition-all duration-200">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden relative pb-16 md:pb-0">
        
        <!-- Top header bar (Fixed top, mobile & desktop) -->
        <header class="h-16 bg-white dark:bg-darkbg-100 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between px-4 md:px-8 z-10 flex-shrink-0">
            <!-- Mobile Brand Title -->
            <div class="flex items-center space-x-3 md:hidden">
                <div class="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center shadow shadow-emerald-500/20">
                    <i class="fa-solid fa-shop text-white text-xs"></i>
                </div>
                <h1 class="text-base font-bold text-slate-800 dark:text-white truncate max-w-[140px]">
                    <?php echo htmlspecialchars(get_current_shop_name()); ?>
                </h1>
            </div>

            <!-- Page Title (Desktop) -->
            <h2 class="hidden md:block text-lg font-bold capitalize text-slate-800 dark:text-white">
                <?php echo str_replace('_', ' ', $current_page); ?>
            </h2>

            <!-- Right Controls: Status & Info -->
            <div class="flex items-center space-x-3">
                <!-- Offline/Online Status Indicator -->
                <div id="status-badge" class="flex items-center space-x-2 px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-600 dark:bg-emerald-950/30 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50 shadow-sm transition-all duration-300">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="status-text">Online</span>
                </div>
                
                <!-- Quick Sync Button for Desktop -->
                <button id="quick-sync-btn" class="hidden md:flex items-center space-x-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-slate-100 dark:bg-darkbg-50 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-800 transition-colors duration-200">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span>Sync</span>
                    <span id="quick-sync-count" class="hidden bg-amber-500 text-white px-1.5 py-0.5 rounded-full text-[9px]">0</span>
                </button>

                <!-- Theme switch helper (mobile) -->
                <button id="theme-toggle-mobile" class="md:hidden p-2 rounded-lg bg-slate-100 dark:bg-darkbg-50 text-slate-600 dark:text-slate-300">
                    <i class="fa-solid fa-moon dark:hidden text-xs"></i>
                    <i class="fa-solid fa-sun hidden dark:block text-amber-400 text-xs"></i>
                </button>
            </div>
        </header>

        <!-- Dynamic Main Content Section -->
        <main class="flex-1 overflow-y-auto p-4 md:p-8 bg-slate-50/50 dark:bg-darkbg-200/50">
