<?php
// landing.php - Premium Standalone Marketing Landing Page for Guests
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth h-full overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>BestBill - Offline + Online Hybrid POS &amp; Ledger</title>
    <!-- Google Fonts: Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Tailwind CSS Play CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] },
                    colors: {
                        emerald: {
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- PWA Manifest link -->
    <link rel="manifest" href="manifest.json">
    
    <script>
        // Check local storage or default to dark mode for landing page
        if (localStorage.getItem('theme') === 'light') {
            document.documentElement.classList.remove('dark');
        } else {
            document.documentElement.classList.add('dark');
        }
        
        // Register PWA Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('sw.js')
                    .then(reg => console.log('SW Registered!', reg))
                    .catch(err => console.log('SW Registration failed: ', err));
            });
        }
    </script>
    <style>
        /* Smooth animations */
        @keyframes pulseGlow {
            0%, 100% { opacity: 0.15; transform: scale(1); }
            50% { opacity: 0.3; transform: scale(1.05); }
        }
        .glow-effect {
            animation: pulseGlow 8s ease-in-out infinite;
        }
    </style>
</head>
<body class="relative bg-slate-50 text-slate-900 dark:bg-darkbg-200 dark:text-slate-100 font-sans transition-colors duration-300 min-h-full flex flex-col justify-between overflow-x-hidden">

    <!-- Glowing Background blobs (decorations) -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none -z-10">
        <div class="absolute top-0 left-1/4 w-96 h-96 bg-fuchsia-500/20 rounded-full blur-3xl glow-effect"></div>
        <div class="absolute top-1/3 right-1/4 w-80 h-80 bg-indigo-500/15 rounded-full blur-3xl glow-effect" style="animation-delay: 2s;"></div>
    </div>

    <!-- Header Navigation -->
    <header class="w-full h-20 flex items-center justify-between px-4 md:px-12 border-b border-slate-200/60 dark:border-slate-800/60 backdrop-blur-md bg-white/60 dark:bg-darkbg-200/60 sticky top-0 z-50">
        <div class="flex items-center space-x-2 sm:space-x-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-tr from-violet-600 to-indigo-600 flex items-center justify-center shadow-lg shadow-violet-500/20">
                <svg class="w-5.5 h-5.5 text-white" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <div>
                <h1 class="text-base sm:text-lg font-extrabold tracking-tight text-slate-800 dark:text-white leading-none">Best<span class="text-violet-500">Bill</span></h1>
            </div>
        </div>
        
        <div class="flex items-center space-x-1.5 sm:space-x-3">
            <!-- Theme Toggle Button -->
            <button id="theme-toggle-landing" class="p-2 rounded-xl bg-slate-100 dark:bg-darkbg-50 text-slate-650 dark:text-slate-350 hover:bg-slate-200 dark:hover:bg-slate-800 transition-colors mr-1">
                <i class="fa-solid fa-moon dark:hidden text-xs"></i>
                <i class="fa-solid fa-sun hidden dark:block text-amber-400 text-xs"></i>
            </button>
            <a href="index.php?page=login" class="text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-350 hover:text-slate-900 dark:hover:text-white px-3.5 py-2 border border-slate-200 dark:border-slate-700 rounded-xl transition-all duration-150">Sign In</a>
            <a href="index.php?page=register" class="text-xs sm:text-sm font-bold text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 px-3.5 py-2 rounded-xl shadow-md shadow-violet-500/10 hover:scale-[1.02] active:scale-98 transition-all duration-150 hidden sm:block">Register Shop</a>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1">
        
        <!-- Hero Section -->
        <section class="max-w-7xl mx-auto px-3 sm:px-6 md:px-12 pt-10 pb-16 lg:pt-16 lg:pb-20 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-12 items-center">
            
            <!-- Left Hero: Copy -->
            <div class="lg:col-span-7 space-y-5 lg:space-y-6 text-left">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-violet-50 text-violet-600 dark:bg-violet-950/30 dark:text-violet-400 border border-violet-100 dark:border-violet-900/50">
                    <i class="fa-solid fa-bolt mr-1.5 animate-pulse text-violet-500"></i>Offline-First Hybrid Platform
                </span>
                <h2 class="text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-extrabold tracking-tight text-slate-800 dark:text-white leading-[1.1]">
                    Run Your Retail Store <span class="bg-gradient-to-r from-violet-400 via-fuchsia-400 to-indigo-500 bg-clip-text text-transparent">Smarter</span> &amp; Faster.
                </h2>
                <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400 max-w-xl leading-relaxed">
                    A premium web-based Point of Sale (POS) system designed for retail merchants. Create bills instantly, manage stock, and track customer debts (Udhar Khata). Works flawlessly online and partially offline when the internet goes out.
                </p>
                
                <div class="flex flex-wrap gap-2.5 pt-1.5">
                    <a href="index.php?page=register" class="flex items-center justify-center space-x-2 px-5 py-3 sm:px-7 sm:py-3.5 text-sm sm:text-base bg-gradient-to-r from-violet-600 via-purple-600 to-indigo-600 hover:from-violet-500 hover:via-purple-500 hover:to-indigo-500 text-white rounded-2xl font-bold shadow-lg shadow-violet-500/20 hover:scale-[1.02] active:scale-98 transition-all duration-150 w-full sm:w-auto animate-float-card">
                        <i class="fa-solid fa-rocket"></i>
                        <span>Register Shop Profile</span>
                    </a>
                    <a href="index.php?page=login" class="flex items-center justify-center space-x-2 px-4 py-3 sm:px-6 sm:py-3.5 text-sm sm:text-base border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-350 hover:bg-slate-100 dark:hover:bg-slate-900 hover:border-violet-500/30 rounded-2xl font-bold transition-all duration-150 w-full sm:w-auto">
                        <i class="fa-solid fa-right-to-bracket text-violet-500"></i>
                        <span>Merchant Login</span>
                    </a>
                    <button id="pwa-install-btn" class="flex items-center justify-center space-x-2 px-4 py-3 sm:px-6 sm:py-3.5 text-sm sm:text-base bg-violet-500/10 border border-violet-500/35 text-violet-400 hover:bg-violet-500/20 rounded-2xl font-bold transition-all duration-150 w-full sm:w-auto">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                        <span>Download Mobile App</span>
                    </button>
                </div>
            </div>

            <!-- Right Hero: Live Interactive Simulator Widget -->
            <div class="w-full max-w-lg mx-auto lg:max-w-none lg:col-span-5 pos-tablet-3d p-3 sm:p-6 relative animate-float-tablet">
                <span class="absolute -top-3 -right-3 bg-violet-600 text-white text-[10px] font-extrabold uppercase px-3 py-1 rounded-full shadow-lg z-10 animate-pulse">Try Live Demo</span>
                
                <h3 class="font-bold text-sm text-slate-800 dark:text-white flex items-center mb-4">
                    <i class="fa-solid fa-cash-register text-violet-500 mr-2"></i>Interactive POS Cart Simulator
                </h3>
                
                <!-- Simulator Catalog -->
                <div class="grid grid-cols-2 gap-2 mb-4">
                    <button onclick="simAddToCart('Fresh Milk', 2.50, 'Liter')" class="p-3 bg-slate-900/60 hover:bg-slate-800/80 border border-slate-800 hover:border-violet-500/40 rounded-xl text-left transition-all duration-200 group">
                        <div class="font-bold text-slate-200 group-hover:text-white text-xs">Fresh Milk</div>
                        <div class="text-violet-400 mt-1 text-[11px]">$2.50 / L</div>
                    </button>
                    <button onclick="simAddToCart('Organic Apples', 4.00, 'kg')" class="p-3 bg-slate-900/60 hover:bg-slate-800/80 border border-slate-800 hover:border-violet-500/40 rounded-xl text-left transition-all duration-200 group">
                        <div class="font-bold text-slate-200 group-hover:text-white text-xs">Organic Apples</div>
                        <div class="text-violet-400 mt-1 text-[11px]">$4.00 / kg</div>
                    </button>
                    <button onclick="simAddToCart('Wheat Bread', 1.80, 'piece')" class="p-3 bg-slate-900/60 hover:bg-slate-800/80 border border-slate-800 hover:border-violet-500/40 rounded-xl text-left transition-all duration-200 group">
                        <div class="font-bold text-slate-200 group-hover:text-white text-xs">Wheat Bread</div>
                        <div class="text-violet-400 mt-1 text-[11px]">$1.80 / pc</div>
                    </button>
                    <button onclick="simAddToCart('Chocolate Cookies', 3.20, 'packet')" class="p-3 bg-slate-900/60 hover:bg-slate-800/80 border border-slate-800 hover:border-violet-500/40 rounded-xl text-left transition-all duration-200 group">
                        <div class="font-bold text-slate-200 group-hover:text-white text-xs">Cookies Pkt</div>
                        <div class="text-violet-400 mt-1 text-[11px]">$3.20 / pkt</div>
                    </button>
                </div>
                
                <!-- Receipt slip layout -->
                <div class="bg-slate-100 text-slate-900 rounded-xl p-3 sm:p-4 shadow-inner border-t-4 border-violet-505 font-mono text-[11px] space-y-3">
                    <div class="text-center font-bold uppercase tracking-wider text-slate-500 text-[10px] pb-2 border-b border-dashed border-slate-300">
                        BestBill Terminal Receipt
                    </div>
                    
                    <div class="grid grid-cols-12 font-extrabold text-slate-500 pb-1.5 border-b border-dashed border-slate-300">
                        <div class="col-span-6">ITEM</div>
                        <div class="col-span-2 text-center">QTY</div>
                        <div class="col-span-4 text-right">TOTAL</div>
                    </div>
                    
                    <div id="sim-cart-rows" class="space-y-1.5 min-h-[80px] max-h-[120px] overflow-y-auto pr-1">
                        <!-- Dynamically populated -->
                        <div class="text-center text-slate-400 py-6 italic">Simulator Cart is Empty. Tap products above!</div>
                    </div>
                    
                    <div class="border-t border-dashed border-slate-350 pt-2.5 flex justify-between items-center font-extrabold text-xs">
                        <span>GRAND TOTAL:</span>
                        <span id="sim-cart-total" class="text-violet-650 text-sm font-extrabold">$0.00</span>
                    </div>
                    
                    <button id="sim-print-btn" onclick="simPrintInvoice()" class="w-full mt-3 py-2.5 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 text-white rounded-xl font-bold text-[10px] tracking-wider uppercase transition-all shadow-md shadow-violet-500/10 active:scale-98">
                        <i class="fa-solid fa-print mr-1"></i>Simulate Print Receipt
                    </button>
                </div>
            </div>

        </section>

        <!-- Stats Bar Section -->
        <section class="border-t border-b border-slate-200 dark:border-slate-800 bg-slate-100/50 dark:bg-darkbg-100/30 py-10">
            <div class="max-w-7xl mx-auto px-6 md:px-12 grid grid-cols-1 sm:grid-cols-3 gap-8 text-center">
                <div class="space-y-1">
                    <div class="text-3xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-violet-400 to-indigo-500">99.9%</div>
                    <div class="text-xs font-semibold text-slate-405 uppercase tracking-widest">Store billing uptime</div>
                </div>
                <div class="space-y-1">
                    <div class="text-3xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-violet-400 to-indigo-500">100% Local</div>
                    <div class="text-xs font-semibold text-slate-405 uppercase tracking-widest">Storage Cache backup</div>
                </div>
                <div class="space-y-1">
                    <div class="text-3xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-violet-400 to-indigo-500">1-Click Sync</div>
                    <div class="text-xs font-semibold text-slate-405 uppercase tracking-widest">MySQL Database uploads</div>
                </div>
            </div>
        </section>

        <!-- Core Features Grid -->
        <section class="max-w-7xl mx-auto px-6 md:px-12 py-20 text-center space-y-12">
            <div class="space-y-2">
                <span class="text-xs font-bold text-violet-500 uppercase tracking-widest">Unmatched Core Capabilities</span>
                <h3 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">Everything a modern shop needs</h3>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 perspective-1000">
                <!-- POS Billing -->
                <div class="p-6 card-3d tilt-3d text-left space-y-4 cursor-default animate-float-card" style="animation-delay: 0.2s;">
                    <div class="w-10 h-10 rounded-xl bg-violet-500/10 text-violet-500 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-cash-register"></i>
                    </div>
                    <h4 class="font-bold text-slate-800 dark:text-white text-base">Cashier POS Cart</h4>
                    <p class="text-xs text-slate-450 dark:text-slate-405 leading-relaxed">
                        Add items with a single tap, search catalog with auto-suggest, and generate clean thermal paper layout invoices instantly.
                    </p>
                </div>
                
                <!-- Offline Cache engine -->
                <div class="p-6 card-3d tilt-3d text-left space-y-4 cursor-default animate-float-card" style="animation-delay: 0.4s;">
                    <div class="w-10 h-10 rounded-xl bg-fuchsia-500/10 text-fuchsia-500 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-cloud-arrow-down"></i>
                    </div>
                    <h4 class="font-bold text-slate-800 dark:text-white text-base">Offline Backup Sync</h4>
                    <p class="text-xs text-slate-450 dark:text-slate-405 leading-relaxed">
                        If internet connectivity drops, your store keeps selling. Inventory edits and customer payments queue locally and sync automatically when online.
                    </p>
                </div>
                
                <!-- Digital Khata ledger -->
                <div class="p-6 card-3d tilt-3d text-left space-y-4 cursor-default animate-float-card" style="animation-delay: 0.6s;">
                    <div class="w-10 h-10 rounded-xl bg-violet-500/10 text-violet-500 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-book"></i>
                    </div>
                    <h4 class="font-bold text-slate-800 dark:text-white text-base">Udhar Khata Book</h4>
                    <p class="text-xs text-slate-450 dark:text-slate-405 leading-relaxed">
                        Track customer outstanding balances with red and green status highlights. Send debt payment reminders directly via WhatsApp links.
                    </p>
                </div>
                
                <!-- Real-time Dashboard Analytics -->
                <div class="p-6 card-3d tilt-3d text-left space-y-4 cursor-default animate-float-card" style="animation-delay: 0.8s;">
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-500 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-chart-line"></i>
                    </div>
                    <h4 class="font-bold text-slate-800 dark:text-white text-base">Dashboard Reports</h4>
                    <p class="text-xs text-slate-450 dark:text-slate-405 leading-relaxed">
                        Analyze sales history trends using 7-day chronological charts, check low-stock levels, and view cash versus credit splits.
                    </p>
                </div>
            </div>
        </section>

        <!-- FAQ Accordion section -->
        <section class="max-w-4xl mx-auto px-6 md:px-12 py-12 space-y-8">
            <h3 class="text-2xl font-extrabold text-slate-800 dark:text-white text-center">Frequently Asked Questions</h3>
            <div class="space-y-4">
                <div class="p-5 bg-white dark:bg-darkbg-100 border border-slate-200 dark:border-slate-800 rounded-2xl text-left">
                    <h4 class="font-bold text-slate-850 dark:text-white text-sm">How does the offline mode work?</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-405 mt-2 leading-relaxed">
                        The app stores your catalog and customer balances in your browser's LocalStorage. If the connection fails, sales are logged locally. When the browser detects an internet connection, it sends these records to the server database.
                    </p>
                </div>
                <div class="p-5 bg-white dark:bg-darkbg-100 border border-slate-200 dark:border-slate-800 rounded-2xl text-left">
                    <h4 class="font-bold text-slate-850 dark:text-white text-sm">Is this a multi-user application?</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-405 mt-2 leading-relaxed">
                        Yes. Any shop owner can register an account. The application partitions all products, sales, and transaction ledgers by the user session ID, ensuring your business statistics are strictly isolated.
                    </p>
                </div>
                <div class="p-5 bg-white dark:bg-darkbg-100 border border-slate-200 dark:border-slate-800 rounded-2xl text-left">
                    <h4 class="font-bold text-slate-850 dark:text-white text-sm">How can I print invoices?</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-405 mt-2 leading-relaxed">
                        The invoicing module has a dedicated print layout styled for standard 80mm thermal receipt printers. When you click print, the app launches the browser's print utility, allowing you to print or download the invoice as a PDF.
                    </p>
                </div>
            </div>
        </section>

    </main>

    <!-- Footer -->
    <footer class="w-full py-8 border-t border-slate-200/60 dark:border-slate-850/60 text-center text-xs text-slate-400 bg-white dark:bg-darkbg-100/50 mt-12 space-y-1.5">
        <p>&copy; <?php echo date('Y'); ?> BestBill. All rights reserved.</p>
        <p class="text-[10px] text-violet-500 font-semibold uppercase tracking-wider">Premium POS &amp; Khata Assistant</p>
        <p class="text-[11px] text-slate-500">Designed &amp; Developed with ❤️ by <span class="font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-violet-400 to-fuchsia-400">Jaydeep</span></p>
    </footer>

    <!-- Interactive Live POS Simulator Script -->
    <script>
        let simCart = [];

        function simAddToCart(name, price, unit) {
            const idx = simCart.findIndex(item => item.name === name);
            if (idx !== -1) {
                simCart[idx].qty += 1;
                simCart[idx].total = simCart[idx].qty * simCart[idx].price;
            } else {
                simCart.push({ name, price, unit, qty: 1, total: price });
            }
            renderSimCart();
        }

        function renderSimCart() {
            const container = document.getElementById('sim-cart-rows');
            const totalEl = document.getElementById('sim-cart-total');
            
            if (simCart.length === 0) {
                container.innerHTML = `<div class="text-center text-slate-455 py-6 italic">Simulator Cart is Empty. Tap products above!</div>`;
                totalEl.textContent = "$0.00";
                return;
            }
            
            let html = '';
            let grandTotal = 0;
            
            simCart.forEach((item, index) => {
                grandTotal += item.total;
                html += `
                    <div class="grid grid-cols-12 leading-tight">
                        <div class="col-span-6 font-semibold">${item.name}</div>
                        <div class="col-span-2 text-center">${item.qty} ${item.unit}</div>
                        <div class="col-span-4 text-right">$${item.total.toFixed(2)}</div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
            totalEl.textContent = `$${grandTotal.toFixed(2)}`;
        }

        // Live Cashier Print Simulator
        function simPrintInvoice() {
            if (simCart.length === 0) {
                showLandingToast("Simulator cart is empty. Tap products above first!", "error");
                return;
            }
            
            const btn = document.getElementById('sim-print-btn');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.className = "w-full mt-3 py-2.5 bg-slate-800 text-slate-500 rounded-xl font-bold text-[10px] tracking-wider uppercase cursor-not-allowed transition-all";
            btn.innerHTML = `<i class="fa-solid fa-circle-notch animate-spin mr-1"></i>Printing Invoice...`;
            
            setTimeout(() => {
                showLandingToast("BestBill POS: Thermal receipt printed successfully!", "success");
                
                // Reset simulator cart
                simCart = [];
                renderSimCart();
                
                // Restore button
                btn.disabled = false;
                btn.className = "w-full mt-3 py-2.5 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 text-white rounded-xl font-bold text-[10px] tracking-wider uppercase transition-all shadow-md shadow-violet-500/10 active:scale-98";
                btn.innerHTML = originalText;
            }, 2000);
        }

        // Self-contained Landing Toast utility
        function showLandingToast(msg, type = "success") {
            const toast = document.createElement('div');
            toast.className = `fixed bottom-5 right-5 px-5 py-3.5 rounded-2xl shadow-xl font-bold text-xs flex items-center space-x-2 transition-all duration-300 transform translate-y-10 opacity-0 z-50 ${
                type === 'error' ? 'bg-rose-500 text-white' : 'bg-violet-600 text-white'
            }`;
            
            const icon = document.createElement('i');
            icon.className = type === 'error' ? 'fa-solid fa-triangle-exclamation' : 'fa-solid fa-circle-check';
            
            const text = document.createElement('span');
            text.textContent = msg;
            
            toast.appendChild(icon);
            toast.appendChild(text);
            document.body.appendChild(toast);
            
            // Trigger animate-in
            setTimeout(() => {
                toast.classList.remove('translate-y-10', 'opacity-0');
            }, 10);
            
            // Remove after 3 seconds
            setTimeout(() => {
                toast.classList.add('translate-y-10', 'opacity-0');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Header Theme Toggle Listener
        const themeBtn = document.getElementById('theme-toggle-landing');
        if (themeBtn) {
            themeBtn.addEventListener('click', () => {
                const isDark = document.documentElement.classList.toggle('dark');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
            });
        }
    </script>
    
    <!-- PWA Instructions Modal -->
    <div id="pwa-modal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="bg-white dark:bg-darkbg-100 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 max-w-md w-full shadow-2xl relative space-y-4">
            <button onclick="closePwaModal()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-650 dark:hover:text-white transition-colors">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
            
            <div class="text-center space-y-2">
                <div class="inline-flex w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 items-center justify-center text-xl mb-1">
                    <i class="fa-solid fa-mobile-screen-button"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800 dark:text-white">Install BestBill Mobile App</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                    Download BestBill to your phone or desktop to launch instantly from your home screen and use it offline.
                </p>
            </div>
            
            <div class="border-t border-slate-105 dark:border-slate-800/80 pt-4 space-y-3.5 text-xs text-slate-600 dark:text-slate-350">
                <!-- iOS share instructions -->
                <div class="flex items-start space-x-3">
                    <div class="w-6 h-6 rounded-lg bg-slate-100 dark:bg-darkbg-50 text-slate-500 dark:text-slate-400 flex items-center justify-center flex-shrink-0 font-bold">1</div>
                    <div>
                        <span class="font-extrabold text-slate-800 dark:text-white block">iPhone / iOS (Safari)</span>
                        Tap the Share icon <i class="fa-solid fa-arrow-up-from-bracket mx-0.5 text-emerald-500"></i> in Safari, scroll down, and select <strong class="text-slate-850 dark:text-slate-200">Add to Home Screen</strong>.
                    </div>
                </div>
                <!-- Android share instructions -->
                <div class="flex items-start space-x-3">
                    <div class="w-6 h-6 rounded-lg bg-slate-100 dark:bg-darkbg-50 text-slate-500 dark:text-slate-400 flex items-center justify-center flex-shrink-0 font-bold">2</div>
                    <div>
                        <span class="font-extrabold text-slate-800 dark:text-white block">Android (Chrome / Edge)</span>
                        Tap the browser menu <i class="fa-solid fa-ellipsis-vertical mx-0.5 text-emerald-500"></i> in the top-right corner and select <strong class="text-slate-850 dark:text-slate-200">Install App</strong> or <strong class="text-slate-850 dark:text-slate-200">Add to Home Screen</strong>.
                    </div>
                </div>
                <!-- Desktop instructions -->
                <div class="flex items-start space-x-3">
                    <div class="w-6 h-6 rounded-lg bg-slate-100 dark:bg-darkbg-50 text-slate-500 dark:text-slate-400 flex items-center justify-center flex-shrink-0 font-bold">3</div>
                    <div>
                        <span class="font-extrabold text-slate-800 dark:text-white block">Desktop (Chrome / Edge / Opera)</span>
                        Click the Install icon <i class="fa-solid fa-display mx-0.5 text-emerald-500"></i> inside your address bar next to the URL.
                    </div>
                </div>
            </div>
            
            <button onclick="closePwaModal()" class="w-full py-3 bg-slate-100 dark:bg-darkbg-50 hover:bg-slate-200 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-250 rounded-xl font-bold text-xs transition-colors">
                Got It
            </button>
        </div>
    </div>
    
    <!-- PWA Install Prompt Script -->
    <script>
        let deferredPrompt;
        const installBtn = document.getElementById('pwa-install-btn');

        window.addEventListener('beforeinstallprompt', (e) => {
            // Prevent the mini-infobar from appearing on mobile
            e.preventDefault();
            // Stash the event so it can be triggered later.
            deferredPrompt = e;
        });

        installBtn.addEventListener('click', async () => {
            if (deferredPrompt) {
                // Show the install prompt
                deferredPrompt.prompt();
                // Wait for the response
                const { outcome } = await deferredPrompt.userChoice;
                console.log(`User response to install prompt: ${outcome}`);
                deferredPrompt = null;
            } else {
                // Fallback: show instructions modal
                openPwaModal();
            }
        });

        window.addEventListener('appinstalled', (event) => {
            console.log('PWA was installed successfully!');
        });

        function openPwaModal() {
            const modal = document.getElementById('pwa-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        window.closePwaModal = function() {
            const modal = document.getElementById('pwa-modal');
            modal.classList.remove('flex');
            modal.classList.add('hidden');
        }
    </script>
</body>
</html>
