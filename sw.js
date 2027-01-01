/* =============================================================================
   sw.js — the small helper ("service worker") that shows alerts while the page is closed (release 1.6, 2026-12-31).
   Installed by widgets/alerts.js only after a visitor switched alerts on; without that no visitor ever gets it. It stores nothing and does not
   touch how the page loads (no 'fetch' handler on purpose: the page always comes fresh from the server).
   The message is made and encrypted by lib/alerts.php: {t title, b text, g tag (a newer one of the same kind replaces the old), u address to
   open, l language, i season (icon), x 1 = danger to life: stays on screen until it is dismissed,
   n the alert's number}. Once it is shown, the number goes back to alerts.php (2027-01-02), so an alert that got lost on the way is sent again;
   if it comes twice after all, the second one replaces the first without a sound.
   ============================================================================= */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('push', e => {
  let m = {}; try { m = e.data.json(); } catch (x) {}
  const ic = 'modern-assets/icons/', se = /^(spring|summer|autumn|winter)$/.test(m.i || '') ? m.i : 'summer';
  e.waitUntil((async () => {
    let twice = false; try { twice = !!m.n && (await self.registration.getNotifications({ tag:m.g || 'wx' })).some(x => x.data && x.data.n === m.n); } catch (x) {}
    await self.registration.showNotification(m.t || 'Weather', Object.assign({ body:m.b || '', tag:m.g || 'wx', lang:m.l || '', icon:ic + 'app-' + se + '-192.png', badge:ic + 'badge-96.png',
      requireInteraction:!!m.x, timestamp:Date.now(), data:{ u:m.u || './', n:m.n || '' } }, twice ? { silent:true } : { renotify:true, vibrate:m.x ? [300, 150, 300, 150, 600] : [200] }));
    if (m.n) await got(m.n);
  })());
});
async function got(n) {                                              // tell the site it was shown; tried twice, the network may just be waking up
  for (const wait of [0, 4000]) { if (wait) await new Promise(r => setTimeout(r, wait));
    try { const s = await self.registration.pushManager.getSubscription(); if (!s) return;
      if ((await fetch('alerts.php', { method:'POST', headers:{ 'Content-Type':'application/json' }, body:JSON.stringify({ a:'got', e:s.endpoint, n }) })).ok) return; } catch (x) {} }
}
self.addEventListener('notificationclick', e => {
  e.notification.close();
  const u = new URL(e.notification.data && e.notification.data.u || './', self.registration.scope); if (!u.href.startsWith(self.registration.scope)) return;   // only ever this site
  e.waitUntil((async () => {
    for (const c of await self.clients.matchAll({ type:'window', includeUncontrolled:true })) {
      if (!c.url.startsWith(self.registration.scope) || /\/admin\//.test(c.url)) continue;
      try { const w = await c.navigate(u.href); if (w) return await w.focus(); } catch (x) {}
    }
    return self.clients.openWindow(u.href);
  })());
});
// The browser gave this device a new address: tell the site, so alerts go on (the page also checks this each time it is opened)
self.addEventListener('pushsubscriptionchange', e => e.waitUntil((async () => {
  const old = e.oldSubscription; let n = e.newSubscription; if (!n && old) n = await self.registration.pushManager.subscribe(old.options);
  if (n && old) await fetch('alerts.php', { method:'POST', headers:{ 'Content-Type':'application/json' }, body:JSON.stringify({ a:'save', sub:n.toJSON(), old:old.endpoint }) });
})().catch(() => {})));
