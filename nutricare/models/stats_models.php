<?php
// [M] Modèle — Statistiques calculées depuis les vraies tables
class StatsModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ── Moyennes glycémiques sur 7 jours ──────────────────────
    public function getGlycemie7Jours(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE(heure_mesure) AS jour,
                    ROUND(AVG(valeur)) AS valeur,
                    COUNT(*) AS nb_mesures
             FROM mesures_glycemie
             WHERE utilisateur_id = :uid
               AND heure_mesure >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(heure_mesure)
             ORDER BY jour ASC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Stats hebdomadaires agrégées ──────────────────────────
    public function getStatsHebdo(int $userId): array
    {
        // Cible dynamique depuis le profil
        $profil = $this->pdo->prepare(
            "SELECT hba1c_cible, glycemie_min_jeun, glycemie_max_jeun
             FROM PROFIL_MEDICAL WHERE id_utilisateur = :uid LIMIT 1"
        );
        $profil->execute([':uid' => $userId]);
        $p = $profil->fetch(PDO::FETCH_ASSOC) ?: [];
        $cMin = (float)($p['glycemie_min_jeun'] ?? 70);
        $cMax = (float)($p['glycemie_max_jeun'] ?? 130);

        $stmt = $this->pdo->prepare(
            "SELECT ROUND(AVG(valeur))                              AS glycemie_moy,
                    ROUND(SUM(valeur BETWEEN :cmin AND :cmax)
                          / NULLIF(COUNT(*), 0) * 100)             AS temps_cible,
                    COUNT(*)                                        AS nb_mesures
             FROM mesures_glycemie
             WHERE utilisateur_id = :uid
               AND heure_mesure >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)"
        );
        $stmt->execute([':uid' => $userId, ':cmin' => $cMin, ':cmax' => $cMax]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        // Observance médicaments sur 7 jours
        $obs = $this->pdo->prepare(
            "SELECT ROUND(SUM(statut='pris') / NULLIF(COUNT(*),0) * 100) AS observance
             FROM doses_quotidiennes
             WHERE utilisateur_id = :uid
               AND date_prevue >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)"
        );
        $obs->execute([':uid' => $userId]);
        $obsRow = $obs->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'semaine'               => date('d/m') . ' – ' . date('d/m', strtotime('-6 days')),
            'glycemie_moy'          => $row['glycemie_moy']  ?? '—',
            'glycemie_variation'    => '',
            'temps_cible'           => $row['temps_cible']   ?? '—',
            'temps_cible_variation' => '',
            'hba1c'                 => $p['hba1c_cible']     ?? '—',
            'hba1c_variation'       => '',
            'observance'            => $obsRow['observance'] ?? '—',
            'observance_variation'  => '',
        ];
    }

    // ── Tendance HbA1c (cible profil par mois — placeholder) ──
    public function getHbA1cTrend(int $userId): array
    {
        // Pas de table historique HbA1c — on retourne la cible du profil
        $stmt = $this->pdo->prepare(
            "SELECT hba1c_cible FROM PROFIL_MEDICAL WHERE id_utilisateur = :uid LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $hba1c = $stmt->fetchColumn();

        return $hba1c ? [['mois' => 'Cible actuelle', 'valeur' => $hba1c]] : [];
    }
}
