<?php
// [M] Modèle — Module Nutrition (REPAS + LIGNE_REPAS + ALIMENT)

class NutritionModels
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ── Lecture ──────────────────────────────────────────────────────────────

    /**
     * Repas du jour avec détail aliment (une ligne par repas).
     */
    public function getRepasDuJour(int $userId, string $date): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.id_repas, r.heure_repas, r.type_repas,
                    r.total_calories, r.total_glucides_g, r.total_sucre_g,
                    r.score_feu, r.note,
                    l.quantite_g,
                    a.id_aliment, a.nom AS aliment_nom, a.categorie,
                    a.indice_glycemique, a.feu_tricolore AS aliment_feu
             FROM REPAS r
             LEFT JOIN ligne_repas l ON l.id_repas = r.id_repas
             LEFT JOIN ALIMENT a ON a.id_aliment = l.id_aliment
             WHERE r.id_utilisateur = :uid AND r.date_repas = :date
             ORDER BY r.heure_repas ASC"
        );
        $stmt->execute([':uid' => $userId, ':date' => $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Totaux calories / glucides / sucre pour la journée.
     */
    public function getTotauxJour(int $userId, string $date): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                COALESCE(SUM(total_calories),   0) AS total_cal,
                COALESCE(SUM(total_glucides_g), 0) AS total_gluc,
                COALESCE(SUM(total_sucre_g),    0) AS total_sucre
             FROM REPAS
             WHERE id_utilisateur = :uid AND date_repas = :date"
        );
        $stmt->execute([':uid' => $userId, ':date' => $date]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total_cal' => 0, 'total_gluc' => 0, 'total_sucre' => 0];
    }

    /**
     * Quota sucre journalier défini dans le profil médical (peut être null).
     */
    public function getSucreMax(int $userId): ?float
    {
        $stmt = $this->pdo->prepare(
            "SELECT sucre_max_g FROM PROFIL_MEDICAL WHERE id_utilisateur = :uid LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (float)$val : null;
    }

    /**
     * Recherche d'aliments par nom (LIKE %q%, max 25 résultats).
     */
    public function rechercherAliments(string $q): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id_aliment, nom, categorie, feu_tricolore,
                    indice_glycemique, calories_100g, glucides_100g, sucre_100g
             FROM ALIMENT
             WHERE nom LIKE :q
             ORDER BY nom ASC
             LIMIT 25"
        );
        $stmt->execute([':q' => '%' . $q . '%']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Détail d'un aliment par id.
     */
    public function getAliment(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id_aliment, nom, categorie, feu_tricolore,
                    indice_glycemique, calories_100g, glucides_100g, sucre_100g
             FROM ALIMENT WHERE id_aliment = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    /**
     * Un repas avec sa ligne et son aliment (pour la modification).
     */
    public function getRepas(int $idRepas, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.id_repas, r.date_repas, r.heure_repas, r.type_repas, r.note,
                    l.id_ligne, l.quantite_g,
                    a.id_aliment, a.nom AS aliment_nom
             FROM REPAS r
             LEFT JOIN ligne_repas l ON l.id_repas = r.id_repas
             LEFT JOIN ALIMENT a ON a.id_aliment = l.id_aliment
             WHERE r.id_repas = :id AND r.id_utilisateur = :uid
             LIMIT 1"
        );
        $stmt->execute([':id' => $idRepas, ':uid' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    // ── Écriture ─────────────────────────────────────────────────────────────

    /**
     * Crée un repas (REPAS + une LIGNE_REPAS) et calcule les totaux.
     */
    public function ajouterRepas(int $userId, array $data): void
    {
        $aliment = $this->getAliment((int)$data['id_aliment']);
        if ($aliment === null) {
            throw new RuntimeException('Aliment introuvable.');
        }

        $ratio   = (float)$data['quantite_g'] / 100;
        $cal     = round(($aliment['calories_100g']  ?? 0) * $ratio, 1);
        $gluc    = round(($aliment['glucides_100g']  ?? 0) * $ratio, 1);
        $sucre   = round(($aliment['sucre_100g']     ?? 0) * $ratio, 1);
        $feu     = $aliment['feu_tricolore'] ?? 'vert';

        $stmt = $this->pdo->prepare(
            "INSERT INTO REPAS
                (id_utilisateur, date_repas, heure_repas, type_repas,
                 total_calories, total_glucides_g, total_sucre_g, score_feu, note)
             VALUES (:uid, :date, :heure, :type, :cal, :gluc, :sucre, :feu, :note)"
        );
        $stmt->execute([
            ':uid'   => $userId,
            ':date'  => $data['date_repas'],
            ':heure' => $data['heure_repas'],
            ':type'  => $data['type_repas'],
            ':cal'   => $cal,
            ':gluc'  => $gluc,
            ':sucre' => $sucre,
            ':feu'   => $feu,
            ':note'  => $data['note'] !== '' ? $data['note'] : null,
        ]);
        $idRepas = (int)$this->pdo->lastInsertId();

        $stmt = $this->pdo->prepare(
            "INSERT INTO ligne_repas (id_repas, id_aliment, quantite_g, calories, glucides_g, sucre_g)
             VALUES (:repas, :alim, :qte, :cal, :gluc, :sucre)"
        );
        $stmt->execute([
            ':repas' => $idRepas,
            ':alim'  => $aliment['id_aliment'],
            ':qte'   => (float)$data['quantite_g'],
            ':cal'   => $cal,
            ':gluc'  => $gluc,
            ':sucre' => $sucre,
        ]);
    }

    /**
     * Met à jour un repas existant (REPAS + sa LIGNE_REPAS).
     * Recalcule les totaux à partir du nouvel aliment et de la nouvelle quantité.
     */
    public function modifierRepas(int $idRepas, int $userId, array $data): void
    {
        $aliment = $this->getAliment((int)$data['id_aliment']);
        if ($aliment === null) {
            throw new RuntimeException('Aliment introuvable.');
        }

        $ratio = (float)$data['quantite_g'] / 100;
        $cal   = round(($aliment['calories_100g']  ?? 0) * $ratio, 1);
        $gluc  = round(($aliment['glucides_100g']  ?? 0) * $ratio, 1);
        $sucre = round(($aliment['sucre_100g']     ?? 0) * $ratio, 1);
        $feu   = $aliment['feu_tricolore'] ?? 'vert';

        $stmt = $this->pdo->prepare(
            "UPDATE REPAS
             SET date_repas = :date, heure_repas = :heure, type_repas = :type,
                 total_calories = :cal, total_glucides_g = :gluc, total_sucre_g = :sucre,
                 score_feu = :feu, note = :note
             WHERE id_repas = :id AND id_utilisateur = :uid"
        );
        $stmt->execute([
            ':date'  => $data['date_repas'],
            ':heure' => $data['heure_repas'],
            ':type'  => $data['type_repas'],
            ':cal'   => $cal,
            ':gluc'  => $gluc,
            ':sucre' => $sucre,
            ':feu'   => $feu,
            ':note'  => $data['note'] !== '' ? $data['note'] : null,
            ':id'    => $idRepas,
            ':uid'   => $userId,
        ]);

        // Remplace la ligne existante
        $stmt = $this->pdo->prepare(
            "UPDATE ligne_repas
             SET id_aliment = :alim, quantite_g = :qte, calories = :cal, glucides_g = :gluc, sucre_g = :sucre
             WHERE id_repas = :repas"
        );
        $stmt->execute([
            ':alim'  => $aliment['id_aliment'],
            ':qte'   => (float)$data['quantite_g'],
            ':cal'   => $cal,
            ':gluc'  => $gluc,
            ':sucre' => $sucre,
            ':repas' => $idRepas,
        ]);
    }

    /**
     * Supprime un repas (ligne_repas supprimée par CASCADE ou séparément).
     */
    public function supprimerRepas(int $idRepas, int $userId): void
    {
        // Supprimer d'abord les lignes (pas de CASCADE défini dans le schéma)
        $stmt = $this->pdo->prepare("DELETE FROM ligne_repas WHERE id_repas = :id");
        $stmt->execute([':id' => $idRepas]);

        $stmt = $this->pdo->prepare(
            "DELETE FROM REPAS WHERE id_repas = :id AND id_utilisateur = :uid"
        );
        $stmt->execute([':id' => $idRepas, ':uid' => $userId]);
    }
}
