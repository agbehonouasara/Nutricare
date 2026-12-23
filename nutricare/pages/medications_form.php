<?php
// ── Bootstrap (guard anti-boucle) ───────────────────────────
// Quand MedicamentController::form() require ce fichier, $errors est déjà
// défini dans son scope → on saute le bootstrap pour éviter la récursion.
require_once __DIR__ . '/../includes/auth_guard.php';

if (!isset($errors)) {
    require_once __DIR__ . '/../config/db_connect.php';
    require_once __DIR__ . '/../controllers/medicament_controller.php';
    (new MedicamentController($pdo))->form();
    exit; // form() require ce fichier puis exit sur succès ou continue le rendu
}

$errors      ??= [];
$utilisateur ??= $_SESSION['utilisateur'] ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare+ — Ajouter un médicament</title>
    <link rel="stylesheet" href="assets/css/medicament.css">
</head>
<body>

<?php $pageActive = 'medications'; require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="main">

    <header class="la_bar">
        <div>
            <h1 class="la_bar_title">Ajouter un médicament</h1>
            <p class="la_bar_subtitle">Renseignez le nom, le dosage et l'horaire de prise.</p>
        </div>
        <div class="la_bar_actions">
            <a href="?page=medications" class="btn btn--outline">← Retour</a>
        </div>
    </header>

    <div class="card" style="max-width:560px;">
        <div class="card_body">
            <form method="POST" action="" class="med_form">

                <div class="form_group">
                    <label class="form_label" for="nom">Nom du médicament</label>
                    <input type="text" id="nom" name="nom" class="form_input"
                           placeholder="ex : Metformine, Insuline Lantus…"
                           value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>"
                           required>
                    <?php if (isset($errors['nom'])): ?>
                        <span class="form_error"><?= $errors['nom'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="form_group">
                    <label class="form_label" for="dosage">Dosage</label>
                    <input type="text" id="dosage" name="dosage" class="form_input"
                           placeholder="ex : 500 mg, 10 UI"
                           value="<?= htmlspecialchars($_POST['dosage'] ?? '') ?>">
                </div>

                <div class="form_group">
                    <label class="form_label" for="frequence">Fréquence</label>
                    <input type="text" id="frequence" name="frequence" class="form_input"
                           placeholder="ex : 1 fois par jour, 2× par jour"
                           value="<?= htmlspecialchars($_POST['frequence'] ?? '') ?>">
                </div>

                <div class="form_group">
                    <label class="form_label" for="heure">Heure de prise</label>
                    <input type="time" id="heure" name="heure" class="form_input"
                           value="<?= htmlspecialchars($_POST['heure'] ?? '08:00') ?>"
                           required>
                    <?php if (isset($errors['heure'])): ?>
                        <span class="form_error"><?= $errors['heure'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="form_group">
                    <label class="form_label">Moment</label>
                    <div class="btn-group" role="group">
                        <?php
                        $moments = ['matin'=>'Matin','midi'=>'Midi','soir'=>'Soir','coucher'=>'Coucher','autre'=>'Autre'];
                        $selMoment = $_POST['moment'] ?? 'matin';
                        foreach ($moments as $val => $label):
                        ?>
                        <input type="radio" name="moment" id="mom_<?= $val ?>"
                               value="<?= $val ?>" class="btn-group_radio"
                               <?= $selMoment === $val ? 'checked' : '' ?>>
                        <label for="mom_<?= $val ?>" class="btn-group_label"><?= $label ?></label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <button type="submit" class="btn btn--primary btn--full">Enregistrer le médicament</button>

            </form>
        </div>
    </div>

</main>

</body>
</html>
