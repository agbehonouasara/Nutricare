<?php
// [V] Vue — Inscription : étape 1 (compte + identité)
// Variables fournies par InscriptionController::etapeCompte() — valeurs par
// défaut ci-dessous pour rester robuste si le fichier est ouvert directement.
$data     ??= [];
$errors   ??= [];
$show_pw  ??= false;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare+ — Inscription</title>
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
        <div class="main-header">
            <h1>Identité</h1>
            <p>informations personnelles</p>
        </div>

        <form method="POST" action="">

            <div class="form-grid">
                <div class="field">
                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" placeholder="Marie"
                           value="<?= htmlspecialchars($data['prenom'] ?? '') ?>"
                           class="<?= isset($errors['prenom']) ? 'is-error' : '' ?>">
                    <?php if (isset($errors['prenom'])): ?>
                        <span class="error-msg"><?= $errors['prenom'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" placeholder="Dupont"
                           value="<?= htmlspecialchars($data['nom'] ?? '') ?>"
                           class="<?= isset($errors['nom']) ? 'is-error' : '' ?>">
                    <?php if (isset($errors['nom'])): ?>
                        <span class="error-msg"><?= $errors['nom'] ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" placeholder="marie.dupont@email.com"
                       value="<?= htmlspecialchars($data['email'] ?? '') ?>"
                       class="<?= isset($errors['email']) ? 'is-error' : '' ?>">
                <?php if (isset($errors['email'])): ?>
                    <span class="error-msg"><?= $errors['email'] ?></span>
                <?php endif; ?>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="password">Mot de passe</label>
                    <div class="pw-wrap">
                        <input type="<?= $show_pw ? 'text' : 'password' ?>"
                               id="password" name="password" placeholder="8 caractères min."
                               class="<?= isset($errors['password']) ? 'is-error' : '' ?>">
                        <a href="?show_pw=<?= $show_pw ? '0' : '1' ?>#password"
                           class="pw-toggle" title="<?= $show_pw ? 'Masquer' : 'Afficher' ?>">
                            <?= $show_pw ? '🙈' : '👁' ?>
                        </a>
                    </div>
                    <?php if (isset($errors['password'])): ?>
                        <span class="error-msg"><?= $errors['password'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="confirm_password">Confirmation</label>
                    <div class="pw-wrap">
                        <input type="<?= $show_pw ? 'text' : 'password' ?>"
                               id="confirm_password" name="confirm_password"
                               placeholder="Répéter le mot de passe"
                               class="<?= isset($errors['confirm']) ? 'is-error' : '' ?>">
                    </div>
                    <?php if (isset($errors['confirm'])): ?>
                        <span class="error-msg"><?= $errors['confirm'] ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="date_naissance">Date de naissance <span class="label-hint">(min. 13 ans)</span></label>
                    <input type="date" id="date_naissance" name="date_naissance"
                           max="<?= (new DateTime('-13 years'))->format('Y-m-d') ?>"
                           value="<?= htmlspecialchars($data['date_naissance'] ?? '') ?>"
                           class="<?= isset($errors['naissance']) ? 'is-error' : '' ?>">
                    <?php if (isset($errors['naissance'])): ?>
                        <span class="error-msg"><?= $errors['naissance'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="sexe">Sexe</label>
                    <select id="sexe" name="sexe" class="<?= isset($errors['sexe']) ? 'is-error' : '' ?>">
                        <option value="" disabled <?= empty($data['sexe']) ? 'selected' : '' ?>>Sélectionner</option>
                        <option value="f"  <?= ($data['sexe'] ?? '') === 'f'  ? 'selected' : '' ?>>Femme</option>
                        <option value="m"  <?= ($data['sexe'] ?? '') === 'm'  ? 'selected' : '' ?>>Homme</option>
                        <option value="nb" <?= ($data['sexe'] ?? '') === 'nb' ? 'selected' : '' ?>>Non-binaire</option>
                        <option value="nr" <?= ($data['sexe'] ?? '') === 'nr' ? 'selected' : '' ?>>Préfère ne pas préciser</option>
                    </select>
                    <?php if (isset($errors['sexe'])): ?>
                        <span class="error-msg"><?= $errors['sexe'] ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="poids">Poids <span class="label-hint">(kg)</span></label>
                    <input type="number" id="poids" name="poids" placeholder="70"
                           min="20" max="300" step="0.1"
                           value="<?= htmlspecialchars($data['poids'] ?? '') ?>"
                           class="<?= isset($errors['poids']) ? 'is-error' : '' ?>">
                    <?php if (isset($errors['poids'])): ?>
                        <span class="error-msg"><?= $errors['poids'] ?></span>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="taille">Taille <span class="label-hint">(cm)</span></label>
                    <input type="number" id="taille" name="taille" placeholder="170"
                           min="50" max="250"
                           value="<?= htmlspecialchars($data['taille'] ?? '') ?>"
                           class="<?= isset($errors['taille']) ? 'is-error' : '' ?>">
                    <?php if (isset($errors['taille'])): ?>
                        <span class="error-msg"><?= $errors['taille'] ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn-submit">Continuer →</button>
            <p class="login-link">Vous avez un compte ? <a href="../pages/login.php">Se connecter</a></p>

        </form>
    </main>
</div>

</body>
</html>
