<?php
/**
 * models/glycemia_models.php
 *
 * Glycemie  : mesures, statuts médicaux, stats du jour, bilan 7 jours, CRUD.
 * Rappel    : rappels de prise de mesure (à jeun, post-repas, etc.).
 */

class Glycemie
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /*STATUT — CŒUR DE LA LOGIQUE MÉDICALE
       Consulte ref_seuils_glycemie avec :
        - type de diabète du patient (profil)
        - contexte de la mesure (à jeun, post-repas...)
     */

    /**
     * Calcule le statut médical d'une valeur glycémique.
     *
     * @param int    $valeur       Valeur en mg/dL
     * @param string $typeDiabete  Code ref_types_diabete ('DT1','DT2','DG','DT2_FRAGILE')
     * @param string $contexteCode Code ref_contextes_mesure ('JEJUN','POST_REPAS',...)
     *
     * @return array [
     *   'statut_code'    => 'normal',
     *   'statut_label'   => 'Normal',
     *   'couleur'        => '#22c55e',
     *   'alerte_urgente' => false,
     *   'message_conseil'=> '...',
     *   'source_medicale'=> 'HAS 2024',
     * ]
     */
    public function calculerStatut(int $valeur,
                                    string $typeDiabete  = 'DT2',
                                    string $contexteCode = 'JEJUN'): array
    {
        // 1. Cherche dans le référentiel médical (type × contexte × valeur)
        $stmt = $this->pdo->prepare(
            "SELECT statut_code, statut_label, couleur,
                    alerte_urgente, message_conseil, source_medicale
             FROM ref_seuils_glycemie
             WHERE type_diabete  = :type
               AND contexte_code = :ctx
               AND :val BETWEEN valeur_min AND valeur_max
             ORDER BY priorite ASC
             LIMIT 1"
        );
        $stmt->execute([
            ':type' => $typeDiabete,
            ':ctx'  => $contexteCode,
            ':val'  => $valeur,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            return [
                'statut_code'     => $row['statut_code'],
                'statut_label'    => $row['statut_label'],
                'couleur'         => $row['couleur'],
                'alerte_urgente'  => (bool)$row['alerte_urgente'],
                'message_conseil' => $row['message_conseil'],
                'source_medicale' => $row['source_medicale'],
            ];
        }

        // 2. Fallback — si le type/contexte n'est pas dans la table
        //    (ex. MODY, cas non couvert) : seuils génériques HAS
        return $this->statutFallback($valeur);
    }

    /**
     * Fallback universel — seuils génériques HAS indépendants du profil.
     */
    private function statutFallback(int $valeur): array
    {
        if ($valeur < 54)  return ['statut_code'=>'hypo_severe', 'statut_label'=>'Hypoglycémie sévère', 'couleur'=>'#7f1d1d', 'alerte_urgente'=>true,  'message_conseil'=>'URGENCE — resucrage immédiat.', 'source_medicale'=>'HAS'];
        if ($valeur < 70)  return ['statut_code'=>'hypo',        'statut_label'=>'Hypoglycémie',        'couleur'=>'#ef4444', 'alerte_urgente'=>true,  'message_conseil'=>'Resucrer.', 'source_medicale'=>'HAS'];
        if ($valeur <= 120)return ['statut_code'=>'normal',      'statut_label'=>'Normal',              'couleur'=>'#22c55e', 'alerte_urgente'=>false, 'message_conseil'=>'Dans la cible.', 'source_medicale'=>'HAS'];
        if ($valeur <= 180)return ['statut_code'=>'eleve_limite','statut_label'=>'Légèrement élevé',    'couleur'=>'#f59e0b', 'alerte_urgente'=>false, 'message_conseil'=>'Surveiller.', 'source_medicale'=>'HAS'];
        return              ['statut_code'=>'eleve',       'statut_label'=>'Élevé',                'couleur'=>'#dc2626', 'alerte_urgente'=>false, 'message_conseil'=>'Contacter médecin si persistant.', 'source_medicale'=>'HAS'];
    }

    /* ═══════════════════════════════════════════
       MESURES DU JOUR
    ═══════════════════════════════════════════ */

    public function getMesuresDuJour(int $userId, ?string $date = null): array
    {
        $date ??= date('Y-m-d');
        $typeDiabete = $this->getTypeDiabete($userId);

        $stmt = $this->pdo->prepare(
            "SELECT id, valeur, contexte, contexte_code,
                    DATE_FORMAT(heure_mesure,'%H:%i') AS heure,
                    notes, statut_code, statut_label, couleur,
                    alerte_urgente, message_conseil
             FROM mesures_glycemie
             WHERE utilisateur_id = :uid
               AND DATE(heure_mesure) = :date
             ORDER BY heure_mesure ASC"
        );
        $stmt->execute([':uid' => $userId, ':date' => $date]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Re-calcule le statut à la volée (au cas où les seuils auraient changé)
        foreach ($rows as &$r) {
            $statut = $this->calculerStatut(
                (int)$r['valeur'],
                $typeDiabete,
                $r['contexte_code'] ?? 'JEJUN'
            );
            $r['statut_code']     = $statut['statut_code'];
            $r['statut_label']    = $statut['statut_label'];
            $r['couleur']         = $statut['couleur'];
            $r['alerte_urgente']  = $statut['alerte_urgente'];
            $r['message_conseil'] = $statut['message_conseil'];
        }
        return $rows;
    }

    /* ═══════════════════════════════════════════
       STATISTIQUES DU JOUR
       Cible dynamique selon le type de diabète
    ═══════════════════════════════════════════ */

    public function getStatsDuJour(int $userId, ?string $date = null): array
    {
        $date ??= date('Y-m-d');
        [$cibleMin, $cibleMax] = $this->getCibles($userId);

        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS nb,
                    ROUND(AVG(valeur)) AS moyenne,
                    MIN(valeur) AS min_val,
                    MAX(valeur) AS max_val,
                    SUM(valeur BETWEEN :cmin AND :cmax) AS nb_dans_cible
             FROM mesures_glycemie
             WHERE utilisateur_id = :uid
               AND DATE(heure_mesure) = :date"
        );
        $stmt->execute([
            ':uid'  => $userId,
            ':date' => $date,
            ':cmin' => $cibleMin,
            ':cmax' => $cibleMax,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || $row['nb'] == 0) {
            return ['moyenne'=>null,'pourcentageCible'=>null,'nbMesures'=>0,'min'=>null,'max'=>null];
        }

        return [
            'moyenne'          => (int)$row['moyenne'],
            'pourcentageCible' => round($row['nb_dans_cible'] / $row['nb'] * 100),
            'nbMesures'        => (int)$row['nb'],
            'min'              => (int)$row['min_val'],
            'max'              => (int)$row['max_val'],
        ];
    }

    /* ═══════════════════════════════════════════
       BILAN 7 JOURS
    ═══════════════════════════════════════════ */

    public function getBilan7Jours(int $userId): array
    {
        $typeDiabete = $this->getTypeDiabete($userId);

        $stmt = $this->pdo->prepare(
            "SELECT DATE(heure_mesure) AS jour,
                    ROUND(AVG(valeur)) AS moyenne
             FROM mesures_glycemie
             WHERE utilisateur_id = :uid
               AND heure_mesure >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY jour ORDER BY jour ASC"
        );
        $stmt->execute([':uid' => $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $index = [];
        foreach ($rows as $r) $index[$r['jour']] = (int)$r['moyenne'];

        $bilan = [];
        for ($i = 6; $i >= 0; $i--) {
            $date   = date('Y-m-d', strtotime("-{$i} days"));
            $valeur = $index[$date] ?? null;
            if ($valeur) {
                $s = $this->calculerStatut($valeur, $typeDiabete, 'JEJUN');
                $statut = $s['statut_code'];
            } else {
                $statut = 'vide';
            }
            $bilan[] = ['date'=>$date,'valeur'=>$valeur,'statut'=>$statut];
        }
        return $bilan;
    }

    /* ═══════════════════════════════════════════
       CRUD
    ═══════════════════════════════════════════ */

    public function ajouterMesure(int $userId, int $valeur, string $contexte,
                                   string $contexteCode, string $heure,
                                   string $notes = ''): int
    {
        $typeDiabete = $this->getTypeDiabete($userId);
        $s = $this->calculerStatut($valeur, $typeDiabete, $contexteCode);

        $stmt = $this->pdo->prepare(
            "INSERT INTO mesures_glycemie
                (utilisateur_id, valeur, contexte, contexte_code,
                 heure_mesure, notes,
                 statut_code, statut_label, couleur, alerte_urgente, message_conseil)
             VALUES
                (:uid, :valeur, :contexte, :ctx_code,
                 CONCAT(CURDATE(),' ',:heure),
                 :notes,
                 :sc, :sl, :col, :alerte, :conseil)"
        );
        $stmt->execute([
            ':uid'     => $userId,
            ':valeur'  => $valeur,
            ':contexte'=> $contexte,
            ':ctx_code'=> $contexteCode,
            ':heure'   => $heure,
            ':notes'   => $notes,
            ':sc'      => $s['statut_code'],
            ':sl'      => $s['statut_label'],
            ':col'     => $s['couleur'],
            ':alerte'  => (int)$s['alerte_urgente'],
            ':conseil' => $s['message_conseil'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function modifierMesure(int $idMesure, int $userId, int $valeur,
                                    string $contexte, string $contexteCode,
                                    string $heure, string $notes = ''): bool
    {
        $typeDiabete = $this->getTypeDiabete($userId);
        $s = $this->calculerStatut($valeur, $typeDiabete, $contexteCode);

        $stmt = $this->pdo->prepare(
            "UPDATE mesures_glycemie
             SET valeur        = :valeur,
                 contexte      = :contexte,
                 contexte_code = :ctx_code,
                 heure_mesure  = CONCAT(DATE(heure_mesure),' ',:heure),
                 notes         = :notes,
                 statut_code   = :sc,
                 statut_label  = :sl,
                 couleur       = :col,
                 alerte_urgente= :alerte,
                 message_conseil=:conseil
             WHERE id = :id AND utilisateur_id = :uid"
        );
        $stmt->execute([
            ':valeur'  => $valeur,
            ':contexte'=> $contexte,
            ':ctx_code'=> $contexteCode,
            ':heure'   => $heure,
            ':notes'   => $notes,
            ':sc'      => $s['statut_code'],
            ':sl'      => $s['statut_label'],
            ':col'     => $s['couleur'],
            ':alerte'  => (int)$s['alerte_urgente'],
            ':conseil' => $s['message_conseil'],
            ':id'      => $idMesure,
            ':uid'     => $userId,
        ]);
        return $stmt->rowCount() > 0;
    }

    // ── Récupérer une mesure par id (pour pré-remplissage formulaire) ──
    public function getMesureById(int $idMesure, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, valeur, contexte, contexte_code,
                    DATE_FORMAT(heure_mesure,'%H:%i') AS heure,
                    notes
             FROM mesures_glycemie
             WHERE id = :id AND utilisateur_id = :uid
             LIMIT 1"
        );
        $stmt->execute([':id' => $idMesure, ':uid' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    // ── Historique filtré par période ──────────────────────────
    public function getMesuresHistorique(int $userId, string $periode = '7j'): array
    {
        $dateMin = match($periode) {
            'aujourd_hui' => date('Y-m-d'),
            '30j'         => date('Y-m-d', strtotime('-29 days')),
            '90j'         => date('Y-m-d', strtotime('-89 days')),
            'tout'        => '2000-01-01',
            default       => date('Y-m-d', strtotime('-6 days')), // 7j
        };

        $stmt = $this->pdo->prepare(
            "SELECT id,
                    DATE(heure_mesure)                   AS date,
                    DATE_FORMAT(heure_mesure,'%H:%i')    AS heure,
                    valeur, contexte,
                    statut_code, statut_label, couleur,
                    alerte_urgente, message_conseil, notes
             FROM mesures_glycemie
             WHERE utilisateur_id = :uid
               AND DATE(heure_mesure) >= :dateMin
             ORDER BY heure_mesure DESC"
        );
        $stmt->execute([':uid' => $userId, ':dateMin' => $dateMin]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Statistiques calculées sur un tableau de mesures ───────
    public function computeStats(array $mesures, float $cibleMin, float $cibleMax): array
    {
        if (empty($mesures)) {
            return ['nb'=>0,'moyenne'=>null,'min'=>null,'max'=>null,'pct_cible'=>null,
                    'nb_normal'=>0,'nb_eleve'=>0,'nb_bas'=>0];
        }
        $valeurs   = array_column($mesures, 'valeur');
        $nb        = count($valeurs);
        $dansCible = count(array_filter($valeurs, fn($v) => $v >= $cibleMin && $v <= $cibleMax));
        $nbEleve   = count(array_filter($mesures, fn($m) => str_contains($m['statut_code'] ?? '', 'eleve')));
        $nbBas     = count(array_filter($mesures, fn($m) => str_contains($m['statut_code'] ?? '', 'hypo')));

        return [
            'nb'        => $nb,
            'moyenne'   => round(array_sum($valeurs) / $nb),
            'min'       => min($valeurs),
            'max'       => max($valeurs),
            'pct_cible' => round($dansCible / $nb * 100),
            'nb_normal' => $nb - $nbEleve - $nbBas,
            'nb_eleve'  => $nbEleve,
            'nb_bas'    => $nbBas,
        ];
    }

    // ── Suppression d'une mesure ────────────────────────────────
    public function supprimerMesure(int $idMesure, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM mesures_glycemie WHERE id = :id AND utilisateur_id = :uid"
        );
        $stmt->execute([':id' => $idMesure, ':uid' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function getMesuresPourExport(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT DATE(heure_mesure) AS date,
                    DATE_FORMAT(heure_mesure,'%H:%i') AS heure,
                    valeur, contexte, statut_label, message_conseil, notes
             FROM mesures_glycemie
             WHERE utilisateur_id = :uid
             ORDER BY heure_mesure DESC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ═══════════════════════════════════════════
       HELPERS PRIVÉS
    ═══════════════════════════════════════════ */

    /**
     * Récupère le type de diabète de l'utilisateur depuis son profil.
     */
    private function getTypeDiabete(int $userId): string
    {
        $stmt = $this->pdo->prepare(
            "SELECT pm.type_diabete FROM PROFIL_MEDICAL pm
             WHERE pm.id_utilisateur = :uid LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $type = $stmt->fetchColumn() ?: 'type2';

        // Mapping PROFIL_MEDICAL ENUM → codes de ref_seuils_glycemie
        return match($type) {
            'type1'        => 'DT1',
            'type2'        => 'DT2',
            'gestationnel' => 'DG',
            default        => 'DT2',
        };
    }

    /**
     * Retourne [cibleMin, cibleMax] en mg/dL selon le type de diabète.
     * Utilisé pour le calcul du % "temps dans la cible".
     */
    public function getCibles(int $userId): array
    {
        $type = $this->getTypeDiabete($userId);
        return match($type) {
            'DT1'         => [70, 120],
            'DT2'         => [80, 130],
            'DG'          => [70,  95],
            'DT2_FRAGILE' => [90, 150],
            default       => [70, 120],
        };
    }
}

/**
 * Rappel — rappels de prise de mesure glycémique (à jeun, post-repas, etc.)
 *
 * NB : aucune table "rappels" n'existe encore dans sql/nutricare_database.sql.
 * Les requêtes ci-dessous supposent une table `rappels` avec les colonnes
 * (id, utilisateur_id, date_rappel, heure, contexte, contexte_code, statut,
 * mesure_id) — à créer/ajuster selon le schéma réel.
 */
class Rappel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Tous les rappels du jour pour un utilisateur.
     */
    public function getRappelsDuJour(int $userId, ?string $date = null): array
    {
        $date ??= date('Y-m-d');

        $stmt = $this->pdo->prepare(
            "SELECT id, DATE_FORMAT(heure,'%H:%i') AS heure,
                    contexte, contexte_code, statut, mesure_id
             FROM rappels
             WHERE utilisateur_id = :uid
               AND date_rappel = :date
             ORDER BY heure ASC"
        );
        $stmt->execute([':uid' => $userId, ':date' => $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Le prochain rappel à venir aujourd'hui (heure >= maintenant, non fait).
     */
    public function getProchainRappel(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, DATE_FORMAT(heure,'%H:%i') AS heure, contexte, contexte_code
             FROM rappels
             WHERE utilisateur_id = :uid
               AND date_rappel = CURDATE()
               AND heure >= CURTIME()
               AND statut = 'en_attente'
             ORDER BY heure ASC
             LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Marque "fait" le rappel correspondant (heure ± 30 min, même contexte)
     * après l'enregistrement d'une mesure.
     */
    public function marquerFait(int $userId, string $heure, string $contexteCode,
                                 int $mesureId = 0, ?string $date = null): bool
    {
        $date ??= date('Y-m-d');

        $stmt = $this->pdo->prepare(
            "UPDATE rappels
             SET statut = 'fait', mesure_id = :mesure_id
             WHERE utilisateur_id = :uid
               AND date_rappel = :date
               AND contexte_code = :ctx_code
               AND statut = 'en_attente'
               AND ABS(TIME_TO_SEC(TIMEDIFF(heure, :heure))) <= 1800
             ORDER BY ABS(TIME_TO_SEC(TIMEDIFF(heure, :heure2)))
             LIMIT 1"
        );
        return $stmt->execute([
            ':mesure_id' => $mesureId,
            ':uid'       => $userId,
            ':date'      => $date,
            ':ctx_code'  => $contexteCode,
            ':heure'     => $heure,
            ':heure2'    => $heure,
        ]);
    }

    /**
     * Marque "manqué" tous les rappels passés non effectués (tâche cron).
     */
    public function marquerRappelsManques(?string $date = null): int
    {
        $date ??= date('Y-m-d');

        $stmt = $this->pdo->prepare(
            "UPDATE rappels
             SET statut = 'manque'
             WHERE date_rappel = :date
               AND statut = 'en_attente'
               AND heure < CURTIME()"
        );
        $stmt->execute([':date' => $date]);
        return $stmt->rowCount();
    }
}
