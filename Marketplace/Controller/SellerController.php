<?php
class SellerController
{
    private ProductModel $products;

    public function __construct()
    {
        $this->products = new ProductModel();
    }

    public function dashboard(): void
    {
        require_role('seller');
        $orders = new OrderModel();
        view('seller/dashboard', [
            'title'    => 'Seller dashboard',
            'counts'   => $this->products->counts(user_id()),
            'stats'    => $orders->stats(user_id()),
            'recent'   => array_slice($orders->forSeller(user_id()), 0, 6),
            'rating'   => (new ReviewModel())->sellerAverage(user_id()),
            'sales'    => $orders->salesByDay(7, user_id()),
            'lowStock' => array_slice(array_filter($this->products->forSeller(user_id()), fn($p) => (int)$p['stock'] <= 1), 0, 5),
        ], 'dashboard');
    }

    public function products(): void
    {
        require_role('seller');
        $status = input('status');
        $search = input('q');
        view('seller/products', [
            'title'    => 'My products',
            'products' => $this->products->forSeller(user_id(), $search, $status),
            'counts'   => $this->products->counts(user_id()),
            'status'   => $status,
            'search'   => $search,
        ], 'dashboard');
    }

    public function productForm(): void
    {
        require_role('seller');
        $id = input_int('id');
        $product = null;
        if ($id) {
            $product = $this->products->findForSeller($id, user_id());   // ownership check
            if (!$product) {
                flash('error', 'Product not found or it does not belong to you.');
                redirect('seller-products');
            }
        }
        view('seller/product_form', [
            'title'      => $product ? 'Edit product' : 'Add a new product',
            'product'    => $product,
            'images'     => $product ? $this->products->images($id) : [],
            'categories' => (new CategoryModel())->all(true),
        ], 'dashboard');
    }

