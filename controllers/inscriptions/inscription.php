<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__, 2) . '/models/UtilisateurModel.php';

class InscriptionController
{
    private $utilisateurModel;

    public function __construct($bdd)
    {
        $this->utilisateurModel = new UtilisateurModel($bdd);
    }

    public function create()
    {
        $prenom = $this->getPostString('prenom');
        $nom = $this->getPostString('nom');
        $mail = $this->getPostString('mail');
        $role = $this->getPostString('enum_role');
        $mdp = $_POST['mdp'] ?? '';

        if ($prenom === '' || $nom === '' || $mail === '' || !is_string($mdp) || $mdp === '') {
            $this->redirectWithError('Veuillez remplir tous les champs obligatoires.');
        }

        if (filter_var($mail, FILTER_VALIDATE_EMAIL) === false) {
            $this->redirectWithError('Adresse e-mail invalide.');
        }

        if (!in_array($role, ['parent', 'professeur'], true)) {
            $this->redirectWithError('Veuillez choisir un rôle valide.');
        }

        if ($role === 'parent') {
            $donneesSpecifiques = [
                'profession' => $this->getPostString('profession'),
            ];
            if ($donneesSpecifiques['profession'] === '') {
                $this->redirectWithError('Veuillez indiquer votre profession.');
            }
        } else {
            $tarif = $this->getPostString('tarif');
            $donneesSpecifiques = [
                'code_postal' => $this->getPostString('code_postal'),
                'matiere' => $this->getPostString('matiere'),
                'tarif' => $tarif,
            ];

            if (
                preg_match('/\A\d{5}\z/', $donneesSpecifiques['code_postal']) !== 1
                || $donneesSpecifiques['matiere'] === ''
                || !is_numeric($tarif)
                || (float) $tarif < 0
            ) {
                $this->redirectWithError('Veuillez vérifier les informations du professeur.');
            }
        }

        try {
            $this->utilisateurModel->ajouterUtilisateur(
                $prenom,
                $nom,
                $mail,
                $mdp,
                $role,
                $donneesSpecifiques
            );
        } catch (GeocodageException $exception) {
            $this->redirectWithError($exception->getMessage());
        } catch (InvalidArgumentException $exception) {
            $this->redirectWithError($exception->getMessage());
        } catch (PDOException $exception) {
            $isDuplicateEmail = $exception->getCode() === '23000'
                && isset($exception->errorInfo[1])
                && (int) $exception->errorInfo[1] === 1062;

            if ($isDuplicateEmail) {
                $this->redirectWithError('Cette adresse e-mail est déjà utilisée.');
            }

            error_log(sprintf(
                'Erreur de base de données lors de l’inscription (SQLSTATE %s, code pilote %s).',
                $exception->getCode(),
                $exception->errorInfo[1] ?? 'inconnu'
            ));
            $this->redirectWithError('Une erreur est survenue lors de la création du compte. Veuillez réessayer.');
        }

        $_SESSION['messageSucces'] = 'Votre compte a bien été créé. Vous pouvez vous connecter.';
        header('Location: index.php?page=connexion');
        exit;
    }

    private function getPostString($key)
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private function redirectWithError($message)
    {
        $_SESSION['erreur'] = $message;
        header('Location: index.php?page=inscription');
        exit;
    }
}

if (isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'ajouter':
            try {
                $bdd = require dirname(__DIR__, 2) . '/private/bdd.php';
                $utilisateurController = new InscriptionController($bdd);
                $utilisateurController->create();
            } catch (PDOException $exception) {
                error_log(sprintf(
                    'Erreur de connexion à la base pendant l’inscription (SQLSTATE %s).',
                    $exception->getCode()
                ));
                $_SESSION['erreur'] = 'Une erreur est survenue lors de la création du compte. Veuillez réessayer.';
                header('Location: index.php?page=inscription');
                exit;
            }
            break;

        default:
            $_SESSION['erreur'] = 'Action d’inscription invalide.';
            header('Location: index.php?page=inscription');
            exit;
    }
}
