<?php
$h = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$seance = $conversation['seance'];
$messages = $conversation['messages'];
$estParent = ($_SESSION['role'] ?? null) === 'parent';
$nomAutreParticipant = $estParent
    ? trim($seance['prenom_professeur'] . ' ' . $seance['nom_professeur'])
    : trim($seance['prenom_parent'] . ' ' . $seance['nom_parent']);
$dateEtHeure = static function ($value): string {
    if (!is_string($value) || $value === '') {
        return 'Date à confirmer';
    }

    return (new DateTimeImmutable($value, new DateTimeZone('Europe/Paris')))->format('d/m/Y à H:i');
};
?>

<main class="pp-container seances-page">
    <div class="conversation-panel">
        <p class="conversation-panel__back">
            <a href="index.php?page=<?= $estParent ? 'mes-seances' : 'demandes-seances' ?>">Retour aux séances</a>
        </p>
        <header class="conversation-panel__heading">
            <p class="pp-eyebrow">Séance confirmée</p>
            <h1>Conversation avec <?= $h($nomAutreParticipant) ?></h1>
            <p>Pour <?= $h(trim($seance['prenom_enfant'] . ' ' . $seance['nom_enfant'])) ?> —
                <?= $h($dateEtHeure($seance['date_debut'])) ?> à <?= $h($dateEtHeure($seance['date_fin'])) ?>
            </p>
        </header>

        <?php if (($_GET['message'] ?? null) === 'envoye'): ?>
            <p role="status">Votre message a été envoyé.</p>
        <?php elseif (isset($erreurConversation)): ?>
            <p role="alert"><?= $h($erreurConversation) ?></p>
        <?php elseif (isset($_GET['erreur'])): ?>
            <p role="alert">Le message n’a pas pu être envoyé. Vérifiez le contenu et réessayez.</p>
        <?php endif; ?>

        <section class="message-list" aria-label="Messages de la séance">
            <?php if ($messages === []): ?>
                <p>Aucun message pour le moment. Vous pouvez commencer la conversation.</p>
            <?php else: ?>
                <?php foreach ($messages as $message): ?>
                    <?php $estMonMessage = (int) $message['id_expediteur'] === (int) ($_SESSION['id_utilisateur'] ?? 0); ?>
                    <article class="message <?= $estMonMessage ? 'message--mine' : '' ?>">
                        <div class="message__heading">
                            <strong><?= $h(trim($message['prenom'] . ' ' . $message['nom'])) ?></strong>
                            <time datetime="<?= $h(str_replace(' ', 'T', $message['date_envoi'])) ?>">
                                <?= $h($dateEtHeure($message['date_envoi'])) ?>
                            </time>
                        </div>
                        <p><?= nl2br($h($message['contenu'])) ?></p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <form class="message-form" action="index.php?page=conversation-seance" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
            <input type="hidden" name="id_seance" value="<?= (int) $seance['id'] ?>">
            <label class="pp-field" for="contenu-message">
                <span>Votre message</span>
                <textarea id="contenu-message" name="contenu" maxlength="2000" rows="4" required></textarea>
            </label>
            <button type="submit" class="btn inscription-btn">Envoyer</button>
        </form>
    </div>
</main>
