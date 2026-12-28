/**
 * Reads the QR code of a member card, from the camera or from a photo.
 *
 * html5-qrcode reads the video at the size it is displayed (about 200 pixels), too small
 * for the code of a card. Here it only decodes: the picture is given to it in full size.
 */
window.CardScanner = (function () {
    const library = new URL('../vendor/html5-qrcode/html5-qrcode-2.3.8.min.js', document.currentScript.src).href;
    let loading = null, decoder = null;

    function load() {
        if (window.Html5Qrcode) return Promise.resolve();
        return loading ??= new Promise((done, fail) => {
            document.head.append(Object.assign(document.createElement('script'), { src: library, onload: done, onerror: () => { loading = null; fail(new Error('library')); } }));
        });
    }

    /** The code in this part of a video or an image, or null. */
    async function read(source, x, y, width, height, size) {
        const scale = Math.min(2, size / Math.max(width, height)), canvas = document.createElement('canvas');
        canvas.width = Math.round(width * scale); canvas.height = Math.round(height * scale);
        canvas.getContext('2d').drawImage(source, x, y, width, height, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', .95));
        if (!decoder) {
            const box = Object.assign(document.createElement('div'), { id: 'card-scanner-decoder', hidden: true });
            document.body.append(box);
            decoder = new Html5Qrcode(box.id, { verbose: false, formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE] });
        }
        try { return await decoder.scanFile(new File([blob], 'card.jpg', { type: 'image/jpeg' }), false); } catch (error) { return null; }
    }

    /**
     * Shows the camera in this element and calls onCode with each code read.
     * Rejects with the error of the browser (NotAllowedError, NotFoundError, NotReadableError...).
     */
    async function start(element, onCode, deviceId = '') {
        load().catch(() => {}); // meanwhile, the browser asks for the camera
        const open = (camera) => navigator.mediaDevices.getUserMedia({ video: { ...camera, width: { ideal: 1920 }, height: { ideal: 1080 } } });
        let stream = await open(deviceId ? { deviceId: { exact: deviceId } } : { facingMode: 'environment' });
        const close = () => stream.getTracks().forEach((track) => track.stop());

        // Laptops also have an infrared camera for the face: it cannot read a card
        const cameras = (await navigator.mediaDevices.enumerateDevices()).filter((device) => device.kind === 'videoinput');
        const infrared = /\bir\b|infrared|infrarouge/i, colour = cameras.find((camera) => !infrared.test(camera.label));
        if (!deviceId && colour && infrared.test(stream.getVideoTracks()[0].label)) {
            close();
            stream = await open({ deviceId: { exact: colour.deviceId } });
        }

        const frame = document.createElement('div'), video = document.createElement('video'), target = document.createElement('div');
        frame.style.cssText = 'position:relative;overflow:hidden;border-radius:10px;background:#000';
        video.style.cssText = 'display:block;width:100%;max-height:60vh;object-fit:contain';
        target.style.cssText = 'position:absolute;top:50%;left:50%;height:70%;aspect-ratio:1;transform:translate(-50%,-50%);border:3px solid #8ed60a;border-radius:14px;pointer-events:none';
        video.muted = true; video.playsInline = true; video.setAttribute('playsinline', '');
        video.srcObject = stream;
        frame.append(video, target); element.replaceChildren(frame);

        try { await load(); } catch (error) { close(); element.replaceChildren(); throw error; }
        let running = true;
        (async () => {
            try { await video.play(); } catch (error) { /* closed before the first picture */ }
            for (let turn = 0; running; turn++) {
                await new Promise((next) => setTimeout(next, 150));
                const width = video.videoWidth, height = video.videoHeight;
                if (!running || !width) continue;
                // The middle of the picture in turn with the whole of it
                const side = Math.min(width, height), whole = turn % 3 === 2;
                const code = whole ? await read(video, 0, 0, width, height, 1280) : await read(video, (width - side) / 2, (height - side) / 2, side, side, turn % 3 ? 640 : 1080);
                if (code && running) { onCode(code); await new Promise((next) => setTimeout(next, 1200)); }
            }
        })();

        return {
            cameras, deviceId: stream.getVideoTracks()[0].getSettings().deviceId || '',
            stop() { running = false; close(); element.replaceChildren(); },
        };
    }

    /** The code on a photo, or null. A small code is searched in the parts of the photo too. */
    async function photo(file) {
        await load();
        const image = await createImageBitmap(file), parts = [[0, 0, 1]];
        for (const y of [.25, 0, .5]) for (const x of [.25, 0, .5]) parts.push([x, y, .5]);
        for (const [x, y, part] of parts) for (const size of [1000, 600]) {
            const code = await read(image, image.width * x, image.height * y, image.width * part, image.height * part, size);
            if (code) return code;
        }
        return null;
    }

    /** Camera and "choose a photo" in one element, for the pages with their own window. */
    function mount(id, onCode, text) {
        const element = document.getElementById(id), box = document.createElement('div'), note = document.createElement('p');
        const label = document.createElement('label'), input = Object.assign(document.createElement('input'), { type: 'file', accept: 'image/*', className: 'visually-hidden' });
        let camera = null, closed = false;
        label.className = 'btn btn-outline-success mt-3'; label.append(text.photo, input);
        note.className = 'mt-2 mb-0 text-danger'; note.setAttribute('role', 'status');
        element.replaceChildren(box, label, note);
        element.style.textAlign = 'center';
        start(box, onCode).then((opened) => { if (closed) opened.stop(); else camera = opened; }).catch(() => { note.textContent = text.cameraError; });
        input.addEventListener('change', async () => {
            const file = input.files[0];
            input.value = '';
            if (!file) return;
            let code = null;
            note.textContent = '';
            try { code = await photo(file); } catch (error) { /* not an image */ }
            if (code) onCode(code); else note.textContent = text.photoError;
        });
        return { clear() { closed = true; if (camera) camera.stop(); element.replaceChildren(); return Promise.resolve(); } };
    }

    return { start, photo, mount };
})();
