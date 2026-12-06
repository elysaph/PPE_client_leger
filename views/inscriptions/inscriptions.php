<main class="pp-container pp-signup-page">
    <section class="cu-card form-card form-card--account" aria-labelledby="signup-title">
        <h1 id="signup-title">Créer un compte</h1>

        <?php if (isset($erreurInscription)): ?>
            <p role="alert"><?php echo htmlspecialchars($erreurInscription, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php elseif (isset($erreurMatieres)): ?>
            <p role="alert"><?php echo htmlspecialchars($erreurMatieres, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php elseif (($_GET['inscription'] ?? '') === 'ok'): ?>
            <p role="status">Ton compte a été créé avec succès.</p>
        <?php endif; ?>

    <?php if (isset($_SESSION['erreur']) && is_string($_SESSION['erreur'])): ?>
        <p role="alert"><?php echo htmlspecialchars($_SESSION['erreur'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php unset($_SESSION['erreur']); ?>
    <?php endif; ?>

    <form class="stacked-form stacked-form--account" action="index.php?page=inscription" method="POST">
        <div class="form-group">
            <label for="nom">Nom</label>
            <input id="nom" type="text" name="nom" required class="form-control">
        </div>

        <div class="form-group">
            <label for="prenom">Prénom</label>
            <input id="prenom" type="text" name="prenom" required class="form-control">
        </div>

        <div class="form-group">
            <label for="mail">Adresse e-mail</label>
            <input id="mail" type="email" name="mail" required class="form-control">
        </div>

        <div class="form-group password-group">
            <label for="mdp">Mot de passe</label>
            <div class="password-wrapper">
                <input type="password" name="mdp" id="mdp" required class="form-control">
                <button id="togglePassword" class="password-toggle" type="button" aria-label="Afficher le mot de passe" aria-pressed="false">Afficher</button>
            </div>
        </div>

        <div class="form-group">
            <label for="enum_role">Je suis :</label>
            <select name="enum_role" id="enum_role" required class="form-control">
                <option value="">-- Choisissez --</option>
                <option value="parent">Un Parent</option>
                <option value="professeur">Un Professeur</option>
            </select>
        </div>

        <div id="champs-parent" class="role-fields" aria-hidden="true">
            <div class="form-group">
                <label for="profession">Profession</label>
                <input id="profession" type="text" name="profession" class="form-control" disabled required>
            </div>
        </div>

        <div id="champs-professeur" class="role-fields" aria-hidden="true">
            <div class="form-group">
                <label for="code_postal">Code postal</label>
                <input id="code_postal" type="text" name="code_postal" inputmode="numeric" autocomplete="postal-code"
                    maxlength="5" pattern="[0-9]{5}" class="form-control" disabled required>
                <small>Après validation de votre profil, la carte affichera une position approximative par code postal. Seul ce code sera transmis au service de géolocalisation.</small>
            </div>
            <div class="form-group">
                <label for="matiere">Matière enseignée</label>
                <select id="matiere" name="matiere" class="form-control" disabled required>
                    <option value="">-- Choisissez une matière --</option>
                    <?php foreach (($matieresInscription ?? []) as $matiere): ?>
                        <option value="<?= htmlspecialchars((string) $matiere, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars((string) $matiere, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="tarif">Tarif horaire (€)</label>
                <input id="tarif" type="number" name="tarif" min="0" step="0.01" class="form-control" disabled required>
            </div>
        </div>

        <input type="hidden" name="action" value="ajouter">

        <button type="submit" class="btn inscription-btn">M'inscrire</button>
    </form>

    <p class="signup-login-prompt">
        Déjà un compte ? <a href="index.php?page=connexion">Se connecter</a>
    </p>
    </section>
</main>

<script>
    const roleSelect = document.getElementById('enum_role');
    if (roleSelect) {
        const roleFields = {
            parent: document.getElementById('champs-parent'),
            professeur: document.getElementById('champs-professeur')
        };

        const afficherChampsRole = () => {
            Object.entries(roleFields).forEach(([role, section]) => {
                const active = roleSelect.value === role;
                section.classList.toggle('is-visible', active);
                section.setAttribute('aria-hidden', String(!active));
                section.querySelectorAll('input, select, textarea').forEach((field) => {
                    field.disabled = !active;
                });
            });
        };

        roleSelect.addEventListener('change', afficherChampsRole);
        const roleDemande = new URLSearchParams(window.location.search).get('role');
        if (roleDemande === 'professeur' || roleDemande === 'parent') {
            roleSelect.value = roleDemande;
        }
        afficherChampsRole();
    }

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
