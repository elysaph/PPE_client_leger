<?php
$prenom = $_SESSION['prenom'] ?? '';
$prenom = is_string($prenom) ? trim($prenom) : '';
$h = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>

<main class="pp-container profile-dashboard">
    <section class="profile-dashboard__hero">
        <div>
            <p class="pp-eyebrow">Votre espace professeur</p>
            <h1>Bonjour<?= $prenom !== '' ? ', ' . $h($prenom) : '' ?> !</h1>
            <p>Gérez vos demandes, partagez vos ressources et gardez votre profil à jour.</p>
        </div>
        <span class="profile-dashboard__hero-mark" aria-hidden="true">PP</span>
    </section>

    <section class="profile-dashboard__section" aria-labelledby="professeur-actions-title">
        <div class="profile-dashboard__section-heading">
            <div>
                <p class="pp-eyebrow">Votre activité</p>
                <h2 id="professeur-actions-title">Accès rapides</h2>
            </div>
            <p>Retrouvez les outils essentiels de votre espace.</p>
        </div>

        <div class="profile-dashboard__grid profile-dashboard__grid--three">
            <a class="profile-dashboard__card profile-dashboard__card--featured" href="index.php?page=demandes-seances">
                <span class="profile-dashboard__card-label">Planning</span>
                <h3>Demandes de séance</h3>
                <p>Consultez les créneaux proposés et répondez aux demandes des parents.</p>
                <span class="profile-dashboard__card-action">Gérer les demandes <span aria-hidden="true">→</span></span>
            </a>
            <a class="profile-dashboard__card" href="index.php?page=ressources">
                <span class="profile-dashboard__card-label">Pédagogie</span>
                <h3>Ressources pédagogiques</h3>
                <p>Déposez un document ou consultez les ressources disponibles.</p>
                <span class="profile-dashboard__card-action">Accéder aux ressources <span aria-hidden="true">→</span></span>
            </a>
            <a class="profile-dashboard__card" href="#localisation-title">
                <span class="profile-dashboard__card-label">Profil</span>
                <h3>Ma localisation</h3>
                <p>Vérifiez le secteur approximatif affiché sur la carte des professeurs.</p>
                <span class="profile-dashboard__card-action">Mettre à jour mon secteur <span aria-hidden="true">→</span></span>
            </a>
        </div>
    </section>

    <section class="professeur-localisation" aria-labelledby="localisation-title">
        <div class="professeur-localisation__heading">
            <p class="pp-eyebrow">Visibilité du profil</p>
            <h2 id="localisation-title">Ma localisation sur la carte</h2>
            <p>La carte affiche une position approximative calculée à partir de votre code postal. Seul ce code est transmis au service de géolocalisation.</p>
        </div>

        <?php if (isset($messageLocalisation)): ?>
            <p role="<?= !empty($erreurLocalisation) ? 'alert' : 'status' ?>">
                <?= $h($messageLocalisation) ?>
            </p>
        <?php endif; ?>

        <form action="index.php?page=localisation-professeur" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
            <label class="pp-field" for="code-postal-professeur">
                <span>Code postal (5 chiffres)</span>
                <input
                    id="code-postal-professeur"
                    type="text"
                    name="code_postal"
                    inputmode="numeric"
                    autocomplete="postal-code"
                    maxlength="5"
                    pattern="[0-9]{5}"
                    value="<?= $h(is_string($codePostalProfesseur ?? null) ? $codePostalProfesseur : '') ?>"
                    required
                >
            </label>
            <button type="submit" class="btn inscription-btn">Mettre à jour ma localisation</button>
        </form>
    </section>
</main>
