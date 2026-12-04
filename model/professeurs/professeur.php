<?php

class Professeur
{
    private $id_utilisateur;
    private $bio;
    private $tarif;
    private $latitude;
    private $longitude;
    private $adresse;
    private $code_postal;
    private $rayon;
    private $statut_validation;

    public function __construct($bio, $tarif, $latitude, $longitude, $adresse, $code_postal,
    $rayon, $statut_validation)
    {
        $this->bio = $bio;
        $this->tarif = $tarif;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->adresse = $adresse;
        $this->code_postal = $code_postal;
        $this->rayon = $rayon;
        $this->statut_validation = $statut_validation;
    }

    public function getBio()
    {
        return $this->bio;
    }

    public function getTarif()
    {
        return $this->tarif;
    }

    public function getLatitude()
    {
        return $this->latitude;
    }

    public function getLongitude()
    {
        return $this->longitude;
    }

    public function getAdresse()
    {
        return $this->adresse;
    }

    public function getCodePostal()
    {
        return $this->code_postal;
    }

    public function getRayon()
    {
        return $this->rayon;
    }

    public function getStatutValidation()
    {
        return $this->statut_validation;
    }
}