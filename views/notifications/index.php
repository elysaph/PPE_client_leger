<?php
$h = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$libelles = [
    'seance_acceptee' => [
        'titre' => 'Séance acceptée',
        'message' => 'Le professeur a accepté votre demande de séance.',
        'action' => 'Voir la séance',
    ],
    'seance_refusee' => [
        'titre' => 'Séance refusée',
        'message' => 'Le professeur a refusé votre demande de séance.',
        'action' => 'Voir la demande',
    ],
    'nouveau_message' => [
        'titre' => 'Nouveau message',
        'message' => 'Vous avez reçu un nouveau message concernant une séance.',
        'action' => 'Ouvrir la conversation',
    ],
];
$dateEtHeure = static function ($value): string {
    if (!is_string($value) || $value === '') {
        return '';
    }

    return (new DateTimeImmutable($value, new DateTimeZone('Europe/Paris')))->format('d/m/Y à H:i');
};
?>

<main class="pp-container notification-page">
    <header class="notification-page__heading">
        <p class="pp-eyebrow">Votre espace</p>
        <h1>Notifications</h1>
        <p>Retrouvez ici les réponses à vos demandes de séance et les nouveaux messages.</p>
    </header>

    <?php if (isset($erreurNotificationsPage)): ?>
        <p role="alert"><?= $h($erreurNotificationsPage) ?></p>
    <?php elseif (isset($_GET['erreur'])): ?>
        <p role="alert">Cette notification n’a pas pu être ouverte. Rechargez la page et réessayez.</p>
    <?php endif; ?>

    <?php if (!isset($erreurNotificationsPage)): ?>
        <?php if ($notifications === []): ?>
            <div class="notification-empty">
                <h2>Tout est à jour</h2>
                <p>Vous n’avez pas encore de notification.</p>
            </div>
        <?php else: ?>
            <div class="notification-list">
                <?php foreach ($notifications as $notification): ?>
                    <?php
                    $type = $notification['type'];
                    $libelle = $libelles[$type] ?? [
                        'titre' => 'Notification',
                        'message' => 'Un nouvel événement est disponible pour cette séance.',
                        'action' => 'Voir la séance',
                    ];
                    $estLue = (int) $notification['lue'] === 1;
                    ?>
                    <article class="notification-card<?= $estLue ? '' : ' notification-card--unread' ?>">
                        <div class="notification-card__content">
                            <div class="notification-card__heading">
                                <h2><?= $h($libelle['titre']) ?></h2>
                                <?php if (!$estLue): ?>
                                    <span class="notification-unread-label">Non lue</span>
                                <?php endif; ?>
                            </div>
                            <p><?= $h($libelle['message']) ?></p>
                            <time datetime="<?= $h(str_replace(' ', 'T', $notification['date_creation'])) ?>">
                                <?= $h($dateEtHeure($notification['date_creation'])) ?>
                            </time>
                        </div>
                        <form action="index.php?page=marquer-notification-lue" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                            <input type="hidden" name="id_notification" value="<?= (int) $notification['id'] ?>">
                            <button class="btn inscription-btn" type="submit"><?= $h($libelle['action']) ?></button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>
