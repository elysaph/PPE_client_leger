<?php
$echapper = static function ($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
};
?>

<main class="pp-container pp-signup-page">
    <section class="cu-card form-card form-card--account" aria-labelledby="modifier-enfant-title">
        <h1 id="modifier-enfant-title">Modifier les informations de mon enfant</h1>
        <p>Modifiez la tranche d’âge et le niveau scolaire de votre enfant.</p>

        <?php if (isset($erreurFormulaire)): ?>
            <p role="alert"><?= $echapper($erreurFormulaire) ?></p>
        <?php endif; ?>

        <form
            class="stacked-form stacked-form--account"
            action="index.php?page=modifier-enfant"
            method="POST"
        >
            <input type="hidden" name="csrf_token" value="<?= $echapper($csrfToken) ?>">
            <input type="hidden" name="action" value="modifier">
            <input
                type="hidden"
                name="id_utilisateur"
                value="<?= $echapper($enfant->getIdUtilisateur()) ?>"
            >

            <div class="form-group">
                <label for="tranche_age">Tranche d’âge</label>
                <input
                    id="tranche_age"
                    type="text"
                    name="tranche_age"
                    class="form-control"
                    maxlength="20"
                    value="<?= $echapper($enfant->getTrancheAge()) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="niveau">Niveau scolaire</label>
                <input
                    id="niveau"
                    type="text"
                    name="niveau"
                    class="form-control"
                    maxlength="50"
                    value="<?= $echapper($enfant->getNiveau()) ?>"
                    required
                >
            </div>

            <button type="submit" class="btn inscription-btn">
                Enregistrer les modifications
            </button>
        </form>
    </section>
</main>