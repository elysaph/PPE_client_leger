<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$projectRoot = dirname(__DIR__);
$requestedPage = $_GET['page'] ?? 'accueil';
$requestedPage = is_string($requestedPage) ? $requestedPage : '';
$pageView = null;

switch ($requestedPage) {
    case 'accueil':
    case 'homepage':
        $pageTitle = 'Accueil';
        $roleAccueil = [
            'parent' => $projectRoot . '/views/accueil/accueil_parent.php',
            'professeur' => $projectRoot . '/views/accueil/accueil_professeur.php',
        ];
        $role = $_SESSION['role'] ?? null;

        if (is_string($role) && isset($roleAccueil[$role])) {
            $pageView = $roleAccueil[$role];
        } else {
            require $projectRoot . '/controllers/accueil/accueil.php';
            $pageView = $projectRoot . '/views/accueil/accueil.php';
        }
        break;

    case 'inscription':
        $pageTitle = 'Inscription';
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
        $bdd = require $projectRoot . '/private/bdd.php';
        $enfantController = new EnfantController($bdd);
        $enfants = $enfantController->afficherEnfants($idParent);
        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $csrfToken = $_SESSION['csrf_token'];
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
        $bdd = require $projectRoot . '/private/bdd.php';
        $enfantController = new EnfantController($bdd);

        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $csrfToken = $_SESSION['csrf_token'];
        $valeursFormulaire = [
            'prenom' => '',
            'nom' => '',
            'mail' => '',
            'tranche_age' => '',
            'niveau' => '',
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $tokenSoumis = $_POST['csrf_token'] ?? null;
            if (!is_string($tokenSoumis) || !hash_equals($csrfToken, $tokenSoumis)) {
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
        $bdd = require $projectRoot . '/private/bdd.php';
        $enfantController = new EnfantController($bdd);
        $idEnfantBrut = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
            ? ($_POST['id_utilisateur'] ?? null)
            : ($_GET['id'] ?? null);
        $idEnfant = filter_var($idEnfantBrut, FILTER_VALIDATE_INT);

        if ($idEnfant === false || $idEnfant <= 0) {
            header('Location: index.php?page=enfants&erreur=enfant_introuvable');
            exit;
        }

        $enfant = $enfantController->rechercherEnfantPourParent($idEnfant, $idParent);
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

            if (
                preg_match('/\A.{1,20}\z/u', $trancheAge) !== 1
                || preg_match('/\A.{1,50}\z/u', $niveau) !== 1
            ) {
                $erreurFormulaire = 'La tranche d’âge et le niveau sont obligatoires et doivent respecter leur longueur maximale.';
                $enfant = new Enfant($idEnfant, $trancheAge, $niveau);
            } else {
                if (!$enfantController->modifierEnfant(new Enfant($idEnfant, $trancheAge, $niveau), $idParent)) {
                    throw new RuntimeException('La modification de l’enfant a échoué.');
                }

                header('Location: index.php?page=enfants&modification=ok');
                exit;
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
        $pageView = $projectRoot . '/views/ressources/ressource.php';
        break;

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