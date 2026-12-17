<?php
// Entry point: loads the admin marketing controller.
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$data = require dirname(__DIR__) . '/app/controllers/admin/marketing.php';
require dirname(__DIR__) . '/views/admin/marketing.view.php';
