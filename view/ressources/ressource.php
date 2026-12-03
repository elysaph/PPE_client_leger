<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

$estProf = isset($_SESSION['role']) && $_SESSION['role'] === 'professeur';
$h = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$ressources = [
  ['id' => 1, 'titre' => 'Fiche : les fractions', 'matiere' => 'Mathématiques', 'niveau' => 'Primaire',
   'description' => 'Rappel de cours et dix exercices corrigés.', 'auteur' => 'Camille Martin', 'date' => '2026-12-01'],
  ['id' => 2, 'titre' => 'Les temps du passé', 'matiere' => 'Français', 'niveau' => 'Collège',
   'description' => 'Tableau de conjugaison et exercices.', 'auteur' => 'Hugo Bernard', 'date' => '2026-11-28'],
  ['id' => 3, 'titre' => 'Vocabulaire : la maison', 'matiere' => 'Anglais', 'niveau' => 'Primaire',
   'description' => 'Liste de mots illustrée.', 'auteur' => 'Sofia Lopez', 'date' => '2026-11-20'],
  ['id' => 4, 'titre' => 'Équations du premier degré', 'matiere' => 'Mathématiques', 'niveau' => 'Collège',
   'description' => 'Méthode pas à pas et exercices.', 'auteur' => 'Camille Martin', 'date' => '2026-11-15'],
];

$matieres = array_values(array_unique(array_column($ressources, 'matiere')));
$matiereChoisie = $_GET['matiere'] ?? '';
$liste = array_values(array_filter($ressources, fn($r) => $matiereChoisie === '' || $r['matiere'] === $matiereChoisie));
$idChoisi = (int) ($_GET['id'] ?? 0);
$selection = $liste[0] ?? null;
foreach ($liste as $r) { if ($r['id'] === $idChoisi) { $selection = $r; } }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ressources pédagogiques | ProxiProf</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body>
<?php
$headerLinks = [
  'home' => '../../public/index.php',
  'resources' => 'ressource.php',
  'login' => '../login/login.php',
  'signup' => '../../public/index.php?page=inscription',
];
include __DIR__ . '/../commun/header.php';
?>

<div class="barre-haut">
  <?php if ($estProf): ?>
    <a class="bouton-gris" href="ajouterRessource.php">Ajouter</a>
    <span class="profil"><?= $h($_SESSION['prenom'] ?? 'Prof') ?></span>
  <?php endif; ?>
</div>

<main class="page-ressources">
  <section class="cadre">
    <h1>Nos articles et matériaux</h1>

    <div class="colonnes">
      <aside class="liste">
        <form method="get">
          <select name="matiere" aria-label="Choisir un sujet" onchange="this.form.submit()">
            <option value="">Choisir un sujet</option>
            <?php foreach ($matieres as $m): ?>
              <option value="<?= $h($m) ?>" <?= $m === $matiereChoisie ? 'selected' : '' ?>><?= $h($m) ?></option>
            <?php endforeach; ?>
          </select>
        </form>

        <?php foreach ($liste as $r): ?>
          <a class="carte <?= $selection && $r['id'] === $selection['id'] ? 'actif' : '' ?>"
             href="?id=<?= (int) $r['id'] ?>&matiere=<?= urlencode($matiereChoisie) ?>">
            <strong><?= $h($r['titre']) ?></strong>
            <span><?= $h($r['matiere']) ?> – <?= $h($r['niveau']) ?></span>
          </a>
        <?php endforeach; ?>
      </aside>

      <div class="separateur"></div>

      <article class="detail">
        <?php if ($selection): ?>
          <h2><?= $h($selection['titre']) ?></h2>
          <p class="meta">
            <?= $h($selection['matiere']) ?> – <?= $h($selection['niveau']) ?><br>
            Par <?= $h($selection['auteur']) ?>, le <?= date('d/m/Y', strtotime($selection['date'])) ?>
          </p>
          <p><?= $h($selection['description']) ?></p>
          <a class="bouton-gris telecharger"
             href="../../controller/ressources/telechargerRessource.php?id=<?= (int) $selection['id'] ?>">Télécharger</a>
        <?php else: ?>
          <p>Aucun document pour ce sujet.</p>
        <?php endif; ?>
      </article>
    </div>

    <p class="note">Approuvé par l’admin</p>
  </section>
</main>

<?php include __DIR__ . '/../commun/footer.php'; ?>
</body>
</html>
