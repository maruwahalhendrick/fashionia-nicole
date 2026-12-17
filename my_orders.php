<?php
// Entry point: loads the order history controller.
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/my_orders.php';
require __DIR__ . '/views/store/my_orders.view.php';
