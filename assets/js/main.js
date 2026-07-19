let customerMap;
let customerMarker;
let customerDestinationMarker;
let customerRouteLine;
let customerDriverPoint = null;
let customerSelectedPoint = null;
let customerGeocodeAttemptPackageId = null;
let customerLastTrackedPackageId = null;
/** 'hub' | 'live' — from last package_lookup `location_source` when location present */
let customerTrackDriverLocationSource = null;
/** When OSRM/fallback has already filled #customerRouteInfo for this driver→delivery pair, skip re-fetch (avoids wiping km/time with "Calculating…"). */
let customerRouteLastSuccessFingerprint = null;
/** Latest OSRM request id — ignore stale responses if a newer route request started. */
let customerOsrmFetchGeneration = 0;
let driverModeInterval = null;
let driverModeEnabled = false;
let adminMap;
let driverMap;
let driverMarker;
let driverAccuracyCircle = null;
let driverGeoWatchId = null;
/** Default driver hub — Batticaloa (shared live position for all assigned deliveries). */
const DRIVER_HUB_BATTICALOA_LAT = 7.7102;
const DRIVER_HUB_BATTICALOA_LNG = 81.6924;
let driverGoogleStyleIcon = null;
let driverLastAccuracyWarningAt = 0;

/** Inline SVG as data URL so pins always show (no CDN / mixed-content failures). */
function leafletSvgIconDataUrl(svgBody, width, height) {
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}">${svgBody}</svg>`;
    return `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(svg)}`;
}

function getDriverGoogleStyleIcon() {
    if (!driverGoogleStyleIcon) {
        const w = 32;
        const h = 42;
        const body = `<path fill="#e53935" stroke="#b71c1c" stroke-width="1" d="M16 2.2C9.5 2.2 4.3 7.4 4.3 13.9c0 7.8 10.4 24.4 11.5 26.1 0 0 0.1 0.1 0.2 0.1 0.1 0 0.2-0.1 0.2-0.1 1.1-1.7 11.5-18.3 11.5-26.1C27.7 7.4 22.5 2.2 16 2.2z"/><circle fill="#fff" cx="16" cy="14" r="5"/>`;
        driverGoogleStyleIcon = L.icon({
            iconUrl: leafletSvgIconDataUrl(body, w, h),
            iconSize: [w, h],
            iconAnchor: [w / 2, h],
            popupAnchor: [0, -h + 10],
        });
    }
    return driverGoogleStyleIcon;
}

function registerDriverMapInstance() {
    if (driverMap) {
        window.smartCourierDriverMap = driverMap;
    }
}

function registerCustomerMapInstance() {
    if (customerMap) {
        window.smartCourierCustomerMap = customerMap;
    }
}

function customerRouteFingerprintKey() {
    if (!customerDriverPoint || !customerSelectedPoint) return null;
    return [
        customerDriverPoint.lat,
        customerDriverPoint.lng,
        customerSelectedPoint.lat,
        customerSelectedPoint.lng,
        customerTrackDriverLocationSource || '',
    ].map((x) => (typeof x === 'number' ? Number(x).toFixed(5) : String(x))).join('|');
}

/**
 * @param {HTMLElement|null} infoBox
 * @param {{ distanceLabel?: string }} [opts]
 */
function renderCustomerRouteMetrics(infoBox, routeLegLabel, km, minutes, footnote, opts) {
    if (!infoBox) return;
    const distanceLabel = (opts && opts.distanceLabel) ? opts.distanceLabel : 'Delivery distance (road)';
    const note = footnote ? `<span class="small text-muted d-block mt-2">${footnote}</span>` : '';
    infoBox.classList.remove('d-none');
    infoBox.innerHTML = `
        <div class="row g-2 small mb-0">
            <div class="col-sm-6">
                <div class="metric-card py-2 px-3 h-100">
                    <small class="text-muted d-block">${distanceLabel}</small>
                    <strong class="fs-6">${Number(km).toFixed(2)} km</strong>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="metric-card py-2 px-3 h-100">
                    <small class="text-muted d-block">Est. driving time</small>
                    <strong class="fs-6">~${minutes} min</strong>
                </div>
            </div>
        </div>
        <p class="small mb-0 mt-2"><strong>${routeLegLabel}</strong>${note}</p>
    `;
}

let customerDeliveryIcon = null;
function getCustomerDeliveryIcon() {
    if (!customerDeliveryIcon) {
        const w = 32;
        const h = 42;
        const body = `<path fill="#2e7d32" stroke="#1b5e20" stroke-width="1" d="M16 2.2C9.5 2.2 4.3 7.4 4.3 13.9c0 7.8 10.4 24.4 11.5 26.1 0 0 0.1 0.1 0.2 0.1 0.1 0 0.2-0.1 0.2-0.1 1.1-1.7 11.5-18.3 11.5-26.1C27.7 7.4 22.5 2.2 16 2.2z"/><circle fill="#fff" cx="16" cy="14" r="5"/>`;
        customerDeliveryIcon = L.icon({
            iconUrl: leafletSvgIconDataUrl(body, w, h),
            iconSize: [w, h],
            iconAnchor: [w / 2, h],
            popupAnchor: [0, -h + 10],
        });
    }
    return customerDeliveryIcon;
}

function geocodeReceiverAddress(address) {
    if (!address || !String(address).trim()) {
        return Promise.resolve(null);
    }
    return fetch(`/Smart Courier/api/geocode.php?q=${encodeURIComponent(String(address).trim())}`)
        .then((r) => r.json())
        .then((data) => {
            if (!data.success || data.lat === undefined || data.lng === undefined) {
                return null;
            }
            return { lat: parseFloat(data.lat), lng: parseFloat(data.lng), label: data.label || '' };
        })
        .catch(() => null);
}

