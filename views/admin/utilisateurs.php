<?php
$h = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>

<main class="pp-container admin">
    <h1>Gestion des <?= $h($titreListeAdmin) ?></h1>
    <p><a href="index.php?page=accueil">Retour à l’espace administrateur</a></p>

    <?php if (($_GET['validation'] ?? null) === 'ok'): ?>
        <p role="status">La décision a été enregistrée.</p>
    <?php elseif (isset($_GET['erreur'])): ?>
        <p role="alert">La décision n’a pas pu être enregistrée. Rechargez la page et réessayez.</p>
    <?php endif; ?>

    <?php if (isset($erreurAdmin)): ?>
        <p role="alert"><?= $h($erreurAdmin) ?></p>
    <?php endif; ?>

    <?php if ($utilisateursAdmin === []): ?>
        <p>Aucun compte trouvé.</p>
    <?php else: ?>
        <div class="enfants-table-wrap">
            <table class="enfants-table">
                <thead>
                    <tr>
                        <th scope="col">Nom</th>
                        <th scope="col">Prénom</th>
                        <th scope="col">Adresse e-mail</th>
                        <th scope="col">Compte</th>
                        <?php if ($titreListeAdmin === 'Professeurs'): ?>
                            <th scope="col">Validation</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateursAdmin as $utilisateur): ?>
                        <tr>
                            <td><?= $h($utilisateur['nom']) ?></td>
                            <td><?= $h($utilisateur['prenom']) ?></td>
                            <td><?= $h($utilisateur['mail']) ?></td>
                            <td><?= $h($utilisateur['statut']) ?></td>
                            <?php if ($titreListeAdmin === 'Professeurs'): ?>
                                <td>
                                    <?= $h($utilisateur['statut_validation'] ?? 'non défini') ?>
                                    <?php if (($utilisateur['statut_validation'] ?? null) === 'en_attente'): ?>
                                        <div class="ressource-review-actions">
                                            <?php foreach (['approuve' => 'Valider', 'refuse' => 'Refuser'] as $statut => $libelle): ?>
                                                <form action="index.php?page=valider-professeur" method="POST">
                                                    <input type="hidden" name="csrf_token" value="<?= $h($csrfToken) ?>">
                                                    <input type="hidden" name="id_utilisateur" value="<?= (int) $utilisateur['id_utilisateur'] ?>">
                                                    <input type="hidden" name="statut_validation" value="<?= $h($statut) ?>">
                                                    <button class="btn inscription-btn" type="submit"><?= $h($libelle) ?></button>
                                                </form>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
