<?php

class ParentModel
{
    private $id_utilisateur;
    private $profession;
    

    public function __construct($profession)
    {
        $this->profession = $profession;
    }

    public function getProfession()
    {
        return $this->profession;
    }
}

