/**
 * dashboard.js - Client-Side Controller for Daily Sales Dashboard
 * Integrates Chart.js, evaluates low stock levels, and incorporates unsynced offline
 * transactions into real-time KPI totals.
 */

let salesChart = null;

document.addEventListener('DOMContentLoaded', () => {
    loadDashboard();
    
    // Listen for sync completions to update analytics
    window.addEventListener('sync-completed', () => {
        loadDashboard();
    });
});

// ==========================================
// 1. Data Loader (Hybrid Local/Server)
// ==========================================
async function loadDashboard() {
    let data = null;
    
    if (navigator.onLine) {
        try {
            const response = await fetch('api/dashboard.php');
            const result = await response.json();
            if (result.success) {
                data = result;
                DB_CACHE.set('cached_dashboard_data', data);
            }
        } catch (err) {
            console.error("Failed to load dashboard from server, falling back to cache: ", err);
            data = DB_CACHE.get('cached_dashboard_data');
        }
    } else {
        data = DB_CACHE.get('cached_dashboard_data');
    }
    
    // Default structure if cache is completely empty (first time offline install)
    if (!data) {
        data = {
            metrics: { total_sales: 0, total_bills: 0, cash_sales: 0, khata_sales: 0, total_outstanding: 0 },
            low_stock: [],
            chart_data: Array.from({length: 7}, (_, i) => {
                const date = new Date();
                date.setDate(date.getDate() - (6 - i));
                return {
                    date: date.toISOString().split('T')[0],
                    label: date.toLocaleDateString('en-US', {month: 'short', day: '2-digit'}),
                    total: 0
                };
            })
        };
    }
    
    // Adjust data elements by adding offline values in the sync queues
    applyOfflineSalesToDashboard(data);
    
    renderDashboardMetrics(data.metrics);
    renderLowStockAlerts(data.low_stock);
    renderChart(data.chart_data);
}

// Adjust dashboard KPIs and charts using items in client sync queues
function applyOfflineSalesToDashboard(data) {
    const queue = getSyncQueue();
    
    // 1. Process Offline Bills
    queue.bills.forEach(bill => {
        const amt = parseFloat(bill.total_amount);
        data.metrics.total_sales += amt;
        data.metrics.total_bills += 1;
        
        if (bill.payment_type === 'khata') {
            data.metrics.khata_sales += amt;
        } else {
            data.metrics.cash_sales += amt;
        }
        
        // Feed into today's point in chart data
        const todayStr = new Date().toISOString().split('T')[0];
        const chartDay = data.chart_data.find(d => d.date === todayStr);
        if (chartDay) {
            chartDay.total += amt;
        }
    });
    
    // 2. Process Offline Transactions (all time debt adjusters)
    queue.transactions.forEach(tx => {
        const amt = parseFloat(tx.amount);
        if (tx.type === 'credit') {
            data.metrics.total_outstanding += amt;
        } else {
            data.metrics.total_outstanding -= amt;
        }
    });
}

// ==========================================
// 2. Card Renders
// ==========================================
function renderDashboardMetrics(metrics) {
    document.getElementById('dash-sales').textContent = `$${parseFloat(metrics.total_sales).toFixed(2)}`;
    document.getElementById('dash-bills-count').textContent = `${metrics.total_bills} ticket${metrics.total_bills === 1 ? '' : 's'} processed today`;
    document.getElementById('dash-cash').textContent = `$${parseFloat(metrics.cash_sales).toFixed(2)}`;
    document.getElementById('dash-khata').textContent = `$${parseFloat(metrics.khata_sales).toFixed(2)}`;
    document.getElementById('dash-outstanding').textContent = `$${parseFloat(metrics.total_outstanding).toFixed(2)}`;
}

