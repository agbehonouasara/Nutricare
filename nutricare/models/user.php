<?php
/**
 * models/user.php — Gestion compte utilisateur + profil médical
 */
class User
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ── Lecture du profil complet ──────────────────────────────
    public function getProfil(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.id_utilisateur, u.prenom, u.nom, u.email, u.sexe,
                    u.age, u.unite_glycemie, u.date_creation,
                    pm.poids_kg, pm.taille_cm, pm.type_diabete,
                    pm.hba1c_cible,
                    pm.glycemie_min_jeun,  pm.glycemie_max_jeun,
                    pm.glycemie_min_postrepas, pm.glycemie_max_postrepas
             FROM UTILISATEUR u
             LEFT JOIN PROFIL_MEDICAL pm ON pm.id_utilisateur = u.id_utilisateur
             WHERE u.id_utilisateur = :uid"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    // ── Mise à jour infos personnelles + profil médical ────────
    public function updateProfil(int $userId, array $data): bool
    {
        try {
            $this->pdo->beginTransaction();

            $this->pdo->prepare(
                "UPDATE UTILISATEUR
                 SET prenom = :prenom, nom = :nom, sexe = :sexe, unite_glycemie = :unite
                 WHERE id_utilisateur = :uid"
            )->execute([
                ':prenom' => $data['prenom'],
                ':nom'    => $data['nom'] ?? '',
                ':sexe'   => $this->mapSexe($data['sexe'] ?? ''),
                ':unite'  => in_array($data['unite_glycemie'] ?? '', ['mg/dL', 'mmol/L'])
                             ? $data['unite_glycemie'] : 'mg/dL',
                ':uid'    => $userId,
            ]);

            $exists = $this->pdo->prepare(
                "SELECT 1 FROM PROFIL_MEDICAL WHERE id_utilisateur = :uid"
            );
            $exists->execute([':uid' => $userId]);

            $params = [
                ':uid'    => $userId,
                ':poids'  => ($data['poids_kg']  ?? '') !== '' ? $data['poids_kg']  : null,
                ':taille' => ($data['taille_cm'] ?? '') !== '' ? $data['taille_cm'] : null,
                ':type'   => $data['type_diabete'] ?? 'autre',
                ':hba1c'  => ($data['hba1c_cible'] ?? '') !== '' ? $data['hba1c_cible'] : null,
                ':gminj'  => ($data['glycemie_min_jeun']    ?? '') !== '' ? $data['glycemie_min_jeun']    : null,
                ':gmaxj'  => ($data['glycemie_max_jeun']    ?? '') !== '' ? $data['glycemie_max_jeun']    : null,
                ':gminp'  => ($data['glycemie_min_postrepas'] ?? '') !== '' ? $data['glycemie_min_postrepas'] : null,
                ':gmaxp'  => ($data['glycemie_max_postrepas'] ?? '') !== '' ? $data['glycemie_max_postrepas'] : null,
            ];

            if ($exists->fetchColumn()) {
                $this->pdo->prepare(
                    "UPDATE PROFIL_MEDICAL
                     SET poids_kg=:poids, taille_cm=:taille, type_diabete=:type,
                         hba1c_cible=:hba1c,
                         glycemie_min_jeun=:gminj,    glycemie_max_jeun=:gmaxj,
                         glycemie_min_postrepas=:gminp, glycemie_max_postrepas=:gmaxp,
                         date_mise_a_jour=CURDATE()
                     WHERE id_utilisateur=:uid"
                )->execute($params);
            } else {
                $this->pdo->prepare(
                    "INSERT INTO PROFIL_MEDICAL
                        (id_utilisateur, poids_kg, taille_cm, type_diabete,
                         hba1c_cible, glycemie_min_jeun, glycemie_max_jeun,
                         glycemie_min_postrepas, glycemie_max_postrepas)
                     VALUES (:uid, :poids, :taille, :type, :hba1c, :gminj, :gmaxj, :gminp, :gmaxp)"
                )->execute($params);
            }

            $this->pdo->commit();
            return true;

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log('updateProfil failed: ' . $e->getMessage());
            return false;
        }
    }

    // ── Changement de mot de passe ─────────────────────────────
    public function updateMotDePasse(int $userId, string $ancien, string $nouveau): bool|string
    {
        $stmt = $this->pdo->prepare(
            "SELECT mot_de_passe_hash FROM UTILISATEUR WHERE id_utilisateur = :uid"
        );
        $stmt->execute([':uid' => $userId]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($ancien, $hash)) {
            return 'Mot de passe actuel incorrect.';
        }
        if (strlen($nouveau) < 8) {
            return 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }

        $this->pdo->prepare(
            "UPDATE UTILISATEUR SET mot_de_passe_hash = :hash WHERE id_utilisateur = :uid"
        )->execute([
            ':hash' => password_hash($nouveau, PASSWORD_BCRYPT),
            ':uid'  => $userId,
        ]);

        return true;
    }

    // ── updateIdentite (appelé par ProfileController) ──────────
    public function updateIdentite(int $userId, array $data): void
    {
        $this->pdo->prepare(
            "UPDATE UTILISATEUR
             SET prenom = :prenom, email = :email, age = :age
             WHERE id_utilisateur = :uid"
        )->execute([
            ':prenom' => $data['prenom'],
            ':email'  => $data['email'],
            ':age'    => ($data['age'] ?? '') !== '' ? (int)$data['age'] : null,
            ':uid'    => $userId,
        ]);

        // Poids / taille dans PROFIL_MEDICAL si renseignés
        if (isset($data['poids']) || isset($data['taille'])) {
            $exists = $this->pdo->prepare(
                "SELECT 1 FROM PROFIL_MEDICAL WHERE id_utilisateur = :uid"
            );
            $exists->execute([':uid' => $userId]);
            if ($exists->fetchColumn()) {
                $this->pdo->prepare(
                    "UPDATE PROFIL_MEDICAL
                     SET poids_kg = :poids, taille_cm = :taille, date_mise_a_jour = CURDATE()
                     WHERE id_utilisateur = :uid"
                )->execute([
                    ':poids'  => ($data['poids']  ?? '') !== '' ? $data['poids']  : null,
                    ':taille' => ($data['taille'] ?? '') !== '' ? $data['taille'] : null,
                    ':uid'    => $userId,
                ]);
            }
        }
    }

    // ── updateSeuils (seuils glycémiques, appelé par ProfileController) ─
    public function updateSeuils(int $userId, float $glycMin, float $glycMax): void
    {
        $exists = $this->pdo->prepare(
            "SELECT 1 FROM PROFIL_MEDICAL WHERE id_utilisateur = :uid"
        );
        $exists->execute([':uid' => $userId]);

        if ($exists->fetchColumn()) {
            $this->pdo->prepare(
                "UPDATE PROFIL_MEDICAL
                 SET glycemie_min_jeun = :gmin, glycemie_max_jeun = :gmax,
                     date_mise_a_jour = CURDATE()
                 WHERE id_utilisateur = :uid"
            )->execute([':gmin' => $glycMin, ':gmax' => $glycMax, ':uid' => $userId]);
        } else {
            $this->pdo->prepare(
                "INSERT INTO PROFIL_MEDICAL (id_utilisateur, glycemie_min_jeun, glycemie_max_jeun)
                 VALUES (:uid, :gmin, :gmax)"
            )->execute([':uid' => $userId, ':gmin' => $glycMin, ':gmax' => $glycMax]);
        }
    }

    // ── updateUnite (unité glycémie, appelé par ProfileController) ──────
    public function updateUnite(int $userId, string $unite): void
    {
        $this->pdo->prepare(
            "UPDATE UTILISATEUR SET unite_glycemie = :unite WHERE id_utilisateur = :uid"
        )->execute([':unite' => $unite, ':uid' => $userId]);
    }

    // ── Vérification email unique (excludeId = soi-même lors d'une modif) ──
    public function emailExiste(string $email, int $excludeId = 0): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM UTILISATEUR
             WHERE email = :email AND id_utilisateur != :excludeId LIMIT 1"
        );
        $stmt->execute([':email' => $email, ':excludeId' => $excludeId]);
        return (bool)$stmt->fetchColumn();
    }

    // ── Création de compte (inscription) ──────────────────────
    /** @return int|false  id_utilisateur créé, ou false si email existant / erreur SQL */
    public function creerCompte(array $data): int|false
    {
        if ($this->emailExiste($data['email'])) {
            return false;
        }

        $age = null;
        if (!empty($data['date_naissance'])) {
            $age = (new DateTime($data['date_naissance']))->diff(new DateTime())->y;
        }

        try {
            $this->pdo->beginTransaction();

            $this->pdo->prepare(
                "INSERT INTO UTILISATEUR (email, mot_de_passe_hash, prenom, nom, age, sexe)
                 VALUES (:email, :hash, :prenom, :nom, :age, :sexe)"
            )->execute([
                ':email'  => $data['email'],
                ':hash'   => password_hash($data['password'], PASSWORD_BCRYPT),
                ':prenom' => $data['prenom'],
                ':nom'    => $data['nom'] ?? '',
                ':age'    => $age,
                ':sexe'   => $this->mapSexe($data['sexe'] ?? ''),
            ]);
            $idUtilisateur = (int)$this->pdo->lastInsertId();

            $this->pdo->prepare(
                "INSERT INTO PROFIL_MEDICAL
                    (id_utilisateur, poids_kg, taille_cm, type_diabete,
                     hba1c_cible, glycemie_min_jeun, glycemie_max_jeun)
                 VALUES (:uid, :poids, :taille, :type, :hba1c, :gmin, :gmax)"
            )->execute([
                ':uid'    => $idUtilisateur,
                ':poids'  => ($data['poids']  ?? '') !== '' ? $data['poids']  : null,
                ':taille' => ($data['taille'] ?? '') !== '' ? $data['taille'] : null,
                ':type'   => $this->mapTypeDiabete($data['type_diabete'] ?? ''),
                ':hba1c'  => $data['hba1c']    ?? null,
                ':gmin'   => $data['glyc_min'] ?? null,
                ':gmax'   => $data['glyc_max'] ?? null,
            ]);

            $this->pdo->commit();
            return $idUtilisateur;

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log('creerCompte failed: ' . $e->getMessage());
            return false;
        }
    }

    private function mapSexe(string $code): string
    {
        return match ($code) {
            'f', 'femme'  => 'femme',
            'm', 'homme'  => 'homme',
            default       => 'autre',
        };
    }

    private function mapTypeDiabete(string $code): string
    {
        return match ($code) {
            'type1'        => 'type1',
            'type2'        => 'type2',
            'gesta', 'gestationnel' => 'gestationnel',
            default        => 'autre',
        };
    }
}
