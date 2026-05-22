/**
 * Service Worker - Mundial 2026 PWA
 * Cache offline e performance
 */

const CACHE_NAME = 'mundial2026-v1.0.0';
const STATIC_CACHE_NAME = 'mundial2026-static-v1.0.0';
const DYNAMIC_CACHE_NAME = 'mundial2026-dynamic-v1.0.0';

// Arquivos estáticos para cache
const STATIC_FILES = [
  '/',
  '/index.php',
  '/manifest.json',
  '/frontend/css/style.css',
  '/frontend/js/main.js',
  '/assets/icons/icon-192x192.png',
  '/assets/icons/icon-512x512.png',
  '/assets/images/logo.png'
];

// Páginas para cache dinâmico
const CACHE_PAGES = [
  '/calendario.php',
  '/times.php',
  '/grupos.php',
  '/noticias.php'
];

// API endpoints para cache
const API_ENDPOINTS = [
  '/backend/controllers/DataController.php',
  '/backend/api/matches.php',
  '/backend/api/teams.php',
  '/backend/api/news.php'
];

// Instalação do Service Worker
self.addEventListener('install', (event) => {
  console.log('Service Worker: Installing...');
  
  event.waitUntil(
    caches.open(STATIC_CACHE_NAME)
      .then((cache) => {
        console.log('Service Worker: Caching static files');
        return cache.addAll(STATIC_FILES);
      })
      .then(() => {
        console.log('Service Worker: Static files cached');
        return self.skipWaiting();
      })
  );
});

// Ativação do Service Worker
self.addEventListener('activate', (event) => {
  console.log('Service Worker: Activating...');
  
  event.waitUntil(
    caches.keys()
      .then((cacheNames) => {
        return Promise.all(
          cacheNames.map((cacheName) => {
            if (cacheName !== STATIC_CACHE_NAME && 
                cacheName !== DYNAMIC_CACHE_NAME) {
              console.log('Service Worker: Deleting old cache:', cacheName);
              return caches.delete(cacheName);
            }
          })
        );
      })
      .then(() => {
        console.log('Service Worker: Old caches deleted');
        return self.clients.claim();
      })
  );
});

// Interceptação de requisições
self.addEventListener('fetch', (event) => {
  const { request } = event;
  const url = new URL(request.url);
  
  // Ignorar requisições de extensões (Chrome, etc.)
  if (url.protocol === 'chrome-extension:' || 
      url.protocol === 'moz-extension:' ||
      url.protocol === 'safari-extension:') {
    return;
  }
  
  // Estratégia de cache baseada no tipo de requisição
  if (request.method === 'GET') {
    if (isStaticFile(request.url)) {
      // Cache First para arquivos estáticos
      event.respondWith(cacheFirst(request));
    } else if (isAPIRequest(request.url)) {
      // Network First para API
      event.respondWith(networkFirst(request, API_ENDPOINTS));
    } else if (isPageRequest(request.url)) {
      // Stale While Revalidate para páginas
      event.respondWith(staleWhileRevalidate(request));
    } else {
      // Network First para outros recursos
      event.respondWith(networkFirst(request));
    }
  } else {
    // Não cachear requisições POST/PUT/DELETE
    event.respondWith(fetch(request));
  }
});

// Estratégia: Cache First
async function cacheFirst(request) {
  const cache = await caches.open(STATIC_CACHE_NAME);
  const cached = await cache.match(request);
  
  if (cached) {
    return cached;
  }
  
  try {
    const response = await fetch(request);
    
    if (response.ok) {
      cache.put(request, response.clone());
    }
    
    return response;
  } catch (error) {
    console.log('Cache First: Network failed, serving from cache if available');
    return cached || new Response('Offline', { 
      status: 503, 
      statusText: 'Service Unavailable' 
    });
  }
}

// Estratégia: Network First
async function networkFirst(request, fallbackUrls = []) {
  const cache = await caches.open(DYNAMIC_CACHE_NAME);
  const cached = await cache.match(request);
  
  try {
    const response = await fetch(request);
    
    if (response.ok) {
      cache.put(request, response.clone());
    }
    
    return response;
  } catch (error) {
    console.log('Network First: Network failed, trying cache');
    
    if (cached) {
      return cached;
    }
    
    // Tentar URLs de fallback
    for (const fallbackUrl of fallbackUrls) {
      const fallbackResponse = await cache.match(fallbackUrl);
      if (fallbackResponse) {
        return fallbackResponse;
      }
    }
    
    return new Response('Offline', { 
      status: 503, 
      statusText: 'Service Unavailable' 
    });
  }
}

// Estratégia: Stale While Revalidate
async function staleWhileRevalidate(request) {
  const cache = await caches.open(DYNAMIC_CACHE_NAME);
  const cached = await cache.match(request);
  
  const fetchPromise = fetch(request).then((response) => {
    if (response.ok) {
      cache.put(request, response.clone());
    }
    return response;
  });
  
  return cached || fetchPromise;
}

// Verificar se é arquivo estático
function isStaticFile(url) {
  return STATIC_FILES.some(file => url.includes(file)) ||
         url.includes('/assets/') ||
         url.includes('/frontend/') ||
         url.includes('.css') ||
         url.includes('.js') ||
         url.includes('.png') ||
         url.includes('.jpg') ||
         url.includes('.jpeg') ||
         url.includes('.gif') ||
         url.includes('.svg') ||
         url.includes('.webp') ||
         url.includes('.woff') ||
         url.includes('.woff2');
}

