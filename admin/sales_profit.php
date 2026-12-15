<?php
// LOCKED ENTRY-POINT: Do not edit directly. Edit app/controllers/admin/ (Backend) or views/admin/ (Frontend).
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$data = require dirname(__DIR__) . '/app/controllers/admin/sales_profit.php';
require dirname(__DIR__) . '/views/admin/sales_profit.view.php';