    public function productSave(): void
    {
        require_role('seller');
        verify_csrf();
        $id = input_int('id');
        $existing = $id ? $this->products->findForSeller($id, user_id()) : null;
        if ($id && !$existing) {
            flash('error', 'Product not found or it does not belong to you.');
            redirect('seller-products');
        }

        $data = [
            'name'           => input('name'),
            'description'    => input('description'),
            'price'          => input('price'),
            'category_id'    => input('category_id'),
            'item_condition' => input('item_condition'),
            'stock'          => input('stock'),
            'is_available'   => input('is_available') === '1' ? 1 : 0,
        ];
        $activeCats = array_map(fn($c) => (string)$c['id'], (new CategoryModel())->all(true));
        $v = new Validator($data);
        $v->required('name', 'Product name')->length('name', 'Product name', 3, 150)
          ->required('description', 'Description')->length('description', 'Description', 20, 5000)
          ->number('price', 'Price', 1, 10000000)
          ->in('category_id', $activeCats, 'Choose a category.')
          ->in('item_condition', ProductModel::CONDITIONS, 'Choose the product condition.')
          ->integer('stock', 'Stock', 0, 999);

        $files = Uploader::normalize($_FILES['images'] ?? null);
        $currentCount = $existing ? $this->products->imageCount($id) : 0;
        if (!$existing && !$files) {
            $v->add('images', 'Upload at least one product image.');
        }
        if ($currentCount + count($files) > MAX_IMAGES_PER_PRODUCT) {
            $v->add('images', 'A product can have at most ' . MAX_IMAGES_PER_PRODUCT . ' images.');
        }
        foreach ($files as $f) {
            if ($err = Uploader::validate($f)) {
                $v->add('images', $err);
                break;
            }
        }
        if ($v->fails()) {
            keep_old($data);
            $v->flashErrors();
            redirect('seller-product-edit', $id ? ['id' => $id] : []);
        }

        $data['price'] = round((float)$data['price'], 2);
        $data['stock'] = (int)$data['stock'];
        $data['category_id'] = (int)$data['category_id'];

        $paths = [];
        try {
            foreach ($files as $f) {
                $paths[] = Uploader::store($f);
            }
            if ($existing) {
                $this->products->update($id, user_id(), $data);
                $this->products->addImages($id, $paths);
                log_activity('product_update', "Updated product #$id {$data['name']}");
                flash('success', 'Product updated. It will be visible again after admin approval.');
            } else {
                $id = $this->products->create(user_id(), $data, $paths);
                log_activity('product_create', "New product #$id {$data['name']} (pending approval)");
                flash('success', 'Product submitted! It will appear in the marketplace after admin approval.');
            }
        } catch (Throwable $e) {
            foreach ($paths as $p) {
                Uploader::remove($p);
            }
            flash('error', 'Could not save the product: ' . (APP_DEBUG ? $e->getMessage() : 'please try again.'));
            keep_old($data);
            redirect('seller-product-edit', $existing ? ['id' => $id] : []);
        }
        // Tell admins there is something to review
        $admins = Database::get()->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $adminId) {
            notify((int)$adminId, 'product', current_user()['full_name'] . " submitted \"{$data['name']}\" for approval.", 'index.php?page=admin-products&status=pending');
        }
        redirect('seller-products');
    }

    public function productDelete(): void
    {
        require_role('seller');
        verify_csrf();
        $id = input_int('id');
        $paths = $this->products->delete($id, user_id());   // ownership check inside
        if ($paths === null) {
            flash('error', 'Product not found or it does not belong to you.');
        } else {
            foreach ($paths as $p) {
                Uploader::remove($p);
            }
            log_activity('product_delete', "Seller deleted product #$id");
            flash('success', 'Product deleted.');
        }
        redirect('seller-products');
    }

    public function imageDelete(): void
    {
        require_role('seller');
        verify_csrf();
        $productId = input_int('product_id');
        if (!$this->products->findForSeller($productId, user_id())) {
            flash('error', 'Product not found.');
            redirect('seller-products');
        }
        if ($this->products->imageCount($productId) <= 1) {
            flash('error', 'A product needs at least one image. Upload another image before removing this one.');
        } elseif ($path = $this->products->deleteImage(input_int('image_id'), $productId)) {
            Uploader::remove($path);
            flash('success', 'Image removed.');
        }
        redirect('seller-product-edit', ['id' => $productId]);
    }

    public function orders(): void
    {
        require_role('seller');
        $status = input('status');
        $search = input('q');
        view('seller/orders', [
            'title'  => 'Orders received',
            'orders' => (new OrderModel())->forSeller(user_id(), $status, $search),
            'status' => $status,
            'search' => $search,
        ], 'dashboard');
    }

    public function customers(): void
    {
        require_role('seller');
        view('seller/customers', ['title' => 'My customers', 'customers' => (new OrderModel())->sellerCustomers(user_id())], 'dashboard');
    }

    /** AJAX: ajax/product_availability.php */
    public function apiAvailability(): void
    {
        ajax_guard(['seller']);
        if (!is_post()) {
            json_error('Use POST.', 405);
        }
        $id = input_int('product_id');
        $product = $this->products->findForSeller($id, user_id());
        if (!$product) {
            json_error('Product not found.', 404);
        }
        $available = input('available') === '1';
        $this->products->setAvailability($id, user_id(), $available);
        log_activity('product_availability', "Product #$id marked " . ($available ? 'available' : 'unavailable'));
        json_response(['success' => true, 'available' => $available, 'message' => '"' . $product['name'] . '" is now ' . ($available ? 'available' : 'hidden from buyers') . '.']);
    }

    public function apiStats(): array
    {
        $o = (new OrderModel())->stats(user_id());
        $c = $this->products->counts(user_id());
        $r = (new ReviewModel())->sellerAverage(user_id());
        return [
            'products' => $c['total'],
            'approved' => $c['approved'],
            'pending_products' => $c['pending'],
            'orders'   => $o['total'],
            'new_orders' => $o['pending'],
            'revenue'  => money($o['revenue']),
            'rating'   => $r['count'] ? $r['average'] . ' / 5' : 'No ratings',
            'sales'    => (new OrderModel())->salesByDay(7, user_id()),
        ];
    }
}
