<?php

require_once __DIR__ . '/parent.php';

class ModifierParentModel
{
    private $bdd;

    public function __construct(PDO $bdd)
    {
        $this->bdd = $bdd;
    }

    public function modifier($id_utilisateur, ParentModel $parent)
    {
        $idUtilisateur = filter_var($id_utilisateur, FILTER_VALIDATE_INT);
        if ($idUtilisateur === false || $idUtilisateur <= 0) {
            throw new InvalidArgumentException('L’identifiant utilisateur est invalide.');
        }

        $requete = $this->bdd->prepare(
            'UPDATE Parent
             SET profession = :profession
             WHERE id_utilisateur = :id_utilisateur'
        );
        $requete->execute([
            'id_utilisateur' => $idUtilisateur,
            'profession' => $parent->getProfession(),
        ]);

        return $requete->rowCount();
    }
}