<?php
$prenom = $_SESSION['prenom'] ?? '';
$prenom = is_string($prenom) ? trim($prenom) : '';
?>
<main class="pp-container">
    <h1>Bienvenue<?php echo $prenom !== '' ? ', ' . htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8') : ''; ?> !</h1>
    <h2>Espace professeur</h2>
    <form action="index.php?page=deconnexion" method="POST">
        <input type="hidden" name="action" value="deconnexion">
        <button type="submit" class="btn inscription-btn">Se déconnecter</button>
    </form>
</main>