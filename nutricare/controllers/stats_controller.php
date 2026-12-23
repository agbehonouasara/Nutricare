<?php
// [C] Contrôleur — Statistiques & Rapports
require_once __DIR__ . '/../models/stats_models.php';

class StatsController
{
    private StatsModel $model;
    private int $userId;

    public function __construct(PDO $pdo)
    {
        $this->model  = new StatsModel($pdo);
        $this->userId = (int)($_SESSION['utilisateur']['id_utilisateur'] ?? 0);
    }

    public function collectData(): array
    {
        $glycemie7j = $this->model->getGlycemie7Jours($this->userId);
        $statsHebdo = $this->model->getStatsHebdo($this->userId);
        $hba1cTrend = $this->model->getHbA1cTrend($this->userId);
        $utilisateur = $_SESSION['utilisateur'] ?? [];

        return compact('glycemie7j', 'statsHebdo', 'hba1cTrend', 'utilisateur');
    }
}
