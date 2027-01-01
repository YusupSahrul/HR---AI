const modal = document.querySelector("[data-promotion-history-modal]");

if (modal) {
    const employeeName = modal.querySelector("[data-history-employee]");
    const state = modal.querySelector("[data-history-state]");
    const rows = modal.querySelector("[data-history-rows]");
    const table = modal.querySelector(".promotion-history-table-wrapper");
    let activeRequest = 0;

    const formatDate = (date) => {
        if (!date) {
            return "-";
        }

        const [year, month, day] = date.split("-").map(Number);
        return new Date(year, month - 1, day).toLocaleDateString("id-ID", {
            day: "numeric",
            month: "long",
            year: "numeric",
        });
    };

    const appendTransition = (cell, previous, next) => {
        if (!next) {
            cell.textContent = "-";
            return;
        }

        if (previous && previous !== next) {
            const previousLabel = document.createElement("small");
            previousLabel.className = "promotion-history-previous";
            previousLabel.textContent = `Sebelumnya: ${previous}`;
            cell.append(previousLabel);
        }

        const nextLabel = document.createElement("strong");
        nextLabel.textContent = next;
        cell.append(nextLabel);
    };

    const appendHistoryRow = (item) => {
        const row = document.createElement("tr");
        const dateCell = document.createElement("td");
        const dateLabel = document.createElement("span");
        dateLabel.textContent = formatDate(item.tanggal_promosi);
        dateCell.append(dateLabel);

        if (item.jenis_promosi) {
            const typeLabel = document.createElement("small");
            typeLabel.className = "promotion-history-kind";
            typeLabel.textContent = item.jenis_promosi;
            dateCell.append(typeLabel);
        }

        const jobCell = document.createElement("td");
        appendTransition(jobCell, item.jabatan_lama, item.jabatan_baru);

        const gradeCell = document.createElement("td");
        appendTransition(gradeCell, item.golongan_lama, item.golongan_baru);

        row.append(dateCell, jobCell, gradeCell);
        rows.append(row);
    };

    document.querySelectorAll("[data-promotion-history]").forEach((button) => {
        button.addEventListener("click", async () => {
            const requestId = ++activeRequest;
            employeeName.textContent = button.dataset.employeeName;
            rows.replaceChildren();
            table.hidden = true;
            state.hidden = false;
            state.textContent = "Memuat histori promosi...";
            window.bootstrap.Modal.getOrCreateInstance(modal).show();

            try {
                const response = await fetch(button.dataset.historyUrl, {
                    headers: { Accept: "application/json" },
                });
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.message || "Histori promosi gagal dimuat.");
                }
                if (requestId !== activeRequest) {
                    return;
                }

                if (data.histori.length === 0) {
                    state.textContent = "Belum ada histori promosi yang tercatat.";
                    return;
                }

                data.histori.forEach(appendHistoryRow);
                state.hidden = true;
                table.hidden = false;
            } catch (error) {
                if (requestId === activeRequest) {
                    state.textContent = error.message || "Histori promosi gagal dimuat.";
                    console.error("Unable to load employee promotion history:", error);
                }
            }
        });
    });
}
