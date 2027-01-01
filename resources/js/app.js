import "./bootstrap";

// Keep landing-page interactions progressive: navigation remains usable without JS.
document.addEventListener("DOMContentLoaded", () => {
    if (document.querySelector("[data-attendance-page]")) {
        import("./karyawan-presensi.js");
    }

    const header = document.querySelector("header");

    if (header) {
        const updateHeader = () => {
            header.classList.toggle("shadow-sm", window.scrollY > 12);
        };

        updateHeader();
        window.addEventListener("scroll", updateHeader, { passive: true });
    }

    document.querySelectorAll("[data-password-toggle]").forEach((toggle) => {
        toggle.addEventListener("click", () => {
            const input = document.querySelector(toggle.dataset.passwordToggle);
            const icon = toggle.querySelector("[data-password-icon]");
            if (!input) return;

            const isVisible = input.type === "password";
            input.type = isVisible ? "text" : "password";
            toggle.setAttribute(
                "aria-label",
                isVisible ? "Sembunyikan password" : "Tampilkan password",
            );

            if (icon) {
                icon.src = isVisible
                    ? "/assets/eye-slash-solid-full.svg"
                    : "/assets/eye-solid-full.svg";
            }
        });
    });

    const widget = document.querySelector("[data-ai-chat-widget]");
    if (widget) {
        const panel = widget.querySelector("[data-ai-chat-panel]");
        const openButton = widget.querySelector("[data-ai-chat-open]");
        const closeButton = widget.querySelector("[data-ai-chat-close]");
        const form = widget.querySelector("[data-ai-chat-form]");
        const input = widget.querySelector("[data-ai-chat-input]");
        const messages = widget.querySelector("[data-ai-chat-messages]");
        const sendButton = widget.querySelector("[data-ai-chat-send]");

        const setOpen = (isOpen) => {
            panel.hidden = !isOpen;
            panel.classList.toggle("active", isOpen);
            widget.classList.toggle("is-open", isOpen);
            openButton.setAttribute("aria-expanded", String(isOpen));
            openButton.setAttribute(
                "aria-label",
                isOpen ? "Asisten AI terbuka" : "Buka Asisten AI",
            );
            panel.setAttribute("aria-hidden", String(!isOpen));
            if (isOpen) {
                input.focus();
            }
        };

        // Fungsi untuk menambahkan pesan ke UI chat (Sudah dikembalikan)
        const addMessage = (message, type, isError = false) => {
            const item = document.createElement("div");
            item.className = `ai-chat-message ai-chat-message--${type}`;

            if (type === "bot") {
                const avatar = document.createElement("div");
                avatar.className = "ai-chat-avatar";
                avatar.textContent = "AI";
                item.appendChild(avatar);
            }

            const bubble = document.createElement("div");
            bubble.className = `ai-chat-bubble${isError ? " ai-chat-bubble--error" : ""}`;
            bubble.textContent = message;
            item.appendChild(bubble);
            messages.appendChild(item);
            messages.scrollTop = messages.scrollHeight;
        };

        setOpen(false);
        openButton.addEventListener("click", () =>
            setOpen(!widget.classList.contains("is-open")),
        );
        closeButton.addEventListener("click", () => setOpen(false));

        // Hanya ada SATU event listener submit yang menggunakan dataset form
        form.addEventListener("submit", async (event) => {
            event.preventDefault();
            const message = input.value.trim();
            if (!message) {
                return;
            }

            const csrfToken = form.dataset.csrf;
            const endpoint = form.dataset.endpoint;

            addMessage(message, "user");
            input.value = "";
            input.disabled = true;
            sendButton.disabled = true;
            addMessage("Sedang mengetik...", "bot");
            const loading = messages.lastElementChild;

            try {
                const response = await fetch(endpoint, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": csrfToken,
                    },
                    body: JSON.stringify({
                        message: message
                    }),
                });

                const data = await response.json();
                loading.remove();
                if (!response.ok || data.status !== "success") {
                    throw new Error(data.message || "Gagal memproses pesan");
                }

                addMessage(data.reply, "bot");
            } catch (error) {
                loading.remove();
                addMessage(
                    error.message || "Error koneksi ke server Laravel.",
                    "bot",
                    true,
                );
            } finally {
                input.disabled = false;
                sendButton.disabled = false;
                input.focus();
            }
        });
    }
});

