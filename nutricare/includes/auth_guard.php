<?php
// Garde d'authentification — à inclure en première ligne des pages protégées.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['utilisateur'])) {
    header('Location: ?page=login');
    exit;
}

// ── Utilitaire date en français ────────────────────────────────
// Disponible dans toutes les pages protégées via ce require_once.
if (!function_exists('dateFr')) {
    /**
     * Formate une date en français.
     * @param string      $format Format PHP (ex: 'l d F Y')
     * @param string|null $date   Date à formater (défaut = aujourd'hui). Format Y-m-d ou timestamp.
     */
    function dateFr(string $format, ?string $date = null): string
    {
        static $jours = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
        static $mois  = ['Janvier','Février','Mars','Avril','Mai','Juin',
                          'Juillet','Août','Septembre','Octobre','Novembre','Décembre'];

        $ts = $date ? strtotime($date) : time();

        return strtr(date($format, $ts), [
            date('l', $ts) => $jours[(int)date('w', $ts)],
            date('F', $ts) => $mois[(int)date('n', $ts) - 1],
        ]);
    }
}
