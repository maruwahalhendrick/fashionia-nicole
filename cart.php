<?php
// Entry point: loads the cart controller.
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/cart.php';
require __DIR__ . '/views/store/cart.view.php';
