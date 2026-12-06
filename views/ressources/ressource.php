<?php
$h = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$estProf = ($_SESSION['role'] ?? null) === 'professeur';
$estAdmin = ($_SESSION['role'] ?? null) === 'admin';
$idSelectionne = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$selection = null;

foreach ($ressources as $ressource) {
    if ($idSelectionne !== false && $idSelectionne !== null && (int) $ressource['id'] === $idSelectionne) {
        $selection = $ressource;
        break;
    }
}

if ($selection === null) {
    $selection = $ressources[0] ?? null;
}

$statuts = [
    'en_attente' => 'En attente de validation',
    'approuve' => 'Approuvée',
    'refuse' => 'Refusée',
];
?>

<div class="pp-container barre-haut">
    <?php if ($estProf): ?>
        <a class="bouton-gris" href="index.php?page=ajouter-ressource">Ajouter une ressource</a>
        <span class="profil"><?= $h($_SESSION['prenom'] ?? 'Professeur') ?></span>
    <?php endif; ?>
</div>

<main class="pp-container page-ressources">
    <section class="cadre">
        <h1><?= $estAdmin ? 'Validation des ressources' : 'Ressources pédagogiques' ?></h1>

        <?php if (($_GET['ajout'] ?? null) === 'en_attente'): ?>
            <p role="status">La ressource a été déposée et sera visible après validation par un administrateur.</p>
        <?php endif; ?>
        <?php if (($_GET['validation'] ?? null) === 'ok'): ?>
            <p role="status">La décision de validation a été enregistrée.</p>
        <?php endif; ?>
        <?php if (isset($_GET['erreur'])): ?>
            <p role="alert">L’action n’a pas pu être effectuée. Rechargez la page et réessayez.</p>
        <?php endif; ?>
        <?php if (isset($erreurRessource)): ?>
            <p role="alert"><?= $h($erreurRessource) ?></p>
        <?php endif; ?>

        <div class="colonnes">
            <aside class="liste">
                <form method="get" action="index.php">
                    <input type="hidden" name="page" value="ressources">
                    <label class="sr-only" for="filtre-matiere">Filtrer par matière</label>
                    <select id="filtre-matiere" name="matiere" onchange="this.form.submit()">
                        <option value="">Toutes les matières</option>
                        <?php foreach ($matieres as $matiere): ?>
                            <option value="<?= $h($matiere) ?>" <?= $matiere === $matiereChoisie ? 'selected' : '' ?>>
                                <?= $h($matiere) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>

                <?php foreach ($ressources as $ressource): ?>
                    <a
                        class="carte <?= $selection && (int) $ressource['id'] === (int) $selection['id'] ? 'actif' : '' ?>"
                        href="index.php?page=ressources&amp;id=<?= (int) $ressource['id'] ?>&amp;matiere=<?= urlencode($matiereChoisie) ?>"
                    >
                        <strong><?= $h($ressource['titre']) ?></strong>
                        <span><?= $h($ressource['matiere'] ?? 'Matière non définie') ?> — <?= $h($ressource['niveau'] ?? '') ?></span>
                        <?php if ($estAdmin || ($estProf && (int) $ressource['id_professeur'] === (int) ($_SESSION['id_utilisateur'] ?? 0))): ?>
                            <span><?= $h($statuts[$ressource['statut']] ?? $ressource['statut']) ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </aside>

            <div class="separateur"></div>

            <article class="detail">
                <?php if ($selection === null): ?>
                    <p>Aucune ressource ne correspond à ce filtre.</p>
                <?php else: ?>
                    <h2><?= $h($selection['titre']) ?></h2>
                    <p class="meta">
                        <?= $h($selection['matiere'] ?? 'Matière non définie') ?>
                        <?php if (!empty($selection['niveau'])): ?> — <?= $h($selection['niveau']) ?><?php endif; ?><br>
                        Par <?= $h(trim(($selection['prenom'] ?? '') . ' ' . ($selection['nom'] ?? ''))) ?>,
                        le <?= $h(date('d/m/Y', strtotime((string) $selection['date']))) ?>
                    </p>
                    <?php if (!empty($selection['description'])): ?>
                        <p><?= nl2br($h($selection['description'])) ?></p>
                    <?php endif; ?>

                    <?php if ($estAdmin && $selection['statut'] === 'en_attente'): ?>
                        <div class="ressource-review-actions">
                            <?php foreach (['approuve' => 'Approuver', 'refuse' => 'Refuser'] as $statut => $libelle): ?>
                                <form action="index.php?page=valider-ressource" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                                    <input type="hidden" name="id_ressource" value="<?= (int) $selection['id'] ?>">
                                    <input type="hidden" name="statut" value="<?= $h($statut) ?>">
                                    <button class="btn inscription-btn" type="submit"><?= $h($libelle) ?></button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif (
                        $selection['statut'] === 'approuve'
                        || ($estAdmin && $selection['statut'] === 'en_attente')
                    ): ?>
                        <a class="bouton-gris telecharger" href="index.php?page=telecharger-ressource&amp;id=<?= (int) $selection['id'] ?>">
                            Télécharger le PDF
                        </a>
                    <?php elseif ($estProf && (int) $selection['id_professeur'] === (int) ($_SESSION['id_utilisateur'] ?? 0)): ?>
                        <p role="status">Cette ressource est en attente de validation.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </article>
        </div>

        <?php if (!$estAdmin): ?>
            <p class="note">Les nouvelles ressources sont publiées après validation par un administrateur.</p>
        <?php endif; ?>
    </section>
</main>
