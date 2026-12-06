<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Accès refusé');
}

$prenom = $_SESSION['prenom'] ?? '';
$prenom = is_string($prenom) ? trim($prenom) : '';
$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<main class="pp-container profile-dashboard">
    <section class="profile-dashboard__hero">
        <div>
            <p class="pp-eyebrow">Votre espace administrateur</p>
            <h1>Bonjour<?= $prenom !== '' ? ', ' . $h($prenom) : '' ?> !</h1>
            <p>Suivez les comptes et les contenus partagés sur la plateforme.</p>
        </div>
        <span class="profile-dashboard__hero-mark" aria-hidden="true">PP</span>
    </section>

    <section class="profile-dashboard__section" aria-labelledby="admin-actions-title">
        <div class="profile-dashboard__section-heading">
            <div>
                <p class="pp-eyebrow">Administration</p>
                <h2 id="admin-actions-title">Choisissez une rubrique</h2>
            </div>
            <p>Les actions de gestion sont regroupées ci-dessous.</p>
        </div>

        <nav class="profile-dashboard__grid" aria-label="Gestion de l'administration">
            <a class="profile-dashboard__card profile-dashboard__card--featured" href="index.php?page=professeurs">
                <span class="profile-dashboard__card-label">Comptes</span>
                <h3>Gérer les professeurs</h3>
                <p>Consultez les profils et validez les inscriptions en attente.</p>
                <span class="profile-dashboard__card-action">Voir les professeurs <span aria-hidden="true">→</span></span>
            </a>
            <a class="profile-dashboard__card" href="index.php?page=parents">
                <span class="profile-dashboard__card-label">Comptes</span>
                <h3>Gérer les parents</h3>
                <p>Consultez les comptes des parents.</p>
                <span class="profile-dashboard__card-action">Voir les parents <span aria-hidden="true">→</span></span>
            </a>
            <a class="profile-dashboard__card" href="index.php?page=eleves">
                <span class="profile-dashboard__card-label">Comptes</span>
                <h3>Gérer les élèves</h3>
                <p>Consultez les comptes des élèves.</p>
                <span class="profile-dashboard__card-action">Voir les élèves <span aria-hidden="true">→</span></span>
            </a>
            <a class="profile-dashboard__card" href="index.php?page=ressources">
                <span class="profile-dashboard__card-label">Contenus</span>
                <h3>Approuver les ressources</h3>
                <p>Vérifiez les documents déposés avant leur publication.</p>
                <span class="profile-dashboard__card-action">Gérer les ressources <span aria-hidden="true">→</span></span>
            </a>
        </nav>
    </section>
</main>