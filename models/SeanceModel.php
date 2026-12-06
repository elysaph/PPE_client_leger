<?php

declare(strict_types=1);

class SeanceModel
{
    private const STATUT_EN_ATTENTE = 'en_attente';
    private const STATUT_ACCEPTEE = 'acceptee';
    private const STATUT_REFUSEE = 'refusee';

    public function __construct(private PDO $db)
    {
    }

    public function listerEnfantsDuParent(int $idParent): array
    {
        $requete = $this->db->prepare(
            'SELECT Enfant.id_utilisateur AS id, utilisateur.prenom, utilisateur.nom
             FROM Enfant
             INNER JOIN utilisateur
                ON utilisateur.id_utilisateur = Enfant.id_utilisateur
             WHERE Enfant.id_parent = :id_parent
             ORDER BY utilisateur.nom, utilisateur.prenom'
        );
        $requete->execute(['id_parent' => $idParent]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public function rechercherProfesseurApprouve(int $idProfesseur): ?array
    {
        $requete = $this->db->prepare(
            'SELECT utilisateur.id_utilisateur AS id,
                    utilisateur.prenom,
                    utilisateur.nom,
                    GROUP_CONCAT(DISTINCT Matiere.libelle ORDER BY Matiere.libelle SEPARATOR \', \') AS matieres
             FROM Professeur
             INNER JOIN utilisateur
                ON utilisateur.id_utilisateur = Professeur.id_utilisateur
             LEFT JOIN Enseigner
                ON Enseigner.id_utilisateur = Professeur.id_utilisateur
             LEFT JOIN Matiere
                ON Matiere.id_matiere = Enseigner.id_matiere
             WHERE Professeur.id_utilisateur = :id_professeur
               AND Professeur.statut_validation = :statut
             GROUP BY utilisateur.id_utilisateur, utilisateur.prenom, utilisateur.nom'
        );
        $requete->execute([
            'id_professeur' => $idProfesseur,
            'statut' => 'approuve',
        ]);
        $professeur = $requete->fetch(PDO::FETCH_ASSOC);

        return $professeur === false ? null : $professeur;
    }

    public function creerDemande(
        int $idParent,
        int $idEnfant,
        int $idProfesseur,
        string $debutSaisi,
        string $finSaisie
    ): int {
        if ($idParent <= 0 || $idEnfant <= 0 || $idProfesseur <= 0) {
            throw new InvalidArgumentException('Les identifiants de la demande sont invalides.');
        }

        $debut = $this->lireDateHeure($debutSaisi);
        $fin = $this->lireDateHeure($finSaisie);
        $maintenant = new DateTimeImmutable('now', new DateTimeZone('Europe/Paris'));

        if ($debut <= $maintenant) {
            throw new InvalidArgumentException('La séance doit être demandée à une date future.');
        }
        if ($fin <= $debut) {
            throw new InvalidArgumentException('L’heure de fin doit être postérieure à l’heure de début.');
        }

        $requeteAutorisation = $this->db->prepare(
            'SELECT 1
             FROM Enfant
             INNER JOIN Professeur
                ON Professeur.id_utilisateur = :id_professeur
             WHERE Enfant.id_utilisateur = :id_enfant
               AND Enfant.id_parent = :id_parent
               AND Professeur.statut_validation = :statut'
        );
        $requeteAutorisation->execute([
            'id_professeur' => $idProfesseur,
            'id_enfant' => $idEnfant,
            'id_parent' => $idParent,
            'statut' => 'approuve',
        ]);
        if ($requeteAutorisation->fetchColumn() === false) {
            throw new DomainException('L’enfant ou le professeur sélectionné n’est pas disponible pour cette demande.');
        }

        $requete = $this->db->prepare(
            'INSERT INTO Seance (statut, date_debut, date_fin, id_utilisateur, id_utilisateur_1)
             VALUES (:statut, :date_debut, :date_fin, :id_enfant, :id_professeur)'
        );
        $requete->execute([
            'statut' => self::STATUT_EN_ATTENTE,
            'date_debut' => $debut->format('Y-m-d H:i:s'),
            'date_fin' => $fin->format('Y-m-d H:i:s'),
            'id_enfant' => $idEnfant,
            'id_professeur' => $idProfesseur,
        ]);

        $idSeance = (int) $this->db->lastInsertId();
        if ($idSeance <= 0) {
            throw new RuntimeException('La demande de séance n’a pas pu être enregistrée.');
        }

        return $idSeance;
    }

    public function listerSeancesDuParent(int $idParent): array
    {
        $requete = $this->db->prepare(
            'SELECT Seance.id_seance AS id,
                    Seance.statut,
                    Seance.date_debut,
                    Seance.date_fin,
                    enfant_profil.id_utilisateur AS id_enfant,
                    enfant.prenom AS prenom_enfant,
                    enfant.nom AS nom_enfant,
                    professeur_profil.id_utilisateur AS id_professeur,
                    professeur.prenom AS prenom_professeur,
                    professeur.nom AS nom_professeur
             FROM Seance
             INNER JOIN Enfant AS enfant_profil
                ON enfant_profil.id_utilisateur = Seance.id_utilisateur
             INNER JOIN utilisateur AS enfant
                ON enfant.id_utilisateur = enfant_profil.id_utilisateur
             INNER JOIN Professeur AS professeur_profil
                ON professeur_profil.id_utilisateur = Seance.id_utilisateur_1
             INNER JOIN utilisateur AS professeur
                ON professeur.id_utilisateur = professeur_profil.id_utilisateur
             WHERE enfant_profil.id_parent = :id_parent
             ORDER BY Seance.date_debut DESC, Seance.id_seance DESC'
        );
        $requete->execute(['id_parent' => $idParent]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listerDemandesDuProfesseur(int $idProfesseur): array
    {
        $requete = $this->db->prepare(
            'SELECT Seance.id_seance AS id,
                    Seance.statut,
                    Seance.date_debut,
                    Seance.date_fin,
                    enfant_profil.id_utilisateur AS id_enfant,
                    enfant.prenom AS prenom_enfant,
                    enfant.nom AS nom_enfant,
                    parent.prenom AS prenom_parent,
                    parent.nom AS nom_parent
             FROM Seance
             INNER JOIN Enfant AS enfant_profil
                ON enfant_profil.id_utilisateur = Seance.id_utilisateur
             INNER JOIN utilisateur AS enfant
                ON enfant.id_utilisateur = enfant_profil.id_utilisateur
             INNER JOIN utilisateur AS parent
                ON parent.id_utilisateur = enfant_profil.id_parent
             WHERE Seance.id_utilisateur_1 = :id_professeur
             ORDER BY
                CASE WHEN Seance.statut = \'en_attente\' THEN 0 ELSE 1 END,
                Seance.date_debut ASC,
                Seance.id_seance DESC'
        );
        $requete->execute(['id_professeur' => $idProfesseur]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public function repondreDemande(int $idProfesseur, int $idSeance, string $decision): void
    {
        if (
            $idProfesseur <= 0
            || $idSeance <= 0
            || !in_array($decision, [self::STATUT_ACCEPTEE, self::STATUT_REFUSEE], true)
        ) {
            throw new InvalidArgumentException('La décision concernant cette séance est invalide.');
        }

        $this->db->beginTransaction();
        try {
            $requeteSeance = $this->db->prepare(
                'SELECT id_utilisateur, date_debut, date_fin
                 FROM Seance
                 WHERE id_seance = :id_seance
                   AND id_utilisateur_1 = :id_professeur
                   AND statut = :statut_attente
                 FOR UPDATE'
            );
            $requeteSeance->execute([
                'id_seance' => $idSeance,
                'id_professeur' => $idProfesseur,
                'statut_attente' => self::STATUT_EN_ATTENTE,
            ]);
            $seance = $requeteSeance->fetch(PDO::FETCH_ASSOC);
            if ($seance === false) {
                throw new DomainException('Cette demande est introuvable ou a déjà reçu une réponse.');
            }

            $requeteEnfant = $this->db->prepare(
                'SELECT id_parent FROM Enfant WHERE id_utilisateur = :id_enfant FOR UPDATE'
            );
            $requeteEnfant->execute(['id_enfant' => $seance['id_utilisateur']]);
            $enfant = $requeteEnfant->fetch(PDO::FETCH_ASSOC);
            if ($enfant === false) {
                throw new DomainException('Le profil de l’enfant n’est plus disponible.');
            }

            if ($decision === self::STATUT_ACCEPTEE) {
                if (
                    !is_string($seance['date_debut'])
                    || $seance['date_debut'] === ''
                    || !is_string($seance['date_fin'])
                    || $seance['date_fin'] === ''
                ) {
                    throw new DomainException('Les dates de cette demande sont incomplètes.');
                }

                $debutSeance = new DateTimeImmutable(
                    $seance['date_debut'],
                    new DateTimeZone('Europe/Paris')
                );
                $finSeance = new DateTimeImmutable(
                    $seance['date_fin'],
                    new DateTimeZone('Europe/Paris')
                );
                if ($debutSeance <= new DateTimeImmutable('now', new DateTimeZone('Europe/Paris'))) {
                    throw new DomainException('Ce créneau est passé et ne peut plus être accepté.');
                }
                if ($finSeance <= $debutSeance) {
                    throw new DomainException('La période demandée est invalide.');
                }

                $requeteProfesseur = $this->db->prepare(
                    'SELECT id_utilisateur
                     FROM Professeur
                     WHERE id_utilisateur = :id_professeur
                       AND statut_validation = :statut_approuve
                     FOR UPDATE'
                );
                $requeteProfesseur->execute([
                    'id_professeur' => $idProfesseur,
                    'statut_approuve' => 'approuve',
                ]);
                if ($requeteProfesseur->fetchColumn() === false) {
                    throw new DomainException('Le profil professeur n’est plus approuvé.');
                }

                $requeteConflit = $this->db->prepare(
                    'SELECT COUNT(*)
                     FROM Seance
                     WHERE id_seance <> :id_seance
                       AND statut = :statut_accepte
                       AND (id_utilisateur_1 = :id_professeur OR id_utilisateur = :id_enfant)
                       AND date_debut < :date_fin
                       AND date_fin > :date_debut'
                );
                $requeteConflit->execute([
                    'id_seance' => $idSeance,
                    'statut_accepte' => self::STATUT_ACCEPTEE,
                    'id_professeur' => $idProfesseur,
                    'id_enfant' => $seance['id_utilisateur'],
                    'date_fin' => $seance['date_fin'],
                    'date_debut' => $seance['date_debut'],
                ]);
                if ((int) $requeteConflit->fetchColumn() > 0) {
                    throw new DomainException('Ce créneau chevauche une autre séance déjà acceptée.');
                }
            }

            $requeteDecision = $this->db->prepare(
                'UPDATE Seance
                 SET statut = :decision
                 WHERE id_seance = :id_seance
                   AND id_utilisateur_1 = :id_professeur
                   AND statut = :statut_attente'
            );
            $requeteDecision->execute([
                'decision' => $decision,
                'id_seance' => $idSeance,
                'id_professeur' => $idProfesseur,
                'statut_attente' => self::STATUT_EN_ATTENTE,
            ]);
            if ($requeteDecision->rowCount() !== 1) {
                throw new DomainException('La demande a déjà été traitée.');
            }

            if ($decision === self::STATUT_ACCEPTEE || $decision === self::STATUT_REFUSEE) {
                $this->creerNotification(
                    (int) $enfant['id_parent'],
                    $decision === self::STATUT_ACCEPTEE ? 'seance_acceptee' : 'seance_refusee',
                    $idSeance
                );
            }

            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function obtenirConversation(int $idUtilisateur, string $role, int $idSeance): ?array
    {
        if ($idUtilisateur <= 0 || $idSeance <= 0 || !in_array($role, ['parent', 'professeur'], true)) {
            return null;
        }

        $conditionParticipant = $role === 'parent'
            ? 'enfant_profil.id_parent = :id_utilisateur'
            : 'Seance.id_utilisateur_1 = :id_utilisateur';
        $requeteSeance = $this->db->prepare(
            'SELECT Seance.id_seance AS id,
                    Seance.date_debut,
                    Seance.date_fin,
                    enfant_profil.id_utilisateur AS id_enfant,
                    enfant_profil.id_parent AS id_parent,
                    Seance.id_utilisateur_1 AS id_professeur,
                    enfant.prenom AS prenom_enfant,
                    enfant.nom AS nom_enfant,
                    professeur.prenom AS prenom_professeur,
                    professeur.nom AS nom_professeur,
                    parent.prenom AS prenom_parent,
                    parent.nom AS nom_parent
             FROM Seance
             INNER JOIN Enfant AS enfant_profil
                ON enfant_profil.id_utilisateur = Seance.id_utilisateur
             INNER JOIN utilisateur AS enfant
                ON enfant.id_utilisateur = enfant_profil.id_utilisateur
             INNER JOIN utilisateur AS professeur
                ON professeur.id_utilisateur = Seance.id_utilisateur_1
             INNER JOIN utilisateur AS parent
                ON parent.id_utilisateur = enfant_profil.id_parent
             WHERE Seance.id_seance = :id_seance
               AND Seance.statut = :statut_accepte
               AND ' . $conditionParticipant
        );
        $requeteSeance->execute([
            'id_seance' => $idSeance,
            'statut_accepte' => self::STATUT_ACCEPTEE,
            'id_utilisateur' => $idUtilisateur,
        ]);
        $seance = $requeteSeance->fetch(PDO::FETCH_ASSOC);
        if ($seance === false) {
            return null;
        }

        $requeteMessages = $this->db->prepare(
            'SELECT message_seance.id_message AS id,
                    message_seance.id_expediteur,
                    message_seance.contenu,
                    message_seance.date_envoi,
                    utilisateur.prenom,
                    utilisateur.nom,
                    utilisateur.enum_role AS role
             FROM message_seance
             INNER JOIN utilisateur
                ON utilisateur.id_utilisateur = message_seance.id_expediteur
             WHERE message_seance.id_seance = :id_seance
             ORDER BY message_seance.date_envoi, message_seance.id_message'
        );
        $requeteMessages->execute(['id_seance' => $idSeance]);

        return [
            'seance' => $seance,
            'messages' => $requeteMessages->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    public function envoyerMessage(int $idUtilisateur, string $role, int $idSeance, string $contenu): void
    {
        $contenu = trim($contenu);
        if (preg_match('/\A.{1,2000}\z/us', $contenu) !== 1) {
            throw new InvalidArgumentException('Le message doit contenir entre 1 et 2 000 caractères.');
        }
        $conversation = $this->obtenirConversation($idUtilisateur, $role, $idSeance);
        if ($conversation === null) {
            throw new DomainException('Cette conversation n’est pas accessible.');
        }

        $this->db->beginTransaction();
        try {
            $requete = $this->db->prepare(
                'INSERT INTO message_seance (id_seance, id_expediteur, contenu)
                 VALUES (:id_seance, :id_expediteur, :contenu)'
            );
            $requete->execute([
                'id_seance' => $idSeance,
                'id_expediteur' => $idUtilisateur,
                'contenu' => $contenu,
            ]);

            $idMessage = (int) $this->db->lastInsertId();
            if ($idMessage <= 0) {
                throw new RuntimeException('Le message n’a pas pu être enregistré.');
            }
            $seance = $conversation['seance'];
            $idDestinataire = $role === 'parent'
                ? (int) $seance['id_professeur']
                : (int) $seance['id_parent'];
            $this->creerNotification($idDestinataire, 'nouveau_message', $idSeance, $idMessage);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function creerNotification(
        int $idUtilisateur,
        string $type,
        int $idSeance,
        ?int $idMessage = null
    ): void {
        $requete = $this->db->prepare(
            'INSERT INTO notification (id_utilisateur, type, id_seance, id_message)
             VALUES (:id_utilisateur, :type, :id_seance, :id_message)'
        );
        $requete->execute([
            'id_utilisateur' => $idUtilisateur,
            'type' => $type,
            'id_seance' => $idSeance,
            'id_message' => $idMessage,
        ]);
    }

    private function lireDateHeure(string $dateSaisie): DateTimeImmutable
    {
        $fuseau = new DateTimeZone('Europe/Paris');
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $dateSaisie, $fuseau);
        $erreurs = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0))
            || $date->format('Y-m-d\TH:i') !== $dateSaisie
        ) {
            throw new InvalidArgumentException('Saisissez une date et une heure valides.');
        }

        return $date;
    }
}
