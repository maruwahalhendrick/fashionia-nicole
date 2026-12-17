<?php
// Entry point: loads the admin products controller.
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$data = require dirname(__DIR__) . '/app/controllers/admin/products.php';
require dirname(__DIR__) . '/views/admin/products.view.php';
