<?php

require_once __DIR__ . '/../../models/Enfant.php';
require_once __DIR__ . '/../../models/EnfantModel.php';

class EnfantController
{
    private EnfantModel $enfantModel;

    public function __construct(PDO $db)
    {
        $this->enfantModel = new EnfantModel($db);
    }

    public function afficherEnfants(int $idParent): array
    {
        return $this->enfantModel->afficherEnfants($idParent);
    }

    public function ajouterEnfant(
        int $idParent,
        string $prenom,
        string $nom,
        string $mail,
        string $mdp,
        string $trancheAge,
        string $niveau
    ): int {
        return $this->enfantModel->ajouterEnfant(
            $idParent,
            $prenom,
            $nom,
            $mail,
            $mdp,
            $trancheAge,
            $niveau
        );
    }

    public function rechercherEnfantPourParent(int $idEnfant, int $idParent): ?Enfant
    {
        return $this->enfantModel->rechercherEnfantPourParent($idEnfant, $idParent);
    }

    public function modifierEnfant(Enfant $enfant, int $idParent): bool
    {
        return $this->enfantModel->modifierEnfant($enfant, $idParent);
    }

    public function supprimerEnfantPourParent(int $idEnfant, int $idParent): bool
    {
        return $this->enfantModel->supprimerEnfantPourParent($idEnfant, $idParent);
    }
}
