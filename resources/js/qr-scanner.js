import jsQR from 'jsqr';

const MAX_PAYLOAD_LENGTH = 256;
const SAME_CODE_COOLDOWN_MS = 5000;
const POST_SCAN_PAUSE_MS = 1200;
const SCAN_INTERVAL_MS = 180;
const MAX_DECODE_DIMENSION = 1200;

/**
 * Initialize live camera + photo-fallback QR scanners for [data-qr-scanner] containers.
 */
export function initQrScanners() {
    document.querySelectorAll('[data-qr-scanner]').forEach((root) => {
        if (root.dataset.qrScannerBound === 'true') {
            return;
        }
        root.dataset.qrScannerBound = 'true';
        bindScanner(root);
    });
}

function bindScanner(root) {
    const video = root.querySelector('[data-qr-video]');
    const canvas = root.querySelector('[data-qr-canvas]');
    const idlePlaceholder = root.querySelector('[data-qr-idle]');
    const viewfinder = root.querySelector('[data-qr-viewfinder]');
    const flashOverlay = root.querySelector('[data-qr-flash]');
    const statusText = root.querySelector('[data-qr-status]');
    const errorBox = root.querySelector('[data-qr-error]');
    const startBtn = root.querySelector('[data-qr-start]');
    const stopBtn = root.querySelector('[data-qr-stop]');
    const switchBtn = root.querySelector('[data-qr-switch]');
    const photoInput = root.querySelector('[data-qr-photo-input]');

    if (!video || !canvas) {
        return;
    }

    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    let stream = null;
    let scanTimer = null;
    let isRunning = false;
    let isStarting = false;
    let isProcessing = false;
    let preferredFacing = 'environment';
    let lastDecodedValue = '';
    let lastDecodedAt = 0;
    let nativeDetector = null;

    if ('BarcodeDetector' in window && typeof window.BarcodeDetector === 'function') {
        try {
            nativeDetector = new window.BarcodeDetector({ formats: ['qr_code'] });
        } catch {
            nativeDetector = null;
        }
    }

    const setStatus = (msg) => {
        if (statusText) {
            statusText.textContent = msg;
        }
    };

    const setError = (msg) => {
        if (!errorBox) return;
        errorBox.textContent = msg || '';
        errorBox.classList.toggle('hidden', !msg);
    };

    const syncControls = () => {
        idlePlaceholder?.classList.toggle('hidden', isRunning);
        video.classList.toggle('hidden', !isRunning);
        viewfinder?.classList.toggle('hidden', !isRunning);
        startBtn?.classList.toggle('hidden', isRunning);
        stopBtn?.classList.toggle('hidden', !isRunning);
    };

    const triggerScanFlash = () => {
        if (!flashOverlay) return;
        flashOverlay.classList.remove('opacity-0');
        flashOverlay.classList.add('opacity-100');
        window.setTimeout(() => {
            flashOverlay.classList.remove('opacity-100');
            flashOverlay.classList.add('opacity-0');
        }, 280);
    };

    const findLivewireComponent = () => {
        const lwEl = root.closest('[wire\\:id]');
        if (!lwEl || !window.Livewire || typeof window.Livewire.find !== 'function') {
            return null;
        }
        return window.Livewire.find(lwEl.getAttribute('wire:id'));
    };

    const deliverPayload = async (rawValue, { force = false } = {}) => {
        const clean = String(rawValue || '').trim().slice(0, MAX_PAYLOAD_LENGTH);
        if (!clean) {
            return;
        }

        const now = Date.now();
        if (!force && clean === lastDecodedValue && now - lastDecodedAt < SAME_CODE_COOLDOWN_MS) {
            return;
        }

        lastDecodedValue = clean;
        lastDecodedAt = now;
        isProcessing = true;
        triggerScanFlash();
        setError('');
        setStatus('QR detected — verifying reservation…');

        try {
            const component = findLivewireComponent();
            if (component) {
                await component.call('scanQrPayload', clean);
            } else {
                const manualInput = document.getElementById('checkin-code-input');
                if (manualInput) {
                    manualInput.value = clean;
                    manualInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
            setStatus(isRunning ? 'Ready to scan next QR pass…' : 'QR code read — review booking details.');
        } catch {
            setError('Could not submit scanned QR code. Please try again or enter the code manually.');
        } finally {
            window.setTimeout(() => {
                isProcessing = false;
            }, POST_SCAN_PAUSE_MS);
        }
    };

    const decodeCurrentFrame = async () => {
        if (!isRunning || isProcessing || video.readyState < 2 || video.videoWidth === 0 || video.videoHeight === 0) {
            return;
        }

        // Prefer native hardware-accelerated BarcodeDetector when available (Android/Desktop Chrome/Edge)
        if (nativeDetector) {
            try {
                const barcodes = await nativeDetector.detect(video);
                if (Array.isArray(barcodes) && barcodes.length > 0 && barcodes[0]?.rawValue) {
                    await deliverPayload(barcodes[0].rawValue);
                    return;
                }
            } catch {
                // Fall back to jsQR if native detector fails on this frame/platform
                nativeDetector = null;
            }
        }

        if (!ctx) {
            return;
        }

        const scale = Math.min(1, MAX_DECODE_DIMENSION / Math.max(video.videoWidth, video.videoHeight));
        const width = Math.max(1, Math.round(video.videoWidth * scale));
        const height = Math.max(1, Math.round(video.videoHeight * scale));

        if (canvas.width !== width || canvas.height !== height) {
            canvas.width = width;
            canvas.height = height;
        }

        ctx.drawImage(video, 0, 0, width, height);
        const imageData = ctx.getImageData(0, 0, width, height);
        const result = jsQR(imageData.data, width, height, { inversionAttempts: 'attemptBoth' });

        if (result && result.data) {
            await deliverPayload(result.data);
        }
    };

    const scheduleScanLoop = () => {
        if (scanTimer) {
            window.clearTimeout(scanTimer);
            scanTimer = null;
        }

        const tick = async () => {
            if (!isRunning) return;
            await decodeCurrentFrame();
            if (isRunning) {
                scanTimer = window.setTimeout(tick, SCAN_INTERVAL_MS);
            }
        };

        scanTimer = window.setTimeout(tick, SCAN_INTERVAL_MS);
    };

    const stopCamera = (statusMsg = 'Camera paused. Tap Start Camera to scan passes.') => {
        isRunning = false;
        isProcessing = false;

        if (scanTimer) {
            window.clearTimeout(scanTimer);
            scanTimer = null;
        }

        if (stream) {
            stream.getTracks().forEach((track) => {
                try {
                    track.stop();
                } catch {
                    // ignore already-stopped tracks
                }
            });
            stream = null;
        }

        if (video.srcObject) {
            video.srcObject = null;
        }

        syncControls();
        setStatus(statusMsg);
    };

    const checkMultiCamera = async () => {
        if (!switchBtn || !navigator.mediaDevices?.enumerateDevices) return;
        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            const videoInputs = devices.filter((d) => d.kind === 'videoinput');
            switchBtn.classList.toggle('hidden', videoInputs.length < 2);
        } catch {
            switchBtn.classList.add('hidden');
        }
    };

    const startCamera = async () => {
        if (isStarting) return;
        isStarting = true;
        setError('');

        if (!window.isSecureContext) {
            isStarting = false;
            setError('Live camera requires HTTPS (or localhost). Use "Scan Photo" below or enter the booking code manually.');
            return;
        }

        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            isStarting = false;
            setError('This browser does not support live camera access. Use "Scan Photo" below or enter the code manually.');
            return;
        }

        stopCamera('Starting camera…');
        setStatus('Requesting camera permission…');

        try {
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: {
                        facingMode: { ideal: preferredFacing },
                        width: { ideal: 1280 },
                        height: { ideal: 720 },
                    },
                });
            } catch (constraintErr) {
                if (constraintErr?.name === 'OverconstrainedError' || constraintErr?.name === 'NotFoundError') {
                    stream = await navigator.mediaDevices.getUserMedia({ audio: false, video: true });
                } else {
                    throw constraintErr;
                }
            }

            video.srcObject = stream;
            video.setAttribute('playsinline', 'true');
            video.muted = true;
            await video.play();

            isRunning = true;
            lastDecodedValue = '';
            lastDecodedAt = 0;
            syncControls();
            setStatus('Point camera at the customer’s QR pass…');
            await checkMultiCamera();
            scheduleScanLoop();
        } catch (err) {
            stopCamera('Camera unavailable.');
            const name = err?.name || '';
            if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                setError('Camera permission was denied. Allow camera access in your browser settings, or use "Scan Photo" / Manual Code.');
            } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                setError('No camera detected on this device. Use "Scan Photo" or enter the booking code manually.');
            } else if (name === 'NotReadableError' || name === 'TrackStartError') {
                setError('Camera is currently in use by another app. Close the other app and try again.');
            } else {
                setError('Unable to start camera. Use "Scan Photo" or enter the booking code manually.');
            }
        } finally {
            isStarting = false;
        }
    };

    const decodePhotoFile = async (file) => {
        if (!file || !ctx) return;

        if (!file.type.startsWith('image/')) {
            setError('Select a valid image file (PNG, JPG, or WebP screenshot of a QR pass).');
            return;
        }

        if (file.size > 15 * 1024 * 1024) {
            setError('Image is too large (max 15 MB). Upload a screenshot of the QR pass instead.');
            return;
        }

        setError('');
        setStatus('Reading QR code from photo…');

        const objectUrl = URL.createObjectURL(file);
        try {
            const img = await new Promise((resolve, reject) => {
                const el = new Image();
                el.onload = () => resolve(el);
                el.onerror = () => reject(new Error('Could not load image'));
                el.src = objectUrl;
            });

            const scale = Math.min(1, MAX_DECODE_DIMENSION / Math.max(img.naturalWidth || 1, img.naturalHeight || 1));
            const width = Math.max(1, Math.round((img.naturalWidth || 1) * scale));
            const height = Math.max(1, Math.round((img.naturalHeight || 1) * scale));

            canvas.width = width;
            canvas.height = height;
            ctx.drawImage(img, 0, 0, width, height);

            const imageData = ctx.getImageData(0, 0, width, height);
            const result = jsQR(imageData.data, width, height, { inversionAttempts: 'attemptBoth' });

            if (!result || !result.data) {
                setError('No readable QR code was found in that photo. Make sure the QR square is clear and uncropped.');
                setStatus(isRunning ? 'Point camera at the customer’s QR pass…' : 'Ready to scan.');
                return;
            }

            await deliverPayload(result.data, { force: true });
        } catch {
            setError('Could not read that image file. Try a clearer screenshot or type the booking code.');
            setStatus(isRunning ? 'Point camera at the customer’s QR pass…' : 'Ready to scan.');
        } finally {
            URL.revokeObjectURL(objectUrl);
            if (photoInput) {
                photoInput.value = '';
            }
        }
    };

    startBtn?.addEventListener('click', startCamera);
    stopBtn?.addEventListener('click', () => stopCamera('Camera stopped.'));
    switchBtn?.addEventListener('click', async () => {
        preferredFacing = preferredFacing === 'environment' ? 'user' : 'environment';
        if (isRunning) {
            await startCamera();
        }
    });
    photoInput?.addEventListener('change', (e) => {
        const file = e.target?.files?.[0];
        if (file) {
            decodePhotoFile(file);
        }
    });

    // Always release camera tracks when tab hides or page unloads
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && isRunning) {
            stopCamera('Camera paused while tab was in background.');
        }
    });
    window.addEventListener('pagehide', () => stopCamera());
    document.addEventListener('livewire:navigating', () => stopCamera());

    syncControls();
}
