(function(){
 const trigger=document.getElementById('startScanner');if(!trigger)return;
 const message=document.getElementById('scannerMessage');const video=document.getElementById('cameraVideo');
 let stream=null, detector=null, working=false;
 trigger.addEventListener('click',async()=>{
  if(working){if(stream)stream.getTracks().forEach(t=>t.stop());working=false;video.hidden=true;trigger.textContent='تشغيل الكاميرا';return;}
  if(!navigator.mediaDevices?.getUserMedia){message.textContent='المتصفح لا يسمح بالكاميرا على هذا الاتصال. استخدم HTTPS أو localhost.';return;}
  if(!('BarcodeDetector' in window)){message.textContent='المتصفح لا يدعم قراءة QR بالكاميرا مباشرة. يمكنك فتح رابط رمز QR بتطبيق الكاميرا أو إدخال الرمز يدويًا.';return;}
  try{
   detector=new BarcodeDetector({formats:['qr_code']});stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'environment'}});
   video.srcObject=stream;await video.play();video.hidden=false;working=true;trigger.textContent='إيقاف الكاميرا';message.textContent='وجّه الكاميرا نحو رمز QR الخاص بالمشارك.';
   async function tick(){if(!working)return;try{const codes=await detector.detect(video);for(const code of codes){const parsed=new URL(code.rawValue,location.href);
       if(parsed.origin===location.origin&&parsed.pathname===new URL(trigger.dataset.checkinPath||'/check-in',location.origin).pathname&&parsed.searchParams.has('token')){
        stream.getTracks().forEach(t=>t.stop());working=false;location.href=parsed.href;return;}
     }}catch(e){}if(working)requestAnimationFrame(tick)}requestAnimationFrame(tick);
  }catch(e){message.textContent='تعذّر الوصول إلى الكاميرا: '+e.message;}
 });
 window.addEventListener('beforeunload',()=>{if(stream)stream.getTracks().forEach(t=>t.stop())});
})();