function placeDeliveryMarker(lat, lng, popupHtml) {
    if (!customerMap || Number.isNaN(lat) || Number.isNaN(lng)) return;
    if (customerDestinationMarker) {
        customerMap.removeLayer(customerDestinationMarker);
        customerDestinationMarker = null;
    }
    customerDestinationMarker = L.marker([lat, lng], { icon: getCustomerDeliveryIcon() }).addTo(customerMap);
    customerDestinationMarker.bindPopup(popupHtml || 'Delivery location');
}

function postForm(url, dataObj) {
    const body = new URLSearchParams(dataObj);
    return fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body
    }).then((r) => r.json());
}

function showToast(message, type = "primary") {
    const host = document.getElementById("appToastHost");
    if (!host) return;
    const id = "toast_" + Date.now();
    const html = `
        <div id="${id}" class="toast align-items-center text-bg-${type} border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    `;
    host.insertAdjacentHTML("beforeend", html);
    const toastEl = document.getElementById(id);
    const t = new bootstrap.Toast(toastEl, { delay: 3000 });
    t.show();
    toastEl.addEventListener("hidden.bs.toast", () => toastEl.remove());
}

function customerTrackPackage(prefilledCode = null) {
    const input = document.getElementById('trackingCode');
    if (prefilledCode && input) {
        input.value = prefilledCode;
    }
    const code = (prefilledCode || input?.value || '').trim();
    if (!code) {
        showToast("Enter a tracking code first.", "warning");
        return;
    }

    fetch(`/Smart Courier/api/package_lookup.php?tracking_code=${encodeURIComponent(code)}`)
        .then((r) => r.json())
        .then((data) => {
            const box = document.getElementById('trackingResult');
            if (!box) return;
            if (!data.success) {
                box.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
                showToast(data.message, "danger");
                return;
            }
            const p = data.package;
            const pid = Number(p.id);
            if (!Number.isFinite(pid)) {
                box.innerHTML = '<div class="alert alert-danger">Invalid package data.</div>';
                return;
            }
            if (customerLastTrackedPackageId !== pid) {
                customerLastTrackedPackageId = pid;
                customerGeocodeAttemptPackageId = null;
                customerRouteLastSuccessFingerprint = null;
                customerTrackDriverLocationSource = null;
                customerSelectedPoint = null;
                if (customerDestinationMarker && customerMap) {
                    customerMap.removeLayer(customerDestinationMarker);
                    customerDestinationMarker = null;
                }
                if (customerRouteLine && customerMap) {
                    customerMap.removeLayer(customerRouteLine);
                    customerRouteLine = null;
                }
            }
            box.innerHTML = `
                <div class="alert alert-info mb-0 persist-alert">
                    <strong>Tracking:</strong> ${p.tracking_code}<br>
                    <strong>Status:</strong> <span class="badge bg-primary">${p.delivery_status}</span><br>
                    <strong>ETA:</strong> ${p.ai_eta_minutes || 'N/A'} minutes<br>
                    <strong>Driver:</strong> ${p.driver_name || 'Not assigned'}<br>
                    ${(p.payment_status === 'UNPAID') ? `<button class="btn btn-sm btn-success mt-2" onclick="payNow(${p.id})">Pay LKR ${p.final_amount}</button>` : `<span class="badge bg-success mt-2">Payment: ${p.payment_status}</span>`}
                </div>
            `;
            const isTrackPageOnce = document.getElementById('customerMapFrame');
            if (!isTrackPageOnce) {
                showToast("Package loaded successfully.", "success");
            }
            const mapFrame = document.getElementById('customerMapFrame');
            const routeInfoEl = document.getElementById('customerRouteInfo');
            const hasDriver = Boolean(p.driver_id && Number(p.driver_id) > 0);
            const driverModeActive = data.driver_mode_active === true || data.driver_mode_active === 1;

            const hideCustomerTrackMap = () => {
                customerDriverPoint = null;
                customerTrackDriverLocationSource = null;
                customerGeocodeAttemptPackageId = null;
                customerRouteLastSuccessFingerprint = null;
                customerSelectedPoint = null;
                if (customerDestinationMarker && customerMap) {
                    customerMap.removeLayer(customerDestinationMarker);
                    customerDestinationMarker = null;
                }
                if (customerRouteLine && customerMap) {
                    customerMap.removeLayer(customerRouteLine);
                    customerRouteLine = null;
                }
                const mapBox = document.getElementById('customerMap');
                if (mapBox) mapBox.classList.add('d-none');
                if (mapFrame) mapFrame.classList.add('d-none');
                if (routeInfoEl) {
                    routeInfoEl.classList.add('d-none');
                    routeInfoEl.innerHTML = '';
                }
            };

            if (!hasDriver) {
                hideCustomerTrackMap();
                const noLocNotice = `
                    <div class="alert alert-warning mt-2 mb-0 persist-alert">
                        Driver location is not available yet. It will appear after a driver is assigned.
                    </div>
                `;
                box.insertAdjacentHTML('beforeend', noLocNotice);
            } else if (!driverModeActive) {
                hideCustomerTrackMap();
                box.insertAdjacentHTML('beforeend', `
                    <div class="alert alert-secondary mt-2 mb-0 persist-alert">
                        <strong>Driver not in active mode.</strong> Live map and route tracking will be available when your driver turns on <strong>Driver Mode</strong> (live location share).
                    </div>
                `);
            } else if (data.location) {
                if (mapFrame) mapFrame.classList.remove('d-none');
                const driverLat = parseFloat(data.location.latitude);
                const driverLng = parseFloat(data.location.longitude);
                customerDriverPoint = { lat: driverLat, lng: driverLng };
                customerTrackDriverLocationSource = data.location_source === 'hub' ? 'hub' : 'live';
                renderCustomerMap(driverLat, driverLng);
                if (customerMarker) {
                    const hub = data.location_source === 'hub';
                    customerMarker.bindPopup(
                        hub
                            ? '<strong>Driver</strong><br>Batticaloa operations hub<br><small>Fixed hub position (Driver Mode)</small>'
                            : '<strong>Driver</strong><br>Live position'
                    );
                }
                const addr = (p.receiver_address || '').toString().trim();
                if (addr) {
                    if (customerGeocodeAttemptPackageId !== pid) {
                        customerGeocodeAttemptPackageId = pid;
                        customerRouteLastSuccessFingerprint = null;
                        if (routeInfoEl) {
                            routeInfoEl.classList.remove('d-none');
                            routeInfoEl.innerHTML = '<span class="small text-muted">Locating your delivery address and computing distance…</span>';
                        }
                        geocodeReceiverAddress(addr).then((pt) => {
                            if (!customerMap) return;
                            if (!pt) {
                                if (routeInfoEl) {
                                    routeInfoEl.classList.remove('d-none');
                                    routeInfoEl.innerHTML = '<div class="alert alert-warning mb-0 py-2 small persist-alert">Your delivery address could not be located on the map, so distance and time are not shown. Contact support if this persists.</div>';
                                }
                                return;
                            }
                            customerSelectedPoint = { lat: pt.lat, lng: pt.lng };
                            const recv = (p.receiver_name || '').toString();
                            placeDeliveryMarker(
                                pt.lat,
                                pt.lng,
                                `<strong>Your delivery</strong><br>${recv ? recv + '<br>' : ''}<small>${addr}</small>`
                            );
                            updateCustomerRouteAndDistance();
                        });
                    } else if (customerSelectedPoint) {
                        updateCustomerRouteAndDistance();
                    }
                } else {
                    customerGeocodeAttemptPackageId = null;
                    customerSelectedPoint = null;
                    if (customerDestinationMarker && customerMap) {
                        customerMap.removeLayer(customerDestinationMarker);
                        customerDestinationMarker = null;
                    }
                    if (routeInfoEl) {
                        routeInfoEl.classList.remove('d-none');
                        routeInfoEl.innerHTML = '<span class="small text-muted">No delivery address on file for this package — road distance and time need a receiver address.</span>';
                    }
                    updateCustomerRouteAndDistance();
                }
            } else {
                hideCustomerTrackMap();
                box.insertAdjacentHTML('beforeend', `
                    <div class="alert alert-warning mt-2 mb-0 persist-alert">
                        Live location is starting. If this message stays, ask your driver to confirm Driver Mode is on.
                    </div>
                `);
            }
        })
        .catch(() => {
            const el = document.getElementById('trackingResult');
            if (el) el.innerHTML = '<div class="alert alert-danger">Failed to fetch package.</div>';
            showToast("Failed to fetch package.", "danger");
        });
    if (typeof window.startCustomerTrackWatcher === 'function') {
        window.startCustomerTrackWatcher();
    }
}

