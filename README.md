# ENSAH — Application de Gestion des Absences

Projet Mini — Première Année Génie Informatique  
École Nationale des Sciences Appliquées Al Hoceima

---

## 🚀 Installation

### Prérequis
- PHP 7.4+ (ou PHP 8.x)
- MySQL 5.7+ (ou MariaDB 10.3+)
- Serveur Apache/Nginx (XAMPP, WAMP, Laragon, etc.)

### Étapes

1. **Copier le dossier** dans votre répertoire web :
   ```
   htdocs/final/   (XAMPP)
   www/final/      (WAMP)
   ```

2. **Créer la base de données** :
   ```sql
   CREATE DATABASE absence CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. **Importer le schéma** :
   ```
   mysql -u root -p absence < database/schema.sql
   ```

4. **Configurer** `config.php` si besoin (host, user, password, BASE_URL).

5. **Créer les dossiers d'upload** avec les bonnes permissions :
   ```
   assets/photos/
   assets/justifications/
   uploads/
   ```

6. **Accéder** à : `http://localhost/final/`

---

## 👤 Comptes de démonstration

| Login | Mot de passe | Rôle |
|-------|-------------|------|
| `admin` | `password` | Administrateur |
| `alami` | `password` | Enseignant |
| `nadir` | `password` | Étudiant |

---

## 📋 Fonctionnalités

### Administrateur
- Tableau de bord avec statistiques
- Gestion des étudiants (CRUD, corbeille, restauration, export CSV)
- Gestion de la structure pédagogique (filières, niveaux, classes, modules, éléments)
- Gestion des comptes utilisateurs (activation, verrouillage, réinitialisation MDP)
- Gestion des absences (visualisation, modification, annulation)
- Saisie manuelle des absences (mode administrateur)
- Validation des justifications
- Traitement des réclamations
- Historique des connexions et actions

### Enseignant
- Saisie des absences par classe (interface responsive, sélection par clic)
- Annulation d'absence (dans le délai configuré)
- Consultation des fiches d'absence des étudiants
- Traitement des demandes de permission
- Traitement des réclamations

### Étudiant
- Consulter ses absences (année en cours et historique)
- Envoyer une justification (fichier PDF/image)
- Soumettre une réclamation
- Envoyer une demande de permission à l'enseignant
- Modifier son profil (email, téléphone, photo)

---

## 🔧 Corrections apportées

- `db.php` : typo `PDOExceptaion` → `PDOException`
- `auth.php` : colonnes de `action_logs` corrigées (schema-compatible)
- `index.php` : valeurs ENUM absences corrigées (`non_justifiee`, `justifiee`, `annulee`)
- `reclamations.php` : ENUM `'traitee'/'refusee'` + champ `reponse`
- 6 fichiers étudiants : colonne inexistante `lu_etudiant` supprimée
- Format année académique unifié (`2025-2026` avec tiret)
- `justifications.php` : colonnes INSERT/UPDATE corrigées
- `reclamations.php` etudiant : paramètres INSERT corrigés
- `structure_style.php` : fichier helper créé (manquant)
- `saisie_manuelle.php` : page de saisie absences recréée
- `saisie_preview.php` : converti vers layout.php
- `admin/absences/index.php` : converti vers layout.php
- Bootstrap CSS conflict supprimé dans comptes/logs
