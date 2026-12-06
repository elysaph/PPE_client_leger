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
    <h1>Mes séances</h1>

    <?php if (isset($messageSeance)): ?>
        <p role="<?= !empty($erreurSeance) ? 'alert' : 'status' ?>"><?= $h($messageSeance) ?></p>
    <?php elseif (($_GET['demande'] ?? null) === 'envoyee'): ?>
        <p role="status">Votre demande a été envoyée au professeur.</p>
    <?php endif; ?>

    <p><a class="btn inscription-btn" href="index.php?page=annuaire">Trouver un professeur</a></p>

    <?php if ($seances === []): ?>
        <p>Vous n’avez pas encore demandé de séance.</p>
    <?php else: ?>
        <div class="seance-list">
            <?php foreach ($seances as $seance): ?>
                <article class="seance-card" id="seance-<?= (int) $seance['id'] ?>">
                    <div class="seance-card__heading">
                        <h2><?= $h(trim($seance['prenom_professeur'] . ' ' . $seance['nom_professeur'])) ?></h2>
                        <span class="seance-status seance-status--<?= $h($seance['statut']) ?>">
                            <?= $h($statuts[$seance['statut']] ?? $seance['statut']) ?>
                        </span>
                    </div>
                    <p>Pour <?= $h(trim($seance['prenom_enfant'] . ' ' . $seance['nom_enfant'])) ?></p>
                    <p><?= $h($dateEtHeure($seance['date_debut'])) ?> – <?= $h($dateEtHeure($seance['date_fin'])) ?></p>
                    <?php if ($seance['statut'] === 'acceptee'): ?>
                        <a class="btn inscription-btn" href="index.php?page=conversation-seance&amp;id=<?= (int) $seance['id'] ?>">Ouvrir la conversation</a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
