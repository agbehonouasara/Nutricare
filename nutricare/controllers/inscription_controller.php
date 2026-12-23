<?php
// [C] Contrôleur — parcours d'inscription : compte (étape 1) + onboarding médical (étapes 2 à 4).
require_once __DIR__ . '/../models/user.php';

class InscriptionController
{
    private User $model;

    public function __construct(PDO $pdo)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->model = new User($pdo);
    }

    // ── Étape 1 — compte + identité ────────────────────────────
    public function etapeCompte(): void
    {
        $errors  = [];
        $show_pw = isset($_GET['show_pw']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $prenom    = trim($_POST['prenom']          ?? '');
            $nom       = trim($_POST['nom']             ?? '');
            $email     = trim($_POST['email']           ?? '');
            $password  = $_POST['password']              ?? '';
            $confirm   = $_POST['confirm_password']      ?? '';
            $sexe      = $_POST['sexe']                  ?? '';
            $naissance = $_POST['date_naissance']        ?? '';
            $poids     = $_POST['poids']                 ?? '';
            $taille    = $_POST['taille']                ?? '';

            if (empty($prenom)) $errors['prenom'] = 'Le prénom est requis.';
            if (empty($nom))    $errors['nom']    = 'Le nom est requis.';

            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Adresse e-mail invalide.';
            } elseif ($this->model->emailExiste($email)) {
                $errors['email'] = 'Un compte existe déjà avec cet e-mail.';
            }

            if (strlen($password) < 8) {
                $errors['password'] = 'Minimum 8 caractères.';
            } elseif ($password !== $confirm) {
                $errors['confirm'] = 'Les mots de passe ne correspondent pas.';
            }

            if (empty($sexe)) $errors['sexe'] = 'Veuillez sélectionner.';

            if (empty($naissance)) {
                $errors['naissance'] = 'Date de naissance requise.';
            } else {
                $age = (new DateTime())->diff(new DateTime($naissance))->y;
                if ($age < 13) $errors['naissance'] = 'Vous devez avoir au moins 13 ans.';
            }

            if (!is_numeric($poids) || $poids < 20 || $poids > 300) {
                $errors['poids'] = 'Poids invalide (20–300 kg).';
            }
            if (!is_numeric($taille) || $taille < 50 || $taille > 250) {
                $errors['taille'] = 'Taille invalide (50–250 cm).';
            }

            if (empty($errors)) {
                $_SESSION['inscription'] = [
                    'prenom'         => $prenom,
                    'nom'            => $nom,
                    'email'          => $email,
                    'password'       => $password,
                    'sexe'           => $sexe,
                    'date_naissance' => $naissance,
                    'poids'          => $poids,
                    'taille'         => $taille,
                ];
                // Chemin simple : on est dans inscription/, etape2 est le voisin direct
                header('Location: inscription_etape2.php');
                exit;
            }

            // Repopulation : même clé 'date_naissance' que la vue attend
            $data = [
                'prenom'         => $prenom,
                'nom'            => $nom,
                'email'          => $email,
                'sexe'           => $sexe,
                'date_naissance' => $naissance,
                'poids'          => $poids,
                'taille'         => $taille,
            ];
        } else {
            $data = $_SESSION['inscription'] ?? [];
        }

        require __DIR__ . '/../pages/register.php';
    }

    // ── Dispatch étapes 2-4 ────────────────────────────────────
    public function etapeOnboarding(int $etape): void
    {
        // Garde : si session vide, retour à l'étape 1
        if (empty($_SESSION['inscription'])) {
            header('Location: inscription_etape1.php');
            exit;
        }

        match ($etape) {
            3       => $this->etapeTraitements(),
            4       => $this->etapeObjectifs(),
            default => $this->etapeTypeDiabete(),
        };
    }

    // ── Étape 2 — type de diabète ──────────────────────────────
    private function etapeTypeDiabete(): void
    {
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $type = $_POST['type_diabete'] ?? '';
            if (empty($type)) {
                $errors['type'] = 'Veuillez sélectionner votre type de diabète.';
            } else {
                $_SESSION['inscription']['type_diabete'] = $type;
                header('Location: inscription_etape3.php');
                exit;
            }
        }

        $etape    = 2;
        $selected = $_SESSION['inscription']['type_diabete'] ?? '';

        require __DIR__ . '/../pages/onboarding.php';
    }

    // ── Étape 3 — traitements ──────────────────────────────────
    private function etapeTraitements(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $noms     = $_POST['med_nom']     ?? [];
            $dosages  = $_POST['med_dosage']  ?? [];
            $horaires = $_POST['med_horaire'] ?? [];

            $lignes = [];
            foreach ($noms as $i => $nom) {
                $lignes[] = [
                    'nom'     => trim($nom),
                    'dosage'  => trim($dosages[$i] ?? ''),
                    'horaire' => trim($horaires[$i] ?? ''),
                ];
            }

            if (isset($_POST['add_row'])) {
                $lignes[] = ['nom' => '', 'dosage' => '', 'horaire' => ''];
                $_SESSION['inscription']['traitements'] = $lignes;
                header('Location: inscription_etape3.php');
                exit;
            }

            if (isset($_POST['remove_row'])) {
                $idx = (int)$_POST['remove_row'];
                array_splice($lignes, $idx, 1);
                if (empty($lignes)) $lignes = [['nom' => '', 'dosage' => '', 'horaire' => '']];
                $_SESSION['inscription']['traitements'] = $lignes;
                header('Location: inscription_etape3.php');
                exit;
            }

            if (isset($_POST['next'])) {
                $medicaments = array_values(array_filter($lignes, fn($l) => !empty($l['nom'])));
                $_SESSION['inscription']['traitements'] = $medicaments;
                header('Location: inscription_etape4.php');
                exit;
            }
        }

        $etape       = 3;
        $traitements = $_SESSION['inscription']['traitements'] ?? [['nom' => '', 'dosage' => '', 'horaire' => '']];
        if (empty($traitements)) $traitements = [['nom' => '', 'dosage' => '', 'horaire' => '']];

        require __DIR__ . '/../pages/onboarding.php';
    }

    // ── Étape 4 — objectifs médicaux + création du compte ──────
    private function etapeObjectifs(): void
    {
        $errors  = [];
        $success = false;
        $prenom  = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $hba1c    = trim($_POST['hba1c']    ?? '');
            $glyc_min = trim($_POST['glyc_min'] ?? '');
            $glyc_max = trim($_POST['glyc_max'] ?? '');

            if ($hba1c !== '' && (!is_numeric($hba1c) || $hba1c < 4 || $hba1c > 15)) {
                $errors['hba1c'] = 'Valeur HbA1c invalide (4–15 %).';
            }
            if ($glyc_min !== '' && (!is_numeric($glyc_min) || $glyc_min < 40 || $glyc_min > 400)) {
                $errors['glyc_min'] = 'Valeur invalide (40–400 mg/dL).';
            }
            if ($glyc_max !== '' && (!is_numeric($glyc_max) || $glyc_max < 40 || $glyc_max > 400)) {
                $errors['glyc_max'] = 'Valeur invalide (40–400 mg/dL).';
            }
            if ($glyc_min !== '' && $glyc_max !== '' && (float)$glyc_min >= (float)$glyc_max) {
                $errors['glyc_max'] = 'Le max doit être supérieur au min.';
            }

            if (empty($errors)) {
                $_SESSION['inscription']['objectifs'] = compact('hba1c', 'glyc_min', 'glyc_max');

                $donnees  = array_merge(
                    $_SESSION['inscription'],
                    $_SESSION['inscription']['objectifs']
                );
                $resultat = $this->model->creerCompte($donnees);

                if ($resultat === false) {
                    $errors['global'] = 'Une erreur est survenue (email déjà utilisé ou problème serveur). Veuillez réessayer.';
                } else {
                    $prenom = $_SESSION['inscription']['prenom'] ?? '';
                    unset($_SESSION['inscription']);
                    $success = true;
                }
            }
        }

        $etape       = 4;
        $inscription = $_SESSION['inscription'] ?? [];
        $obj         = $inscription['objectifs'] ?? [];

        require __DIR__ . '/../pages/onboarding.php';
    }
}
