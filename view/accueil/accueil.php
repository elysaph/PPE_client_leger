<?php
$tutorSource = isset($lesProfesseurs) && is_array($lesProfesseurs) ? $lesProfesseurs : [];
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$tutors = [];
foreach ($tutorSource as $tutor) {
    if (!is_array($tutor)) {
        continue;
    }

    $latitude = $tutor['latitude'] ?? $tutor['lat'] ?? null;
    $longitude = $tutor['longitude'] ?? $tutor['lng'] ?? null;
    $tutors[] = [
        'id' => (int) ($tutor['id_utilisateur'] ?? $tutor['id'] ?? 0),
        'firstName' => trim((string) ($tutor['prenom'] ?? $tutor['first_name'] ?? '')),
        'lastName' => trim((string) ($tutor['nom'] ?? $tutor['last_name'] ?? '')),
        'subject' => trim((string) ($tutor['matiere'] ?? $tutor['subject'] ?? $tutor['specialite_nom'] ?? '')),
        'address' => trim((string) ($tutor['adresse'] ?? $tutor['address'] ?? '')),
        'postalCode' => trim((string) ($tutor['code_postal'] ?? $tutor['postal_code'] ?? $tutor['postcode'] ?? '')),
        'price' => trim((string) ($tutor['tarif'] ?? $tutor['price'] ?? '')),
        'latitude' => is_numeric($latitude) ? (float) $latitude : null,
        'longitude' => is_numeric($longitude) ? (float) $longitude : null,
    ];
}

$subjects = [];
foreach ($tutors as $tutor) {
    if ($tutor['subject'] !== '') {
        $subjects[$tutor['subject']] = $tutor['subject'];
    }
}
natcasesort($subjects);
?>