function renderLowStockAlerts(lowStockList) {
    const container = document.getElementById('dash-lowstock-container');
    if (!container) return;
    
    if (lowStockList.length === 0) {
        container.innerHTML = `
            <div class="h-full flex flex-col items-center justify-center p-6 text-center text-slate-400 border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl">
                <i class="fa-solid fa-circle-check text-2xl text-emerald-500 mb-2"></i>
                <h5 class="text-xs font-semibold text-slate-700 dark:text-slate-350">Stock Fully Loaded</h5>
                <p class="text-[9px] max-w-[150px] mt-0.5">All products are above minimum safety stock limits.</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    lowStockList.forEach(p => {
        const stockInt = parseInt(p.stock);
        const badge = stockInt === 0 
            ? '<span class="px-2 py-0.5 text-[8px] font-bold rounded bg-rose-50 text-rose-600 dark:bg-rose-950/20 dark:text-rose-400">OUT OF STOCK</span>'
            : `<span class="px-2 py-0.5 text-[8px] font-bold rounded bg-amber-50 text-amber-600 dark:bg-amber-950/20 dark:text-amber-400">${p.stock} ${p.unit}s left</span>`;
            
        html += `
            <div class="p-3 bg-slate-50 dark:bg-darkbg-50/40 border border-slate-200/50 dark:border-slate-800/80 rounded-2xl flex justify-between items-center hover:scale-[1.01] transition-transform">
                <div class="min-w-0 pr-3">
                    <h5 class="font-bold text-slate-800 dark:text-slate-200 text-xs truncate" title="${escapeHtml(p.name)}">${escapeHtml(p.name)}</h5>
                    <span class="text-[9px] text-slate-400 uppercase font-semibold block">${p.category ? escapeHtml(p.category) : 'General'}</span>
                </div>
                ${badge}
            </div>
        `;
    });
    container.innerHTML = html;
}

// ==========================================
// 3. Chart.js Sales Graph Renderer
// ==========================================
function renderChart(chartData) {
    const ctx = document.getElementById('salesTrendChart');
    if (!ctx) return;
    
    const isDark = document.documentElement.classList.contains('dark');
    
    const labels = chartData.map(d => d.label);
    const totals = chartData.map(d => d.total);
    
    // Destroy existing chart if present to prevent rendering bugs
    if (salesChart) {
        salesChart.destroy();
    }
    
    // Setup emerald gradient fill under the line chart
    const canvasCtx = ctx.getContext('2d');
    const gradient = canvasCtx.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(16, 185, 129, 0.25)'); // Emerald-500
    gradient.addColorStop(1, 'rgba(16, 185, 129, 0.0)');
    
    const gridColor = isDark ? '#1e293b' : '#f1f5f9';
    const textColor = isDark ? '#94a3b8' : '#64748b';
    
    salesChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Sales ($)',
                data: totals,
                borderColor: '#10b981', // Emerald-500
                borderWidth: 3,
                backgroundColor: gradient,
                fill: true,
                tension: 0.35, // Curved line
                pointBackgroundColor: '#10b981',
                pointHoverRadius: 6,
                pointRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false // We already have a title, no need for legend
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: isDark ? '#0f172a' : '#ffffff',
                    titleColor: isDark ? '#ffffff' : '#0f172a',
                    bodyColor: isDark ? '#cbd5e1' : '#334155',
                    borderColor: '#10b981',
                    borderWidth: 1,
                    padding: 10,
                    titleFont: { family: 'Outfit', size: 12, weight: 'bold' },
                    bodyFont: { family: 'Outfit', size: 12 },
                    callbacks: {
                        label: function(context) {
                            return 'Sales: $' + context.raw.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                y: {
                    grid: {
                        color: gridColor
                    },
                    ticks: {
                        color: textColor,
                        font: { family: 'Outfit', size: 10 },
                        callback: function(value) {
                            return '$' + value;
                        }
                    }
                },
                x: {
                    grid: {
                        display: false // No vertical gridlines for clean aesthetics
                    },
                    ticks: {
                        color: textColor,
                        font: { family: 'Outfit', size: 10 }
                    }
                }
            }
        }
    });
}

// Re-render chart on theme toggle changes
window.addEventListener('click', (e) => {
    // If e.target or closest parent is theme-toggle, wait briefly for dark class to apply, then rebuild chart
    if (e.target.closest('#theme-toggle') || e.target.closest('#theme-toggle-mobile')) {
        setTimeout(loadDashboard, 100);
    }
});

function escapeHtml(str) {
    if (!str) return '';
    return str
         .replace(/&/g, "&amp;")
         .replace(/</g, "&lt;")
         .replace(/>/g, "&gt;")
         .replace(/"/g, "&quot;")
         .replace(/'/g, "&#039;");
}
