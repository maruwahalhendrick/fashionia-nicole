<?php
// Entry point: loads the login controller.
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/login.php';
require __DIR__ . '/views/store/login.view.php';
