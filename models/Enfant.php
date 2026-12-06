<?php

class Enfant
{
    private $id_utilisateur;
    private $tranche_age;
    private $niveau;
    private $prenom;
    private $nom;

    public function __construct(
        $id_utilisateur,
        $tranche_age,
        $niveau,
        $prenom = '',
        $nom = ''
    ) 
    {
        $this->id_utilisateur = $id_utilisateur;
        $this->tranche_age = $tranche_age;
        $this->niveau = $niveau;
        $this->prenom = $prenom;
        $this->nom = $nom;
    }

    public function getIdUtilisateur() {
        return $this->id_utilisateur;
    }

    public function getTrancheAge() {
        return $this->tranche_age;
    }

    public function getNiveau() {
        return $this->niveau;
    }

    public function getPrenom() {
        return $this->prenom;
    }

    public function getNom() {
        return $this->nom;
    }
}