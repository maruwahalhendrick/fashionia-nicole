<?php
// Entry point: loads the storefront controller.
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/index.php';
require __DIR__ . '/views/store/index.view.php';
