<?php
// ── Bootstrap : connexion BDD + contrôleur ──────────────────
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../controllers/stats_controller.php';

$ctrl = new StatsController($pdo);
extract($ctrl->collectData());
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare+ — Statistiques</title>
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>

<?php $pageActive = 'stats'; require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="main">

    <header class="la_bar">
        <div>
            <h1 class="la_bar_title">Statistiques & Rapports</h1>
            <p class="la_bar_subtitle">
                <?= $statsHebdo['semaine'] !== '' ? 'Semaine du ' . htmlspecialchars($statsHebdo['semaine']) : dateFr('d F Y') ?>
            </p>
        </div>
    </header>

    <!-- Cards indicateurs -->
    <section class="grid">
        <div class="card">
            <div class="card_label">Glycémie moy. (7 j)</div>
            <div class="card_value card_value--primary">
                <?= htmlspecialchars($statsHebdo['glycemie_moy']) ?>
                <span class="card_unit">mg/dL</span>
            </div>
        </div>
        <div class="card">
            <div class="card_label">Temps dans la cible</div>
            <div class="card_value card_value--primary">
                <?= htmlspecialchars($statsHebdo['temps_cible']) ?>
                <span class="card_unit">%</span>
            </div>
        </div>
        <div class="card">
            <div class="card_label">HbA1c estimée</div>
            <div class="card_value">
                <?= htmlspecialchars($statsHebdo['hba1c']) ?>
                <span class="card_unit">%</span>
            </div>
        </div>
        <div class="card">
            <div class="card_label">Observance médicaments</div>
            <div class="card_value">
                <?= htmlspecialchars($statsHebdo['observance']) ?>
                <span class="card_unit">%</span>
            </div>
        </div>
    </section>

    <div class="content_grid">
        <div class="content_grid_left">

            <!-- Glycémie 7 jours -->
            <div class="card" id="section-glycemie">
                <div class="card_header">
                    <span class="card_title">Moyenne glycémique — 7 jours</span>
                </div>
                <div class="card_body">
                    <?php if (empty($glycemie7j)): ?>
                        <p class="empty_state--sm">Aucune donnée disponible.</p>
                    <?php else: ?>
                    <table style="width:100%;border-collapse:collapse;font-size:13px;">
                        <thead>
                            <tr style="border-bottom:1px solid var(--border);">
                                <th style="padding:8px;text-align:left;color:var(--text-hint);">Jour</th>
                                <th style="padding:8px;text-align:right;color:var(--text-hint);">Valeur</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($glycemie7j as $g): ?>
                            <tr style="border-bottom:1px solid var(--border);">
                                <td style="padding:8px;"><?= htmlspecialchars($g['jour']) ?></td>
                                <td style="padding:8px;text-align:right;font-weight:600;"><?= htmlspecialchars($g['valeur']) ?> mg/dL</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tendance HbA1c -->
            <div class="card" id="section-hba1c">
                <div class="card_header">
                    <span class="card_title">Tendance HbA1c</span>
                </div>
                <div class="card_body">
                    <?php if (empty($hba1cTrend)): ?>
                        <p class="empty_state--sm">Aucune donnée disponible.</p>
                    <?php else: ?>
                    <?php foreach ($hba1cTrend as $h): ?>
                        <div class="list_item">
                            <span class="list_item_title"><?= htmlspecialchars($h['mois']) ?></span>
                            <span style="font-weight:700;color:var(--col-primary);"><?= htmlspecialchars($h['valeur']) ?> %</span>
                        </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <div class="content_grid_right">

            <!-- Export PDF -->
            <div class="card no-print">
                <div class="card_header">
                    <span class="card_title">Exporter le rapport</span>
                </div>
                <div class="card_body">
                    <div style="display:flex;flex-direction:column;gap:12px;">
                        <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:400;">
                            <input type="checkbox" id="chk_glycemie" checked onchange="toggleSection('section-glycemie',this)">
                            Courbes glycémiques
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:400;">
                            <input type="checkbox" id="chk_hba1c" checked onchange="toggleSection('section-hba1c',this)">
                            Tendance HbA1c
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:400;">
                            <input type="checkbox" id="chk_meds" onchange="toggleSection('section-meds',this)">
                            Médicaments
                        </label>
                        <button onclick="genererPDF()" class="quick_action" style="justify-content:center;margin-top:4px;width:100%;">
                            🖨 Générer PDF
                        </button>
                        <p style="font-size:11px;color:var(--text-hint);text-align:center;margin:0;">
                            Dans la fenêtre d'impression, choisissez<br><strong>Enregistrer en PDF</strong> comme imprimante.
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </div>

</main>

<!-- ═══ En-tête visible uniquement à l'impression ═══ -->
<div class="print-only print-header">
    <h1>NutriCare+ — Rapport médical</h1>
    <p>Patient : <strong><?= htmlspecialchars(($utilisateur['prenom'] ?? '') . ' ' . ($utilisateur['email'] ?? '')) ?></strong></p>
    <p>Généré le <?= dateFr('d F Y') ?></p>
</div>

<style>
/* ── Styles d'impression ── */
@media print {
    body { font-family: 'Instrument Sans', Arial, sans-serif; background: #fff; }

    .barre, .no-print, .la_bar_actions { display: none !important; }

    .main { margin-left: 0 !important; padding: 0 !important; }

    .la_bar { border-bottom: 2px solid #052e2c; margin-bottom: 16px; padding-bottom: 8px; }
    .la_bar_title { font-size: 1.2rem; color: #052e2c; }

    .grid { grid-template-columns: repeat(4,1fr); gap: 10px; margin-bottom: 16px; }
    .card { border: 1px solid #ccc; box-shadow: none; break-inside: avoid; }
    .card_value { font-size: 20px; }

    .content_grid { grid-template-columns: 1fr; }
    .content_grid_left, .content_grid_right { gap: 12px; }

    .print-header { display: block !important; padding: 0 0 12px; border-bottom: 2px solid #052e2c; margin-bottom: 16px; }
    .print-header h1 { font-size: 1.3rem; color: #052e2c; margin: 0 0 4px; }
    .print-header p  { margin: 2px 0; font-size: 12px; color: #333; }

    a { color: inherit; text-decoration: none; }
    button { display: none; }
}

@media screen {
    .print-header { display: none; }
}
</style>

<script>
function toggleSection(id, chk) {
    const el = document.getElementById(id);
    if (el) el.style.display = chk.checked ? '' : 'none';
}

function genererPDF() {
    // Titre de la fenêtre = nom du fichier PDF suggéré
    const ancien = document.title;
    document.title = 'NutriCare_Rapport_<?= date('Y-m-d') ?>';
    window.print();
    document.title = ancien;
}
</script>

</body>
</html>
