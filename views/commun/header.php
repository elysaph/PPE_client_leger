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
                <a class="pp-header-link" href="index.php?page=annuaire">Professeurs</a>
                <a class="pp-header-link" href="index.php?page=enfants">Mes enfants</a>
                <a class="pp-header-link" href="index.php?page=mes-seances">Mes séances</a>
                <a class="pp-header-link pp-header-link--notifications" href="index.php?page=notifications">
                    <svg class="pp-notification-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Notifications</span>
                    <?php if (!empty($notificationsIndisponibles)): ?>
                        <span class="notification-badge notification-badge--error" aria-label="Notifications indisponibles">!</span>
                    <?php elseif (($nombreNotificationsNonLues ?? 0) > 0): ?>
                        <span class="notification-badge" aria-label="<?= (int) $nombreNotificationsNonLues ?> notifications non lues">
                            <?= (int) $nombreNotificationsNonLues > 99 ? '99+' : (int) $nombreNotificationsNonLues ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php elseif (($_SESSION['role'] ?? null) === 'professeur'): ?>
                <a class="pp-header-link" href="index.php?page=demandes-seances">Demandes de séance</a>
                <a class="pp-header-link pp-header-link--notifications" href="index.php?page=notifications">
                    <svg class="pp-notification-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Notifications</span>
                    <?php if (!empty($notificationsIndisponibles)): ?>
                        <span class="notification-badge notification-badge--error" aria-label="Notifications indisponibles">!</span>
                    <?php elseif (($nombreNotificationsNonLues ?? 0) > 0): ?>
                        <span class="notification-badge" aria-label="<?= (int) $nombreNotificationsNonLues ?> notifications non lues">
                            <?= (int) $nombreNotificationsNonLues > 99 ? '99+' : (int) $nombreNotificationsNonLues ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
            <?php if (isset($_SESSION['id_utilisateur'], $_SESSION['role'])): ?>
                <form class="pp-logout-form" action="index.php?page=deconnexion" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="deconnexion">
                    <button class="pp-header-link" type="submit">Déconnexion</button>
                </form>
            <?php else: ?>
                <a class="pp-header-link" href="index.php?page=connexion">Connexion</a>
                <a class="pp-header-cta" href="index.php?page=inscription">Inscription</a>
            <?php endif; ?>
        </nav>
    </header>