function renderCustomerMap(lat, lng) {
    const mapBox = document.getElementById('customerMap');
    if (!mapBox) return;
    mapBox.classList.remove('d-none');
    const icon = getDriverGoogleStyleIcon();
    if (!customerMap) {
        customerMap = L.map('customerMap', { zoomControl: true }).setView([lat, lng], 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(customerMap);
        customerMarker = L.marker([lat, lng], { icon, riseOnHover: true }).addTo(customerMap);
        requestAnimationFrame(() => {
            if (customerMap) customerMap.invalidateSize();
        });
        setTimeout(() => {
            if (customerMap) customerMap.invalidateSize();
        }, 300);
    } else {
        if (!customerMarker) {
            customerMarker = L.marker([lat, lng], { icon, riseOnHover: true }).addTo(customerMap);
        } else {
            customerMarker.setLatLng([lat, lng]);
            customerMarker.setIcon(icon);
        }
        customerMap.setView([lat, lng], 14);
        customerMap.invalidateSize();
    }
    registerCustomerMapInstance();
}

function parseLatLngValue(value) {
    if (!value || !value.includes(',')) return null;
    const [latRaw, lngRaw] = value.split(',');
    const lat = parseFloat(latRaw);
    const lng = parseFloat(lngRaw);
    if (Number.isNaN(lat) || Number.isNaN(lng)) return null;
    return { lat, lng };
}

function setCustomerLocationFromSelect() {
    const selected = parseLatLngValue(document.getElementById('customerPresetLocation')?.value || '');
    customerSelectedPoint = selected;
    if (!customerMap) return;
    if (customerDestinationMarker) {
        customerMap.removeLayer(customerDestinationMarker);
        customerDestinationMarker = null;
    }
    if (!selected) {
        updateCustomerRouteAndDistance();
        return;
    }
    customerDestinationMarker = L.marker([selected.lat, selected.lng]).addTo(customerMap).bindPopup('Customer location');
    updateCustomerRouteAndDistance();
}

function haversineKm(lat1, lon1, lat2, lon2) {
    const toRad = (v) => v * (Math.PI / 180);
    const R = 6371;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2)
        + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2))
        * Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
}

function drawFallbackRouteLine(driver, customer, infoBox, routeLegLabel) {
    if (!customerMap) return;
    if (customerRouteLine) {
        customerMap.removeLayer(customerRouteLine);
        customerRouteLine = null;
    }
    customerRouteLine = L.polyline(
        [[driver.lat, driver.lng], [customer.lat, customer.lng]],
        { color: '#0d6efd', weight: 4, opacity: 0.85, dashArray: '6,8' }
    ).addTo(customerMap);
    customerMap.fitBounds(customerRouteLine.getBounds(), { padding: [28, 28] });
    if (infoBox && routeLegLabel) {
        const directKm = haversineKm(driver.lat, driver.lng, customer.lat, customer.lng);
        const approxMin = Math.max(5, Math.round((directKm / 40) * 60));
        renderCustomerRouteMetrics(
            infoBox,
            routeLegLabel,
            directKm,
            approxMin,
            'Approximate from straight-line distance; detailed road routing was unavailable.',
            { distanceLabel: 'Approx. delivery distance' }
        );
    }
}

