CREATE DATABASE MOTO;
USE MOTO;

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS motos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    immatriculation TEXT NOT NULL UNIQUE,
    modele TEXT NOT NULL,
    versement_minimum REAL NOT NULL DEFAULT 0 CHECK (versement_minimum >= 0),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1))
);

CREATE TABLE IF NOT EXISTS livreurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    telephone TEXT,
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1))
);

CREATE TABLE IF NOT EXISTS depots (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    adresse TEXT
);

CREATE TABLE IF NOT EXISTS zones (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS distances (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    depot_id INTEGER NOT NULL,
    zone_id INTEGER NOT NULL,
    FOREIGN KEY (zone_id) REFERENCES zones(id)
    distance_km REAL NOT NULL CHECK (distance_km >= 0),
    UNIQUE (depot_id, zone_id),
    FOREIGN KEY (depot_id) REFERENCES depots(id),
);

CREATE TABLE IF NOT EXISTS tournees (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    date_debut TEXT NOT NULL, -- format YYYY-MM-DD HH:MM:SS
    date_fin TEXT NOT NULL,   -- format YYYY-MM-DD HH:MM:SS
    recette REAL NOT NULL CHECK (recette >= 0),
    carburant REAL NOT NULL CHECK (carburant >= 0),
    moto_id INTEGER NOT NULL,
    livreur_id INTEGER NOT NULL,
    depot_id INTEGER NOT NULL,
    zone_id INTEGER NOT NULL,
    FOREIGN KEY (moto_id) REFERENCES motos(id),
    FOREIGN KEY (livreur_id) REFERENCES livreurs(id),
    FOREIGN KEY (depot_id) REFERENCES depots(id),
    FOREIGN KEY (zone_id) REFERENCES zones(id),
    CHECK (date_fin > date_debut)
);

CREATE TABLE IF NOT EXISTS pannes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    moto_id INTEGER NOT NULL,
    date_debut TEXT NOT NULL, -- format YYYY-MM-DD
    date_fin TEXT NOT NULL,   -- format YYYY-MM-DD
    motif TEXT,
    FOREIGN KEY (moto_id) REFERENCES motos(id),
    CHECK (date_fin >= date_debut)
);

CREATE TABLE IF NOT EXISTS parametres_salaire (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    date_application TEXT NOT NULL, -- format YYYY-MM-DD HH:MM:SS
    taux_superieur REAL NOT NULL DEFAULT 25.0 CHECK (taux_superieur >= 0 AND taux_superieur <= 100),
    taux_inferieur REAL NOT NULL DEFAULT 8.0 CHECK (taux_inferieur >= 0 AND taux_inferieur <= 100)
);

PRAGMA foreign_keys = ON;

-- Paramètres de salaire initiaux (25 % si >= minimum, 8 % si < minimum)
INSERT INTO parametres_salaire (date_application, taux_superieur, taux_inferieur) VALUES
('2026-11-01 00:00:00', 25.0, 8.0);

-- 4 motos
INSERT INTO motos (immatriculation, modele, versement_minimum, actif) VALUES
('1234 TBA', 'Honda CB125F', 40000, 1),
('5678 TBB', 'Yamaha YBR125', 35000, 1),
('9012 TBC', 'Suzuki EN125', 35000, 1),
('3456 TBD', 'TVS Apache RTR 160', 45000, 1);

-- 4 livreurs
INSERT INTO livreurs (nom, prenom, telephone, actif) VALUES
('Rakoto', 'Hery', '034 11 223 34', 1),
('Randria', 'Mialy', '033 22 334 45', 1),
('Rabe', 'Tiana', '032 33 445 56', 1),
('Andria', 'Feno', '034 44 556 67', 1);

-- 2 dépôts
INSERT INTO depots (nom, adresse) VALUES
('Dépôt Analakely', 'Analakely, Antananarivo'),
('Dépôt Ivandry', 'Ivandry, Antananarivo');

-- 4 zones de livraison
INSERT INTO zones (nom) VALUES
('Analakely'),
('Ivandry'),
('Behoririka'),
('67 Ha');

-- Distances aller simple (km) par couple (dépôt, zone) -> multipliées par 2 pour aller + retour
INSERT INTO distances (depot_id, zone_id, distance_km) VALUES
(1, 1, 1.5),
(1, 2, 6.5),
(1, 3, 2.0),
(1, 4, 3.2),
(2, 1, 6.8),
(2, 2, 1.8),
(2, 3, 5.5),
(2, 4, 7.4);

