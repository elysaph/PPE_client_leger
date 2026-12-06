<main class="pp-container">
    <h1>Accès refusé</h1>
    <p role="alert"><?= htmlspecialchars($erreurRessource ?? 'Vous n’avez pas accès à cette page.', ENT_QUOTES, 'UTF-8') ?></p>
    <a class="pp-header-link" href="index.php?page=accueil">Retour à l’accueil</a>
</main>
