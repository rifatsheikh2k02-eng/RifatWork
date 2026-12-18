<?php
class ProductController
{
    private ProductModel $products;

    public function __construct()
    {
        $this->products = new ProductModel();
    }

    public function home(): void
    {
        $categories = (new CategoryModel())->all(true);
        view('home', [
            'title'      => 'Buy & sell with fellow students',
            'latest'     => $this->products->latest(8),
            'popular'    => $this->products->popular(4),
            'categories' => $categories,
            'stats'      => [
                'products' => $this->products->counts()['approved'],
                'sellers'  => (new UserModel())->countByRole()['seller'],
                'categories' => count($categories),
            ],
            'wishlist'   => has_role('buyer') ? (new WishlistModel())->productIds(user_id()) : [],
        ]);
    }

    /** Filters from the query string (shared by the page and the AJAX endpoint). */
    public static function filtersFromRequest(): array
    {
        $cond = $_GET['condition'] ?? [];
        return [
            'q'         => mb_substr(input('q'), 0, 100),
            'category'  => input_int('category'),
            'min'       => is_numeric(input('min')) ? input('min') : '',
            'max'       => is_numeric(input('max')) ? input('max') : '',
            'condition' => is_array($cond) ? array_map('strval', $cond) : [(string)$cond],
            'sort'      => array_key_exists(input('sort'), ProductModel::SORTS) ? input('sort') : 'newest',
            'in_stock'  => input('in_stock') === '1',
            'p'         => max(1, input_int('p', 1)),
        ];
    }

    public function index(): void
    {
        $filters = self::filtersFromRequest();
        $result = $this->products->search($filters);
        $category = $filters['category'] ? (new CategoryModel())->find($filters['category']) : null;
        view('products/index', [
            'title'      => $category ? $category['name'] : ($filters['q'] !== '' ? 'Search: ' . $filters['q'] : 'Browse products'),
            'filters'    => $filters,
            'result'     => $result,
            'categories' => (new CategoryModel())->all(true),
            'category'   => $category,
            'range'      => $this->products->priceRange(),
            'wishlist'   => has_role('buyer') ? (new WishlistModel())->productIds(user_id()) : [],
        ]);
    }

    public function show(): void
    {
        $id = input_int('id');
        $product = $this->products->find($id);
        // Pending/rejected listings are visible only to their seller and to admins.
        $canSeeHidden = $product && (has_role('admin') || (has_role('seller') && (int)$product['seller_id'] === user_id()));
        if (!$product || ($product['approval_status'] !== 'approved' && !$canSeeHidden)) {
            http_response_code(404);
            view('errors/404', ['title' => 'Product not found']);
            return;
        }
        if ($product['approval_status'] === 'approved' && (int)$product['seller_id'] !== user_id()) {
            $this->products->incrementViews($id);
        }
        $reviews = new ReviewModel();
        $user = current_user();
        view('products/show', [
            'title'    => $product['name'],
            'product'  => $product,
            'images'   => $this->products->images($id),
            'reviews'  => $reviews->forProduct($id),
            'summary'  => $reviews->summary($id),
            'related'  => $this->products->search(['category' => $product['category_id'], 'exclude' => $id, 'per_page' => 4])['items'],
            'inCart'   => has_role('buyer') ? (new CartModel())->quantityOf(user_id(), $id) : 0,
            'inWishlist' => has_role('buyer') && (new WishlistModel())->has(user_id(), $id),
            'sellerRating' => $reviews->sellerAverage((int)$product['seller_id']),
            'user'     => $user,
        ]);
    }

    /** Turn a product row into a safe JSON-ready array for JavaScript. */
    public static function toJson(array $p, array $wishlist = []): array
    {
        return [
            'id'          => (int)$p['id'],
            'name'        => $p['name'],
            'price'       => (float)$p['price'],
            'price_label' => money($p['price']),
            'condition'   => $p['item_condition'],
            'condition_class' => condition_class($p['item_condition']),
            'category'    => $p['category_name'],
            'seller'      => $p['seller_name'],
            'university'  => $p['seller_university'] ?? '',
            'stock'       => (int)$p['stock'],
            'image'       => product_image($p['image'] ?? null),
            'rating'      => (float)$p['avg_rating'],
            'reviews'     => (int)$p['review_count'],
            'url'         => url('product', ['id' => $p['id']]),
            'created'     => time_ago($p['created_at']),
            'wishlisted'  => in_array((int)$p['id'], $wishlist, true),
        ];
    }

    /** AJAX: live search + filtering. GET ajax/search.php */
    public function apiSearch(): void
    {
        if (input('mode') === 'suggest') {
            $q = mb_substr(input('q'), 0, 60);
            $items = mb_strlen($q) >= 2 ? $this->products->suggest($q) : [];
            json_response(['success' => true, 'items' => array_map(fn($p) => self::toJson($p), $items)]);
        }
        $filters = self::filtersFromRequest();
        $result = $this->products->search($filters);
        $wishlist = has_role('buyer') ? (new WishlistModel())->productIds(user_id()) : [];
        json_response([
            'success'  => true,
            'total'    => $result['total'],
            'page'     => $result['page'],
            'pages'    => $result['pages'],
            'items'    => array_map(fn($p) => self::toJson($p, $wishlist), $result['items']),
            'can_buy'  => has_role('buyer') || !is_logged_in(),
        ]);
    }
}
