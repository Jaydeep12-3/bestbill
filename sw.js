// sw.js - Service Worker for PWA Offline Caching
const CACHE_NAME = 'bestbill-cache-v3';
const ASSETS_TO_CACHE = [
    'index.php',
    'manifest.json',
    'assets/css/styles.css',
    'assets/js/app.js',
    'assets/js/dashboard.js',
    'assets/js/billing.js',
    'assets/js/products.js',
    'assets/js/khata.js',
    'assets/js/sync.js',
    'https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap',
    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'
];

// Install Event - cache core pages and assets
self.addEventListener('install', (e) => {
    e.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            console.log('PWA Service Worker: Caching core shell assets...');
            return cache.addAll(ASSETS_TO_CACHE);
        }).then(() => self.skipWaiting())
    );
});

// Activate Event - clear old cache versions
self.addEventListener('activate', (e) => {
    e.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        console.log('PWA Service Worker: Removing outdated cache:', key);
                        return caches.delete(key);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

// Fetch Event - network first fallback to cache for static resources
self.addEventListener('fetch', (e) => {
    const url = new URL(e.request.url);
    
    // Bypass caching for backend REST API endpoints and dynamic POST actions
    if (url.pathname.includes('/api/') || e.request.method !== 'GET') {
        return;
    }
    
    e.respondWith(
        fetch(e.request).then((response) => {
            // If response is valid, clone and update cache dynamically for future offline loading
            if (response && response.status === 200 && response.type === 'basic') {
                const responseToCache = response.clone();
                caches.open(CACHE_NAME).then((cache) => {
                    cache.put(e.request, responseToCache);
                });
            }
            return response;
        }).catch(() => {
            // Network failed - load from cache
            return caches.match(e.request).then((cachedResponse) => {
                if (cachedResponse) {
                    return cachedResponse;
                }
                
                // If it's a page request and it's not cached, default to index.php (the offline container)
                if (e.request.mode === 'navigate') {
                    return caches.match('index.php');
                }
            });
        })
    );
});
