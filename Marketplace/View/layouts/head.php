<?php /** Shared <head> for every layout. */ ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-url" content="<?= e(BASE_URL) ?>">
<meta name="user-role" content="<?= e(user_role()) ?>">
<title><?= e(($title ?? APP_TAGLINE) . ' · ' . APP_NAME) ?></title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='24' fill='%234f46e5'/><text x='50' y='68' font-size='56' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>C</text></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('Design/style.css') ?>">
<link rel="stylesheet" href="<?= asset('Design/product.css') ?>">
<link rel="stylesheet" href="<?= asset('Design/dashboard.css') ?>">
<link rel="stylesheet" href="<?= asset('Design/responsive.css') ?>">
