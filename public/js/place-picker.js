document.addEventListener('DOMContentLoaded', () => {
    const mapElement = document.getElementById('place-picker-map');
    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    const status = document.getElementById('place-picker-status');

    if (
        !(mapElement instanceof HTMLElement)
        || !(latitudeInput instanceof HTMLInputElement)
        || !(longitudeInput instanceof HTMLInputElement)
        || !(status instanceof HTMLElement)
    ) {
        return;
    }

    if (!window.L) {
        mapElement.textContent = mapElement.dataset.unavailableMessage || '';
        mapElement.classList.add('explore-map--unavailable');
        return;
    }

    const map = window.L.map(mapElement).setView([20, 0], 2);
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    let marker = null;
    const setCoordinates = (latitude, longitude, centerMap) => {
        if (
            !Number.isFinite(latitude)
            || !Number.isFinite(longitude)
            || latitude < -90
            || latitude > 90
            || longitude < -180
            || longitude > 180
        ) {
            return false;
        }

        const coordinates = [latitude, longitude];
        if (marker) {
            marker.setLatLng(coordinates);
        } else {
            marker = window.L.marker(coordinates).addTo(map);
        }

        if (centerMap) {
            map.setView(coordinates, 15);
        }

        status.textContent = `${mapElement.dataset.selectedLabel || ''} ${latitude.toFixed(6)}, ${longitude.toFixed(6)}`;
        return true;
    };

    map.on('click', (event) => {
        const latitude = event.latlng.lat;
        const longitude = event.latlng.lng;
        latitudeInput.value = latitude.toFixed(6);
        longitudeInput.value = longitude.toFixed(6);
        setCoordinates(latitude, longitude, false);
    });

    const updateMarkerFromInputs = () => {
        const latitude = Number(latitudeInput.value);
        const longitude = Number(longitudeInput.value);

        if (latitudeInput.value === '' || longitudeInput.value === '') {
            return;
        }

        setCoordinates(latitude, longitude, true);
    };
    latitudeInput.addEventListener('change', updateMarkerFromInputs);
    longitudeInput.addEventListener('change', updateMarkerFromInputs);

    if (latitudeInput.value !== '' && longitudeInput.value !== '') {
        updateMarkerFromInputs();
    }
});
