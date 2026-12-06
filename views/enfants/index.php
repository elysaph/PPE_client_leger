<?php
$echapper = static function ($valeur): string {
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
};
?>

<main class="pp-container">
    <h1>Mes enfants</h1>

    <?php if (isset($erreurEnfants)): ?>
        <p role="alert"><?= $echapper($erreurEnfants) ?></p>
    <?php endif; ?>

    <?php if (($_GET['ajout'] ?? null) === 'ok'): ?>
        <p role="status">Le compte enfant a été créé et associé à votre compte.</p>
    <?php elseif (($_GET['suppression'] ?? null) === 'ok'): ?>
        <p role="status">Le compte enfant a été supprimé.</p>
    <?php elseif (($_GET['modification'] ?? null) === 'ok'): ?>
        <p role="status">Les informations de l’enfant ont été modifiées.</p>
    <?php elseif (($_GET['erreur'] ?? null) === 'enfant_introuvable'): ?>
        <p role="alert">L’enfant demandé est introuvable ou n’est pas associé à votre compte.</p>
    <?php elseif (($_GET['erreur'] ?? null) === 'formulaire_expire'): ?>
        <p role="alert">Le formulaire a expiré. Rechargez la page et réessayez.</p>
    <?php elseif (($_GET['erreur'] ?? null) === 'suppression_bloquee'): ?>
        <p role="alert">Cet enfant est lié à des séances ou à d’autres données. Supprimez d’abord ces liens.</p>
    <?php elseif (($_GET['erreur'] ?? null) === 'suppression_echec'): ?>
        <p role="alert">La suppression n’a pas pu être effectuée. Aucune donnée n’a été supprimée.</p>
    <?php elseif (($_GET['erreur'] ?? null) === 'base_indisponible'): ?>
        <p role="alert">Les données sont temporairement indisponibles. Vérifiez la connexion à la base puis réessayez.</p>
    <?php endif; ?>

    <p>
        <a class="btn inscription-btn" href="index.php?page=ajouter-enfant">Ajouter un enfant</a>
    </p>

    <?php if ($enfants === []): ?>
        <p>Aucun enfant n’est encore associé à ton compte.</p>
    <?php else: ?>
        <div class="enfants-table-wrap">
            <table class="enfants-table">
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">Prénom</th>
                        <th scope="col">Âge</th>
                        <th scope="col">Niveau</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enfants as $enfant): ?>
                        <tr>
                            <td><?= $echapper($enfant->getNom()) ?></td>
                            <td><?= $echapper($enfant->getPrenom()) ?></td>
                            <td><?= $echapper($enfant->getTrancheAge()) ?></td>
                            <td><?= $echapper($enfant->getNiveau()) ?></td>
                            <td class="enfants-table-actions">
                                <a href="index.php?page=modifier-enfant&amp;id=<?= $echapper($enfant->getIdUtilisateur()) ?>">
                                    Modifier
                                </a>
                                <a href="index.php?page=supprimer-enfant&amp;id=<?= $echapper($enfant->getIdUtilisateur()) ?>">
                                    Supprimer
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>