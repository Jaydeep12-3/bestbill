/**
 * khata.js - Client-Side Controller for Khata (Udhar Debt Ledger)
 * Integrates offline logging, transaction history compiling, and WhatsApp integrations.
 */

let customersList = [];
let activeCustomerId = null;
let activeCustomerLedger = [];

document.addEventListener('DOMContentLoaded', () => {
    loadCustomers();
    initKhataEvents();
    
    window.addEventListener('sync-completed', () => {
        loadCustomers();
        if (activeCustomerId) {
            loadLedgerDetails(activeCustomerId);
        }
    });
});

// ==========================================
// 1. Data Loaders (Customers & Ledger)
// ==========================================
async function loadCustomers() {
    showCustomersLoader(true);
    
    if (navigator.onLine) {
        try {
            const response = await fetch('api/customers.php');
            const result = await response.json();
            
            if (result.success) {
                customersList = result.customers;
                DB_CACHE.set('cached_customers', customersList);
            }
        } catch (err) {
            console.error("Failed to load customers from server, using local cache: ", err);
            customersList = DB_CACHE.get('cached_customers');
        }
    } else {
        customersList = DB_CACHE.get('cached_customers');
    }
    
    applyOfflineCustomersQueue();
    applyOfflineTransactionsQueue();
    
    showCustomersLoader(false);
    renderCustomersList();
    renderSummaryCards();
}

// Loads transaction ledger for selected customer
async function loadLedgerDetails(customerId) {
    activeCustomerId = customerId;
    
    // Toggle views on mobile (reveal panel)
    document.getElementById('ledger-details-panel').classList.remove('hidden');
    document.getElementById('ledger-details-panel').classList.add('flex');
    document.getElementById('ledger-empty').classList.add('hidden');
    
    if (window.innerWidth < 1024) {
        document.getElementById('customer-list-panel').classList.add('hidden');
    }
    
    const customer = customersList.find(c => c.id == customerId);
    if (!customer) return;
    
    // Display header details
    document.getElementById('active-customer-name').textContent = customer.name;
    document.getElementById('active-customer-phone').textContent = customer.phone ? `Phone: ${customer.phone}` : 'No Phone Registered';
    
    let balance = parseFloat(customer.balance || 0);
    const balanceEl = document.getElementById('active-customer-balance');
    balanceEl.textContent = `$${Math.abs(balance).toFixed(2)}`;
    if (balance > 0) {
        balanceEl.className = 'text-lg font-extrabold text-rose-500';
    } else if (balance < 0) {
        balanceEl.className = 'text-lg font-extrabold text-emerald-500';
    } else {
        balanceEl.className = 'text-lg font-extrabold text-slate-500 dark:text-slate-400';
    }
    
    // Load ledger array
    const isTempCustomer = isNaN(customerId) || String(customerId).startsWith('off-');
    
    if (navigator.onLine && !isTempCustomer) {
        try {
            const response = await fetch(`api/customers.php?customer_id=${customerId}`);
            const result = await response.json();
            
            if (result.success) {
                activeCustomerLedger = result.ledger;
                // Cache this ledger
                DB_CACHE.set(`cached_ledger_${customerId}`, activeCustomerLedger);
            }
        } catch (err) {
            console.error("Failed to load customer ledger, using local cache: ", err);
            activeCustomerLedger = DB_CACHE.get(`cached_ledger_${customerId}`);
        }
    } else {
        activeCustomerLedger = DB_CACHE.get(`cached_ledger_${customerId}`);
    }
    
    // Include pending local transactions
    applyOfflineTransactionsForLedger(customerId);
    
    renderLedgerHistory();
}

// ==========================================
// 2. Offline Queue Compiler Helpers
// ==========================================

// Add local offline-created customers to our list
function applyOfflineCustomersQueue() {
    const queue = getSyncQueue();
    
    queue.customers.forEach(qCust => {
        if (qCust.action === 'create_customer') {
            if (!customersList.some(c => c.id === qCust.id)) {
                customersList.push({
                    id: qCust.id,
                    name: qCust.name,
                    phone: qCust.phone,
                    total_credit: 0,
                    total_payment: 0,
                    balance: 0
                });
            }
        }
    });
}

