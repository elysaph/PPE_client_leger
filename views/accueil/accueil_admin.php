<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Accès refusé');
}

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<main class="admin">
    <h1>Espace admin</h1>
    <p class="salut">Bonjour, <?= $h($_SESSION['nom'] ?? '') ?></p>

    <ul>
        <li>
            <a href="index.php?page=professeurs">
                <strong>Gérer les professeurs</strong>
                <span>Valider les nouveaux profils avant leur apparition sur la carte.</span>
            </a>
        </li>
        <li>
            <a href="index.php?page=parents">
                <strong>Gérer les parents</strong>
                <span>Consulter et modifier les comptes des parents.</span>
            </a>
        </li>
        <li>
            <a href="index.php?page=eleves">
                <strong>Gérer les élèves</strong>
                <span>Consulter et modifier les comptes des élèves.</span>
            </a>
        </li>
        <li>
            <a href="index.php?page=ressources">
                <strong>Approuver les ressources</strong>
                <span>Vérifier les documents déposés avant leur publication.</span>
            </a>
        </li>
    </ul>
</main>