<?php
// [V] Vue — Formulaire ajout / modification d'un repas
// Si accédé directement (hors front controller), on redirige
if (basename($_SERVER['SCRIPT_NAME']) !== 'index.php') {
    header('Location: ../index.php?page=nutrition-form');
    exit;
}
// Variables : $editId, $repasEdit, $q, $resultats, $aliment, $aliment_id, $errors, $old, $csrfToken
$editId    ??= null;
$repasEdit ??= null;
$q         ??= '';
$resultats ??= [];
$aliment   ??= null;
$aliment_id ??= 0;
$errors    ??= [];
$old       ??= [];
$csrfToken ??= '';

$isEdit = $editId !== null && $repasEdit !== null;

$typeLabels = [
    'petit_dejeuner' => 'Petit-déjeuner',
    'dejeuner'       => 'Déjeuner',
    'diner'          => 'Dîner',
    'collation'      => 'Collation',
];

// Valeurs pré-remplies
$val = [
    'type_repas'  => $old['type_repas']  ?? $repasEdit['type_repas']  ?? 'dejeuner',
    'heure_repas' => $old['heure_repas'] ?? substr($repasEdit['heure_repas'] ?? date('H:i'), 0, 5),
    'date_repas'  => $old['date_repas']  ?? $repasEdit['date_repas']  ?? ($_GET['date'] ?? date('Y-m-d')),
    'quantite_g'  => $old['quantite_g']  ?? $repasEdit['quantite_g']  ?? '100',
    'note'        => $old['note']        ?? $repasEdit['note']         ?? '',
];
$alimentSelectionne = $aliment ?? ($isEdit && $repasEdit !== null
    ? ['id_aliment' => $repasEdit['id_aliment'], 'nom' => $repasEdit['aliment_nom']]
    : null);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Modifier' : 'Ajouter' ?> un repas — NutriCare+</title>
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
            <h1 class="topbar__title"><?= $isEdit ? 'Modifier un repas' : 'Ajouter un repas' ?></h1>
            <p class="topbar__sub">Sélectionnez un aliment, renseignez la portion et le type de repas</p>
        </div>
        <a href="?page=nutrition" class="btn btn--outline">&larr; Retour</a>
    </header>

    <?php if (!empty($errors['id_aliment']) && !isset($errors['global'])): ?>
        <div class="banner banner--error"><?= htmlspecialchars($errors['id_aliment']) ?></div>
    <?php endif; ?>

    <div class="form-layout">

        <!-- ── Étape 1 : Recherche d'aliment ── -->
        <section class="card">
            <h2 class="card__title">
                <?php if ($alimentSelectionne): ?>
                    <span class="step-done">&#10003;</span> Aliment sélectionné
                <?php else: ?>
                    1. Rechercher un aliment
                <?php endif; ?>
            </h2>

            <!-- Aliment déjà sélectionné -->
            <?php if ($alimentSelectionne): ?>
                <div class="aliment-selected">
                    <strong><?= htmlspecialchars($alimentSelectionne['nom']) ?></strong>
                    <?php if (!empty($alimentSelectionne['categorie'])): ?>
                        <span class="tag"><?= htmlspecialchars($alimentSelectionne['categorie']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($alimentSelectionne['calories_100g'])): ?>
                        <span class="tag tag--gray"><?= $alimentSelectionne['calories_100g'] ?> kcal/100g</span>
                    <?php endif; ?>
                    <?php if (($alimentSelectionne['indice_glycemique'] ?? null) !== null): ?>
                        <span class="tag tag--gray">IG <?= $alimentSelectionne['indice_glycemique'] ?></span>
                    <?php endif; ?>
                </div>
                <a href="?page=nutrition-form<?= $isEdit ? '&edit='.$editId : '' ?>"
                   class="btn btn--sm btn--outline" style="margin-top:.5rem">
                    Changer d'aliment
                </a>
            <?php else: ?>

            <!-- Formulaire de recherche -->
            <form method="GET" action="" class="search-form">
                <input type="hidden" name="page" value="nutrition-form">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="edit" value="<?= (int)$editId ?>">
                <?php endif; ?>
                <div class="search-row">
                    <input type="search" name="q" value="<?= htmlspecialchars($q) ?>"
                           placeholder="Ex : pomme, riz, poulet…" class="input" autofocus>
                    <button type="submit" class="btn btn--primary">Rechercher</button>
                </div>
            </form>

            <!-- Résultats de recherche -->
            <?php if ($q !== '' && empty($resultats)): ?>
                <p class="empty-state--sm">Aucun aliment trouvé pour « <?= htmlspecialchars($q) ?> ».</p>
            <?php elseif (!empty($resultats)): ?>
                <p class="results-count"><?= count($resultats) ?> résultat<?= count($resultats) > 1 ? 's' : '' ?> pour « <?= htmlspecialchars($q) ?> »</p>
                <div class="results-list">
                    <?php foreach ($resultats as $a): ?>
                    <a href="?page=nutrition-form<?= $isEdit ? '&edit='.$editId : '' ?>&aliment_id=<?= (int)$a['id_aliment'] ?>&q=<?= urlencode($q) ?>"
                       class="result-item <?= $aliment_id === (int)$a['id_aliment'] ? 'result-item--selected' : '' ?>">
                        <div class="result-item__name"><?= htmlspecialchars($a['nom']) ?></div>
                        <div class="result-item__meta">
                            <?php if (!empty($a['categorie'])): ?>
                                <span><?= htmlspecialchars($a['categorie']) ?></span>
                            <?php endif; ?>
                            <?php if ($a['calories_100g'] !== null): ?>
                                <span><?= $a['calories_100g'] ?> kcal</span>
                            <?php endif; ?>
                            <?php if ($a['glucides_100g'] !== null): ?>
                                <span><?= $a['glucides_100g'] ?> g gluc</span>
                            <?php endif; ?>
                            <?php if ($a['indice_glycemique'] !== null): ?>
                                <span>IG <?= $a['indice_glycemique'] ?></span>
                            <?php endif; ?>
                            <?php if (!empty($a['feu_tricolore'])): ?>
                                <span class="feu feu--<?= htmlspecialchars($a['feu_tricolore']) ?>"></span>
                            <?php endif; ?>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php endif; /* fin !$alimentSelectionne */ ?>
        </section>

        <!-- ── Étape 2 : Détails du repas ── -->
        <section class="card <?= $alimentSelectionne ? '' : 'card--disabled' ?>">
            <h2 class="card__title">2. Détails du repas</h2>

            <form method="POST" action="?page=nutrition-form" class="repas-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="action"     value="<?= $isEdit ? 'update' : 'save' ?>">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="edit_id" value="<?= (int)$editId ?>">
                <?php endif; ?>
                <input type="hidden" name="id_aliment" value="<?= (int)($alimentSelectionne['id_aliment'] ?? 0) ?>">

                <div class="form-grid">

                    <div class="field">
                        <label for="quantite_g">Portion <span class="label-hint">(grammes)</span></label>
                        <input type="number" id="quantite_g" name="quantite_g"
                               min="1" max="5000" step="1"
                               value="<?= htmlspecialchars($val['quantite_g']) ?>"
                               class="input <?= isset($errors['quantite_g']) ? 'is-error' : '' ?>"
                               <?= $alimentSelectionne ? '' : 'disabled' ?>>
                        <?php if (isset($errors['quantite_g'])): ?>
                            <span class="error-msg"><?= htmlspecialchars($errors['quantite_g']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="type_repas">Type de repas</label>
                        <select id="type_repas" name="type_repas"
                                class="input <?= isset($errors['type_repas']) ? 'is-error' : '' ?>"
                                <?= $alimentSelectionne ? '' : 'disabled' ?>>
                            <?php foreach ($typeLabels as $val_type => $label): ?>
                                <option value="<?= $val_type ?>"
                                    <?= $val['type_repas'] === $val_type ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['type_repas'])): ?>
                            <span class="error-msg"><?= htmlspecialchars($errors['type_repas']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="heure_repas">Heure</label>
                        <input type="time" id="heure_repas" name="heure_repas"
                               value="<?= htmlspecialchars($val['heure_repas']) ?>"
                               class="input <?= isset($errors['heure_repas']) ? 'is-error' : '' ?>"
                               <?= $alimentSelectionne ? '' : 'disabled' ?>>
                        <?php if (isset($errors['heure_repas'])): ?>
                            <span class="error-msg"><?= htmlspecialchars($errors['heure_repas']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="date_repas">Date</label>
                        <input type="date" id="date_repas" name="date_repas"
                               value="<?= htmlspecialchars($val['date_repas']) ?>"
                               class="input <?= isset($errors['date_repas']) ? 'is-error' : '' ?>"
                               <?= $alimentSelectionne ? '' : 'disabled' ?>>
                        <?php if (isset($errors['date_repas'])): ?>
                            <span class="error-msg"><?= htmlspecialchars($errors['date_repas']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="field field--full">
                        <label for="note">Note <span class="label-hint">(facultatif)</span></label>
                        <input type="text" id="note" name="note"
                               value="<?= htmlspecialchars($val['note']) ?>"
                               placeholder="Ex : repas post-sport, avec jus d'orange…"
                               class="input"
                               <?= $alimentSelectionne ? '' : 'disabled' ?>>
                    </div>

                </div>

                <div class="form-footer">
                    <a href="?page=nutrition" class="btn btn--outline">Annuler</a>
                    <button type="submit" class="btn btn--primary"
                            <?= $alimentSelectionne ? '' : 'disabled' ?>>
                        <?= $isEdit ? 'Enregistrer les modifications' : 'Ajouter au journal' ?>
                    </button>
                </div>
            </form>
        </section>

    </div><!-- /.form-layout -->

</main>
</body>
</html>
