<?php
/**
 * includes/sidebar.php — Sidebar de navigation partagée.
 * Variables attendues :
 *   $pageActive      (string) — 'dashboard','glycemia','nutrition','medications','stats','profile'
 *   $utilisateur     (array)  — ['prenom', 'email']
 *   $alertMedicament (bool)   — badge sur Médicaments (optionnel)
 */
$pageActive      ??= '';
$utilisateur     ??= [];
$alertMedicament ??= false;

$nav = [
    'PRINCIPAL' => [
        'dashboard'   => ['label' => 'Tableau de bord', 'icon' => 'D'],
        'glycemia'    => ['label' => 'Glycémie',         'icon' => 'G'],
        'nutrition'   => ['label' => 'Nutrition',        'icon' => 'N'],
        'medications' => ['label' => 'Médicaments',      'icon' => 'M'],
        'stats'       => ['label' => 'Statistiques',     'icon' => 'S'],
    ],
    'COMPTE' => [
        'profile'     => ['label' => 'Profil & Paramètres', 'icon' => 'P'],
    ],
];

$hrefs = [
    'dashboard'   => '?page=dashboard',
    'glycemia'    => '?page=glycemia',
    'nutrition'   => '?page=nutrition',
    'medications' => '?page=medications',
    'stats'       => '?page=stats',
    'profile'     => '?page=profil',
];

$initiale = mb_strtoupper(mb_substr($utilisateur['prenom'] ?? '?', 0, 1));
?>
<aside class="barre">
    <div class="barre_brand">
        <span class="barre_logo">
            <img src="assets/img/Logo.png" alt="logo">
        </span>
        <div>
            <div class="barre_app_name">NutriCare+</div>
            <div class="barre_tagline">Édition Médicale</div>
        </div>
    </div>

    <nav class="barre_nav">
        <?php foreach ($nav as $section => $items): ?>
        <div class="barre_section_label"><?= $section ?></div>
        <?php foreach ($items as $key => $item):
            $isActive = $pageActive === $key;
            $href     = $hrefs[$key] ?? '#';
            $badge    = ($key === 'medications' && $alertMedicament);
        ?>
        <a href="<?= $href ?>" class="barre_link<?= $isActive ? ' barre_link--active' : '' ?>">
            <span class="barre_icon"><?= $item['icon'] ?></span>
            <?= htmlspecialchars($item['label']) ?>
            <?php if ($badge): ?>
                <span class="barre_badge">!</span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="barre_user">
        <div class="barre_avatar"><?= $initiale ?></div>
        <div>
            <div class="barre_user_name"><?= htmlspecialchars($utilisateur['prenom'] ?? 'Utilisateur') ?></div>
            <div class="barre_user_meta"><?= htmlspecialchars($utilisateur['email'] ?? '') ?></div>
        </div>
    </div>
</aside>
