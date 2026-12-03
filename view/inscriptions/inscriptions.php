<div class="cu-card form-card form-card--account">
    <h2>Créer un compte</h2>

    <form class="stacked-form stacked-form--account" action="index.php?page=inscription" method="POST">
        <!-- Champs communs au parent et au professeur -->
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
                <span id="togglePassword">
                    <i class="bi bi-eye-slash" id="eyeIcon"></i>
                </span>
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

        <!-- Champs spécifiques au parent -->
        <div id="champs-parent" class="role-fields" style="display: none;" aria-hidden="true">
            <div class="form-group">
                <label for="profession">Profession</label>
                <input id="profession" type="text" name="profession" class="form-control" disabled required>
            </div>
        </div>

        <!-- Champs spécifiques au professeur -->
        <div id="champs-professeur" class="role-fields" style="display: none;" aria-hidden="true">
            <div class="form-group">
                <label for="adresse">Adresse</label>
                <input id="adresse" type="text" name="adresse" class="form-control" disabled required>
            </div>
            <div class="form-group">
                <label for="matiere">Matière enseignée</label>
                <input id="matiere" type="text" name="matiere" class="form-control" disabled required>
            </div>
            <div class="form-group">
                <label for="tarif">Tarif horaire (€)</label>
                <input id="tarif" type="number" name="tarif" min="0" step="0.01" class="form-control" disabled required>
            </div>
        </div>

        <input type="hidden" name="action" value="ajouter">

        <button type="submit" class="btn inscription-btn">M'inscrire</button>
    </form>
<!-- Affichage conditionnel des champs selon le rôle sélectionné et visibilité du mot de passe -->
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
                section.style.display = active ? 'block' : 'none';
                section.setAttribute('aria-hidden', String(!active));
                section.querySelectorAll('input').forEach((input) => {
                    input.disabled = !active;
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
    const eyeIcon = document.getElementById('eyeIcon');

    if (togglePassword && passwordInput && eyeIcon) {
        togglePassword.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);

            eyeIcon.classList.toggle('bi-eye');
            eyeIcon.classList.toggle('bi-eye-slash');
        });
    }
</script>

    <p style="margin-top: 20px; text-align: center;">
        Déjà un compte ? <a href="index.php?page=connexion">Se connecter</a>
    </p>
</div>
