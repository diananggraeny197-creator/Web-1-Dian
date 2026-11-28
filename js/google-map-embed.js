(function () {
    function validCoordinates(latitude, longitude) {
        return Number.isFinite(latitude) && latitude >= -90 && latitude <= 90 &&
            Number.isFinite(longitude) && longitude >= -180 && longitude <= 180;
    }

    function extractCoordinates(value) {
        let text = String(value || '').trim();
        if (!text) {
            return null;
        }

        try {
            for (let i = 0; i < 2; i++) {
                const decoded = decodeURIComponent(text.replace(/\+/g, ' '));
                if (decoded === text) {
                    break;
                }
                text = decoded;
            }
        } catch (error) {
            return null;
        }

        const latitudePattern = '(-?(?:90(?:\\.0+)?|(?:[0-8]?\\d)(?:\\.\\d+)?))';
        const longitudePattern = '(-?(?:180(?:\\.0+)?|(?:1[0-7]\\d|\\d?\\d)(?:\\.\\d+)?))';
        const patterns = [
            new RegExp('!3d' + latitudePattern + '!4d' + longitudePattern, 'i'),
            new RegExp('@' + latitudePattern + '\\s*,\\s*' + longitudePattern, 'i'),
            new RegExp('[?&](?:q|query|ll|center)=' + latitudePattern + '\\s*,\\s*' + longitudePattern, 'i'),
            new RegExp('^\\s*' + latitudePattern + '\\s*,\\s*' + longitudePattern + '\\s*$')
        ];

        for (const pattern of patterns) {
            const match = text.match(pattern);
            if (!match) {
                continue;
            }
            const latitude = Number(match[1]);
            const longitude = Number(match[2]);
            if (validCoordinates(latitude, longitude)) {
                return { latitude: latitude, longitude: longitude };
            }
        }
        return null;
    }

    function isGoogleMapsUrl(value) {
        try {
            const url = new URL(value);
            const host = url.hostname.toLowerCase();
            return url.protocol === 'https:' && (
                host === 'maps.app.goo.gl' ||
                host === 'goo.gl' ||
                host === 'google.com' ||
                host.endsWith('.google.com')
            );
        } catch (error) {
            return false;
        }
    }

    function initialize(config) {
        const latitudeInput = document.getElementById(config.latitudeInputId);
        const longitudeInput = document.getElementById(config.longitudeInputId);
        const pasteInput = document.getElementById(config.pasteInputId);
        const mapFrame = document.getElementById(config.mapFrameId);
        const status = document.getElementById(config.statusId);
        const gpsButton = document.getElementById(config.gpsButtonId);
        const openButton = document.getElementById(config.openButtonId);

        function showStatus(message, isError) {
            if (!status) {
                return;
            }
            status.textContent = message;
            status.classList.toggle('delivery-map-status--error', Boolean(isError));
        }

        function readCoordinates() {
            if (!latitudeInput || !longitudeInput || latitudeInput.value === '' || longitudeInput.value === '') {
                return null;
            }
            const latitude = Number(latitudeInput.value);
            const longitude = Number(longitudeInput.value);
            return validCoordinates(latitude, longitude)
                ? { latitude: latitude, longitude: longitude }
                : null;
        }

        function updateMap(coordinates) {
            if (!coordinates || !mapFrame) {
                return false;
            }
            const pair = coordinates.latitude + ',' + coordinates.longitude;
            if (config.route && config.storeLatitude !== undefined && config.storeLongitude !== undefined) {
                const origin = config.storeLatitude + ',' + config.storeLongitude;
                mapFrame.src = 'https://maps.google.com/maps?saddr=' + encodeURIComponent(origin) +
                    '&daddr=' + encodeURIComponent(pair) + '&z=17&output=embed';
            } else {
                mapFrame.src = 'https://maps.google.com/maps?q=' + encodeURIComponent(pair) + '&z=17&output=embed';
            }
            return true;
        }

        function applyCoordinates(coordinates, message) {
            if (!validCoordinates(coordinates.latitude, coordinates.longitude)) {
                showStatus('Koordinat tidak valid. Latitude harus -90 sampai 90 dan longitude -180 sampai 180.', true);
                return false;
            }
            latitudeInput.value = coordinates.latitude.toFixed(8);
            longitudeInput.value = coordinates.longitude.toFixed(8);
            updateMap(coordinates);
            if (typeof config.onLocationChange === 'function') {
                config.onLocationChange(coordinates.latitude, coordinates.longitude);
            }
            showStatus(message || 'Koordinat diperbarui dan peta Google Maps dimuat.', false);
            return true;
        }

        if (!latitudeInput || !longitudeInput || !mapFrame) {
            return;
        }

        const initialCoordinates = readCoordinates();
        if (initialCoordinates) {
            updateMap(initialCoordinates);
        }

        if (pasteInput) {
            pasteInput.addEventListener('input', function () {
                const coordinates = extractCoordinates(pasteInput.value);
                if (coordinates) {
                    applyCoordinates(coordinates, 'Koordinat dari tautan berhasil dibaca.');
                    return;
                }

                if (/maps\.app\.goo\.gl|goo\.gl\/maps/i.test(pasteInput.value)) {
                    showStatus('Tautan pendek Google Maps tidak memuat koordinat yang bisa dibaca di browser. Buka tautannya, lalu salin koordinat atau URL Google Maps lengkap.', true);
                } else if (pasteInput.value.trim()) {
                    showStatus('Belum menemukan koordinat. Tempel koordinat atau URL Google Maps lengkap yang memuat posisi.');
                }
            });
        }

        [latitudeInput, longitudeInput].forEach(function (input) {
            input.addEventListener('change', function () {
                const coordinates = readCoordinates();
                if (!coordinates) {
                    showStatus('Isi pasangan latitude dan longitude yang valid.', true);
                    return;
                }
                updateMap(coordinates);
                if (typeof config.onLocationChange === 'function') {
                    config.onLocationChange(coordinates.latitude, coordinates.longitude);
                }
                showStatus('Koordinat diperbarui dan peta Google Maps dimuat.', false);
            });
        });

        if (openButton) {
            openButton.addEventListener('click', function () {
                const pastedValue = pasteInput ? pasteInput.value.trim() : '';
                const coordinates = extractCoordinates(pastedValue) || readCoordinates();
                let url;
                if (pastedValue && isGoogleMapsUrl(pastedValue)) {
                    url = pastedValue;
                } else if (coordinates) {
                    url = 'https://www.google.com/maps/search/?api=1&query=' +
                        encodeURIComponent(coordinates.latitude + ',' + coordinates.longitude);
                } else if (pastedValue) {
                    url = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(pastedValue);
                } else {
                    url = 'https://www.google.com/maps';
                }
                window.open(url, '_blank', 'noopener,noreferrer');
            });
        }

        if (gpsButton) {
            gpsButton.addEventListener('click', function () {
                if (!navigator.geolocation) {
                    showStatus('Browser ini tidak mendukung fitur lokasi. Tempel tautan atau isi koordinat secara manual.', true);
                    return;
                }

                gpsButton.disabled = true;
                showStatus('Mengambil lokasi perangkat...', false);
                navigator.geolocation.getCurrentPosition(function (position) {
                    const coordinates = {
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude
                    };
                    const accuracy = Number(position.coords.accuracy);
                    const message = Number.isFinite(accuracy) && accuracy > 0
                        ? 'Lokasi GPS diperbarui (akurasi perangkat ±' + Math.round(accuracy) + ' m).'
                        : 'Lokasi GPS diperbarui.';
                    applyCoordinates(coordinates, message);
                    gpsButton.disabled = false;
                }, function (error) {
                    showStatus(error.code === 1
                        ? 'Izin lokasi ditolak. Tempel tautan Google Maps atau isi koordinat secara manual.'
                        : 'Lokasi perangkat tidak tersedia. Tempel tautan Google Maps atau isi koordinat secara manual.', true);
                    gpsButton.disabled = false;
                }, { enableHighAccuracy: true, timeout: 30000, maximumAge: 0 });
            });
        }
    }

    window.GoogleMapEmbed = {
        extractCoordinates: extractCoordinates,
        initialize: initialize
    };
})();
