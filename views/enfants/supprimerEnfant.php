<?php
$echapper = static function ($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
};
?>

<main class="pp-container pp-signup-page">
    <section class="cu-card form-card form-card--account" aria-labelledby="supprimer-enfant-title">
        <h1 id="supprimer-enfant-title">Confirmer la suppression</h1>
        <p>Cette action supprimera définitivement le compte et le profil de cet enfant.</p>

        <dl>
            <dt>Identifiant</dt>
            <dd><?= $echapper($enfant->getIdUtilisateur()) ?></dd>
            <dt>Tranche d’âge</dt>
            <dd><?= $echapper($enfant->getTrancheAge()) ?></dd>
            <dt>Niveau scolaire</dt>
            <dd><?= $echapper($enfant->getNiveau()) ?></dd>
        </dl>

        <form action="index.php?page=supprimer-enfant" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $echapper($csrfToken) ?>">
            <input
                type="hidden"
                name="id_utilisateur"
                value="<?= $echapper($enfant->getIdUtilisateur()) ?>"
            >
            <button type="submit" class="btn inscription-btn">Supprimer définitivement</button>
            <a class="bouton-gris" href="index.php?page=enfants">Annuler</a>
        </form>
    </section>
</main>