<?php

class Enfant
{
    private $id_utilisateur;
    private $id_parent;
    private $tranche_age;
    private $niveau;
    

    public function __construct($id_parent, $tranche_age, $niveau)
    {
        $this->id_parent = $id_parent;
        $this->tranche_age = $tranche_age;
        $this->niveau = $niveau;
       
    }

    public function getIdParent()
    {
        return $this->id_parent;
    }

    public function getTrancheAge()
    {
        return $this->tranche_age;
    }

    public function getNiveau()
    {
        return $this->niveau;
    }
}
