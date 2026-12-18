<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow"><?= icon('shield', 16) ?> Made for university students</span>
            <h1>Buy and sell everything you need for <span class="hl">campus life</span>.</h1>
            <p>Textbooks, laptops, calculators, lab notes and more, from students you can meet on campus. Save money, earn money, and keep good stuff in use.</p>
            <form class="hero-search" action="<?= url('products') ?>" method="get" data-live-search>
                <input type="hidden" name="page" value="products">
                <?= icon('search', 20) ?>
                <input type="search" name="q" placeholder="What are you looking for?" autocomplete="off" aria-label="Search products" data-suggest-input>
                <select name="category" aria-label="Category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Search</button>
                <div class="suggest-box" data-suggest-box hidden></div>
            </form>
            <div class="hero-tags">
                <span>Popular:</span>
                <a href="<?= url('products', ['q' => 'calculator']) ?>">Calculator</a>
                <a href="<?= url('products', ['q' => 'laptop']) ?>">Laptop</a>
                <a href="<?= url('products', ['q' => 'python']) ?>">Python</a>
                <a href="<?= url('products', ['q' => 'notes']) ?>">Lecture notes</a>
            </div>
        </div>
        <div class="hero-visual" aria-hidden="true">
            <div class="hero-card hero-card-1">
                <img src="<?= asset('uploads/products/seed/programming-book.svg') ?>" alt="">
                <div><strong>Clean Code</strong><span><?= money(650) ?></span></div>
            </div>
            <div class="hero-card hero-card-2">
                <img src="<?= asset('uploads/products/seed/calculator.svg') ?>" alt="">
                <div><strong>fx-991EX</strong><span><?= money(1500) ?></span></div>
            </div>
            <div class="hero-card hero-card-3">
                <img src="<?= asset('uploads/products/seed/laptop.svg') ?>" alt="">
                <div><strong>Dell Inspiron 15</strong><span><?= money(42000) ?></span></div>
            </div>
            <div class="hero-blob"></div>
        </div>
    </div>
    <div class="container hero-stats">
        <div><strong><?= (int)$stats['products'] ?>+</strong><span>Live listings</span></div>
        <div><strong><?= (int)$stats['sellers'] ?></strong><span>Student sellers</span></div>
        <div><strong><?= (int)$stats['categories'] ?></strong><span>Categories</span></div>
        <div><strong>COD</strong><span>Pay on delivery</span></div>
    </div>
</section>

<section class="section container">
    <div class="section-head">
        <div>
            <h2>Shop by category</h2>
            <p class="muted">Find exactly what your course needs.</p>
        </div>
        <a href="<?= url('categories') ?>" class="link-arrow">All categories <?= icon('arrow', 16) ?></a>
    </div>
    <div class="category-grid">
        <?php foreach ($categories as $c): ?>
            <a href="<?= url('category', ['slug' => $c['slug']]) ?>" class="category-card">
                <span class="category-icon"><?= e($c['icon'] ?: '🛍️') ?></span>
                <strong><?= e($c['name']) ?></strong>
                <small><?= (int)$c['product_count'] ?> item<?= (int)$c['product_count'] === 1 ? '' : 's' ?></small>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="section container">
    <div class="section-head">
        <div>
            <h2>Fresh listings</h2>
            <p class="muted">The newest items posted by students.</p>
        </div>
        <a href="<?= url('products', ['sort' => 'newest']) ?>" class="link-arrow">View all <?= icon('arrow', 16) ?></a>
    </div>
    <?php if ($latest): ?>
        <div class="product-grid">
            <?php foreach ($latest as $p) { require APP_ROOT . '/View/layouts/product_card.php'; } ?>
        </div>
    <?php else: ?>
        <div class="empty-state"><?= icon('box', 40) ?><h3>No products yet</h3><p class="muted">Be the first to list something!</p></div>
    <?php endif; ?>
</section>

<section class="section container">
    <div class="how-grid">
        <div class="how-card">
            <span class="how-num">1</span>
            <h3>Find it</h3>
            <p>Search and filter by category, price and condition to find the right item.</p>
        </div>
        <div class="how-card">
            <span class="how-num">2</span>
            <h3>Order it</h3>
            <p>Add to cart and check out with Cash on Delivery or pay at a campus meetup.</p>
        </div>
        <div class="how-card">
            <span class="how-num">3</span>
            <h3>Track & review</h3>
            <p>Follow your order from Pending to Delivered, then rate the seller's product.</p>
        </div>
    </div>
</section>

<?php if ($popular): ?>
<section class="section container">
    <div class="section-head">
        <div>
            <h2>Most viewed</h2>
            <p class="muted">What other students are checking out right now.</p>
        </div>
        <a href="<?= url('products', ['sort' => 'popular']) ?>" class="link-arrow">See more <?= icon('arrow', 16) ?></a>
    </div>
    <div class="product-grid">
        <?php foreach ($popular as $p) { require APP_ROOT . '/View/layouts/product_card.php'; } ?>
    </div>
</section>
<?php endif; ?>

<section class="section container">
    <div class="cta-banner">
        <div>
            <h2>Have books or gadgets you no longer use?</h2>
            <p>List them in under two minutes and reach thousands of students on campus.</p>
        </div>
        <a href="<?= has_role('seller') ? url('seller-product-new') : url('register', ['role' => 'seller']) ?>" class="btn btn-light btn-lg">Start selling</a>
    </div>
</section>
