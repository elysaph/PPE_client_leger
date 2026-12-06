# ProxiProf

Application web de mise en relation entre des élèves et des professeurs particuliers. Ce projet constitue le projet final de BTS SIO, option SLAM.

> **État du projet :** l'application comprend l'inscription et la connexion, des espaces par rôle, la gestion des enfants, les demandes de séance, les conversations privées après acceptation, des notifications et le dépôt de ressources avec validation par un administrateur.

## Présentation

ProxiProf a pour objectif d'aider les élèves et leurs familles à trouver un professeur particulier correspondant à leur matière et à leur secteur géographique.

La page d'accueil actuellement implémentée permet de :

- consulter les profils de professeurs enregistrés en base ;
- filtrer les profils par matière et par code postal ;
- afficher sur une carte les professeurs disposant de coordonnées géographiques ;
- visualiser les informations disponibles sur chaque profil.

Les pages sont servies par `public/index.php`. Les ressources approuvées sont accessibles depuis `?page=ressources`; les professeurs peuvent déposer un PDF qui reste en attente jusqu'à la validation d'un administrateur.

La carte repose sur **Leaflet** et les tuiles cartographiques d'**OpenStreetMap**. Les profils et leurs coordonnées proviennent de la base de données. Le projet ne contient pas encore de données de démonstration : après une installation neuve, il faut ajouter des professeurs en base pour voir des résultats.

## Fonctionnement du site

ProxiProf facilite la recherche d'un professeur particulier en réunissant les profils, les matières enseignées et les informations de localisation dans une même interface. L'application distingue les accès selon le rôle du compte afin que chaque utilisateur retrouve les fonctions qui le concernent.

| Profil | Fonctions principales |
| --- | --- |
| Visiteur | Parcourir les profils approuvés, filtrer par matière ou code postal et consulter les ressources publiées. |
| Parent | Créer et gérer les profils de ses enfants, demander une séance à un professeur approuvé, suivre les notifications et échanger avec lui après acceptation. |
| Professeur | Gérer son espace, choisir une matière dans la liste proposée, répondre aux demandes de séance et déposer une ressource pédagogique au format PDF. |
| Élève | Consulter les ressources approuvées. |
| Administrateur | Gérer les comptes et examiner les demandes de validation des professeurs et des ressources. |

Un parcours représentatif commence par la recherche d'un professeur depuis la page d'accueil. Un parent peut gérer le profil de son enfant puis proposer une date et une heure à un professeur approuvé. Le professeur accepte ou refuse la demande; le parent reçoit une notification de sa réponse. Après acceptation, le parent et le professeur concernés peuvent échanger dans une conversation liée à la séance et reçoivent une notification à chaque nouveau message. Les coordonnées personnelles ne sont pas affichées. Un professeur peut aussi déposer un PDF, qui reste privé et en attente de validation; l'administrateur peut l'approuver ou le refuser.

L'application est réalisée en PHP natif avec une organisation inspirée du modèle MVC : le routeur reçoit les requêtes, les contrôleurs coordonnent les actions, les modèles accèdent à la base MySQL/MariaDB et les vues produisent les pages. PDO assure l'accès à la base. La relation enfant-parent est conservée en base et vérifiée côté serveur afin qu'un parent ne puisse gérer que ses propres enfants. Les rôles limitent l'accès aux actions, les formulaires sensibles utilisent des jetons CSRF, et les PDF sont vérifiés puis stockés hors de l'accès web direct avant d'être servis par une route contrôlée.

Pour présenter le parcours de bout en bout, préparer des comptes de démonstration pour les rôles nécessaires, un profil professeur visible sur la page d'accueil et un petit PDF de test (10 Mo maximum). Utiliser des données fictives. Après une installation neuve, aucun compte ni jeu de données de démonstration n'est fourni; la carte et les services externes nécessitent également une connexion Internet.

La migration de base de données permet d'ajouter les champs et relations nécessaires à une base déjà existante. Les enfants historiques sans parent connu restent à associer manuellement : l'application ne choisit pas un parent au hasard. La version actuelle met l'accent sur la recherche de professeurs, les espaces par rôle et les ressources; la gestion complète des séances et demandes de cours reste une évolution possible.

## Technologies et framework

- **PHP natif**, sans framework PHP (pas de Laravel, Symfony ou autre framework installé) ;
- **MySQL ou MariaDB** pour la base de données ;
- **PDO** pour la connexion PHP à MySQL ;
- **HTML, CSS et JavaScript** pour l'interface et les filtres de la page d'accueil ;
- **Leaflet** pour l'affichage cartographique ;
- **XAMPP** peut être utilisé pour exécuter le projet en local sous Windows.

L'arborescence suit une approche **inspirée du modèle MVC**, sans séparation stricte dans tous les modules. Par exemple, la requête SQL de la page d'accueil est encore exécutée directement dans son contrôleur; le module de ressources utilise un modèle dédié.

## Architecture du projet

```text
controllers/      Contrôleurs regroupés par fonctionnalité
models/           Accès aux données
private/          Connexion, schéma, migrations et fichiers protégés
public/           Point d'entrée web de l'application
views/            Vues PHP et feuille de style
```

### Rôle des fichiers principaux

- `public/index.php` : point d'entrée et routeur de l'application.
- `controllers/accueil/accueil.php` : récupère les profils de professeurs approuvés.
- `views/accueil/accueil.php` : affiche les filtres, la carte et les profils.
- `models/RessourceModel.php` : lit et enregistre les ressources et leurs validations.
- `models/SeanceModel.php` et `models/NotificationModel.php` : gèrent les séances, les messages et les notifications associées.
- `views/style.css` : styles de l'application.
- `private/bdd.php` : configure et retourne la connexion PDO.
- `private/script.sql` : crée la base `proxiprof` et ses tables.

