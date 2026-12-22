/**
 * Lets staff photograph a receipt from the transaction form.
 *
 * Touch devices open their own camera app; computers get a live webcam preview.
 * Photos are resized here so they stay well under the server's upload limit.
 */
(() => {
    const box = document.querySelector('[data-receipt-camera]');

    if (!box) {
        return;
    }

    const MAX_EDGE = 2000;
    const JPEG_QUALITY = 0.85;

    const find = (name) => box.querySelector(`[data-${name}]`);
    const dialog = box.closest('dialog');
    const saveButton = box.closest('form').querySelector('[data-save]');
    const receiptInput = find('receipt');
    const nativeInput = find('native-camera');
    const openButton = find('open-camera');
    const live = find('live');
    const video = live.querySelector('video');
    const captureButton = find('capture');
    const preview = find('preview');
    const previewImage = preview.querySelector('img');
    const message = find('message');

    let stream = null;
    let request = 0;

    const showMessage = (text) => {
        message.textContent = text;
        message.hidden = text === '';
    };

    const stopCamera = () => {
        request++;
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        video.srcObject = null;
        live.hidden = true;
        openButton.disabled = false;
        saveButton.disabled = false;
    };

    const showPreview = () => {
        const file = receiptInput.files[0];

        if (previewImage.src) {
            URL.revokeObjectURL(previewImage.src);
            previewImage.removeAttribute('src');
        }

        const isImage = Boolean(file?.type.startsWith('image/'));
        preview.hidden = !isImage;
        openButton.textContent = isImage ? 'Retake photo' : 'Take photo';

        if (isImage) {
            previewImage.src = URL.createObjectURL(file);
        }
    };

    const attach = (file) => {
        const transfer = new DataTransfer();
        transfer.items.add(file);
        receiptInput.files = transfer.files;
        showPreview();
    };

    const toReceiptFile = (source, width, height) => new Promise((resolve, reject) => {
        const scale = Math.min(1, MAX_EDGE / Math.max(width, height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(width * scale);
        canvas.height = Math.round(height * scale);
        canvas.getContext('2d').drawImage(source, 0, 0, canvas.width, canvas.height);
        canvas.toBlob((blob) => {
            if (!blob) {
                reject(new Error('Photo could not be encoded.'));

                return;
            }

            resolve(new File([blob], `receipt-${Date.now()}.jpg`, { type: 'image/jpeg' }));
        }, 'image/jpeg', JPEG_QUALITY);
    });

    const openWebcam = async () => {
        const current = ++request;
        openButton.disabled = true;

        try {
            const opened = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
            });

            // The form was closed while the browser was asking for permission.
            if (current !== request) {
                opened.getTracks().forEach((track) => track.stop());

                return;
            }

            stream = opened;
            video.srcObject = stream;
            live.hidden = false;
            preview.hidden = true;
            saveButton.disabled = true;
            await video.play();
        } catch (error) {
            if (current !== request) {
                return;
            }

            stopCamera();
            showPreview();
            showMessage({
                NotAllowedError: 'Camera access is blocked. Allow it in your browser settings, or choose a file instead.',
                NotFoundError: 'No camera was found on this device. Choose a file instead.',
            }[error.name] ?? 'The camera could not be opened. Close other apps using it, or choose a file instead.');
        }
    };

    openButton.addEventListener('click', () => {
        showMessage('');

        if (window.matchMedia('(pointer: coarse)').matches || !navigator.mediaDevices?.getUserMedia) {
            nativeInput.click();

            return;
        }

        openWebcam();
    });

    captureButton.addEventListener('click', async () => {
        if (!video.videoWidth) {
            return;
        }

        try {
            attach(await toReceiptFile(video, video.videoWidth, video.videoHeight));
        } catch {
            showMessage('The photo could not be saved. Please try again.');
        }

        stopCamera();
    });

    find('cancel-camera').addEventListener('click', () => {
        stopCamera();
        showPreview();
    });

    nativeInput.addEventListener('change', async () => {
        const photo = nativeInput.files[0];

        if (!photo) {
            return;
        }

        const image = new Image();
        image.src = URL.createObjectURL(photo);
        saveButton.disabled = true;

        try {
            await image.decode();
            attach(await toReceiptFile(image, image.naturalWidth, image.naturalHeight));
        } catch {
            attach(photo);
        } finally {
            URL.revokeObjectURL(image.src);
            nativeInput.value = '';
            saveButton.disabled = false;
        }
    });

    receiptInput.addEventListener('change', () => {
        stopCamera();
        showMessage('');
        showPreview();
    });

    find('remove').addEventListener('click', () => {
        receiptInput.value = '';
        showPreview();
    });

    dialog.addEventListener('close', () => {
        stopCamera();
        showPreview();
    });
    window.addEventListener('pagehide', stopCamera);

    openButton.hidden = false;
})();
