<?php
$h = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>

<main class="pp-container seances-page">
    <h1>Demander une séance</h1>
    <p>
        Avec <?= $h(trim(($professeur['prenom'] ?? '') . ' ' . ($professeur['nom'] ?? ''))) ?>
        <?php if (!empty($professeur['matieres'])): ?> — <?= $h($professeur['matieres']) ?><?php endif; ?>
    </p>
    <p>Votre demande reste en attente jusqu’à ce que le professeur réponde. Une conversation privée sera disponible après acceptation.</p>

    <?php if (isset($erreurDemande)): ?>
        <p role="alert"><?= $h($erreurDemande) ?></p>
    <?php endif; ?>

    <?php if ($enfants === []): ?>
        <p>Ajoutez d’abord un enfant à votre compte pour demander une séance.</p>
        <a class="btn inscription-btn" href="index.php?page=ajouter-enfant">Ajouter un enfant</a>
    <?php else: ?>
        <form class="seance-form" action="index.php?page=demander-seance" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
            <input type="hidden" name="id_professeur" value="<?= (int) $professeur['id'] ?>">

            <label class="pp-field" for="id-enfant">
                <span>Enfant</span>
                <select id="id-enfant" name="id_enfant" required>
                    <option value="">Choisir un enfant</option>
                    <?php foreach ($enfants as $enfant): ?>
                        <option value="<?= (int) $enfant['id'] ?>" <?= (int) ($idEnfantChoisi ?? 0) === (int) $enfant['id'] ? 'selected' : '' ?>>
                            <?= $h(trim($enfant['prenom'] . ' ' . $enfant['nom'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="pp-field" for="date-debut">
                <span>Début souhaité</span>
                <input id="date-debut" type="datetime-local" name="date_debut" min="<?= $h($minimumDateTime) ?>" value="<?= $h($dateDebutChoisie ?? '') ?>" required>
            </label>

            <label class="pp-field" for="date-fin">
                <span>Fin souhaitée</span>
                <input id="date-fin" type="datetime-local" name="date_fin" min="<?= $h($minimumDateTime) ?>" value="<?= $h($dateFinChoisie ?? '') ?>" required>
            </label>

            <button type="submit" class="btn inscription-btn">Envoyer la demande</button>
        </form>
    <?php endif; ?>

    <p><a href="index.php?page=annuaire">Retour à la recherche de professeurs</a></p>
</main>