// Verificar se é requisição de API
function isAPIRequest(url) {
  return url.includes('/backend/') ||
         url.includes('/api/') ||
         url.includes('DataController') ||
         url.includes('matches.php') ||
         url.includes('teams.php') ||
         url.includes('news.php');
}

// Verificar se é requisição de página
function isPageRequest(url) {
  return url.includes('.php') && 
         !url.includes('/admin/') &&
         !isAPIRequest(url);
}

// Background Sync para dados offline
self.addEventListener('sync', (event) => {
  console.log('Service Worker: Background sync');
  
  if (event.tag === 'sync-favorites') {
    event.waitUntil(syncFavorites());
  }
  
  if (event.tag === 'sync-notifications') {
    event.waitUntil(syncNotifications());
  }
});

// Sincronizar favoritos offline
async function syncFavorites() {
  try {
    // Obter favoritos do IndexedDB
    const favorites = await getOfflineFavorites();
    
    // Enviar para o servidor
    for (const favorite of favorites) {
      try {
        await fetch('/backend/api/favorites.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(favorite)
        });
        
        // Remover do IndexedDB após sucesso
        await removeOfflineFavorite(favorite.id);
      } catch (error) {
        console.log('Failed to sync favorite:', favorite, error);
      }
    }
  } catch (error) {
    console.log('Sync favorites failed:', error);
  }
}

// Sincronizar notificações offline
async function syncNotifications() {
  try {
    // Obter notificações do IndexedDB
    const notifications = await getOfflineNotifications();
    
    // Enviar para o servidor
    for (const notification of notifications) {
      try {
        await fetch('/backend/api/notifications.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(notification)
        });
        
        // Remover do IndexedDB após sucesso
        await removeOfflineNotification(notification.id);
      } catch (error) {
        console.log('Failed to sync notification:', notification, error);
      }
    }
  } catch (error) {
    console.log('Sync notifications failed:', error);
  }
}

// Push Notifications
self.addEventListener('push', (event) => {
  console.log('Service Worker: Push received');
  
  const options = {
    body: event.data.text(),
    icon: '/assets/icons/icon-192x192.png',
    badge: '/assets/icons/badge-72x72.png',
    vibrate: [100, 50, 100],
    data: {
      dateOfArrival: Date.now(),
      primaryKey: 1
    },
    actions: [
      {
        action: 'explore',
        title: 'Ver Detalhes',
        icon: '/assets/icons/checkmark.png'
      },
      {
        action: 'close',
        title: 'Fechar',
        icon: '/assets/icons/xmark.png'
      }
    ]
  };
  
  event.waitUntil(
    self.registration.showNotification('Mundial 2026', options)
  );
});

// Notificação click
self.addEventListener('notificationclick', (event) => {
  console.log('Service Worker: Notification click');
  
  event.notification.close();
  
  if (event.action === 'explore') {
    // Abrir o app na página relevante
    event.waitUntil(
      clients.openWindow('/')
    );
  } else if (event.action === 'close') {
    // Apenas fechar a notificação
  } else {
    // Abrir o app
    event.waitUntil(
      clients.openWindow('/')
    );
  }
});

// Message handling (comunicação com o app)
self.addEventListener('message', (event) => {
  console.log('Service Worker: Message received');
  
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
  
  if (event.data && event.data.type === 'CACHE_URLS') {
    event.waitUntil(
      caches.open(DYNAMIC_CACHE_NAME)
        .then((cache) => cache.addAll(event.data.payload))
    );
  }
  
  if (event.data && event.data.type === 'CLEAR_CACHE') {
    event.waitUntil(
      caches.keys()
        .then((cacheNames) => {
          return Promise.all(
            cacheNames.map((cacheName) => caches.delete(cacheName))
          );
        })
    );
  }
});

// IndexedDB helpers (simplificado)
async function getOfflineFavorites() {
  // TODO: Implementar IndexedDB para armazenar favoritos offline
  return [];
}

async function removeOfflineFavorite(id) {
  // TODO: Implementar remoção do IndexedDB
}

async function getOfflineNotifications() {
  // TODO: Implementar IndexedDB para armazenar notificações offline
  return [];
}

async function removeOfflineNotification(id) {
  // TODO: Implementar remoção do IndexedDB
}

// Cache cleanup periódico
self.addEventListener('message', (event) => {
  if (event.data === 'cleanup-cache') {
    cleanupCache();
  }
});

async function cleanupCache() {
  const cacheNames = await caches.keys();
  const oldCaches = cacheNames.filter(name => 
    name !== STATIC_CACHE_NAME && 
    name !== DYNAMIC_CACHE_NAME
  );
  
  await Promise.all(
    oldCaches.map(name => caches.delete(name))
  );
  
  console.log('Service Worker: Cache cleanup completed');
}

// Performance monitoring
self.addEventListener('fetch', (event) => {
  const start = performance.now();
  
  event.waitUntil(
    fetch(event.request).then(response => {
      const end = performance.now();
      const duration = end - start;
      
      // Log requisições lentas
      if (duration > 1000) {
        console.log(`Slow request: ${event.request.url} took ${duration}ms`);
      }
      
      return response;
    })
  );
});

// Error handling
self.addEventListener('error', (event) => {
  console.error('Service Worker error:', event.error);
});

self.addEventListener('unhandledrejection', (event) => {
  console.error('Service Worker unhandled rejection:', event.reason);
});
