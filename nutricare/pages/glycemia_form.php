<?php
// ── Bootstrap ────────────────────────────────────────────────
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../controllers/glycemia_controller.php';

$userId = (int)($_SESSION['utilisateur']['id_utilisateur'] ?? 0);
$ctrl   = new GlycemiaController($pdo, $userId);
extract($ctrl->collectFormData());

$titre    = $estModif ? 'Modifier la mesure' : 'Ajouter une mesure';
$contextes = ['À jeun', 'Post-repas', 'Sport'];
$valDefaut  = $mesureExist['valeur']   ?? '';
$heureDefaut = $mesureExist['heure']   ?? date('H:i');
$ctxDefaut  = $mesureExist['contexte'] ?? 'Post-repas';
$notesDefaut = $mesureExist['notes']   ?? '';
$idDefaut    = $mesureExist['id']      ?? 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare+ — <?= htmlspecialchars($titre) ?></title>
    <link rel="stylesheet" href="assets/css/glycemie.css">
</head>
<body>

<?php $pageActive = 'glycemia'; require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="main">

    <header class="la_bar">
        <div>
            <h1 class="la_bar_title"><?= htmlspecialchars($titre) ?></h1>
            <p class="la_bar_subtitle">
                <?= $estModif
                    ? 'Modifiez les informations de cette mesure.'
                    : 'Enregistrez une nouvelle mesure glycémique.' ?>
            </p>
        </div>
        <div class="la_bar_actions">
            <a href="?page=glycemia" class="btn btn--outline">← Retour</a>
            <?php if ($estModif): ?>
            <a href="?page=glycemia-history" class="btn btn--outline">Journal</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="content_grid" style="grid-template-columns: 420px 1fr; max-width: 900px;">

        <!-- Formulaire principal -->
        <div class="card">
            <div class="card_header">
                <span class="card_title"><?= htmlspecialchars($titre) ?></span>
                <?php if ($estModif): ?>
                <span class="card_meta">Mesure #<?= (int)$idDefaut ?></span>
                <?php endif; ?>
            </div>
            <div class="card_body">

                <?php if (!empty($errors)): ?>
                <div style="background:#fdf2f1;border:1px solid #f3d2cd;color:#991b1b;padding:10px 14px;border-radius:var(--radius-sm);font-size:13px;margin-bottom:14px;">
                    <?php foreach ($errors as $e): ?>
                        <div>⚠ <?= htmlspecialchars($e) ?></div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <form method="POST" action="?page=glycemia-form<?= $estModif ? '&id=' . (int)$idDefaut : '' ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="id_mesure"  value="<?= (int)$idDefaut ?>">

                    <!-- Valeur -->
                    <div class="form_group">
                        <label class="form_label" for="valeur">Valeur glycémique (mg/dL)</label>
                        <input type="number" id="valeur" name="valeur"
                               class="form_input <?= isset($errors['valeur']) ? 'is-error' : '' ?>"
                               placeholder="ex : 126" min="20" max="600" required
                               value="<?= htmlspecialchars((string)$valDefaut) ?>"
                               autofocus>
                        <?php if (isset($errors['valeur'])): ?>
                            <span style="font-size:11px;color:var(--error);"><?= $errors['valeur'] ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Contexte -->
                    <div class="form_group">
                        <label class="form_label">Contexte de mesure</label>
                        <?php if (isset($errors['contexte'])): ?>
                            <span style="font-size:11px;color:var(--error);display:block;margin-bottom:4px;"><?= $errors['contexte'] ?></span>
                        <?php endif; ?>
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <?php foreach ($contextes as $ctx):
                                $checked = $ctx === $ctxDefaut ? 'checked' : '';
                                $desc = match($ctx) {
                                    'À jeun'     => 'Avant le petit-déjeuner ou le matin à jeun',
                                    'Post-repas' => '1 à 2 heures après un repas',
                                    'Sport'      => 'Avant, pendant ou après l\'effort',
                                    default      => ''
                                };
                            ?>
                            <label style="display:flex;align-items:flex-start;gap:10px;padding:10px 12px;border:1px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;transition:.15s;"
                                   onmouseover="this.style.background='var(--green-pale)'"
                                   onmouseout="this.style.background=''">
                                <input type="radio" name="contexte" value="<?= $ctx ?>" <?= $checked ?>
                                       style="margin-top:2px;accent-color:var(--green-main);">
                                <span>
                                    <strong style="font-size:13px;color:var(--text);display:block;"><?= $ctx ?></strong>
                                    <span style="font-size:11px;color:var(--text-hint);"><?= $desc ?></span>
                                </span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Heure -->
                    <div class="form_group">
                        <label class="form_label" for="heure">Heure de la mesure</label>
                        <input type="time" id="heure" name="heure"
                               class="form_input"
                               value="<?= htmlspecialchars($heureDefaut) ?>" required>
                    </div>

                    <!-- Notes -->
                    <div class="form_group">
                        <label class="form_label" for="notes">Notes <span style="font-weight:300;text-transform:none;">(optionnel)</span></label>
                        <input type="text" id="notes" name="notes"
                               class="form_input"
                               placeholder="ex : après le dîner, repas copieux"
                               value="<?= htmlspecialchars($notesDefaut) ?>">
                    </div>

                    <button type="submit" class="btn btn--primary btn--full" style="margin-top:6px;">
                        <?= $estModif ? '✓ Enregistrer les modifications' : '+ Enregistrer la mesure' ?>
                    </button>

                    <?php if ($estModif): ?>
                    <a href="?page=glycemia" class="btn btn--outline btn--full" style="margin-top:8px;display:flex;justify-content:center;">
                        Annuler
                    </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Aide contextuelle -->
        <div style="display:flex;flex-direction:column;gap:14px;">

            <div class="card">
                <div class="card_header"><span class="card_title">Rappel des plages normales</span></div>
                <div class="card_body" style="font-size:13px;">
                    <div style="display:flex;flex-direction:column;gap:10px;">
                        <div>
                            <strong style="color:var(--text);">À jeun</strong>
                            <div style="color:var(--text-muted);">70 – 100 mg/dL (cible : 80 – 130)</div>
                        </div>
                        <div style="border-top:1px solid var(--border);padding-top:10px;">
                            <strong style="color:var(--text);">Post-repas (2h)</strong>
                            <div style="color:var(--text-muted);">Moins de 140 mg/dL</div>
                        </div>
                        <div style="border-top:1px solid var(--border);padding-top:10px;">
                            <strong style="color:var(--col-bas);">Hypoglycémie</strong>
                            <div style="color:var(--text-muted);">En dessous de 70 mg/dL</div>
                        </div>
                        <div style="border-top:1px solid var(--border);padding-top:10px;">
                            <strong style="color:var(--col-eleve);">Hyperglycémie</strong>
                            <div style="color:var(--text-muted);">Au-dessus de 180 mg/dL</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card_header"><span class="card_title">Accès rapide</span></div>
                <div class="card_body" style="display:flex;flex-direction:column;gap:8px;">
                    <a href="?page=glycemia"         class="btn btn--outline" style="text-align:center;">Tableau de bord glycémie</a>
                    <a href="?page=glycemia-history"  class="btn btn--outline" style="text-align:center;">Journal complet</a>
                    <a href="?page=glycemia&action=export-csv" class="btn btn--outline" style="text-align:center;">Export CSV</a>
                </div>
            </div>

        </div>
    </div>

</main>

</body>
</html>
