<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

$action = $_POST['action'] ?? '';
if (!is_string($action) || $action !== 'connexion') {
    $_SESSION['erreur'] = 'Action de connexion invalide.';
    header('Location: index.php?page=connexion');
    exit;
}

$email = $_POST['email'] ?? '';
$mdp = $_POST['mdp'] ?? '';

if (
    !is_string($email)
    || !is_string($mdp)
    || trim($email) === ''
    || $mdp === ''
    || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false
) {
    $_SESSION['erreur'] = 'Adresse e-mail ou mot de passe invalide.';
    header('Location: index.php?page=connexion');
    exit;
}

require_once dirname(__DIR__, 2) . '/models/UtilisateurModel.php';

try {
    $bdd = require dirname(__DIR__, 2) . '/private/bdd.php';
    $utilisateurModel = new UtilisateurModel($bdd);
    $utilisateur = $utilisateurModel->checklogin(trim($email), $mdp);
} catch (PDOException $exception) {
    error_log(sprintf(
        'Erreur de base de données pendant la connexion (SQLSTATE %s, code pilote %s).',
        $exception->getCode(),
        $exception->errorInfo[1] ?? 'inconnu'
    ));
    $_SESSION['erreur'] = 'Une erreur est survenue pendant la connexion. Veuillez réessayer.';
    header('Location: index.php?page=connexion');
    exit;
}

if ($utilisateur === false) {
    $_SESSION['erreur'] = 'Adresse e-mail ou mot de passe invalide.';
    header('Location: index.php?page=connexion');
    exit;
}

session_regenerate_id(true);
$_SESSION['id_utilisateur'] = (int) $utilisateur['id_utilisateur'];
$_SESSION['role'] = $utilisateur['enum_role'];
$_SESSION['nom'] = $utilisateur['nom'];
$_SESSION['prenom'] = $utilisateur['prenom'];
$_SESSION['mail'] = $utilisateur['mail'];

header('Location: index.php?page=accueil');
exit;