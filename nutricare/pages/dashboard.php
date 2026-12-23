<?php
// [V] Vue — Tableau de bord quotidien

// Données utilisateur depuis la session (pour la sidebar)
$utilisateur     = $_SESSION['utilisateur'] ?? [];
$alertMedicament = false;

// Valeurs par défaut si le contrôleur n'a rien envoyé

if (!isset($prenom)) {
    $prenom = $utilisateur['prenom'] ?? '';
}
if (!isset($alerteActive)) {
    $alerteActive = "";
}
if (!isset($alertMedicament)) {
    $alertMedicament = 0;
}
if (!isset($rappels)) {
    $rappels = array();
}
if (!isset($derniereMesure)) {
    $derniereMesure = array("valeur" => "--");
}
if (!isset($nbRepasDuJour)) {
    $nbRepasDuJour = 0;
}
if (!isset($medsPrises)) {
    $medsPrises = 0;
}
if (!isset($medsPrevues)) {
    $medsPrevues = 0;
}
if (!isset($caloriesDuJour)) {
    $caloriesDuJour = "--";
}
if (!isset($repasDuJour)) {
    $repasDuJour = array();
}
if (!isset($medicamentsDuJour)) {
    $medicamentsDuJour = array();
}
if (!isset($prochainRappel)) {
    $prochainRappel = null;
}
if (!isset($bilan7jours)) {
    $bilan7jours = array();
}
if (!isset($cibleMin)) {
    $cibleMin = 70;
}
if (!isset($cibleMax)) {
    $cibleMax = 120;
}
if (!isset($hba1cCible)) {
    $hba1cCible = "--";
}

// noms des jours pour le bilan de la semaine
date_default_timezone_set('Europe/Paris');

$joursFrancais = array(
    1 => "Lundi",
    2 => "Mardi",
    3 => "Mercredi",
    4 => "Jeudi",
    5 => "Vendredi",
    6 => "Samedi",
    7 => "Dimanche"
);

$moisFrancais = array(
    1 => "janvier",
    2 => "février",
    3 => "mars",
    4 => "avril",
    5 => "mai",
    6 => "juin",
    7 => "juillet",
    8 => "août",
    9 => "septembre",
    10 => "octobre",
    11 => "novembre",
    12 => "décembre"
);

$numeroJourSemaine = date("N");
$numeroMois = date("n");

$dateFrancaise = $joursFrancais[$numeroJourSemaine] . " " . date("d") . " " . $moisFrancais[$numeroMois] . " " . date("Y");

