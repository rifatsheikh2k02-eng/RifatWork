<?php
/** GET: live product search & filtering. ?q=&category=&min=&max=&condition[]=&sort=&p=   (mode=suggest for autocomplete) */
require_once __DIR__ . '/../config/bootstrap.php';
try {
    (new ProductController())->apiSearch();
} catch (Throwable $e) {
    json_error(APP_DEBUG ? $e->getMessage() : 'Search failed.', 500);
}
