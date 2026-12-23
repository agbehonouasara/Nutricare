<?php
// Point d'entrée — étape 4 (objectifs médicaux + création du compte). Logique : controllers/inscription_controller.php
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../controllers/inscription_controller.php';

(new InscriptionController($pdo))->etapeOnboarding(4);