-- Tournées sur 2 mois (novembre et décembre 2026), plusieurs tournées par jour
-- Cas particulier : livreur 1 (Rakoto) utilise moto 1 le 2026-11-10 et moto 2 le 2026-11-12
INSERT INTO tournees (date_debut, date_fin, recette, carburant, moto_id, livreur_id, depot_id, zone_id) VALUES
-- 2026-11-10
('2026-11-10 08:00:00', '2026-11-10 09:30:00', 25000, 5000, 1, 1, 1, 2),
('2026-11-10 10:00:00', '2026-11-10 11:30:00', 20000, 4000, 1, 1, 1, 4),
('2026-11-10 08:30:00', '2026-11-10 10:00:00', 18000, 4500, 2, 2, 2, 1),
('2026-11-10 13:00:00', '2026-11-10 14:30:00', 14000, 3500, 2, 2, 2, 3),

-- 2026-11-12 (Rakoto sur moto 2)
('2026-11-12 09:00:00', '2026-11-12 10:30:00', 22000, 4200, 2, 1, 1, 3),
('2026-11-12 11:00:00', '2026-11-12 12:30:00', 18000, 3800, 2, 1, 1, 4),
('2026-11-12 08:15:00', '2026-11-12 10:00:00', 30000, 5500, 3, 3, 2, 2),

-- 2026-11-20
('2026-11-20 08:00:00', '2026-11-20 09:45:00', 24000, 4500, 1, 1, 1, 2),
('2026-11-20 14:00:00', '2026-11-20 15:30:00', 27000, 5000, 4, 4, 2, 1),

-- 2026-12-02
('2026-12-02 08:30:00', '2026-12-02 10:00:00', 28000, 5200, 1, 1, 1, 2),
('2026-12-02 10:30:00', '2026-12-02 12:00:00', 19000, 3900, 1, 1, 1, 3),
('2026-12-02 09:00:00', '2026-12-02 11:00:00', 16000, 3500, 4, 4, 2, 4),

-- 2026-12-08
('2026-12-08 08:00:00', '2026-12-08 09:30:00', 32000, 5500, 2, 2, 2, 2),
('2026-12-08 13:00:00', '2026-12-08 14:30:00', 26000, 4800, 3, 3, 1, 2);

-- Pannes (dont une à cheval sur novembre et décembre 2026 : 2026-11-28 au 2026-12-04)
INSERT INTO pannes (moto_id, date_debut, date_fin, motif) VALUES
(3, '2026-11-28', '2026-12-04', 'Panne moteur (à cheval sur nov et déc)'),
(4, '2026-11-15', '2026-11-16', 'Crevaison et freins'),
(1, '2026-12-10', '2026-12-11', 'Révision chaîne');

-- ============================================================================
-- 1. Liste par jour des motos et du livreur correspondant
--    a. kilomètres effectués (aller + retour = 2 * distance_km)
--    b. montant recette
--    c. montant carburant
-- ============================================================================
SELECT
    DATE(t.date_debut) AS jour,
    m.immatriculation AS moto,
    (l.nom || ' ' || l.prenom) AS livreur,
    COALESCE(SUM(2 * d.distance_km), 0) AS kilometres_effectues,
    SUM(t.recette) AS montant_recette,
    SUM(t.carburant) AS montant_carburant
FROM tournees t
JOIN motos m ON m.id = t.moto_id
JOIN livreurs l ON l.id = t.livreur_id
LEFT JOIN distances d ON d.depot_id = t.depot_id AND d.zone_id = t.zone_id
GROUP BY DATE(t.date_debut), m.id, m.immatriculation, l.id, l.nom, l.prenom
ORDER BY jour ASC, m.immatriculation ASC;

-- ============================================================================
-- 2. Total du montant bénéfice par moto (bénéfice = recette - carburant)
-- ============================================================================
SELECT
    m.id AS moto_id,
    m.immatriculation,
    m.modele,
    COALESCE(SUM(t.recette), 0) AS total_recette,
    COALESCE(SUM(t.carburant), 0) AS total_carburant,
    COALESCE(SUM(t.recette - t.carburant), 0) AS benefice_total
FROM motos m
LEFT JOIN tournees t ON t.moto_id = m.id
GROUP BY m.id, m.immatriculation, m.modele
ORDER BY benefice_total DESC;

-- ============================================================================
-- 3. Total du montant bénéfice par jour
-- ============================================================================
SELECT
    DATE(t.date_debut) AS jour,
    SUM(t.recette) AS total_recette,
    SUM(t.carburant) AS total_carburant,
    SUM(t.recette - t.carburant) AS benefice_jour
FROM tournees t
GROUP BY DATE(t.date_debut)
ORDER BY jour ASC;

-- ============================================================================
-- 4. Tournées les plus rentables par jour
-- ============================================================================
SELECT
    t.id AS tournee_id,
    DATE(t.date_debut) AS jour,
    t.date_debut,
    t.date_fin,
    m.immatriculation AS moto,
    (l.nom || ' ' || l.prenom) AS livreur,
    dp.nom AS depot,
    z.nom AS zone,
    t.recette,
    t.carburant,
    (t.recette - t.carburant) AS benefice
