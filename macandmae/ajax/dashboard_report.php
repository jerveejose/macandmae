<?php

require_once __DIR__ . '/../controllers/DashboardReportController.php';

$controller = new DashboardReportController();
$controller->download($_GET);
