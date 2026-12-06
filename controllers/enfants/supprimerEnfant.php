<?php

if (($_SESSION['role'] ?? null) !== 'parent') {
    header('Location: index.php?page=connexion');
    exit;
}

$idParent = filter_var($_SESSION['id_utilisateur'] ?? null, FILTER_VALIDATE_INT);
if ($idParent === false || $idParent <= 0) {
    header('Location: index.php?page=connexion');
    exit;
}

require_once __DIR__ . '/EnfantController.php';
$bdd = require dirname(__DIR__, 2) . '/private/bdd.php';
$enfantController = new EnfantController($bdd);

$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$idEnfantBrut = $methode === 'POST'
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

if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

if ($methode === 'POST') {
    $tokenSoumis = $_POST['csrf_token'] ?? null;
    if (!is_string($tokenSoumis) || !hash_equals($csrfToken, $tokenSoumis)) {
        header('Location: index.php?page=enfants&erreur=formulaire_expire');
        exit;
    }

    try {
        if (!$enfantController->supprimerEnfantPourParent($idEnfant, $idParent)) {
            header('Location: index.php?page=enfants&erreur=enfant_introuvable');
            exit;
        }

        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        header('Location: index.php?page=enfants&suppression=ok');
        exit;
    } catch (DomainException $exception) {
        header('Location: index.php?page=enfants&erreur=suppression_bloquee');
        exit;
    } catch (PDOException $exception) {
        error_log(sprintf(
            'Erreur de base de données lors de la suppression d’un enfant (SQLSTATE %s, code pilote %s).',
            $exception->getCode(),
            $exception->errorInfo[1] ?? 'inconnu'
        ));
        header('Location: index.php?page=enfants&erreur=suppression_echec');
        exit;
    } catch (RuntimeException $exception) {
        error_log('Erreur lors de la suppression d’un enfant : ' . $exception->getMessage());
        header('Location: index.php?page=enfants&erreur=suppression_echec');
        exit;
    }
}

$pageView = dirname(__DIR__, 2) . '/views/enfants/supprimerEnfant.php';
