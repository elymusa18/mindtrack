// =============================================
// MindTrack – Service Worker
// Версия на кеша – смени при всяка нова deploy
// =============================================
const CACHE_NAME = 'mindtrack-v2';

// Файлове, които се кешират при инсталация (App Shell)
const APP_SHELL = [
  '/mindtrack/index.php',
  '/mindtrack/login.php',
  '/mindtrack/register.php',
  '/mindtrack/dashboard.php',
  '/mindtrack/view_entries.php',
  '/mindtrack/style.css',
  '/mindtrack/script.js',
  '/mindtrack/images/favicon.png',
  '/mindtrack/images/hero.jpg',
  '/mindtrack/images/icon-192.png',
  '/mindtrack/images/icon-512.png',
  'https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap'
];

// -----------------------------------------------
// INSTALL – кешира App Shell
// -----------------------------------------------
self.addEventListener('install', event => {
  console.log('[SW] Installing MindTrack Service Worker...');
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => {
      console.log('[SW] Caching App Shell');
      // Кешираме файловете един по един за да не спре целия процес
      // ако един файл не се зареди
      return Promise.allSettled(
        APP_SHELL.map(url => cache.add(url).catch(err => {
          console.warn('[SW] Failed to cache:', url, err);
        }))
      );
    })
  );
  // Активира новия SW веднага без да чака стария да се затвори
  self.skipWaiting();
});

// -----------------------------------------------
// ACTIVATE – изтрива стари кешове
// -----------------------------------------------
self.addEventListener('activate', event => {
  console.log('[SW] Activating MindTrack Service Worker...');
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames
          .filter(name => name !== CACHE_NAME)
          .map(name => {
            console.log('[SW] Deleting old cache:', name);
            return caches.delete(name);
          })
      );
    })
  );
  // Поема контрол над всички отворени табове веднага
  self.clients.claim();
});

// -----------------------------------------------
// FETCH – стратегия: Network First за PHP,
//         Cache First за статични файлове
// -----------------------------------------------
self.addEventListener('fetch', event => {
  const url = new URL(event.request.url);

  // Пропускаме не-GET заявки (POST форми и т.н.)
  if (event.request.method !== 'GET') return;

  // Пропускаме заявки извън нашия scope
  if (!url.pathname.startsWith('/mindtrack/')) return;

  // PHP файлове → Network First (винаги свежи данни)
  if (url.pathname.endsWith('.php') || url.pathname.endsWith('/')) {
    event.respondWith(networkFirst(event.request));
    return;
  }

  // Статични файлове (CSS, JS, изображения) → Cache First
  event.respondWith(cacheFirst(event.request));
});

// -----------------------------------------------
// Стратегия: Network First
// Опитва мрежата, при грешка връща от кеш
// -----------------------------------------------
async function networkFirst(request) {
  try {
    const networkResponse = await fetch(request);
    // Обновява кеша с новия отговор
    const cache = await caches.open(CACHE_NAME);
    cache.put(request, networkResponse.clone());
    return networkResponse;
  } catch (error) {
    console.log('[SW] Network failed, serving from cache:', request.url);
    const cachedResponse = await caches.match(request);
    if (cachedResponse) return cachedResponse;

    // Офлайн fallback страница
    return new Response(
      `<!DOCTYPE html>
      <html lang="bg">
      <head>
        <meta charset="UTF-8">
        <title>MindTrack – Офлайн</title>
        <style>
          body { font-family: 'Poppins', sans-serif; text-align: center;
                 padding: 60px 20px; background: #f3f0ff; color: #4c1d95; }
          h1 { font-size: 2rem; margin-bottom: 1rem; }
          p  { font-size: 1.1rem; color: #6d28d9; }
          .emoji { font-size: 4rem; display: block; margin-bottom: 1rem; }
        </style>
      </head>
      <body>
        <span class="emoji">🧠💜</span>
        <h1>MindTrack е офлайн</h1>
        <p>В момента нямаш интернет връзка.<br>
           Провери свързаността си и опитай отново.</p>
      </body>
      </html>`,
      { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
    );
  }
}

// -----------------------------------------------
// Стратегия: Cache First
// Търси в кеша, ако не намери — зарежда от мрежата
// -----------------------------------------------
async function cacheFirst(request) {
  const cachedResponse = await caches.match(request);
  if (cachedResponse) return cachedResponse;

  try {
    const networkResponse = await fetch(request);
    const cache = await caches.open(CACHE_NAME);
    cache.put(request, networkResponse.clone());
    return networkResponse;
  } catch (error) {
    console.log('[SW] Cache and network both failed for:', request.url);
    return new Response('Resource not available offline', { status: 503 });
  }
}
