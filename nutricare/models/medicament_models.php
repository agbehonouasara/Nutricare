<?php
// [M] Modèle — Médicaments et observance quotidienne
class MedicamentModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ── Liste des médicaments actifs de l'utilisateur ──────────
    public function getMedicamentsByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, nom, dosage, frequence, heure, moment
             FROM medicaments
             WHERE utilisateur_id = :uid AND actif = 1
             ORDER BY heure ASC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Doses prévues du jour ──────────────────────────────────
    public function getDosesDuJour(int $userId, ?string $date = null): array
    {
        $date ??= date('Y-m-d');
        $stmt = $this->pdo->prepare(
            "SELECT d.id, m.nom, m.dosage AS dose, m.frequence,
                    DATE_FORMAT(d.heure_prevue,'%H:%i') AS heure_prevue,
                    d.statut
             FROM doses_quotidiennes d
             JOIN medicaments m ON d.medicament_id = m.id
             WHERE d.utilisateur_id = :uid AND d.date_prevue = :date
             ORDER BY d.heure_prevue ASC"
        );
        $stmt->execute([':uid' => $userId, ':date' => $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Ajouter un médicament et générer sa dose pour aujourd'hui ─
    public function ajouterMedicament(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO medicaments (utilisateur_id, nom, dosage, frequence, heure, moment)
             VALUES (:uid, :nom, :dosage, :freq, :heure, :moment)"
        );
        $stmt->execute([
            ':uid'    => $userId,
            ':nom'    => $data['nom'],
            ':dosage' => $data['dosage'] ?? '',
            ':freq'   => $data['freq'] ?? $data['frequence'] ?? '',
            ':heure'  => $data['heure'],
            ':moment' => $data['moment'] ?? 'autre',
        ]);
        $medId = (int)$this->pdo->lastInsertId();
        $this->genererDoseDuJour($medId, $userId, $data['heure']);
        return $medId;
    }

    // ── Marquer une dose comme prise ───────────────────────────
    public function marquerCommePris(int $doseId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE doses_quotidiennes
             SET statut = 'pris', heure_prise = NOW()
             WHERE id = :id"
        );
        $stmt->execute([':id' => $doseId]);
    }

    // ── Reporter une dose (snooze 15 min par défaut) ───────────
    public function reporterDose(int $doseId, int $minutes = 15): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE doses_quotidiennes
             SET statut = 'reporte',
                 heure_report = DATE_ADD(NOW(), INTERVAL :min MINUTE)
             WHERE id = :id"
        );
        $stmt->execute([':min' => $minutes, ':id' => $doseId]);
    }

    // ── Taux d'observance sur N jours ──────────────────────────
    public function getTauxObservance(int $userId, int $jours = 7): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                COUNT(*)               AS total,
                SUM(statut = 'pris')   AS prises,
                SUM(statut = 'manque') AS manquees
             FROM doses_quotidiennes
             WHERE utilisateur_id = :uid
               AND date_prevue >= DATE_SUB(CURDATE(), INTERVAL :j DAY)"
        );
        $stmt->execute([':uid' => $userId, ':j' => $jours]);
        $row   = $stmt->fetch(PDO::FETCH_ASSOC);
        $total = (int)($row['total'] ?? 0);
        return [
            'total'    => $total,
            'prises'   => (int)($row['prises'] ?? 0),
            'manquees' => (int)($row['manquees'] ?? 0),
            'taux'     => $total > 0 ? round($row['prises'] / $total * 100) : null,
        ];
    }

    // ── Historique doses sur une période ──────────────────────────
    public function getHistoriqueParPeriode(int $userId, string $periode = '7j'): array
    {
        $dateDebut = match($periode) {
            '30j'  => date('Y-m-d', strtotime('-30 days')),
            '90j'  => date('Y-m-d', strtotime('-90 days')),
            'tout' => '2000-01-01',
            default => date('Y-m-d', strtotime('-7 days')),
        };

        $stmt = $this->pdo->prepare(
            "SELECT d.id, d.date_prevue,
                    DATE_FORMAT(d.heure_prevue, '%H:%i') AS heure_prevue,
                    DATE_FORMAT(d.heure_prise,  '%H:%i') AS heure_prise,
                    d.statut, m.nom, m.dosage
             FROM doses_quotidiennes d
             JOIN medicaments m ON d.medicament_id = m.id
             WHERE d.utilisateur_id = :uid
               AND d.date_prevue >= :debut
             ORDER BY d.date_prevue DESC, d.heure_prevue ASC"
        );
        $stmt->execute([':uid' => $userId, ':debut' => $dateDebut]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Statistiques observance sur une période ────────────────────
    public function getStatsParPeriode(int $userId, string $periode = '7j'): array
    {
        $dateDebut = match($periode) {
            '30j'  => date('Y-m-d', strtotime('-30 days')),
            '90j'  => date('Y-m-d', strtotime('-90 days')),
            'tout' => '2000-01-01',
            default => date('Y-m-d', strtotime('-7 days')),
        };

        $stmt = $this->pdo->prepare(
            "SELECT
                COUNT(*)                AS total,
                SUM(statut = 'pris')    AS prises,
                SUM(statut = 'manque')  AS manquees,
                SUM(statut = 'reporte') AS reportees,
                SUM(statut = 'attente') AS en_attente
             FROM doses_quotidiennes
             WHERE utilisateur_id = :uid
               AND date_prevue >= :debut"
        );
        $stmt->execute([':uid' => $userId, ':debut' => $dateDebut]);
        $row   = $stmt->fetch(PDO::FETCH_ASSOC);
        $total = (int)($row['total'] ?? 0);
        return [
            'total'      => $total,
            'prises'     => (int)($row['prises']     ?? 0),
            'manquees'   => (int)($row['manquees']   ?? 0),
            'reportees'  => (int)($row['reportees']  ?? 0),
            'en_attente' => (int)($row['en_attente'] ?? 0),
            'taux'       => $total > 0 ? round(($row['prises'] / $total) * 100) : null,
        ];
    }

    // ── Génère les doses du jour pour tous les médicaments actifs ─
    public function genererDosesJournalieres(int $userId): void
    {
        $date = date('Y-m-d');
        foreach ($this->getMedicamentsByUser($userId) as $med) {
            $chk = $this->pdo->prepare(
                "SELECT 1 FROM doses_quotidiennes
                 WHERE medicament_id = :mid AND date_prevue = :date LIMIT 1"
            );
            $chk->execute([':mid' => $med['id'], ':date' => $date]);
            if (!$chk->fetchColumn()) {
                $this->genererDoseDuJour($med['id'], $userId, $med['heure']);
            }
        }
    }

    private function genererDoseDuJour(int $medId, int $userId, string $heure): void
    {
        $this->pdo->prepare(
            "INSERT INTO doses_quotidiennes (medicament_id, utilisateur_id, date_prevue, heure_prevue)
             VALUES (:mid, :uid, CURDATE(), :heure)"
        )->execute([':mid' => $medId, ':uid' => $userId, ':heure' => $heure]);
    }
}
