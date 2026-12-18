<?php
class CategoryController
{
    private CategoryModel $categories;

    public function __construct()
    {
        $this->categories = new CategoryModel();
    }

    /** Category page: products of one category (by slug). */
    public function show(): void
    {
        $category = $this->categories->findBySlug(input('slug')) ?? $this->categories->find(input_int('id'));
        if (!$category || $category['status'] !== 'active') {
            http_response_code(404);
            view('errors/404', ['title' => 'Category not found']);
            return;
        }
        $page = max(1, input_int('p', 1));
        $sort = array_key_exists(input('sort'), ProductModel::SORTS) ? input('sort') : 'newest';
        $result = (new ProductModel())->search(['category' => $category['id'], 'p' => $page, 'sort' => $sort]);
        view('products/category', [
            'title'    => $category['name'],
            'category' => $category,
            'result'   => $result,
            'sort'     => $sort,
            'others'   => $this->categories->all(true),
            'wishlist' => has_role('buyer') ? (new WishlistModel())->productIds(user_id()) : [],
        ]);
    }

    /** All categories, read from categories.xml with PHP SimpleXML. */
    public function directory(): void
    {
        $parsed = CategoryModel::parseXml(null, true);
        view('products/categories', ['title' => 'All categories', 'parsed' => $parsed]);
    }

    // ---------------- Admin ----------------

    public function adminIndex(): void
    {
        require_role('admin');
        $editId = input_int('edit');
        view('admin/categories', [
            'title'      => 'Categories',
            'categories' => $this->categories->all(),
            'editing'    => $editId ? $this->categories->find($editId) : null,
            'xml'        => CategoryModel::parseXml(),
        ], 'dashboard');
    }

    public function save(): void
    {
        require_role('admin');
        verify_csrf();
        $id = input_int('id');
        $data = ['name' => input('name'), 'description' => input('description'), 'icon' => input('icon'), 'status' => input('status', 'active')];
        $v = new Validator($data);
        $v->required('name', 'Category name')->length('name', 'Category name', 2, 100)
          ->length('description', 'Description', 0, 255)
          ->length('icon', 'Icon', 0, 10)
          ->in('status', ['active', 'inactive'], 'Choose a valid status.');
        if (!$v->fails() && $this->categories->nameExists($data['name'], $id)) {
            $v->add('name', 'A category with this name already exists.');
        }
        if ($v->fails()) {
            keep_old($data);
            $v->flashErrors();
            redirect('admin-categories', $id ? ['edit' => $id] : []);
        }
        if ($id) {
            if (!$this->categories->find($id)) {
                flash('error', 'Category not found.');
                redirect('admin-categories');
            }
            $this->categories->update($id, $data);
            log_activity('category_update', 'Updated category ' . $data['name']);
            flash('success', 'Category updated and categories.xml regenerated.');
        } else {
            $this->categories->create($data);
            log_activity('category_create', 'Created category ' . $data['name']);
            flash('success', 'Category added and categories.xml regenerated.');
        }
        if (!is_writable(CATEGORIES_XML)) {
            flash('warning', 'categories.xml could not be updated because the file is not writable. Check its permissions.');
        }
        redirect('admin-categories');
    }

    public function delete(): void
    {
        require_role('admin');
        verify_csrf();
        $cat = $this->categories->find(input_int('id'));
        if (!$cat) {
            flash('error', 'Category not found.');
        } elseif (!$this->categories->delete((int)$cat['id'])) {
            flash('error', 'This category still has products. Move or delete them first, or set the category to inactive.');
        } else {
            log_activity('category_delete', 'Deleted category ' . $cat['name']);
            flash('success', 'Category deleted.');
        }
        redirect('admin-categories');
    }

    public function xmlImport(): void
    {
        require_role('admin');
        verify_csrf();
        $res = $this->categories->importFromXml();
        log_activity('category_xml_import', $res['message']);
        flash($res['ok'] ? 'success' : 'error', $res['message']);
        redirect('admin-categories');
    }

    public function xmlExport(): void
    {
        require_role('admin');
        verify_csrf();
        $ok = $this->categories->exportToXml();
        flash($ok ? 'success' : 'error', $ok ? 'categories.xml was regenerated from the database.' : 'Could not write categories.xml. Check folder permissions.');
        redirect('admin-categories');
    }

    /** Download the XML file. */
    public function xmlDownload(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: inline; filename="categories.xml"');
        readfile(CATEGORIES_XML);
        exit;
    }

    /** AJAX: categories parsed from XML on the server, returned as JSON. */
    public function apiCategories(): void
    {
        $parsed = CategoryModel::parseXml(null, input('all') !== '1' || !has_role('admin'));
        if (!$parsed['ok']) {
            json_error($parsed['error'], 500);
        }
        $items = array_map(fn($c) => $c + ['url' => url('category', ['slug' => $c['slug']])], $parsed['categories']);
        json_response(['success' => true, 'source' => 'categories.xml', 'generated' => $parsed['generated'], 'count' => count($items), 'categories' => $items]);
    }
}
