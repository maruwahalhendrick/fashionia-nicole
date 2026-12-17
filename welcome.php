<?php
// Entry point: loads the welcome controller.
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/welcome.php';
require __DIR__ . '/views/store/welcome.view.php';
