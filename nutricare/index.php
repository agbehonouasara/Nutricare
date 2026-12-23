<?php
/**
 * Front Controller — point d'entrée unique de NutriCare+.
 *
 * Routing par ?page=xxx (query string).
 * Pages avec DOCTYPE propre : gérées dans le switch avec exit.
 * Pages "fragment" : enveloppées par le gabarit HTML ci-dessous.
 */

session_start();
require_once __DIR__ . '/config/db_connect.php';

$page   = $_GET['page'] ?? 'home';
$userId = (int)($_SESSION['utilisateur']['id_utilisateur'] ?? 0);

$pagesPubliques = ['home', 'login', 'register'];
$estConnecte    = !empty($_SESSION['utilisateur']);

// ── Authentification ──────────────────────────────────────────────────────────
if (!in_array($page, $pagesPubliques, true) && !$estConnecte) {
    header('Location: ?page=login');
    exit;
}

// ── Pages avec DOCTYPE propre (HTML complet + exit) ───────────────────────────
switch ($page) {

    case 'home':
        require __DIR__ . '/pages/home.php';
        exit;

    case 'login':
        require_once __DIR__ . '/controllers/login_controller.php';
        (new Login_controller($pdo))->index();
        exit;

    case 'register':
        header('Location: inscription/inscription_etape1.php');
        exit;

    case 'dashboard':
        require_once __DIR__ . '/controllers/dashboard_controller.php';
        $ctrl = new DashboardController($pdo, $userId);
        extract($ctrl->collectData());
        require __DIR__ . '/pages/dashboard.php';
        exit;

    case 'glycemia':
        require_once __DIR__ . '/controllers/glycemia_controller.php';
        $ctrl = new GlycemiaController($pdo, $userId);
        extract($ctrl->collectData());
        require __DIR__ . '/pages/glycemia.php';
        exit;

    case 'glycemia-form':
        require __DIR__ . '/pages/glycemia_form.php';
        exit;

    case 'glycemia-history':
        require __DIR__ . '/pages/glycemia_history.php';
        exit;

    case 'profil':
        require_once __DIR__ . '/controllers/user_controller.php';
        $ctrl = new UserController($pdo);
        extract($ctrl->collectData());
        require __DIR__ . '/pages/profile.php';
        exit;

    case 'medications':
        require __DIR__ . '/pages/medications.php';
        exit;

    case 'medications-form':
        require __DIR__ . '/pages/medications_form.php';
        exit;

    case 'stats':
        require __DIR__ . '/pages/stats.php';
        exit;

    case 'nutrition':
        require_once __DIR__ . '/controllers/nutrition_controller.php';
        (new NutritionController($pdo, $userId))->index();
        exit;

    case 'nutrition-form':
        require_once __DIR__ . '/controllers/nutrition_controller.php';
        (new NutritionController($pdo, $userId))->formulaire();
        exit;

    case 'medications-history':
        require_once __DIR__ . '/controllers/medicament_controller.php';
        $ctrl = new MedicamentController($pdo);
        extract($ctrl->collectHistorique());
        require __DIR__ . '/pages/medications_history.php';
        exit;
}

// ── Pages fragment (enveloppées par le gabarit) ───────────────────────────────
$routes = [
    'food-advice' => 'pages/food_advice.php',
    '404'         => 'pages/404.php',
];

$fichierPage = $routes[$page] ?? null;
if ($fichierPage === null) {
    http_response_code(404);
    $fichierPage = 'pages/404.php';
}

$titres = [
    'food-advice' => 'Conseils alimentaires — NutriCare+',
    '404'         => 'Page introuvable — NutriCare+',
];
$titre = $titres[$page] ?? 'NutriCare+';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titre) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500&family=Instrument+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>

<?php if ($estConnecte): ?>
<nav class="nav-app">
    <a href="?page=dashboard"   class="nav-link <?= $page === 'dashboard'  ? 'active' : '' ?>">Tableau de bord</a>
    <a href="?page=glycemia"    class="nav-link <?= $page === 'glycemia'   ? 'active' : '' ?>">Glycémie</a>
    <a href="?page=nutrition"   class="nav-link <?= $page === 'nutrition'  ? 'active' : '' ?>">Nutrition</a>
    <a href="?page=medications" class="nav-link <?= $page === 'medications'? 'active' : '' ?>">Médicaments</a>
    <a href="?page=stats"       class="nav-link <?= $page === 'stats'      ? 'active' : '' ?>">Statistiques</a>
    <a href="?page=food-advice" class="nav-link <?= $page === 'food-advice'? 'active' : '' ?>">Conseils</a>
    <a href="?page=profil"      class="nav-link <?= $page === 'profil'     ? 'active' : '' ?>">Profil</a>
</nav>
<?php endif; ?>

<main>
    <?php require __DIR__ . '/' . $fichierPage; ?>
</main>

</body>
</html>
