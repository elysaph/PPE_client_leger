<?php

require_once __DIR__ . '/professeur.php';

class AjouterProfesseurModel
{
    private $bdd;

    public function __construct(PDO $bdd)
    {
        $this->bdd = $bdd;
    }

    public function ajouter($id_utilisateur, Professeur $professeur)
    {
        $idUtilisateur = filter_var($id_utilisateur, FILTER_VALIDATE_INT);
        if ($idUtilisateur === false || $idUtilisateur <= 0) {
            throw new InvalidArgumentException('L’identifiant utilisateur est invalide.');
        }

        $requete = $this->bdd->prepare(
            'INSERT INTO Professeur
                (id_utilisateur, bio, tarif, latitude, longitude, adresse,
                 code_postal, rayon, statut_validation)
             VALUES
                (:id_utilisateur, :bio, :tarif, :latitude, :longitude, :adresse,
                 :code_postal, :rayon, :statut_validation)'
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
            'statut_validation' => 'en_attente',
        ]);

        return $requete->rowCount();
    }
}