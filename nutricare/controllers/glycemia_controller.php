<?php
// [C] Contrôleur — Glycémie : données du tableau de bord, CRUD mesures, export CSV.
require_once __DIR__ . '/../models/glycemia_models.php';

class GlycemiaController
{
    private Glycemie $model;
    private Rappel   $rappelModel;
    private int      $userId;

    public function __construct(PDO $pdo, int $userId)
    {
        $this->model       = new Glycemie($pdo);
        $this->rappelModel = new Rappel($pdo);
        $this->userId      = $userId;
    }

    /**
     * Collecte toutes les données nécessaires à la vue et renvoie un tableau
     * de variables prêtes à être extraites (extract()) dans glycemia.php.
     * Gère aussi les soumissions POST (enregistrer / modifier une mesure).
     */
    public function collectData(): array
    {
        // ── Gestion des actions POST ─────────────────────────────
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost();
            // handlePost() redirige ou continue selon l'action
        }

        // ── Export CSV ───────────────────────────────────────────
        if (isset($_GET['action']) && $_GET['action'] === 'export-csv') {
            $this->exportCsv();
        }

        // ── Collecte des données ─────────────────────────────────
        $mesures     = $this->model->getMesuresDuJour($this->userId);
        $statsDuJour = $this->model->getStatsDuJour($this->userId);
        $alertCible  = $statsDuJour['moyenne'] !== null && $statsDuJour['moyenne'] > 120;

        $rappels        = $this->rappelModel->getRappelsDuJour($this->userId);
        $prochainRappel = $this->rappelModel->getProchainRappel($this->userId);
        $bilan7jours    = $this->model->getBilan7Jours($this->userId);

        [$cibleMin, $cibleMax] = $this->model->getCibles($this->userId);

        $utilisateur     = $_SESSION['utilisateur'] ?? [];
        $alertMedicament = false; // sera vrai quand le module médicaments l'alimentera

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $csrfToken = $_SESSION['csrf_token'];

