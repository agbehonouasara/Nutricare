<?php
// [C] Contrôleur — Module Nutrition
require_once __DIR__ . '/../models/nutrition_models.php';

class NutritionController
{
    private NutritionModels $model;
    private int $userId;

    public function __construct(PDO $pdo, int $userId)
    {
        $this->model  = new NutritionModels($pdo);
        $this->userId = $userId;
    }

    // ── Dispatcher principal ─────────────────────────────────────────────────

    public function index(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost();
            return;
        }
        $this->showEcranPrincipal();
    }

    public function formulaire(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handleFormPost();
            return;
        }
        $this->showFormulaire();
    }

    // ── Écran principal ──────────────────────────────────────────────────────

    private function showEcranPrincipal(): void
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }

        $repas    = $this->model->getRepasDuJour($this->userId, $date);
        $totaux   = $this->model->getTotauxJour($this->userId, $date);
        $sucreMax = $this->model->getSucreMax($this->userId);
        $alerteSucre = $sucreMax !== null && $totaux['total_sucre'] > $sucreMax;

        $success     = $_SESSION['nutrition_success'] ?? null;
        $error       = $_SESSION['nutrition_error']   ?? null;
        unset($_SESSION['nutrition_success'], $_SESSION['nutrition_error']);

        $csrfToken   = $this->csrfToken();
        $utilisateur = $_SESSION['utilisateur'] ?? [];

        require __DIR__ . '/../pages/nutrition.php';
    }

    // ── Formulaire ajout / modification ─────────────────────────────────────

    private function showFormulaire(): void
    {
        $editId    = isset($_GET['edit']) ? (int)$_GET['edit'] : null;
        $repasEdit = null;

        if ($editId !== null) {
            $repasEdit = $this->model->getRepas($editId, $this->userId);
            if ($repasEdit === null) {
                header('Location: ?page=nutrition');
                exit;
            }
        }

        // Recherche d'aliments
        $q        = trim($_GET['q'] ?? '');
        $resultats = [];
        if ($q !== '') {
            $resultats = $this->model->rechercherAliments($q);
        }

        $aliment     = null;
        $aliment_id  = (int)($_GET['aliment_id'] ?? $repasEdit['id_aliment'] ?? 0);
        if ($aliment_id > 0) {
            $aliment = $this->model->getAliment($aliment_id);
        }

        $errors      = $_SESSION['nutrition_form_errors'] ?? [];
        $old         = $_SESSION['nutrition_form_old']    ?? [];
        unset($_SESSION['nutrition_form_errors'], $_SESSION['nutrition_form_old']);

        $csrfToken   = $this->csrfToken();
        $utilisateur = $_SESSION['utilisateur'] ?? [];

        require __DIR__ . '/../pages/nutrition_form.php';
    }

    // ── Gestion POST écran principal (suppression) ───────────────────────────

    private function handlePost(): void
    {
        if (!$this->csrfValide()) {
            $_SESSION['nutrition_error'] = 'Session expirée, réessayez.';
            header('Location: ?page=nutrition');
            exit;
        }

        $action = $_POST['action'] ?? '';

        if ($action === 'supprimer') {
            $id = (int)($_POST['id_repas'] ?? 0);
            if ($id > 0) {
                $this->model->supprimerRepas($id, $this->userId);
                $_SESSION['nutrition_success'] = 'Repas supprimé.';
            }
        }

        $date = $_POST['date'] ?? date('Y-m-d');
        header('Location: ?page=nutrition&date=' . urlencode($date));
        exit;
    }

    // ── Gestion POST formulaire (ajout / modification) ───────────────────────

    private function handleFormPost(): void
    {
        if (!$this->csrfValide()) {
            $_SESSION['nutrition_error'] = 'Session expirée, réessayez.';
            header('Location: ?page=nutrition-form');
            exit;
        }

        $action   = $_POST['action'] ?? 'save';
        $editId   = isset($_POST['edit_id']) ? (int)$_POST['edit_id'] : null;

        $data = [
            'id_aliment'  => trim($_POST['id_aliment']  ?? ''),
            'quantite_g'  => trim($_POST['quantite_g']  ?? ''),
            'type_repas'  => trim($_POST['type_repas']  ?? ''),
            'heure_repas' => trim($_POST['heure_repas'] ?? ''),
            'date_repas'  => trim($_POST['date_repas']  ?? date('Y-m-d')),
            'note'        => trim($_POST['note']         ?? ''),
        ];

        $errors = $this->valider($data);

        if (!empty($errors)) {
            $_SESSION['nutrition_form_errors'] = $errors;
            $_SESSION['nutrition_form_old']    = $_POST;
            $url = $editId ? "?page=nutrition-form&edit={$editId}" : '?page=nutrition-form';
            header('Location: ' . $url);
            exit;
        }

        try {
            if ($editId !== null && $action === 'update') {
                $this->model->modifierRepas($editId, $this->userId, $data);
                $_SESSION['nutrition_success'] = 'Repas modifié.';
            } else {
                $this->model->ajouterRepas($this->userId, $data);
                $_SESSION['nutrition_success'] = 'Repas enregistré.';
            }
        } catch (RuntimeException $e) {
            $_SESSION['nutrition_error'] = $e->getMessage();
        }

        header('Location: ?page=nutrition&date=' . urlencode($data['date_repas']));
        exit;
    }

    // ── Validation ───────────────────────────────────────────────────────────

    private function valider(array $data): array
    {
        $errors = [];

        if (empty($data['id_aliment']) || !ctype_digit($data['id_aliment'])) {
            $errors['id_aliment'] = 'Veuillez sélectionner un aliment.';
        }
        $qte = (float)$data['quantite_g'];
        if ($data['quantite_g'] === '' || !is_numeric($data['quantite_g']) || $qte <= 0 || $qte > 5000) {
            $errors['quantite_g'] = 'Quantité invalide (1–5000 g).';
        }
        $typesValides = ['petit_dejeuner', 'dejeuner', 'diner', 'collation'];
        if (!in_array($data['type_repas'], $typesValides, true)) {
            $errors['type_repas'] = 'Type de repas invalide.';
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $data['heure_repas'])) {
            $errors['heure_repas'] = 'Heure invalide (HH:MM).';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['date_repas'])) {
            $errors['date_repas'] = 'Date invalide.';
        }

        return $errors;
    }

    // ── Utilitaires ──────────────────────────────────────────────────────────

    private function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    private function csrfValide(): bool
    {
        return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
    }
}
