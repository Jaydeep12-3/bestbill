/**
 * app.js - Main Frontend Application Engine
 * Manages theme toggling, online/offline network detection, LocalStorage caching,
 * and the synchronization queue for offline operations.
 */

document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initNetworkMonitor();
    updateSyncBadges();
    init3DTiltEffect();
    
    // Auto-sync if online at load time
    if (navigator.onLine) {
        setTimeout(autoSyncData, 1000);
    }
});

// ==========================================
// 1. Theme Management (Dark / Light Mode)
// ==========================================
function initTheme() {
    const themeToggleBtn = document.getElementById('theme-toggle');
    const themeToggleMobileBtn = document.getElementById('theme-toggle-mobile');

    const toggleTheme = () => {
        if (document.documentElement.classList.contains('dark')) {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('theme', 'light');
        } else {
            document.documentElement.classList.add('dark');
            localStorage.setItem('theme', 'dark');
        }
    };

    if (themeToggleBtn) themeToggleBtn.addEventListener('click', toggleTheme);
    if (themeToggleMobileBtn) themeToggleMobileBtn.addEventListener('click', toggleTheme);
}

// ==========================================
// 2. Network State Monitor
// ==========================================
function initNetworkMonitor() {
    const updateOnlineStatus = () => {
        const isOnline = navigator.onLine;
        const statusBadge = document.getElementById('status-badge');
        
        if (!statusBadge) return;
        
        const dot = statusBadge.querySelector('span');
        const text = statusBadge.querySelector('.status-text');
        
        if (isOnline) {
            statusBadge.className = "flex items-center space-x-2 px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-600 dark:bg-emerald-950/30 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50 shadow-sm";
            dot.className = "w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse";
            text.textContent = "Online";
            
            // Try to trigger auto sync
            autoSyncData();
        } else {
            statusBadge.className = "flex items-center space-x-2 px-3 py-1.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-600 dark:bg-amber-950/30 dark:text-amber-400 border border-amber-100 dark:border-amber-900/50 shadow-sm";
            dot.className = "w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse";
            text.textContent = "Offline Mode";
        }
    };

    window.addEventListener('online', updateOnlineStatus);
    window.addEventListener('offline', updateOnlineStatus);
    updateOnlineStatus(); // run initial check
}

// ==========================================
// 3. LocalStorage Caching & Sync Queue
// ==========================================

// Cache Helper
const DB_CACHE = {
    get: (key) => JSON.parse(localStorage.getItem(key)) || [],
    set: (key, data) => localStorage.setItem(key, JSON.stringify(data))
};

// Get current sync queue
function getSyncQueue() {
    return {
        products: DB_CACHE.get('sync_queue_products'),
        customers: DB_CACHE.get('sync_queue_customers'),
        bills: DB_CACHE.get('sync_queue_bills'),
        transactions: DB_CACHE.get('sync_queue_transactions')
    };
}

// Update badges indicating items waiting to sync
function updateSyncBadges() {
    const queue = getSyncQueue();
    const count = queue.products.length + queue.customers.length + queue.bills.length + queue.transactions.length;
    
    const sidebarBadge = document.getElementById('sync-badge-sidebar');
    const mobileBadge = document.getElementById('sync-badge-mobile');
    const quickSyncBtn = document.getElementById('quick-sync-btn');
    const quickSyncCount = document.getElementById('quick-sync-count');
    
    const displayCount = count > 99 ? '99+' : count;
    
    // Sidebar
    if (sidebarBadge) {
        if (count > 0) {
            sidebarBadge.textContent = displayCount;
            sidebarBadge.classList.remove('hidden');
        } else {
            sidebarBadge.classList.add('hidden');
        }
    }
    
    // Mobile
    if (mobileBadge) {
        if (count > 0) {
            mobileBadge.textContent = displayCount;
            mobileBadge.classList.remove('hidden');
            mobileBadge.classList.add('flex');
        } else {
            mobileBadge.classList.remove('flex');
            mobileBadge.classList.add('hidden');
        }
    }
    
    // Quick Sync Header Controls (Desktop)
    if (quickSyncBtn && quickSyncCount) {
        if (count > 0) {
            quickSyncCount.textContent = count;
            quickSyncCount.classList.remove('hidden');
            quickSyncBtn.classList.remove('md:hidden');
            quickSyncBtn.classList.add('md:flex');
        } else {
            quickSyncCount.classList.add('hidden');
            quickSyncBtn.classList.remove('md:flex');
            quickSyncBtn.classList.add('md:hidden');
        }
    }
}

// Push item to local synchronization queue
function addToSyncQueue(type, payload) {
    const queueKey = `sync_queue_${type}`;
    const items = DB_CACHE.get(queueKey);
    items.push(payload);
    DB_CACHE.set(queueKey, items);
    updateSyncBadges();
}

// ==========================================
// 4. Data Sync Engine
// ==========================================
let isSyncing = false;