function updateCustomerRouteAndDistance() {
    const infoBox = document.getElementById('customerRouteInfo');

    if (!customerDriverPoint || !customerSelectedPoint || !customerMap) {
        if (
            infoBox
            && !infoBox.querySelector('.metric-card')
            && !infoBox.querySelector('.alert-warning')
        ) {
            const txt = (infoBox.textContent || '').trim();
            if (!txt || txt.length < 5) infoBox.classList.add('d-none');
        }
        if (customerRouteLine && customerMap) {
            customerMap.removeLayer(customerRouteLine);
            customerRouteLine = null;
        }
        return;
    }

    const fp = customerRouteFingerprintKey();
    if (
        fp
        && customerRouteLastSuccessFingerprint === fp
        && infoBox
        && infoBox.querySelector('.metric-card')
    ) {
        return;
    }

    const directKm = haversineKm(
        customerDriverPoint.lat,
        customerDriverPoint.lng,
        customerSelectedPoint.lat,
        customerSelectedPoint.lng
    );
    const routeFromLabel = customerTrackDriverLocationSource === 'hub'
        ? 'Batticaloa hub → your delivery'
        : 'Driver location → your delivery';
    const routeLegLabel = customerTrackDriverLocationSource === 'hub'
        ? 'Route: hub → delivery'
        : 'Route: driver → delivery';
    if (infoBox) {
        infoBox.classList.remove('d-none');
        infoBox.innerHTML = `
            <div class="small text-muted">Calculating road distance and driving time…</div>
            <div class="small mt-1">${routeFromLabel} · straight-line <strong>${directKm.toFixed(2)} km</strong></div>
        `;
    }

    const osrmUrl = `https://router.project-osrm.org/route/v1/driving/${customerDriverPoint.lng},${customerDriverPoint.lat};${customerSelectedPoint.lng},${customerSelectedPoint.lat}?overview=full&geometries=geojson`;
    const osrmGen = ++customerOsrmFetchGeneration;
    fetch(osrmUrl)
        .then((r) => r.json())
        .then((routeData) => {
            if (osrmGen !== customerOsrmFetchGeneration) {
                return;
            }
            if (fp !== customerRouteFingerprintKey()) {
                return;
            }
            if (!routeData || routeData.code !== 'Ok' || !routeData.routes || !routeData.routes[0]) {
                drawFallbackRouteLine(customerDriverPoint, customerSelectedPoint, infoBox, routeLegLabel);
                customerRouteLastSuccessFingerprint = customerRouteFingerprintKey();
                return;
            }
            const route = routeData.routes[0];
            const latLngs = (route.geometry.coordinates || []).map((c) => [c[1], c[0]]);
            if (customerRouteLine) {
                customerMap.removeLayer(customerRouteLine);
                customerRouteLine = null;
            }
            customerRouteLine = L.polyline(latLngs, { color: '#198754', weight: 5, opacity: 0.9 }).addTo(customerMap);
            customerMap.fitBounds(customerRouteLine.getBounds(), { padding: [28, 28] });
            const routeKm = (route.distance || 0) / 1000;
            const routeMin = Math.max(1, Math.round((route.duration || 0) / 60));
            renderCustomerRouteMetrics(
                infoBox,
                routeLegLabel,
                routeKm,
                routeMin,
                'Estimates from road routing; traffic and stops may differ.'
            );
            customerRouteLastSuccessFingerprint = customerRouteFingerprintKey();
        })
        .catch(() => {
            if (osrmGen !== customerOsrmFetchGeneration) {
                return;
            }
            if (fp !== customerRouteFingerprintKey()) {
                return;
            }
            drawFallbackRouteLine(customerDriverPoint, customerSelectedPoint, infoBox, routeLegLabel);
            customerRouteLastSuccessFingerprint = customerRouteFingerprintKey();
        });
}

function renderDriverMap(lat, lng, accuracy = null, options = {}) {
    const mapBox = document.getElementById('driverMap');
    if (!mapBox || Number.isNaN(lat) || Number.isNaN(lng)) return;
    const hubPin = options.hubPin === true;
    mapBox.classList.remove('d-none');
    let zoom = 16;
    if (!hubPin && accuracy !== null && accuracy >= 0) {
        if (accuracy > 20000) zoom = 9;
        else if (accuracy > 5000) zoom = 10;
        else if (accuracy > 1000) zoom = 12;
        else if (accuracy > 200) zoom = 14;
        else if (accuracy > 80) zoom = 15;
        else if (accuracy > 25) zoom = 17;
        else zoom = 18;
    }
    if (hubPin) {
        zoom = 16;
    }
    const pinIcon = hubPin ? getDriverGoogleStyleIcon() : null;
    if (!driverMap) {
        driverMap = L.map('driverMap').setView([lat, lng], zoom);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(driverMap);
        driverMarker = pinIcon
            ? L.marker([lat, lng], { icon: pinIcon }).addTo(driverMap)
            : L.marker([lat, lng]).addTo(driverMap);
    } else if (!driverMarker) {
        driverMarker = pinIcon
            ? L.marker([lat, lng], { icon: pinIcon }).addTo(driverMap)
            : L.marker([lat, lng]).addTo(driverMap);
        driverMap.setView([lat, lng], zoom);
    } else {
        driverMarker.setLatLng([lat, lng]);
        if (pinIcon) {
            driverMarker.setIcon(pinIcon);
        }
        driverMap.setView([lat, lng], zoom);
    }
    if (driverAccuracyCircle && driverMap) {
        driverMap.removeLayer(driverAccuracyCircle);
        driverAccuracyCircle = null;
    }
    if (hubPin) {
        const popup = `<strong>Batticaloa</strong> · fixed operations hub<br>`
            + `<small>Red pin — position shared with customers.</small><br>`
            + `Lat ${Number(lat).toFixed(6)}, Lng ${Number(lng).toFixed(6)}`;
        driverMarker.bindPopup(popup).openPopup();
        registerDriverMapInstance();
        return;
    }
    if (accuracy !== null && accuracy >= 0 && driverMap) {
        const radius = Math.min(Math.max(accuracy, 10), 100000);
        driverAccuracyCircle = L.circle([lat, lng], {
            radius,
            color: '#0d6efd',
            weight: 2,
            opacity: 0.55,
            fillColor: '#0d6efd',
            fillOpacity: 0.12
        }).addTo(driverMap);
        let popup = `<strong>You are here</strong> (driver)<br>`
            + `Lat ${Number(lat).toFixed(6)}, Lng ${Number(lng).toFixed(6)}<br>`
            + `Accuracy: ±${Math.round(accuracy)} m`;
        if (accuracy > 200) {
            popup += '<br><br><small>Large circle = low certainty. Use a phone with GPS and <strong>precise location</strong> on for a tight “exact” dot.</small>';
        }
        driverMarker.bindPopup(popup).openPopup();
    } else {
        driverMarker.bindPopup('Position from device (accuracy unknown)').openPopup();
    }
    registerDriverMapInstance();
}

