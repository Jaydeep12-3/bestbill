/**
 * sync.js - Controller for the Offline Sync Dashboard
 * Reviews, details, processes, or discards pending local records.
 */

document.addEventListener('DOMContentLoaded', () => {
    renderSyncQueue();
    initSyncEvents();
    
    // Hook into global sync completion to refresh
    window.addEventListener('sync-completed', () => {
        renderSyncQueue();
    });
});

// ==========================================
// 1. Queue Renderer
// ==========================================
function renderSyncQueue() {
    const queue = getSyncQueue();
    
    const countP = queue.products.length;
    const countC = queue.customers.length;
    const countB = queue.bills.length;
    const countT = queue.transactions.length;
    const totalCount = countP + countC + countB + countT;
    
    // Update Stats counters
    document.getElementById('stat-products').textContent = countP;
    document.getElementById('stat-customers').textContent = countC;
    document.getElementById('stat-bills').textContent = countB;
    document.getElementById('stat-transactions').textContent = countT;
    
    document.getElementById('queue-status-text').textContent = `${totalCount} pending record${totalCount === 1 ? '' : 's'} total`;
    
    const container = document.getElementById('queue-items-container');
    
    if (totalCount === 0) {
        container.innerHTML = `
            <div class="h-full flex flex-col items-center justify-center p-12 text-center text-slate-400">
                <i class="fa-solid fa-cloud-arrow-up text-4xl text-emerald-500 mb-3 animate-pulse"></i>
                <h4 class="text-sm font-semibold text-slate-700 dark:text-slate-300">All data in Sync</h4>
                <p class="text-xs max-w-xs mt-1">There are no offline records. Your local browser cache is fully matched with the server MySQL database.</p>
            </div>
        `;
        
        // Disable sync/discard buttons
        document.getElementById('sync-now-btn').disabled = true;
        document.getElementById('sync-now-btn').className = "flex-1 sm:flex-none flex items-center justify-center space-x-1.5 px-5 py-3 bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 text-sm font-semibold rounded-2xl cursor-not-allowed";
        
        document.getElementById('discard-queue-btn').disabled = true;
        document.getElementById('discard-queue-btn').className = "flex-1 sm:flex-none flex items-center justify-center space-x-1.5 px-4 py-3 border border-slate-150 dark:border-slate-800 text-slate-400 dark:text-slate-500 text-sm font-semibold rounded-2xl cursor-not-allowed";
        return;
    }
    
    // Enable buttons
    document.getElementById('sync-now-btn').disabled = false;
    document.getElementById('sync-now-btn').className = "flex-1 sm:flex-none flex items-center justify-center space-x-1.5 px-5 py-3 bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-bold rounded-2xl shadow-lg shadow-emerald-500/20 cursor-pointer";
    
    document.getElementById('discard-queue-btn').disabled = false;
    document.getElementById('discard-queue-btn').className = "flex-1 sm:flex-none flex items-center justify-center space-x-1.5 px-4 py-3 border border-rose-200 dark:border-rose-900/50 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/20 text-sm font-semibold rounded-2xl cursor-pointer";
    
    let html = '';
    
    // 1. Render Products Section
    if (countP > 0) {
        html += `<div class="pb-4 pt-2"><h5 class="text-xs font-bold text-slate-450 dark:text-slate-500 uppercase mb-3 flex items-center"><i class="fa-solid fa-box mr-1.5 text-emerald-500"></i>Products (${countP})</h5><div class="grid grid-cols-1 sm:grid-cols-2 gap-2">`;
        queue.products.forEach(p => {
            const actLabel = p.action === 'delete' ? 'Delete' : (p.action === 'update' ? 'Update' : 'Create');
            const actColor = p.action === 'delete' ? 'text-rose-500' : (p.action === 'update' ? 'text-amber-500' : 'text-emerald-500');
            html += `
                <div class="p-3 bg-slate-50 dark:bg-darkbg-50/50 border border-slate-150 dark:border-slate-800/80 rounded-2xl flex justify-between items-center text-xs">
                    <div>
                        <span class="font-semibold text-slate-800 dark:text-slate-200">${escapeHtml(p.name)}</span>
                        <div class="text-[10px] text-slate-400 mt-0.5">$${parseFloat(p.price).toFixed(2)} / ${p.unit}</div>
                    </div>
                    <span class="font-bold text-[10px] uppercase ${actColor}">${actLabel}</span>
                </div>
            `;
        });
        html += `</div></div>`;
    }
    
    // 2. Render Customers Section
    if (countC > 0) {
        html += `<div class="pb-4 pt-2"><h5 class="text-xs font-bold text-slate-450 dark:text-slate-500 uppercase mb-3 flex items-center"><i class="fa-solid fa-user mr-1.5 text-emerald-500"></i>Customers (${countC})</h5><div class="grid grid-cols-1 sm:grid-cols-2 gap-2">`;
        queue.customers.forEach(c => {
            html += `
                <div class="p-3 bg-slate-50 dark:bg-darkbg-50/50 border border-slate-150 dark:border-slate-800/80 rounded-2xl flex justify-between items-center text-xs">
                    <div>
                        <span class="font-semibold text-slate-800 dark:text-slate-200">${escapeHtml(c.name)}</span>
                        <span class="text-[10px] text-slate-400 block">${c.phone ? escapeHtml(c.phone) : 'No phone'}</span>
                    </div>
                    <span class="font-bold text-[10px] uppercase text-emerald-500">Create</span>
                </div>
            `;
        });
        html += `</div></div>`;
    }
    
    // 3. Render Bills Section
    if (countB > 0) {
        html += `<div class="pb-4 pt-2"><h5 class="text-xs font-bold text-slate-450 dark:text-slate-500 uppercase mb-3 flex items-center"><i class="fa-solid fa-file-invoice-dollar mr-1.5 text-emerald-500"></i>Invoices (${countB})</h5><div class="grid grid-cols-1 sm:grid-cols-2 gap-2">`;
        queue.bills.forEach(b => {
            html += `
                <div class="p-3 bg-slate-50 dark:bg-darkbg-50/50 border border-slate-150 dark:border-slate-800/80 rounded-2xl flex justify-between items-center text-xs">
                    <div>
                        <span class="font-semibold text-slate-800 dark:text-slate-200">${b.bill_number}</span>
                        <span class="text-[10px] text-slate-400 block">Method: <span class="uppercase">${b.payment_type}</span> | items: ${b.items.length}</span>
                    </div>
                    <span class="font-bold text-emerald-500">$${parseFloat(b.total_amount).toFixed(2)}</span>
                </div>
            `;
        });
        html += `</div></div>`;
    }
    
    // 4. Render Transactions Section
    if (countT > 0) {
        html += `<div class="pb-4 pt-2"><h5 class="text-xs font-bold text-slate-450 dark:text-slate-500 uppercase mb-3 flex items-center"><i class="fa-solid fa-book mr-1.5 text-emerald-500"></i>Ledger Logs (${countT})</h5><div class="grid grid-cols-1 sm:grid-cols-2 gap-2">`;
        queue.transactions.forEach(t => {
            const isCredit = t.type === 'credit';
            const sign = isCredit ? '-' : '+';
            const color = isCredit ? 'text-rose-500' : 'text-emerald-500';
            html += `
                <div class="p-3 bg-slate-50 dark:bg-darkbg-50/50 border border-slate-150 dark:border-slate-800/80 rounded-2xl flex justify-between items-center text-xs">
                    <div>
                        <span class="font-semibold text-slate-800 dark:text-slate-200">${t.description ? escapeHtml(t.description) : (isCredit ? 'Udhar Logged' : 'Payment Cleared')}</span>
                        <span class="text-[9px] text-slate-400 block">${new Date(t.created_at).toLocaleString()}</span>
                    </div>
                    <span class="font-bold ${color}">${sign}$${parseFloat(t.amount).toFixed(2)}</span>
                </div>
            `;
        });
        html += `</div></div>`;
    }
    
    container.innerHTML = html;
}

