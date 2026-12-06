<?php
$prenom = $_SESSION['prenom'] ?? '';
$prenom = is_string($prenom) ? trim($prenom) : '';
$h = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>

<main class="pp-container profile-dashboard">
    <section class="profile-dashboard__hero">
        <div>
            <p class="pp-eyebrow">Votre espace élève</p>
            <h1>Bonjour<?= $prenom !== '' ? ', ' . $h($prenom) : '' ?> !</h1>
            <p>Retrouvez les supports pédagogiques partagés par les professeurs.</p>
        </div>
        <span class="profile-dashboard__hero-mark" aria-hidden="true">PP</span>
    </section>

    <section class="profile-dashboard__section" aria-labelledby="eleve-actions-title">
        <div class="profile-dashboard__section-heading">
            <div>
                <p class="pp-eyebrow">Pour progresser</p>
                <h2 id="eleve-actions-title">Vos ressources pédagogiques</h2>
            </div>
            <p>Consultez les documents disponibles pour vos apprentissages.</p>
        </div>

        <div class="profile-dashboard__grid profile-dashboard__grid--three">
            <a class="profile-dashboard__card profile-dashboard__card--featured" href="index.php?page=ressources">
                <span class="profile-dashboard__card-label">Bibliothèque</span>
                <h3>Consulter les ressources</h3>
                <p>Filtrez les supports approuvés par matière et par niveau.</p>
                <span class="profile-dashboard__card-action">Ouvrir les ressources <span aria-hidden="true">→</span></span>
            </a>
            <div class="profile-dashboard__note">
                <strong>Un conseil</strong>
                <p>Choisissez une matière dans la bibliothèque pour retrouver plus rapidement un document utile.</p>
            </div>
        </div>
    </section>
</main>