function ensureDriverMapReady() {
    const mapBox = document.getElementById('driverMap');
    if (!mapBox || driverMap) return;
    mapBox.classList.remove('d-none');
    driverMap = L.map('driverMap').setView([DRIVER_HUB_BATTICALOA_LAT, DRIVER_HUB_BATTICALOA_LNG], 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(driverMap);
    registerDriverMapInstance();
}

function setGpsStatusBadge(mode) {
    const badge = document.getElementById('gpsStatusBadge');
    if (!badge) return;
    badge.classList.remove('bg-secondary', 'bg-warning', 'bg-success', 'bg-danger');
    if (mode === 'off') {
        badge.classList.add('bg-secondary');
        badge.textContent = 'GPS OFF';
        return;
    }
    if (mode === 'coarse') {
        badge.classList.add('bg-warning');
        badge.textContent = 'COARSE (not sending)';
        return;
    }
    if (mode === 'precise') {
        badge.classList.add('bg-success');
        badge.textContent = 'PRECISE (sending live)';
        return;
    }
    if (mode === 'manual') {
        badge.classList.add('bg-success');
        badge.textContent = 'MANUAL (sending live)';
        return;
    }
    if (mode === 'hub') {
        badge.classList.add('bg-success');
        badge.textContent = 'LIVE — Batticaloa hub';
        return;
    }
    badge.classList.add('bg-danger');
    badge.textContent = 'GPS ERROR';
}

function updateDriverMeta(lat, lng, accuracy = null, accuracyLabel = null) {
    const metaWrap = document.getElementById('driverLiveMeta');
    const latEl = document.getElementById('driverLat');
    const lngEl = document.getElementById('driverLng');
    const accEl = document.getElementById('driverAccuracy');
    if (!metaWrap || !latEl || !lngEl || !accEl) return;
    metaWrap.classList.remove('d-none');
    latEl.textContent = Number(lat).toFixed(6);
    lngEl.textContent = Number(lng).toFixed(6);
    if (accuracyLabel) {
        accEl.textContent = accuracyLabel;
    } else {
        accEl.textContent = accuracy !== null && accuracy >= 0 ? `±${Math.round(accuracy)} m` : 'N/A';
    }
}

function resetAiTrackChat() {
    const body = document.getElementById("aiTrackChatBody");
    const tpl = document.getElementById("aiTrackWelcomeTemplate");
    if (!body || !tpl) return;
    body.innerHTML = tpl.innerHTML;
    body.scrollTop = 0;
}

function appendAiTrackChatBubble(role, text) {
    const body = document.getElementById("aiTrackChatBody");
    if (!body) return;
    const row = document.createElement("div");
    row.className = "mb-3 " + (role === "user" ? "text-end" : "");
    const bubble = document.createElement("div");
    bubble.className =
        "d-inline-block p-2 px-3 rounded-3 text-start " +
        (role === "user" ? "bg-primary text-white" : "bg-white border shadow-sm");
    bubble.style.maxWidth = "92%";
    bubble.style.whiteSpace = "pre-wrap";
    bubble.textContent = text;
    row.appendChild(bubble);
    body.appendChild(row);
    body.scrollTop = body.scrollHeight;
}

function askChatbot() {
    const thread = document.getElementById("aiTrackChatBody");
    const input = document.getElementById("aiTrackInput") || document.getElementById("chatQuestion");
    const question = input?.value?.trim();
    if (!question) {
        showToast("Type a message to send.", "warning");
        return;
    }
    const sendBtn = document.getElementById("aiTrackSend");
    const clearBtn = document.getElementById("aiTrackClear");

    if (thread) {
        appendAiTrackChatBubble("user", question);
        input.value = "";
        if (sendBtn) sendBtn.disabled = true;
        if (clearBtn) clearBtn.disabled = true;
        input.disabled = true;
    }

    postForm("/Smart Courier/api/chatbot.php", { question })
        .then((data) => {
            const text = data.success ? data.answer : data.message || "Something went wrong.";
            if (thread) {
                appendAiTrackChatBubble("assistant", text);
                if (sendBtn) sendBtn.disabled = false;
                if (clearBtn) clearBtn.disabled = false;
                input.disabled = false;
                input.focus();
            } else {
                const el = document.getElementById("chatAnswer");
                if (el) el.innerText = text;
            }
            showToast(data.success ? "Reply received." : "Request failed.", data.success ? "success" : "danger");
        })
        .catch(() => {
            if (thread) {
                appendAiTrackChatBubble("assistant", "Sorry — I could not reach the server. Please try again in a moment.");
                if (sendBtn) sendBtn.disabled = false;
                if (clearBtn) clearBtn.disabled = false;
                input.disabled = false;
                input.focus();
            } else {
                const el = document.getElementById("chatAnswer");
                if (el) el.innerText = "Chatbot request failed.";
            }
            showToast("Chatbot request failed.", "danger");
        });
}

function payNow(packageId) {
    postForm('/Smart Courier/api/payment.php', { package_id: packageId })
        .then((data) => {
            if (data.success && data.checkout_url) {
                window.location.href = data.checkout_url;
                return;
            }
            showToast(data.message || 'Payment response received.', data.success ? "success" : "danger");
        })
        .catch(() => showToast('Payment request failed.', "danger"));
}

function generateStaffSummary() {
    postForm('/Smart Courier/api/staff_summary.php', {})
        .then((data) => {
            const box = document.getElementById('staffSummary');
            if (!box) return;
            if (data.success) {
                const source = (data.model_source || '').toUpperCase() === 'GEMINI' ? 'Gemini AI' : 'Rule Based AI';
                box.innerHTML = `
                    <div class="ai-summary-card">
                        <div class="ai-summary-top">
                            <div class="ai-summary-title">AI Performance Insight</div>
                            <span class="ai-model-badge">${source}</span>
                        </div>
                        <div class="ai-summary-metrics">
                            <span class="ai-metric-pill">Total: ${data.total_packages ?? 0}</span>
                            <span class="ai-metric-pill">Delivered: ${data.delivered_count ?? 0}</span>
                            <span class="ai-metric-pill">Pending: ${data.pending_count ?? 0}</span>
                        </div>
                        <p class="ai-summary-text">${data.summary}</p>
                    </div>
                `;
            } else {
                box.innerHTML = `Failed: ${data.message}`;
            }
            showToast(data.success ? "Summary generated." : "Summary generation failed.", data.success ? "success" : "danger");
        });
}

function updatePackageStatus(packageId, status) {
    if (!status) return;
    postForm('/Smart Courier/api/update_status.php', { package_id: packageId, status })
        .then((data) => showToast(data.message || 'Status updated', data.success ? "success" : "danger"))
        .catch(() => showToast('Status update failed', "danger"));
}

function toggleDriverMode() {
    const modeBtn = document.getElementById('driver-mode');
    const stopDriverModeUi = () => {
        driverModeEnabled = false;
        driverLastAccuracyWarningAt = 0;
        postForm('/Smart Courier/api/driver_sharing_stop.php', {}).catch(() => {});
        setGpsStatusBadge('off');
        if (driverAccuracyCircle && driverMap) {
            driverMap.removeLayer(driverAccuracyCircle);
            driverAccuracyCircle = null;
        }
        clearInterval(driverModeInterval);
        driverModeInterval = null;
        if (driverGeoWatchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(driverGeoWatchId);
            driverGeoWatchId = null;
        }
        if (modeBtn) {
            modeBtn.textContent = 'Activate Driver Mode';
            modeBtn.classList.remove('btn-danger');
            modeBtn.classList.add('btn-success');
        }
    };
    driverModeEnabled = !driverModeEnabled;
    if (!driverModeEnabled) {
        stopDriverModeUi();
        showToast('Driver mode stopped.', "secondary");
        return;
    }
    driverLastAccuracyWarningAt = 0;

    ensureDriverMapReady();

    const lat = DRIVER_HUB_BATTICALOA_LAT;
    const lng = DRIVER_HUB_BATTICALOA_LNG;

    const sendHubBatticaloa = () => {
        if (!driverModeEnabled) return;
        updateDriverMeta(lat, lng, null, 'Batticaloa hub');
        renderDriverMap(lat, lng, null, { hubPin: true });
        setGpsStatusBadge('hub');
        postForm('/Smart Courier/api/update_location.php', {
            latitude: lat,
            longitude: lng,
            speed_kmph: 0,
            heading_deg: 0
        })
            .then((data) => {
                if (!data.success) {
                    showToast(data.message || 'Location update rejected.', "danger");
                }
            })
            .catch(() => {});
    };

    sendHubBatticaloa();
    if (modeBtn) {
        modeBtn.textContent = 'Stop Driver Mode';
        modeBtn.classList.remove('btn-success');
        modeBtn.classList.add('btn-danger');
    }
    showToast('Live location active — Batticaloa hub shared with all your assigned customers.', "success");
}

function runQuickEstimate() {
    const distance = parseFloat($("#estimateDistance").val() || "0");
    const weight = parseFloat($("#estimateWeight").val() || "0");
    const traffic = $("#estimateTraffic").val() || "MEDIUM";

    if (distance <= 0 || weight <= 0) {
        showToast("Enter valid distance and weight.", "warning");
        return;
    }

    const base = 150;
    const fee = Math.max(250, base + distance * 35 + weight * 60);
    const trafficFactor = traffic === "LOW" ? 0.9 : traffic === "HIGH" ? 1.35 : 1.1;
    const eta = Math.max(20, Math.round((distance / 28) * 60 * trafficFactor));
    const note = traffic === "HIGH"
        ? "High traffic detected. Consider early dispatch."
        : traffic === "LOW"
            ? "Traffic is smooth. ETA confidence is high."
            : "Moderate traffic. Regular delivery pace expected.";

    $("#feeText").text(`LKR ${fee.toFixed(2)}`);
    $("#etaText").text(`${eta} mins`);
    $("#noteText").text(note);
    showToast("Quick estimate generated.", "success");
}

function submitContactForm(form) {
    const formData = $(form).serialize();
    $.ajax({
        url: "/Smart Courier/api/contact_submit.php",
        method: "POST",
        data: formData,
        dataType: "json"
    }).done((response) => {
        if (response.success) {
            showToast("Message sent successfully. We will contact you soon.", "success");
            form.reset();
        } else {
            showToast(response.message || "Failed to send message.", "danger");
        }
    }).fail((xhr) => {
        let errorMessage = "Unable to send message right now.";
        if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
            errorMessage = xhr.responseJSON.message;
        } else if (xhr && xhr.responseText) {
            try {
                const parsed = JSON.parse(xhr.responseText);
                if (parsed.message) {
                    errorMessage = parsed.message;
                }
            } catch (e) {
                // Keep default message when response is not JSON.
            }
        }
        showToast(errorMessage, "danger");
    });
}

