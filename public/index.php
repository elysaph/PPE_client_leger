<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$projectRoot = dirname(__DIR__);
require_once $projectRoot . '/private/csrf.php';
$csrfToken = csrfToken();
$requestedPage = $_GET['page'] ?? 'accueil';
$requestedPage = is_string($requestedPage) ? $requestedPage : '';
$pageView = null;
$roleNotifications = $_SESSION['role'] ?? null;
if (
    in_array($roleNotifications, ['parent', 'professeur'], true)
    && $requestedPage !== 'deconnexion'
) {
    $idUtilisateurNotifications = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
    if ($idUtilisateurNotifications !== false && $idUtilisateurNotifications > 0) {
        require_once $projectRoot . '/models/NotificationModel.php';
        try {
            $notificationModel = new NotificationModel(require $projectRoot . '/private/bdd.php');
            $nombreNotificationsNonLues = $notificationModel->compterNonLues($idUtilisateurNotifications);
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du comptage des notifications (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            $notificationsIndisponibles = true;
        }
    } else {
        $notificationsIndisponibles = true;
    }
}

switch ($requestedPage) {
    case 'accueil':
    case 'homepage':
        $pageTitle = 'Accueil';
        $roleAccueil = [
            'parent' => $projectRoot . '/views/accueil/accueil_parent.php',
            'professeur' => $projectRoot . '/views/accueil/accueil_professeur.php',
            'admin' => $projectRoot . '/views/accueil/accueil_admin.php',
            'eleve' => $projectRoot . '/views/accueil/accueil_eleve.php',
        ];
        $role = $_SESSION['role'] ?? null;

        if (is_string($role) && isset($roleAccueil[$role])) {
            $pageView = $roleAccueil[$role];
            if ($role === 'professeur') {
                $codePostalProfesseur = '';
                $idProfesseurAccueil = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
                try {
                    if ($idProfesseurAccueil === false || $idProfesseurAccueil <= 0) {
                        throw new InvalidArgumentException('L’identifiant du professeur est invalide.');
                    }
                    $bdd = require $projectRoot . '/private/bdd.php';
                    $requete = $bdd->prepare(
                        'SELECT code_postal
                         FROM Professeur
                         WHERE id_utilisateur = :id_professeur'
                    );
                    $requete->execute(['id_professeur' => $idProfesseurAccueil]);
                    $codePostal = $requete->fetchColumn();
                    $codePostalProfesseur = is_string($codePostal) ? $codePostal : '';
                } catch (PDOException $exception) {
                    error_log(sprintf(
                        'Erreur de base de données lors du chargement de la localisation du professeur (SQLSTATE %s, code pilote %s).',
                        $exception->getCode(),
                        $exception->errorInfo[1] ?? 'inconnu'
                    ));
                    $erreurLocalisation = true;
                    $messageLocalisation = 'La localisation actuelle est temporairement indisponible.';
                } catch (InvalidArgumentException $exception) {
                    $erreurLocalisation = true;
                    $messageLocalisation = 'Le profil professeur est temporairement indisponible.';
                }

                if (isset($_SESSION['messageLocalisation']) && is_string($_SESSION['messageLocalisation'])) {
                    $messageLocalisation = $_SESSION['messageLocalisation'];
                    $erreurLocalisation = ($_SESSION['erreurLocalisation'] ?? false) === true;
                    unset($_SESSION['messageLocalisation'], $_SESSION['erreurLocalisation']);
                }
            }
        } else {
            require $projectRoot . '/controllers/accueil/accueil.php';
            $pageView = $projectRoot . '/views/accueil/accueil.php';
        }
        break;

    case 'localisation-professeur':
        if (($_SESSION['role'] ?? null) !== 'professeur') {
            http_response_code(403);
            exit('Accès refusé');
        }
        if (
            ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !isValidCsrfToken($_POST['csrf_token'] ?? null)
        ) {
            $_SESSION['messageLocalisation'] = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
            $_SESSION['erreurLocalisation'] = true;
            header('Location: index.php?page=accueil');
            exit;
        }

        $idProfesseurLocalisation = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        $codePostalLocalisation = $_POST['code_postal'] ?? null;
        if (
            $idProfesseurLocalisation === false
            || $idProfesseurLocalisation <= 0
            || !is_string($codePostalLocalisation)
            || preg_match('/\A\d{5}\z/', trim($codePostalLocalisation)) !== 1
        ) {
            $_SESSION['messageLocalisation'] = 'Saisissez un code postal français valide à 5 chiffres.';
            $_SESSION['erreurLocalisation'] = true;
            header('Location: index.php?page=accueil');
            exit;
        }

        require_once $projectRoot . '/models/UtilisateurModel.php';
        try {
            $utilisateurModel = new UtilisateurModel(require $projectRoot . '/private/bdd.php');
            $utilisateurModel->modifierLocalisationProfesseur(
                $idProfesseurLocalisation,
                trim($codePostalLocalisation)
            );
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['messageLocalisation'] = 'Votre position approximative a été mise à jour.';
            $_SESSION['erreurLocalisation'] = false;
        } catch (GeocodageException $exception) {
            $_SESSION['messageLocalisation'] = $exception->getMessage();
            $_SESSION['erreurLocalisation'] = true;
        } catch (InvalidArgumentException $exception) {
            $_SESSION['messageLocalisation'] = $exception->getMessage();
            $_SESSION['erreurLocalisation'] = true;
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors de la mise à jour de la localisation du professeur (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            $_SESSION['messageLocalisation'] = 'La localisation n’a pas pu être enregistrée. Veuillez réessayer.';
            $_SESSION['erreurLocalisation'] = true;
        }
        header('Location: index.php?page=accueil');
        exit;

    case 'inscription':
        $pageTitle = 'Inscription';
        try {
            $bdd = require $projectRoot . '/private/bdd.php';
            $matieresInscription = $bdd->query(
                'SELECT DISTINCT libelle
                 FROM Matiere
                 WHERE TRIM(libelle) <> \'\'
                 ORDER BY libelle'
            )->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du chargement des matières d’inscription (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            $matieresInscription = [];
            $erreurMatieres = 'La liste des matières est temporairement indisponible. Veuillez réessayer.';
        }
        require $projectRoot . '/controllers/inscriptions/inscription.php';
        $pageView = $projectRoot . '/views/inscriptions/inscriptions.php';
        break;

    case 'enfants':
        $pageTitle = 'Mes enfants';
        if (($_SESSION['role'] ?? null) !== 'parent') {
            header('Location: index.php?page=connexion');
            exit;
        }

        $idParent = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        if ($idParent === false || $idParent <= 0) {
            header('Location: index.php?page=connexion');
            exit;
        }

        require_once $projectRoot . '/controllers/enfants/EnfantController.php';
        try {
            $bdd = require $projectRoot . '/private/bdd.php';
            $enfantController = new EnfantController($bdd);
            $enfants = $enfantController->afficherEnfants($idParent);
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du chargement des enfants (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            $enfants = [];
            $erreurEnfants = 'La liste des enfants est temporairement indisponible. Vérifiez la mise à jour de la base de données.';
        }
        $pageView = $projectRoot . '/views/enfants/index.php';
        break;

    case 'ajouter-enfant':
        $pageTitle = 'Ajouter un enfant';
        if (($_SESSION['role'] ?? null) !== 'parent') {
            header('Location: index.php?page=connexion');
            exit;
        }

        $idParent = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        if ($idParent === false || $idParent <= 0) {
            header('Location: index.php?page=connexion');
            exit;
        }

        require_once $projectRoot . '/controllers/enfants/EnfantController.php';
        try {
            $enfantController = new EnfantController(require $projectRoot . '/private/bdd.php');
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du chargement du formulaire enfant (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            $erreurFormulaire = 'Le formulaire est temporairement indisponible. Veuillez réessayer.';
            $pageView = $projectRoot . '/views/enfants/ajouterEnfant.php';
            break;
        }

        $valeursFormulaire = [
            'prenom' => '',
            'nom' => '',
            'mail' => '',
            'tranche_age' => '',
            'niveau' => '',
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $tokenSoumis = $_POST['csrf_token'] ?? null;
            if (!isValidCsrfToken($tokenSoumis)) {
                $erreurFormulaire = 'Le formulaire a expiré. Vérifiez les informations puis réessayez.';
            } else {
                foreach (array_keys($valeursFormulaire) as $champ) {
                    $valeursFormulaire[$champ] = is_string($_POST[$champ] ?? null)
                        ? trim($_POST[$champ])
                        : '';
                }

                $mdp = is_string($_POST['mdp'] ?? null) ? $_POST['mdp'] : '';
                $prenomValide = preg_match('/\A.{1,50}\z/u', $valeursFormulaire['prenom']) === 1;
                $nomValide = preg_match('/\A.{1,50}\z/u', $valeursFormulaire['nom']) === 1;
                $mail = $valeursFormulaire['mail'];
                $mailValide = filter_var($mail, FILTER_VALIDATE_EMAIL) !== false && strlen($mail) <= 255;
                $ageValide = preg_match('/\A.{1,20}\z/u', $valeursFormulaire['tranche_age']) === 1;
                $niveauValide = preg_match('/\A.{1,50}\z/u', $valeursFormulaire['niveau']) === 1;

                if (!$prenomValide || !$nomValide || !$mailValide || strlen($mdp) < 8 || !$ageValide || !$niveauValide) {
                    $erreurFormulaire = 'Vérifiez les champs : le mot de passe doit contenir au moins 8 caractères et les autres champs doivent respecter leur longueur maximale.';
                } else {
                    try {
                        $enfantController->ajouterEnfant(
                            $idParent,
                            $valeursFormulaire['prenom'],
                            $valeursFormulaire['nom'],
                            $mail,
                            $mdp,
                            $valeursFormulaire['tranche_age'],
                            $valeursFormulaire['niveau']
                        );

                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                        header('Location: index.php?page=enfants&ajout=ok');
                        exit;
                    } catch (InvalidArgumentException $exception) {
                        $erreurFormulaire = $exception->getMessage();
                    } catch (PDOException $exception) {
                        error_log(sprintf(
                            'Erreur de base de données lors de la création d’un enfant (SQLSTATE %s, code pilote %s).',
                            $exception->getCode(),
                            $exception->errorInfo[1] ?? 'inconnu'
                        ));
                        $erreurFormulaire = 'Une erreur est survenue pendant la création du compte enfant. Veuillez réessayer.';
                    }
                }
            }
        }

        $pageView = $projectRoot . '/views/enfants/ajouterEnfant.php';
        break;

    case 'modifier-enfant':
        $pageTitle = 'Modifier mon enfant';
        if (($_SESSION['role'] ?? null) !== 'parent') {
            header('Location: index.php?page=connexion');
            exit;
        }

        $idParent = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        if ($idParent === false || $idParent <= 0) {
            header('Location: index.php?page=connexion');
            exit;
        }

        require_once $projectRoot . '/controllers/enfants/EnfantController.php';
        try {
            $enfantController = new EnfantController(require $projectRoot . '/private/bdd.php');
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du chargement des informations enfant (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            header('Location: index.php?page=enfants&erreur=base_indisponible');
            exit;
        }
        $idEnfantBrut = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
            ? ($_POST['id_utilisateur'] ?? null)
            : ($_GET['id'] ?? null);
        $idEnfant = filter_var($idEnfantBrut, FILTER_VALIDATE_INT);

        if ($idEnfant === false || $idEnfant <= 0) {
            header('Location: index.php?page=enfants&erreur=enfant_introuvable');
            exit;
        }

        try {
            $enfant = $enfantController->rechercherEnfantPourParent($idEnfant, $idParent);
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors de la recherche d’un enfant (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            header('Location: index.php?page=enfants&erreur=base_indisponible');
            exit;
        }
        if ($enfant === null) {
            header('Location: index.php?page=enfants&erreur=enfant_introuvable');
            exit;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $trancheAge = is_string($_POST['tranche_age'] ?? null)
                ? trim($_POST['tranche_age'])
                : '';
            $niveau = is_string($_POST['niveau'] ?? null)
                ? trim($_POST['niveau'])
                : '';

            if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
                $erreurFormulaire = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
            } elseif (
                preg_match('/\A.{1,20}\z/u', $trancheAge) !== 1
                || preg_match('/\A.{1,50}\z/u', $niveau) !== 1
            ) {
                $erreurFormulaire = 'La tranche d’âge et le niveau sont obligatoires et doivent respecter leur longueur maximale.';
                $enfant = new Enfant($idEnfant, $trancheAge, $niveau);
            } else {
                try {
                    if (!$enfantController->modifierEnfant(new Enfant($idEnfant, $trancheAge, $niveau), $idParent)) {
                        throw new RuntimeException('La modification de l’enfant a échoué.');
                    }

                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    header('Location: index.php?page=enfants&modification=ok');
                    exit;
                } catch (PDOException $exception) {
                    error_log(sprintf(
                        'Erreur de base de données lors de la modification d’un enfant (SQLSTATE %s, code pilote %s).',
                        $exception->getCode(),
                        $exception->errorInfo[1] ?? 'inconnu'
                    ));
                    $erreurFormulaire = 'La modification n’a pas pu être enregistrée. Veuillez réessayer.';
                }
            }
        }

        $pageView = $projectRoot . '/views/enfants/modifierEnfant.php';
        break;

    case 'supprimer-enfant':
        $pageTitle = 'Supprimer mon enfant';
        require $projectRoot . '/controllers/enfants/supprimerEnfant.php';
        break;

    case 'ressources':
        $pageTitle = 'Ressources';
        require_once $projectRoot . '/controllers/ressources/RessourceController.php';
        $roleRessource = is_string($_SESSION['role'] ?? null) ? $_SESSION['role'] : '';
        $idUtilisateurRessource = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        if ($idUtilisateurRessource === false || $idUtilisateurRessource <= 0) {
            $idUtilisateurRessource = null;
        }
        $matiereChoisie = is_string($_GET['matiere'] ?? null) ? trim($_GET['matiere']) : '';
        try {
            $ressourceController = new RessourceController(
                new RessourceModel(require $projectRoot . '/private/bdd.php')
            );
            $ressources = $ressourceController->lister(
                $roleRessource,
                $idUtilisateurRessource,
                $matiereChoisie
            );
            $matieres = $ressourceController->listerMatieres(
                $roleRessource,
                $idUtilisateurRessource
            );
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du chargement des ressources (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            $ressources = [];
            $matieres = [];
            $erreurRessource = 'Les ressources sont temporairement indisponibles. Veuillez réessayer.';
        }
        $pageView = $projectRoot . '/views/ressources/ressource.php';
        break;

    case 'ajouter-ressource':
        $pageTitle = 'Déposer une ressource';
        if (($_SESSION['role'] ?? null) !== 'professeur') {
            http_response_code(403);
            $pageTitle = 'Accès refusé';
            $erreurRessource = 'Cette page est réservée aux professeurs.';
            $pageView = $projectRoot . '/views/commun/accesRefuse.php';
            break;
        }

        $idProfesseur = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        if ($idProfesseur === false || $idProfesseur <= 0) {
            header('Location: index.php?page=connexion');
            exit;
        }

        require_once $projectRoot . '/controllers/ressources/RessourceController.php';
        $valeursRessource = [
            'titre' => '',
            'matiere' => '',
            'niveau' => '',
            'description' => '',
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            foreach (array_keys($valeursRessource) as $champ) {
                $valeursRessource[$champ] = is_string($_POST[$champ] ?? null)
                    ? trim($_POST[$champ])
                    : '';
            }

            if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
                $erreurRessource = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
            } else {
                try {
                    $ressourceController = new RessourceController(
                        new RessourceModel(require $projectRoot . '/private/bdd.php')
                    );
                    $ressourceController->ajouter(
                        $idProfesseur,
                        $valeursRessource['titre'],
                        $valeursRessource['description'],
                        $valeursRessource['niveau'],
                        $valeursRessource['matiere'],
                        is_array($_FILES['fichier'] ?? null) ? $_FILES['fichier'] : []
                    );
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    header('Location: index.php?page=ressources&ajout=en_attente');
                    exit;
                } catch (InvalidArgumentException $exception) {
                    $erreurRessource = $exception->getMessage();
                } catch (PDOException $exception) {
                    error_log(sprintf(
                        'Erreur de base de données lors du dépôt d’une ressource (SQLSTATE %s, code pilote %s).',
                        $exception->getCode(),
                        $exception->errorInfo[1] ?? 'inconnu'
                    ));
                    $erreurRessource = 'La ressource n’a pas pu être enregistrée. Veuillez réessayer.';
                } catch (RuntimeException $exception) {
                    error_log('Erreur lors du dépôt d’une ressource : ' . $exception->getMessage());
                    $erreurRessource = $exception->getMessage();
                }
            }
        }

        $pageView = $projectRoot . '/views/ressources/ajouterRessource.php';
        break;

    case 'valider-ressource':
        if (($_SESSION['role'] ?? null) !== 'admin') {
            http_response_code(403);
            $pageTitle = 'Accès refusé';
            $erreurRessource = 'Cette action est réservée aux administrateurs.';
            $pageView = $projectRoot . '/views/commun/accesRefuse.php';
            break;
        }

        if (
            ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !isValidCsrfToken($_POST['csrf_token'] ?? null)
        ) {
            header('Location: index.php?page=ressources&erreur=formulaire_expire');
            exit;
        }

        $idRessource = filter_var($_POST['id_ressource'] ?? null, FILTER_VALIDATE_INT);
        $statutRessource = $_POST['statut'] ?? null;
        if (
            $idRessource === false
            || $idRessource <= 0
            || !is_string($statutRessource)
            || !in_array($statutRessource, ['approuve', 'refuse'], true)
        ) {
            header('Location: index.php?page=ressources&erreur=action_invalide');
            exit;
        }

        require_once $projectRoot . '/controllers/ressources/RessourceController.php';
        try {
            $ressourceController = new RessourceController(
                new RessourceModel(require $projectRoot . '/private/bdd.php')
            );
            if (!$ressourceController->validerStatut($idRessource, $statutRessource)) {
                header('Location: index.php?page=ressources&erreur=ressource_introuvable');
                exit;
            }
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: index.php?page=ressources&validation=ok');
            exit;
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors de la validation d’une ressource (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            header('Location: index.php?page=ressources&erreur=validation_echec');
            exit;
        }

    case 'telecharger-ressource':
        $idRessource = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($idRessource === false || $idRessource <= 0) {
            http_response_code(404);
            exit;
        }

        require_once $projectRoot . '/controllers/ressources/RessourceController.php';
        try {
            $role = is_string($_SESSION['role'] ?? null) ? $_SESSION['role'] : '';
            $idUtilisateur = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
            if ($idUtilisateur === false || $idUtilisateur <= 0) {
                $idUtilisateur = null;
            }
            $ressourceController = new RessourceController(
                new RessourceModel(require $projectRoot . '/private/bdd.php')
            );
            $telechargement = $ressourceController->cheminTelechargement(
                $idRessource,
                $role,
                $idUtilisateur
            );
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du téléchargement d’une ressource (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            http_response_code(500);
            exit('Le téléchargement est temporairement indisponible.');
        } catch (RuntimeException $exception) {
            error_log('Erreur lors du téléchargement d’une ressource : ' . $exception->getMessage());
            http_response_code(404);
            exit('Fichier introuvable.');
        }

        if ($telechargement === null) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: application/pdf');
        header('Content-Length: ' . filesize($telechargement['chemin']));
        header('Content-Disposition: attachment; filename="ressource-' . $idRessource . '.pdf"');
        header('X-Content-Type-Options: nosniff');
        readfile($telechargement['chemin']);
        exit;

    case 'parents':
    case 'professeurs':
    case 'eleves':
        if (($_SESSION['role'] ?? null) !== 'admin') {
            http_response_code(403);
            $pageTitle = 'Accès refusé';
            $erreurRessource = 'Cette page est réservée aux administrateurs.';
            $pageView = $projectRoot . '/views/commun/accesRefuse.php';
            break;
        }

        $rolesAdmin = [
            'parents' => ['role' => 'parent', 'titre' => 'Parents'],
            'professeurs' => ['role' => 'professeur', 'titre' => 'Professeurs'],
            'eleves' => ['role' => 'eleve', 'titre' => 'Élèves'],
        ];
        $pageTitle = 'Gestion des ' . strtolower($rolesAdmin[$requestedPage]['titre']);
        $titreListeAdmin = $rolesAdmin[$requestedPage]['titre'];
        try {
            $bdd = require $projectRoot . '/private/bdd.php';
            $requete = $bdd->prepare(
                'SELECT utilisateur.id_utilisateur, utilisateur.nom, utilisateur.prenom,
                        utilisateur.mail, utilisateur.statut, Professeur.statut_validation
                 FROM utilisateur
                 LEFT JOIN Professeur
                    ON Professeur.id_utilisateur = utilisateur.id_utilisateur
                 WHERE utilisateur.enum_role = :role
                 ORDER BY utilisateur.nom, utilisateur.prenom'
            );
            $requete->execute(['role' => $rolesAdmin[$requestedPage]['role']]);
            $utilisateursAdmin = $requete->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du chargement des comptes (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            $utilisateursAdmin = [];
            $erreurAdmin = 'Les comptes sont temporairement indisponibles. Veuillez réessayer.';
        }
        $pageView = $projectRoot . '/views/admin/utilisateurs.php';
        break;

    case 'valider-professeur':
        if (($_SESSION['role'] ?? null) !== 'admin') {
            http_response_code(403);
            exit('Accès refusé');
        }
        if (
            ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !isValidCsrfToken($_POST['csrf_token'] ?? null)
        ) {
            header('Location: index.php?page=professeurs');
            exit;
        }

        $idProfesseur = filter_var($_POST['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        $statutValidation = $_POST['statut_validation'] ?? null;
        if (
            $idProfesseur === false
            || $idProfesseur <= 0
            || !is_string($statutValidation)
            || !in_array($statutValidation, ['approuve', 'refuse'], true)
        ) {
            header('Location: index.php?page=professeurs');
            exit;
        }

        try {
            $bdd = require $projectRoot . '/private/bdd.php';
            $requete = $bdd->prepare(
                'UPDATE Professeur
                 SET statut_validation = :statut
                 WHERE id_utilisateur = :id_professeur
                   AND statut_validation = :en_attente'
            );
            $requete->execute([
                'statut' => $statutValidation,
                'id_professeur' => $idProfesseur,
                'en_attente' => 'en_attente',
            ]);
            if ($requete->rowCount() !== 1) {
                header('Location: index.php?page=professeurs&erreur=profil_introuvable');
                exit;
            }
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors de la validation d’un professeur (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            header('Location: index.php?page=professeurs&erreur=validation_echec');
            exit;
        }
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        header('Location: index.php?page=professeurs&validation=ok');
        exit;

    case 'annuaire':
        $pageTitle = 'Professeurs particuliers';
        try {
            require $projectRoot . '/controllers/accueil/accueil.php';
            $pageView = $projectRoot . '/views/accueil/accueil.php';
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du chargement de l’annuaire (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            http_response_code(500);
            $erreurRessource = 'L’annuaire est temporairement indisponible. Veuillez réessayer.';
            $pageView = $projectRoot . '/views/commun/accesRefuse.php';
        }
        break;

    case 'demander-seance':
        $pageTitle = 'Demander une séance';
        if (($_SESSION['role'] ?? null) !== 'parent') {
            header('Location: index.php?page=connexion');
            exit;
        }

        $idParent = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        $idProfesseurDemande = filter_var(
            ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
                ? ($_POST['id_professeur'] ?? null)
                : ($_GET['id'] ?? null),
            FILTER_VALIDATE_INT
        );
        if ($idParent === false || $idParent <= 0 || $idProfesseurDemande === false || $idProfesseurDemande <= 0) {
            http_response_code(404);
            $pageTitle = 'Professeur introuvable';
            break;
        }

        require_once $projectRoot . '/models/SeanceModel.php';
        try {
            $seanceModel = new SeanceModel(require $projectRoot . '/private/bdd.php');
            $professeur = $seanceModel->rechercherProfesseurApprouve($idProfesseurDemande);
            if ($professeur === null) {
                http_response_code(404);
                $pageTitle = 'Professeur introuvable';
                break;
            }

            $enfants = $seanceModel->listerEnfantsDuParent($idParent);
            $minimumDateTime = (new DateTimeImmutable('now', new DateTimeZone('Europe/Paris')))
                ->modify('+1 minute')
                ->format('Y-m-d\TH:i');
            $idEnfantChoisi = 0;
            $dateDebutChoisie = '';
            $dateFinChoisie = '';

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $idEnfantChoisi = filter_var($_POST['id_enfant'] ?? null, FILTER_VALIDATE_INT);
                if ($idEnfantChoisi === false) {
                    $idEnfantChoisi = 0;
                }
                $dateDebutChoisie = is_string($_POST['date_debut'] ?? null) ? $_POST['date_debut'] : '';
                $dateFinChoisie = is_string($_POST['date_fin'] ?? null) ? $_POST['date_fin'] : '';

                if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
                    $erreurDemande = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
                } else {
                    try {
                        $seanceModel->creerDemande(
                            $idParent,
                            $idEnfantChoisi,
                            $idProfesseurDemande,
                            is_string($_POST['date_debut'] ?? null) ? $_POST['date_debut'] : '',
                            is_string($_POST['date_fin'] ?? null) ? $_POST['date_fin'] : ''
                        );
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                        header('Location: index.php?page=mes-seances&demande=envoyee');
                        exit;
                    } catch (InvalidArgumentException | DomainException $exception) {
                        $erreurDemande = $exception->getMessage();
                    } catch (PDOException $exception) {
                        error_log(sprintf(
                            'Erreur de base de données lors de la création d’une demande de séance (SQLSTATE %s, code pilote %s).',
                            $exception->getCode(),
                            $exception->errorInfo[1] ?? 'inconnu'
                        ));
                        $erreurDemande = 'La demande n’a pas pu être enregistrée. Veuillez réessayer.';
                    }
                }
            }
            $pageView = $projectRoot . '/views/seances/demander.php';
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du chargement du formulaire de séance (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            http_response_code(500);
            $erreurRessource = 'Le formulaire est temporairement indisponible. Veuillez réessayer.';
            $pageView = $projectRoot . '/views/commun/accesRefuse.php';
        }
        break;

    case 'mes-seances':
        $pageTitle = 'Mes séances';
        if (($_SESSION['role'] ?? null) !== 'parent') {
            header('Location: index.php?page=connexion');
            exit;
        }

        $idParent = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        if ($idParent === false || $idParent <= 0) {
            header('Location: index.php?page=connexion');
            exit;
        }

        require_once $projectRoot . '/models/SeanceModel.php';
        try {
            $seanceModel = new SeanceModel(require $projectRoot . '/private/bdd.php');
            $seances = $seanceModel->listerSeancesDuParent($idParent);
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du chargement des séances du parent (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            $seances = [];
            $messageSeance = 'Vos séances sont temporairement indisponibles. Vérifiez la mise à jour de la base de données.';
            $erreurSeance = true;
        }
        $pageView = $projectRoot . '/views/seances/parent.php';
        break;

    case 'demandes-seances':
        $pageTitle = 'Demandes de séance';
        if (($_SESSION['role'] ?? null) !== 'professeur') {
            header('Location: index.php?page=connexion');
            exit;
        }

        $idProfesseur = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        if ($idProfesseur === false || $idProfesseur <= 0) {
            header('Location: index.php?page=connexion');
            exit;
        }

        require_once $projectRoot . '/models/SeanceModel.php';
        try {
            $seanceModel = new SeanceModel(require $projectRoot . '/private/bdd.php');
            $seances = $seanceModel->listerDemandesDuProfesseur($idProfesseur);
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du chargement des demandes de séance (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            $seances = [];
            $messageSeance = 'Les demandes sont temporairement indisponibles. Vérifiez la mise à jour de la base de données.';
            $erreurSeance = true;
        }
        if (isset($_SESSION['messageDecisionSeance'])) {
            $messageSeance = $_SESSION['messageDecisionSeance'];
            $erreurSeance = $_SESSION['erreurDecisionSeance'] ?? false;
            unset($_SESSION['messageDecisionSeance'], $_SESSION['erreurDecisionSeance']);
        }
        $pageView = $projectRoot . '/views/seances/professeur.php';
        break;

    case 'decision-seance':
        if (($_SESSION['role'] ?? null) !== 'professeur') {
            http_response_code(403);
            exit('Accès refusé');
        }
        if (
            ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !isValidCsrfToken($_POST['csrf_token'] ?? null)
        ) {
            $_SESSION['messageDecisionSeance'] = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
            $_SESSION['erreurDecisionSeance'] = true;
            header('Location: index.php?page=demandes-seances');
            exit;
        }

        $idProfesseur = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        $idSeance = filter_var($_POST['id_seance'] ?? null, FILTER_VALIDATE_INT);
        $decision = $_POST['decision'] ?? null;
        if (
            $idProfesseur === false || $idProfesseur <= 0
            || $idSeance === false || $idSeance <= 0
            || !is_string($decision)
            || !in_array($decision, ['acceptee', 'refusee'], true)
        ) {
            $_SESSION['messageDecisionSeance'] = 'La demande ou la décision est invalide.';
            $_SESSION['erreurDecisionSeance'] = true;
            header('Location: index.php?page=demandes-seances');
            exit;
        }

        require_once $projectRoot . '/models/SeanceModel.php';
        try {
            $seanceModel = new SeanceModel(require $projectRoot . '/private/bdd.php');
            $seanceModel->repondreDemande($idProfesseur, $idSeance, $decision);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['messageDecisionSeance'] = 'Votre réponse a été enregistrée.';
            $_SESSION['erreurDecisionSeance'] = false;
        } catch (InvalidArgumentException | DomainException $exception) {
            $_SESSION['messageDecisionSeance'] = $exception->getMessage();
            $_SESSION['erreurDecisionSeance'] = true;
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du traitement d’une demande de séance (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            $_SESSION['messageDecisionSeance'] = 'La réponse n’a pas pu être enregistrée. Veuillez réessayer.';
            $_SESSION['erreurDecisionSeance'] = true;
        }
        header('Location: index.php?page=demandes-seances');
        exit;

    case 'conversation-seance':
        $roleConversation = $_SESSION['role'] ?? null;
        if (!in_array($roleConversation, ['parent', 'professeur'], true)) {
            header('Location: index.php?page=connexion');
            exit;
        }
        $idUtilisateurConversation = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        $idSeanceConversation = filter_var(
            ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
                ? ($_POST['id_seance'] ?? null)
                : ($_GET['id'] ?? null),
            FILTER_VALIDATE_INT
        );
        if (
            $idUtilisateurConversation === false || $idUtilisateurConversation <= 0
            || $idSeanceConversation === false || $idSeanceConversation <= 0
        ) {
            http_response_code(404);
            break;
        }

        require_once $projectRoot . '/models/SeanceModel.php';
        try {
            $seanceModel = new SeanceModel(require $projectRoot . '/private/bdd.php');
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
                    $erreurConversation = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
                } else {
                    try {
                        $seanceModel->envoyerMessage(
                            $idUtilisateurConversation,
                            $roleConversation,
                            $idSeanceConversation,
                            is_string($_POST['contenu'] ?? null) ? $_POST['contenu'] : ''
                        );
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                        header('Location: index.php?page=conversation-seance&id=' . $idSeanceConversation . '&message=envoye');
                        exit;
                    } catch (InvalidArgumentException | DomainException $exception) {
                        $erreurConversation = $exception->getMessage();
                    }
                }
            }

            $conversation = $seanceModel->obtenirConversation(
                $idUtilisateurConversation,
                $roleConversation,
                $idSeanceConversation
            );
            if ($conversation === null) {
                http_response_code(404);
                $pageTitle = 'Conversation introuvable';
                break;
            }
            $pageTitle = 'Conversation de séance';
            $pageView = $projectRoot . '/views/seances/conversation.php';
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du chargement d’une conversation de séance (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            http_response_code(500);
            $erreurRessource = 'La conversation est temporairement indisponible. Veuillez réessayer.';
            $pageView = $projectRoot . '/views/commun/accesRefuse.php';
        }
        break;

    case 'notifications':
        $pageTitle = 'Notifications';
        $role = $_SESSION['role'] ?? null;
        if (!in_array($role, ['parent', 'professeur'], true)) {
            http_response_code(403);
            $erreurRessource = 'Les notifications sont réservées aux parents et aux professeurs.';
            $pageView = $projectRoot . '/views/commun/accesRefuse.php';
            break;
        }

        $idUtilisateurNotifications = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        if ($idUtilisateurNotifications === false || $idUtilisateurNotifications <= 0) {
            header('Location: index.php?page=connexion');
            exit;
        }

        require_once $projectRoot . '/models/NotificationModel.php';
        try {
            $notificationModel = new NotificationModel(require $projectRoot . '/private/bdd.php');
            $notifications = $notificationModel->lister($idUtilisateurNotifications);
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors du chargement des notifications (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            http_response_code(500);
            $notifications = [];
            $erreurNotificationsPage = 'Les notifications sont temporairement indisponibles. Vérifiez la mise à jour de la base de données.';
        }
        $pageView = $projectRoot . '/views/notifications/index.php';
        break;

    case 'marquer-notification-lue':
        if (!in_array($_SESSION['role'] ?? null, ['parent', 'professeur'], true)) {
            http_response_code(403);
            exit('Accès refusé');
        }
        if (
            ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !isValidCsrfToken($_POST['csrf_token'] ?? null)
        ) {
            header('Location: index.php?page=notifications&erreur=formulaire_expire');
            exit;
        }

        $idUtilisateurNotifications = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
        $idNotification = filter_var($_POST['id_notification'] ?? null, FILTER_VALIDATE_INT);
        if (
            $idUtilisateurNotifications === false || $idUtilisateurNotifications <= 0
            || $idNotification === false || $idNotification <= 0
        ) {
            header('Location: index.php?page=notifications&erreur=notification_introuvable');
            exit;
        }

        require_once $projectRoot . '/models/NotificationModel.php';
        try {
            $notificationModel = new NotificationModel(require $projectRoot . '/private/bdd.php');
            $notification = $notificationModel->marquerCommeLue($idUtilisateurNotifications, $idNotification);
        } catch (PDOException $exception) {
            error_log(sprintf(
                'Erreur de base de données lors de la lecture d’une notification (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            header('Location: index.php?page=notifications&erreur=indisponible');
            exit;
        }

        if ($notification === null) {
            header('Location: index.php?page=notifications&erreur=notification_introuvable');
            exit;
        }
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        if (
            $notification['type'] === 'nouveau_message'
            && $notification['id_seance'] > 0
        ) {
            header('Location: index.php?page=conversation-seance&id=' . $notification['id_seance']);
            exit;
        }
        if (
            in_array($notification['type'], ['seance_acceptee', 'seance_refusee'], true)
            && ($_SESSION['role'] ?? null) === 'parent'
            && $notification['id_seance'] > 0
        ) {
            header('Location: index.php?page=mes-seances#seance-' . $notification['id_seance']);
            exit;
        }
        header('Location: index.php?page=notifications');
        exit;

    case 'connexion':
        $pageTitle = 'Connexion';
        require $projectRoot . '/controllers/login/login.php';
        $pageView = $projectRoot . '/views/login/login.php';
        break;

    case 'deconnexion':
        require $projectRoot . '/controllers/login/logout.php';
        exit;

    default:
        http_response_code(404);
        $pageTitle = 'Page introuvable';
}

require $projectRoot . '/views/commun/header.php';

if ($pageView !== null) {
    require $pageView;
} else {
?>
    <main class="pp-container">
        <h1>Page introuvable</h1>
        <p>La page demandée n'existe pas.</p>
        <a href="index.php?page=accueil">Retour à l'accueil</a>
    </main>
<?php
}

require $projectRoot . '/views/commun/footer.php';