// ==========================================
// 2. Events Configuration
// ==========================================
function initSyncEvents() {
    const syncBtn = document.getElementById('sync-now-btn');
    const discardBtn = document.getElementById('discard-queue-btn');
    
    if (syncBtn) {
        syncBtn.addEventListener('click', async () => {
            if (!navigator.onLine) {
                showToast("Cannot sync: You are currently offline. Check network status.", "warning");
                return;
            }
            
            syncBtn.disabled = true;
            syncBtn.querySelector('i').classList.add('animate-spin');
            syncBtn.querySelector('span').textContent = "Syncing Data...";
            
            // Call the global sync mechanism defined in app.js
            await autoSyncData();
            
            setTimeout(() => {
                syncBtn.disabled = false;
                syncBtn.querySelector('i').classList.remove('animate-spin');
                syncBtn.querySelector('span').textContent = "Sync Now";
            }, 800);
        });
    }
    
    if (discardBtn) {
        discardBtn.addEventListener('click', () => {
            if (confirm("WARNING: Are you sure you want to discard all pending offline records? These sales and additions will NOT be synced and will be permanently deleted from this browser.")) {
                localStorage.removeItem('sync_queue_products');
                localStorage.removeItem('sync_queue_customers');
                localStorage.removeItem('sync_queue_bills');
                localStorage.removeItem('sync_queue_transactions');
                
                showToast("Pending offline sync queue cleared successfully.", "success");
                updateSyncBadges();
                renderSyncQueue();
            }
        });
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
