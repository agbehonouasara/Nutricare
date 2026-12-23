<?php
// [V] Vue — Écran de démarrage (page publique, full-page standalone)
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare+</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,700;1,500&family=Instrument+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --green-deep:  #052e2c;
            --green-mid:   #0f6e56;
            --green-main:  #1d9e75;
            --green-light: #5dcaa5;
            --green-pale:  #e1f5ee;
            --text:        #1a1e1d;
            --text-muted:  #5c6b67;
            --bg:          #f4f8f7;
            --white:       #ffffff;
        }

        html, body {
            height: 100%;
        }

        body {
            font-family: 'Instrument Sans', sans-serif;
            background: var(--bg);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            color: var(--text);
            overflow: hidden;
        }

        /* ── Cercles décoratifs ── */
        .bg-blob {
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }
        .bg-blob--tl {
            width: 560px; height: 560px;
            top: -220px; left: -180px;
            background: radial-gradient(circle, #b8f0da 0%, transparent 70%);
            opacity: 0.55;
        }
        .bg-blob--br {
            width: 420px; height: 420px;
            bottom: -160px; right: -130px;
            background: radial-gradient(circle, #a0e8c8 0%, transparent 70%);
            opacity: 0.45;
        }
        .bg-blob--mid {
            width: 200px; height: 200px;
            top: 50%; left: 15%;
            transform: translateY(-50%);
            background: radial-gradient(circle, #d4f5ea 0%, transparent 70%);
            opacity: 0.4;
        }

        /* ── Conteneur principal ── */
        .home-wrap {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 2rem 1.5rem;
            animation: fadeUp 0.65s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(28px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── Logo ── */
        .home-logo {
            width: 150px;
            height: 150px;
            object-fit: contain;
            margin-bottom: 1.5rem;
            filter: drop-shadow(0 8px 24px rgba(29, 158, 117, 0.28));
            animation: logoPop 0.8s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes logoPop {
            from { opacity: 0; transform: scale(0.78); }
            to   { opacity: 1; transform: scale(1); }
        }

        /* ── Nom & tagline ── */
        .home-name {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.4rem, 6vw, 3.6rem);
            font-weight: 700;
            color: var(--green-deep);
            letter-spacing: -0.02em;
            line-height: 1.1;
        }

        .home-name span {
            color: var(--green-main);
        }

        .home-tagline {
            margin-top: 0.6rem;
            font-size: 1rem;
            font-weight: 300;
            color: var(--text-muted);
            letter-spacing: 0.01em;
        }

        /* ── Séparateur ── */
        .home-divider {
            width: 48px;
            height: 3px;
            background: linear-gradient(90deg, var(--green-main), var(--green-light));
            border-radius: 99px;
            margin: 1.8rem auto 2rem;
        }

        /* ── Boutons ── */
        .home-actions {
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
            width: 100%;
            max-width: 300px;
        }

        .btn-home {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            font-family: 'Instrument Sans', sans-serif;
            font-size: 1rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
        }

        .btn-home:hover  { transform: translateY(-2px); }
        .btn-home:active { transform: translateY(0); }

        .btn-home--primary {
            background: linear-gradient(135deg, var(--green-mid) 0%, var(--green-main) 100%);
            color: var(--white);
            box-shadow: 0 6px 20px rgba(29, 158, 117, 0.38);
        }
        .btn-home--primary:hover {
            box-shadow: 0 10px 28px rgba(29, 158, 117, 0.50);
            background: linear-gradient(135deg, var(--green-deep) 0%, var(--green-mid) 100%);
        }

        .btn-home--secondary {
            background: var(--white);
            color: var(--green-deep);
            border: 1.5px solid #c6ddd9;
            box-shadow: 0 2px 8px rgba(5, 46, 44, 0.07);
        }
        .btn-home--secondary:hover {
            background: var(--green-pale);
            border-color: var(--green-light);
            box-shadow: 0 6px 16px rgba(5, 46, 44, 0.10);
        }

        /* ── Pied de page discret ── */
        .home-footer {
            position: fixed;
            bottom: 1.4rem;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.78rem;
            color: #9aadaa;
            white-space: nowrap;
        }
    </style>
</head>
<body>

    <div class="bg-blob bg-blob--tl"></div>
    <div class="bg-blob bg-blob--br"></div>
    <div class="bg-blob bg-blob--mid"></div>

    <div class="home-wrap">

        <img src="assets/img/Logo.png" alt="Logo NutriCare+" class="home-logo">

        <h1 class="home-name">NutriCare<span>+</span></h1>
        <p class="home-tagline">Suivi médical personnalisé du diabète</p>

        <div class="home-divider"></div>

        <div class="home-actions">
            <a href="?page=login" class="btn-home btn-home--primary">
                Se connecter
            </a>
            <a href="?page=register" class="btn-home btn-home--secondary">
                Créer un compte
            </a>
        </div>

    </div>

    <p class="home-footer">NutriCare+ &copy; <?= date('Y') ?> &mdash; Application médicale</p>

</body>
</html>
