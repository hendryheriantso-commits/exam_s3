<?php

namespace App\Models;

use PDO;

class CooperativeModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getMotos(): array
    {
        return $this->db->query("SELECT * FROM motos ORDER BY immatriculation")->fetchAll();
    }

    public function getLivreurs(): array
    {
        return $this->db->query("SELECT * FROM livreurs ORDER BY nom, prenom")->fetchAll();
    }

    public function getDepots(): array
    {
        return $this->db->query("SELECT * FROM depots ORDER BY nom")->fetchAll();
    }

    public function getZones(): array
    {
        return $this->db->query("SELECT * FROM zones ORDER BY nom")->fetchAll();
    }

    public function ajouterTournee(array $data): array
    {
        $debutStr = str_replace('T', ' ', (string) ($data['date_debut'] ?? ''));
        $finStr = str_replace('T', ' ', (string) ($data['date_fin'] ?? ''));
        if (strlen($debutStr) === 16) {
            $debutStr .= ':00';
        }
        if (strlen($finStr) === 16) {
            $finStr .= ':00';
        }

        $debutTs = strtotime($debutStr);
        $finTs = strtotime($finStr);
        if (!$debutTs || !$finTs || $finTs <= $debutTs) {
            return ['ok' => false, 'message' => 'La date/heure de fin doit être postérieure au début.'];
        }

        $stmtConflit = $this->db->prepare("
            SELECT COUNT(*) AS nb
            FROM tournees
            WHERE livreur_id = :livreur_id
              AND moto_id <> :moto_id
              AND date_debut < :date_fin
              AND date_fin > :date_debut
        ");
        $stmtConflit->execute([
            ':livreur_id' => (int) $data['livreur_id'],
            ':moto_id' => (int) $data['moto_id'],
            ':date_debut' => $debutStr,
            ':date_fin' => $finStr,
        ]);
        if ((int) $stmtConflit->fetch()['nb'] > 0) {
            return ['ok' => false, 'message' => 'Un livreur ne peut pas changer de moto en cours de tournée.'];
        }

        $stmt = $this->db->prepare("
            INSERT INTO tournees (date_debut, date_fin, recette, carburant, moto_id, livreur_id, depot_id, zone_id)
            VALUES (:date_debut, :date_fin, :recette, :carburant, :moto_id, :livreur_id, :depot_id, :zone_id)
        ");
        $stmt->execute([
            ':date_debut' => $debutStr,
            ':date_fin' => $finStr,
            ':recette' => (float) $data['recette'],
            ':carburant' => (float) $data['carburant'],
            ':moto_id' => (int) $data['moto_id'],
            ':livreur_id' => (int) $data['livreur_id'],
            ':depot_id' => (int) $data['depot_id'],
            ':zone_id' => (int) $data['zone_id'],
        ]);

        return ['ok' => true, 'message' => 'Tournée enregistrée.'];
    }

    public function getListeJournaliere(): array
    {
        $sql = "
            SELECT
                DATE(t.date_debut) AS jour,
                m.immatriculation AS moto,
                CONCAT(l.nom, ' ', l.prenom) AS livreur,
                COALESCE(SUM(2 * d.distance_km), 0) AS kilometres_effectues,
                SUM(t.recette) AS montant_recette,
                SUM(t.carburant) AS montant_carburant
            FROM tournees t
            JOIN motos m ON m.id = t.moto_id
            JOIN livreurs l ON l.id = t.livreur_id
            LEFT JOIN distances d ON d.depot_id = t.depot_id AND d.zone_id = t.zone_id
            GROUP BY DATE(t.date_debut), m.id, m.immatriculation, l.id, l.nom, l.prenom
            ORDER BY jour DESC, m.immatriculation ASC
        ";
        return $this->db->query($sql)->fetchAll();
    }

    public function getBeneficeParMoto(): array
    {
        $sql = "
            SELECT
                m.immatriculation,
                m.modele,
                COALESCE(SUM(t.recette), 0) AS total_recette,
                COALESCE(SUM(t.carburant), 0) AS total_carburant,
                COALESCE(SUM(t.recette - t.carburant), 0) AS benefice_total
            FROM motos m
            LEFT JOIN tournees t ON t.moto_id = m.id
            GROUP BY m.id, m.immatriculation, m.modele
            ORDER BY benefice_total DESC
        ";
        return $this->db->query($sql)->fetchAll();
    }

    public function getBeneficeParJour(): array
    {
        $sql = "
            SELECT
                DATE(t.date_debut) AS jour,
                SUM(t.recette) AS total_recette,
                SUM(t.carburant) AS total_carburant,
                SUM(t.recette - t.carburant) AS benefice_jour
            FROM tournees t
            GROUP BY DATE(t.date_debut)
            ORDER BY jour DESC
        ";
        return $this->db->query($sql)->fetchAll();
    }

    public function getTourneesPlusRentablesParJour(): array
    {
        $sql = "
            SELECT
                t.id,
                DATE(t.date_debut) AS jour,
                m.immatriculation AS moto,
                CONCAT(l.nom, ' ', l.prenom) AS livreur,
                z.nom AS zone,
                t.recette,
                t.carburant,
                (t.recette - t.carburant) AS benefice
            FROM tournees t
            JOIN motos m ON m.id = t.moto_id
            JOIN livreurs l ON l.id = t.livreur_id
            JOIN zones z ON z.id = t.zone_id
            WHERE (t.recette - t.carburant) = (
                SELECT MAX(t2.recette - t2.carburant)
                FROM tournees t2
                WHERE DATE(t2.date_debut) = DATE(t.date_debut)
            )
            ORDER BY jour DESC
        ";
        return $this->db->query($sql)->fetchAll();
    }

    public function ajouterPanne(int $motoId, string $dateDebut, string $dateFin, string $motif): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO pannes (moto_id, date_debut, date_fin, motif)
            VALUES (:moto_id, :date_debut, :date_fin, :motif)
        ");
        $stmt->execute([
            ':moto_id' => $motoId,
            ':date_debut' => $dateDebut,
            ':date_fin' => $dateFin,
            ':motif' => $motif,
        ]);
    }

    public function getMotosDisponibles(string $date): array
    {
        $stmt = $this->db->prepare("
            SELECT *
            FROM motos m
            WHERE m.actif = 1
              AND NOT EXISTS (
                  SELECT 1 FROM pannes p
                  WHERE p.moto_id = m.id
                    AND :date_cible BETWEEN p.date_debut AND p.date_fin
              )
            ORDER BY m.immatriculation
        ");
        $stmt->execute([':date_cible' => $date]);
        return $stmt->fetchAll();
    }

    public function getTauxPannesParMois(): array
    {
        // Nécessite MySQL 8+ (WITH) et des colonnes DATE pour pannes.date_debut / date_fin
        $sql = "
            WITH mois_distincts AS (
                SELECT DISTINCT YEAR(date_debut) AS annee, MONTH(date_debut) AS mois FROM pannes
                UNION
                SELECT DISTINCT YEAR(date_fin) AS annee, MONTH(date_fin) AS mois FROM pannes
            ),
            bornes_mois AS (
                SELECT
                    annee,
                    mois,
                    DATE(CONCAT(annee, '-', LPAD(mois, 2, '0'), '-01')) AS debut_mois,
                    LAST_DAY(DATE(CONCAT(annee, '-', LPAD(mois, 2, '0'), '-01'))) AS fin_mois
                FROM mois_distincts
            )
            SELECT
                b.annee,
                b.mois,
                m.immatriculation,
                COALESCE(SUM(
                    CASE
                        WHEN p.id IS NULL THEN 0
                        WHEN LEAST(p.date_fin, b.fin_mois) >= GREATEST(p.date_debut, b.debut_mois)
                            THEN DATEDIFF(LEAST(p.date_fin, b.fin_mois), GREATEST(p.date_debut, b.debut_mois)) + 1
                        ELSE 0
                    END
                ), 0) AS jours_panne,
                ROUND((COALESCE(SUM(
                    CASE
                        WHEN p.id IS NULL THEN 0
                        WHEN LEAST(p.date_fin, b.fin_mois) >= GREATEST(p.date_debut, b.debut_mois)
                            THEN DATEDIFF(LEAST(p.date_fin, b.fin_mois), GREATEST(p.date_debut, b.debut_mois)) + 1
                        ELSE 0
                    END
                ), 0) / 25.0) * 100.0, 2) AS taux_panne_pct
            FROM motos m
            CROSS JOIN bornes_mois b
            LEFT JOIN pannes p ON p.moto_id = m.id AND p.date_debut <= b.fin_mois AND p.date_fin >= b.debut_mois
            GROUP BY b.annee, b.mois, m.id, m.immatriculation, b.debut_mois, b.fin_mois
            ORDER BY b.annee, b.mois, m.immatriculation
        ";
        return $this->db->query($sql)->fetchAll();
    }

    public function getSalairesJournaliers(): array
    {
        $sql = "
            SELECT
                DATE(t.date_debut) AS jour,
                CONCAT(l.nom, ' ', l.prenom) AS livreur,
                m.immatriculation AS moto,
                m.versement_minimum,
                SUM(t.recette) AS versement_jour,
                CASE WHEN SUM(t.recette) >= m.versement_minimum THEN ps.taux_superieur ELSE ps.taux_inferieur END AS taux_pct,
                ROUND(SUM(t.recette) * (
                    CASE WHEN SUM(t.recette) >= m.versement_minimum THEN ps.taux_superieur ELSE ps.taux_inferieur END / 100.0
                ), 2) AS salaire_jour
            FROM tournees t
            JOIN livreurs l ON l.id = t.livreur_id
            JOIN motos m ON m.id = t.moto_id
            JOIN parametres_salaire ps ON ps.id = (
                SELECT ps2.id FROM parametres_salaire ps2
                WHERE ps2.date_application <= CONCAT(DATE(t.date_debut), ' 23:59:59')
                ORDER BY ps2.date_application DESC, ps2.id DESC
                LIMIT 1
            )
            GROUP BY DATE(t.date_debut), l.id, l.nom, l.prenom, m.id, m.immatriculation, m.versement_minimum, ps.taux_superieur, ps.taux_inferieur
            ORDER BY jour DESC, livreur ASC
        ";
        return $this->db->query($sql)->fetchAll();
    }

    public function getHistoriqueParametres(): array
    {
        return $this->db->query("SELECT * FROM parametres_salaire ORDER BY date_application DESC, id DESC")->fetchAll();
    }

    public function ajouterParametreSalaire(string $dateApplication, float $tauxSup, float $tauxInf): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO parametres_salaire (date_application, taux_superieur, taux_inferieur)
            VALUES (:date_application, :taux_sup, :taux_inf)
        ");
        $stmt->execute([
            ':date_application' => $dateApplication,
            ':taux_sup' => $tauxSup,
            ':taux_inf' => $tauxInf,
        ]);
    }
}