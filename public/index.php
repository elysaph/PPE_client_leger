<?php

declare(strict_types=1);

require dirname(__DIR__) . '/controller/accueil/accueil.php';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Trouvez un professeur particulier près de chez vous avec ProxiProf.">
    <title>ProxiProf - Trouver un professeur particulier</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;800;900&display=swap" rel="stylesheet">
    <style>
        html {
            font-family: 'Roboto', Arial, sans-serif;
        }

        body {
            margin: 0;
            font-family: inherit;
        }

        button,
        input,
        select,
        textarea {
            font: inherit;
        }
    </style>
</head>

<body>
    <?php require dirname(__DIR__) . '/view/accueil/accueil.php'; ?>
</body>

</html>