<?php
class AdminController
{
    public function dashboard(): void
    {
        require_role('admin');
        $orders = new OrderModel();
        view('admin/dashboard', [
            'title'    => 'Admin dashboard',
            'users'    => (new UserModel())->countByRole(),
            'products' => (new ProductModel())->counts(),
            'orders'   => $orders->stats(),
            'sales'    => $orders->salesByDay(7),
            'recentOrders' => array_slice($orders->all(), 0, 6),
            'pendingProducts' => array_slice((new ProductModel())->allForAdmin('pending'), 0, 5),
            'activity' => (new ActivityModel())->latest(8),
            'newUsers' => (new UserModel())->latest(5),
        ], 'dashboard');
    }

    // ---------------- Users ----------------

    public function users(): void
    {
        require_role('admin');
        $role = in_array(input('role'), ['buyer', 'seller'], true) ? input('role') : null;
        $search = input('q');
        view('admin/users', [
            'title'  => $role ? ucfirst($role) . 's' : 'Users',
            'users'  => (new UserModel())->all($role, $search),
            'role'   => $role,
            'search' => $search,
            'counts' => (new UserModel())->countByRole(),
        ], 'dashboard');
    }

    public function userStatus(): void
    {
        require_role('admin');
        verify_csrf();
        $id = input_int('id');
        $status = input('status') === 'suspended' ? 'suspended' : 'active';
        $user = (new UserModel())->findById($id);
        if ($user && (new UserModel())->setStatus($id, $status)) {
            log_activity('user_status', "{$user['full_name']} set to $status");
            if ($status === 'active') {
                notify($id, 'account', 'Your account was re-activated by the administrator.');
            }
            flash('success', "{$user['full_name']} is now $status.");
        } else {
            flash('error', 'User not found or cannot be changed.');
        }
        redirect_back('admin-users');
    }

    public function userDelete(): void
    {
        require_role('admin');
        verify_csrf();
        $id = input_int('id');
        $model = new UserModel();
        $user = $model->findById($id);
        if (!$user || $user['role'] === 'admin') {
            flash('error', 'User not found.');
        } else {
            $images = [];
            foreach ((new ProductModel())->forSeller($id) as $p) {
                $images = array_merge($images, array_column((new ProductModel())->images((int)$p['id']), 'image_path'));
            }
            if ($model->delete($id)) {
                foreach ($images as $img) {
                    Uploader::remove($img);
                }
                log_activity('user_delete', "Deleted user {$user['full_name']} ({$user['email']})");
                flash('success', "{$user['full_name']} was deleted.");
            } else {
                flash('error', "{$user['full_name']} has orders on record, so the account cannot be deleted. Suspend it instead.");
            }
        }
        redirect_back('admin-users');
    }

    // ---------------- Products ----------------

    public function products(): void
    {
        require_role('admin');
        $status = input('status');
        $search = input('q');
        view('admin/products', [
            'title'    => 'Product listings',
            'products' => (new ProductModel())->allForAdmin($status, $search),
            'counts'   => (new ProductModel())->counts(),
            'status'   => $status,
            'search'   => $search,
        ], 'dashboard');
    }

    private function approve(int $id, string $decision, string $reason): array
    {
        $model = new ProductModel();
        $product = $model->find($id);
        if (!$product) {
            return [false, 'Product not found.'];
        }
        if (!in_array($decision, ['approved', 'rejected', 'pending'], true)) {
            return [false, 'Invalid decision.'];
        }
        if ($decision === 'rejected' && $reason === '') {
            $reason = 'Listing does not follow the marketplace rules.';
        }
        $model->setApproval($id, $decision, $reason);
        $msg = $decision === 'approved'
            ? "Your listing \"{$product['name']}\" was approved and is now live."
            : ($decision === 'rejected' ? "Your listing \"{$product['name']}\" was rejected: $reason" : "Your listing \"{$product['name']}\" is back under review.");
        notify((int)$product['seller_id'], 'product', $msg, 'index.php?page=seller-products');
        log_activity('product_' . $decision, "Product #$id {$product['name']} $decision");
        return [true, "\"{$product['name']}\" marked as $decision."];
    }

    public function productApproval(): void
    {
        require_role('admin');
        verify_csrf();
        [$ok, $msg] = $this->approve(input_int('id'), input('decision'), mb_substr(input('reason'), 0, 255));
        flash($ok ? 'success' : 'error', $msg);
        redirect_back('admin-products');
    }

