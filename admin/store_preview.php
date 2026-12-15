<?php
// LOCKED ENTRY-POINT: Do not edit directly. Edit app/controllers/admin/ (Backend) or views/admin/ (Frontend).
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$data = require dirname(__DIR__) . '/app/controllers/admin/store_preview.php';
require dirname(__DIR__) . '/views/admin/store_preview.view.php';
