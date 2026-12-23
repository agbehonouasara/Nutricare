<?php
// [M] Modèle — Authentification utilisateur
class user_models
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Vérifie les identifiants et retourne l'utilisateur ou false.
     * Récupère par email, puis vérifie le hash avec password_verify().
     */
    public function checkLogin(string $email, string $password): array|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT id_utilisateur, prenom, email, mot_de_passe_hash
             FROM UTILISATEUR
             WHERE email = :email
             LIMIT 1"
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['mot_de_passe_hash'])) {
            unset($user['mot_de_passe_hash']);
            return $user;
        }

        return false;
    }
}
