<?php
// Entry point: loads the order tracking controller.
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/track_order.php';
require __DIR__ . '/views/store/track_order.view.php';
