<?php
// Entry point: loads the admin dashboard controller.
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$data = require dirname(__DIR__) . '/app/controllers/admin/dashboard.php';
require dirname(__DIR__) . '/views/admin/dashboard.view.php';