function animateCounters() {
    $(".counter").each(function () {
        const el = $(this);
        const target = parseInt(el.data("target"), 10) || 0;
        $({ count: 0 }).animate({ count: target }, {
            duration: 1200,
            easing: "swing",
            step: function () {
                el.text(Math.floor(this.count).toLocaleString());
            },
            complete: function () {
                el.text(target.toLocaleString());
            }
        });
    });
}

function setupRevealOnScroll() {
    const reveals = document.querySelectorAll(".reveal-up");
    if (!reveals.length) return;
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add("visible");
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.14 });
    reveals.forEach((el) => observer.observe(el));
}

function setupScrollNavLinks() {
    const links = $(".scroll-link");
    if (!links.length) return;
    const headerHeight = () => ($("#mainHeader").outerHeight() || 80);

    links.on("click", function (e) {
        const targetId = $(this).attr("href");
        if (!targetId || !targetId.startsWith("#")) return;
        const target = $(targetId);
        if (!target.length) return;
        e.preventDefault();
        $("html, body").animate({ scrollTop: target.offset().top - headerHeight() - 8 }, 450);
    });

    const updateActive = () => {
        const scrollPos = $(window).scrollTop() + headerHeight() + 22;
        links.each(function () {
            const section = $($(this).attr("href"));
            if (!section.length) return;
            const top = section.offset().top;
            const bottom = top + section.outerHeight();
            if (scrollPos >= top && scrollPos < bottom) {
                links.removeClass("active");
                $(this).addClass("active");
            }
        });
    };

    $(window).on("scroll", updateActive);
    updateActive();
}

