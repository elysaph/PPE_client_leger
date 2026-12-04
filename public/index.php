<?php

declare(strict_types=1);

$page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 'accueil';
$isInscriptionPage = $page === 'inscription';

if ($isInscriptionPage && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require dirname(__DIR__) . '/controller/inscriptions/ajouterInscription.php';
}

if (!$isInscriptionPage) {
    require dirname(__DIR__) . '/controller/accueil/accueil.php';
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Trouvez un professeur particulier près de chez vous avec ProxiProf.">
    <title><?php echo $isInscriptionPage ? 'Inscription | ProxiProf' : 'ProxiProf - Trouver un professeur particulier'; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../view/style.css">
</head>

<body>
    <?php if ($isInscriptionPage): ?>
        <?php require dirname(__DIR__) . '/view/inscriptions/inscriptions.php'; ?>
    <?php else: ?>
        <?php require dirname(__DIR__) . '/view/accueil/accueil.php'; ?>
    <?php endif; ?>
</body>

</html>