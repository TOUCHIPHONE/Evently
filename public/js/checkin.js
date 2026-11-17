(function(){
 const trigger=document.getElementById('startScanner');if(!trigger)return;
 const message=document.getElementById('scannerMessage');const video=document.getElementById('cameraVideo');
 const imageInput=document.getElementById('qrImage');const imagePreview=document.getElementById('qrImagePreview');
 let stream=null, detector=null, working=false;
 const checkinPath=new URL(trigger.dataset.checkinPath||'/check-in',location.origin).pathname;
 function openDecodedValue(rawValue){
  try{
   const raw=String(rawValue).trim();
   const direct=/^[A-Za-z0-9]{48}$/.test(raw);
   const parsed=direct?new URL(checkinPath+'?token='+encodeURIComponent(raw),location.href):new URL(raw,location.href);
   if(parsed.pathname!==checkinPath||!parsed.searchParams.has('token')) throw new Error('هذا الرمز ليس تذكرة Evently صالحة.');
   if(!/^[A-Za-z0-9]{48}$/.test(parsed.searchParams.get('token'))) throw new Error('رمز التذكرة غير مكتمل.');
   if(stream)stream.getTracks().forEach(t=>t.stop());working=false;location.href=checkinPath+'?token='+encodeURIComponent(parsed.searchParams.get('token'));
  }catch(e){message.textContent=e.message||'تعذّر قراءة رمز QR.';}
 }
 async function createDetector(){
  if(!('BarcodeDetector' in window)) throw new Error('هذا المتصفح لا يدعم قراءة QR من الصور. استخدم Chrome أو Edge حديثاً، أو أدخل الرمز يدوياً.');
  return detector||new BarcodeDetector({formats:['qr_code']});
 }
 if(imageInput){imageInput.addEventListener('change',async()=>{
  const file=imageInput.files?.[0];if(!file)return;
  if(!file.type.startsWith('image/')){message.textContent='اختر ملف صورة PNG أو JPG أو WebP.';return;}
  imagePreview.src=URL.createObjectURL(file);imagePreview.hidden=false;message.textContent='جاري قراءة صورة QR…';
  try{const d=await createDetector();const bitmap=await createImageBitmap(file);const codes=await d.detect(bitmap);bitmap.close?.();
   if(!codes.length)throw new Error('لم يتم العثور على رمز QR واضح في الصورة. جرّب صورة أقرب وأعلى دقة.');
   openDecodedValue(codes[0].rawValue);
  }catch(e){message.textContent=e.message||'تعذّرت قراءة الصورة.';}
  imageInput.value='';
 });}
 trigger.addEventListener('click',async()=>{
  if(working){if(stream)stream.getTracks().forEach(t=>t.stop());working=false;video.hidden=true;trigger.textContent='تشغيل الكاميرا';return;}
  if(!navigator.mediaDevices?.getUserMedia){message.textContent='المتصفح لا يسمح بالكاميرا على هذا الاتصال. استخدم HTTPS أو localhost.';return;}
  try{
   detector=await createDetector();stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'environment'}});
   video.srcObject=stream;await video.play();video.hidden=false;working=true;trigger.textContent='إيقاف الكاميرا';message.textContent='وجّه الكاميرا نحو رمز QR الخاص بالمشارك.';
   async function tick(){if(!working)return;try{const codes=await detector.detect(video);for(const code of codes){openDecodedValue(code.rawValue);return;}}catch(e){}if(working)requestAnimationFrame(tick)}requestAnimationFrame(tick);
  }catch(e){message.textContent='تعذّر الوصول إلى الكاميرا: '+e.message;}
 });
 window.addEventListener('beforeunload',()=>{if(stream)stream.getTracks().forEach(t=>t.stop())});
})();
