<?php
$echapper = static function ($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
};
$valeursFormulaire = $valeursFormulaire ?? [];
?>

<main class="pp-container pp-signup-page">
    <section class="cu-card form-card form-card--account" aria-labelledby="ajouter-enfant-title">
        <h1 id="ajouter-enfant-title">Ajouter un enfant</h1>
        <p>Créez son compte et associez-le à votre espace parent.</p>

        <?php if (isset($erreurFormulaire)): ?>
            <p role="alert"><?= $echapper($erreurFormulaire) ?></p>
        <?php endif; ?>

        <form
            class="stacked-form stacked-form--account"
            action="index.php?page=ajouter-enfant"
            method="POST"
        >
            <input type="hidden" name="csrf_token" value="<?= $echapper($csrfToken) ?>">

            <div class="form-group">
                <label for="prenom">Prénom</label>
                <input
                    id="prenom"
                    type="text"
                    name="prenom"
                    class="form-control"
                    maxlength="50"
                    value="<?= $echapper($valeursFormulaire['prenom'] ?? '') ?>"
                    autocomplete="given-name"
                    required
                >
            </div>

            <div class="form-group">
                <label for="nom">Nom</label>
                <input
                    id="nom"
                    type="text"
                    name="nom"
                    class="form-control"
                    maxlength="50"
                    value="<?= $echapper($valeursFormulaire['nom'] ?? '') ?>"
                    autocomplete="family-name"
                    required
                >
            </div>

            <div class="form-group">
                <label for="mail">Adresse e-mail de l’enfant</label>
                <input
                    id="mail"
                    type="email"
                    name="mail"
                    class="form-control"
                    maxlength="255"
                    value="<?= $echapper($valeursFormulaire['mail'] ?? '') ?>"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="form-group password-group">
                <label for="mdp">Mot de passe du compte enfant</label>
                <div class="password-wrapper">
                    <input
                        id="mdp"
                        type="password"
                        name="mdp"
                        class="form-control"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >
                    <button
                        id="togglePassword"
                        class="password-toggle"
                        type="button"
                        aria-label="Afficher le mot de passe"
                        aria-pressed="false"
                    >Afficher</button>
                </div>
            </div>

            <div class="form-group">
                <label for="tranche_age">Tranche d’âge</label>
                <input
                    id="tranche_age"
                    type="text"
                    name="tranche_age"
                    class="form-control"
                    maxlength="20"
                    value="<?= $echapper($valeursFormulaire['tranche_age'] ?? '') ?>"
                    placeholder="Ex. 6-8 ans"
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
                    value="<?= $echapper($valeursFormulaire['niveau'] ?? '') ?>"
                    placeholder="Ex. CE2"
                    required
                >
            </div>

            <button type="submit" class="btn inscription-btn">Créer le compte enfant</button>
        </form>
    </section>
</main>

<script>
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('mdp');

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function () {
            const passwordVisible = passwordInput.type === 'password';
            passwordInput.type = passwordVisible ? 'text' : 'password';
            togglePassword.textContent = passwordVisible ? 'Masquer' : 'Afficher';
            togglePassword.setAttribute('aria-label', `${passwordVisible ? 'Masquer' : 'Afficher'} le mot de passe`);
            togglePassword.setAttribute('aria-pressed', String(passwordVisible));
        });
    }
</script>