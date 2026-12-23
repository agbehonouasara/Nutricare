<?php
// ── Bootstrap : connexion BDD + contrôleur ───────────────────────
// La garde !isset($mesures) évite un double bootstrap si index.php
// a déjà appelé collectData() avant de require ce fichier.
require_once __DIR__ . '/../includes/auth_guard.php';

if (!isset($mesures)) {
    require_once __DIR__ . '/../config/db_connect.php';
    require_once __DIR__ . '/../controllers/glycemia_controller.php';
    $userId = (int)($_SESSION['utilisateur']['id_utilisateur'] ?? 0);
    extract((new GlycemiaController($pdo, $userId))->collectData());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>glycémie</title>
    <link rel="stylesheet" href="assets/css/glycemie.css">
</head>
<body>
    <?php $pageActive = 'glycemia'; require_once __DIR__ . '/../includes/sidebar.php'; ?>
    <!-- contenue principale  -->
     <main class="main">
        <header class="la_bar">
        <div>
            <h1 class="la_bar_title">Glycémie</h1>
            <p class="la_bar_subtitle">Suivez, enrégistrez et analysez votre taux de glycémie</p>
        </div>
        <div class="la_bar_actions">
            <?php if (!empty($alertCible)):?>
                 <div class=" la_bar_alert la_bar_alert--danger">
                    Glycémie au-dessus de la cible
                </div>
             <?php endif; ?>
            <span class="topbar__date">
                 <?= dateFr('l d F Y') ?>
            </span>
            <a href="?page=glycemia-form" class="btn btn--primary">+ Ajouter une mesure</a>
            <a href="?page=glycemia-history" class="btn btn--outline">Journal</a>
            <a href="?page=glycemia&action=export-csv" class="btn btn--outline">Export CSV</a>
        </div>
       </header>

       <!-- partie rappel pour prendre ça glycémie  -->
        <?php if (!empty($rappels)): ?>
        <section class=" rappels_bar">
            <span class="rappels_bar_label"> rappels du jour</span>
            <?php foreach ($rappels as $r): ?>
            <span class="rappels_bar_item rappels_bar_item--<?= htmlspecialchars($r['statut']) ?>">
                <?= htmlspecialchars($r['heure']) ?> — <?= htmlspecialchars($r['contexte']) ?>
                <?php if ($r['statut'] === 'en_attente'): ?>
                    <span class="rappels_bar_dot"></span>
                <?php elseif ($r['statut'] === 'fait'): ?>

                <?php endif; ?>
            </span>
            <?php endforeach; ?>

        </section>
        <?php endif; ?>

        <!-- les cards de moyenne et de mesures du jour -->
         <section class="grid">
            <div class="card">
                <div class="card_label">Moyenne du jour</div>
                <div class="card_value card_value--primary">
                    <?= htmlspecialchars($statsDuJour['moyenne'] ?? '--') ?> <span class="card_unit">mg/dL</span>
                </div>
            </div>

             <div class="card">
                <div class="card_label">Mesure du jour</div>
                <div class="card_value card_value--primary">
                    <?= htmlspecialchars($statsDuJour['nbMesures'] ?? '0') ?>
                </div>
            </div>

            <div class="card">
                <div class="card_label">Plus basse / Plus haute </div>
                <div class="card_value">
                    <span class="card_low"><?= htmlspecialchars($statsDuJour['min'] ?? '--') ?></span>
                    <span class="card_sep"></span>
                    <span class="card_high"><?= htmlspecialchars($statsDuJour['max'] ?? '--') ?></span>
                    <span class="card_unit">mg/dL</span>

                </div>
            </div>
         </section>

          <!-- grille principale : gauche = tendance+formulaire / droite = mesures+bilan+rappel -->
        <div class="content_grid">

        <!-- colonne gauche : tendance + formulaire -->
         <div class="content_grid_left">

            <!-- tendance glycémique -->
            <div class="card">
                <div class="card_header">
                    <span class="card_title">Tendance glycémique — Aujourd'hui</span>
                    <span class="card_meta">Cible : <?= (int)($cibleMin ?? 70) ?>–<?= (int)($cibleMax ?? 120) ?> mg/dL</span>
                </div>
                <div class="card_body">
                    <canvas id="chartGlycemie" height="140"></canvas>
                </div>
            </div>

            <!-- formulaire d'ajout et d'édition -->
            <div class="card" id="formCard">
                <div class="card_header">
                    <span class="card_title" id="formTitle">Ajouter une mesure</span>
                </div>
                <div class="card_body">
                    <form method="POST" action="?page=glycemia" id="formMesure">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                        <input type="hidden" name="id_mesure" id="inputIdMesure" value="">

                        <div class="form_group">
                            <label class="form_label" for="valeur">Valeur glycémique (mg/dL)</label>
                            <input type="number" id="valeur" name="valeur"
                                   class="form_input" placeholder="ex. 126" min="20" max="600" required>
                        </div>

                        <div class="form_group">
                            <label class="form_label">Contexte</label>
                            <div class="btn-group" role="group">
                                <input type="radio" name="contexte" id="ctx_jejun" value="À jeun" class="btn-group_radio">
                                <label for="ctx_jejun" class="btn-group_label">À jeun</label>
                                <input type="radio" name="contexte" id="ctx_repas" value="Post-repas" class="btn-group_radio" checked>
                                <label for="ctx_repas" class="btn-group_label">Post-repas</label>
                                <input type="radio" name="contexte" id="ctx_sport" value="Sport" class="btn-group_radio">
                                <label for="ctx_sport" class="btn-group_label">Sport</label>
                            </div>
                        </div>

                        <div class="form_group">
                            <label class="form_label" for="heure">Heure</label>
                            <input type="time" id="heure" name="heure"
                                   class="form_input" value="<?= date('H:i') ?>" required>
                        </div>

                        <div class="form_group">
                            <label class="form_label" for="notes">Notes (facultatif)</label>
                            <input type="text" id="notes" name="notes"
                                   class="form_input" placeholder="ex. Après dîner : steak frite">
                        </div>

                        <button type="submit" class="btn btn--primary btn--full" id="btnSubmit">
                            Enregistrer la mesure
                        </button>
                        <button type="button" class="btn btn--outline btn--full js-cancel-edit" id="btnCancel" style="display:none;margin-top:8px;">
                            Annuler la modification
                        </button>
                    </form>
                </div>
            </div>

         </div><!-- fin colonne gauche -->

        <!-- colonne de droite : tableau + bilan + rappel -->
         <div class="content_grid_right">

         <!-- tableau de toutes les mesures -->
           <div class="card">
                <div class="card_header">
                    <span class="card_title">Toutes les mesures — <?= dateFr('d F Y') ?></span>
                </div>
                <div class="card_body card_body--no-pad">
                    <?php if (empty($mesures)): ?>
                        <div class="empty_state">
                            <p>Aucune mesure enregistrée aujourd'hui.</p>
                            <button class="btn btn--primary js-open-form">Ajouter la première mesure</button>
                        </div>
                    <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Heure</th>
                                <th>Valeur</th>
                                <th>Contexte</th>
                                <th>Statut</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mesures as $m): ?>
                            <tr>
                                <td><?= htmlspecialchars($m['heure']) ?></td>
                                <td>
                                    <strong class="valeur valeur--<?= htmlspecialchars($m['statut_code']) ?>">
                                        <?= htmlspecialchars($m['valeur']) ?> mg/dL
                                    </strong>
                                </td>
                                <td><?= htmlspecialchars($m['contexte']) ?></td>
                                <td>
                                    <span class="badge badge--<?= htmlspecialchars($m['statut_code']) ?>">
                                        <?= htmlspecialchars($m['statut_label']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?page=glycemia-form&id=<?= (int)$m['id'] ?>"
                                       class="btn btn--sm btn--outline">
                                        Modifier
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
           </div>

         <!-- maintenant attaquons le bilan sur les 7 jours qui va reférencer les données pris au cours de la semaines sur le taux de glycémie du patient -->

         <div class="card">
            <div class="card_header">
                <span class="card_title">Bilan des 7 jours</span>
            </div>
            <div class=" card_body">
                <div class="bilan7">
                     <?php
                        $joursAbreg = ['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'];
                        foreach ($bilan7jours ?? [] as $i => $jour):
                        ?>
                        <div class="bilan7_col">
                            <div class="bilan7_bar bilan7_bar--<?= htmlspecialchars($jour['statut']) ?>"
                                 title="<?= htmlspecialchars($jour['valeur'] ?? '--') ?> mg/dL — <?= htmlspecialchars($jour['date']) ?>">
                            </div>
                            <div class="bilan7__day"><?= htmlspecialchars($joursAbreg[$i] ?? '') ?></div>
                        </div>
                        <?php endforeach; ?>
                </div>
                    <div class="bilan7__legend">
                        <span class="legend_dot legend_dot_normal"></span> Normal
                        <span class="legend_dot legend_dot_eleve"></span> Élevé
                        <span class="legend_dot legend_dot_bas"></span> Bas
                    </div>
            </div>
         </div>
         <!-- les rappel de prise de glycémie dans le sang afin de le renseinger sur l'appliation  -->

         <?php if (!empty($prochainRappel)): ?>
            <div class="card card_rappel">
                <div class="card_body">
                    <div class="rappel_next_label">Prochain rappel</div>
                    <div class="rappel_next_time"><?= htmlspecialchars($prochainRappel['heure']) ?></div>
                    <div class="rappel_next_ctx"><?= htmlspecialchars($prochainRappel['contexte']) ?></div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <script>
        const CHART_DATA = {
            labels:   <?= json_encode(array_column($mesures ?? [], 'heure'), JSON_HEX_TAG | JSON_HEX_AMP) ?>,
            values:   <?= json_encode(array_map('intval', array_column($mesures ?? [], 'valeur')), JSON_HEX_TAG | JSON_HEX_AMP) ?>,
            cibleMin: <?= (int)($cibleMin ?? 70) ?>,
            cibleMax: <?= (int)($cibleMax ?? 120) ?>
        };
    </script>
    <script src="assets/js/glycemie.js"></script>
</body>
</html>
