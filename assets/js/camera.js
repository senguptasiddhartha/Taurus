// ============================================================
// Taurus – assets/js/camera.js
// Camera capture, upload, image compression, preview
// ============================================================

const Camera = (() => {
    let stream = null;

    // ---- Start camera ----
    async function start(videoEl) {
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } },
                audio: false,
            });
            videoEl.srcObject = stream;
            videoEl.play();
            return true;
        } catch (err) {
            console.error('Camera error:', err);
            throw new Error('Camera access denied. Please allow camera permission.');
        }
    }

    // ---- Stop camera ----
    function stop() {
        if (stream) {
            stream.getTracks().forEach(t => t.stop());
            stream = null;
        }
    }

    // ---- Snap photo from video to canvas ----
    function snap(videoEl, canvasEl, quality = 0.80) {
        const ctx = canvasEl.getContext('2d');
        canvasEl.width = videoEl.videoWidth || 640;
        canvasEl.height = videoEl.videoHeight || 480;
        ctx.drawImage(videoEl, 0, 0, canvasEl.width, canvasEl.height);
        return canvasEl.toDataURL('image/jpeg', quality);
    }

    // ---- Compress image file to base64 ----
    function compressFile(file, maxW = 1024, quality = 0.82) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = e => {
                const img = new Image();
                img.onload = () => {
                    const ratio = Math.min(maxW / img.width, maxW / img.height, 1);
                    const canvas = document.createElement('canvas');
                    canvas.width = Math.round(img.width * ratio);
                    canvas.height = Math.round(img.height * ratio);
                    canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
                    resolve(canvas.toDataURL('image/jpeg', quality));
                };
                img.onerror = reject;
                img.src = e.target.result;
            };
            reader.onerror = reject;
            reader.readAsDataURL(file);
        });
    }

    // ---- Preview base64 in an <img> ----
    function preview(base64, imgEl) {
        imgEl.src = base64;
        imgEl.style.display = 'block';
    }

    // ---- File size info ----
    function sizeKB(base64) {
        return Math.round((base64.length * 3 / 4) / 1024);
    }

    return { start, stop, snap, compressFile, preview, sizeKB };
})();
