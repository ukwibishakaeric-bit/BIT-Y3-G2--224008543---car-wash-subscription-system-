document.addEventListener("DOMContentLoaded", () => {
    const searchInput = document.getElementById("vehicle-search");
    const tbody = document.getElementById("vehicles-tbody");
    let debounceTimer = null;

    if (searchInput && tbody) {
        searchInput.addEventListener("input", () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(async () => {
                const q = encodeURIComponent(searchInput.value.trim());
                try {
                    const res = await fetch(`index.php?route=api-vehicles&q=${q}`, {
                        headers: {
                            "Accept": "application/json",
                            "X-Requested-With": "XMLHttpRequest"
                        }
                    });
                    if (!res.ok) return;
                    const payload = await res.json();
                    renderVehicles(Array.isArray(payload.data) ? payload.data : []);
                } catch (err) {
                    console.error("Vehicle live search error:", err);
                }
            }, 250);
        });
    }

    // Light client-side validation for forms marked with .js-validate
    const forms = document.querySelectorAll("form.js-validate");
    forms.forEach((form) => {
        form.addEventListener("submit", (event) => {
            const requiredInputs = form.querySelectorAll("input[required], select[required]");
            for (const field of requiredInputs) {
                if (String(field.value ?? "").trim() === "") {
                    event.preventDefault();
                    field.focus();
                    alert("Please fill in all required fields before submitting.");
                    return;
                }
            }
        });
    });

    function escapeHtml(text) {
        const div = document.createElement("div");
        div.textContent = text ?? "";
        return div.innerHTML;
    }

    function safeImageSrc(path) {
        const clean = String(path ?? "").trim();
        if (!clean) {
            return defaultCarSvg();
        }
        if (clean.startsWith("data:image/svg+xml")) {
            return clean;
        }
        if (/^(https?:|javascript:|data:)/i.test(clean)) {
            return defaultCarSvg();
        }
        return clean;
    }

    function defaultCarSvg() {
        const svg =
            '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="180" viewBox="0 0 320 180">' +
            '<rect width="320" height="180" fill="#e2e8f0"/>' +
            '<rect x="55" y="88" width="210" height="44" rx="10" fill="#1b4965"/>' +
            '<polygon points="95,88 122,56 198,56 225,88" fill="#2a9d8f"/>' +
            '<circle cx="105" cy="134" r="16" fill="#102a43"/>' +
            '<circle cx="215" cy="134" r="16" fill="#102a43"/>' +
            '<text x="160" y="168" font-family="Arial,sans-serif" font-size="13" fill="#334e68" text-anchor="middle">CarWash Vehicle Photo</text>' +
            "</svg>";
        return "data:image/svg+xml;charset=UTF-8," + encodeURIComponent(svg);
    }

    function renderVehicles(items) {
        if (!tbody) return;

        if (!items.length) {
            tbody.innerHTML = `<tr><td colspan="5">No vehicles found.</td></tr>`;
            return;
        }

        tbody.innerHTML = items
            .map((v) => {
                const vehicleId = Number(v.vehicle_id || 0);
                const subCount = Number(v.sub_count || 0);
                const isLocked = Boolean(v.is_locked_this_month);
                const imgSrc = escapeHtml(safeImageSrc(v.image_path));
                const plate = escapeHtml(v.plate_no);
                const model = escapeHtml(v.model);
                const owner = escapeHtml(v.username);

                const statusBadge = isLocked
                    ? `<span class="badge badge-expired">Subscribed This Month</span>`
                    : `<a href="index.php?route=customer-dashboard&vehicle_id=${vehicleId}" class="btn btn-primary btn-small">Subscribe</a>`;

                const editLink = `<a href="index.php?route=admin-dashboard&edit_vehicle=${vehicleId}" class="btn btn-secondary btn-small">Edit</a>`;
                const deleteOrProtected =
                    subCount === 0
                        ? `<span class="muted">Manage in Admin</span>`
                        : `<span class="muted">Has Subscription (Protected)</span>`;

                return `
                    <tr>
                        <td><img src="${imgSrc}" alt="${model}" class="car-thumb-sm"></td>
                        <td><strong>${plate}</strong></td>
                        <td>${model}</td>
                        <td>${owner}</td>
                        <td>${statusBadge} ${editLink} ${deleteOrProtected}</td>
                    </tr>
                `;
            })
            .join("");
    }
});
document.addEventListener("DOMContentLoaded", () => {
    const minInput = document.getElementById("min-price-search");
    const maxInput = document.getElementById("max-price-search");
    const plansTbody = document.getElementById("plans-tbody");
    let debounceTimer = null;

    if (minInput && maxInput && plansTbody) {
        const triggerPriceSearch = () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(async () => {
                const minVal = encodeURIComponent(minInput.value.trim());
                const maxVal = encodeURIComponent(maxInput.value.trim());
                try {
                    const res = await fetch(`index.php?route=api-plans&min_price=${minVal}&max_price=${maxVal}`, {
                        headers: { "Accept": "application/json" }
                    });
                    if (!res.ok) return;
                    const payload = await res.json();
                    renderPlans(Array.isArray(payload.data) ? payload.data : []);
                } catch (err) {
                    console.error("Live price search error:", err);
                }
            }, 250);
        };

        minInput.addEventListener("input", triggerPriceSearch);
        maxInput.addEventListener("input", triggerPriceSearch);
    }

    function escapeHtml(text) {
        const div = document.createElement("div");
        div.textContent = text ?? "";
        return div.innerHTML;
    }

    function renderPlans(items) {
        if (!plansTbody) return;
        if (!items.length) {
            plansTbody.innerHTML = `<tr><td colspan="4">No plans match that price range.</td></tr>`;
            return;
        }
        plansTbody.innerHTML = items.map(p => {
            const planId = Number(p.plan_id || 0);
            const priceFormatted = Number(p.price || 0).toLocaleString();
            const washes = Number(p.washes_per_month || 0);
            return `
                <tr>
                    <td><strong>${escapeHtml(p.name)}</strong></td>
                    <td>${priceFormatted} RWF</td>
                    <td>${washes}</td>
                    <td>
                        <a href="index.php?route=customer-dashboard&subscribe_plan=${planId}#subscribe-form-box" class="btn btn-primary btn-small">
                            Subscribe
                        </a>
                    </td>
                </tr>
            `;
        }).join("");
    }
});