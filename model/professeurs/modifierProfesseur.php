<?php

require_once __DIR__ . '/professeur.php';

class ModifierProfesseurModel
{
    private $bdd;

    public function __construct(PDO $bdd)
    {
        $this->bdd = $bdd;
    }

    public function modifier($id_utilisateur, Professeur $professeur)
    {
        $idUtilisateur = filter_var($id_utilisateur, FILTER_VALIDATE_INT);
        if ($idUtilisateur === false || $idUtilisateur <= 0) {
            throw new InvalidArgumentException('L’identifiant utilisateur est invalide.');
        }

        $requete = $this->bdd->prepare(
            'UPDATE Professeur
             SET bio = :bio,
                 tarif = :tarif,
                 latitude = :latitude,
                 longitude = :longitude,
                 adresse = :adresse,
                 code_postal = :code_postal,
                 rayon = :rayon
             WHERE id_utilisateur = :id_utilisateur'
        );
        $requete->execute([
            'id_utilisateur' => $idUtilisateur,
            'bio' => $professeur->getBio(),
            'tarif' => $professeur->getTarif(),
            'latitude' => $professeur->getLatitude(),
            'longitude' => $professeur->getLongitude(),
            'adresse' => $professeur->getAdresse(),
            'code_postal' => $professeur->getCodePostal(),
            'rayon' => $professeur->getRayon(),
        ]);

        return $requete->rowCount();
    }
}