async function autoSyncData() {
    if (isSyncing || !navigator.onLine) return;
    
    const queue = getSyncQueue();
    const totalPending = queue.products.length + queue.customers.length + queue.bills.length + queue.transactions.length;
    
    if (totalPending === 0) return;
    
    isSyncing = true;
    console.log(`Auto Sync Engine: Starting sync of ${totalPending} pending records...`);
    
    try {
        const response = await fetch('api/sync.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(queue)
        });
        
        const result = await response.json();
        
        if (result.success) {
            console.log("Auto Sync Engine: Sync completed successfully.");
            
            // Empty local queues since they are saved in server database now
            localStorage.removeItem('sync_queue_products');
            localStorage.removeItem('sync_queue_customers');
            localStorage.removeItem('sync_queue_bills');
            localStorage.removeItem('sync_queue_transactions');
            
            updateSyncBadges();
            
            // Raise a custom event so active pages can reload their tables
            window.dispatchEvent(new Event('sync-completed'));
            
            // Notify user of sync status
            showToast("Offline data synced with server database successfully!", "success");
        } else {
            console.error("Auto Sync Engine failed: ", result.message);
        }
    } catch (err) {
        console.error("Auto Sync Engine error contacting backend: ", err);
    } finally {
        isSyncing = false;
    }
}

// Add Desktop Quick Sync trigger
const quickSyncBtnEl = document.getElementById('quick-sync-btn');
if (quickSyncBtnEl) {
    quickSyncBtnEl.addEventListener('click', async () => {
        if (!navigator.onLine) {
            showToast("Cannot sync: You are currently offline.", "warning");
            return;
        }
        
        quickSyncBtnEl.querySelector('i').classList.add('animate-spin');
        await autoSyncData();
        setTimeout(() => {
            quickSyncBtnEl.querySelector('i').classList.remove('animate-spin');
        }, 800);
    });
}

// Global Toast notification utility
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `fixed top-20 right-4 z-50 flex items-center space-x-2 px-4 py-3 rounded-xl shadow-lg border transition-all duration-300 transform translate-y-2 opacity-0 text-sm font-semibold max-w-sm`;
    
    const icon = document.createElement('i');
    if (type === 'success') {
        toast.classList.add('bg-emerald-500', 'text-white', 'border-emerald-600');
        icon.className = 'fa-solid fa-circle-check';
    } else if (type === 'error') {
        toast.classList.add('bg-rose-500', 'text-white', 'border-rose-600');
        icon.className = 'fa-solid fa-circle-exclamation';
    } else if (type === 'warning') {
        toast.classList.add('bg-amber-500', 'text-white', 'border-amber-600');
        icon.className = 'fa-solid fa-triangle-exclamation';
    } else {
        toast.classList.add('bg-slate-800', 'text-white', 'border-slate-900', 'dark:bg-slate-700');
        icon.className = 'fa-solid fa-circle-info';
    }
    
    toast.appendChild(icon);
    
    const textNode = document.createElement('span');
    textNode.textContent = message;
    toast.appendChild(textNode);
    
    document.body.appendChild(toast);
    
    // Animate in
    setTimeout(() => {
        toast.classList.remove('translate-y-2', 'opacity-0');
    }, 10);
    
    // Remove after 3.5 seconds
    setTimeout(() => {
        toast.classList.add('translate-y-2', 'opacity-0');
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

// ==========================================
// 5. 3D Mouse Tilt Interaction Controller
// ==========================================
function init3DTiltEffect() {
    // Only enable tilt on desktop (no touch screens) to prevent touch delays or jitter
    if (window.matchMedia("(pointer: coarse)").matches) return;

    document.addEventListener('mousemove', (e) => {
        const target = e.target.closest('.tilt-3d');
        if (!target) {
            // Reset any elements currently tilted
            document.querySelectorAll('.tilt-3d').forEach(el => {
                if (el.style.transform !== '') {
                    el.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
                    el.style.transition = 'transform 0.4s cubic-bezier(0.25, 1, 0.5, 1)';
                }
            });
            return;
        }

        const rect = target.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        
        // Coordinates normalized from -0.5 to 0.5
        const normX = (x / rect.width) - 0.5;
        const normY = (y / rect.height) - 0.5;
        
        // Maximum tilt angle (in degrees)
        const maxTilt = 8;
        
        const tiltX = -normY * maxTilt;
        const tiltY = normX * maxTilt;
        
        target.style.transition = 'transform 0.08s cubic-bezier(0.25, 1, 0.5, 1)';
        target.style.transform = `perspective(1000px) rotateX(${tiltX.toFixed(2)}deg) rotateY(${tiltY.toFixed(2)}deg) scale3d(1.02, 1.02, 1.02)`;
    });

    document.addEventListener('mouseleave', () => {
        document.querySelectorAll('.tilt-3d').forEach(el => {
            el.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
            el.style.transition = 'transform 0.4s cubic-bezier(0.25, 1, 0.5, 1)';
        });
    });
}
