<?php
// [C] Contrôleur — Connexion
require_once __DIR__ . '/../models/user_models.php';

class Login_controller
{
    private user_models $model;

    public function __construct(PDO $pdo)
    {
        $this->model = new user_models($pdo);
    }

    public function index(): void
    {
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $mail     = trim($_POST['mail']     ?? '');
            $password = trim($_POST['password'] ?? '');

            $user = $this->model->checkLogin($mail, $password);

            if ($user) {
                $_SESSION['utilisateur'] = $user;
                header('Location: ?page=dashboard');
                exit;
            }

            $error = 'Adresse e-mail ou mot de passe incorrect.';
        }

        require __DIR__ . '/../pages/login_view.php';
    }
}
