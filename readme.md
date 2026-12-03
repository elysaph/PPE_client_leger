# ProxiProf

Application web de mise en relation entre des élèves et des professeurs particuliers. Ce projet est réalisé dans le cadre d'un PPE de BTS SIO, option SLAM.

> **État du projet :** la page d'accueil, le formulaire d'inscription et le schéma de base de données sont présents. La création effective d'un compte, l'authentification et les fonctionnalités de gestion restent à développer.

## Présentation

ProxiProf a pour objectif d'aider les élèves et leurs familles à trouver un professeur particulier correspondant à leur matière et à leur secteur géographique.

La page d'accueil actuellement implémentée permet de :

- consulter les profils de professeurs enregistrés en base ;
- filtrer les profils par matière et par code postal ;
- afficher sur une carte les professeurs disposant de coordonnées géographiques ;
- visualiser les informations disponibles sur chaque profil.

La page d'inscription est accessible à l'adresse `public/index.php?page=inscription`. Elle affiche le formulaire, mais son traitement côté serveur n'est pas encore implémenté.

La carte repose sur **Leaflet** et les tuiles cartographiques d'**OpenStreetMap**. Les profils et leurs coordonnées proviennent de la base de données. Le projet ne contient pas encore de données de démonstration : après une installation neuve, il faut ajouter des professeurs en base pour voir des résultats.

## Technologies et framework

- **PHP natif**, sans framework PHP (pas de Laravel, Symfony ou autre framework installé) ;
- **MySQL ou MariaDB** pour la base de données ;
- **PDO** pour la connexion PHP à MySQL ;
- **HTML, CSS et JavaScript** pour l'interface et les filtres de la page d'accueil ;
- **Leaflet** pour l'affichage cartographique ;
- **XAMPP** peut être utilisé pour exécuter le projet en local sous Windows.

L'arborescence est organisée selon une approche **inspirée du modèle MVC**, mais l'application n'applique pas encore une séparation stricte entre les trois couches. En particulier, le modèle `model/model.php` est vide et la requête SQL de la page d'accueil est actuellement exécutée directement dans son contrôleur.

## Architecture du projet

```text
controller/       Contrôleurs regroupés par fonctionnalité
model/            Couche d'accès aux données (à compléter)
private/          Connexion à la base et script SQL
public/           Point d'entrée web de l'application
view/             Vues PHP et feuille de style
```

### Rôle des fichiers principaux

- `public/index.php` : point d'entrée de l'application. Il affiche la page d'accueil par défaut ou la vue d'inscription lorsque `page=inscription` est demandé.
- `controller/accueil/accueil.php` : ouvre la connexion PDO, récupère les professeurs en base et transmet le résultat à la vue.
- `view/accueil/accueil.php` : affiche les filtres, la carte et les profils. Le JavaScript de cette page met à jour les résultats et les marqueurs.
- `view/style.css` : contient les styles de la page d'accueil et les règles générales de présentation.
- `private/bdd.php` : configure et retourne la connexion PDO.
- `private/script.sql` : crée la base `proxiprof` et ses tables.

### Parcours d'une requête

```text
Navigateur
    → public/index.php
        ├─ page=accueil (par défaut)
        │   → contrôleur d'accueil → connexion PDO / base MySQL
        │   → vue d'accueil
        └─ page=inscription
            → vue d'inscription
```

Dans une architecture MVC plus complète, le contrôleur déléguerait les requêtes SQL à des fonctions du modèle, puis transmettrait les données à la vue. C'est une évolution possible du projet.

### Modules prévus dans l'arborescence

Les dossiers des contrôleurs et des vues prévoient notamment des modules pour les élèves, les parents, les professeurs, les inscriptions et l'authentification. Leur présence dans l'arborescence ne signifie pas que ces fonctionnalités sont déjà opérationnelles.

## Base de données

La base `proxiprof`, définie dans `private/script.sql`, contient notamment :

- `utilisateur` : informations communes aux comptes et rôle de l'utilisateur ;
- `Professeur`, `Enfant` et `Parent` : informations propres à chaque type de compte ;
- `Matiere` et `Enseigner` : matières et association entre matières et professeurs ;
- `Disponibilite` : disponibilités des professeurs ;
- `Seance` et `Collaborer` : séances et relations entre élèves et professeurs ;
- `Ressource`, `Acceder` et `identification_matiere` : ressources pédagogiques et leurs associations ;
- `Avis` et `recevoir` : avis et association au professeur concerné.

Plusieurs tables utilisent des clés étrangères pour relier ces données aux utilisateurs ou aux autres entités.

## Installation locale avec XAMPP

1. Installer et démarrer **Apache** et **MySQL** depuis le panneau de contrôle XAMPP.
2. Placer le projet dans le dossier `htdocs` d'Apache. Par exemple :

   ```text
   C:\xampp\htdocs\Promo_321_2027\PPE_client_leger\PPE_client_leger
   ```

3. Ouvrir phpMyAdmin, puis importer le fichier `private/script.sql`. Le script crée la base `proxiprof` et ses tables.
4. Vérifier les paramètres de connexion dans `private/bdd.php`. Par défaut, ils sont :

   | Paramètre | Valeur par défaut |
   | --- | --- |
   | Hôte | `127.0.0.1` |
   | Base | `proxiprof` |
   | Utilisateur | `root` |
   | Mot de passe | vide |

   Les valeurs peuvent être remplacées par les variables d'environnement `DB_HOST`, `DB_NAME`, `DB_USER` et `DB_PASSWORD`.

5. Accéder au projet depuis le navigateur, par exemple :

   ```text
   http://localhost/Promo_321_2027/PPE_client_leger/PPE_client_leger/public/
   ```

   Adapter l'URL si le dossier du projet porte un autre nom ou est placé ailleurs dans `htdocs`.

Il faut accéder au projet par Apache via `public/`, et non ouvrir directement un fichier PHP ou HTML depuis l'explorateur de fichiers. `public/index.php` constitue le point d'entrée et charge les vues ainsi que la feuille de style.

## Sécurité et limites actuelles

- La connexion à la base utilise PDO et active les exceptions en cas d'erreur.
- La vue d'accueil échappe les valeurs affichées en HTML.
- Les fichiers de connexion sont rangés dans `private/`. Avec la configuration XAMPP classique, où `htdocs` reste la racine web, ce dossier peut néanmoins être adressé par une URL : pour un déploiement, il faut configurer la racine web sur `public/` ou interdire explicitement l'accès HTTP à `private/`.
- Le formulaire d'inscription est affiché, mais sa soumission n'enregistre pas encore de compte. L'authentification, les autorisations par rôle et les opérations de gestion restent à implémenter.
- Les identifiants par défaut de XAMPP sont destinés au développement local ; ils ne doivent pas être conservés pour une mise en production.
- Google Fonts, Leaflet et les tuiles OpenStreetMap sont chargés depuis des services externes : leur affichage nécessite une connexion Internet.

## Pistes d'évolution

1. Déplacer les requêtes SQL dans `model/model.php` et faire appeler ce modèle par les contrôleurs.
2. Mettre en place l'authentification, la gestion des sessions et les droits associés aux rôles.
3. Développer et tester les opérations de création, consultation, modification et suppression des élèves, parents et professeurs.
4. Compléter la gestion des inscriptions, des séances et des ressources pédagogiques.
5. Ajouter des données de test et des tests automatisés.
