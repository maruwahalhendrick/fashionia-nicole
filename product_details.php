<?php
// LOCKED ENTRY-POINT: Do not edit directly. Edit app/controllers/ (Backend) or views/store/ (Frontend).
require_once __DIR__ . '/includes/bootstrap.php';
$data = require __DIR__ . '/app/controllers/product_details.php';
require __DIR__ . '/views/store/product_details.view.php';
