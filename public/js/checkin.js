(function () {
  'use strict';
  const trigger = document.getElementById('startScanner');
  if (!trigger) return;

  const message = document.getElementById('scannerMessage');
  const video = document.getElementById('cameraVideo');
  const imageInput = document.getElementById('qrImage');
  const imagePreview = document.getElementById('qrImagePreview');
  const manualForm = document.getElementById('checkinLookupForm');
  const manualToken = document.getElementById('checkinToken');
  const checkinPath = new URL(trigger.dataset.checkinPath || '/check-in', location.origin).pathname;
  const tokenPattern = /^[A-Za-z0-9]{48}$/;
  const MAX_IMAGE_SIZE = 10 * 1024 * 1024;
  let stream = null;
  let active = false;
  let scanning = false;
  let detector = null;

  function showMessage(value) {
    if (message) message.textContent = value;
  }

  function extractToken(value) {
    const raw = String(value || '').trim();
    if (tokenPattern.test(raw)) return raw;
    let url;
    try { url = new URL(raw); }
    catch (_) { throw new Error('أدخل رمز تذكرة من 48 حرفًا أو رابط QR الخاص بـ Evently.'); }
    if (url.pathname !== checkinPath) throw new Error('هذا الرمز ليس تذكرة Evently صالحة.');
    const token = url.searchParams.get('token') || '';
    if (!tokenPattern.test(token)) throw new Error('رمز التذكرة غير مكتمل أو غير صالح.');
    return token;
  }

  function stopCamera() {
    active = false;
    if (stream) stream.getTracks().forEach(track => track.stop());
    stream = null;
    if (video) { video.pause(); video.srcObject = null; video.hidden = true; }
    trigger.textContent = 'تشغيل الكاميرا';
  }

  function openDecodedValue(value) {
    try {
      const token = extractToken(value);
      stopCamera();
      showMessage('تمت قراءة التذكرة؛ جاري فتح صفحة التحقق…');
      location.assign(checkinPath + '?token=' + encodeURIComponent(token));
      return true;
    } catch (error) {
      showMessage(error.message || 'تعذّر قراءة رمز QR.');
      return false;
    }
  }

  function imageCanvas(source, maxDimension) {
    const sourceWidth = source.videoWidth || source.naturalWidth || source.width;
    const sourceHeight = source.videoHeight || source.naturalHeight || source.height;
    if (!sourceWidth || !sourceHeight) throw new Error('تعذّر فتح الصورة.');
    const scale = Math.min(1, maxDimension / Math.max(sourceWidth, sourceHeight));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(sourceWidth * scale));
    canvas.height = Math.max(1, Math.round(sourceHeight * scale));
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    if (!ctx) throw new Error('المتصفح لا يستطيع معالجة الصورة.');
    ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
    return canvas;
  }

  async function decodeCanvas(canvas) {
    // jsQR is bundled locally, so reading an image does not require internet or BarcodeDetector.
    if (typeof window.jsQR === 'function') {
      const ctx = canvas.getContext('2d', { willReadFrequently: true });
      const pixels = ctx.getImageData(0, 0, canvas.width, canvas.height);
      const result = window.jsQR(pixels.data, pixels.width, pixels.height, { inversionAttempts: 'attemptBoth' });
      if (result && result.data) return result.data;
    }
    // Native scanning is a secondary option, where supported.
    if ('BarcodeDetector' in window) {
      try {
        detector = detector || new BarcodeDetector({ formats: ['qr_code'] });
        const codes = await detector.detect(canvas);
        if (codes.length) return codes[0].rawValue;
      } catch (_) { /* Keep the local jsQR result as the primary method. */ }
    }
    return null;
  }

  function loadImage(url) {
    return new Promise((resolve, reject) => {
      const img = new Image();
      img.onload = () => resolve(img);
      img.onerror = () => reject(new Error('الملف ليس صورة صالحة. جرّب لقطة شاشة PNG أو JPG.'));
      img.src = url;
    });
  }

  if (manualForm && manualToken) {
    manualForm.addEventListener('submit', (event) => {
      try { manualToken.value = extractToken(manualToken.value); }
      catch (error) { event.preventDefault(); showMessage(error.message); manualToken.focus(); }
    });
  }

  if (imageInput) {
    imageInput.addEventListener('change', async () => {
      const file = imageInput.files && imageInput.files[0];
      if (!file) return;
      if (!file.type.startsWith('image/')) {
        showMessage('اختر صورة PNG أو JPG أو WebP أو SVG.');
        imageInput.value = '';
        return;
      }
      if (file.size > MAX_IMAGE_SIZE) {
        showMessage('الصورة كبيرة جدًا. اختر صورة أصغر من 10 ميغابايت.');
        imageInput.value = '';
        return;
      }
      stopCamera();
      const objectUrl = URL.createObjectURL(file);
      if (imagePreview) { imagePreview.src = objectUrl; imagePreview.hidden = false; }
      showMessage('جارٍ استخراج رمز QR من الصورة…');
      try {
        const img = await loadImage(objectUrl);
        const value = await decodeCanvas(imageCanvas(img, 2400));
        if (!value) throw new Error('لم أجد QR واضحًا داخل الصورة. جرّب قص الصورة حول الرمز أو رفع لقطة شاشة أوضح.');
        openDecodedValue(value);
      } catch (error) {
        showMessage(error.message || 'تعذّرت قراءة صورة QR.');
      } finally {
        URL.revokeObjectURL(objectUrl);
        imageInput.value = '';
      }
    });
  }

  async function scanFrame() {
    if (!active || scanning) return;
    scanning = true;
    try {
      if (video.readyState >= 2) {
        const value = await decodeCanvas(imageCanvas(video, 960));
        if (value && openDecodedValue(value)) return;
      }
    } catch (error) { showMessage(error.message || 'تعذّرت قراءة الكاميرا.'); }
    finally {
      scanning = false;
      if (active) window.setTimeout(scanFrame, 250);
    }
  }

  trigger.addEventListener('click', async () => {
    if (active) { stopCamera(); showMessage('تم إيقاف الكاميرا.'); return; }
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      showMessage('الكاميرا تحتاج HTTPS أو localhost. يمكنك رفع صورة QR بدلًا منها.');
      return;
    }
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
      video.srcObject = stream;
      video.hidden = false;
      await video.play();
      active = true;
      trigger.textContent = 'إيقاف الكاميرا';
      showMessage('وجّه الكاميرا إلى رمز QR الخاص بالمشارك.');
      scanFrame();
    } catch (error) {
      stopCamera();
      showMessage('تعذّر تشغيل الكاميرا: ' + error.message + '، ويمكنك رفع الصورة بدلًا منها.');
    }
  });

  window.addEventListener('beforeunload', stopCamera);
})();