FROM tournees t
JOIN motos m ON m.id = t.moto_id
JOIN livreurs l ON l.id = t.livreur_id
JOIN depots dp ON dp.id = t.depot_id
JOIN zones z ON z.id = t.zone_id
WHERE (t.recette - t.carburant) = (
    SELECT MAX(t2.recette - t2.carburant)
    FROM tournees t2
    WHERE DATE(t2.date_debut) = DATE(t.date_debut)
)
ORDER BY jour ASC, benefice DESC;

-- ============================================================================
-- 5.1 Motos disponibles à une date donnée (ex. : '2026-12-01')
-- ============================================================================
SELECT
    m.id,
    m.immatriculation,
    m.modele,
    m.versement_minimum
FROM motos m
WHERE m.actif = 1
  AND NOT EXISTS (
      SELECT 1
      FROM pannes p
      WHERE p.moto_id = m.id
        AND :date_cible BETWEEN p.date_debut AND p.date_fin
  )
ORDER BY m.immatriculation ASC;

-- ============================================================================
-- 5.2 Taux de pannes par mois et par moto (base : 25 jours de travail / mois)
-- ============================================================================
WITH mois_distincts AS (
    SELECT DISTINCT strftime('%Y', date_debut) AS annee, strftime('%m', date_debut) AS mois FROM pannes
    UNION
    SELECT DISTINCT strftime('%Y', date_fin) AS annee, strftime('%m', date_fin) AS mois FROM pannes
),
bornes_mois AS (
    SELECT
        annee,
        mois,
        (annee || '-' || mois || '-01') AS debut_mois,
        DATE(annee || '-' || mois || '-01', '+1 month', '-1 day') AS fin_mois
    FROM mois_distincts
),
calcul_jours AS (
    SELECT
        b.annee,
        b.mois,
        m.id AS moto_id,
        m.immatriculation,
        COALESCE(SUM(
            CASE
                WHEN p.id IS NULL THEN 0
                WHEN julianday(MIN(p.date_fin, b.fin_mois)) >= julianday(MAX(p.date_debut, b.debut_mois))
                    THEN CAST(julianday(MIN(p.date_fin, b.fin_mois)) - julianday(MAX(p.date_debut, b.debut_mois)) + 1 AS INTEGER)
                ELSE 0
            END
        ), 0) AS jours_panne
    FROM motos m
    CROSS JOIN bornes_mois b
    LEFT JOIN pannes p
        ON p.moto_id = m.id
       AND p.date_debut <= b.fin_mois
       AND p.date_fin >= b.debut_mois
    GROUP BY b.annee, b.mois, m.id, m.immatriculation, b.debut_mois, b.fin_mois
)
SELECT
    annee,
    mois,
    moto_id,
    immatriculation,
    jours_panne,
    ROUND((jours_panne / 25.0) * 100.0, 2) AS taux_panne_pct
FROM calcul_jours
ORDER BY annee ASC, mois ASC, immatriculation ASC;

-- ============================================================================
-- 6.1 Salaire journalier de chaque livreur (avec historique des pourcentages)
-- ============================================================================
SELECT
    DATE(t.date_debut) AS jour,
    l.id AS livreur_id,
    (l.nom || ' ' || l.prenom) AS livreur,
    m.id AS moto_id,
    m.immatriculation AS moto,
    m.versement_minimum,
    SUM(t.recette) AS versement_jour,
    ps.taux_superieur,
    ps.taux_inferieur,
    CASE
        WHEN SUM(t.recette) >= m.versement_minimum THEN ps.taux_superieur
        ELSE ps.taux_inferieur
    END AS taux_applique_pct,
    ROUND(
        SUM(t.recette) * (
            CASE
                WHEN SUM(t.recette) >= m.versement_minimum THEN ps.taux_superieur
                ELSE ps.taux_inferieur
            END / 100.0
        ),
        2
    ) AS salaire_jour
FROM tournees t
JOIN livreurs l ON l.id = t.livreur_id
JOIN motos m ON m.id = t.moto_id
JOIN parametres_salaire ps ON ps.id = (
    SELECT ps2.id
    FROM parametres_salaire ps2
    WHERE ps2.date_application <= (DATE(t.date_debut) || ' 23:59:59')
    ORDER BY ps2.date_application DESC, ps2.id DESC
    LIMIT 1
)
GROUP BY
    DATE(t.date_debut),
    l.id, l.nom, l.prenom,
    m.id, m.immatriculation, m.versement_minimum,
    ps.taux_superieur, ps.taux_inferieur
ORDER BY jour ASC, livreur ASC;