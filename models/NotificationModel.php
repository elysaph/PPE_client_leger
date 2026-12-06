<?php

declare(strict_types=1);

class NotificationModel
{
    public function __construct(private PDO $db)
    {
    }

    public function compterNonLues(int $idUtilisateur): int
    {
        $requete = $this->db->prepare(
            'SELECT COUNT(*)
             FROM notification
             WHERE id_utilisateur = :id_utilisateur
               AND lue = 0'
        );
        $requete->execute(['id_utilisateur' => $idUtilisateur]);

        return (int) $requete->fetchColumn();
    }

    public function lister(int $idUtilisateur): array
    {
        $requete = $this->db->prepare(
            'SELECT id_notification AS id, type, id_seance, id_message, lue, date_creation
             FROM notification
             WHERE id_utilisateur = :id_utilisateur
             ORDER BY date_creation DESC, id_notification DESC'
        );
        $requete->execute(['id_utilisateur' => $idUtilisateur]);

        return $requete->fetchAll(PDO::FETCH_ASSOC);
    }

    public function marquerCommeLue(int $idUtilisateur, int $idNotification): ?array
    {
        $requete = $this->db->prepare(
            'SELECT type, id_seance
             FROM notification
             WHERE id_notification = :id_notification
               AND id_utilisateur = :id_utilisateur'
        );
        $requete->execute([
            'id_notification' => $idNotification,
            'id_utilisateur' => $idUtilisateur,
        ]);
        $notification = $requete->fetch(PDO::FETCH_ASSOC);
        if ($notification === false) {
            return null;
        }

        $requete = $this->db->prepare(
            'UPDATE notification
             SET lue = 1
             WHERE id_notification = :id_notification
               AND id_utilisateur = :id_utilisateur
               AND lue = 0'
        );
        $requete->execute([
            'id_notification' => $idNotification,
            'id_utilisateur' => $idUtilisateur,
        ]);

        return [
            'type' => (string) $notification['type'],
            'id_seance' => (int) $notification['id_seance'],
        ];
    }
}