function setupNavbarOnScroll() {
    const nav = $("#mainHeader");
    if (!nav.length) return;
    const apply = () => {
        if ($(window).scrollTop() > 12) {
            nav.addClass("scrolled");
        } else {
            nav.removeClass("scrolled");
        }
    };
    $(window).on("scroll", apply);
    apply();
}

function initFloatingParticles() {
    const holder = document.getElementById("floatingParticles");
    if (!holder) return;
    holder.innerHTML = "";
    const particleCount = window.innerWidth < 768 ? 18 : 30;
    for (let i = 0; i < particleCount; i += 1) {
        const p = document.createElement("span");
        p.style.left = `${Math.random() * 100}%`;
        p.style.bottom = `${-20 - Math.random() * 90}px`;
        p.style.animationDelay = `${Math.random() * 12}s`;
        p.style.animationDuration = `${10 + Math.random() * 12}s`;
        p.style.opacity = `${0.2 + Math.random() * 0.6}`;
        const size = 3 + Math.random() * 6;
        p.style.width = `${size}px`;
        p.style.height = `${size}px`;
        holder.appendChild(p);
    }
}

function resetHomeAiChat() {
    const body = $("#aiChatBody");
    const tpl = $("#aiChatWelcomeTemplate");
    if (!body.length || !tpl.length) return;
    $("#aiChatTyping").remove();
    body.html(tpl.html());
    body.scrollTop(0);
}

function appendAiMessage(text, role, modelSource) {
    const body = $("#aiChatBody");
    if (!body.length) return;
    const safeText = $("<div>").text(text).html().replace(/\n/g, "<br>");
    const foot =
        role === "bot" && modelSource === "GEMINI"
            ? '<div class="ai-msg-foot">Answer powered by Gemini</div>'
            : "";
    body.append(`<div class="ai-msg ${role === "user" ? "ai-msg-user" : "ai-msg-bot"}">${safeText}${foot}</div>`);
    body.scrollTop(body[0].scrollHeight);
}

function showAiChatTyping(show) {
    const body = $("#aiChatBody");
    if (!body.length) return;
    $("#aiChatTyping").remove();
    if (show) {
        body.append(
            '<div id="aiChatTyping" class="ai-msg ai-msg-bot ai-chat-typing"><span class="ai-chat-typing-dots">Thinking…</span></div>'
        );
        body.scrollTop(body[0].scrollHeight);
    }
}

function setHomeAiChatBusy(busy) {
    $("#aiChatInput").prop("disabled", busy);
    $("#aiChatSend").prop("disabled", busy);
    $("#aiChatClear").prop("disabled", busy);
    $(".ai-quick-prompt").prop("disabled", busy);
}

function sendAiChatMessage(forcedText) {
    const input = $("#aiChatInput");
    const value =
        forcedText !== undefined && forcedText !== null
            ? String(forcedText).trim()
            : (input.val() || "").toString().trim();
    if (!value) return;

    appendAiMessage(value, "user");
    input.val("");

    setHomeAiChatBusy(true);
    showAiChatTyping(true);

    $.ajax({
        url: "/Smart Courier/api/public_chatbot.php",
        method: "POST",
        data: { question: value },
        dataType: "json",
    })
        .done((response) => {
            showAiChatTyping(false);
            if (response.success) {
                appendAiMessage(response.answer, "bot", response.model_source);
            } else {
                appendAiMessage(response.message || "Sorry, I could not answer that right now.", "bot");
            }
        })
        .fail(() => {
            showAiChatTyping(false);
            appendAiMessage("Connection issue. Please try again.", "bot");
        })
        .always(() => {
            setHomeAiChatBusy(false);
            input.trigger("focus");
        });
}

