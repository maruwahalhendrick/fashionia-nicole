<?php
// Entry point: loads the checkout controller.
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/checkout.php';
require __DIR__ . '/views/store/checkout.view.php';
