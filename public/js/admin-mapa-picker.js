document.addEventListener('DOMContentLoaded', () => {
    const latInput = document.querySelector('[data-mapa-lat]');
    const lngInput = document.querySelector('[data-mapa-lng]');
    const urlInput = document.querySelector('[data-mapa-url]');

    if (!latInput || !lngInput || typeof L === 'undefined') {
        return;
    }

    const wrapper = document.createElement('div');
    wrapper.className = 'mt-3 mb-4 p-3 border rounded bg-light';
    wrapper.innerHTML = `
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div>
                <strong>Selector Visual de Ubicación</strong>
                <div class="small text-muted">Haz clic o arrastra el marcador en el mapa, o pega un enlace de Google Maps arriba y pulsa resolver.</div>
            </div>
            <button type="button" id="btn-resolver-maps" class="btn btn-sm btn-success">
                Resolver enlace de Google Maps
            </button>
        </div>
        <div id="admin-resolve-feedback" class="small mb-2"></div>
        <div id="admin-leaflet-picker" style="height: 360px; width: 100%; border-radius: 8px; z-index: 1;"></div>
    `;

    const lngGroup = lngInput.closest('.form-group') || lngInput.parentElement;
    lngGroup.parentElement.insertBefore(wrapper, lngGroup.nextSibling);

    const initLat = parseFloat(latInput.value) || 5.53528;
    const initLng = parseFloat(lngInput.value) || -73.36778;

    const topoLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: 'Tiles &copy; Esri'
    });
    const satLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: 'Tiles &copy; Esri'
    });
    const streetLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: 'Tiles &copy; Esri'
    });

    const map = L.map('admin-leaflet-picker', {
        center: [initLat, initLng],
        zoom: 12,
        layers: [topoLayer]
    });

    L.control.layers({
        'Mapa Topográfico': topoLayer,
        'Vista Satelital': satLayer,
        'Carreteras': streetLayer
    }).addTo(map);

    const marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);

    const updateInputs = (lat, lng, centerMap = false) => {
        latInput.value = Number(lat).toFixed(7);
        lngInput.value = Number(lng).toFixed(7);
        marker.setLatLng([lat, lng]);
        if (centerMap) {
            map.setView([lat, lng], 15);
        }
    };

    map.on('click', (e) => updateInputs(e.latlng.lat, e.latlng.lng));
    marker.on('dragend', () => {
        const pos = marker.getLatLng();
        updateInputs(pos.lat, pos.lng);
    });

    const syncFromInputs = () => {
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
            marker.setLatLng([lat, lng]);
            map.setView([lat, lng], map.getZoom());
        }
    };
    latInput.addEventListener('change', syncFromInputs);
    lngInput.addEventListener('change', syncFromInputs);

    const resolveBtn = document.getElementById('btn-resolver-maps');
    const feedback = document.getElementById('admin-resolve-feedback');

    if (resolveBtn && urlInput) {
        resolveBtn.addEventListener('click', async () => {
            const entrada = urlInput.value.trim();
            if (!entrada) {
                feedback.innerHTML = '<span class="text-danger">Primero pega un enlace de Google Maps en el campo superior.</span>';
                return;
            }

            resolveBtn.disabled = true;
            feedback.innerHTML = '<span class="text-muted">Resolviendo coordenadas...</span>';

            try {
                const resp = await fetch('/admin/api/resolver-mapa', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ entrada })
                });
                const data = await resp.json();
                if (data.ok) {
                    updateInputs(data.latitud, data.longitud, true);
                    feedback.innerHTML = `<span class="text-success">Coordenadas detectadas: ${data.latitud}, ${data.longitud}</span>`;
                } else {
                    feedback.innerHTML = `<span class="text-danger">${data.mensaje || 'No se pudo resolver el enlace.'}</span>`;
                }
            } catch (err) {
                feedback.innerHTML = '<span class="text-danger">Error de red al consultar el resolvedor.</span>';
            } finally {
                resolveBtn.disabled = false;
            }
        });
    }
});
