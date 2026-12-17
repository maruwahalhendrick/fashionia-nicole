<?php
// Entry point: loads the admin sales and profit controller.
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$data = require dirname(__DIR__) . '/app/controllers/admin/sales_profit.php';
require dirname(__DIR__) . '/views/admin/sales_profit.view.php';
