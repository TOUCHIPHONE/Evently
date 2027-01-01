const CACHE='evently-offline-v1';
const OFFLINE=new URL('offline.html',self.registration.scope).href;
self.addEventListener('install',event=>{
 event.waitUntil((async()=>{const response=await fetch(OFFLINE,{cache:'reload',credentials:'omit',redirect:'error'});if(!response.ok)throw new Error('Offline page unavailable');await (await caches.open(CACHE)).put(OFFLINE,response);await self.skipWaiting();})());
});
self.addEventListener('activate',event=>{
 event.waitUntil((async()=>{for(const key of await caches.keys())if(key.startsWith('evently-offline-')&&key!==CACHE)await caches.delete(key);await self.clients.claim();})());
});
self.addEventListener('fetch',event=>{
 if(event.request.method!=='GET'||event.request.mode!=='navigate'||new URL(event.request.url).origin!==self.location.origin)return;
 // No dynamic response is written to Cache Storage, including public or authenticated pages.
 event.respondWith(fetch(event.request,{cache:'no-store'}).catch(async()=> (await caches.match(OFFLINE))||Response.error()));
});
