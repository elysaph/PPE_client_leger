<?php
$documentTitle = isset($pageTitle) && is_string($pageTitle) ? $pageTitle : 'ProxiProf';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Trouvez un professeur particulier près de chez vous avec ProxiProf.">
    <title><?php echo htmlspecialchars($documentTitle, ENT_QUOTES, 'UTF-8'); ?> - ProxiProf</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../views/style.css?v=<?= filemtime(__DIR__ . '/../style.css') ?>">
</head>

<body>
    <header class="pp-container pp-header">
        <a class="pp-brand" href="index.php?page=accueil" aria-label="ProxiProf, accueil">Proxi<span>Prof</span></a>
        <nav class="pp-nav" aria-label="Navigation principale">
            <a class="pp-header-link" href="index.php?page=ressources">Ressources</a>
            <?php if (($_SESSION['role'] ?? null) === 'parent'): ?>
                <a class="pp-header-link" href="index.php?page=enfants">Mes enfants</a>
            <?php endif; ?>
            <a class="pp-header-link" href="index.php?page=connexion">Connexion</a>
            <a class="pp-header-cta" href="index.php?page=inscription">Inscription</a>
        </nav>
    </header>