<div class="proxiprof-home">
    <?php
    $headerLinks = [
        'home' => 'index.php',
        'resources' => '../view/ressources/ressource.php',
        'login' => '../view/login/login.php',
        'signup' => 'index.php?page=inscription',
    ];
    require dirname(__DIR__) . '/commun/header.php';
    ?>

    <main>
        <section class="pp-container pp-hero">
            <span class="pp-eyebrow">Le bon accompagnement, près de chez vous</span>
            <h1>Apprendre avec le bon professeur particulier.</h1>
            <p>Explorez les professeurs autour de vous, comparez les matières et trouvez un accompagnement adapté à vos objectifs.</p>
        </section>

        <section class="pp-container" id="recherche" aria-label="Recherche de professeurs particuliers">
            <div class="pp-search-layout">
                <aside class="pp-filters">
                    <h2>Affiner la recherche</h2>
                    <p class="pp-filter-intro">Choisissez une matière et indiquez votre secteur pour repérer les professeurs disponibles.</p>

                    <label class="pp-field" for="subject-filter">
                        <span>Matière</span>
                        <select id="subject-filter">
                            <option value="">Toutes les matières</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $escape($subject); ?>"><?php echo $escape($subject); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="pp-field" for="postal-filter">
                        <span>Code postal</span>
                        <input id="postal-filter" type="text" inputmode="numeric" autocomplete="postal-code" maxlength="10" placeholder="Ex. 75011">
                    </label>

                    <button class="pp-reset" id="reset-filters" type="button">Effacer les filtres</button>
                    <p class="pp-filter-note">La recherche par code postal s’applique aux profils qui ont renseigné leur secteur.</p>
                </aside>

                <div class="pp-map-panel">
                    <div class="pp-map-heading">
                        <div>
                            <h2>Les professeurs près de chez vous</h2>
                            <p>Zoomez sur la carte et sélectionnez un repère pour voir les détails.</p>
                        </div>
                        <span class="pp-count" id="tutor-count" aria-live="polite"><?php echo count($tutors); ?> professeur<?php echo count($tutors) === 1 ? '' : 's'; ?></span>
                    </div>
                    <div class="pp-map" id="tutors-map" role="application" aria-label="Carte des professeurs particuliers"></div>
                    <div class="pp-map-empty" id="map-empty" role="status">Aucun professeur géolocalisé ne correspond à ces filtres.</div>
                </div>
            </div>
        </section>

        <section class="pp-container pp-results" aria-labelledby="results-title">
            <div class="pp-results-head">
                <h2 id="results-title">Des professeurs à découvrir</h2>
                <p id="results-summary" aria-live="polite"><?php echo count($tutors); ?> profil<?php echo count($tutors) === 1 ? '' : 's'; ?></p>
            </div>
            <div class="pp-tutor-grid" id="tutor-list">
                <?php foreach ($tutors as $tutor): ?>
                    <?php
                    $coordinatesAvailable = $tutor['latitude'] !== null
                        && $tutor['longitude'] !== null
                        && $tutor['latitude'] >= -90 && $tutor['latitude'] <= 90
                        && $tutor['longitude'] >= -180 && $tutor['longitude'] <= 180
                        && ($tutor['latitude'] != 0 || $tutor['longitude'] != 0);
                    ?>
                    <article
                        class="pp-tutor-card"
                        data-subject="<?php echo $escape($tutor['subject']); ?>"
                        data-postal="<?php echo $escape(preg_replace('/\s+/', '', $tutor['postalCode'])); ?>"
                    >
                        <span class="pp-subject"><?php echo $escape($tutor['subject'] !== '' ? $tutor['subject'] : 'Matière à préciser'); ?></span>
                        <h3><?php echo $escape(trim($tutor['firstName'] . ' ' . $tutor['lastName']) ?: 'Professeur particulier'); ?></h3>
                        <?php if ($tutor['address'] !== '' || $tutor['postalCode'] !== ''): ?>
                            <p><?php echo $escape(trim($tutor['address'] . ' ' . $tutor['postalCode'])); ?></p>
                        <?php endif; ?>
                        <?php if ($tutor['price'] !== ''): ?>
                            <p><?php echo $escape($tutor['price']); ?> € / heure</p>
                        <?php endif; ?>
                        <?php if (!$coordinatesAvailable): ?>
                            <p>Localisation précise à confirmer</p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="pp-no-results<?php echo empty($tutors) ? ' is-visible' : ''; ?>" id="no-results">
                Aucun professeur ne correspond à votre recherche. Essayez une autre matière ou un autre code postal.
            </p>
        </section>

        <section class="pp-container pp-features" aria-labelledby="features-title">
            <span class="pp-eyebrow">ProxiProf, simplement</span>
            <h2 id="features-title">Un coup de pouce pour progresser.</h2>
            <p class="pp-features-intro">ProxiProf facilite la rencontre entre les élèves et les professeurs particuliers, pour que chacun puisse trouver un accompagnement qui lui convient.</p>
            <div class="pp-feature-grid">
                <div class="pp-feature">
                    <strong>Explorez autour de vous</strong>
                    <p>Repérez les professeurs sur la carte et commencez votre recherche par matière et code postal.</p>
                </div>
                <div class="pp-feature">
                    <strong>Choisissez votre matière</strong>
                    <p>Comparez les profils et trouvez l’aide adaptée à votre niveau et à vos objectifs.</p>
                </div>
                <div class="pp-feature">
                    <strong>Progressez à votre rythme</strong>
                    <p>Organisez des séances et retrouvez des ressources pédagogiques pour accompagner vos apprentissages.</p>
                </div>
            </div>
        </section>
    </main>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const tutors = <?php
            echo json_encode($tutors, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
        ?>;
        const subjectFilter = document.getElementById('subject-filter');
        const postalFilter = document.getElementById('postal-filter');
        const tutorCards = Array.from(document.querySelectorAll('.pp-tutor-card'));
        const tutorCount = document.getElementById('tutor-count');
        const resultsSummary = document.getElementById('results-summary');
        const noResults = document.getElementById('no-results');
        const mapEmpty = document.getElementById('map-empty');
        const mapElement = document.getElementById('tutors-map');
        const markers = [];
        let map = null;

        if (typeof L !== 'undefined') {
            map = L.map(mapElement, { scrollWheelZoom: false }).setView([46.8, 2.5], 6);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
        } else {
            mapEmpty.textContent = 'La carte n’a pas pu être chargée. Vérifiez votre connexion puis réessayez.';
            mapEmpty.classList.add('is-visible');
        }

        const escapeHtml = (value) => String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

        if (map) {
            tutors.forEach((tutor, index) => {
                const lat = Number(tutor.latitude);
                const lng = Number(tutor.longitude);
                if (!Number.isFinite(lat) || !Number.isFinite(lng) || (lat === 0 && lng === 0)
                    || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
                    return;
                }

                const marker = L.marker([lat, lng]);
                const name = [tutor.firstName, tutor.lastName].filter(Boolean).join(' ') || 'Professeur particulier';
                const details = [
                    `<strong>${escapeHtml(name)}</strong>`,
                    escapeHtml(tutor.subject || 'Matière à préciser'),
                    tutor.address || tutor.postalCode
                        ? escapeHtml([tutor.address, tutor.postalCode].filter(Boolean).join(' '))
                        : '',
                    tutor.price ? `${escapeHtml(tutor.price)} € / heure` : ''
                ].filter(Boolean).join('<br>');
                marker.bindPopup(details);
                markers.push({ marker, index });
            });
        }

        const normalizePostal = (value) => value.replace(/\s+/g, '').toLowerCase();
        const applyFilters = () => {
            const subject = subjectFilter.value.toLocaleLowerCase('fr');
            const postal = normalizePostal(postalFilter.value);
            const visibleIndexes = new Set();
            let visibleCount = 0;

            tutorCards.forEach((card, index) => {
                const subjectMatches = !subject || card.dataset.subject.toLocaleLowerCase('fr') === subject;
                const tutorPostal = normalizePostal(card.dataset.postal || '');
                const postalMatches = !postal || tutorPostal.startsWith(postal);
                const visible = subjectMatches && postalMatches;
                card.hidden = !visible;
                if (visible) {
                    visibleCount += 1;
                    visibleIndexes.add(index);
                }
            });

            const countLabel = `${visibleCount} professeur${visibleCount === 1 ? '' : 's'}`;
            tutorCount.textContent = countLabel;
            resultsSummary.textContent = `${visibleCount} profil${visibleCount === 1 ? '' : 's'}`;
            noResults.classList.toggle('is-visible', visibleCount === 0);

            let visibleMarkers = 0;
            const bounds = [];
            markers.forEach(({ marker, index }) => {
                if (visibleIndexes.has(index)) {
                    marker.addTo(map);
                    bounds.push(marker.getLatLng());
                    visibleMarkers += 1;
                } else {
                    marker.remove();
                }
            });

            if (map) {
                mapEmpty.classList.toggle('is-visible', visibleMarkers === 0);
                if (bounds.length === 1) {
                    map.setView(bounds[0], 12);
                } else if (bounds.length > 1) {
                    map.fitBounds(bounds, { padding: [28, 28], maxZoom: 13 });
                } else if (visibleCount > 0) {
                    map.setView([46.8, 2.5], 6);
                }
            }
        };

        subjectFilter.addEventListener('change', applyFilters);
        postalFilter.addEventListener('input', applyFilters);
        document.getElementById('reset-filters').addEventListener('click', function () {
            subjectFilter.value = '';
            postalFilter.value = '';
            applyFilters();
        });
        applyFilters();
    });
</script>