// noms des jours pour le bilan de la semaine
$joursAbreg = array("Lun", "Mar", "Mer", "Jeu", "Ven", "Sam", "Dim");

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord</title>
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <?php $pageActive = 'dashboard'; require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <!-- contenue principale -->
    <main class="main">
        <header class="la_bar">
            <div>
                <h1 class="la_bar_title">Tableau de bord</h1>
                <p class="la_bar_subtitle">
                    Bonjour<?php if ($prenom != "") { echo ", " . htmlspecialchars($prenom); } ?>, voici votre résumé du jour
                </p>
            </div>
            <div class="la_bar_actions">
                <?php if ($alerteActive != "") { ?>
                    <div class="la_bar_alert la_bar_alert--danger">
                        <?php echo htmlspecialchars($alerteActive); ?>
                    </div>
                <?php } ?>
                <span class="topbar__date">
                    <?php echo $dateFrancaise; ?>
                </span>
            </div>
        </header>

        <!-- actions rapides : des liens vers les autres pages -->
        <section class="quick_actions">
            <a href="?page=glycemia-form" class="quick_action">
                <span class="quick_action_icon">G</span> Enregistrer une mesure
            </a>
            <a href="?page=nutrition-form" class="quick_action">
                <span class="quick_action_icon">N</span> Ajouter un repas
            </a>
            <a href="?page=glycemia-history" class="quick_action">
                <span class="quick_action_icon">H</span> Voir toutes les mesures
            </a>
            <a href="?page=medications" class="quick_action">
                <span class="quick_action_icon">M</span> Prendre maintenant
            </a>
            <a href="?page=stats" class="quick_action">
                <span class="quick_action_icon">R</span> Préparer un rapport
            </a>
        </section>

        <!-- rappels du jour, affiché seulement s'il y en a -->
        <?php if (count($rappels) > 0) { ?>
        <section class="rappels_bar">
            <span class="rappels_bar_label">rappels du jour</span>
            <?php foreach ($rappels as $r) { ?>
            <span class="rappels_bar_item rappels_bar_item--<?php echo htmlspecialchars($r['statut']); ?>">
                <?php echo htmlspecialchars($r['heure']); ?> — <?php echo htmlspecialchars($r['contexte']); ?>
                <?php if ($r['statut'] == 'en_attente') { ?>
                    <span class="rappels_bar_dot"></span>
                <?php } ?>
            </span>
            <?php } ?>
        </section>
        <?php } ?>

        <!-- les 4 cartes avec les chiffres principaux du jour -->
        <section class="grid">
            <div class="card">
                <div class="card_label">Glycémie — dernière mesure</div>
                <div class="card_value card_value--primary">
                    <?php echo htmlspecialchars($derniereMesure['valeur']); ?> <span class="card_unit">mg/dL</span>
                </div>
            </div>

            <div class="card">
                <div class="card_label">Repas enregistrés aujourd'hui</div>
                <div class="card_value card_value--primary">
                    <?php echo htmlspecialchars($nbRepasDuJour); ?>
                </div>
            </div>

            <div class="card">
                <div class="card_label">Médicaments pris / prévus</div>
                <div class="card_value">
                    <?php echo htmlspecialchars($medsPrises); ?><span class="card_sep">/</span><?php echo htmlspecialchars($medsPrevues); ?>
                </div>
            </div>

            <div class="card">
                <div class="card_label">Calories du jour</div>
                <div class="card_value card_value--primary">
                    <?php echo htmlspecialchars($caloriesDuJour); ?> <span class="card_unit">kcal</span>
                </div>
            </div>
        </section>

        <!-- corps de la page : repas + médicaments à gauche, tendance + objectif à droite -->
        <div class="content_grid">

            <div class="content_grid_left">

                <!-- liste des repas du jour -->
                <div class="card">
                    <div class="card_header">
                        <span class="card_title">Repas du jour</span>
                        <a href="?page=nutrition" class="card_meta">Voir la nutrition</a>
                    </div>
                    <div class="card_body">
                        <?php if (count($repasDuJour) == 0) { ?>
                            <div class="empty_state--sm">Aucun repas enregistré aujourd'hui.</div>
                        <?php } else { ?>
                            <?php foreach ($repasDuJour as $repas) { ?>
                            <div class="list_item">
                                <div class="list_item_main">
                                    <span class="list_item_title">
                                        <?php echo htmlspecialchars($repas['type']); ?> — <?php echo htmlspecialchars($repas['nom']); ?>
                                    </span>
                                    <span class="list_item_meta">
                                        <?php echo htmlspecialchars($repas['heure']); ?> · <?php echo htmlspecialchars($repas['calories']); ?> kcal
                                    </span>
                                </div>
                            </div>
                            <?php } ?>
                        <?php } ?>
                    </div>
                </div>

                <!-- liste des médicaments du jour -->
                <div class="card">
                    <div class="card_header">
                        <span class="card_title">Médicaments du jour</span>
                        <a href="?page=medications" class="card_meta">Voir tout</a>
                    </div>
                    <div class="card_body">
                        <?php if (count($medicamentsDuJour) == 0) { ?>
                            <div class="empty_state--sm">Aucun médicament prévu aujourd'hui.</div>
                        <?php } else { ?>
                            <?php foreach ($medicamentsDuJour as $med) {
                                // on choisit la couleur du point selon si le médicament a été pris
                                if ($med['statut'] === 'pris') {
                                    $couleurPoint = 'normal';
                                } elseif ($med['statut'] === 'manque') {
                                    $couleurPoint = 'bas';
                                } else {
                                    $couleurPoint = 'attente';
                                }
                            ?>
                            <div class="list_item">
                                <div class="list_item_main">
                                    <span class="list_item_title">
                                        <span class="dot dot--<?php echo $couleurPoint; ?>"></span>
                                        <?php echo htmlspecialchars($med['nom']); ?> — <?php echo htmlspecialchars($med['dosage']); ?>
                                    </span>
                                    <span class="list_item_meta"><?php echo htmlspecialchars($med['heure']); ?></span>
                                </div>
                                <?php if ($med['statut'] != 'fait') { ?>
                                    <button class="btn btn--sm btn--outline js-prendre-med" data-id="<?php echo (int)$med['id']; ?>">
                                        Prendre
                                    </button>
                                <?php } ?>
                            </div>
                            <?php } ?>
                        <?php } ?>
                    </div>
                </div>

            </div>

            <div class="content_grid_right">

                <!-- prochain rappel, affiché seulement s'il existe -->
                <?php if ($prochainRappel != null) { ?>
                <div class="card card_rappel">
                    <div class="card_body">
                        <div class="rappel_next_label">Prochain rappel</div>
                        <div class="rappel_next_time"><?php echo htmlspecialchars($prochainRappel['heure']); ?></div>
                        <div class="rappel_next_ctx"><?php echo htmlspecialchars($prochainRappel['contexte']); ?></div>
                    </div>
                </div>
                <?php } ?>

                <!-- petit graphique en barres avec les 7 derniers jours -->
                <div class="card">
                    <div class="card_header">
                        <span class="card_title">Bilan glycémique — 7 jours</span>
                    </div>
                    <div class="card_body">
                        <div class="bilan7">
                            <?php
                            for ($i = 0; $i < count($bilan7jours); $i++) {
                                $jour = $bilan7jours[$i];
                            ?>
                                <div class="bilan7_col">
                                    <div class="bilan7_bar bilan7_bar--<?php echo htmlspecialchars($jour['statut']); ?>"
                                         title="<?php echo htmlspecialchars($jour['valeur']); ?> mg/dL — <?php echo htmlspecialchars($jour['date']); ?>">
                                    </div>
                                    <div class="bilan7__day"><?php echo htmlspecialchars($joursAbreg[$i]); ?></div>
                                </div>
                            <?php } ?>
                        </div>
                        <div class="bilan7__legend">
                            <span class="legend_dot legend_dot_normal"></span> Normal
                            <span class="legend_dot legend_dot_eleve"></span> Élevé
                            <span class="legend_dot legend_dot_bas"></span> Bas
                        </div>
                    </div>
                </div>

                <!-- objectif médical du patient -->
                <div class="card">
                    <div class="card_header">
                        <span class="card_title">Objectif médical</span>
                    </div>
                    <div class="card_body">
                        <div class="list_item">
                            <div class="list_item_main">
                                <span class="list_item_title">HbA1c cible</span>
                                <span class="list_item_meta">
                                    Plage : <?php echo (int)$cibleMin; ?>–<?php echo (int)$cibleMax; ?> mg/dL
                                </span>
                            </div>
                            <strong class="valeur valeur--normal"><?php echo htmlspecialchars($hba1cCible); ?> %</strong>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>
</body>
</html>
