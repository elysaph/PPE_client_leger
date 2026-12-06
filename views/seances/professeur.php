<?php
$h = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statuts = [
    'en_attente' => 'En attente',
    'acceptee' => 'Acceptée',
    'refusee' => 'Refusée',
];
$dateEtHeure = static function ($value): string {
    if (!is_string($value) || $value === '') {
        return 'Date à confirmer';
    }

    return (new DateTimeImmutable($value, new DateTimeZone('Europe/Paris')))->format('d/m/Y à H:i');
};
?>

<main class="pp-container seances-page">
    <h1>Demandes de séance</h1>

    <?php if (isset($messageSeance)): ?>
        <p role="<?= !empty($erreurSeance) ? 'alert' : 'status' ?>"><?= $h($messageSeance) ?></p>
    <?php elseif (($_GET['decision'] ?? null) === 'ok'): ?>
        <p role="status">Votre réponse a été enregistrée.</p>
    <?php endif; ?>

    <?php if ($seances === []): ?>
        <p>Vous n’avez pas encore reçu de demande de séance.</p>
    <?php else: ?>
        <div class="seance-list">
            <?php foreach ($seances as $seance): ?>
                <article class="seance-card">
                    <div class="seance-card__heading">
                        <h2><?= $h(trim($seance['prenom_enfant'] . ' ' . $seance['nom_enfant'])) ?></h2>
                        <span class="seance-status seance-status--<?= $h($seance['statut']) ?>">
                            <?= $h($statuts[$seance['statut']] ?? $seance['statut']) ?>
                        </span>
                    </div>
                    <p>Demande de <?= $h(trim($seance['prenom_parent'] . ' ' . $seance['nom_parent'])) ?></p>
                    <p><?= $h($dateEtHeure($seance['date_debut'])) ?> – <?= $h($dateEtHeure($seance['date_fin'])) ?></p>

                    <?php if ($seance['statut'] === 'en_attente'): ?>
                        <div class="seance-actions">
                            <?php foreach (['acceptee' => 'Accepter', 'refusee' => 'Refuser'] as $decision => $libelle): ?>
                                <form action="index.php?page=decision-seance" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                                    <input type="hidden" name="id_seance" value="<?= (int) $seance['id'] ?>">
                                    <input type="hidden" name="decision" value="<?= $h($decision) ?>">
                                    <button class="btn inscription-btn" type="submit"><?= $h($libelle) ?></button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($seance['statut'] === 'acceptee'): ?>
                        <a class="btn inscription-btn" href="index.php?page=conversation-seance&amp;id=<?= (int) $seance['id'] ?>">Ouvrir la conversation</a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
