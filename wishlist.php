<?php
// Entry point: loads the customer wishlist controller.
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/wishlist.php';
require __DIR__ . '/views/store/wishlist.view.php';
