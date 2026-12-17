<?php
// Entry point: loads the order success controller.
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/order_success.php';
require __DIR__ . '/views/store/order_success.view.php';