        return compact(
            'mesures', 'statsDuJour', 'alertCible',
            'rappels', 'prochainRappel', 'bilan7jours',
            'cibleMin', 'cibleMax',
            'utilisateur', 'csrfToken', 'alertMedicament'
        );
    }

    // ── Traitement des formulaires POST ───────────────────────────
    private function handlePost(): void
    {
        // Vérification CSRF
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            http_response_code(403);
            exit('Token CSRF invalide.');
        }

        $valeur      = (int)($_POST['valeur']      ?? 0);
        $contexte    = trim($_POST['contexte']     ?? '');
        $heure       = trim($_POST['heure']        ?? date('H:i'));
        $notes       = trim($_POST['notes']        ?? '');
        $idMesure    = (int)($_POST['id_mesure']   ?? 0);

        // Mapping contexte label → contexte_code
        $codes = [
            'À jeun'     => 'JEJUN',
            'Post-repas' => 'POST_REPAS',
            'Sport'      => 'AUTRE',
        ];
        $contexteCode = $codes[$contexte] ?? 'AUTRE';

        if ($valeur >= 20 && $valeur <= 600) {
            if ($idMesure > 0) {
                $this->model->modifierMesure(
                    $idMesure, $this->userId,
                    $valeur, $contexte, $contexteCode, $heure, $notes
                );
            } else {
                $this->model->ajouterMesure(
                    $this->userId, $valeur, $contexte, $contexteCode, $heure, $notes
                );
            }
        }

        // Renouvelle le token CSRF après chaque action
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        header('Location: ?page=glycemia');
        exit;
    }

    // ── Formulaire ajout / modification ──────────────────────────
    public function collectFormData(): array
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $csrfToken     = $_SESSION['csrf_token'];
        $utilisateur   = $_SESSION['utilisateur'] ?? [];
        $errors        = [];
        $succes        = null;
        $mesureExist   = null;
        $estModif      = false;

        // Pré-remplissage en mode modification (?id=X)
        $idMesure = (int)($_GET['id'] ?? 0);
        if ($idMesure > 0) {
            $mesureExist = $this->model->getMesureById($idMesure, $this->userId);
            $estModif    = $mesureExist !== null;
        }

        // Traitement POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
                http_response_code(403);
                exit('Token CSRF invalide.');
            }

            $valeur   = (int)($_POST['valeur']    ?? 0);
            $contexte = trim($_POST['contexte']   ?? '');
            $heure    = trim($_POST['heure']      ?? date('H:i'));
            $notes    = trim($_POST['notes']      ?? '');
            $editId   = (int)($_POST['id_mesure'] ?? 0);

            $codes = ['À jeun' => 'JEJUN', 'Post-repas' => 'POST_REPAS', 'Sport' => 'AUTRE'];
            $contexteCode = $codes[$contexte] ?? 'AUTRE';

            if ($valeur < 20 || $valeur > 600) {
                $errors['valeur'] = 'Valeur invalide (20–600 mg/dL).';
            }
            if (empty($contexte)) {
                $errors['contexte'] = 'Veuillez sélectionner un contexte.';
            }

            if (empty($errors)) {
                if ($editId > 0) {
                    $this->model->modifierMesure($editId, $this->userId, $valeur, $contexte, $contexteCode, $heure, $notes);
                } else {
                    $this->model->ajouterMesure($this->userId, $valeur, $contexte, $contexteCode, $heure, $notes);
                }
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ?page=glycemia');
                exit;
            }

            // Repopulation en cas d'erreur
            $mesureExist = ['id' => $editId, 'valeur' => $valeur, 'contexte' => $contexte,
                            'heure' => $heure, 'notes' => $notes];
            $estModif    = $editId > 0;
        }

        return compact('mesureExist', 'estModif', 'errors', 'succes', 'csrfToken', 'utilisateur');
    }

    // ── Historique — données pour glycemia_history.php ───────────
    public function collectHistorique(): array
    {
        $periode = $_GET['periode'] ?? '7j';

        // Export CSV filtré sur la même période
        if (isset($_GET['action']) && $_GET['action'] === 'export-csv') {
            $this->exportCsvHistorique($periode);
        }

        // Suppression d'une mesure
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer_id'])) {
            $this->model->supprimerMesure((int)$_POST['supprimer_id'], $this->userId);
            header('Location: ?page=glycemia-history&periode=' . urlencode($periode));
            exit;
        }

        [$cibleMin, $cibleMax] = $this->model->getCibles($this->userId);
        $mesures     = $this->model->getMesuresHistorique($this->userId, $periode);
        $stats       = $this->model->computeStats($mesures, $cibleMin, $cibleMax);
        $utilisateur = $_SESSION['utilisateur'] ?? [];

        return compact('mesures', 'stats', 'periode', 'cibleMin', 'cibleMax', 'utilisateur');
    }

    private function exportCsvHistorique(string $periode): void
    {
        $mesures = $this->model->getMesuresHistorique($this->userId, $periode);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="glycemie_historique_' . date('Ymd') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Date', 'Heure', 'Valeur (mg/dL)', 'Contexte', 'Statut', 'Conseil', 'Notes'], ';');
        foreach ($mesures as $m) {
            fputcsv($out, [
                $m['date'], $m['heure'], $m['valeur'],
                $m['contexte'], $m['statut_label'],
                $m['message_conseil'], $m['notes'],
            ], ';');
        }
        fclose($out);
        exit;
    }

    // ── Export CSV ────────────────────────────────────────────────
    public function exportCsv(): void
    {
        $lignes = $this->model->getMesuresPourExport($this->userId);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="glycemie_export_' . date('Ymd') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Date', 'Heure', 'Valeur (mg/dL)', 'Contexte', 'Statut', 'Notes'], ';');
        foreach ($lignes as $l) {
            fputcsv($out, $l, ';');
        }
        fclose($out);
        exit;
    }
}
