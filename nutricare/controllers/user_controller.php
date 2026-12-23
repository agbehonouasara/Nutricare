<?php
// [C] Contrôleur — Profil utilisateur : lecture et mise à jour
require_once __DIR__ . '/../models/user.php';

class UserController
{
    private User $model;
    private int  $userId;

    public function __construct(PDO $pdo)
    {
        $this->model  = new User($pdo);
        $this->userId = (int)($_SESSION['utilisateur']['id_utilisateur'] ?? 0);
    }

    public function collectData(): array
    {
        $succes  = null;
        $errors  = [];
        $profil  = $this->model->getProfil($this->userId);
        $utilisateur = $_SESSION['utilisateur'] ?? [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // ── Changement de mot de passe ──────────────────────
            if (isset($_POST['action']) && $_POST['action'] === 'password') {
                $ancien  = $_POST['ancien_mdp']   ?? '';
                $nouveau = $_POST['nouveau_mdp']  ?? '';
                $confirm = $_POST['confirm_mdp']  ?? '';

                if ($nouveau !== $confirm) {
                    $errors['password'] = 'Les nouveaux mots de passe ne correspondent pas.';
                } else {
                    $result = $this->model->updateMotDePasse($this->userId, $ancien, $nouveau);
                    if ($result === true) {
                        $succes = 'Mot de passe mis à jour.';
                    } else {
                        $errors['password'] = $result;
                    }
                }

            // ── Mise à jour du profil ────────────────────────────
            } else {
                $data = [
                    'prenom'                  => trim($_POST['prenom']     ?? ''),
                    'nom'                     => trim($_POST['nom']        ?? ''),
                    'sexe'                    => $_POST['sexe']            ?? '',
                    'unite_glycemie'          => $_POST['unite_glycemie']  ?? 'mg/dL',
                    'poids_kg'                => $_POST['poids_kg']        ?? '',
                    'taille_cm'               => $_POST['taille_cm']       ?? '',
                    'type_diabete'            => $_POST['type_diabete']    ?? 'autre',
                    'hba1c_cible'             => $_POST['hba1c_cible']     ?? '',
                    'glycemie_min_jeun'       => $_POST['glycemie_min_jeun']       ?? '',
                    'glycemie_max_jeun'       => $_POST['glycemie_max_jeun']       ?? '',
                    'glycemie_min_postrepas'  => $_POST['glycemie_min_postrepas']  ?? '',
                    'glycemie_max_postrepas'  => $_POST['glycemie_max_postrepas']  ?? '',
                ];

                if (empty($data['prenom'])) $errors['prenom'] = 'Le prénom est requis.';

                if (empty($errors)) {
                    if ($this->model->updateProfil($this->userId, $data)) {
                        // Rafraîchit prenom en session pour la sidebar
                        $_SESSION['utilisateur']['prenom'] = $data['prenom'];
                        $succes = 'Profil mis à jour avec succès.';
                        $profil = $this->model->getProfil($this->userId);
                        $utilisateur = $_SESSION['utilisateur'];
                    } else {
                        $errors['global'] = 'Une erreur est survenue. Réessayez.';
                    }
                }
            }
        }

        return compact('profil', 'succes', 'errors', 'utilisateur');
    }
}
