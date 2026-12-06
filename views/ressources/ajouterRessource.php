<?php
$h = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>

<main class="pp-container pp-signup-page">
    <section class="cu-card form-card form-card--account" aria-labelledby="ajouter-ressource-title">
        <h1 id="ajouter-ressource-title">Déposer une ressource</h1>
        <p>Votre ressource sera visible après validation par un administrateur.</p>

        <?php if (isset($erreurRessource)): ?>
            <p role="alert"><?= $h($erreurRessource) ?></p>
        <?php endif; ?>

        <form
            class="stacked-form stacked-form--account"
            action="index.php?page=ajouter-ressource"
            method="POST"
            enctype="multipart/form-data"
        >
            <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">

            <div class="form-group">
                <label for="titre">Titre</label>
                <input id="titre" name="titre" class="form-control" maxlength="100" required
                    value="<?= $h($valeursRessource['titre'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="matiere">Matière</label>
                <input id="matiere" name="matiere" class="form-control" maxlength="50" required
                    value="<?= $h($valeursRessource['matiere'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="niveau">Niveau scolaire</label>
                <input id="niveau" name="niveau" class="form-control" maxlength="50" required
                    value="<?= $h($valeursRessource['niveau'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" maxlength="3000" rows="5"><?= $h($valeursRessource['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label for="fichier">Document (PDF, 10 Mo maximum)</label>
                <input id="fichier" type="file" name="fichier" class="form-control" accept="application/pdf,.pdf" required>
            </div>

            <button type="submit" class="btn inscription-btn">Déposer pour validation</button>
        </form>
        <p class="signup-login-prompt"><a href="index.php?page=ressources">Retour aux ressources</a></p>
    </section>
</main>
