<?php
// Entry point: loads customer reviews controller.
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/reviews.php';
require __DIR__ . '/views/store/reviews.view.php';
