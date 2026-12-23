<?php
// [C] Contrôleur — Tableau de bord : agrège données glycémie, repas, médicaments

class DashboardController
{
    private PDO $pdo;
    private int $userId;

    public function __construct(PDO $pdo, int $userId)
    {
        $this->pdo    = $pdo;
        $this->userId = $userId;
    }

    public function collectData(): array
    {
        $today = date('Y-m-d');

        return [
            'prenom'          => $_SESSION['utilisateur']['prenom'] ?? '',
            'utilisateur'     => $_SESSION['utilisateur'] ?? [],
            'alertMedicament' => false,
            'alerteActive'    => '',

            // Glycémie
            'derniereMesure'  => $this->getDerniereMesure(),
            'bilan7jours'     => $this->getBilan7Jours(),
            'cibleMin'        => $this->getCible('glycemie_min_jeun', 70),
            'cibleMax'        => $this->getCible('glycemie_max_jeun', 130),
            'hba1cCible'      => $this->getCible('hba1c_cible', null),

            // Repas / nutrition
            'repasDuJour'     => $this->getRepasDuJour($today),
            'nbRepasDuJour'   => $this->countRepas($today),
            'caloriesDuJour'  => $this->getCaloriesDuJour($today),

            // Médicaments
            'medicamentsDuJour' => $this->getMedicamentsDuJour($today),
            'medsPrises'        => $this->countDoses($today, 'pris'),
            'medsPrevues'       => $this->countDosesTotales($today),

            // Rappels glycémie
            'rappels'           => [],
            'prochainRappel'    => null,
        ];
    }

    // ── Dernière mesure glycémique ─────────────────────────────
    private function getDerniereMesure(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT valeur, statut_code, statut_label, couleur,
                    DATE_FORMAT(heure_mesure,'%H:%i') AS heure,
                    DATE(heure_mesure) AS date
             FROM mesures_glycemie
             WHERE utilisateur_id = :uid
             ORDER BY heure_mesure DESC
             LIMIT 1"
        );
        $stmt->execute([':uid' => $this->userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['valeur' => '--'];
    }

    // ── Bilan 7 jours (pour mini graphique) ────────────────────
    private function getBilan7Jours(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE(heure_mesure)     AS date,
                    ROUND(AVG(valeur))     AS valeur,
                    statut_code            AS statut
             FROM mesures_glycemie
             WHERE utilisateur_id = :uid
               AND heure_mesure >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(heure_mesure), statut_code
             ORDER BY DATE(heure_mesure) ASC"
        );
        $stmt->execute([':uid' => $this->userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Cible depuis PROFIL_MEDICAL ────────────────────────────
    private function getCible(string $colonne, mixed $defaut)
    {
        $stmt = $this->pdo->prepare(
            "SELECT $colonne FROM PROFIL_MEDICAL WHERE id_utilisateur = :uid LIMIT 1"
        );
        $stmt->execute([':uid' => $this->userId]);
        $val = $stmt->fetchColumn();
        return $val !== false ? $val : $defaut;
    }

    // ── Repas du jour ──────────────────────────────────────────
    private function getRepasDuJour(string $date): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.id_repas,
                    r.type_repas            AS type,
                    DATE_FORMAT(r.heure_repas,'%H:%i') AS heure,
                    r.total_calories        AS calories,
                    r.total_glucides_g, r.score_feu,
                    a.nom                   AS nom
             FROM REPAS r
             LEFT JOIN ligne_repas lr ON lr.id_repas = r.id_repas
             LEFT JOIN ALIMENT a ON a.id_aliment = lr.id_aliment
             WHERE r.id_utilisateur = :uid AND r.date_repas = :date
             ORDER BY r.heure_repas ASC"
        );
        $stmt->execute([':uid' => $this->userId, ':date' => $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function countRepas(string $date): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM REPAS WHERE id_utilisateur = :uid AND date_repas = :date"
        );
        $stmt->execute([':uid' => $this->userId, ':date' => $date]);
        return (int)$stmt->fetchColumn();
    }

    private function getCaloriesDuJour(string $date): string
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(ROUND(SUM(total_calories)), 0)
             FROM REPAS WHERE id_utilisateur = :uid AND date_repas = :date"
        );
        $stmt->execute([':uid' => $this->userId, ':date' => $date]);
        $val = $stmt->fetchColumn();
        return $val > 0 ? (string)$val : '--';
    }

    // ── Médicaments du jour ────────────────────────────────────
    private function getMedicamentsDuJour(string $date): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT d.id, m.nom, m.dosage,
                    DATE_FORMAT(d.heure_prevue,'%H:%i') AS heure,
                    d.statut
             FROM doses_quotidiennes d
             JOIN medicaments m ON m.id = d.medicament_id
             WHERE d.utilisateur_id = :uid AND d.date_prevue = :date
             ORDER BY d.heure_prevue ASC"
        );
        $stmt->execute([':uid' => $this->userId, ':date' => $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function countDoses(string $date, string $statut): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM doses_quotidiennes
             WHERE utilisateur_id = :uid AND date_prevue = :date AND statut = :s"
        );
        $stmt->execute([':uid' => $this->userId, ':date' => $date, ':s' => $statut]);
        return (int)$stmt->fetchColumn();
    }

    private function countDosesTotales(string $date): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM doses_quotidiennes
             WHERE utilisateur_id = :uid AND date_prevue = :date"
        );
        $stmt->execute([':uid' => $this->userId, ':date' => $date]);
        return (int)$stmt->fetchColumn();
    }
}
