<?php
/**
 * Front controller: every page request goes through this file.
 * URL format: index.php?page=<route>  (e.g. index.php?page=products)
 */
require_once __DIR__ . '/config/bootstrap.php';

$routes = [
    // Public
    'home'        => ['ProductController', 'home'],
    'products'    => ['ProductController', 'index'],
    'product'     => ['ProductController', 'show'],
    'category'    => ['CategoryController', 'show'],
    'categories'  => ['CategoryController', 'directory'],
    'categories-xml' => ['CategoryController', 'xmlDownload'],

    // Authentication & profile
    'login'       => ['AuthController', 'login'],
    'register'    => ['AuthController', 'register'],
    'logout'      => ['AuthController', 'logout'],
    'profile'     => ['AuthController', 'profile'],
    'password'    => ['AuthController', 'changePassword'],
    'notifications' => ['NotificationController', 'index'],

    // Buyer
    'buyer'         => ['BuyerController', 'dashboard'],
    'wishlist'      => ['BuyerController', 'wishlist'],
    'wishlist-action' => ['BuyerController', 'wishlistAction'],
    'buyer-reviews' => ['BuyerController', 'reviews'],
    'cart'          => ['CartController', 'index'],
    'cart-action'   => ['CartController', 'action'],
    'checkout'      => ['OrderController', 'checkout'],
    'order-success' => ['OrderController', 'success'],
    'orders'        => ['OrderController', 'history'],
    'order'         => ['OrderController', 'show'],
    'order-status'  => ['OrderController', 'updateStatus'],
    'review'        => ['ReviewController', 'store'],

    // Seller
    'seller'              => ['SellerController', 'dashboard'],
    'seller-products'     => ['SellerController', 'products'],
    'seller-product-new'  => ['SellerController', 'productForm'],
    'seller-product-edit' => ['SellerController', 'productForm'],
    'seller-product-save' => ['SellerController', 'productSave'],
    'seller-product-delete' => ['SellerController', 'productDelete'],
    'seller-image-delete' => ['SellerController', 'imageDelete'],
    'seller-orders'       => ['SellerController', 'orders'],
    'seller-order'        => ['OrderController', 'show'],
    'seller-customers'    => ['SellerController', 'customers'],
    'seller-reviews'      => ['ReviewController', 'sellerIndex'],

    // Admin
    'admin'                 => ['AdminController', 'dashboard'],
    'admin-users'           => ['AdminController', 'users'],
    'admin-user-status'     => ['AdminController', 'userStatus'],
    'admin-user-delete'     => ['AdminController', 'userDelete'],
    'admin-categories'      => ['CategoryController', 'adminIndex'],
    'admin-category-save'   => ['CategoryController', 'save'],
    'admin-category-delete' => ['CategoryController', 'delete'],
    'admin-category-import' => ['CategoryController', 'xmlImport'],
    'admin-category-export' => ['CategoryController', 'xmlExport'],
    'admin-products'        => ['AdminController', 'products'],
    'admin-product-approval'=> ['AdminController', 'productApproval'],
    'admin-product-delete'  => ['AdminController', 'productDelete'],
    'admin-orders'          => ['AdminController', 'orders'],
    'admin-order'           => ['OrderController', 'show'],
    'admin-reviews'         => ['ReviewController', 'adminIndex'],
    'admin-review-delete'   => ['ReviewController', 'adminDelete'],
    'admin-activity'        => ['AdminController', 'activity'],
    'admin-reports'         => ['AdminController', 'reports'],
];

// Pages that change data must be POST requests (logout also accepts GET for convenience).
$postOnly = ['wishlist-action', 'cart-action', 'order-status', 'review', 'seller-product-save', 'seller-product-delete',
    'seller-image-delete', 'admin-user-status', 'admin-user-delete', 'admin-category-save', 'admin-category-delete',
    'admin-category-import', 'admin-category-export', 'admin-product-approval', 'admin-product-delete', 'password'];

$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'home';

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

try {
    if (!isset($routes[$page])) {
        http_response_code(404);
        view('errors/404', ['title' => 'Page not found']);
        exit;
    }
    if (in_array($page, $postOnly, true) && !is_post()) {
        redirect('home');
    }
    [$controller, $method] = $routes[$page];
    (new $controller())->$method();
} catch (Throwable $e) {
    http_response_code(500);
    error_log($e);
    view('errors/500', ['title' => 'Something went wrong', 'error' => APP_DEBUG ? $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine() : '']);
}
