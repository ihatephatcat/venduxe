<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/models/ProductModel.php';
require_once __DIR__ . '/models/WishlistModel.php';

$productModel = new ProductModel($conn);

// --- Filters from GET ---
$filterGender = null;
$filterCategoryId = null;
$allowedGenders = ['mens', 'womens', 'unisex'];
if (isset($_GET['gender']) && in_array($_GET['gender'], $allowedGenders, true)) {
    $filterGender = $_GET['gender'];
}
if (isset($_GET['category']) && ctype_digit((string) $_GET['category'])) {
    $filterCategoryId = (int) $_GET['category'];
}

$categories = $productModel->getAllCategories();
$products = $productModel->getPublishedProducts($filterCategoryId, $filterGender);

$wishlistedIds = [];
if (is_logged_in()) {
    require_once __DIR__ . '/models/WishlistModel.php';
    $wishlistModel = new WishlistModel($conn);
    $wishlistedIds = $wishlistModel->getWishlistedProductIds((int) $_SESSION['user_id']);
}

// Colour swatch map
$swatchMap = [
    'taupe' => '#A89880',
    'black' => '#1A1A1A',
    'white' => '#F5F5F0',
];

// Helper: build filter URL
function filterUrl(string $key, string $value): string
{
    $params = $_GET;
    if ($value === '') {
        unset($params[$key]);
    } else {
        $params[$key] = $value;
    }
    return BASE_URL . '/index.php' . (!empty($params) ? '?' . http_build_query($params) : '');
}

$pageTitle = 'Venduxe — Luxury Minimalist Clothing';
$metaDescription = 'Shop the Venduxe collection. Minimal forms, considered materials, enduring quality.';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400&family=Inter:wght@300;400;500&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
    <style>
        /* Brand strip */
        .brand-strip {
            background-color: var(--clr-surface);
            border-top: var(--border-thin);
            border-bottom: var(--border-thin);
            padding-block: var(--sp-6);
            overflow: hidden;
        }

        .brand-strip__track {
            display: flex;
            gap: var(--sp-16);
            animation: marquee 28s linear infinite;
            width: max-content;
        }

        .brand-strip__item {
            font-size: var(--fs-xs);
            letter-spacing: var(--ls-widest);
            text-transform: uppercase;
            color: var(--clr-text-muted);
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: var(--sp-4);
        }

        .brand-strip__item::before {
            content: '';
            display: inline-block;
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background-color: var(--clr-accent);
            flex-shrink: 0;
        }

        @keyframes marquee {
            from {
                transform: translateX(0);
            }

            to {
                transform: translateX(-50%);
            }
        }

        /* Scroll-reveal base state */
        .reveal {
            opacity: 0;
            transform: translateY(24px);
            transition:
                opacity var(--duration-slower) var(--ease-out),
                transform var(--duration-slower) var(--ease-out);
        }

        .reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Staggered card delays */
        .product-card:nth-child(1) {
            transition-delay: 0ms;
        }

        .product-card:nth-child(2) {
            transition-delay: 60ms;
        }

        .product-card:nth-child(3) {
            transition-delay: 120ms;
        }

        .product-card:nth-child(4) {
            transition-delay: 180ms;
        }

        .product-card:nth-child(n+5) {
            transition-delay: 0ms;
        }

        /* Placeholder image when no featured_image_path */
        .card-img-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: var(--sp-2);
            background-color: var(--clr-bg-alt);
            color: var(--clr-accent-pale);
        }

        .card-img-placeholder svg {
            opacity: 0.4;
        }

        .card-img-placeholder span {
            font-size: var(--fs-xs);
            letter-spacing: var(--ls-wider);
            text-transform: uppercase;
            opacity: 0.5;
        }
    </style>
</head>

