const CACHE_NAME = "pwa-cache-v1";

// 要快取的靜態資源（可依需要調整）
const ASSETS = [
  "/images/icon-192x192.png",
];

// 安裝階段：快取靜態資源
self.addEventListener("install", event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS))
  );
  self.skipWaiting();
});

// 啟用階段：清掉舊的快取
self.addEventListener("activate", event => {
  event.waitUntil(
    caches.keys().then(keys =>
      Promise.all(keys.map(key => {
        if (key !== CACHE_NAME) {
          return caches.delete(key);
        }
      }))
    )
  );
  self.clients.claim();
});

// 讀取階段：快取優先，網路失敗就回快取
self.addEventListener("fetch", event => {
  const req = event.request;

  // 只處理 http/https 請求
  if (!(req.url.startsWith("http://") || req.url.startsWith("https://"))) {
    return;
  }

  event.respondWith(
    fetch(req)
      .then(res => {
        // 網路成功 → 更新快取
        const resClone = res.clone();
        caches.open(CACHE_NAME).then(cache => cache.put(req, resClone));
        return res;
      })
      .catch(() => {
        // 網路失敗 → 從快取拿
        return caches.match(req);
      })
  );
});