    /** AJAX: ajax/product_approval.php */
    public function apiApproval(): void
    {
        ajax_guard(['admin']);
        if (!is_post()) {
            json_error('Use POST.', 405);
        }
        [$ok, $msg] = $this->approve(input_int('id'), input('decision'), mb_substr(input('reason'), 0, 255));
        $ok ? json_response(['success' => true, 'message' => $msg, 'decision' => input('decision'), 'counts' => (new ProductModel())->counts()]) : json_error($msg, 422);
    }

    public function productDelete(): void
    {
        require_role('admin');
        verify_csrf();
        $id = input_int('id');
        $model = new ProductModel();
        $product = $model->find($id);
        $paths = $product ? $model->delete($id) : null;
        if ($paths === null) {
            flash('error', 'Product not found.');
        } else {
            foreach ($paths as $p) {
                Uploader::remove($p);
            }
            $reason = mb_substr(input('reason'), 0, 200);
            notify((int)$product['seller_id'], 'product', "Your listing \"{$product['name']}\" was removed by the administrator." . ($reason ? " Reason: $reason" : ''));
            log_activity('product_remove', "Admin removed product #$id {$product['name']}");
            flash('success', 'Product removed.');
        }
        redirect_back('admin-products');
    }

    // ---------------- Orders ----------------

    public function orders(): void
    {
        require_role('admin');
        $status = input('status');
        $search = input('q');
        view('admin/orders', [
            'title'  => 'Orders',
            'orders' => (new OrderModel())->all($status, $search),
            'stats'  => (new OrderModel())->stats(),
            'status' => $status,
            'search' => $search,
        ], 'dashboard');
    }

    // ---------------- Activity & reports ----------------

    public function activity(): void
    {
        require_role('admin');
        $action = input('action');
        $model = new ActivityModel();
        view('admin/activity', ['title' => 'Platform activity', 'logs' => $model->latest(200, $action), 'actions' => $model->actions(), 'action' => $action], 'dashboard');
    }

    public function reports(): void
    {
        require_role('admin');
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', input('from')) ? input('from') : date('Y-m-d', strtotime('-29 days'));
        $to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', input('to')) ? input('to') : date('Y-m-d');
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $orders = new OrderModel();
        $data = [
            'from'       => $from,
            'to'         => $to,
            'byCategory' => $orders->salesByCategory($from, $to),
            'topProducts'=> $orders->topProducts($from, $to),
            'topSellers' => $orders->topSellers($from, $to),
            'byStatus'   => $orders->statusBreakdown($from, $to),
            'products'   => (new ProductModel())->counts(),
            'categories' => (new CategoryModel())->all(),
        ];

        $export = input('export');
        if ($export !== '') {
            $this->csv($export, $data);
        }
        view('admin/reports', ['title' => 'Reports'] + $data, 'dashboard');
    }

    private function csv(string $type, array $d): void
    {
        $rows = match ($type) {
            'sales'    => array_merge([['Category', 'Units sold', 'Sales amount']], array_map(fn($r) => [$r['category'], $r['units'], $r['amount']], $d['byCategory'])),
            'products' => array_merge([['Product', 'Units sold', 'Sales amount']], array_map(fn($r) => [$r['product_name'], $r['units'], $r['amount']], $d['topProducts'])),
            'sellers'  => array_merge([['Seller', 'Email', 'Orders', 'Sales amount']], array_map(fn($r) => [$r['full_name'], $r['email'], $r['orders'], $r['amount']], $d['topSellers'])),
            'inventory'=> array_merge([['Category', 'Status', 'Approved products']], array_map(fn($c) => [$c['name'], $c['status'], $c['product_count']], $d['categories'])),
            default    => null,
        };
        if ($rows === null) {
            flash('error', 'Unknown report.');
            redirect('admin-reports');
        }
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$type}-report-{$d['from']}-to-{$d['to']}.csv\"");
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows symbols correctly
        foreach ($rows as $row) {
            // Prevent CSV formula injection in Excel
            fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : $v, $row));
        }
        fclose($out);
        exit;
    }

    public function apiStats(): array
    {
        $u = (new UserModel())->countByRole();
        $p = (new ProductModel())->counts();
        $o = (new OrderModel())->stats();
        return [
            'users'    => $u['buyer'] + $u['seller'],
            'buyers'   => $u['buyer'],
            'sellers'  => $u['seller'],
            'products' => $p['total'],
            'pending_products' => $p['pending'],
            'orders'   => $o['total'],
            'new_orders' => $o['pending'],
            'revenue'  => money($o['revenue']),
            'gross'    => money($o['gross']),
            'reviews'  => (new ReviewModel())->count(),
            'sales'    => (new OrderModel())->salesByDay(7),
        ];
    }
}
