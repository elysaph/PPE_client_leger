<?php

declare(strict_types=1);

class RessourceModel
{
    public function __construct(private PDO $db)
    {
    }

    public function lister(string $role, ?int $idUtilisateur, string $matiere = ''): array
    {
        $conditions = [];
        $parametres = [];

        if ($role === 'admin') {
            $conditions[] = '1 = 1';
        } elseif ($role === 'professeur' && $idUtilisateur !== null) {
            $conditions[] = "(Ressource.statut_validation = 'approuve'
                OR Ressource.id_utilisateur = :id_professeur)";
            $parametres['id_professeur'] = $idUtilisateur;
        } else {
            $conditions[] = "Ressource.statut_validation = 'approuve'";
        }

        if ($matiere !== '') {
            $conditions[] = 'Matiere.libelle = :matiere';
            $parametres['matiere'] = $matiere;
        }

        $requete = $this->db->prepare(
            'SELECT Ressource.id_ressource AS id,
                    Ressource.titre,
                    Ressource.description,
                    Ressource.niveau,
                    Ressource.fichier,
                    Ressource.statut_validation AS statut,
                    Ressource.id_utilisateur AS id_professeur,
                    Ressource.date_depot AS date,
                    utilisateur.prenom,
                    utilisateur.nom,
                    Matiere.libelle AS matiere
             FROM Ressource
             INNER JOIN utilisateur
                ON utilisateur.id_utilisateur = Ressource.id_utilisateur
             LEFT JOIN identification_matiere
                ON identification_matiere.id_ressource = Ressource.id_ressource
             LEFT JOIN Matiere
                ON Matiere.id_matiere = identification_matiere.id_matiere
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY
                CASE WHEN Ressource.statut_validation = \'en_attente\' THEN 0 ELSE 1 END,
                Ressource.date_depot DESC,
                Ressource.id_ressource DESC'
        );
        $requete->execute($parametres);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listerMatieres(string $role, ?int $idUtilisateur): array
    {
        $condition = "Ressource.statut_validation = 'approuve'";
        $parametres = [];

        if ($role === 'admin') {
            $condition = '1 = 1';
        } elseif ($role === 'professeur' && $idUtilisateur !== null) {
            $condition = "(Ressource.statut_validation = 'approuve'
                OR Ressource.id_utilisateur = :id_professeur)";
            $parametres['id_professeur'] = $idUtilisateur;
        }

        $requete = $this->db->prepare(
            'SELECT DISTINCT Matiere.libelle
             FROM Matiere
             INNER JOIN identification_matiere
                ON identification_matiere.id_matiere = Matiere.id_matiere
             INNER JOIN Ressource
                ON Ressource.id_ressource = identification_matiere.id_ressource
             WHERE ' . $condition . '
             ORDER BY Matiere.libelle'
        );
        $requete->execute($parametres);

        return $requete->fetchAll(PDO::FETCH_COLUMN);
    }

    public function ajouter(
        int $idProfesseur,
        string $titre,
        string $description,
        string $niveau,
        string $matiere,
        string $nomFichier
    ): int {
        $this->db->beginTransaction();

        try {
            $requeteMatiere = $this->db->prepare(
                'SELECT id_matiere
                 FROM Matiere
                 WHERE libelle = :libelle
                 LIMIT 1'
            );
            $requeteMatiere->execute(['libelle' => $matiere]);
            $idMatiere = $requeteMatiere->fetchColumn();

            if ($idMatiere === false) {
                $requeteMatiere = $this->db->prepare(
                    'INSERT INTO Matiere (libelle) VALUES (:libelle)'
                );
                $requeteMatiere->execute(['libelle' => $matiere]);
                $idMatiere = (int) $this->db->lastInsertId();
            }
            if ((int) $idMatiere <= 0) {
                throw new RuntimeException('La matière de la ressource n’a pas pu être enregistrée.');
            }

            $requeteRessource = $this->db->prepare(
                'INSERT INTO Ressource
                    (titre, description, niveau, fichier, date_depot, id_utilisateur, statut_validation)
                 VALUES
                    (:titre, :description, :niveau, :fichier, CURRENT_DATE, :id_utilisateur, :statut)'
            );
            $requeteRessource->execute([
                'titre' => $titre,
                'description' => $description,
                'niveau' => $niveau,
                'fichier' => $nomFichier,
                'id_utilisateur' => $idProfesseur,
                'statut' => 'en_attente',
            ]);
            $idRessource = (int) $this->db->lastInsertId();
            if ($idRessource <= 0) {
                throw new RuntimeException('La ressource n’a pas pu être enregistrée.');
            }

            $requeteLien = $this->db->prepare(
                'INSERT INTO identification_matiere (id_matiere, id_ressource)
                 VALUES (:id_matiere, :id_ressource)'
            );
            $requeteLien->execute([
                'id_matiere' => $idMatiere,
                'id_ressource' => $idRessource,
            ]);

            $this->db->commit();

            return $idRessource;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function modifierStatut(int $idRessource, string $statut): bool
    {
        if (!in_array($statut, ['approuve', 'refuse'], true)) {
            throw new InvalidArgumentException('Le statut de validation est invalide.');
        }

        $requete = $this->db->prepare(
            'UPDATE Ressource
             SET statut_validation = :statut
             WHERE id_ressource = :id_ressource
               AND statut_validation = :en_attente'
        );
        $requete->execute([
            'statut' => $statut,
            'id_ressource' => $idRessource,
            'en_attente' => 'en_attente',
        ]);

        return $requete->rowCount() === 1;
    }

    public function rechercherPourTelechargement(
        int $idRessource,
        string $role,
        ?int $idUtilisateur
    ): ?array {
        $conditions = ["Ressource.statut_validation = 'approuve'"];
        $parametres = ['id_ressource' => $idRessource];

        if ($role === 'admin') {
            $conditions[] = '1 = 1';
        } elseif ($role === 'professeur' && $idUtilisateur !== null) {
            $conditions[] = 'Ressource.id_utilisateur = :id_professeur';
            $parametres['id_professeur'] = $idUtilisateur;
        }

        $requete = $this->db->prepare(
            'SELECT id_ressource AS id, titre, fichier, statut_validation AS statut,
                    id_utilisateur AS id_professeur
             FROM Ressource
             WHERE id_ressource = :id_ressource
               AND (' . implode(' OR ', $conditions) . ')'
        );
        $requete->execute($parametres);
        $ressource = $requete->fetch(PDO::FETCH_ASSOC);

        return $ressource === false ? null : $ressource;
    }
}