$(document).ready(() => {
    $("#pageLoader").addClass("hide");
    /* Flash messages only: add .persist-alert on any .alert that must stay visible (e.g. track map metrics). */
    $('.alert').not('.persist-alert').delay(2800).slideUp(240);
    $('form').on('submit', function () {
        const btn = $(this).find('button[type="submit"]').first();
        if (btn.length) {
            btn.data('original-text', btn.text());
            btn.prop('disabled', true).text('Processing...');
            setTimeout(() => {
                btn.prop('disabled', false).text(btn.data('original-text'));
            }, 2200);
        }
    });

    animateCounters();
    setupRevealOnScroll();
    setupScrollNavLinks();
    setupNavbarOnScroll();
    initFloatingParticles();

    const backToTop = $("#backToTop");
    if (backToTop.length) {
        $(window).on("scroll", () => {
            if ($(window).scrollTop() > 220) {
                backToTop.fadeIn(180).css("display", "inline-flex");
            } else {
                backToTop.fadeOut(180);
            }
        });
        backToTop.on("click", () => {
            $("html, body").animate({ scrollTop: 0 }, 450);
        });
    }

    if (window.ADMIN_DRIVER_PINS && document.getElementById('adminMap')) {
        adminMap = L.map('adminMap').setView([7.8731, 80.7718], 7);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(adminMap);
        window.ADMIN_DRIVER_PINS.forEach((pin) => {
            const marker = L.marker([parseFloat(pin.latitude), parseFloat(pin.longitude)]).addTo(adminMap);
            marker.bindPopup(`${pin.tracking_code}<br>${pin.created_at}`);
        });
    }

    const contactForm = $("#contactForm");
    if (contactForm.length) {
        contactForm.on("submit", function (e) {
            e.preventDefault();
            submitContactForm(this);
        });
    }

    $(window).on("resize", () => {
        initFloatingParticles();
    });
    window.addEventListener('beforeunload', () => {
        if (driverModeInterval) clearInterval(driverModeInterval);
        if (driverModeEnabled) {
            fetch('/Smart Courier/api/driver_sharing_stop.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '',
                keepalive: true,
            }).catch(() => {});
        }
        if (driverGeoWatchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(driverGeoWatchId);
            driverGeoWatchId = null;
        }
    });

    const aiTrackBody = $("#aiTrackChatBody");
    const aiTrackInput = $("#aiTrackInput");
    const aiTrackSend = $("#aiTrackSend");
    if (aiTrackBody.length && aiTrackInput.length && aiTrackSend.length) {
        aiTrackSend.on("click", () => askChatbot());
        aiTrackInput.on("keydown", (e) => {
            if (e.key === "Enter" && !e.shiftKey) {
                e.preventDefault();
                askChatbot();
            }
        });
    }

    const aiTrackClearBtn = $("#aiTrackClear");
    if (aiTrackClearBtn.length) {
        aiTrackClearBtn.on("click", () => {
            if (aiTrackClearBtn.prop("disabled")) return;
            resetAiTrackChat();
        });
    }

    const aiFab = $("#aiChatFab");
    const aiWidget = $("#aiChatWidget");
    const aiClose = $("#aiChatClose");
    const aiClear = $("#aiChatClear");
    const aiSend = $("#aiChatSend");
    const aiInput = $("#aiChatInput");

    if (aiFab.length && aiWidget.length) {
        aiFab.on("click", () => {
            aiWidget.toggleClass("d-none");
            if (!aiWidget.hasClass("d-none")) {
                aiInput.trigger("focus");
            }
        });
        aiClose.on("click", () => aiWidget.addClass("d-none"));
        if (aiClear.length) {
            aiClear.on("click", () => {
                if (aiClear.prop("disabled")) return;
                resetHomeAiChat();
            });
        }
        aiSend.on("click", () => sendAiChatMessage());
        aiInput.on("keydown", (e) => {
            if (e.key === "Enter" && !e.shiftKey) {
                e.preventDefault();
                sendAiChatMessage();
            }
        });
        $(document).on("keydown.smartCourierHomeAi", (e) => {
            if (e.key === "Escape" && !aiWidget.hasClass("d-none")) {
                aiWidget.addClass("d-none");
            }
        });
    }

    $(document).on("click", ".ai-quick-prompt", function () {
        const prompt = ($(this).data("prompt") || "").toString().trim();
        if (!prompt) return;
        const w = $("#aiChatWidget");
        if (w.length && w.hasClass("d-none")) {
            w.removeClass("d-none");
            $("#aiChatInput").trigger("focus");
        }
        sendAiChatMessage(prompt);
    });

    $(".js-toggle-password").on("click", function () {
        const btn = $(this);
        const input = btn.closest(".input-group").find(".js-password-field");
        if (!input.length) return;
        const isPassword = input.attr("type") === "password";
        input.attr("type", isPassword ? "text" : "password");
        btn.html(isPassword ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>');
    });

    const sidebar = $(".dashboard-sidebar");
    const sidebarToggleBtn = $("#sidebarToggleBtn");
    if (sidebar.length && sidebarToggleBtn.length) {
        const syncToggleButtonState = () => {
            const iconClass = sidebar.hasClass("open") ? "bi-x-lg" : "bi-list";
            sidebarToggleBtn.html(`<i class="bi ${iconClass}"></i>`);
        };
        sidebarToggleBtn.on("click", () => {
            sidebar.toggleClass("open");
            syncToggleButtonState();
        });
        sidebar.find(".dashboard-nav-link").on("click", () => {
            if (window.innerWidth <= 991) {
                sidebar.removeClass("open");
                syncToggleButtonState();
            }
        });
        syncToggleButtonState();
    }
});
