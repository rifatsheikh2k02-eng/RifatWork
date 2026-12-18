<?php
/** GET: categories parsed from categories.xml on the server (PHP SimpleXML) and returned as JSON. */
require_once __DIR__ . '/../config/bootstrap.php';
try {
    (new CategoryController())->apiCategories();
} catch (Throwable $e) {
    json_error(APP_DEBUG ? $e->getMessage() : 'Could not load categories.', 500);
}
