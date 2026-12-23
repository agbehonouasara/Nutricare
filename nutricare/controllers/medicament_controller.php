<?php
// [C] Contrôleur — Médicaments : tableau de bord, ajout, actions (pris/reporter)
require_once __DIR__ . '/../models/medicament_models.php';

class MedicamentController
{
    private MedicamentModel $model;
    private int $userId;

    public function __construct(PDO $pdo)
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $this->model  = new MedicamentModel($pdo);
        $this->userId = (int)($_SESSION['utilisateur']['id_utilisateur'] ?? 0);
    }

    // ── Collecte données (pattern identique à GlycemiaController) ─
    public function collectData(): array
    {
        // Actions POST (marquer pris / reporter)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $doseId = (int)($_POST['dose_id'] ?? 0);
            if (isset($_POST['prendre']) && $doseId) {
                $this->model->marquerCommePris($doseId);
            }
            if (isset($_POST['reporter']) && $doseId) {
                $this->model->reporterDose($doseId, 15);
            }
            header('Location: ?page=medications');
            exit;
        }

        $this->model->genererDosesJournalieres($this->userId);

        $medicaments = $this->model->getMedicamentsByUser($this->userId);
        $doses       = $this->model->getDosesDuJour($this->userId);
        $observance  = $this->model->getTauxObservance($this->userId, 7);
        $utilisateur = $_SESSION['utilisateur'] ?? [];

        return compact('medicaments', 'doses', 'observance', 'utilisateur');
    }

    // ── Historique observance ──────────────────────────────────
    public function collectHistorique(): array
    {
        $periode     = $_GET['periode'] ?? '7j';
        $doses       = $this->model->getHistoriqueParPeriode($this->userId, $periode);
        $stats       = $this->model->getStatsParPeriode($this->userId, $periode);
        $utilisateur = $_SESSION['utilisateur'] ?? [];
        return compact('doses', 'stats', 'periode', 'utilisateur');
    }

    // ── Formulaire ajout médicament ────────────────────────────
    public function form(): void
    {
        $errors      = [];
        $utilisateur = $_SESSION['utilisateur'] ?? [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom      = trim($_POST['nom']       ?? '');
            $dosage   = trim($_POST['dosage']    ?? '');
            $freq     = trim($_POST['frequence'] ?? '');
            $heure    = $_POST['heure']           ?? '';
            $moment   = $_POST['moment']          ?? 'autre';

            if (empty($nom))   $errors['nom']   = 'Le nom du médicament est requis.';
            if (empty($heure)) $errors['heure'] = 'L\'heure de prise est requise.';

            if (empty($errors)) {
                $this->model->ajouterMedicament($this->userId, compact('nom', 'dosage', 'freq', 'heure', 'moment'));
                header('Location: ?page=medications');
                exit;
            }
        }

        require __DIR__ . '/../pages/medications_form.php';
    }
}
