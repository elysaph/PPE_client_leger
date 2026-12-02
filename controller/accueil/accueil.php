<?php

declare(strict_types=1);

$bdd = require __DIR__ . '/../../private/bdd.php';

$query = $bdd->query(
    'SELECT utilisateur.id_utilisateur AS id,
            utilisateur.nom,
            utilisateur.prenom,
            Professeur.matiere,
            Professeur.adresse,
            Professeur.code_postal,
            Professeur.tarif,
            Professeur.latitude,
            Professeur.longitude
     FROM Professeur
     INNER JOIN utilisateur ON utilisateur.id_utilisateur = Professeur.id_utilisateur
     ORDER BY utilisateur.nom, utilisateur.prenom'
);

$lesProfesseurs = $query->fetchAll();
