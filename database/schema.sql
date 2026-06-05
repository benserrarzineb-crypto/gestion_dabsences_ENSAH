-- ENSAH — Gestion des Absences — Schéma final
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS filieres (
    id                      INT AUTO_INCREMENT PRIMARY KEY,
    alias                   VARCHAR(20)  NOT NULL,
    intitule                VARCHAR(200) NOT NULL,
    annee_accreditation     YEAR,
    annee_fin_accreditation YEAR,
    coordonnateur_id        INT NULL,
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS niveaux (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    libelle    VARCHAR(100) NOT NULL,
    filiere_id INT NOT NULL,
    FOREIGN KEY (filiere_id) REFERENCES filieres(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS classes (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    intitule  VARCHAR(100) NOT NULL,
    niveau_id INT NOT NULL,
    FOREIGN KEY (niveau_id) REFERENCES niveaux(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS modules (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    titre     VARCHAR(200) NOT NULL,
    code      VARCHAR(50),
    niveau_id INT NOT NULL,
    FOREIGN KEY (niveau_id) REFERENCES niveaux(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS elements (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    titre     VARCHAR(200) NOT NULL,
    code      VARCHAR(50),
    module_id INT NOT NULL,
    FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS enseignants (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nom_fr     VARCHAR(100) NOT NULL,
    prenom_fr  VARCHAR(100) NOT NULL,
    nom_ar     VARCHAR(100),
    prenom_ar  VARCHAR(100),
    cin        VARCHAR(20) UNIQUE NOT NULL,
    email      VARCHAR(100) UNIQUE NOT NULL,
    telephone  VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS etudiants (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    nom_fr         VARCHAR(100) NOT NULL,
    prenom_fr      VARCHAR(100) NOT NULL,
    nom_ar         VARCHAR(100),
    prenom_ar      VARCHAR(100),
    massar         VARCHAR(20) UNIQUE NOT NULL,
    cin            VARCHAR(20) UNIQUE NOT NULL,
    email          VARCHAR(100) UNIQUE NOT NULL,
    telephone      VARCHAR(20),
    date_naissance DATE,
    photo          VARCHAR(255),
    deleted_at     TIMESTAMP NULL DEFAULT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS inscriptions (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id      INT NOT NULL,
    classe_id        INT NOT NULL,
    annee_academique VARCHAR(20) NOT NULL,
    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE,
    FOREIGN KEY (classe_id)   REFERENCES classes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS utilisateurs (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    login         VARCHAR(100) NOT NULL UNIQUE,
    email         VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe  VARCHAR(255) NOT NULL,
    role          ENUM('admin','enseignant','etudiant') DEFAULT 'etudiant',
    enabled       TINYINT(1) DEFAULT 1,
    locked        TINYINT(1) DEFAULT 0,
    tentatives    INT DEFAULT 0,
    etudiant_id   INT NULL,
    enseignant_id INT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO utilisateurs (login, email, mot_de_passe, role, enabled, locked)
VALUES ('admin', 'admin@ensah.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uZutcOFim', 'admin', 1, 0);

CREATE TABLE IF NOT EXISTS absences (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id      INT NOT NULL,
    enseignant_id    INT NOT NULL,
    element_id       INT NOT NULL,
    date_absence     DATETIME NOT NULL,
    type_seance      ENUM('Cours','TD','TP','Visite') NOT NULL,
    etat             ENUM('justifiee','non_justifiee','annulee') DEFAULT 'non_justifiee',
    annee_academique VARCHAR(20) NOT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id)   REFERENCES etudiants(id),
    FOREIGN KEY (enseignant_id) REFERENCES enseignants(id),
    FOREIGN KEY (element_id)    REFERENCES elements(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS justifications (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    absence_id        INT NOT NULL,
    fichier           VARCHAR(255) NOT NULL,
    etat              ENUM('en_attente','acceptee','refusee') DEFAULT 'en_attente',
    commentaire_admin TEXT,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (absence_id) REFERENCES absences(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reclamations (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id INT NOT NULL,
    absence_id  INT NOT NULL,
    message     TEXT NOT NULL,
    reponse     TEXT,
    etat        ENUM('en_attente','traitee','refusee') DEFAULT 'en_attente',
    traite_par  INT NULL,
    traite_at   TIMESTAMP NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id),
    FOREIGN KEY (absence_id)  REFERENCES absences(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS demandes_permission (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    etudiant_id   INT NOT NULL,
    enseignant_id INT NOT NULL,
    element_id    INT NOT NULL,
    message       TEXT NOT NULL,
    etat          ENUM('en_attente','accordee','refusee') DEFAULT 'en_attente',
    reponse       TEXT,
    traite_at     TIMESTAMP NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etudiant_id)   REFERENCES etudiants(id),
    FOREIGN KEY (enseignant_id) REFERENCES enseignants(id),
    FOREIGN KEY (element_id)    REFERENCES elements(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications_app (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    message    TEXT NOT NULL,
    lu         TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS connexion_logs (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    ip_address   VARCHAR(45) NOT NULL,
    connected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS action_logs (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    page_visited VARCHAR(255) NOT NULL,
    method       VARCHAR(10) DEFAULT 'GET',
    visited_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS config_app (
    cle    VARCHAR(100) PRIMARY KEY,
    valeur VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO config_app VALUES ('seuil_annulation_heures', '24');
INSERT IGNORE INTO config_app VALUES ('seuil_avertissement_absences', '3');

SET FOREIGN_KEY_CHECKS = 1;


INSERT IGNORE INTO filieres (id, alias, intitule, annee_accreditation, annee_fin_accreditation)
VALUES (1, 'GI', 'Génie Informatique', 2021, 2026);


INSERT IGNORE INTO niveaux (id, libelle, filiere_id)
VALUES (1, 'GI1 - Première Année', 1);


INSERT IGNORE INTO classes (id, intitule, niveau_id)
VALUES (1, 'GI1-A', 1);


INSERT IGNORE INTO modules (id, titre, code, niveau_id)
VALUES (1, 'Programmation Web', 'GI1-PW', 1);


INSERT IGNORE INTO elements (id, titre, code, module_id)
VALUES (1, 'HTML/CSS/JavaScript', 'PW-01', 1),
       (2, 'PHP & MySQL', 'PW-02', 1);


INSERT IGNORE INTO enseignants (id, nom_fr, prenom_fr, cin, email, telephone)
VALUES (1, 'Alami', 'Mohammed', 'A123456', 'alami@ensah.ma', '0600000001');


INSERT IGNORE INTO etudiants (id, nom_fr, prenom_fr, nom_ar, prenom_ar, massar, cin, email, telephone, date_naissance)
VALUES (1, 'Nadir', 'Mohamed Anouar', 'نادر', 'محمد أنور', 'M200012345', 'N123456', 'nadir@etu.ensah.ma', '0600000002', '2003-05-15');


INSERT IGNORE INTO inscriptions (etudiant_id, classe_id, annee_academique)
VALUES (1, 1, '2025-2026');


INSERT IGNORE INTO utilisateurs (login, email, mot_de_passe, role, enabled, enseignant_id)
VALUES ('alami', 'alami@ensah.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uZutcOFim', 'enseignant', 1, 1);


INSERT IGNORE INTO utilisateurs (login, email, mot_de_passe, role, enabled, etudiant_id)
VALUES ('nadir', 'nadir@etu.ensah.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uZutcOFim', 'etudiant', 1, 1);
