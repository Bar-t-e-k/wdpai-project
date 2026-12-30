(() => {
    const panel = document.getElementById('decibel-meter');
    const startButton = document.getElementById('start-mic');
    const stopButton = document.getElementById('stop-mic');
    const meter = document.getElementById('noise-meter');
    const valueOutput = document.getElementById('noise-value');
    const status = document.getElementById('noise-status');

    if (
        !(panel instanceof HTMLElement)
        || !(startButton instanceof HTMLButtonElement)
        || !(stopButton instanceof HTMLButtonElement)
        || !(meter instanceof HTMLMeterElement)
        || !(valueOutput instanceof HTMLOutputElement)
        || !(status instanceof HTMLElement)
    ) {
        return;
    }

    const messages = {
        unsupported: panel.dataset.unsupported,
        insecure: panel.dataset.insecure,
        denied: panel.dataset.denied,
        notFound: panel.dataset.notFound,
        notReadable: panel.dataset.notReadable,
        error: panel.dataset.error,
        running: panel.dataset.running,
        stopped: panel.dataset.stopped,
        cleanupError: panel.dataset.cleanupError,
    };

    let audioStream = null;
    let audioContext = null;
    let analyser = null;
    let animationFrameId = null;
    let lastRenderTime = 0;
    let hasStarted = false;

    function setIdleDisplay() {
        meter.value = -60;
        meter.textContent = '-60 dBFS';
        valueOutput.value = '— dBFS';
        meter.setAttribute('aria-valuetext', valueOutput.value);
    }

    function getErrorMessage(error) {
        const errorName = error instanceof DOMException ? error.name : '';

        if (errorName === 'NotAllowedError' || errorName === 'PermissionDeniedError') {
            return messages.denied;
        }

        if (errorName === 'NotFoundError' || errorName === 'DevicesNotFoundError') {
            return messages.notFound;
        }

        if (errorName === 'NotReadableError' || errorName === 'TrackStartError') {
            return messages.notReadable;
        }

        if (errorName === 'SecurityError') {
            return messages.insecure;
        }

        return messages.error;
    }

    async function releaseAudioResources() {
        if (animationFrameId !== null) {
            window.cancelAnimationFrame(animationFrameId);
            animationFrameId = null;
        }

        if (audioStream !== null) {
            audioStream.getTracks().forEach((track) => track.stop());
            audioStream = null;
        }

        analyser = null;

        const contextToClose = audioContext;
        audioContext = null;

        if (contextToClose !== null && contextToClose.state !== 'closed') {
            try {
                await contextToClose.close();
            } catch {
                return false;
            }
        }

        return true;
    }

    function updateReading(timestamp) {
        if (analyser === null) {
            return;
        }

        animationFrameId = window.requestAnimationFrame(updateReading);
        if (timestamp - lastRenderTime < 100) {
            return;
        }
        lastRenderTime = timestamp;

        const samples = new Float32Array(analyser.fftSize);
        analyser.getFloatTimeDomainData(samples);

        let sumOfSquares = 0;
        for (const sample of samples) {
            sumOfSquares += sample * sample;
        }

        const rms = Math.sqrt(sumOfSquares / samples.length);
        const rawDbfs = rms > 0 ? 20 * Math.log10(rms) : -60;
        const dbfs = Math.max(-60, Math.min(0, rawDbfs));
        const displayedValue = `${dbfs.toFixed(1)} dBFS`;

        meter.value = dbfs;
        meter.textContent = displayedValue;
        meter.setAttribute('aria-valuetext', displayedValue);
        valueOutput.value = displayedValue;
    }

    async function startMeasurement() {
        startButton.disabled = true;
        status.textContent = '';

        if (!window.isSecureContext) {
            status.textContent = messages.insecure;
            startButton.disabled = false;
            return;
        }

        if (
            !navigator.mediaDevices
            || typeof navigator.mediaDevices.getUserMedia !== 'function'
            || typeof window.AudioContext !== 'function'
        ) {
            status.textContent = messages.unsupported;
            startButton.disabled = false;
            return;
        }

        try {
            audioStream = await navigator.mediaDevices.getUserMedia({
                audio: {
                    echoCancellation: { ideal: false },
                    noiseSuppression: { ideal: false },
                    autoGainControl: { ideal: false },
                },
                video: false,
            });

            audioContext = new window.AudioContext();
            await audioContext.resume();

            analyser = audioContext.createAnalyser();
            analyser.fftSize = 2048;
            audioContext.createMediaStreamSource(audioStream).connect(analyser);

            audioStream.getAudioTracks().forEach((track) => {
                track.addEventListener('ended', () => {
                    void stopMeasurement();
                }, { once: true });
            });

            hasStarted = true;
            startButton.textContent = startButton.dataset.restartLabel;
            stopButton.hidden = false;
            status.textContent = messages.running;
            lastRenderTime = 0;
            animationFrameId = window.requestAnimationFrame(updateReading);
        } catch (error) {
            const cleanupSucceeded = await releaseAudioResources();
            status.textContent = cleanupSucceeded
                ? getErrorMessage(error)
                : `${getErrorMessage(error)} ${messages.cleanupError}`;
            startButton.disabled = false;
        }
    }

    async function stopMeasurement() {
        stopButton.hidden = true;
        startButton.disabled = true;

        const cleanupSucceeded = await releaseAudioResources();
        setIdleDisplay();
        status.textContent = cleanupSucceeded
            ? messages.stopped
            : messages.cleanupError;

        startButton.disabled = false;
        if (!hasStarted) {
            startButton.textContent = startButton.dataset.startLabel;
        }
    }

    startButton.addEventListener('click', () => {
        void startMeasurement();
    });

    stopButton.addEventListener('click', () => {
        void stopMeasurement();
    });

    window.addEventListener('pagehide', () => {
        void releaseAudioResources();
    }, { once: true });
})();
