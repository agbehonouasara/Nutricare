<?php
// Point d'entrée — étape 1 (compte + identité). Logique : controllers/inscription_controller.php
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../controllers/inscription_controller.php';

(new InscriptionController($pdo))->etapeCompte();
