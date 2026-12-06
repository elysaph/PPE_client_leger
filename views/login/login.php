<main class="pp-container pp-signup-page">
  <section class="cu-card form-card form-card--account" aria-labelledby="login-title">
    <h1 id="login-title">Se connecter</h1>

    <?php if (isset($_SESSION['erreur']) && is_string($_SESSION['erreur'])): ?>
      <p role="alert"><?php echo htmlspecialchars($_SESSION['erreur'], ENT_QUOTES, 'UTF-8'); ?></p>
      <?php unset($_SESSION['erreur']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['messageSucces']) && is_string($_SESSION['messageSucces'])): ?>
      <p role="status"><?php echo htmlspecialchars($_SESSION['messageSucces'], ENT_QUOTES, 'UTF-8'); ?></p>
      <?php unset($_SESSION['messageSucces']); ?>
    <?php endif; ?>

    <form class="stacked-form stacked-form--account" action="index.php?page=connexion" method="POST">
      <div class="form-group">
        <label for="email">Adresse e-mail</label>
        <input id="email" type="email" name="email" required class="form-control">
      </div>

      <div class="form-group password-group">
        <label for="password">Mot de passe</label>
        <div class="password-wrapper">
          <input id="password" type="password" name="mdp" required class="form-control">
          <button id="togglePassword" class="password-toggle" type="button" aria-label="Afficher le mot de passe" aria-pressed="false">Afficher</button>
        </div>
      </div>

      <input type="hidden" name="action" value="connexion">
      <button type="submit" name="valider" class="btn inscription-btn">Se connecter</button>
    </form>

    <p class="signup-login-prompt">
      Pas encore de compte ? <a href="index.php?page=inscription">S'inscrire</a>
    </p>
  </section>
</main>

<script>
  const togglePassword = document.getElementById('togglePassword');
  const passwordInput = document.getElementById('password');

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