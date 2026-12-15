# WorkSpace+
Application web de réservation de salles de réunion, de salles de cours et d'espaces de travail. Elle facilite la recherche, la réservation, la planification et la gestion des espaces disponibles. (PHP, MySQL, XAMPP).

## Lancement
1. Placer le dossier `workspace-plus` dans `C:\xampp\htdocs`
2. Démarrer Apache et MySQL dans le XAMPP Control Panel
3. Importer `database/workspace_plus.sql` dans phpMyAdmin
4. Copier `config/database.example.php` sous le nom `config/database.php`
5. Ouvrir http://localhost/workspace-plus/public/

## Comptes de démonstration (mot de passe : demo123)
- demandeur@demo.cm
- gestionnaire@demo.cm
- admin@demo.cm

## Structure du projet

### Racine
| Fichier | Rôle |
|---|---|
| `README.md` | Présentation et guide du projet |
| `.gitignore` | Liste les fichiers que Git doit ignorer |

### api/ (traitements côté serveur)
| Fichier | Rôle |
|---|---|
| `securite.php` | Ouvre la session, gère le jeton et contrôle les rôles |
| `connexion.php` | Vérifie les identifiants et redirige selon le rôle |
| `deconnexion.php` | Détruit la session |
| `reserver.php` | Contrôle, puis enregistre ou modifie une demande |
| `annuler.php` | Annule une demande en attente |
| `traiter.php` | Accepte ou refuse une demande |
| `indisponibilite.php` | Enregistre une indisponibilité |
| `utilisateur.php` | Gère les comptes et les rôles |
| `referentiel.php` | Gère les bâtiments et les équipements |
| `salle.php` | Gère les salles et leurs photos |
| `notification.php` | Marque les notifications comme lues |
| `inscription.php` | Crée un compte Demandeur, actif immédiatement |
| `oubli.php` | Crée un lien de réinitialisation |
| `reinitialiser.php` | Enregistre le nouveau mot de passe |
| `envoyer_email.php` | Envoi d'e-mail (simulé pour le moment) |
| `PHPMailer/` | Bibliothèque d'envoi d'e-mails |

### config/ (connexion à la base)
| Fichier | Rôle |
|---|---|
| `database.php` | Réglages réels de connexion, non partagé avec Git |
| `database.example.php` | Modèle à copier pour créer `database.php` |
| `.htaccess` | Interdit l'accès au dossier depuis le navigateur |
| `mail.php` | Identifiants Gmail, ignorés par Git |
| `mail.example.php` | Modèle de configuration e-mail |

### database/ (base de données)
| Fichier | Rôle |
|---|---|
| `workspace_plus.sql` | Crée les tables, les règles automatiques et les données de démonstration |
| `.htaccess` | Interdit l'accès au dossier depuis le navigateur |

### public/ (pages vues par l'utilisateur)
| Fichier | Rôle |
|---|---|
| `index.php` | Page de connexion |
| `demandeur.php` | Tableau de bord du demandeur |
| `salles.php` | Catalogue des salles et filtres de recherche |
| `salle.php` | Détails et disponibilités d'une salle |
| `gestionnaire.php` | Espace du gestionnaire |
| `administrateur.php` | Espace de l'administrateur |
| `inclus/entete.php` | En-tête et menu communs du demandeur |
| `inclus/pied.php` | Fin commune des pages |
| `inclus/.htaccess` | Interdit l'accès au dossier depuis le navigateur |
| `css/style.css` | Apparence des pages |
| `js/accueil.js` | Écran d'accueil avec diaporama |
| `images/salles/` | Photos des salles |
| `reservation.php` | Formulaire de demande de réservation |
| `mes_demandes.php` | Liste des demandes et de leurs statuts |
| `demande.php` | Détail, modification et annulation d'une demande |
| `traiter.php` | Détail d'une demande pour le gestionnaire |
| `indisponibilites.php` | Déclaration et liste des indisponibilités |
| `planning.php` | Planning journalier des salles |
| `batiments.php` | Gestion des bâtiments |
| `equipements.php` | Gestion des équipements |
| `gestion_salles.php` | Administration des salles |
| `reservations.php` | Consultation de toutes les réservations |
| `notifications.php` | Liste des notifications |
| `inscription.php` | Formulaire de création de compte |
| `mot_de_passe_oublie.php` | Demande de lien |
| `reinitialiser.php` | Saisie du nouveau mot de passe |

### stockage/ (reinitialisation du mot de passe)
| `emails.log` | E-mails simulés, protégés et ignorés par Git |



## Nommage
- SQL : `date_inscription`
- PHP et JavaScript : `annulerDemande()`
- Classes : `DemandeReservation`
- Fichiers PHP : `liste_salles.php`
- CSS : `bouton-refus`