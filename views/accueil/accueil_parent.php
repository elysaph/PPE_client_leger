<?php
$prenom = $_SESSION['prenom'] ?? '';
$prenom = is_string($prenom) ? trim($prenom) : '';
$h = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>

<main class="pp-container profile-dashboard">
    <section class="profile-dashboard__hero">
        <div>
            <p class="pp-eyebrow">Votre espace parent</p>
            <h1>Bonjour<?= $prenom !== '' ? ', ' . $h($prenom) : '' ?> !</h1>
            <p>Organisez l’accompagnement scolaire de votre famille depuis un seul endroit.</p>
        </div>
        <span class="profile-dashboard__hero-mark" aria-hidden="true">PP</span>
    </section>

    <section class="profile-dashboard__section" aria-labelledby="parent-actions-title">
        <div class="profile-dashboard__section-heading">
            <div>
                <p class="pp-eyebrow">Pour commencer</p>
                <h2 id="parent-actions-title">Que souhaitez-vous faire ?</h2>
            </div>
            <p>Choisissez une rubrique pour continuer.</p>
        </div>

        <div class="profile-dashboard__grid">
            <a class="profile-dashboard__card profile-dashboard__card--featured" href="index.php?page=annuaire">
                <span class="profile-dashboard__card-label">Recherche</span>
                <h3>Trouver un professeur</h3>
                <p>Explorez les profils, les matières et les secteurs sur la carte.</p>
                <span class="profile-dashboard__card-action">Voir les professeurs <span aria-hidden="true">→</span></span>
            </a>
            <a class="profile-dashboard__card" href="index.php?page=enfants">
                <span class="profile-dashboard__card-label">Famille</span>
                <h3>Mes enfants</h3>
                <p>Ajoutez ou mettez à jour les profils des enfants de votre compte.</p>
                <span class="profile-dashboard__card-action">Gérer les profils <span aria-hidden="true">→</span></span>
            </a>
            <a class="profile-dashboard__card" href="index.php?page=mes-seances">
                <span class="profile-dashboard__card-label">Planning</span>
                <h3>Mes séances</h3>
                <p>Suivez les réponses des professeurs et retrouvez vos conversations.</p>
                <span class="profile-dashboard__card-action">Consulter les séances <span aria-hidden="true">→</span></span>
            </a>
            <a class="profile-dashboard__card" href="index.php?page=ressources">
                <span class="profile-dashboard__card-label">Pédagogie</span>
                <h3>Ressources</h3>
                <p>Parcourez les documents pédagogiques disponibles sur la plateforme.</p>
                <span class="profile-dashboard__card-action">Voir les ressources <span aria-hidden="true">→</span></span>
            </a>
        </div>
    </section>
</main>
