<?php
// ── Bootstrap ────────────────────────────────────────────────
// Si la page est requise depuis un contrôleur (ex. ProfileController),
// $profil est déjà défini dans son scope → on ne rebootstrappe pas.
// Si elle est accédée directement (lien sidebar), on charge UserController.
require_once __DIR__ . '/../includes/auth_guard.php';

if (!isset($profil)) {
    require_once __DIR__ . '/../config/db_connect.php';
    require_once __DIR__ . '/../controllers/user_controller.php';
    $ctrl = new UserController($pdo);
    extract($ctrl->collectData());
}

// Normalisation des noms de variables (UserController: $succes / ProfileController: $success)
$profil      = is_array($profil ?? null) ? $profil : [];
$errors      ??= [];
$succes      ??= $success ?? null;
$utilisateur ??= $_SESSION['utilisateur'] ?? [];
$csrfToken   ??= $_SESSION['csrf_token']  ?? '';

// IMC calculé à la volée
$imc = null;
if (!empty($profil['poids_kg']) && !empty($profil['taille_cm'])) {
    $tM  = $profil['taille_cm'] / 100;
    $imc = round($profil['poids_kg'] / ($tM * $tM), 1);
}
$initiales  = mb_strtoupper(mb_substr($profil['prenom'] ?? '?', 0, 1));
$typeLabels = ['type1'=>'Type 1','type2'=>'Type 2','gestationnel'=>'Gestationnel','autre'=>'Autre'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare+ — Mon profil</title>
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        .profile_sections { display:flex; flex-direction:column; gap:22px; max-width:760px; }
        .profile_header_card { display:flex; align-items:center; gap:20px; padding:20px; }
        .avatar_lg { width:60px; height:60px; border-radius:50%; background:var(--green-main,#1d9e75);
                     display:flex; align-items:center; justify-content:center;
                     font-size:24px; font-weight:700; color:#fff; flex-shrink:0; }
        .profile_meta { flex:1; }
        .profile_meta h2 { font-size:1.2rem; margin:0 0 2px; }
        .profile_meta p  { font-size:13px; color:var(--text-muted); margin:0; }
        .badge_row { display:flex; gap:6px; margin-top:8px; flex-wrap:wrap; }
        .badge_blue   { background:#e0e7ff; color:#3730a3; border-radius:12px; padding:2px 10px; font-size:11px; font-weight:600; }
        .badge_purple { background:#f3e8ff; color:#7e22ce; border-radius:12px; padding:2px 10px; font-size:11px; font-weight:600; }
        .badge_green  { background:#dcfce7; color:#166534; border-radius:12px; padding:2px 10px; font-size:11px; font-weight:600; }
        .form_grid_2 { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
        .form_grid_3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px; }
        .alert_ok  { background:#dcfce7; border:1px solid #86efac; color:#166534; padding:10px 14px; border-radius:8px; font-size:13px; margin-bottom:16px; }
        .alert_err { background:#fdf2f1; border:1px solid #f3d2cd; color:#991b1b; padding:10px 14px; border-radius:8px; font-size:13px; margin-bottom:16px; }
        .field_err { font-size:11px; color:#c0392b; margin-top:3px; display:block; }
        @media(max-width:600px){ .form_grid_2,.form_grid_3{grid-template-columns:1fr;} }
    </style>
</head>
<body>

<?php $pageActive = 'profile'; require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="main">

    <header class="la_bar">
        <div>
            <h1 class="la_bar_title">Mon profil</h1>
            <p class="la_bar_subtitle">Informations personnelles et paramètres médicaux</p>
        </div>
    </header>

    <?php if ($succes): ?>
        <div class="alert_ok"><?= htmlspecialchars($succes) ?></div>
    <?php endif; ?>
    <?php if (isset($errors['global'])): ?>
        <div class="alert_err"><?= htmlspecialchars($errors['global']) ?></div>
    <?php endif; ?>

    <div class="profile_sections">

        <!-- ── Carte résumé ── -->
        <div class="card">
            <div class="profile_header_card">
                <div class="avatar_lg"><?= $initiales ?></div>
                <div class="profile_meta">
                    <h2><?= htmlspecialchars(($profil['prenom'] ?? '') . ' ' . ($profil['nom'] ?? '')) ?></h2>
                    <p><?= htmlspecialchars($profil['email'] ?? '') ?></p>
                    <div class="badge_row">
                        <?php if (!empty($profil['type_diabete'])): ?>
                            <span class="badge_blue"><?= $typeLabels[$profil['type_diabete']] ?? $profil['type_diabete'] ?></span>
                        <?php endif; ?>
                        <?php if (!empty($profil['hba1c_cible'])): ?>
                            <span class="badge_purple">HbA1c cible : <?= htmlspecialchars($profil['hba1c_cible']) ?> %</span>
                        <?php endif; ?>
                        <?php if ($imc): ?>
                            <span class="badge_green">IMC : <?= $imc ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── Section 1 : Informations personnelles ── -->
        <div class="card">
            <div class="card_header"><span class="card_title">Informations personnelles</span></div>
            <div class="card_body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="profil">

                    <div class="form_grid_2">
                        <div class="form_group">
                            <label class="form_label" for="prenom">Prénom</label>
                            <input type="text" id="prenom" name="prenom" class="form_input"
                                   value="<?= htmlspecialchars($profil['prenom'] ?? '') ?>" required>
                            <?php if (isset($errors['prenom'])): ?><span class="field_err"><?= $errors['prenom'] ?></span><?php endif; ?>
                        </div>
                        <div class="form_group">
                            <label class="form_label" for="nom">Nom</label>
                            <input type="text" id="nom" name="nom" class="form_input"
                                   value="<?= htmlspecialchars($profil['nom'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form_group">
                        <label class="form_label">E-mail</label>
                        <input type="email" class="form_input" value="<?= htmlspecialchars($profil['email'] ?? '') ?>"
                               disabled style="opacity:.6;cursor:not-allowed;">
                        <span style="font-size:11px;color:var(--text-hint);">L'adresse e-mail ne peut pas être modifiée.</span>
                    </div>

                    <div class="form_grid_2">
                        <div class="form_group">
                            <label class="form_label" for="sexe">Sexe</label>
                            <select id="sexe" name="sexe" class="form_input">
                                <option value="femme"  <?= ($profil['sexe'] ?? '') === 'femme'  ? 'selected' : '' ?>>Femme</option>
                                <option value="homme"  <?= ($profil['sexe'] ?? '') === 'homme'  ? 'selected' : '' ?>>Homme</option>
                                <option value="autre"  <?= ($profil['sexe'] ?? '') === 'autre'  ? 'selected' : '' ?>>Autre</option>
                            </select>
                        </div>
                        <div class="form_group">
                            <label class="form_label" for="unite_glycemie">Unité glycémie</label>
                            <select id="unite_glycemie" name="unite_glycemie" class="form_input">
                                <option value="mg/dL"  <?= ($profil['unite_glycemie'] ?? 'mg/dL') === 'mg/dL'  ? 'selected' : '' ?>>mg/dL</option>
                                <option value="mmol/L" <?= ($profil['unite_glycemie'] ?? '') === 'mmol/L' ? 'selected' : '' ?>>mmol/L</option>
                            </select>
                        </div>
                    </div>

                    <!-- Champs médicaux cachés pour ne pas les écraser -->
                    <input type="hidden" name="poids_kg"               value="<?= htmlspecialchars($profil['poids_kg'] ?? '') ?>">
                    <input type="hidden" name="taille_cm"              value="<?= htmlspecialchars($profil['taille_cm'] ?? '') ?>">
                    <input type="hidden" name="type_diabete"           value="<?= htmlspecialchars($profil['type_diabete'] ?? 'autre') ?>">
                    <input type="hidden" name="hba1c_cible"            value="<?= htmlspecialchars($profil['hba1c_cible'] ?? '') ?>">
                    <input type="hidden" name="glycemie_min_jeun"      value="<?= htmlspecialchars($profil['glycemie_min_jeun'] ?? '') ?>">
                    <input type="hidden" name="glycemie_max_jeun"      value="<?= htmlspecialchars($profil['glycemie_max_jeun'] ?? '') ?>">
                    <input type="hidden" name="glycemie_min_postrepas" value="<?= htmlspecialchars($profil['glycemie_min_postrepas'] ?? '') ?>">
                    <input type="hidden" name="glycemie_max_postrepas" value="<?= htmlspecialchars($profil['glycemie_max_postrepas'] ?? '') ?>">

                    <button type="submit" class="quick_action" style="margin-top:6px;">Enregistrer</button>
                </form>
            </div>
        </div>

        <!-- ── Section 2 : Profil médical ── -->
        <div class="card">
            <div class="card_header"><span class="card_title">Profil médical</span></div>
            <div class="card_body">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="profil">
                    <!-- Champs identité cachés -->
                    <input type="hidden" name="prenom"         value="<?= htmlspecialchars($profil['prenom'] ?? '') ?>">
                    <input type="hidden" name="nom"            value="<?= htmlspecialchars($profil['nom'] ?? '') ?>">
                    <input type="hidden" name="sexe"           value="<?= htmlspecialchars($profil['sexe'] ?? 'autre') ?>">
                    <input type="hidden" name="unite_glycemie" value="<?= htmlspecialchars($profil['unite_glycemie'] ?? 'mg/dL') ?>">

                    <div class="form_grid_2">
                        <div class="form_group">
                            <label class="form_label" for="poids_kg">Poids (kg)</label>
                            <input type="number" id="poids_kg" name="poids_kg" class="form_input"
                                   min="20" max="300" step="0.1" placeholder="ex : 70"
                                   value="<?= htmlspecialchars($profil['poids_kg'] ?? '') ?>">
                        </div>
                        <div class="form_group">
                            <label class="form_label" for="taille_cm">Taille (cm)</label>
                            <input type="number" id="taille_cm" name="taille_cm" class="form_input"
                                   min="50" max="250" placeholder="ex : 170"
                                   value="<?= htmlspecialchars($profil['taille_cm'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form_group">
                        <label class="form_label" for="type_diabete">Type de diabète</label>
                        <select id="type_diabete" name="type_diabete" class="form_input">
                            <?php foreach ($typeLabels as $val => $label): ?>
                            <option value="<?= $val ?>" <?= ($profil['type_diabete'] ?? '') === $val ? 'selected' : '' ?>>
                                <?= $label ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form_grid_3">
                        <div class="form_group">
                            <label class="form_label">HbA1c cible (%)</label>
                            <input type="number" name="hba1c_cible" class="form_input"
                                   min="4" max="15" step="0.1" placeholder="ex : 7.0"
                                   value="<?= htmlspecialchars($profil['hba1c_cible'] ?? '') ?>">
                        </div>
                        <div class="form_group">
                            <label class="form_label">Glycémie min à jeun</label>
                            <input type="number" name="glycemie_min_jeun" class="form_input"
                                   min="40" max="400" placeholder="70"
                                   value="<?= htmlspecialchars($profil['glycemie_min_jeun'] ?? '') ?>">
                        </div>
                        <div class="form_group">
                            <label class="form_label">Glycémie max à jeun</label>
                            <input type="number" name="glycemie_max_jeun" class="form_input"
                                   min="40" max="400" placeholder="130"
                                   value="<?= htmlspecialchars($profil['glycemie_max_jeun'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form_grid_2">
                        <div class="form_group">
                            <label class="form_label">Glycémie min post-repas</label>
                            <input type="number" name="glycemie_min_postrepas" class="form_input"
                                   min="40" max="400" placeholder="70"
                                   value="<?= htmlspecialchars($profil['glycemie_min_postrepas'] ?? '') ?>">
                        </div>
                        <div class="form_group">
                            <label class="form_label">Glycémie max post-repas</label>
                            <input type="number" name="glycemie_max_postrepas" class="form_input"
                                   min="40" max="400" placeholder="180"
                                   value="<?= htmlspecialchars($profil['glycemie_max_postrepas'] ?? '') ?>">
                        </div>
                    </div>

                    <button type="submit" class="quick_action" style="margin-top:6px;">Enregistrer le profil médical</button>
                </form>
            </div>
        </div>

        <!-- ── Section 3 : Changer le mot de passe ── -->
        <div class="card">
            <div class="card_header"><span class="card_title">Changer le mot de passe</span></div>
            <div class="card_body">
                <?php if (isset($errors['password'])): ?>
                    <div class="alert_err"><?= htmlspecialchars($errors['password']) ?></div>
                <?php endif; ?>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="password">
                    <div class="form_group">
                        <label class="form_label" for="ancien_mdp">Mot de passe actuel</label>
                        <input type="password" id="ancien_mdp" name="ancien_mdp" class="form_input"
                               placeholder="••••••••" required>
                    </div>
                    <div class="form_grid_2">
                        <div class="form_group">
                            <label class="form_label" for="nouveau_mdp">Nouveau mot de passe</label>
                            <input type="password" id="nouveau_mdp" name="nouveau_mdp" class="form_input"
                                   placeholder="8 caractères min." minlength="8" required>
                        </div>
                        <div class="form_group">
                            <label class="form_label" for="confirm_mdp">Confirmer</label>
                            <input type="password" id="confirm_mdp" name="confirm_mdp" class="form_input"
                                   placeholder="Répéter" required>
                        </div>
                    </div>
                    <button type="submit" class="quick_action" style="margin-top:6px;background:var(--col-bas);">
                        Changer le mot de passe
                    </button>
                </form>
            </div>
        </div>

    </div>
</main>

</body>
</html>
