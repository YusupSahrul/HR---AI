import * as faceapi from "@vladmandic/face-api";
import "../css/karyawan-presensi.css";

const page = document.querySelector("[data-attendance-page]");

if (page) {
    const video = page.querySelector("[data-camera-video]");
    const placeholder = page.querySelector("[data-camera-placeholder]");
    const startCameraButton = page.querySelector("[data-camera-start]");
    const cameraStatus = page.querySelector("[data-camera-status]");
    const faceMessage = page.querySelector("[data-face-message]");
    const faceState = page.querySelector("[data-face-state]");
    const faceIndicator = page.querySelector("[data-face-indicator]");
    const enrollmentButton = page.querySelector("[data-face-enroll]");
    const registrationState = page.querySelector("[data-face-registration-state]");
    const locationButton = page.querySelector("[data-location-check]");
    const locationBadge = page.querySelector("[data-location-badge]");
    const locationState = page.querySelector("[data-location-state]");
    const locationDistance = page.querySelector("[data-location-distance]");
    const locationMessage = page.querySelector("[data-location-message]");
    const actionButtons = [...page.querySelectorAll("[data-attendance-action]")];
    const state = {
        stream: null,
        modelsLoaded: false,
        detecting: false,
        faceDetected: false,
        descriptor: null,
        location: null,
        busy: false,
    };

    const setFaceStatus = (message, ready = false) => {
        const statusText = ready ? "Wajah terdeteksi dengan jelas" : message;
        if (faceMessage.textContent !== message) {
            faceMessage.textContent = message;
        }
        if (faceState.textContent !== statusText) {
            faceState.textContent = statusText;
        }
        faceIndicator.classList.toggle("is-ready", ready);
        state.faceDetected = ready;
        updateButtons();
    };

    const setCameraStatus = (message, active = false) => {
        cameraStatus.lastChild.textContent = ` ${message}`;
        cameraStatus.classList.toggle("is-active", active);
    };

    const showFeedback = (message, isError = false) => {
        let feedback = page.querySelector("[data-attendance-feedback]");
        if (!feedback) {
            feedback = document.createElement("div");
            feedback.dataset.attendanceFeedback = "";
            feedback.className = "attendance-alert";
            page.prepend(feedback);
        }

        feedback.textContent = message;
        feedback.classList.toggle("attendance-alert--success", !isError);
        feedback.classList.toggle("attendance-alert--error", isError);
        feedback.setAttribute("role", isError ? "alert" : "status");
    };

    const updateButtons = () => {
        if (enrollmentButton) {
            enrollmentButton.disabled = !state.faceDetected || state.busy;
        }

        actionButtons.forEach((button) => {
            button.disabled = button.dataset.allowed !== "true"
                || !state.faceDetected
                || state.busy;
        });
    };

    const loadModels = async () => {
        if (state.modelsLoaded) {
            return;
        }

        const modelUrl = `${page.dataset.modelUrl.replace(/\/$/, "")}/`;
        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl),
            faceapi.nets.faceLandmark68Net.loadFromUri(modelUrl),
            faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl),
        ]);
        state.modelsLoaded = true;
    };

    const findFaces = async () => faceapi
        .detectAllFaces(
            video,
            new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 }),
        )
        .withFaceLandmarks()
        .withFaceDescriptors();

    const detectContinuously = async () => {
        if (!state.stream || state.detecting) {
            return;
        }

        state.detecting = true;
        try {
            const faces = await findFaces();
            if (faces.length === 1) {
                state.descriptor = Array.from(faces[0].descriptor);
                setFaceStatus("Wajah terdeteksi dengan jelas", true);
            } else {
                state.descriptor = null;
                setFaceStatus(
                    faces.length > 1
                        ? "Pastikan hanya satu wajah terlihat di kamera."
                        : "Posisikan wajah di tengah bingkai dan pastikan pencahayaan cukup.",
                );
            }
        } catch (error) {
            state.descriptor = null;
            console.error("Face detection failed:", error);
            if (state.stream) {
                state.stream.getTracks().forEach((track) => track.stop());
            }
            state.stream = null;
            video.srcObject = null;
            placeholder.hidden = false;
            startCameraButton.innerHTML = '<i class="fa-solid fa-video"></i><span>Aktifkan Kamera</span>';
            setCameraStatus("Kamera belum aktif");
            setFaceStatus("Deteksi wajah gagal. Periksa kamera lalu coba lagi.");
            showFeedback("Deteksi wajah gagal. Periksa koneksi kamera dan model lokal.", true);
        } finally {
            state.detecting = false;
            if (state.stream) {
                window.setTimeout(detectContinuously, 500);
            }
        }
    };

    const currentDescriptor = async () => {
        const faces = await findFaces();
        if (faces.length !== 1) {
            throw new Error(
                faces.length > 1
                    ? "Hanya satu wajah yang boleh terlihat saat verifikasi."
                    : "Wajah belum terdeteksi. Posisikan wajah di tengah bingkai.",
            );
        }

        return Array.from(faces[0].descriptor);
    };

    const cameraErrorMessage = (error) => {
        if (!window.isSecureContext) {
            return "Browser memblokir kamera karena halaman dibuka lewat HTTP. Aktifkan HTTPS Laragon, atau jalankan `php artisan serve --host=127.0.0.1 --port=8000` lalu buka `http://127.0.0.1:8000/karyawan/presensi`.";
        }
        if (error.name === "NotAllowedError") {
            return "Izin kamera ditolak. Izinkan kamera untuk situs ini melalui pengaturan browser, lalu coba lagi.";
        }
        if (error.name === "NotFoundError") {
            return "Kamera tidak ditemukan. Sambungkan atau aktifkan kamera perangkat Anda.";
        }
        if (error.name === "NotReadableError") {
            return "Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.";
        }

        return error.message || "Kamera tidak dapat diaktifkan.";
    };

    const postJson = async (url, body) => {
        const response = await fetch(url, {
            method: "POST",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": page.dataset.csrf,
            },
            body: JSON.stringify(body),
        });
        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || "Permintaan tidak dapat diproses.");
        }

        return data;
    };

    const setBusy = (busy) => {
        state.busy = busy;
        startCameraButton.disabled = busy;
        if (locationButton) {
            locationButton.disabled = busy || page.dataset.locationReady !== "true";
        }
        updateButtons();
    };

    const stopCamera = () => {
        if (state.stream) {
            state.stream.getTracks().forEach((track) => track.stop());
        }

        state.stream = null;
        state.descriptor = null;
        video.srcObject = null;
        placeholder.hidden = false;
        startCameraButton.innerHTML = '<i class="fa-solid fa-video"></i><span>Aktifkan Kamera</span>';
        setCameraStatus("Kamera belum aktif");
        setFaceStatus("Kamera belum dimulai.");
    };

    const startCamera = async () => {
        if (!window.isSecureContext) {
            throw new Error("Kamera memerlukan HTTPS atau localhost.");
        }
        if (!navigator.mediaDevices?.getUserMedia) {
            throw new Error("Browser ini tidak menyediakan akses kamera. Coba gunakan Chrome, Edge, atau Firefox versi terbaru.");
        }

        await loadModels();
        const stream = await navigator.mediaDevices.getUserMedia({
            audio: false,
            video: { facingMode: "user", width: { ideal: 720 }, height: { ideal: 720 } },
        });
        state.stream = stream;
        video.srcObject = state.stream;
        try {
            await video.play();
        } catch (error) {
            stream.getTracks().forEach((track) => track.stop());
            state.stream = null;
            video.srcObject = null;
            throw error;
        }
        placeholder.hidden = true;
        startCameraButton.innerHTML = '<i class="fa-solid fa-video-slash"></i><span>Matikan Kamera</span>';
        setCameraStatus("Kamera aktif", true);
        setFaceStatus("Mencari wajah...");
        detectContinuously();
    };

    const distanceInMeters = (latitudeA, longitudeA, latitudeB, longitudeB) => {
        const earthRadius = 6371000;
        const latitudeDelta = (latitudeB - latitudeA) * Math.PI / 180;
        const longitudeDelta = (longitudeB - longitudeA) * Math.PI / 180;
        const a = Math.sin(latitudeDelta / 2) ** 2
            + Math.cos(latitudeA * Math.PI / 180)
            * Math.cos(latitudeB * Math.PI / 180)
            * Math.sin(longitudeDelta / 2) ** 2;

        return 2 * earthRadius * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a)));
    };

    const checkLocation = () => new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error("Browser tidak mendukung geolocation."));
            return;
        }

        navigator.geolocation.getCurrentPosition(resolve, reject, {
            enableHighAccuracy: true,
            maximumAge: 0,
            timeout: 15000,
        });
    });

    const locationErrorMessage = (error) => {
        if (error.code === 1) {
            return "Izin lokasi ditolak. Aktifkan izin lokasi pada browser untuk melanjutkan.";
        }
        if (error.code === 2) {
            return "Lokasi perangkat tidak tersedia. Periksa GPS atau jaringan Anda.";
        }
        if (error.code === 3) {
            return "Permintaan lokasi melewati batas waktu. Coba periksa kembali.";
        }

        return error.message || "Lokasi tidak dapat diperiksa.";
    };

    const readLocation = async () => {
        const position = await checkLocation();
        const latitude = position.coords.latitude;
        const longitude = position.coords.longitude;
        const accuracy = position.coords.accuracy;
        const officeLatitude = Number(page.dataset.officeLat);
        const officeLongitude = Number(page.dataset.officeLng);
        const radius = Number(page.dataset.officeRadius);

        if (
            page.dataset.locationReady !== "true"
            || !Number.isFinite(officeLatitude)
            || !Number.isFinite(officeLongitude)
            || !Number.isFinite(radius)
            || radius <= 0
        ) {
            throw new Error("Titik atau radius lokasi kantor belum tersedia.");
        }

        const distance = distanceInMeters(officeLatitude, officeLongitude, latitude, longitude);
        const accuracyTolerance = Math.min(accuracy, 100);
        const insideRadius = distance <= radius;
        const inside = distance <= radius + accuracyTolerance;
        state.location = { latitude, longitude, accuracy, distance, inside, insideRadius };
        locationBadge.classList.toggle("is-valid", inside);
        locationBadge.classList.toggle("is-outside", !inside);
        locationBadge.innerHTML = inside
            ? insideRadius
                ? '<i class="fa-solid fa-circle-check"></i> Dalam radius'
                : '<i class="fa-solid fa-circle-check"></i> Toleransi GPS'
            : '<i class="fa-solid fa-triangle-exclamation"></i> Di luar radius';
        locationState.textContent = inside
            ? insideRadius
                ? "Lokasi terverifikasi"
                : "Lokasi terverifikasi dengan toleransi GPS"
            : "Lokasi belum memenuhi syarat";
        locationDistance.textContent = `Jarak ${Math.round(distance)} m - akurasi GPS +/- ${Math.round(accuracy)} m`;
        locationMessage.textContent = inside
            ? insideRadius
                ? "Lokasi Anda berada di dalam area presensi kantor."
                : `Perkiraan lokasi masih dalam toleransi GPS hingga ${Math.round(accuracyTolerance)} m dari batas area kantor.`
            : "Perkiraan lokasi berada di luar radius presensi kantor. Coba periksa kembali saat berada lebih dekat ke kantor.";
        updateButtons();
    };

    const refreshLocation = async () => {
        locationMessage.textContent = "Sedang mengambil lokasi perangkat...";
        try {
            await readLocation();
        } catch (error) {
            state.location = null;
            locationBadge.classList.remove("is-valid", "is-outside");
            locationBadge.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> Belum diperiksa';
            locationState.textContent = "Lokasi belum terverifikasi";
            locationDistance.textContent = "Radius presensi belum dapat diperiksa";
            locationMessage.textContent = locationErrorMessage(error);
            updateButtons();
            throw new Error(locationMessage.textContent);
        }

        if (!state.location?.inside) {
            throw new Error(locationMessage.textContent);
        }
    };

    startCameraButton.addEventListener("click", async () => {
        if (state.stream) {
            stopCamera();
            return;
        }

        startCameraButton.disabled = true;
        setCameraStatus("Menyiapkan kamera");
        setFaceStatus("Memuat model verifikasi wajah...");
        try {
            await startCamera();
        } catch (error) {
            const message = cameraErrorMessage(error);
            setCameraStatus("Kamera belum aktif");
            setFaceStatus(message);
            showFeedback(message, true);
            console.error("Unable to start face verification:", error);
        } finally {
            startCameraButton.disabled = false;
        }
    });

    if (locationButton) {
        locationButton.addEventListener("click", async () => {
            locationButton.disabled = true;
            try {
                await refreshLocation();
            } catch (error) {
                locationMessage.textContent = error.message;
            } finally {
                locationButton.disabled = page.dataset.locationReady !== "true";
            }
        });
    }

    if (enrollmentButton) {
        enrollmentButton.addEventListener("click", async () => {
            setBusy(true);
            try {
                const descriptor = await currentDescriptor();
                const result = await postJson(page.dataset.enrollUrl, { descriptor });
                showFeedback(result.message);
                window.setTimeout(() => window.location.reload(), 700);
            } catch (error) {
                showFeedback(error.message || "Pendaftaran wajah gagal.", true);
            } finally {
                setBusy(false);
            }
        });
    }

    actionButtons.forEach((button) => {
        button.addEventListener("click", async () => {
            setBusy(true);
            try {
                await refreshLocation();
                const descriptor = await currentDescriptor();
                const result = await postJson(page.dataset.attendanceUrl, {
                    aksi: button.dataset.attendanceAction,
                    descriptor,
                    latitude: state.location.latitude,
                    longitude: state.location.longitude,
                    accuracy: state.location.accuracy,
                });
                showFeedback(result.message);
                window.setTimeout(() => window.location.reload(), 700);
            } catch (error) {
                showFeedback(error.message || "Presensi gagal dicatat.", true);
            } finally {
                setBusy(false);
            }
        });
    });

    window.addEventListener("beforeunload", stopCamera, { once: true });
    updateButtons();
}