function updateTimestamp() {
    const now = new Date();
    const options = {
        weekday: 'long',
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    };
    const el = document.getElementById('current-timestamp');
    if (el) {
        el.innerText = now.toLocaleDateString('id-ID', options);
    }
}
setInterval(updateTimestamp, 1000);
updateTimestamp();

/* ==========================================================================
   KATEGORI: DASHBOARD ADMIN PUSAT (FIGMA DESIGN 12:45 & 128:3)
   ========================================================================== */

// --- Kategori 1: Inisialisasi Chart Doughnut Jumlah Karyawan ---
function initEmployeeDoughnutChart() {
    const canvas = document.getElementById("employeeDoughnutChart");
    if (!canvas) return;

    const salesPercent = parseFloat(canvas.dataset.salesPercent || 0);
    const adminPercent = parseFloat(canvas.dataset.adminPercent || 0);
    const salesCount = parseInt(canvas.dataset.salesCount || 0, 10);
    const adminCount = parseInt(canvas.dataset.adminCount || 0, 10);
    const totalCount = parseInt(canvas.dataset.totalCount || 0, 10);

    // Fungsi perender chart dengan Chart.js
    const renderChart = () => {
        if (typeof Chart !== "undefined") {
            const ctx = canvas.getContext("2d");

            // Jika total 0, render ring placeholder abu-abu
            const chartData = totalCount === 0 ? [1] : [salesPercent, adminPercent];
            const chartColors = totalCount === 0 ? ["#D9E1DC"] : ["#1E4D2B", "#2E8B57"];
            const chartLabels = totalCount === 0 ? ["Belum Ada Data"] : ["Sales", "Admin"];

            new Chart(ctx, {
                type: "doughnut",
                data: {
                    labels: chartLabels,
                    datasets: [
                        {
                            data: chartData,
                            backgroundColor: chartColors,
                            hoverBackgroundColor: totalCount === 0 ? ["#C0C0C0"] : ["#16452B", "#2E8B57"],
                            borderWidth: 3,
                            borderColor: "#FFFFFF",
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutoutPercentage: 55, // Sesuai proporsi lubang tengah pada desain Figma
                    animation: {
                        animateRotate: true,
                        animateScale: false,
                        duration: 1000,
                    },
                    legend: {
                        display: false, // Legend sudah dikustomisasi rapi di sisi kiri card
                    },
                    tooltips: {
                        enabled: totalCount > 0,
                        backgroundColor: "rgba(30, 77, 43, 0.9)",
                        titleFontFamily: "'Inter', sans-serif",
                        bodyFontFamily: "'Inter', sans-serif",
                        cornerRadius: 6,
                        xPadding: 12,
                        yPadding: 8,
                        callbacks: {
                            label: function (tooltipItem, data) {
                                const idx = tooltipItem.index;
                                const label = data.labels[idx] || "";
                                const val = data.datasets[0].data[idx] || 0;
                                const count = idx === 0 ? salesCount : adminCount;
                                return ` ${label}: ${val}% (${count} orang)`;
                            },
                        },
                    },
                },
            });
        } else {
            // Tunggu jika Chart.js CDN masih dalam proses loading
            setTimeout(renderChart, 150);
        }
    };

    renderChart();
}

// --- Kategori 2: Inisialisasi Bar Chart Performa Order Per-Cabang (Figma Node 135:3) ---
function initOrderPerCabangChart() {
    const canvas = document.getElementById("orderPerCabangChart");
    if (!canvas) return;

    let labels = [];
    let dataValues = [];

    try {
        labels = JSON.parse(canvas.dataset.labels || "[]");
        dataValues = JSON.parse(canvas.dataset.values || "[]");
    } catch (e) {
        labels = [];
        dataValues = [];
    }

    const renderChart = () => {
        if (typeof Chart !== "undefined") {
            const ctx = canvas.getContext("2d");

            // Skala maksimum Y-Axis genap (kelipatan 2) seperti desain Figma (0, 2, 4, 6, 8, 10)
            const maxVal = Math.max(...dataValues, 5);
            const yMax = Math.ceil((maxVal + 2) / 2) * 2;

            new Chart(ctx, {
                type: "bar",
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: "Total Order",
                            data: dataValues,
                            backgroundColor: "#2E8B57",
                            hoverBackgroundColor: "#1E4D2B",
                            borderRadius: 4,
                            barPercentage: 0.6,
                            categoryPercentage: 0.7,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    legend: {
                        display: false,
                    },
                    tooltips: {
                        backgroundColor: "rgba(30, 77, 43, 0.9)",
                        titleFontFamily: "'Inter', sans-serif",
                        bodyFontFamily: "'Inter', sans-serif",
                        cornerRadius: 6,
                        xPadding: 12,
                        yPadding: 8,
                        callbacks: {
                            label: function (tooltipItem) {
                                return ` Total Order: ${tooltipItem.yLabel} transaksi`;
                            },
                        },
                    },
                    scales: {
                        xAxes: [
                            {
                                gridLines: {
                                    display: false,
                                    drawBorder: true,
                                    color: "#EDF1EE",
                                },
                                ticks: {
                                    fontFamily: "'Inter', sans-serif",
                                    fontSize: 9,
                                    fontColor: "#78857C",
                                    maxRotation: 0,
                                    autoSkip: true,
                                    callback: function (value) {
                                        return value.length > 10 ? `${value.substring(0, 9)}...` : value;
                                    },
                                },
                            },
                        ],
                        yAxes: [
                            {
                                gridLines: {
                                    display: true,
                                    color: "#EDF1EE",
                                    drawBorder: false,
                                    zeroLineColor: "#E0E0E0",
                                },
                                ticks: {
                                    fontFamily: "'Inter', sans-serif",
                                    fontSize: 9,
                                    fontColor: "#78857C",
                                    beginAtZero: true,
                                    stepSize: 2,
                                    suggestedMax: Math.max(yMax, 10),
                                    callback: function (value) {
                                        return value;
                                    },
                                },
                            },
                        ],
                    },
                },
            });
        } else {
            setTimeout(renderChart, 150);
        }
    };

    renderChart();
}

// --- Kategori 3: Inisialisasi Bar Chart Performa Kinerja Karyawan (Figma Node 23:229) ---
function initPerformaKaryawanChart() {
    const canvas = document.getElementById("performaKaryawanChart");
    if (!canvas) return;

    let labels = [];
    let dataValues = [];

    try {
        labels = JSON.parse(canvas.dataset.labels || "[]");
        dataValues = JSON.parse(canvas.dataset.values || "[]");
    } catch (e) {
        labels = [];
        dataValues = [];
    }

    const renderChart = () => {
        if (typeof Chart !== "undefined") {
            const ctx = canvas.getContext("2d");

            new Chart(ctx, {
                type: "bar",
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: "Skor Kinerja",
                            data: dataValues,
                            backgroundColor: "#2E8B57",
                            hoverBackgroundColor: "#1E4D2B",
                            borderRadius: 4,
                            barPercentage: 0.6,
                            categoryPercentage: 0.7,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    legend: {
                        display: false,
                    },
                    tooltips: {
                        backgroundColor: "rgba(30, 77, 43, 0.9)",
                        titleFontFamily: "'Inter', sans-serif",
                        bodyFontFamily: "'Inter', sans-serif",
                        cornerRadius: 6,
                        xPadding: 12,
                        yPadding: 8,
                        callbacks: {
                            label: function (tooltipItem) {
                                return ` Skor Kinerja: ${tooltipItem.yLabel} / 10`;
                            },
                        },
                    },
                    scales: {
                        xAxes: [
                            {
                                gridLines: {
                                    display: false,
                                    drawBorder: true,
                                    color: "#EDF1EE",
                                },
                                ticks: {
                                    fontFamily: "'Inter', sans-serif",
                                    fontSize: 9,
                                    fontColor: "#78857C",
                                    maxRotation: 0,
                                    autoSkip: true,
                                    callback: function (value) {
                                        return value.length > 10 ? `${value.substring(0, 9)}...` : value;
                                    },
                                },
                            },
                        ],
                        yAxes: [
                            {
                                gridLines: {
                                    display: true,
                                    color: "#EDF1EE",
                                    drawBorder: false,
                                    zeroLineColor: "#E0E0E0",
                                },
                                ticks: {
                                    fontFamily: "'Inter', sans-serif",
                                    fontSize: 9,
                                    fontColor: "#78857C",
                                    beginAtZero: true,
                                    stepSize: 2,
                                    suggestedMax: 10,
                                    callback: function (value) {
                                        return value;
                                    },
                                },
                            },
                        ],
                    },
                },
            });
        } else {
            setTimeout(renderChart, 150);
        }
    };

    renderChart();
}

// Inisialisasi seluruh chart dashboard saat DOM siap
function initDashboardCharts() {
    initEmployeeDoughnutChart();
    initOrderPerCabangChart();
    initPerformaKaryawanChart();
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initDashboardCharts);
} else {
    initDashboardCharts();
}
