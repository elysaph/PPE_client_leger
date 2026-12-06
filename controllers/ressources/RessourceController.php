<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/models/RessourceModel.php';

class RessourceController
{
    private const TAILLE_MAX_FICHIER = 10485760;

    public function __construct(private RessourceModel $model)
    {
    }

    public function lister(string $role, ?int $idUtilisateur, string $matiere = ''): array
    {
        return $this->model->lister($role, $idUtilisateur, $matiere);
    }

    public function listerMatieres(string $role, ?int $idUtilisateur): array
    {
        return $this->model->listerMatieres($role, $idUtilisateur);
    }

    public function ajouter(
        int $idProfesseur,
        string $titre,
        string $description,
        string $niveau,
        string $matiere,
        array $fichier
    ): int {
        $titre = trim($titre);
        $description = trim($description);
        $niveau = trim($niveau);
        $matiere = trim($matiere);

        if (
            preg_match('/\A.{1,100}\z/us', $titre) !== 1
            || preg_match('/\A.{0,3000}\z/us', $description) !== 1
            || preg_match('/\A.{1,50}\z/us', $niveau) !== 1
            || preg_match('/\A.{1,50}\z/us', $matiere) !== 1
        ) {
            throw new InvalidArgumentException('Vérifiez le titre, la description, le niveau et la matière.');
        }

        $fichierTemporaire = $fichier['tmp_name'] ?? null;
        $erreurUpload = $fichier['error'] ?? UPLOAD_ERR_NO_FILE;
        $taille = $fichier['size'] ?? null;
        $nomOriginal = $fichier['name'] ?? null;

        if (
            $erreurUpload !== UPLOAD_ERR_OK
            || !is_string($fichierTemporaire)
            || !is_uploaded_file($fichierTemporaire)
            || !is_int($taille)
            || $taille <= 0
            || $taille > self::TAILLE_MAX_FICHIER
            || !is_string($nomOriginal)
            || strtolower(pathinfo($nomOriginal, PATHINFO_EXTENSION)) !== 'pdf'
        ) {
            throw new InvalidArgumentException('Choisissez un fichier PDF valide de 10 Mo maximum.');
        }

        $typeMime = (new finfo(FILEINFO_MIME_TYPE))->file($fichierTemporaire);
        $signature = file_get_contents($fichierTemporaire, false, null, 0, 5);
        if ($typeMime !== 'application/pdf' || $signature !== '%PDF-') {
            throw new InvalidArgumentException('Le fichier envoyé n’est pas un PDF valide.');
        }

        $dossierStockage = dirname(__DIR__, 2) . '/private/uploads/ressources';
        if (!is_dir($dossierStockage) && !mkdir($dossierStockage, 0700, true) && !is_dir($dossierStockage)) {
            throw new RuntimeException('Le dossier de stockage des ressources ne peut pas être créé.');
        }

        if (!is_writable($dossierStockage)) {
            throw new RuntimeException('Le dossier de stockage des ressources n’est pas accessible en écriture.');
        }

        $nomFichier = bin2hex(random_bytes(32)) . '.pdf';
        $cheminFichier = $dossierStockage . '/' . $nomFichier;
        if (!move_uploaded_file($fichierTemporaire, $cheminFichier)) {
            throw new RuntimeException('Le fichier envoyé n’a pas pu être enregistré.');
        }

        try {
            return $this->model->ajouter(
                $idProfesseur,
                $titre,
                $description,
                $niveau,
                $matiere,
                $nomFichier
            );
        } catch (Throwable $exception) {
            if (is_file($cheminFichier) && !unlink($cheminFichier)) {
                error_log('Le fichier de ressource non associé n’a pas pu être supprimé.');
            }

            throw $exception;
        }
    }

    public function validerStatut(int $idRessource, string $statut): bool
    {
        return $this->model->modifierStatut($idRessource, $statut);
    }

    public function cheminTelechargement(
        int $idRessource,
        string $role,
        ?int $idUtilisateur
    ): ?array {
        $ressource = $this->model->rechercherPourTelechargement(
            $idRessource,
            $role,
            $idUtilisateur
        );
        if ($ressource === null) {
            return null;
        }

        $nomFichier = $ressource['fichier'] ?? '';
        if (!is_string($nomFichier) || preg_match('/\A[a-f0-9]{64}\.pdf\z/', $nomFichier) !== 1) {
            throw new RuntimeException('Le nom de fichier de cette ressource est invalide.');
        }

        $cheminFichier = dirname(__DIR__, 2) . '/private/uploads/ressources/' . $nomFichier;
        if (!is_file($cheminFichier) || !is_readable($cheminFichier)) {
            throw new RuntimeException('Le fichier de cette ressource est introuvable.');
        }

        return [
            'titre' => (string) $ressource['titre'],
            'chemin' => $cheminFichier,
        ];
    }
}
