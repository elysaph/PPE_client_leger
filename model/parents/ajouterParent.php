<?php

require_once __DIR__ . '/parent.php';

class AjouterParentModel
{
    private $bdd;

    public function __construct(PDO $bdd)
    {
        $this->bdd = $bdd;
    }

    public function ajouter($id_utilisateur, ParentModel $parent)
    {
        $idUtilisateur = filter_var($id_utilisateur, FILTER_VALIDATE_INT);
        if ($idUtilisateur === false || $idUtilisateur <= 0) {
            throw new InvalidArgumentException('L’identifiant utilisateur est invalide.');
        }

        $requete = $this->bdd->prepare(
            'INSERT INTO Parent (id_utilisateur, profession)
             VALUES (:id_utilisateur, :profession)'
        );
        $requete->execute([
            'id_utilisateur' => $idUtilisateur,
            'profession' => $parent->getProfession(),
        ]);

        return $requete->rowCount();
    }
}