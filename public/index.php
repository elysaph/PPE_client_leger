<?php

declare(strict_types=1);

session_start();

$projectRoot = dirname(__DIR__);
$requestedPage = $_GET['page'] ?? 'accueil';
$requestedPage = is_string($requestedPage) ? $requestedPage : '';
$pageView = null;

switch ($requestedPage) {
    case 'accueil':
    case 'homepage':
        $pageTitle = 'Accueil';
        $roleAccueil = [
            'parent' => $projectRoot . '/view/accueil/accueil_parent.php',
            'professeur' => $projectRoot . '/view/accueil/accueil_professeur.php',
        ];
        $role = $_SESSION['role'] ?? null;

        if (is_string($role) && isset($roleAccueil[$role])) {
            $pageView = $roleAccueil[$role];
        } else {
            require $projectRoot . '/controller/accueil/accueil.php';
            $pageView = $projectRoot . '/view/accueil/accueil.php';
        }
        break;

    case 'annuaire':
        $pageTitle = 'Accueil';
        require $projectRoot . '/controller/accueil/accueil.php';
        $pageView = $projectRoot . '/view/accueil/accueil.php';
        break;

    case 'inscription':
        $pageTitle = 'Inscription';
        require $projectRoot . '/controller/inscriptions/inscription.php';
        $pageView = $projectRoot . '/view/inscriptions/inscriptions.php';
        break;

    case 'connexion':
        $pageTitle = 'Connexion';
        require $projectRoot . '/controller/login/login.php';
        $pageView = $projectRoot . '/view/login/login.php';
        break;

    case 'deconnexion':
        require $projectRoot . '/controller/login/logout.php';
        exit;

    default:
        http_response_code(404);
        $pageTitle = 'Page introuvable';
}

require $projectRoot . '/view/commun/header.php';

if ($pageView !== null) {
    require $pageView;
} else {
    ?>
    <main class="pp-container">
        <h1>Page introuvable</h1>
        <p>La page demandée n'existe pas.</p>
        <a href="index.php?page=accueil">Retour à l'accueil</a>
    </main>
    <?php
}

require $projectRoot . '/view/commun/footer.php';
