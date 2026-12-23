<?php
// ── Bootstrap : connexion BDD + contrôleur ──────────────────
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../controllers/medicament_controller.php';

$ctrl = new MedicamentController($pdo);
extract($ctrl->collectData());
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare+ — Médicaments</title>
    <link rel="stylesheet" href="assets/css/medicament.css">
</head>
<body>

<?php $pageActive = 'medications'; require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="main">

    <!-- En-tête -->
    <header class="la_bar">
        <div>
            <h1 class="la_bar_title">Médicaments</h1>
            <p class="la_bar_subtitle">Suivi quotidien — <?= dateFr('l d F Y') ?></p>
        </div>
        <div class="la_bar_actions">
            <a href="?page=medications-form" class="btn btn--primary">+ Ajouter un médicament</a>
            <a href="?page=medications-history" class="btn btn--outline">Historique</a>
        </div>
    </header>

    <!-- Cards observance 7 jours -->
    <section class="grid">
        <div class="card">
            <div class="card_label">Prises (7 j)</div>
            <div class="card_value card_value--primary"><?= $observance['prises'] ?></div>
        </div>
        <div class="card">
            <div class="card_label">Manquées (7 j)</div>
            <div class="card_value card_value--bas"><?= $observance['manquees'] ?></div>
        </div>
        <div class="card">
            <div class="card_label">Taux observance</div>
            <div class="card_value card_value--primary">
                <?= $observance['taux'] !== null ? $observance['taux'] . ' %' : '—' ?>
            </div>
        </div>
        <div class="card">
            <div class="card_label">Médicaments actifs</div>
            <div class="card_value"><?= count($medicaments) ?></div>
        </div>
    </section>

    <!-- Doses du jour -->
    <div class="card">
        <div class="card_header">
            <span class="card_title">Doses du jour — <?= dateFr('d F Y') ?></span>
        </div>
        <div class="card_body card_body--no-pad">
            <?php if (empty($doses)): ?>
                <div class="empty_state">
                    <p>Aucune dose prévue aujourd'hui.</p>
                    <a href="?page=medications-form" class="btn btn--primary">Ajouter un médicament</a>
                </div>
            <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Médicament</th>
                        <th>Dosage</th>
                        <th>Heure prévue</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($doses as $dose): ?>
                    <tr>
                        <td><?= htmlspecialchars($dose['nom']) ?></td>
                        <td><?= htmlspecialchars($dose['dose'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($dose['heure_prevue']) ?></td>
                        <td>
                            <span class="badge badge--<?= htmlspecialchars($dose['statut']) ?>">
                                <?= match($dose['statut']) {
                                    'pris'      => 'Pris',
                                    'reporte'   => 'Reporté',
                                    'manque'    => 'Manqué',
                                    default     => 'En attente',
                                } ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($dose['statut'] !== 'pris'): ?>
                            <form method="POST" style="display:inline-flex;gap:6px;">
                                <input type="hidden" name="dose_id" value="<?= (int)$dose['id'] ?>">
                                <button name="prendre" class="btn btn--sm btn--primary">Prendre</button>
                                <button name="reporter" class="btn btn--sm btn--outline">Reporter 15 min</button>
                            </form>
                            <?php else: ?>
                            <span class="badge badge--pris">✓</span>
                            <?php endif; ?>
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
