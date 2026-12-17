<?php
// Entry point: loads the admin login controller.
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$data = require dirname(__DIR__) . '/app/controllers/admin/login.php';
require dirname(__DIR__) . '/views/admin/login.view.php';