// Recalculates user balances incorporating pending local transactions
function applyOfflineTransactionsQueue() {
    const queue = getSyncQueue();
    
    queue.transactions.forEach(tx => {
        const cust = customersList.find(c => c.id == tx.customer_id);
        if (cust) {
            const amount = parseFloat(tx.amount);
            if (tx.type === 'credit') {
                cust.balance = parseFloat(cust.balance || 0) + amount;
            } else {
                cust.balance = parseFloat(cust.balance || 0) - amount;
            }
        }
    });
}

// Injects pending transactions into the selected customer's active statement list
function applyOfflineTransactionsForLedger(customerId) {
    const queue = getSyncQueue();
    const pendingTx = queue.transactions.filter(tx => tx.customer_id == customerId);
    
    pendingTx.forEach(tx => {
        if (!activeCustomerLedger.some(item => item.id === tx.id)) {
            activeCustomerLedger.unshift({
                id: tx.id,
                customer_id: tx.customer_id,
                type: tx.type,
                amount: tx.amount,
                description: tx.description,
                created_at: tx.created_at || new Date().toISOString()
            });
        }
    });
}

// ==========================================
// 3. UI Renders
// ==========================================

function renderCustomersList() {
    const container = document.getElementById('customers-container');
    const searchVal = document.getElementById('customer-search').value.toLowerCase();
    
    const filtered = customersList.filter(c => 
        c.name.toLowerCase().includes(searchVal) || 
        (c.phone && c.phone.includes(searchVal))
    );
    
    if (filtered.length === 0) {
        container.innerHTML = `
            <div class="p-8 text-center text-slate-400">
                <p class="text-xs">No customers matched</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    filtered.forEach(c => {
        const balance = parseFloat(c.balance || 0);
        let balanceBadge = '';
        
        if (balance > 0) {
            balanceBadge = `<span class="text-xs font-bold text-rose-500">$${balance.toFixed(2)}</span>`;
        } else if (balance < 0) {
            balanceBadge = `<span class="text-xs font-bold text-emerald-500">$${Math.abs(balance).toFixed(2)} Credit</span>`;
        } else {
            balanceBadge = `<span class="text-xs font-semibold text-slate-400">Settled</span>`;
        }
        
        const isOfflineOnly = isNaN(c.id) || String(c.id).startsWith('off-');
        const offlineLabel = isOfflineOnly ? ` <span class="bg-amber-100 text-amber-800 text-[8px] font-bold px-1 rounded-full scale-90">local</span>` : '';
        
        const activeClass = c.id == activeCustomerId ? 'bg-emerald-50/50 dark:bg-emerald-950/20 border-l-4 border-emerald-500' : '';
        
        html += `
            <button onclick="loadLedgerDetails('${c.id}')" class="w-full text-left p-4 hover:bg-slate-50 dark:hover:bg-slate-800/10 flex justify-between items-center transition-all duration-150 ${activeClass}">
                <div>
                    <h5 class="font-bold text-sm text-slate-800 dark:text-white flex items-center">${escapeHtml(c.name)}${offlineLabel}</h5>
                    <span class="text-[10px] text-slate-400">${c.phone ? escapeHtml(c.phone) : 'No phone'}</span>
                </div>
                <div>
                    ${balanceBadge}
                </div>
            </button>
        `;
    });
    
    container.innerHTML = html;
}

function renderSummaryCards() {
    let totalUdhar = 0;
    
    customersList.forEach(c => {
        const bal = parseFloat(c.balance || 0);
        if (bal > 0) {
            totalUdhar += bal;
        }
    });
    
    document.getElementById('total-outstanding-val').textContent = `$${totalUdhar.toFixed(2)}`;
    document.getElementById('total-customers-val').textContent = customersList.length;
}

function renderLedgerHistory() {
    const container = document.getElementById('ledger-history-container');
    
    if (activeCustomerLedger.length === 0) {
        container.innerHTML = `
            <div class="text-center p-8 border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl text-slate-400">
                <p class="text-xs">No transaction history found for this account.</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    activeCustomerLedger.forEach(item => {
        const isCredit = item.type === 'credit';
        const date = new Date(item.created_at).toLocaleString();
        
        const icon = isCredit 
            ? '<div class="w-8 h-8 rounded-full bg-rose-50 dark:bg-rose-950/20 text-rose-500 flex items-center justify-center"><i class="fa-solid fa-circle-minus text-xs"></i></div>'
            : '<div class="w-8 h-8 rounded-full bg-emerald-50 dark:bg-emerald-950/20 text-emerald-500 flex items-center justify-center"><i class="fa-solid fa-circle-plus text-xs"></i></div>';
            
        const sign = isCredit ? '-' : '+';
        const amtClass = isCredit ? 'text-rose-500 font-bold' : 'text-emerald-500 font-bold';
        
        const isOfflineOnly = isNaN(item.id) || String(item.id).startsWith('off-t-');
        const offlineLabel = isOfflineOnly ? ` <span class="bg-amber-100 text-amber-800 text-[8px] font-bold px-1 rounded-full scale-90">pending sync</span>` : '';
        
        html += `
            <div class="p-3.5 bg-slate-50 dark:bg-darkbg-50/50 rounded-2xl flex items-center justify-between hover:scale-[1.01] transition-transform">
                <div class="flex items-center space-x-3">
                    ${icon}
                    <div>
                        <div class="text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center">${item.description ? escapeHtml(item.description) : (isCredit ? 'Udhar Added' : 'Payment Cleared')}${offlineLabel}</div>
                        <span class="text-[9px] text-slate-400 block">${date}</span>
                    </div>
                </div>
                <div class="${amtClass} text-sm">
                    ${sign}$${parseFloat(item.amount).toFixed(2)}
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
}

// ==========================================
// 4. UI Actions & Event Bindings
// ==========================================
function initKhataEvents() {
    // Search Customer
    document.getElementById('customer-search').addEventListener('input', renderCustomersList);
    
    // Add customer trigger
    document.getElementById('add-customer-btn').addEventListener('click', () => {
        openCustomerModal();
    });
    document.getElementById('close-customer-modal').addEventListener('click', closeCustomerModal);
    document.getElementById('cancel-customer-modal').addEventListener('click', closeCustomerModal);
    
    // Customer Form Submit
    document.getElementById('customer-form').addEventListener('submit', handleCustomerCreateSubmit);
    
    // Transaction modals (Credit vs Payment)
    document.getElementById('log-credit-btn').addEventListener('click', () => openTxModal('credit'));
    document.getElementById('log-payment-btn').addEventListener('click', () => openTxModal('payment'));
    
    document.getElementById('close-tx-modal').addEventListener('click', closeTxModal);
    document.getElementById('cancel-tx-modal').addEventListener('click', closeTxModal);
    
    // Transaction Form Submit
    document.getElementById('tx-form').addEventListener('submit', handleTxSubmit);
    
    // Mobile Back Button
    document.getElementById('back-to-list-btn').addEventListener('click', () => {
        document.getElementById('customer-list-panel').classList.remove('hidden');
        document.getElementById('ledger-details-panel').classList.remove('flex');
        document.getElementById('ledger-details-panel').classList.add('hidden');
        activeCustomerId = null;
        renderCustomersList();
    });
    
    // Whatsapp Reminder
    document.getElementById('whatsapp-btn').addEventListener('click', triggerWhatsappReminder);
}

function openCustomerModal() {
    const m = document.getElementById('customer-modal');
    document.getElementById('customer-form').reset();
    m.classList.remove('hidden');
    m.classList.add('flex');
}

function closeCustomerModal() {
    const m = document.getElementById('customer-modal');
    m.classList.remove('flex');
    m.classList.add('hidden');
}

function openTxModal(type) {
    const m = document.getElementById('tx-modal');
    document.getElementById('tx-form').reset();
    document.getElementById('tx-type').value = type;
    
    const title = document.getElementById('tx-modal-title');
    const submitBtn = document.getElementById('tx-submit-btn');
    
    if (type === 'credit') {
        title.textContent = "Log Udhar (Udhar)";
        submitBtn.textContent = "Log Outstanding Debt";
        submitBtn.className = "px-4 py-2 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold rounded-xl shadow-md";
    } else {
        title.textContent = "Log Received Payment";
        submitBtn.textContent = "Save Payment";
        submitBtn.className = "px-4 py-2 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold rounded-xl shadow-md";
    }
    
    m.classList.remove('hidden');
    m.classList.add('flex');
}

function closeTxModal() {
    const m = document.getElementById('tx-modal');
    m.classList.remove('flex');
    m.classList.add('hidden');
}

// ==========================================
// 5. Customer & Transaction submits
// ==========================================

async function handleCustomerCreateSubmit(e) {
    e.preventDefault();
    const name = document.getElementById('modal-customer-name').value.trim();
    const phone = document.getElementById('modal-customer-phone').value.trim();
    
    if (navigator.onLine) {
        try {
            const response = await fetch('api/customers.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'create_customer', name, phone })
            });
            const result = await response.json();
            if (result.success) {
                showToast(result.message, "success");
                closeCustomerModal();
                await loadCustomers();
                // Select newly created customer
                loadLedgerDetails(result.customer.id);
            } else {
                showToast(result.message, "error");
            }
        } catch (err) {
            console.error("Server customer creation failed, queuing locally: ", err);
            saveOfflineCustomer(name, phone);
        }
    } else {
        saveOfflineCustomer(name, phone);
    }
}

function saveOfflineCustomer(name, phone) {
    const tempId = `off-c-${Date.now()}`;
    
    // Add to sync queue
    addToSyncQueue('customers', {
        action: 'create_customer',
        id: tempId,
        name,
        phone
    });
    
    showToast("Customer profile created locally (pending sync).", "success");
    closeCustomerModal();
    
    loadCustomers().then(() => {
        loadLedgerDetails(tempId);
    });
}

async function handleTxSubmit(e) {
    e.preventDefault();
    const type = document.getElementById('tx-type').value;
    const amount = parseFloat(document.getElementById('tx-amount').value);
    const description = document.getElementById('tx-description').value.trim();
    
    const isTempCustomer = isNaN(activeCustomerId) || String(activeCustomerId).startsWith('off-');
    
    if (navigator.onLine && !isTempCustomer) {
        try {
            const response = await fetch('api/customers.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'add_transaction',
                    customer_id: activeCustomerId,
                    type,
                    amount,
                    description
                })
            });
            const result = await response.json();
            if (result.success) {
                showToast(result.message, "success");
                closeTxModal();
                await loadCustomers();
                loadLedgerDetails(activeCustomerId);
            } else {
                showToast(result.message, "error");
            }
        } catch (err) {
            console.error("Server transaction logging failed, queuing offline: ", err);
            saveOfflineTransaction(type, amount, description);
        }
    } else {
        saveOfflineTransaction(type, amount, description);
    }
}

function saveOfflineTransaction(type, amount, description) {
    const tempTxId = `off-t-${Date.now()}`;
    
    const payload = {
        action: 'add_transaction',
        id: tempTxId,
        customer_id: activeCustomerId,
        type,
        amount,
        description,
        created_at: new Date().toISOString()
    };
    
    // Push transaction to local storage sync queue
    addToSyncQueue('transactions', payload);
    
    // Add ledger statement item in local cache
    let cachedLedger = DB_CACHE.get(`cached_ledger_${activeCustomerId}`) || [];
    cachedLedger.unshift(payload);
    DB_CACHE.set(`cached_ledger_${activeCustomerId}`, cachedLedger);
    
    showToast("Transaction saved locally (pending sync).", "success");
    closeTxModal();
    
    loadCustomers().then(() => {
        loadLedgerDetails(activeCustomerId);
    });
}

// ==========================================
// 6. WhatsApp Reminders
// ==========================================
function triggerWhatsappReminder() {
    const customer = customersList.find(c => c.id == activeCustomerId);
    if (!customer) return;
    
    if (!customer.phone) {
        showToast("Cannot send reminder: No phone number registered for this customer.", "warning");
        return;
    }
    
    const balance = parseFloat(customer.balance || 0);
    if (balance <= 0) {
        showToast("No outstanding balance: Customer has settled account.", "info");
        return;
    }
    
    const shopName = document.title.split(' - ')[0] || "our shop";
    const textMsg = `Dear ${customer.name}, this is a gentle reminder that you have an outstanding balance of $${balance.toFixed(2)} at ${shopName}. Please clear it at your earliest convenience. Thank you!`;
    
    // Clean up phone number (remove spacing and symbols)
    const cleanPhone = customer.phone.replace(/[^0-9+]/g, '');
    const url = `https://api.whatsapp.com/send?phone=${encodeURIComponent(cleanPhone)}&text=${encodeURIComponent(textMsg)}`;
    
    window.open(url, '_blank');
}

// ==========================================
// 7. Utility Helpers
// ==========================================
function showCustomersLoader(visible) {
    const loader = document.getElementById('customers-loader');
    if (!loader) return;
    if (visible) loader.classList.remove('hidden');
    else loader.classList.add('hidden');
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
