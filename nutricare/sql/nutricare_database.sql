-- ============================================================
-- NutriCare+ — Schéma complet aligné sur les modèles PHP
-- Sources médicales : HAS 2024 / ADA 2024 / CNGOF 2024
-- ============================================================

DROP DATABASE IF EXISTS nutricare;
CREATE DATABASE IF NOT EXISTS nutricare
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE nutricare;

-- ============================================================
-- UTILISATEUR
-- Refs : user.php, user_models.php, glycemia_models.php
-- ============================================================
CREATE TABLE UTILISATEUR (
    id_utilisateur    INT PRIMARY KEY AUTO_INCREMENT,
    email             VARCHAR(255)  NOT NULL UNIQUE,
    mot_de_passe_hash VARCHAR(255)  NOT NULL,
    prenom            VARCHAR(100)  NOT NULL,
    nom               VARCHAR(100)  NOT NULL DEFAULT '',
    age               INT,
    sexe              ENUM('homme','femme','autre'),
    unite_glycemie    ENUM('mg/dL','mmol/L') DEFAULT 'mg/dL',
    date_creation     DATE NOT NULL DEFAULT (CURRENT_DATE)
);

-- ============================================================
-- PROFIL_MEDICAL
-- Refs : user.php (creerCompte), glycemia_models.php (getTypeDiabete)
-- ============================================================
CREATE TABLE PROFIL_MEDICAL (
    id_profil              INT PRIMARY KEY AUTO_INCREMENT,
    id_utilisateur         INT NOT NULL UNIQUE,
    poids_kg               FLOAT,
    taille_cm              FLOAT,
    type_diabete           ENUM('type1','type2','gestationnel','autre'),
    date_diagnostic        DATE,
    hba1c_cible            FLOAT,
    glycemie_min_jeun      FLOAT,
    glycemie_max_jeun      FLOAT,
    glycemie_min_postrepas FLOAT,
    glycemie_max_postrepas FLOAT,
    calories_max           INT,
    sucre_max_g            INT,
    date_mise_a_jour       DATE,
    FOREIGN KEY (id_utilisateur)
        REFERENCES UTILISATEUR(id_utilisateur) ON DELETE CASCADE
);

-- ============================================================
-- mesures_glycemie
-- Refs : glycemia_models.php (getMesuresDuJour, ajouterMesure, etc.)
-- ============================================================
CREATE TABLE mesures_glycemie (
    id              INT PRIMARY KEY AUTO_INCREMENT,
    utilisateur_id  INT NOT NULL,
    heure_mesure    DATETIME NOT NULL,
    valeur          FLOAT NOT NULL,
    unite           ENUM('mg/dL','mmol/L') NOT NULL DEFAULT 'mg/dL',
    contexte        VARCHAR(100),
    contexte_code   VARCHAR(30),
    notes           TEXT,
    statut_code     VARCHAR(20),
    statut_label    VARCHAR(50),
    couleur         VARCHAR(10),
    alerte_urgente  TINYINT(1) NOT NULL DEFAULT 0,
    message_conseil TEXT,
    FOREIGN KEY (utilisateur_id) REFERENCES UTILISATEUR(id_utilisateur)
        ON DELETE CASCADE
);

-- ============================================================
-- ref_seuils_glycemie
-- Refs : glycemia_models.php (calculerStatut)
-- ============================================================
CREATE TABLE ref_seuils_glycemie (
    id              INT PRIMARY KEY AUTO_INCREMENT,
    type_diabete    VARCHAR(30) NOT NULL,
    contexte_code   VARCHAR(30) NOT NULL,
    seuil_bas       FLOAT NOT NULL,
    seuil_haut      FLOAT NOT NULL,
    seuil_urgence   FLOAT NOT NULL DEFAULT 250,
    UNIQUE KEY uq_type_ctx (type_diabete, contexte_code)
);

INSERT INTO ref_seuils_glycemie (type_diabete, contexte_code, seuil_bas, seuil_haut, seuil_urgence) VALUES
('type1',        'JEJUN',     70, 130, 250),
('type1',        'POST_REPAS',70, 180, 250),
('type2',        'JEJUN',     80, 130, 270),
('type2',        'POST_REPAS',80, 180, 270),
('gestationnel', 'JEJUN',     65, 95,  200),
('gestationnel', 'POST_REPAS',65, 120, 200),
('autre',        'JEJUN',     70, 130, 250),
('autre',        'POST_REPAS',70, 180, 250);

-- ============================================================
-- medicaments
-- Refs : medicament_controller.php, medicament_models.php
-- ============================================================
CREATE TABLE medicaments (
    id             INT PRIMARY KEY AUTO_INCREMENT,
    utilisateur_id INT NOT NULL,
    nom            VARCHAR(150) NOT NULL,
    dosage         VARCHAR(100),
    frequence      VARCHAR(100),
    heure_prevue   TIME NOT NULL,
    moment         ENUM('matin','midi','soir','coucher','autre') DEFAULT 'matin',
    actif          TINYINT(1) NOT NULL DEFAULT 1,
    date_ajout     DATE NOT NULL DEFAULT (CURRENT_DATE),
    FOREIGN KEY (utilisateur_id) REFERENCES UTILISATEUR(id_utilisateur) ON DELETE CASCADE
);

-- ============================================================
-- doses_quotidiennes
-- Refs : medicament_controller.php (getDosesAujourdhui)
-- ============================================================
CREATE TABLE doses_quotidiennes (
    id             INT PRIMARY KEY AUTO_INCREMENT,
    medicament_id  INT NOT NULL,
    utilisateur_id INT NOT NULL,
    date_dose      DATE NOT NULL,
    heure_prevue   TIME NOT NULL,
    heure_prise    TIME,
    statut         ENUM('en_attente','pris','reporte','manque') NOT NULL DEFAULT 'en_attente',
    FOREIGN KEY (medicament_id)  REFERENCES medicaments(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES UTILISATEUR(id_utilisateur) ON DELETE CASCADE
);

-- ============================================================
-- rappels
-- Refs : glycemia_models.php (Rappel class)
-- ============================================================
CREATE TABLE rappels (
    id             INT PRIMARY KEY AUTO_INCREMENT,
    utilisateur_id INT NOT NULL,
    date_rappel    DATE NOT NULL,
    heure          TIME NOT NULL,
    contexte       VARCHAR(50),
    contexte_code  VARCHAR(30),
    statut         ENUM('en_attente','fait','manque') NOT NULL DEFAULT 'en_attente',
    mesure_id      INT,
    FOREIGN KEY (utilisateur_id) REFERENCES UTILISATEUR(id_utilisateur) ON DELETE CASCADE
);

-- ============================================================
-- REPAS (module nutrition — à compléter)
-- ============================================================
CREATE TABLE REPAS (
    id_repas         INT PRIMARY KEY AUTO_INCREMENT,
    id_utilisateur   INT NOT NULL,
    date_repas       DATE NOT NULL,
    heure_repas      TIME NOT NULL,
    type_repas       ENUM('petit_dejeuner','dejeuner','diner','collation'),
    total_calories   FLOAT DEFAULT 0,
    total_glucides_g FLOAT DEFAULT 0,
    total_sucre_g    FLOAT DEFAULT 0,
    score_feu        ENUM('vert','orange','rouge'),
    note             TEXT,
    FOREIGN KEY (id_utilisateur)
        REFERENCES UTILISATEUR(id_utilisateur) ON DELETE CASCADE
);