### Parcours d'une requête

```text
Navigateur → public/index.php → contrôleur/modèle → vue
```

Dans une architecture MVC plus complète, le contrôleur déléguerait les requêtes SQL à des fonctions du modèle, puis transmettrait les données à la vue. C'est une évolution possible du projet.

### Modules prévus dans l'arborescence

Les routes d'administration et les pages par rôle sont protégées par le routeur. Les dépôts de ressources sont stockés sous `private/uploads/ressources` et ne sont servis qu'à travers le contrôleur de téléchargement.

## Base de données

La base `proxiprof`, définie dans `private/script.sql`, contient notamment :

- `utilisateur` : informations communes aux comptes et rôle de l'utilisateur ;
- `Professeur`, `Enfant` et `Parent` : informations propres à chaque type de compte ;
- `Matiere` et `Enseigner` : matières et association entre matières et professeurs ;
- `Disponibilite` : disponibilités des professeurs ;
- `Seance`, `message_seance` et `notification` : demandes de séance, leurs réponses, conversations privées et notifications ;
- `Collaborer` : relations entre élèves et professeurs ;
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

   Les professeurs renseignent un code postal à l'inscription; un professeur déjà inscrit peut le mettre à jour depuis son espace. Le site géocode uniquement ce code postal pour afficher un repère approximatif. Par défaut, la recherche utilise le service Nominatim d'OpenStreetMap. `GEOCODER_URL` permet de configurer un endpoint compatible et `GEOCODER_USER_AGENT` d'identifier l'application auprès du fournisseur. Les résultats sont mis en cache et les requêtes vers le service public sont limitées à une par seconde. Pour un déploiement à plus grande échelle, utiliser un fournisseur adapté et respecter sa politique d'utilisation ([politique Nominatim](https://operations.osmfoundation.org/policies/nominatim/)).

5. Accéder au projet depuis le navigateur, par exemple :

   ```text
   http://localhost/Promo_321_2027/PPE_client_leger/PPE_client_leger/public/
   ```

   Adapter l'URL si le dossier du projet porte un autre nom ou est placé ailleurs dans `htdocs`.

Pour une base existante, sauvegarder la base puis exécuter dans l'ordre `private/migrations/2026_12_06_child_resource_workflow.sql`, `private/migrations/2026_12_06_session_booking_messaging.sql` et `private/migrations/2026_12_06_notifications_and_subject_catalog.sql`. La première migration ajoute les colonnes de localisation professeur et la table de cache des codes postaux. Les enfants historiques sans parent associé ne peuvent pas être liés automatiquement : le script les laisse sans association et indique leur nombre. Associer ces lignes à leur parent avant de relancer le script pour imposer la contrainte `NOT NULL`. La deuxième prépare la table `Seance` (identifiant automatique et dates avec heure) puis crée la table des messages. La dernière ajoute les notifications et les matières proposées à l'inscription. Le script de création `private/script.sql` inclut ces éléments pour une nouvelle installation.

Le compte Apache doit pouvoir écrire dans `private/uploads/ressources`. Les dépôts acceptent les fichiers PDF jusqu'à 10 Mo; ajuster `upload_max_filesize` et `post_max_size` dans `php.ini` si nécessaire.

Il faut accéder au projet par Apache via `public/`, et non ouvrir directement un fichier PHP ou HTML depuis l'explorateur de fichiers. `public/index.php` constitue le point d'entrée et charge les vues ainsi que la feuille de style.

## Sécurité et limites actuelles

- La connexion à la base utilise PDO et active les exceptions en cas d'erreur.
- La vue d'accueil échappe les valeurs affichées en HTML.
- Les fichiers de connexion sont rangés dans `private/`. Avec la configuration XAMPP classique, où `htdocs` reste la racine web, ce dossier peut néanmoins être adressé par une URL : pour un déploiement, il faut configurer la racine web sur `public/` ou interdire explicitement l'accès HTTP à `private/`.
- Les formulaires de modification, de suppression, de déconnexion et de modération utilisent des jetons CSRF.
- Les demandes de séance vérifient côté serveur que l'enfant appartient au parent connecté et que le professeur est approuvé. Seul le professeur destinataire peut répondre; les créneaux déjà acceptés ne peuvent pas se chevaucher pour le même professeur ou le même enfant.
- Les conversations sont limitées aux deux participants d'une séance acceptée. Les adresses électroniques et numéros de téléphone ne sont pas révélés par cette fonction.
- Les notifications ne sont visibles que par leur destinataire et sont marquées comme lues par une action protégée par jeton CSRF.
- Les matières choisies à l'inscription doivent exister dans le catalogue `Matiere`; les options initiales sont définies dans le script SQL et sa migration.
- Les ressources ne sont visibles aux élèves, parents et visiteurs qu'après approbation par un administrateur.
- Les fichiers déposés sont placés dans un répertoire protégé par `.htaccess` et ne doivent pas être exposés directement par le serveur web.
- Les identifiants par défaut de XAMPP sont destinés au développement local ; ils ne doivent pas être conservés pour une mise en production.
- Google Fonts, Leaflet et les tuiles OpenStreetMap sont chargés depuis des services externes : leur affichage nécessite une connexion Internet.

## Pistes d'évolution

1. Ajouter des tests automatisés pour les parcours par rôle et les migrations.
2. Ajouter une notification au professeur lors d'une nouvelle demande de séance.
3. Configurer la racine web directement sur `public/` pour les déploiements.
