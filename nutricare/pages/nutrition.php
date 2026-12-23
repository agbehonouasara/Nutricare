<?php
// [V] Vue — Écran principal Nutrition
// Si accédé directement (hors front controller), on redirige
if (basename($_SERVER['SCRIPT_NAME']) !== 'index.php') {
    header('Location: ../index.php?page=nutrition');
    exit;
}
// Variables : $date, $repas, $totaux, $sucreMax, $alerteSucre, $success, $error, $csrfToken
$date        ??= date('Y-m-d');
$repas       ??= [];
$totaux      ??= ['total_cal' => 0, 'total_gluc' => 0, 'total_sucre' => 0];
$alerteSucre ??= false;
$success     ??= null;
$error       ??= null;
$csrfToken   ??= '';
$sucreMax    ??= null;

$typeLabels = [
    'petit_dejeuner' => 'Petit-déjeuner',
    'dejeuner'       => 'Déjeuner',
    'diner'          => 'Dîner',
    'collation'      => 'Collation',
];

$feuColors = ['vert' => '#1d9e75', 'orange' => '#e67e22', 'rouge' => '#c0392b'];
$feuLabels = ['vert' => 'Faible', 'orange' => 'Moyen', 'rouge' => 'Élevé'];

// Navigation date
$datePrev = date('Y-m-d', strtotime($date . ' -1 day'));
$dateNext = date('Y-m-d', strtotime($date . ' +1 day'));
$estAujourdhui = ($date === date('Y-m-d'));

date_default_timezone_set('Europe/Paris');
$moisFr = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
$dateObj = new DateTime($date);
$dateAffichee = $dateObj->format('d') . ' ' . $moisFr[(int)$dateObj->format('n') - 1] . ' ' . $dateObj->format('Y');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nutrition — NutriCare+</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=Instrument+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/nutrition.css">
</head>
<body>

<?php $pageActive = 'nutrition'; require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="main">

    <header class="topbar">
        <div>
            <h1 class="topbar__title">Nutrition</h1>
            <p class="topbar__sub">Journal alimentaire et suivi des macros</p>
        </div>
        <a href="?page=nutrition-form&date=<?= urlencode($date) ?>" class="btn btn--primary">
            + Ajouter un repas
        </a>
    </header>

    <?php if ($success): ?>
        <div class="banner banner--success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="banner banner--error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($alerteSucre): ?>
        <div class="banner banner--warning">
            Alerte : sucre dépassé — <?= round($totaux['total_sucre'], 1) ?> g consommés
            <?php if ($sucreMax !== null): ?>(limite : <?= $sucreMax ?> g)<?php endif; ?>
            <form method="POST" action="?page=nutrition&date=<?= urlencode($date) ?>" style="display:inline">
                <input type="hidden" name="action" value="ignorer_alerte">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <button type="submit" class="banner__dismiss">Ignorer</button>
            </form>
        </div>
    <?php endif; ?>

    <!-- Navigation date -->
    <div class="date-nav">
        <a href="?page=nutrition&date=<?= urlencode($datePrev) ?>" class="date-nav__btn">&larr;</a>
        <span class="date-nav__label">
            <?= $estAujourdhui ? "Aujourd'hui — " : '' ?><?= htmlspecialchars($dateAffichee) ?>
        </span>
        <?php if (!$estAujourdhui): ?>
            <a href="?page=nutrition&date=<?= urlencode($dateNext) ?>" class="date-nav__btn">&rarr;</a>
        <?php else: ?>
            <span class="date-nav__btn date-nav__btn--off">&rarr;</span>
        <?php endif; ?>
    </div>

    <!-- Cartes macros -->
    <div class="macros-grid">
        <div class="macro-card">
            <div class="macro-card__label">Calories</div>
            <div class="macro-card__value"><?= round($totaux['total_cal'], 0) ?></div>
            <div class="macro-card__unit">kcal</div>
        </div>
        <div class="macro-card macro-card--green">
            <div class="macro-card__label">Glucides</div>
            <div class="macro-card__value"><?= round($totaux['total_gluc'], 1) ?></div>
            <div class="macro-card__unit">g</div>
        </div>
        <div class="macro-card <?= $alerteSucre ? 'macro-card--red' : 'macro-card--orange' ?>">
            <div class="macro-card__label">Sucre</div>
            <div class="macro-card__value"><?= round($totaux['total_sucre'], 1) ?></div>
            <div class="macro-card__unit">g <?php if ($sucreMax !== null): ?><small>/ <?= $sucreMax ?></small><?php endif; ?></div>
        </div>
    </div>

    <!-- Tableau des repas -->
    <section class="card">
        <div class="card__header">
            <h2 class="card__title">Repas du jour</h2>
            <span class="card__count"><?= count($repas) ?> repas</span>
        </div>

        <?php if (empty($repas)): ?>
            <div class="empty-state">
                <p>Aucun repas enregistré pour cette journée.</p>
                <a href="?page=nutrition-form&date=<?= urlencode($date) ?>" class="btn btn--outline">
                    + Ajouter un repas
                </a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Heure</th>
                            <th>Type</th>
                            <th>Aliment</th>
                            <th>Portion</th>
                            <th>Calories</th>
                            <th>Glucides</th>
                            <th>Sucre</th>
                            <th>IG</th>
                            <th>Feu</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($repas as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars(substr($r['heure_repas'], 0, 5)) ?></td>
                            <td><?= htmlspecialchars($typeLabels[$r['type_repas'] ?? ''] ?? '—') ?></td>
                            <td class="td--aliment">
                                <?= htmlspecialchars($r['aliment_nom'] ?? '—') ?>
                                <?php if (!empty($r['categorie'])): ?>
                                    <small class="td__cat"><?= htmlspecialchars($r['categorie']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= ($r['quantite_g'] ?? null) !== null ? htmlspecialchars($r['quantite_g']) . ' g' : '—' ?></td>
                            <td><?= round($r['total_calories']  ?? 0, 1) ?> kcal</td>
                            <td><?= round($r['total_glucides_g'] ?? 0, 1) ?> g</td>
                            <td><?= round($r['total_sucre_g']   ?? 0, 1) ?> g</td>
                            <td><?= ($r['indice_glycemique'] ?? null) !== null ? htmlspecialchars($r['indice_glycemique']) : '—' ?></td>
                            <td>
                                <?php $feu = $r['score_feu'] ?? $r['aliment_feu'] ?? null; ?>
                                <?php if ($feu): ?>
                                    <span class="feu feu--<?= htmlspecialchars($feu) ?>"
                                          title="<?= htmlspecialchars($feuLabels[$feu] ?? $feu) ?>"></span>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                            <td class="td--actions">
                                <a href="?page=nutrition-form&edit=<?= (int)$r['id_repas'] ?>" class="btn btn--sm btn--outline">Modifier</a>
                                <form method="POST" action="?page=nutrition"
                                      onsubmit="return confirm('Supprimer ce repas ?')">
                                    <input type="hidden" name="action"     value="supprimer">
                                    <input type="hidden" name="id_repas"   value="<?= (int)$r['id_repas'] ?>">
                                    <input type="hidden" name="date"       value="<?= htmlspecialchars($date) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                    <button type="submit" class="btn btn--sm btn--danger">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

</main>
</body>
</html>