<body>

    <?php require_once __DIR__ . '/includes/header.php'; ?>

    <!-- ═══════════════════════════════════════════════ HERO ═══ -->
    <section class="hero" aria-label="Venduxe hero">
        <!-- Background model image -->
        <div class="hero__bg" aria-hidden="true">
            <img src="<?= BASE_URL ?>/assets/images/hero-model.jpg" alt="Model wearing Venduxe collection"
                loading="eager" width="1920" height="1080">
        </div>

        <div class="hero__content container">
            <p class="hero__eyebrow label-caps">New Season — SS26</p>
            <h1 class="hero__title display-1" style="margin-bottom: var(--sp-10);">Form Follows Silence.</h1>
            <div class="hero__actions">
                <a href="#collection" class="btn-primary btn--lg">Explore the Collection</a>
                <a href="#collection" class="btn-ghost">View All Pieces</a>
            </div>
        </div>
        <!-- Scroll indicator -->
        <div style="position:absolute; bottom:var(--sp-8); left:50%; transform:translateX(-50%); display:flex; flex-direction:column; align-items:center; gap:var(--sp-2); z-index:1;"
            aria-hidden="true">
            <span
                style="font-size:var(--fs-xs); letter-spacing:var(--ls-widest); text-transform:uppercase; color:var(--clr-text-muted);">Scroll</span>
            <div
                style="width:1px; height:40px; background:linear-gradient(to bottom, var(--clr-accent), transparent); animation: fadeSlideIn 1.5s ease-out infinite;">
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════ BRAND STRIP ═══ -->
    <div class="brand-strip" aria-hidden="true">
        <div class="brand-strip__track">
            <!-- Duplicated for seamless loop -->
            <?php
            $strips = [
                'Double Gauze Cotton',
                'Waffle-Weave Texture',
                'Considered Silhouettes',
                'Neutral Palette',
                'Relaxed Tailoring',
                'Minimal Construction',
                'Enduring Quality',
                'SS26 Collection',
                'Made to Last',
                'Double Gauze Cotton',
                'Waffle-Weave Texture',
                'Considered Silhouettes',
                'Neutral Palette',
                'Relaxed Tailoring',
                'Minimal Construction',
                'Enduring Quality',
                'SS26 Collection',
                'Made to Last',
            ];
            foreach ($strips as $strip): ?>
                <span class="brand-strip__item"><?= htmlspecialchars($strip, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ═══════════════════════════════════════ COLLECTION ═══ -->
    <section id="collection" class="section section--lg">
        <div class="container">

            <!-- Section header -->
            <div class="section-header reveal">
                <h2 class="section-header__title">
                    <?php if ($filterGender || $filterCategoryId): ?>
                        Filtered Collection
                    <?php else: ?>
                        The Collection
                    <?php endif; ?>
                </h2>
                <a href="<?= BASE_URL ?>/index.php" class="btn-ghost"
                    style="<?= (!$filterGender && !$filterCategoryId) ? 'visibility:hidden;' : '' ?>">
                    Clear Filters
                </a>
            </div>

            <!-- Gender filter pills -->
            <div class="product-filters reveal" style="transition-delay:80ms;" role="navigation"
                aria-label="Filter by gender">
                <span class="filter-label">Gender</span>
                <a href="<?= filterUrl('gender', '') ?>"
                    class="filter-btn <?= (!$filterGender) ? 'is-active' : '' ?>">All</a>
                <a href="<?= filterUrl('gender', 'mens') ?>"
                    class="filter-btn <?= ($filterGender === 'mens') ? 'is-active' : '' ?>">Mens</a>
                <a href="<?= filterUrl('gender', 'womens') ?>"
                    class="filter-btn <?= ($filterGender === 'womens') ? 'is-active' : '' ?>">Womens</a>
                <a href="<?= filterUrl('gender', 'unisex') ?>"
                    class="filter-btn <?= ($filterGender === 'unisex') ? 'is-active' : '' ?>">Unisex</a>
            </div>

            <!-- Category filter pills -->
            <?php if (!empty($categories)): ?>
                <div class="product-filters reveal"
                    style="transition-delay:120ms; margin-top:calc(var(--sp-3) * -1); padding-top:var(--sp-4); border-top:none;"
                    role="navigation" aria-label="Filter by category">
                    <span class="filter-label">Category</span>
                    <a href="<?= filterUrl('category', '') ?>"
                        class="filter-btn <?= (!$filterCategoryId) ? 'is-active' : '' ?>">All Categories</a>
                    <?php foreach ($categories as $cat): ?>
                        <a href="<?= filterUrl('category', (string) $cat['id']) ?>"
                            class="filter-btn <?= ((int) ($filterCategoryId ?? 0) === (int) $cat['id']) ? 'is-active' : '' ?>">
                            <?= htmlspecialchars(ucfirst($cat['name']), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Product grid -->
            <?php if (empty($products)): ?>
                <div class="empty-state reveal" style="transition-delay:160ms;">
                    <svg class="empty-state__icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="1" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 10V11" />
                    </svg>
                    <p class="empty-state__title">No pieces found</p>
                    <p class="empty-state__desc">No products match your current filters. Try adjusting or clearing them.</p>
                    <a href="<?= BASE_URL ?>/index.php" class="btn-secondary" style="margin-top:var(--sp-4);">Clear All
                        Filters</a>
                </div>
            <?php else: ?>
                <div class="product-grid" role="list" aria-label="Product listing">
                    <?php foreach ($products as $i => $product):
                        $isWishlisted = in_array((int) $product['id'], $wishlistedIds, true);
                        $delay = min($i, 3) * 60;

                        // Collect unique colors for this product's swatches
                        // We'll load variants in a separate query per product (acceptable for <50 products)
                        // For efficiency, swatches will be derived from product title/description later
                        // For now: parse color hints from title keywords
                        $swatches = [];
                        $titleLower = strtolower($product['product_title'] ?? $product['title'] ?? '');
                        foreach ($swatchMap as $colorName => $colorHex) {
                            // Default: show all 3 neutral swatches for every product
                            $swatches[$colorName] = $colorHex;
                        }
                        ?>
                        <article class="product-card reveal" style="transition-delay: <?= $delay ?>ms;" role="listitem"
                            data-product-id="<?= (int) $product['id'] ?>"
                            aria-label="<?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>">
                            <!-- Image -->
                            <div class="product-card__image-wrap">
                                <?php
                                $imgFilename = $product['featured_image_path'] ?? '';
                                $hasImage = !empty($imgFilename) && $imgFilename !== 'placeholder.png';
                                $imgSrc = (strpos($imgFilename, '/') !== false)
                                    ? BASE_URL . $imgFilename
                                    : BASE_URL . '/public/uploads/products/' . $imgFilename;
                                ?>
                                <?php if ($hasImage): ?>
                                    <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy"
                                        width="400" height="533">
                                <?php else: ?>
                                    <div class="card-img-placeholder" aria-hidden="true">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <rect x="3" y="3" width="18" height="18" rx="1" />
                                            <circle cx="8.5" cy="8.5" r="1.5" />
                                            <polyline points="21 15 16 10 5 21" />
                                        </svg>
                                        <span>No Image</span>
                                    </div>
                                <?php endif; ?>



                                <!-- Hover action buttons -->
                                <div class="product-card__actions" role="group" aria-label="Quick actions">
                                    <!-- Wishlist toggle -->
                                    <button type="button"
                                        class="product-card__action-btn js-wishlist-btn <?= $isWishlisted ? 'is-wishlisted' : '' ?>"
                                        data-product-id="<?= (int) $product['id'] ?>"
                                        aria-label="<?= $isWishlisted ? 'Remove from wishlist' : 'Add to wishlist' ?>"
                                        aria-pressed="<?= $isWishlisted ? 'true' : 'false' ?>"
                                        title="<?= $isWishlisted ? 'Remove from Wishlist' : 'Add to Wishlist' ?>">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
                                            fill="<?= $isWishlisted ? 'currentColor' : 'none' ?>" stroke="currentColor"
                                            stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
                                            aria-hidden="true">
                                            <path
                                                d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Card body -->
                            <div class="product-card__body">
                                <p class="product-card__category">
                                    <?= htmlspecialchars($product['category_name'] ?? 'Venduxe', ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <a href="<?= BASE_URL ?>/product.php?id=<?= (int) $product['id'] ?>" class="product-card__title"
                                    aria-label="View <?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                                <p class="product-card__price">
                                    $<?= number_format((float) $product['price'], 2) ?> USD
                                </p>
                                <!-- Colour swatches -->
                                <div class="product-card__swatches" role="list" aria-label="Available colours">
                                    <?php foreach ($swatches as $colorName => $colorHex): ?>
                                        <span class="swatch" role="listitem"
                                            style="background-color: <?= htmlspecialchars($colorHex, ENT_QUOTES, 'UTF-8') ?>; <?= $colorName === 'white' ? 'border: 1px solid #D0CCC5;' : '' ?>"
                                            title="<?= htmlspecialchars(ucfirst($colorName), ENT_QUOTES, 'UTF-8') ?>"
                                            aria-label="<?= htmlspecialchars(ucfirst($colorName), ENT_QUOTES, 'UTF-8') ?>"></span>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Add to Cart Form -->
                                <form method="POST" action="<?= BASE_URL ?>/controllers/CartController.php"
                                    style="margin-top: var(--sp-4);">
                                    <input type="hidden" name="_action" value="add">
                                    <input type="hidden" name="_redirect" value="<?= BASE_URL ?>/index.php">
                                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                    <button type="submit"
                                        style="width: 100%; padding: var(--sp-2) 0; font-size: var(--fs-xs); text-transform: uppercase; letter-spacing: var(--ls-wider); font-weight: var(--fw-medium); color: #000; background: transparent; border: none; border-bottom: 1px solid transparent; cursor: pointer; transition: border-color var(--duration-fast) var(--ease-out);"
                                        onmouseover="this.style.borderBottom='1px solid #000'"
                                        onmouseout="this.style.borderBottom='1px solid transparent'">
                                        Add to Cart
                                    </button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <!-- Product count -->
                <p class="muted"
                    style="margin-top:var(--sp-8); font-size:var(--fs-xs); letter-spacing:var(--ls-wider); text-transform:uppercase; text-align:center;">
                    <?= count($products) ?>     <?= count($products) === 1 ? 'piece' : 'pieces' ?>
                </p>
            <?php endif; ?>

        </div>
    </section>

    <!-- ═══════════════════════════════ EDITORIAL STRIP ═══ -->
    <section class="section section--sm" style="background-color: var(--clr-surface); border-top: var(--border-thin);">
        <div class="container--narrow text-center reveal">
            <div class="sep sep--center"></div>
            <h2
                style="font-family:var(--ff-display); font-size:clamp(1.5rem, 3vw, 2.5rem); font-weight:var(--fw-light); line-height:1.2; margin-bottom:var(--sp-6);">
                Clothing as a form of quiet resolve.
            </h2>
            <p class="body-lg muted" style="max-width:52ch; margin-inline:auto; line-height:var(--lh-loose);">
                Venduxe is built on the conviction that the most lasting garments are the ones that disappear into a
                life well-lived. No logos. No noise. Just considered form.
            </p>
            <div class="sep sep--center" style="margin-top:var(--sp-8);"></div>
        </div>
    </section>

    <?php require_once __DIR__ . '/includes/footer.php'; ?>

    <!-- ══════════════════════════════════════════ SCRIPTS ═══ -->
    <script>
        /* ── Toast notification helper ─────────────────────────────────────────────── */
        (function () {
            const container = document.createElement('div');
            container.id = 'toast-container';
            document.body.appendChild(container);

            window.showToast = function (message, type = 'info', duration = 3200) {
                const toast = document.createElement('div');
                toast.className = `toast toast--${type}`;
                toast.innerHTML = `<span class="toast__msg">${message}</span>`;
                container.appendChild(toast);
                setTimeout(() => {
                    toast.classList.add('is-leaving');
                    toast.addEventListener('animationend', () => toast.remove());
                }, duration);
            };
        })();

        /* ── Global Event Delegation for Dynamic Content ────────────────────────────── */
        (function () {
            const loggedIn = <?= json_encode(is_logged_in()) ?>;

            // 1. Reusable Scroll-Reveal Initializer
            window.initReveal = function () {
                if (!('IntersectionObserver' in window)) {
                    document.querySelectorAll('.reveal').forEach(el => el.classList.add('is-visible'));
                    return;
                }
                const observer = new IntersectionObserver((entries, obs) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            obs.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

                document.querySelectorAll('.reveal:not(.is-visible)').forEach(el => observer.observe(el));
            };

            // Initialize reveal on first load
            initReveal();

            // 2. Global Event Listener for Clicks
            document.addEventListener('click', async function (e) {

                // --- A. Wishlist Toggle ---
                const wishlistBtn = e.target.closest('.js-wishlist-btn');
                if (wishlistBtn) {
                    e.preventDefault();
                    e.stopPropagation();

                    if (!loggedIn) {
                        window.location.href = '<?= BASE_URL ?>/login.php';
                        return;
                    }

                    const productId = parseInt(wishlistBtn.dataset.productId, 10);
                    if (!productId) return;

                    wishlistBtn.disabled = true;

                    try {
                        const res = await fetch('<?= BASE_URL ?>/api/wishlist.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({ product_id: productId }),
                        });

                        if (!res.ok) throw new Error('Server error');
                        const data = await res.json();

                        if (data.success) {
                            const isNowWishlisted = data.wishlisted;
                            const svg = wishlistBtn.querySelector('svg');

                            wishlistBtn.classList.toggle('is-wishlisted', isNowWishlisted);
                            wishlistBtn.setAttribute('aria-pressed', isNowWishlisted ? 'true' : 'false');
                            wishlistBtn.setAttribute('aria-label', isNowWishlisted ? 'Remove from wishlist' : 'Add to wishlist');

                            if (svg) svg.setAttribute('fill', isNowWishlisted ? 'currentColor' : 'none');

                            showToast(
                                isNowWishlisted ? 'Added to your wishlist.' : 'Removed from wishlist.',
                                isNowWishlisted ? 'success' : 'info'
                            );
                        } else {
                            showToast(data.message || 'Something went wrong.', 'error');
                        }
                    } catch (err) {
                        showToast('Unable to update wishlist. Please try again.', 'error');
                        console.error('Wishlist error:', err);
                    } finally {
                        wishlistBtn.disabled = false;
                    }
                    return;
                }

                // --- B. AJAX Filters ---
                const filterLink = e.target.closest('#collection .filter-btn, #collection .section-header a.btn-ghost');
                if (filterLink) {
                    e.preventDefault();
                    const href = filterLink.href;

                    // Push state for history
                    history.pushState({}, '', href);

                    const collection = document.getElementById('collection');
                    if (!collection) return;

                    collection.style.opacity = '0.5';
                    collection.style.pointerEvents = 'none';
                    collection.style.transition = 'opacity var(--duration-base) var(--ease-out)';

                    try {
                        const res = await fetch(href, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        const html = await res.text();

                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        const newCollection = doc.getElementById('collection');

                        if (newCollection) {
                            collection.innerHTML = newCollection.innerHTML;
                            initReveal();
                        }
                    } catch (err) {
                        console.error('Filter error', err);
                        window.location.href = href; // fallback on error
                    } finally {
                        collection.style.opacity = '1';
                        collection.style.pointerEvents = 'auto';
                    }
                }
            });

            // 3. Global Event Listener for Forms (Add to Cart)
            document.addEventListener('submit', async function (e) {
                const form = e.target;

                if (form.matches('form[action*="CartController.php"]')) {
                    e.preventDefault();

                    const btn = form.querySelector('button[type="submit"]');
                    if (btn) btn.disabled = true;

                    const formData = new FormData(form);

                    try {
                        const res = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            },
                            body: formData
                        });

                        if (!res.ok) throw new Error('Network response was not ok');
                        const data = await res.json();

                        if (data.success) {
                            showToast(data.message, 'success');

                            const cartCountEls = document.querySelectorAll('.nav-cart-count');
                            cartCountEls.forEach(el => {
                                el.textContent = data.cartCount;
                                el.style.display = data.cartCount > 0 ? 'inline-flex' : 'none';
                            });
                        } else {
                            showToast(data.message || 'Error adding to cart', 'error');
                        }
                    } catch (err) {
                        console.error('Cart AJAX Error:', err);
                        showToast('Unable to add to cart right now.', 'error');
                    } finally {
                        if (btn) btn.disabled = false;
                    }
                }
            });

            // 4. Handle browser back/forward buttons for filters
            window.addEventListener('popstate', async function () {
                if (window.location.pathname.includes('index.php')) {
                    const collection = document.getElementById('collection');
                    if (!collection) return;

                    collection.style.opacity = '0.5';
                    collection.style.pointerEvents = 'none';

                    try {
                        const res = await fetch(window.location.href, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        const html = await res.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const newCollection = doc.getElementById('collection');

                        if (newCollection) {
                            collection.innerHTML = newCollection.innerHTML;
                            initReveal();
                        }
                    } catch (err) {
                        window.location.reload();
                    } finally {
                        collection.style.opacity = '1';
                        collection.style.pointerEvents = 'auto';
                    }
                }
            });

        })();
    </script>

</body>

</html>