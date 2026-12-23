<?php
// ── Bootstrap ────────────────────────────────────────────────
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../controllers/glycemia_controller.php';

$userId = (int)($_SESSION['utilisateur']['id_utilisateur'] ?? 0);
$ctrl   = new GlycemiaController($pdo, $userId);
extract($ctrl->collectHistorique());

// Libellés des filtres
$filtres = [
    'aujourd_hui' => "Aujourd'hui",
    '7j'          => '7 derniers jours',
    '30j'         => '30 derniers jours',
    '90j'         => '3 derniers mois',
    'tout'        => 'Tout l\'historique',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare+ — Journal glycémique</title>
    <link rel="stylesheet" href="assets/css/glycemie.css">
</head>
<body>

<?php $pageActive = 'glycemia'; require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="main">

    <!-- En-tête -->
    <header class="la_bar">
        <div>
            <h1 class="la_bar_title">Journal glycémique</h1>
            <p class="la_bar_subtitle"><?= $filtres[$periode] ?? '7 derniers jours' ?> — <?= $stats['nb'] ?> mesure<?= $stats['nb'] !== 1 ? 's' : '' ?></p>
        </div>
        <div class="la_bar_actions">
            <!-- Filtres période -->
            <div class="btn-group" style="border-radius:var(--radius-sm);">
                <?php foreach ($filtres as $val => $label): ?>
                <a href="?page=glycemia-history&periode=<?= $val ?>"
                   class="btn-group_label <?= $periode === $val ? 'btn-group_label--active' : '' ?>"
                   style="padding:7px 12px;text-decoration:none;display:inline-block;<?= $periode === $val ? 'background:var(--green-main);color:#fff;font-weight:500;' : '' ?>">
                    <?= $label ?>
                </a>
                <?php endforeach; ?>
            </div>
            <a href="?page=glycemia-history&periode=<?= urlencode($periode) ?>&action=export-csv"
               class="btn btn--outline">⬇ Export CSV</a>
            <a href="?page=glycemia" class="btn btn--primary">+ Nouvelle mesure</a>
        </div>
    </header>

    <!-- Cards statistiques -->
    <?php if ($stats['nb'] > 0): ?>
    <section class="grid">
        <div class="card">
            <div class="card_label">Moyenne</div>
            <div class="card_value card_value--primary">
                <?= $stats['moyenne'] ?> <span class="card_unit">mg/dL</span>
            </div>
        </div>
        <div class="card">
            <div class="card_label">Dans la cible</div>
            <div class="card_value card_value--primary">
                <?= $stats['pct_cible'] ?> <span class="card_unit">%</span>
            </div>
        </div>
        <div class="card">
            <div class="card_label">Min / Max</div>
            <div class="card_value" style="font-size:20px;">
                <span class="card_low"><?= $stats['min'] ?></span>
                <span class="card_sep">/</span>
                <span class="card_high"><?= $stats['max'] ?></span>
                <span class="card_unit">mg/dL</span>
            </div>
        </div>
        <div class="card">
            <div class="card_label">Statuts</div>
            <div style="display:flex;flex-direction:column;gap:4px;margin-top:4px;font-size:12px;">
                <span><span class="legend_dot legend_dot_normal"></span> Normal : <strong><?= $stats['nb_normal'] ?></strong></span>
                <span><span class="legend_dot legend_dot_eleve"></span> Élevé : <strong><?= $stats['nb_eleve'] ?></strong></span>
                <span><span class="legend_dot legend_dot_bas"></span> Bas : <strong><?= $stats['nb_bas'] ?></strong></span>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Tableau complet -->
    <div class="card">
        <div class="card_header">
            <span class="card_title">Toutes les mesures</span>
            <span class="card_meta">Cible : <?= (int)$cibleMin ?>–<?= (int)$cibleMax ?> mg/dL</span>
        </div>
        <div class="card_body card_body--no-pad">
            <?php if (empty($mesures)): ?>
                <div class="empty_state">
                    <p>Aucune mesure sur cette période.</p>
                    <a href="?page=glycemia" class="btn btn--primary">Ajouter une mesure</a>
                </div>
            <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Heure</th>
                        <th>Valeur</th>
                        <th>Contexte</th>
                        <th>Statut</th>
                        <th>Conseil</th>
                        <th>Notes</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $dateAffiches = [];
                    foreach ($mesures as $m):
                        $dateKey = $m['date'];
                        $nouvDate = !in_array($dateKey, $dateAffiches);
                        $dateAffiches[] = $dateKey;
                    ?>
                    <?php if ($nouvDate): ?>
                    <tr style="background:var(--green-pale);">
                        <td colspan="8" style="font-weight:500;font-size:12px;color:var(--green-mid);padding:6px 16px;">
                            <?= dateFr('l d F Y', $dateKey) ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <tr class="<?= ($m['alerte_urgente'] ?? false) ? 'row-urgente' : '' ?>">
                        <td style="color:var(--text-hint);font-size:12px;"><?= date('d/m', strtotime($m['date'])) ?></td>
                        <td><?= htmlspecialchars($m['heure']) ?></td>
                        <td>
                            <strong class="valeur valeur--<?= htmlspecialchars($m['statut_code'] ?? 'normal') ?>">
                                <?= htmlspecialchars($m['valeur']) ?> mg/dL
                            </strong>
                        </td>
                        <td><?= htmlspecialchars($m['contexte'] ?? '—') ?></td>
                        <td>
                            <span class="badge badge--<?= htmlspecialchars($m['statut_code'] ?? 'normal') ?>">
                                <?= htmlspecialchars($m['statut_label'] ?? '—') ?>
                            </span>
                        </td>
                        <td style="font-size:12px;color:var(--text-muted);max-width:180px;">
                            <?= htmlspecialchars($m['message_conseil'] ?? '') ?>
                        </td>
                        <td style="font-size:12px;color:var(--text-muted);">
                            <?= htmlspecialchars($m['notes'] ?? '') ?>
                        </td>
                        <td>
                            <form method="POST" action="?page=glycemia-history&periode=<?= urlencode($periode) ?>"
                                  onsubmit="return confirm('Supprimer cette mesure ?')">
                                <input type="hidden" name="supprimer_id" value="<?= (int)$m['id'] ?>">
                                <button type="submit" class="btn btn--sm"
                                        style="background:#fdf2f1;color:var(--error);border:1px solid #f3d2cd;">
                                    Supprimer
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

</main>

<style>
.btn-group_label--active { color: #fff !important; }
.row-urgente td { background: #fff5f5; }
.legend_dot { display:inline-block; width:8px; height:8px; border-radius:50%; margin-right:4px; }
.legend_dot_normal { background: var(--col-normal); }
.legend_dot_eleve  { background: var(--col-eleve); }
.legend_dot_bas    { background: var(--col-bas); }
</style>

</body>
</html>
