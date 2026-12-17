<?php
// Entry point: loads the admin orders controller.
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$data = require dirname(__DIR__) . '/app/controllers/admin/orders.php';
require dirname(__DIR__) . '/views/admin/orders.view.php';
