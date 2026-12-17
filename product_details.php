<?php
// Entry point: loads the product details controller.
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/product_details.php';
require __DIR__ . '/views/store/product_details.view.php';
