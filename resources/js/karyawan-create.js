const forms = document.querySelectorAll("[data-employee-face-form]");

forms.forEach((form) => {
    const photoInput = form.querySelector("[data-face-photo]");
    const preview = form.querySelector("[data-face-photo-preview]");
    const status = form.querySelector("[data-face-photo-status]");
    const descriptorInputs = form.querySelector("[data-face-descriptor-inputs]");
    let modelsLoaded = false;
    let faceapi = null;
    let previewUrl = null;
    let selectionId = 0;

    const clearDescriptor = () => {
        descriptorInputs.replaceChildren();
    };

    const loadModels = async () => {
        if (modelsLoaded) {
            return;
        }

        faceapi = await import("@vladmandic/face-api");
        const modelUrl = `${form.dataset.modelUrl.replace(/\/$/, "")}/`;
        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl),
            faceapi.nets.faceLandmark68Net.loadFromUri(modelUrl),
            faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl),
        ]);
        modelsLoaded = true;
    };

    photoInput.addEventListener("change", async () => {
        const currentSelection = ++selectionId;
        clearDescriptor();

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        const [file] = photoInput.files;
        if (!file) {
            const existingPhotoUrl = preview.dataset.existingPhotoUrl;
            preview.hidden = !existingPhotoUrl;
            if (existingPhotoUrl) {
                preview.src = existingPhotoUrl;
            }
            status.textContent = existingPhotoUrl
                ? "Foto saat ini tetap digunakan untuk verifikasi presensi."
                : "Pilih foto wajah untuk menyiapkan verifikasi presensi.";
            return;
        }

        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.hidden = false;
        status.textContent = "Memeriksa foto dan menyiapkan descriptor wajah...";

        try {
            await loadModels();
            await preview.decode();
            const faces = await faceapi
                .detectAllFaces(
                    preview,
                    new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 }),
                )
                .withFaceLandmarks()
                .withFaceDescriptors();

            if (currentSelection !== selectionId) {
                return;
            }
            if (faces.length !== 1) {
                status.textContent = faces.length > 1
                    ? "Foto harus menampilkan tepat satu wajah."
                    : "Wajah tidak terdeteksi. Pilih foto wajah yang jelas dan menghadap kamera.";
                return;
            }

            faces[0].descriptor.forEach((value) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = "vektor_wajah[]";
                input.value = String(value);
                descriptorInputs.append(input);
            });
            status.textContent = "Foto siap digunakan untuk verifikasi wajah saat presensi.";
        } catch (error) {
            if (currentSelection === selectionId) {
                status.textContent = "Foto tidak dapat diproses. Periksa file dan koneksi model, lalu coba lagi.";
                console.error("Unable to prepare employee face photo:", error);
            }
        }
    });

    form.addEventListener("submit", (event) => {
        const requiresDescriptor = photoInput.required || photoInput.files.length > 0;
        if (
            requiresDescriptor
            && descriptorInputs.querySelectorAll('input[name="vektor_wajah[]"]').length !== 128
        ) {
            event.preventDefault();
            status.textContent = "Tunggu sampai foto wajah berhasil diperiksa sebelum menyimpan.";
            photoInput.focus();
        }
    });

    window.addEventListener("beforeunload", () => {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }
    }, { once: true });
});
