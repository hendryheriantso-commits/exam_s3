CREATE DATABASE MOTO;
USE MOTO;

CREATE TABLE motos (
    id INT AUTO_INCREMENT PRIMARY KEY, -- ou SERIAL PRIMARY KEY sous PostgreSQL
    immatriculation VARCHAR(30) NOT NULL UNIQUE,
    modele VARCHAR(100),
    versement_minimum DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    actif BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE livreurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    telephone VARCHAR(30),
    actif BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE depots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    adresse VARCHAR(255)
);

CREATE TABLE zones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE distances (
    id INT AUTO_INCREMENT PRIMARY KEY,
    depot_id INT NOT NULL,
    zone_id INT NOT NULL,
    distance_km DECIMAL(8, 2) NOT NULL,
    CONSTRAINT uq_depot_zone UNIQUE (depot_id, zone_id),
    CONSTRAINT fk_dist_depot FOREIGN KEY (depot_id) REFERENCES depots(id),
    CONSTRAINT fk_dist_zone FOREIGN KEY (zone_id) REFERENCES zones(id)
);

CREATE TABLE tournees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date_debut DATETIME NOT NULL, -- ou TIMESTAMP sous PostgreSQL
    date_fin DATETIME NOT NULL,   -- ou TIMESTAMP sous PostgreSQL
    recette DECIMAL(12, 2) NOT NULL,
    carburant DECIMAL(12, 2) NOT NULL,
    moto_id INT NOT NULL,
    livreur_id INT NOT NULL,
    depot_id INT NOT NULL,
    zone_id INT NOT NULL,
    CONSTRAINT fk_tournee_moto FOREIGN KEY (moto_id) REFERENCES motos(id),
    CONSTRAINT fk_tournee_livreur FOREIGN KEY (livreur_id) REFERENCES livreurs(id),
    CONSTRAINT fk_tournee_depot FOREIGN KEY (depot_id) REFERENCES depots(id),
    CONSTRAINT fk_tournee_zone FOREIGN KEY (zone_id) REFERENCES zones(id),
    CONSTRAINT chk_dates_tournee CHECK (date_fin > date_debut),
    CONSTRAINT chk_montants_tournee CHECK (recette >= 0 AND carburant >= 0)
);

CREATE TABLE pannes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    moto_id INT NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    motif VARCHAR(255),
    CONSTRAINT fk_panne_moto FOREIGN KEY (moto_id) REFERENCES motos(id),
    CONSTRAINT chk_dates_panne CHECK (date_fin >= date_debut)
);

CREATE TABLE parametres_salaire (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date_application DATETIME NOT NULL, -- ou TIMESTAMP
    taux_superieur DECIMAL(5, 2) NOT NULL DEFAULT 25.00, -- 25 % si versement >= minimum
    taux_inferieur DECIMAL(5, 2) NOT NULL DEFAULT 8.00   -- 8 % si versement < minimum
);