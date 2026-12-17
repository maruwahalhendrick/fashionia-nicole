<?php
// Entry point: loads the admin customers controller.
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$data = require dirname(__DIR__) . '/app/controllers/admin/customers.php';
require dirname(__DIR__) . '/views/admin/customers.view.php';
