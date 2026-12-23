<?php
// Variables fournies par InscriptionController::etapeOnboarding() — valeurs
// par défaut ci-dessous pour rester robuste si le fichier est ouvert directement.
$etape       ??= 2;
$errors      ??= [];
$success     ??= false;
$prenom      ??= '';
$selected    ??= '';
$traitements ??= [['nom' => '', 'dosage' => '', 'horaire' => '']];
$obj         ??= [];
$inscription ??= [];

$titres = [
    2 => ['Type de diabète',   'Étape 2 sur 4 — profil médical'],
    3 => ['Traitements',       'Étape 3 sur 4 — médicaments, dosages et horaires'],
    4 => ['Objectifs médicaux','Étape 4 sur 4 — dernière étape avant de créer votre compte'],
];
[$titre, $sousTitre] = $titres[$etape];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare+ — Inscription (<?= $etape ?>/4)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500&family=Instrument+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../inscription/style.css">
</head>
<body>

<div class="page-bg">
    <span class="bg-circle bg-circle--1"></span>
    <span class="bg-circle bg-circle--2"></span>
</div>

<div class="card">
    <main class="main">

        <?php if ($etape === 4 && $success): ?>

        <div class="success-box">
            <div class="success-icon">✓</div>
            <div>
                <p class="success-title">Inscription terminée !</p>
                <p class="success-sub">Bienvenue sur NutriCare+, <strong><?= htmlspecialchars($prenom) ?></strong> !</p>
            </div>
        </div>
        <a href="../index.php?page=login" class="btn-submit" style="display:block;text-align:center;margin-top:1rem;text-decoration:none;">
            Se connecter →
        </a>

        <?php else: ?>

        <div class="main-header">
            <h1><?= $titre ?></h1>
            <p><?= $sousTitre ?></p>
        </div>

        <?php if (isset($errors['global'])): ?>
            <div class="error-msg" style="padding:.6rem .9rem;background:#fdf2f1;border:1px solid #f3d2cd;border-radius:8px;margin-bottom:1rem;">
                <?= htmlspecialchars($errors['global']) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <?php if ($etape === 2): ?>

                <div class="field">
                    <?php if (isset($errors['type'])): ?>
                        <span class="error-msg"><?= $errors['type'] ?></span>
                    <?php endif; ?>

                    <div class="type-grid type-grid--large">
                        <?php
                        $types = [
                            'type1' => ['label' => 'Type 1',          'desc' => "Le pancréas ne produit plus d'insuline. Traitement par insuline indispensable.", 'icon' => '💉'],
                            'type2' => ['label' => 'Type 2',          'desc' => "Le corps résiste à l'insuline ou n'en produit pas assez. Souvent lié au mode de vie.", 'icon' => '🩺'],
                            'gesta' => ['label' => 'Gestationnel',    'desc' => "Hyperglycémie survenant pendant la grossesse, disparaît généralement après l'accouchement.", 'icon' => '🤰'],
                            'lada'  => ['label' => 'LADA',            'desc' => "Diabète auto-immun à évolution lente, diagnostiqué à l'âge adulte.", 'icon' => '🔬'],
                            'autre' => ['label' => 'Autre / Inconnu', 'desc' => 'Autre forme de diabète ou diagnostic en cours.', 'icon' => '❓'],
                        ];
                        foreach ($types as $val => $t):
                            $active = $selected === $val ? 'type-card--active' : '';
                        ?>
                        <label class="type-card type-card--full <?= $active ?>">
                            <input type="radio" name="type_diabete" value="<?= $val ?>"
                                   <?= $selected === $val ? 'checked' : '' ?>>
                            <span class="type-card__icon"><?= $t['icon'] ?></span>
                            <span class="type-card__body">
                                <strong><?= $t['label'] ?></strong>
                                <span class="type-card__desc"><?= $t['desc'] ?></span>
                            </span>
                            <span class="type-card__check">✓</span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="btn-row">
                    <a href="../inscription/inscription_etape1.php" class="btn-back">← Retour</a>
                    <button type="submit" class="btn-submit">Continuer →</button>
                </div>

            <?php elseif ($etape === 3): ?>

                <p class="step-hint">Listez vos médicaments. Laissez vide si vous n'avez pas de traitement.</p>

                <div class="med-list">
                    <?php foreach ($traitements as $i => $med): ?>
                    <div class="med-row">
                        <div class="field med-field--name">
                            <label>Médicament</label>
                            <input type="text" name="med_nom[]"
                                   placeholder="ex : Metformine, Insuline Lantus…"
                                   value="<?= htmlspecialchars($med['nom']) ?>">
                        </div>
                        <div class="field med-field--sm">
                            <label>Dosage</label>
                            <input type="text" name="med_dosage[]"
                                   placeholder="ex : 500 mg"
                                   value="<?= htmlspecialchars($med['dosage']) ?>">
                        </div>
                        <div class="field med-field--sm">
                            <label>Horaire</label>
                            <select name="med_horaire[]">
                                <?php
                                $horaires = [
                                    ''           => '— Choisir —',
                                    'Matin 07h00' => 'Matin — 07h00',
                                    'Matin 08h00' => 'Matin — 08h00',
                                    'Midi 12h00'  => 'Midi — 12h00',
                                    'Après-midi 14h00' => 'Après-midi — 14h00',
                                    'Soir 18h00'  => 'Soir — 18h00',
                                    'Soir 20h00'  => 'Soir — 20h00',
                                    'Coucher 22h00' => 'Coucher — 22h00',
                                ];
                                foreach ($horaires as $val => $label):
                                ?>
                                <option value="<?= $val ?>"
                                    <?= ($med['horaire'] ?? '') === $val ? 'selected' : '' ?>>
                                    <?= $label ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="med-actions">
                            <?php if ($i > 0): ?>
                            <button type="submit" name="remove_row" value="<?= $i ?>" class="btn-remove" title="Supprimer">✕</button>
                            <?php else: ?>
                            <span class="btn-remove-placeholder"></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <button type="submit" name="add_row" class="btn-add">+ Ajouter un médicament</button>

                <div class="btn-row">
                    <a href="../inscription/inscription_etape2.php" class="btn-back">← Retour</a>
                    <button type="submit" name="next" class="btn-submit">Continuer →</button>
                </div>

            <?php elseif ($etape === 4): ?>

                <p class="step-hint">Ces informations sont optionnelles mais permettent un suivi personnalisé.</p>

                <div class="field">
                    <label for="hba1c">Cible HbA1c <span class="label-hint">(%)</span></label>
                    <input type="number" id="hba1c" name="hba1c"
                           placeholder="ex : 7.0" min="4" max="15" step="0.1"
                           value="<?= htmlspecialchars($obj['hba1c'] ?? '') ?>"
                           class="<?= isset($errors['hba1c']) ? 'is-error' : '' ?>">
                    <?php if (isset($errors['hba1c'])): ?>
                        <span class="error-msg"><?= $errors['hba1c'] ?></span>
                    <?php endif; ?>
                    <span class="field-note">Recommandé : &lt; 7 % pour la plupart des adultes diabétiques.</span>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label for="glyc_min">Glycémie min <span class="label-hint">(mg/dL)</span></label>
                        <input type="number" id="glyc_min" name="glyc_min"
                               placeholder="ex : 70" min="40" max="400"
                               value="<?= htmlspecialchars($obj['glyc_min'] ?? '') ?>"
                               class="<?= isset($errors['glyc_min']) ? 'is-error' : '' ?>">
                        <?php if (isset($errors['glyc_min'])): ?>
                            <span class="error-msg"><?= $errors['glyc_min'] ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="glyc_max">Glycémie max <span class="label-hint">(mg/dL)</span></label>
                        <input type="number" id="glyc_max" name="glyc_max"
                               placeholder="ex : 180" min="40" max="400"
                               value="<?= htmlspecialchars($obj['glyc_max'] ?? '') ?>"
                               class="<?= isset($errors['glyc_max']) ? 'is-error' : '' ?>">
                        <?php if (isset($errors['glyc_max'])): ?>
                            <span class="error-msg"><?= $errors['glyc_max'] ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <span class="field-note">Plage recommandée : 70–180 mg/dL.</span>

                <div class="recap-box">
                    <p class="recap-title">Récapitulatif</p>
                    <div class="recap-grid">
                        <span class="recap-label">Nom</span>
                        <span class="recap-value"><?= htmlspecialchars(($inscription['prenom'] ?? '') . ' ' . ($inscription['nom'] ?? '')) ?></span>

                        <span class="recap-label">Email</span>
                        <span class="recap-value"><?= htmlspecialchars($inscription['email'] ?? '') ?></span>

                        <span class="recap-label">Naissance</span>
                        <span class="recap-value"><?= htmlspecialchars($inscription['date_naissance'] ?? '') ?></span>

                        <span class="recap-label">Type</span>
                        <span class="recap-value"><?= htmlspecialchars($inscription['type_diabete'] ?? '') ?></span>

                        <span class="recap-label">Traitements</span>
                        <span class="recap-value">
                            <?php
                            $trt = $inscription['traitements'] ?? [];
                            echo !empty($trt) ? count($trt) . ' médicament(s)' : 'Aucun';
                            ?>
                        </span>
                    </div>
                </div>

                <div class="btn-row">
                    <a href="../inscription/inscription_etape3.php" class="btn-back">← Retour</a>
                    <button type="submit" class="btn-submit">Créer mon compte</button>
                </div>

            <?php endif; ?>

        </form>

        <?php endif; ?>
    </main>
</div>

<script>
// Active visuellement la carte type de diabète au clic (sans attendre le submit)
document.querySelectorAll('.type-card--full input[type="radio"]').forEach(radio => {
    radio.addEventListener('change', () => {
        document.querySelectorAll('.type-card--full').forEach(c => c.classList.remove('type-card--active'));
        radio.closest('.type-card--full').classList.add('type-card--active');
    });
});
</script>
</body>
</html>
