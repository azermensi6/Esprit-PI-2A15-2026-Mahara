(() => {
    'use strict';

    const consent = document.getElementById('camera-consent');
    const video = document.getElementById('security-video');
    const canvas = document.getElementById('security-canvas');
    const startButton = document.getElementById('camera-start');
    const captureButton = document.getElementById('camera-capture');
    const sendButton = document.getElementById('camera-send');
    const uploadArea = document.getElementById('camera-upload');
    const message = document.getElementById('camera-message');
    const eventId = document.getElementById('security-event-id');
    const csrfInput = document.querySelector('input[name="csrf_token"]');

    if (!consent || !video || !canvas || !startButton || !captureButton) {
        return;
    }

    let stream = null;
    let photoBlob = null;
    let cameraRequest = 0;

    const hasSecurityEvent = () => Number(eventId?.value || 0) > 0;

    function showMessage(text) {
        if (message) message.textContent = text;
    }

    function stopCamera() {
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
        }
        video.srcObject = null;
    }

    function resetCamera() {
        cameraRequest++;
        stopCamera();
        photoBlob = null;
        video.hidden = true;
        if (uploadArea) uploadArea.hidden = true;
        startButton.disabled = !consent.checked;
        captureButton.disabled = true;
        if (sendButton) sendButton.disabled = true;
    }

    consent.addEventListener('change', () => {
        if (!consent.checked) {
            resetCamera();
            showMessage('Consentement retiré. La caméra est arrêtée et la capture effacée.');
            return;
        }
        startButton.disabled = false;
        showMessage('Consentement donné. Cliquez sur « Démarrer la caméra » pour demander l’accès au navigateur.');
    });

    startButton.addEventListener('click', async () => {
        if (!consent.checked) {
            showMessage('Cochez d’abord le consentement explicite.');
            return;
        }
        if (!navigator.mediaDevices?.getUserMedia) {
            showMessage('Caméra indisponible dans ce navigateur ou contexte. Utilisez HTTPS ou localhost.');
            return;
        }

        const requestId = ++cameraRequest;
        startButton.disabled = true;
        showMessage('Demande d’accès à la caméra en cours…');
        try {
            const requestedStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user' },
                audio: false
            });
            if (!consent.checked || requestId !== cameraRequest) {
                requestedStream.getTracks().forEach(track => track.stop());
                showMessage('Consentement retiré. La caméra reste arrêtée.');
                return;
            }

            stream = requestedStream;
            video.srcObject = stream;
            video.hidden = false;
            await video.play();
            if (!consent.checked || requestId !== cameraRequest) {
                stopCamera();
                video.hidden = true;
                return;
            }
            captureButton.disabled = false;
            showMessage('Caméra active. Cliquez sur « Capturer une image » quand vous êtes prêt.');
        } catch (error) {
            stopCamera();
            startButton.disabled = !consent.checked;
            captureButton.disabled = true;
            showMessage('Caméra indisponible ou autorisation refusée. Aucun paiement n’est bloqué; vous pouvez continuer sans photo.');
        }
    });

    captureButton.addEventListener('click', () => {
        if (!consent.checked) {
            showMessage('Le consentement est requis avant toute capture.');
            return;
        }
        if (!stream || !video.videoWidth) {
            showMessage('Démarrez d’abord la caméra et attendez que l’aperçu soit prêt.');
            return;
        }

        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const context = canvas.getContext('2d');
        if (!context) {
            showMessage('La capture d’image est indisponible dans ce navigateur.');
            return;
        }
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        canvas.toBlob(blob => {
            if (!consent.checked) {
                photoBlob = null;
                return;
            }
            if (!blob) {
                showMessage('Impossible de créer l’image. Vous pouvez réessayer.');
                return;
            }
            photoBlob = blob;
            stopCamera();
            video.hidden = true;
            captureButton.disabled = true;
            startButton.disabled = false;
            if (uploadArea) uploadArea.hidden = false;
            if (sendButton) sendButton.disabled = !hasSecurityEvent();
            showMessage(hasSecurityEvent()
                ? 'Image capturée. Vous pouvez choisir de l’envoyer à l’administration.'
                : 'Aperçu capturé localement. L’envoi exige une alerte OTP réelle associée à cette candidature.');
        }, 'image/jpeg', 0.85);
    });

    if (sendButton) {
        sendButton.addEventListener('click', async () => {
            if (!consent.checked || !photoBlob) {
                showMessage('Donnez votre consentement et capturez une image avant l’envoi.');
                return;
            }
            if (!hasSecurityEvent()) {
                showMessage('Aucune alerte OTP réelle n’est associée. L’image reste locale et ne peut pas être envoyée.');
                return;
            }
            if (!csrfInput?.value) {
                showMessage('Jeton CSRF introuvable. Rechargez la page.');
                return;
            }

            const formData = new FormData();
            formData.append('event_id', eventId.value);
            formData.append('consent', '1');
            formData.append('csrf_token', csrfInput.value);
            formData.append('security_image', photoBlob, 'security-photo.jpg');

            sendButton.disabled = true;
            showMessage('Envoi sécurisé à l’administration en cours…');
            try {
                const response = await fetch('index.php?page=security-camera', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                });
                if (!response.ok) {
                    throw new Error(response.status === 404
                        ? 'Alerte de sécurité introuvable ou non autorisée.'
                        : 'Échec de l’envoi de l’image.');
                }
                photoBlob = null;
                if (uploadArea) uploadArea.hidden = true;
                showMessage('Image transmise à l’administration.');
            } catch (error) {
                showMessage(error.message || 'Erreur pendant l’envoi.');
                sendButton.disabled = false;
            }
        });
    }

    startButton.disabled = !consent.checked;
    captureButton.disabled = true;
    if (sendButton) sendButton.disabled = true;
    window.addEventListener('pagehide', stopCamera);
})();