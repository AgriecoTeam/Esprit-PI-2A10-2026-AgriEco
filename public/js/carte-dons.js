/**
 * carte-dons.js : cartes Leaflet pour le module 6 Anti-gaspillage.
 * - #carte-saisie-don : clic de l'agriculteur pour placer ou effacer la position d'un don.
 * - #carte-liste-dons : affichage des dons géolocalisés + bouton « Me localiser » (association).
 * Fichier externe pour respecter la Content-Security-Policy (aucun JavaScript inline).
 */
document.addEventListener('DOMContentLoaded', function () {
    if (typeof L === 'undefined') {
        return;
    }

    const CENTRE_TUNISIE = [36.8065, 10.1815];
    const TUILES_OSM = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
    const ATTRIBUTION_OSM = '&copy; OpenStreetMap contributors';

    // 1. Carte de saisie (formulaires Proposer un don / Modifier un don)
    const zoneSaisie = document.getElementById('carte-saisie-don');
    if (zoneSaisie) {
        const champLat = document.getElementById('latitude');
        const champLng = document.getElementById('longitude');
        const etat = document.getElementById('etat-position');
        const btnEffacer = document.getElementById('effacer-position');

        const latInit = parseFloat(champLat && champLat.value ? champLat.value : '');
        const lngInit = parseFloat(champLng && champLng.value ? champLng.value : '');
        const aPointInitial = !Number.isNaN(latInit) && !Number.isNaN(lngInit);

        const carte = L.map(zoneSaisie).setView(
            aPointInitial ? [latInit, lngInit] : CENTRE_TUNISIE,
            aPointInitial ? 12 : 7
        );
        L.tileLayer(TUILES_OSM, { attribution: ATTRIBUTION_OSM, maxZoom: 19 }).addTo(carte);

        let marqueur = null;

        function placerPoint(lat, lng) {
            const latArrondie = Number(lat).toFixed(6);
            const lngArrondie = Number(lng).toFixed(6);
            if (marqueur) {
                marqueur.setLatLng([lat, lng]);
            } else {
                marqueur = L.marker([lat, lng]).addTo(carte);
            }
            if (champLat) champLat.value = latArrondie;
            if (champLng) champLng.value = lngArrondie;
            if (etat) etat.textContent = 'Position enregistrée : ' + latArrondie + ', ' + lngArrondie;
        }

        if (aPointInitial) {
            placerPoint(latInit, lngInit);
        }

        carte.on('click', function (e) {
            placerPoint(e.latlng.lat, e.latlng.lng);
        });

        if (btnEffacer) {
            btnEffacer.addEventListener('click', function () {
                if (marqueur) {
                    carte.removeLayer(marqueur);
                    marqueur = null;
                }
                if (champLat) champLat.value = '';
                if (champLng) champLng.value = '';
                if (etat) etat.textContent = 'Aucune position choisie (cliquez sur la carte pour placer votre point).';
            });
        }
    }

    // 2. Carte des dons disponibles (espace association)
    const zoneListe = document.getElementById('carte-liste-dons');
    if (zoneListe) {
        let dons = [];
        try {
            dons = JSON.parse(zoneListe.dataset.dons || '[]');
        } catch (e) {
            dons = [];
        }

        const maLat = parseFloat(zoneListe.dataset.maLat || '');
        const maLng = parseFloat(zoneListe.dataset.maLng || '');
        const aMaPosition = !Number.isNaN(maLat) && !Number.isNaN(maLng);

        const carte = L.map(zoneListe).setView(
            aMaPosition ? [maLat, maLng] : CENTRE_TUNISIE,
            aMaPosition ? 10 : 7
        );
        L.tileLayer(TUILES_OSM, { attribution: ATTRIBUTION_OSM, maxZoom: 19 }).addTo(carte);

        const points = [];

        if (aMaPosition) {
            const cercle = L.circleMarker([maLat, maLng], {
                radius: 8,
                color: '#1b5a8a',
                fillColor: '#1b5a8a',
                fillOpacity: 0.85
            }).addTo(carte);
            cercle.bindPopup('Votre position');
            points.push([maLat, maLng]);
        }

        dons.forEach(function (don) {
            const lat = Number(don.latitude);
            const lng = Number(don.longitude);
            if (Number.isNaN(lat) || Number.isNaN(lng)) {
                return;
            }

            const popup = document.createElement('div');
            const titre = document.createElement('strong');
            titre.textContent = don.produit + ' (' + don.quantite_kg + ' kg)';
            popup.appendChild(titre);

            const l1 = document.createElement('div');
            l1.textContent = 'Agriculteur : ' + don.agriculteur;
            popup.appendChild(l1);

            const l2 = document.createElement('div');
            l2.textContent = 'Date limite : ' + don.date_limite;
            popup.appendChild(l2);

            if (don.distance_km) {
                const l3 = document.createElement('div');
                l3.textContent = 'Distance : ' + don.distance_km + ' km';
                popup.appendChild(l3);
            }

            L.marker([lat, lng]).addTo(carte).bindPopup(popup);
            points.push([lat, lng]);
        });

        if (points.length > 1) {
            carte.fitBounds(points, { padding: [30, 30], maxZoom: 13 });
        } else if (points.length === 1) {
            carte.setView(points[0], 11);
        }
    }

    // 3. Bouton « Me localiser » (navigator.geolocation -> GET ma_lat & ma_lng)
    const btnLocaliser = document.getElementById('btn-me-localiser');
    if (btnLocaliser) {
        const messageGeo = document.getElementById('etat-localisation');
        btnLocaliser.addEventListener('click', function () {
            if (!navigator.geolocation) {
                if (messageGeo) messageGeo.textContent = "La géolocalisation n'est pas supportée par ce navigateur.";
                return;
            }
            if (messageGeo) messageGeo.textContent = 'Localisation en cours...';

            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    const champMaLat = document.getElementById('ma_lat');
                    const champMaLng = document.getElementById('ma_lng');
                    const selectTri = document.getElementById('tri');
                    const formulaire = document.getElementById('form-filtres-dons');

                    const lat = pos.coords.latitude.toFixed(6);
                    const lng = pos.coords.longitude.toFixed(6);

                    if (champMaLat && champMaLng && formulaire) {
                        champMaLat.value = lat;
                        champMaLng.value = lng;
                        if (selectTri) {
                            selectTri.value = 'distance_asc';
                        }
                        formulaire.submit();
                    } else {
                        window.location.href = 'index.php?action=don_list&tri=distance_asc&ma_lat='
                            + encodeURIComponent(lat) + '&ma_lng=' + encodeURIComponent(lng);
                    }
                },
                function () {
                    if (messageGeo) {
                        messageGeo.textContent = "Impossible d'obtenir votre position (accès refusé ou indisponible).";
                    }
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });
    }
});
