<?php
// ── Bootstrap ────────────────────────────────────────────────
require_once __DIR__ . '/../includes/auth_guard.php';

if (!isset($doses)) {
    require_once __DIR__ . '/../config/db_connect.php';
    require_once __DIR__ . '/../controllers/medicament_controller.php';
    $ctrl = new MedicamentController($pdo);
    extract($ctrl->collectHistorique());
}

$filtres = [
    '7j'   => '7 derniers jours',
    '30j'  => '30 derniers jours',
    '90j'  => '3 derniers mois',
    'tout' => 'Tout l\'historique',
];

$statutLabels = [
    'pris'    => ['label' => 'Pris',       'css' => 'pris'],
    'manque'  => ['label' => 'Manqué',     'css' => 'manque'],
    'reporte' => ['label' => 'Reporté',    'css' => 'reporte'],
    'attente' => ['label' => 'En attente', 'css' => 'attente'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare+ — Historique médicaments</title>
    <link rel="stylesheet" href="assets/css/medicament.css">
    <style>
        .filters { display:flex; gap:6px; flex-wrap:wrap; }
        .filter-btn {
            padding:6px 14px; border-radius:20px; font-size:13px;
            text-decoration:none; border:1px solid var(--border,#e2e8f0);
            color:var(--text-muted,#64748b); background:#fff; cursor:pointer;
            transition:.15s;
        }
        .filter-btn:hover { background:var(--green-pale,#f0fdf4); }
        .filter-btn--active {
            background:var(--green-main,#1d9e75); color:#fff;
            border-color:var(--green-main,#1d9e75); font-weight:500;
        }
        .stat-taux {
            font-size:2rem; font-weight:700;
            color:var(--green-main,#1d9e75);
        }
        .badge { display:inline-block; padding:2px 10px; border-radius:12px; font-size:12px; font-weight:500; }
        .badge--pris    { background:#dcfce7; color:#166534; }
        .badge--manque  { background:#fdf2f1; color:#991b1b; }
        .badge--reporte { background:#fef9c3; color:#854d0e; }
        .badge--attente { background:#f1f5f9; color:#475569; }
        .date-row td { background:var(--green-pale,#f0fdf4); font-weight:500; font-size:12px; color:var(--green-mid,#16a34a); padding:6px 16px; }
        .empty-hist { padding:40px; text-align:center; color:var(--text-muted,#64748b); }
        .empty-hist p { margin-bottom:16px; font-size:15px; }
    </style>
</head>
<body>

<?php $pageActive = 'medications'; require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="main">

    <header class="la_bar">
        <div>
            <h1 class="la_bar_title">Historique médicaments</h1>
            <p class="la_bar_subtitle">
                <?= htmlspecialchars($filtres[$periode] ?? '7 derniers jours') ?>
                — <?= $stats['total'] ?> dose<?= $stats['total'] !== 1 ? 's' : '' ?>
            </p>
        </div>
        <div class="la_bar_actions">
            <a href="?page=medications" class="btn btn--outline">← Retour</a>
            <a href="?page=medications-form" class="btn btn--primary">+ Ajouter</a>
        </div>
    </header>

    <!-- Filtres période -->
    <div class="card" style="padding:14px 20px;">
        <div class="filters">
            <?php foreach ($filtres as $val => $label): ?>
            <a href="?page=medications-history&periode=<?= $val ?>"
               class="filter-btn <?= $periode === $val ? 'filter-btn--active' : '' ?>">
                <?= $label ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Cards statistiques -->
    <section class="grid">
        <div class="card">
            <div class="card_label">Taux d'observance</div>
            <div class="stat-taux">
                <?= $stats['taux'] !== null ? $stats['taux'] . ' %' : '—' ?>
            </div>
        </div>
        <div class="card">
            <div class="card_label">Prises</div>
            <div class="card_value card_value--primary"><?= $stats['prises'] ?></div>
        </div>
        <div class="card">
            <div class="card_label">Manquées</div>
            <div class="card_value card_value--bas"><?= $stats['manquees'] ?></div>
        </div>
        <div class="card">
            <div class="card_label">Reportées</div>
            <div class="card_value"><?= $stats['reportees'] ?></div>
        </div>
    </section>

    <!-- Tableau historique -->
    <div class="card">
        <div class="card_header">
            <span class="card_title">Détail des doses</span>
            <span class="card_meta"><?= htmlspecialchars($filtres[$periode] ?? '') ?></span>
        </div>
        <div class="card_body card_body--no-pad">
            <?php if (empty($doses)): ?>
                <div class="empty-hist">
                    <p>Aucune dose enregistrée sur cette période.</p>
                    <a href="?page=medications-form" class="btn btn--primary">Ajouter un médicament</a>
                </div>
            <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Médicament</th>
                        <th>Dosage</th>
                        <th>Heure prévue</th>
                        <th>Heure prise</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $datesCourantes = [];
                    foreach ($doses as $d):
                        $dateKey  = $d['date_prevue'];
                        $nouvDate = !in_array($dateKey, $datesCourantes);
                        if ($nouvDate) $datesCourantes[] = $dateKey;
                        $s = $statutLabels[$d['statut']] ?? ['label' => $d['statut'], 'css' => 'attente'];
                    ?>
                    <?php if ($nouvDate): ?>
                    <tr class="date-row">
                        <td colspan="6"><?= dateFr('l d F Y', $dateKey) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <td style="color:var(--text-hint,#94a3b8);font-size:12px;">
                            <?= date('d/m', strtotime($dateKey)) ?>
                        </td>
                        <td><strong><?= htmlspecialchars($d['nom']) ?></strong></td>
                        <td style="font-size:13px;color:var(--text-muted,#64748b);">
                            <?= htmlspecialchars($d['dosage'] ?? '—') ?>
                        </td>
                        <td><?= htmlspecialchars($d['heure_prevue']) ?></td>
                        <td style="font-size:13px;">
                            <?= $d['heure_prise'] ? htmlspecialchars($d['heure_prise']) : '<span style="color:var(--text-hint)">—</span>' ?>
                        </td>
                        <td>
                            <span class="badge badge--<?= $s['css'] ?>">
                                <?= $s['label'] ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

</main>

</body>
</html>
