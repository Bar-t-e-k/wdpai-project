document.addEventListener('DOMContentLoaded', () => {
    const mapElement = document.getElementById('explore-map');
    const dataElement = document.getElementById('map-places');

    if (!(mapElement instanceof HTMLElement) || !(dataElement instanceof HTMLElement)) {
        return;
    }

    if (!window.L) {
        mapElement.textContent = mapElement.dataset.unavailableMessage || '';
        mapElement.classList.add('explore-map--unavailable');
        return;
    }

    const places = JSON.parse(dataElement.textContent || '[]');

    const map = window.L.map(mapElement).setView([20, 0], 2);

    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const markers = [];
    const markersByPlaceId = new Map();
    places.forEach((place) => {
        if (
            typeof place.latitude !== 'number'
            || typeof place.longitude !== 'number'
            || !Number.isFinite(place.latitude)
            || !Number.isFinite(place.longitude)
        ) {
            return;
        }

        const marker = window.L.marker([place.latitude, place.longitude]).addTo(map);
        const popup = document.createElement('div');
        const heading = document.createElement('strong');
        heading.textContent = place.name;
        popup.append(heading);

        const location = document.createElement('p');
        location.textContent = `${place.location} · ${place.noiseDb} dB`;
        popup.append(location);

        const navigate = document.createElement('a');
        const navigationUrl = new URL('https://www.google.com/maps/dir/');
        navigationUrl.searchParams.set('api', '1');
        navigationUrl.searchParams.set(
            'destination',
            `${place.latitude},${place.longitude}`,
        );
        navigationUrl.searchParams.set('travelmode', 'walking');
        navigate.href = navigationUrl.toString();
        navigate.textContent = mapElement.dataset.navigateLabel || '';
        navigate.target = '_blank';
        navigate.rel = 'noopener noreferrer';
        popup.append(navigate);

        marker.bindPopup(popup, { autoPan: true });
        marker.bindTooltip(place.name);
        markers.push(marker);
        markersByPlaceId.set(String(place.id), marker);
    });

    if (markers.length > 0) {
        const bounds = window.L.featureGroup(markers).getBounds();
        map.fitBounds(bounds, { padding: [32, 32], maxZoom: 15 });

        const selectedMarker = markersByPlaceId.get(
            mapElement.dataset.selectedPlaceId || '',
        );
        if (selectedMarker) {
            map.setView(selectedMarker.getLatLng(), Math.max(map.getZoom(), 15));
            selectedMarker.openPopup();
        }
        return;
    }

    mapElement.classList.add('explore-map--empty');
    const emptyMessage = document.createElement('p');
    emptyMessage.className = 'explore-map__message';
    emptyMessage.textContent = mapElement.dataset.emptyMessage || '';
    mapElement.append(emptyMessage);
});
