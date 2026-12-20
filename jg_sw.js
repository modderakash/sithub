self.addEventListener("install",function(){self.skipWaiting();});
self.addEventListener("activate",function(event){event.waitUntil(self.clients.claim());});
self.addEventListener("push",function(event){
  var data={};
  try{data=event.data?event.data.json():{};}catch(error){data={body:event.data?event.data.text():""};}
  var title=data.title||"BDG notification";
  var options={body:data.body||data.content||"",icon:data.icon||"/icon-192x192.png",data:data.data||{}};
  event.waitUntil(self.registration.showNotification(title,options));
});
self.addEventListener("notificationclick",function(event){
  event.notification.close();
  var target=(event.notification.data&&event.notification.data.targetLink)||"/";
  event.waitUntil(clients.openWindow(target));
});
