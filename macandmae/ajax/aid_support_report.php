<?php

require_once __DIR__ . '/../controllers/AidSupportReportController.php';

$controller = new AidSupportReportController();
$controller->download($_GET);
