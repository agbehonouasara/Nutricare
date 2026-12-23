<?php
//  Vue  Connexion
// Variables fournies par LoginController::index() : $error
$error ??= '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare+ — Connexion</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500&family=Instrument+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>

<div class="bloc">
    <div class="login_box">
        <h1>Bienvenue</h1>
        <p>Pas encore de compte ? <a href="inscription/inscription_etape1.php">S'inscrire</a></p>

        <?php if ($error !== ''): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form class="form" method="POST">
            <div>
                <label for="mail">Adresse e-mail</label>
                <input type="email" id="mail" name="mail"
                       placeholder="exemple@gmail.com" required
                       value="<?= htmlspecialchars($_POST['mail'] ?? '') ?>">
            </div>

            <div>
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>
            </div>

            <div class="options">
                <label>
                    <input type="checkbox" name="rappel-toi"> Rester connecté
                </label>
                <a href="#">Mot de passe oublié ?</a>
            </div>

            <button type="submit">Se connecter</button>
        </form>
    </div>

    <div class="logo_box">
        <div class="cercle">
            <img src="assets/img/Logo.png" alt="NutriCare+">
        </div>
    </div>
</div>

</body>
</html>
