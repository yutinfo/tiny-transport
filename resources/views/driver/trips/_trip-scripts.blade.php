@push('page_scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const $ = window.jQuery;
    const qrModal = $('#driver-qr-modal');
    const qrVideo = document.getElementById('driver-qr-video');
    const qrStatus = document.getElementById('driver-qr-status');
    const qrInput = document.getElementById('driver-qr-code');
    const qrError = document.getElementById('driver-qr-error');
    const cards = Array.from(document.querySelectorAll('[data-parcel-code]'));
    let cameraSession = 0;
    let scanTimer;
    let highlightedCard;
    let highlightTimer;

    function stopCamera() {
        cameraSession++;
        clearTimeout(scanTimer);
        qrVideo.srcObject?.getTracks().forEach(track => track.stop());
        qrVideo.srcObject = null;
        qrVideo.hidden = true;
    }

    function revealCard(card) {
        const completedList = card.closest('#completed-parcels-list');
        function highlight() {
            clearTimeout(highlightTimer);
            highlightedCard?.classList.remove('border-primary', 'shadow');
            highlightedCard = card;
            card.classList.add('border-primary', 'shadow');
            card.focus({ preventScroll: true });
            const motion = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
            card.scrollIntoView({ behavior: motion, block: 'center' });
            highlightTimer = setTimeout(() => card.classList.remove('border-primary', 'shadow'), 2000);
        }

        if (completedList && !completedList.classList.contains('show')) {
            $(completedList).one('shown.bs.collapse', highlight).collapse('show');
        } else {
            highlight();
        }
    }

    function findParcel(rawValue) {
        let code = rawValue.trim();
        try {
            code = new URL(code).searchParams.get('q')?.trim() || code;
        } catch {
            // Parcel labels contain a raw code.
        }

        const card = cards.find(item => item.dataset.parcelCode === code);
        if (!card || !code) {
            qrError.textContent = 'พัสดุนี้ไม่อยู่ในรอบนี้';
            qrError.hidden = false;
            return false;
        }

        qrModal.one('hidden.bs.modal', () => requestAnimationFrame(() => revealCard(card)));
        // Bootstrap ignores hide() while the modal is still animating open
        // (a fast scan or typed code), so wait for it to finish first.
        if (qrModal.data('bs.modal')?._isTransitioning) {
            qrModal.one('shown.bs.modal', () => qrModal.modal('hide'));
        } else {
            qrModal.modal('hide');
        }
        return true;
    }

    qrModal.on('show.bs.modal', function () {
        qrStatus.textContent = '';
        qrError.hidden = true;
        qrInput.value = '';
    });

    qrModal.on('shown.bs.modal', async function () {
        const session = ++cameraSession;
        const manualOnly = 'ใช้กล้องสแกนไม่ได้ กรุณากรอกรหัสพัสดุหรือลิงก์ติดตาม';
        if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
            qrStatus.textContent = manualOnly;
            qrInput.focus();
            return;
        }

        qrStatus.textContent = 'กำลังเปิดกล้อง…';
        try {
            const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            if (session !== cameraSession) {
                stream.getTracks().forEach(track => track.stop());
                return;
            }
            qrVideo.srcObject = stream;
            qrVideo.hidden = false;
            await qrVideo.play();
            if (session !== cameraSession) {
                return;
            }
            qrStatus.textContent = 'เล็งกล้องไปที่ QR บนใบปะหน้าพัสดุ';

            let lastCode;
            async function scan() {
                try {
                    const [barcode] = await detector.detect(qrVideo);
                    if (session !== cameraSession) {
                        return;
                    }
                    const code = barcode?.rawValue;
                    if (code && code !== lastCode && findParcel(code)) {
                        return;
                    }
                    lastCode = code;
                    scanTimer = setTimeout(scan, 150);
                } catch {
                    if (session === cameraSession) {
                        stopCamera();
                        qrStatus.textContent = manualOnly;
                    }
                }
            }
            scan();
        } catch {
            if (session === cameraSession) {
                stopCamera();
                qrStatus.textContent = manualOnly;
            }
        }
    });

    qrModal.on('hide.bs.modal', stopCamera);
    window.addEventListener('pagehide', stopCamera);
    document.getElementById('driver-qr-form').addEventListener('submit', function (event) {
        event.preventDefault();
        findParcel(qrInput.value);
    });

    const proofModal = $('#driver-proof-modal');
    if (!proofModal.length) {
        return;
    }

    const form = proofModal.find('form')[0];
    const canvas = document.getElementById('driver-proof-canvas');
    const context = canvas.getContext('2d');
    const signature = document.getElementById('driver-proof-signature');
    const photo = document.getElementById('driver-proof-photo');
    const proofError = document.getElementById('driver-proof-error');
    let pointerId = null;
    let hasInk = false;
    let drawingWidth;
    let drawingHeight;

    function clearSignature() {
        context?.clearRect(0, 0, drawingWidth, drawingHeight);
        hasInk = false;
        pointerId = null;
        signature.value = '';
    }

    proofModal.on('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        form.reset();
        form.action = button.dataset.proofUrl;
        document.getElementById('driver-proof-parcel').textContent = button.closest('[data-parcel-code]').dataset.parcelCode;
        document.getElementById('driver-proof-recipient').value = button.dataset.proofRecipient;
        document.getElementById('driver-proof-replace').hidden = button.dataset.hasProof !== '1';
        proofError.hidden = true;
    });

    proofModal.on('shown.bs.modal', function () {
        if (context) {
            drawingWidth = canvas.clientWidth;
            drawingHeight = canvas.clientHeight;
            const pixelRatio = window.devicePixelRatio || 1;
            canvas.width = Math.round(drawingWidth * pixelRatio);
            canvas.height = Math.round(drawingHeight * pixelRatio);
            context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
            context.strokeStyle = '#111827';
            context.fillStyle = '#111827';
            context.lineWidth = 2;
            context.lineCap = 'round';
            context.lineJoin = 'round';
        }
        clearSignature();
    });

    function canvasPoint(event) {
        const rect = canvas.getBoundingClientRect();
        return [
            (event.clientX - rect.left - canvas.clientLeft) * drawingWidth / canvas.clientWidth,
            (event.clientY - rect.top - canvas.clientTop) * drawingHeight / canvas.clientHeight,
        ];
    }

    canvas.addEventListener('pointerdown', function (event) {
        if (!context || event.button !== 0 || pointerId !== null) {
            return;
        }
        pointerId = event.pointerId;
        canvas.setPointerCapture(pointerId);
        const point = canvasPoint(event);
        context.beginPath();
        context.arc(...point, 1, 0, Math.PI * 2);
        context.fill();
        context.beginPath();
        context.moveTo(...point);
        hasInk = true;
        proofError.hidden = true;
    });

    canvas.addEventListener('pointermove', function (event) {
        if (pointerId === event.pointerId) {
            const point = canvasPoint(event);
            context.lineTo(...point);
            context.stroke();
            context.beginPath();
            context.moveTo(...point);
        }
    });

    canvas.addEventListener('lostpointercapture', function (event) {
        if (pointerId === event.pointerId) {
            pointerId = null;
        }
    });

    document.getElementById('driver-proof-clear').addEventListener('click', clearSignature);
    photo.addEventListener('change', () => { proofError.hidden = true; });

    form.addEventListener('submit', function (event) {
        signature.value = hasInk ? canvas.toDataURL('image/png') : '';
        if (!photo.files.length && !signature.value) {
            event.preventDefault();
            proofError.textContent = 'กรุณาแนบรูปถ่ายหรือเซ็นลายเซ็น';
            proofError.hidden = false;
        }
    });
});
</script>
@endpush
