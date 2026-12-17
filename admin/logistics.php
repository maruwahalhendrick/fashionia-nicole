<?php
// Entry point: loads the admin delivery controller.
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$data = require dirname(__DIR__) . '/app/controllers/admin/logistics.php';
require dirname(__DIR__) . '/views/admin/logistics.view.php';
