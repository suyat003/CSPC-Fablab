@extends('layout.app')

@section('content')
    <div class="d-flex vh-100" style="background-color: #f8f9fa; overflow: hidden;">
        <!-- Desktop Sidebar -->
        <aside class="d-none d-md-block border-end border-white border-opacity-10 shadow-sm position-fixed top-0 start-0 h-100" style="width: 280px; z-index: 1040; background-color: #05111a;">
            @include('customer.partials.sidebar')
        </aside>

        <!-- Spacer for fixed sidebar -->
        <div class='d-none d-md-block sidebar-spacer flex-shrink-0' style='width: 280px;'></div>

        <!-- Spacer for fixed sidebar -->
        

        <!-- Mobile Sidebar (Offcanvas) -->
        <div class="offcanvas offcanvas-start border-0" tabindex="-1" id="customerSidebarOffcanvas"
            aria-labelledby="customerSidebarOffcanvasLabel" style="width: 280px; background-color: #0e2e45;">
            <div class="offcanvas-body p-0 overflow-hidden">
                @include('customer.partials.sidebar')
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-grow-1 d-flex flex-column" style="background-color: #f1f4f8; overflow: hidden;">
            <!-- Top Navbar -->
            <header class="flex-shrink-0 bg-white shadow-sm" style="z-index: 1042;">
                @include('customer.partials.navbar')
            </header>

            <!-- Page Content -->
            <main class="flex-grow-1 p-3 p-md-4" style="overflow-y: auto;" id="shopScroll">
                <div class="container-fluid">
                    
                    <!-- Search & Categories Header -->
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                        <div>
                            <h4 class="fw-bold text-dark mb-1">Product Catalog</h4>
                            <p class="text-muted small mb-0">Explore our available items and materials.</p>
                        </div>
                        <div class="d-flex gap-2 w-100 shop-search-wrap">
                            <form action="{{ route('customer.shop') }}" method="GET" class="input-group shop-search-form">
                                <span class="input-group-text bg-white border-end-0 rounded-start-pill ps-3">
                                    <i class="bi bi-search text-muted"></i>
                                </span>
                                <input type="text" name="search" class="form-control border-start-0 rounded-end-pill" 
                                       placeholder="Search products..." value="{{ request('search') }}">
                            </form>
                        </div>
                    </div>

                    <!-- Category Quick Filters -->
                    <div class="d-flex gap-2 overflow-x-auto pb-3 mb-4 no-scrollbar">
                        <a href="{{ route('customer.shop') }}"
                           class="btn {{ !request('category') || request('category') == 'all' ? 'btn-primary' : 'btn-white border' }} rounded-pill px-4 small fw-bold text-decoration-none category-chip flex-shrink-0 text-nowrap">
                            All Items
                        </a>
                        @foreach($categories as $category)
                            <a href="{{ route('customer.shop', ['category' => $category->name, 'search' => request('search')]) }}"
                               class="btn {{ request('category') == $category->name ? 'btn-primary' : 'btn-white border' }} rounded-pill px-4 small fw-bold text-decoration-none category-chip flex-shrink-0 text-nowrap">
                                {{ $category->name }}
                            </a>
                        @endforeach
                    </div>

                    {{-- Came from the Order button on the landing page's catalogue. --}}
                    @if($focus && $products->isNotEmpty())
                        <div class="alert alert-light border rounded-4 d-flex flex-wrap align-items-center gap-2 small mb-4 shop-focus-note">
                            <i class="bi bi-info-circle text-primary"></i>
                            <span>Showing the product you picked on the home page.</span>
                            <a href="{{ route('customer.shop') }}" class="fw-bold text-primary text-decoration-none">See all products <i class="bi bi-arrow-right"></i></a>
                        </div>
                    @endif

                    <!-- Products Grid — 5 columns at rest, zooming out to 8 on scroll -->
                    <div class="row g-3 g-md-4" id="shopGrid">
                        @forelse($products as $product)
                        <div class="col-6 col-md-4 col-lg-3 col-xl-2dot4">
                            <div class="card h-100 border-0 shadow-sm rounded-4 product-card overflow-hidden">
                                <!-- Image Preview -->
                                <div class="position-relative">
                                    <div class="ratio ratio-1x1 bg-light border-bottom">
                                        <div class="d-flex align-items-center justify-content-center overflow-hidden rounded-top-4"
                                             style="background-image: url('{{ $product->image_url ?: asset('img/FABLAB-LOGO.png') }}'); background-size: cover; background-position: center;">
                                            @if(!$product->image_url)
                                                <i class="bi bi-image text-muted opacity-50 display-6"></i>
                                            @endif
                                        </div>
                                    </div>
                                    
                                    <!-- Badge for Customizable -->
                                    @if($product->is_customizable)
                                    <div class="position-absolute top-0 end-0 m-3">
                                        <span class="badge bg-accent text-primary rounded-pill shadow-sm small fw-bold">
                                            <i class="bi bi-palette-fill me-1"></i> Customizable
                                        </span>
                                    </div>
                                    @endif

                                    <!-- Status Badge -->
                                    <div class="position-absolute top-0 start-0 m-3">
                                        @if($product->stock <= 0)
                                            <span class="badge bg-danger rounded-pill shadow-sm small fw-bold">OUT OF STOCK</span>
                                        @elseif($product->stock <= $product->low_stock_threshold)
                                            <span class="badge bg-warning text-dark rounded-pill shadow-sm small fw-bold">LOW STOCK</span>
                                        @endif
                                    </div>
                                </div>

                                <!-- Content -->
                                <div class="card-body p-3 d-flex flex-column">
                                    <div class="mb-2">
                                        <div class="small text-muted mb-1">{{ $product->category->name ?? 'Uncategorized' }}</div>
                                        <h6 class="fw-bold text-dark mb-0 text-truncate" title="{{ $product->name }}">{{ $product->name }}</h6>
                                    </div>
                                    
                                    <div class="mt-auto pt-3 border-top">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                {{-- Bigger garments cost more, so a sized product quotes its smallest. --}}
                                                @if($product->priceVariesBySize())
                                                    <div class="small text-muted mb-0">Sizes from</div>
                                                    <h5 class="fw-bold text-primary mb-0">₱{{ number_format(min($product->pricesBySize()), 2) }}</h5>
                                                @else
                                                    <div class="small text-muted mb-0">Price per {{ $product->unit }}</div>
                                                    <h5 class="fw-bold text-primary mb-0">₱{{ number_format($product->price, 2) }}</h5>
                                                @endif
                                            </div>
                                            <div class="small fw-bold {{ $product->stock <= $product->low_stock_threshold ? 'text-danger' : 'text-success' }}">
                                                {{ $product->stock }} {{ $product->unit }} left
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Footer/Action Overlay on Hover -->
                                <div class="product-overlay">
                                    <div class="d-flex flex-column gap-2 p-3 w-100 product-actions">
                                        @php
                                            // A product stocked per size and colour needs the
                                            // shopper to pick a cell, so its Add button opens the
                                            // quick view with the picker rather than adding blind.
                                            $variantOptions = $product->variants->map(fn ($v) => [
                                                'id' => $v->product_variant_id,
                                                'size' => $v->size,
                                                'size_short' => $v->sizeShort(),
                                                'color_id' => $v->color_id,
                                                'color' => $v->color?->name,
                                                'hex' => $v->color?->hex_code,
                                                'stock' => (int) $v->stock,
                                                // The size's own price: the product's plus its surcharge.
                                                'price' => $product->priceForSize($v->size),
                                            ])->values();
                                        @endphp
                                        <button class="btn btn-primary fw-bold rounded-pill w-100 small shadow-sm py-2 btn-add-to-cart"
                                                title="Add to Cart"
                                                data-id="{{ $product->product_id }}"
                                                data-name="{{ $product->name }}"
                                                data-has-variants="{{ $variantOptions->isNotEmpty() ? 1 : 0 }}"
                                                {{ $product->stock <= 0 ? 'disabled' : '' }}>
                                            <i class="bi bi-cart-plus me-lg-1"></i> <span class="d-none d-lg-inline">Add to Cart</span>
                                        </button>
                                        <button class="btn btn-white text-dark fw-bold rounded-pill w-100 small shadow-sm py-2 btn-quick-view"
                                                title="Quick View"
                                                data-id="{{ $product->product_id }}"
                                                data-name="{{ $product->name }}"
                                                data-has-sizes="{{ $product->has_sizes ? 1 : 0 }}"
                                                data-variants="{{ $variantOptions->toJson() }}"
                                                data-description="{{ $product->description }}"
                                                data-price="{{ $product->priceVariesBySize() ? 'From ₱' . number_format(min($product->pricesBySize()), 2) : '₱' . number_format($product->price, 2) }}"
                                                data-image="{{ $product->image_url ?: asset('img/FABLAB-LOGO.png') }}"
                                                data-category="{{ $product->category->name ?? 'Uncategorized' }}"
                                                data-stock="{{ $product->stock }}"
                                                data-unit="{{ $product->unit }}"
                                                data-sku="{{ $product->sku }}"
                                                data-customizable="{{ $product->is_customizable ? 1 : 0 }}"
                                                data-brand="{{ $product->brand }}">
                                            <i class="bi bi-eye me-lg-1"></i> <span class="d-none d-lg-inline">Quick View</span>
                                        </button>
                                        @if($product->is_customizable)
                                        <a href="{{ route('customer.customize.index', ['product_id' => $product->product_id]) }}" class="btn btn-accent text-primary fw-bold rounded-pill w-100 small shadow-sm py-2 text-decoration-none text-center" title="Customize Now">
                                            <i class="bi bi-magic me-lg-1"></i> <span class="d-none d-lg-inline">Customize Now</span>
                                        </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="col-12 text-center py-5 shop-grid-empty">
                            <div class="mb-3">
                                <i class="bi bi-bag-x text-muted display-1 opacity-25"></i>
                            </div>
                            @if($focus)
                                <h5 class="text-muted">That product isn't available any more.</h5>
                                <a href="{{ route('customer.shop') }}" class="btn btn-primary rounded-pill px-4 mt-2">See all products</a>
                            @else
                                <h5 class="text-muted">No products available at the moment.</h5>
                            @endif
                        </div>
                        @endforelse
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center mt-5 mb-4 pagination-container">
                        {{ $products->appends(request()->query())->links('pagination::bootstrap-5') }}
                    </div>

                </div>
            </main>
        </div>
    </div>

    @include('customer.shop.components.quick-view-modal')

    <style>
        /* Shop Enhancements */
        .product-card {
            transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275), box-shadow 0.3s ease;
            position: relative;
        }

        .product-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0,0,0,0.08) !important;
        }

        .product-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(14, 46, 69, 0.95), transparent);
            padding: 5px;
            opacity: 0;
            transition: opacity 0.3s ease;
            display: flex;
            justify-content: center;
            align-items: flex-end;
            height: 100%;
            border-radius: 12px;
            pointer-events: none;
            z-index: 2;
        }

        .product-card:hover .product-overlay {
            opacity: 1;
            pointer-events: all;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .btn-white {
            background: white;
            border-color: #dee2e6;
        }

        .btn-white:hover {
            background: #f8f9fa;
            border-color: #ffc508;
        }

        .pagination-rounded .page-link {
            color: #0e2e45;
            font-weight: 600;
        }

        .pagination-container .pagination {
            gap: 5px;
        }

        .pagination-container .page-link {
            border: none;
            border-radius: 8px !important;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            padding: 8px 16px;
            color: #0e2e45;
            font-weight: 600;
        }

        .pagination-container .page-item.active .page-link {
            background-color: #0e2e45;
            color: white;
        }

        @media (min-width: 1200px) {
            .col-xl-2dot4 {
                flex: 0 0 auto;
                width: 20%; /* 100% / 5 columns */
            }
        }

        /* ============================================
           Scroll-to-zoom-out grid ( >= xl / 1200px )

           The catalogue starts at the 5-up layout the Bootstrap columns
           describe and goes to 6 as you scroll. Two properties carry it,
           both set on the grid by the script below:

             --shop-cols  the column count, 5 or 6. Whole columns only —
                          there is no half a card — so the layout changes
                          in one step and the script animates that step
                          rather than letting it snap.
             --shop-zoom  the new card width as a fraction of the old,
                          multiplied into every type size and pad here so a
                          card's contents shrink with the card instead of
                          staying big inside it.

           Nothing here transitions. The step is played by the script, which
           moves each card from where it was to where it now is; a CSS
           transition on top of that would fight it, easing the type on a
           different curve from the card holding it.

           Below xl, and whenever the reader asked for reduced motion, the
           script sets neither property and the Bootstrap columns are left
           to lay the grid out on their own.
           ============================================ */
        @media (min-width: 1200px) {
            #shopGrid {
                --shop-cols: 5;
                --shop-zoom: 1;
                display: grid;
                grid-template-columns: repeat(var(--shop-cols), minmax(0, 1fr));
                gap: 1.5rem;
                margin: 0;
                align-content: start;
            }

            /* The script parks each card on its old box and releases it, so
               the transform is the animation. Nothing else may transition
               transform here or the release turns into a fight. */
            #shopGrid > .shop-card-flip {
                transition: transform 420ms cubic-bezier(0.22, 0.61, 0.36, 1);
                will-change: transform;
            }

            /* .row and .col-* still describe the small-screen layout, so
               undo the width, gutter padding and gutter margin they carry
               into the grid rather than dropping the classes. */
            #shopGrid > * {
                width: auto !important;
                max-width: none !important;
                flex: none !important;
                margin-top: 0 !important;
                padding-left: 0 !important;
                padding-right: 0 !important;
            }

            #shopGrid .shop-grid-empty {
                grid-column: 1 / -1;
            }

            /* Everything the card draws at a fixed rem size, restated as a
               multiple of the zoom. */
            #shopGrid .card-body {
                padding: calc(1rem * var(--shop-zoom)) !important;
            }
            #shopGrid .card-body h6 {
                font-size: calc(1rem * var(--shop-zoom));
            }
            #shopGrid .card-body h5 {
                font-size: calc(1.25rem * var(--shop-zoom));
            }
            #shopGrid .card-body .small {
                font-size: calc(0.875rem * var(--shop-zoom));
            }
            #shopGrid .card-body .mt-auto {
                padding-top: calc(1rem * var(--shop-zoom)) !important;
            }
            #shopGrid .badge {
                font-size: calc(0.75rem * var(--shop-zoom));
            }
            #shopGrid .position-absolute.m-3 {
                margin: calc(1rem * var(--shop-zoom)) !important;
            }
            #shopGrid .product-overlay > div {
                padding: calc(1rem * var(--shop-zoom)) !important;
                gap: calc(0.5rem * var(--shop-zoom)) !important;
            }
            #shopGrid .product-overlay .btn {
                font-size: calc(0.875rem * var(--shop-zoom));
                padding: calc(0.5rem * var(--shop-zoom)) calc(0.75rem * var(--shop-zoom)) !important;
            }
        }

        /* Desktop: search keeps its compact, right-aligned size. */
        @media (min-width: 768px) {
            .shop-search-wrap {
                width: auto !important;
            }
            .shop-search-form {
                max-width: 300px;
            }
        }

        /* ============================================
           Mobile responsiveness ( < lg / 992px )
           See ResponsiveMobileNote.md (§5b grid page, §6 modal)
           ============================================ */
        @media (max-width: 991.98px) {
            /* Search spans the full row instead of a cramped 300px box. */
            .shop-search-wrap { width: 100%; }

            /* The action buttons live in a hover-only overlay — touch
               devices can never reveal them. On mobile drop the overlay
               out of its absolute layer and render the buttons inline at
               the bottom of the card so they're always tappable. */
            .product-overlay {
                position: static;
                opacity: 1;
                pointer-events: all;
                height: auto;
                background: transparent;
                padding: 0;
                border-radius: 0;
            }
            .product-overlay > div {
                padding: 0 0.75rem 0.75rem !important;
            }
            /* Icon-only: lay the actions out as one compact row of
               equal-width icon buttons instead of stacked text bars. */
            .product-actions {
                flex-direction: row !important;
            }
            .product-actions .btn {
                width: auto !important;
                flex: 1 1 0;
                padding-left: 0;
                padding-right: 0;
            }
            .product-actions .btn i {
                margin: 0 !important;
            }
            /* No hover lift on touch (it sticks after a tap). */
            .product-card:hover {
                transform: none;
            }

            /* Category chips: compact pills that stay on ONE line and
               scroll horizontally instead of wrapping/growing tall. */
            .category-chip {
                padding: 0.3rem 0.85rem !important;
                font-size: 0.75rem !important;
            }

            /* Quick View modal: shrink type, spacing and the big image
               preview so the dialog fits a phone screen. */
            .modal-title { font-size: 1rem; }
            .modal-body  { font-size: 0.85rem; }
            #quickViewModal .modal-dialog { margin: 0.5rem; }
            #quickViewModal .p-4,
            #quickViewModal .p-lg-5 { padding: 1rem !important; }
            #quickViewModal h3 { font-size: 1.15rem; }
            #quickViewModal h2 { font-size: 1.4rem; }
            #quickViewModal .btn,
            #quickViewModal .small,
            #quickViewModal small { font-size: 0.8rem; }
            #quickViewModal .row.g-3 { --bs-gutter-y: 0.5rem; }
            #qv-image {
                max-height: 220px !important;
            }

            /* Shrink Bootstrap's pager so it fits a phone row. */
            .pagination-container .pagination {
                gap: 3px;
            }
            .pagination-container .page-link {
                padding: 6px 10px;
                font-size: 0.8rem;
            }
        }

        /* ============================================
           Phone tier ( < sm / 576px ) — cards are 2-up here,
           so compact every part to fit a ~170px column.
           ============================================ */
        @media (max-width: 575.98px) {
            .product-card .card-body {
                padding: 0.6rem !important;
            }
            .product-card .card-body h6 {
                font-size: 0.78rem;
            }
            .product-card .card-body h5 {
                font-size: 0.95rem;
            }
            .product-card .card-body .small {
                font-size: 0.68rem;
            }
            .product-card .card-body .mt-auto {
                padding-top: 0.5rem !important;
            }
            /* Stack price & stock — they don't fit side by side. */
            .product-card .card-body .mt-auto .d-flex {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 0.15rem;
            }
            /* Smaller corner badges. */
            .product-card .badge {
                font-size: 0.6rem;
            }
            .product-card .position-absolute.m-3 {
                margin: 0.5rem !important;
            }
            /* Tighter action buttons. */
            .product-overlay > div {
                gap: 0.4rem !important;
            }
            .product-overlay .btn {
                font-size: 0.72rem;
                padding-top: 0.4rem;
                padding-bottom: 0.4rem;
            }

            /* Quick View modal: nearly full-screen, single tight column. */
            #quickViewModal .modal-dialog {
                margin: 0.4rem;
                max-width: none;
            }
            #qv-image {
                max-height: 200px !important;
            }
            #quickViewModal .p-4,
            #quickViewModal .p-lg-5 {
                padding: 0.85rem !important;
            }
            #quickViewModal h3 { font-size: 1.05rem; }
            #quickViewModal h2 { font-size: 1.25rem; }
            #quickViewModal .mb-4 { margin-bottom: 0.75rem !important; }
            #quickViewModal .btn-lg {
                padding: 0.6rem 1rem;
                font-size: 0.85rem;
            }
        }

        /* Dark mode (partials/dark-theme): the rules above, for a dark page. */
        [data-bs-theme="dark"] .btn-white:hover { background: var(--fl-surface-2); }
        [data-bs-theme="dark"] .pagination-rounded .page-link { color: #95c6e9; }
        [data-bs-theme="dark"] .pagination-container .page-link { color: #95c6e9; }
    </style>
    @push('scripts')
    <script>
        $(document).ready(function() {
            /**
             * Post a line to the cart. `extra` carries the size and colour for
             * a product stocked per cell; the server refuses the add without
             * them, so the picker in the quick view is the only way such a
             * product gets in.
             */
            function addToCart(productId, extra, btn) {
                const originalContent = btn ? btn.html() : null;
                if (btn) {
                    btn.html('<span class="spinner-border spinner-border-sm me-1"></span> Adding...');
                    btn.prop('disabled', true);
                }

                $.ajax({
                    url: "{{ route('customer.cart.add') }}",
                    method: "POST",
                    data: Object.assign({
                        _token: "{{ csrf_token() }}",
                        product_id: productId,
                        quantity: 1
                    }, extra || {}),
                    success: function(response) {
                        if (response.success) {
                            showToast(response.message, 'success');
                            if (typeof window.updateCartBadge === 'function') {
                                window.updateCartBadge(response.cart_count);
                            } else {
                                $('.cart-badge').text(response.cart_count).show();
                            }
                        }
                    },
                    error: function(xhr) {
                        const message = xhr.responseJSON ? xhr.responseJSON.message : 'Error adding to cart';
                        showToast(message, 'error');
                    },
                    complete: function() {
                        if (btn) {
                            btn.html(originalContent);
                            btn.prop('disabled', false);
                        }
                    }
                });
            }

            $('.btn-add-to-cart').on('click', function(e) {
                e.preventDefault();
                const btn = $(this);

                // A sized or coloured product is picked in the quick view.
                if (String(btn.data('has-variants')) === '1') {
                    $(`.btn-quick-view[data-id="${btn.data('id')}"]`).trigger('click');
                    return;
                }

                addToCart(btn.data('id'), {}, btn);
            });

            // The picker state for the product open in the quick view.
            const picker = { productId: null, variants: [], hasSizes: false, size: null, colorId: null, unit: 'pcs', basePrice: '' };

            const peso = (n) => '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            function pickerStock() {
                const hasColours = picker.variants.some(v => v.color_id);
                const match = picker.variants.find(v =>
                    (picker.hasSizes ? v.size === picker.size : true) &&
                    (hasColours ? String(v.color_id) === String(picker.colorId) : true));
                return match ? match.stock : null;
            }

            /**
             * Draw the size buttons and colour swatches, greying out cells with
             * nothing in them for the other choice, and keep the stock status
             * and the Add button honest about the picked cell.
             */
            function renderPicker() {
                const hasColours = picker.variants.some(v => v.color_id);
                const complete = (!picker.hasSizes || picker.size) && (!hasColours || picker.colorId);

                const sizes = [];
                picker.variants.forEach(v => { if (v.size && !sizes.find(s => s.size === v.size)) sizes.push({ size: v.size, short: v.size_short, price: Number(v.price) }); });

                // Bigger garments cost more: each size says its price, and the
                // headline price follows the size picked.
                const pricesVary = new Set(sizes.map(s => s.price.toFixed(2))).size > 1;
                const picked = sizes.find(s => s.size === picker.size);
                $('#qv-price').text(picked && pricesVary ? peso(picked.price) : picker.basePrice);
                $('#qv-size-price-hint').prop('hidden', !pricesVary);
                const colours = [];
                picker.variants.forEach(v => { if (v.color_id && !colours.find(c => c.id === v.color_id)) colours.push({ id: v.color_id, name: v.color, hex: v.hex }); });

                const stockFor = (size, colorId) => {
                    const cells = picker.variants.filter(v =>
                        (size === undefined || v.size === size) && (colorId === undefined || String(v.color_id) === String(colorId)));
                    return cells.reduce((sum, v) => sum + v.stock, 0);
                };

                $('#qv-sizes-block').prop('hidden', !picker.hasSizes);
                $('#qv-sizes').html(sizes.map(s => {
                    const stock = stockFor(s.size, hasColours && picker.colorId ? picker.colorId : undefined);
                    const price = pricesVary ? `<span class="qv-size-price">${peso(s.price)}</span>` : '';
                    return `<button type="button" class="qv-size ${picker.size === s.size ? 'active' : ''} ${stock <= 0 ? 'is-out' : ''}" data-size="${s.size}" title="${peso(s.price)} · ${stock <= 0 ? 'Out of stock' : stock + ' available'}">${s.short}${price}</button>`;
                }).join(''));

                $('#qv-colours-block').prop('hidden', !hasColours);
                $('#qv-colours').html(colours.map(c => {
                    const stock = stockFor(picker.hasSizes && picker.size ? picker.size : undefined, c.id);
                    return `<span class="qv-colour ${String(picker.colorId) === String(c.id) ? 'active' : ''} ${stock <= 0 ? 'is-out' : ''}" data-color-id="${c.id}" style="background:${c.hex}" title="${c.name}${stock <= 0 ? ' — out of stock' : ' — ' + stock + ' available'}" role="button"></span>`;
                }).join(''));

                const stockStatus = $('#qv-stock-status');
                const addBtn = $('#qv-add-to-cart-btn');
                const stock = complete ? pickerStock() : null;

                if (!complete) {
                    stockStatus.text('Pick a size and colour').removeClass('text-success text-danger').addClass('text-warning');
                    addBtn.prop('disabled', true).html('<i class="bi bi-cart-plus me-2"></i> Add to Cart');
                    $('#qv-pick-hint').prop('hidden', false);
                } else if (!stock || stock <= 0) {
                    stockStatus.text('Out of Stock').removeClass('text-success text-warning').addClass('text-danger');
                    addBtn.prop('disabled', true).text('Out of Stock');
                    $('#qv-pick-hint').prop('hidden', true);
                } else {
                    stockStatus.text(stock + ' ' + picker.unit + ' Available').removeClass('text-danger text-warning').addClass('text-success');
                    addBtn.prop('disabled', false).html('<i class="bi bi-cart-plus me-2"></i> Add to Cart');
                    $('#qv-pick-hint').prop('hidden', true);
                }
            }

            $(document).on('click', '#qv-sizes .qv-size', function () {
                picker.size = $(this).data('size');
                renderPicker();
            });
            $(document).on('click', '#qv-colours .qv-colour', function () {
                picker.colorId = $(this).data('color-id');
                renderPicker();
            });

            // Quick View Logic
            $('.btn-quick-view').on('click', function() {
                const btn = $(this);
                const data = btn.data();

                $('#qv-name').text(data.name);
                $('#qv-description').text(data.description || 'No description available.');
                $('#qv-price').text(data.price);
                $('#qv-image').attr('src', data.image);
                $('#qv-category').text(data.category);
                $('#qv-sku').text('SKU: ' + data.sku);
                $('#qv-brand').text(data.brand || 'No Brand');

                const stock = parseInt(data.stock);
                const unit = data.unit;

                // The rail's detail list, under the image.
                $('#qv-meta-category').text(data.category);
                $('#qv-meta-unit').text(unit);
                $('#qv-customizable').prop('hidden', String(data.customizable) !== '1');
                const stockStatus = $('#qv-stock-status');
                const addBtn = $('#qv-add-to-cart-btn');
                addBtn.data('id', data.id);

                // A product stocked per cell: the picker decides the status.
                let variants = data.variants;
                if (typeof variants === 'string') { try { variants = JSON.parse(variants); } catch (e) { variants = []; } }
                picker.productId = data.id;
                picker.variants = Array.isArray(variants) ? variants : [];
                picker.hasSizes = String(data.hasSizes) === '1';
                picker.size = null;
                picker.colorId = null;
                picker.unit = unit;
                picker.basePrice = data.price;

                const perCell = picker.variants.length > 0;
                $('#qv-variants').prop('hidden', !perCell);
                $('#qv-pick-hint').prop('hidden', true);

                if (perCell) {
                    renderPicker();
                } else if (stock <= 0) {
                    stockStatus.text('Out of Stock').removeClass('text-success text-warning').addClass('text-danger');
                    addBtn.prop('disabled', true).text('Out of Stock');
                } else {
                    stockStatus.text(stock + ' ' + unit + ' Available').removeClass('text-danger text-warning').addClass('text-success');
                    addBtn.prop('disabled', false).html('<i class="bi bi-cart-plus me-2"></i> Add to Cart');
                }

                const qvModal = new bootstrap.Modal(document.getElementById('quickViewModal'));
                qvModal.show();
            });

            // Handle Add to Cart from Quick View Modal
            $('#qv-add-to-cart-btn').on('click', function() {
                const productId = $(this).data('id');
                if (!productId) return;

                const extra = {};
                if (picker.variants.length) {
                    if (picker.hasSizes) extra.size = picker.size;
                    if (picker.colorId) extra.color_id = picker.colorId;
                }

                bootstrap.Modal.getInstance(document.getElementById('quickViewModal')).hide();
                addToCart(productId, extra, $(this));
            });

            // Sent here by the landing page's Order button: open that
            // product's quick view, where its size and colour are picked.
            @if($focus)
                $('.btn-quick-view[data-id="{{ $focus }}"]').first().trigger('click');
            @endif
        });
    </script>

    <script>
        /**
         * Scroll-to-zoom-out for the product grid.
         *
         * Turns downward scrolling into a column count — 5 at the top of the
         * catalogue, 6 once you have scrolled a screenful — and plays the
         * change rather than letting it snap.
         *
         * What it deliberately does NOT read is scrollTop. Smaller cards need
         * fewer pixels, so zooming out shortens the page — and a shorter page
         * is one the browser answers by clamping scrollTop, which would wind
         * back the very zoom that shortened it. Reading the scrolling instead
         * of the scroll position breaks that circle: how far the reader has
         * pushed is a fact about them, and nothing the layout does can revise
         * it. The page is then free to be exactly as long as its cards need.
         *
         * Wheel is the input that always fires, scroll room or none, so it
         * leads. Scroll deltas are read too — that is a scrollbar drag or a
         * PageDown, which raise no wheel event — but only outside the quiet
         * window after a wheel, since wheel scrolling raises both and would
         * otherwise count twice. A reader who drives the page some third way
         * simply keeps the 5-column grid.
         *
         * The two thresholds are apart on purpose. One line to cross in both
         * directions would sit under the reader's finger at exactly the scroll
         * position they stopped at, and the grid would flick between layouts
         * on every small movement; going out at 60% and coming back at 40%
         * means a change has to be meant.
         *
         * The page scrolls inside <main>, not the window, so that is what we
         * listen to.
         */
        (function () {
            const grid = document.getElementById('shopGrid');
            const scroller = document.getElementById('shopScroll');
            if (!grid || !scroller) return;

            const IN_COLS = 5;       // at rest
            const OUT_COLS = 6;      // zoomed out
            const RANGE = 420;       // px of scrolling that spends the whole zoom
            const OUT_AT = 0.60;     // fraction of RANGE that zooms out
            const IN_AT = 0.40;      // and the lower one that comes back
            const WHEEL_QUIET = 150; // ms a wheel keeps the scroll handler off
            const LINE = 16;         // px per line, for deltaMode 1
            const PLAY = 420;        // ms, matched to the CSS transition

            const wide = window.matchMedia('(min-width: 1200px)');
            const still = window.matchMedia('(prefers-reduced-motion: reduce)');

            let spent = 0;           // px of the range used so far, 0..RANGE
            let cols = IN_COLS;
            let lastTop = scroller.scrollTop;
            let lastHeight = scroller.scrollHeight;
            let lastWheel = 0;
            let settle = null;

            const live = () => wide.matches && !still.matches;

            /**
             * Move the grid to a column count, playing the cards from where
             * they were to where they end up.
             *
             * The layout is applied first and measured second, so the numbers
             * are the browser's own rather than a guess at what six columns
             * will do. Each card is then parked back on its old box with a
             * transform and released on the next frame, which is the whole of
             * the animation: no card is ever laid out anywhere but its final
             * place, so nothing has to be undone if the reader turns round
             * mid-flight.
             *
             * The scale is what carries the size change. Type and padding
             * follow --shop-zoom and switch the instant it does, but a card
             * parked at its old width is scaled by exactly the ratio those
             * sizes changed by — so through the whole play it reads at the
             * size it had, and lands at the size it should be.
             */
            function setColumns(next) {
                if (next === cols) return;

                const cards = Array.from(grid.children);
                const before = cards.map((card) => card.getBoundingClientRect());

                cols = next;
                grid.style.setProperty('--shop-cols', cols);
                grid.style.setProperty('--shop-zoom', (IN_COLS / cols).toFixed(4));

                if (settle) { clearTimeout(settle); settle = null; }

                cards.forEach((card, i) => {
                    const now = card.getBoundingClientRect();
                    if (!now.width || !before[i].width) return;
                    card.classList.remove('shop-card-flip');
                    card.style.transformOrigin = 'top left';
                    card.style.transform =
                        'translate(' + (before[i].left - now.left) + 'px,' +
                        (before[i].top - now.top) + 'px) scale(' +
                        (before[i].width / now.width) + ',' +
                        (before[i].height / now.height) + ')';
                });

                // Read a layout property to make the parked transforms real
                // before the class that animates them is added; without the
                // flush the browser folds both into one style change and
                // there is nothing left to transition from.
                void grid.offsetWidth;

                cards.forEach((card) => {
                    card.classList.add('shop-card-flip');
                    card.style.transform = '';
                });

                settle = setTimeout(() => {
                    cards.forEach((card) => {
                        card.classList.remove('shop-card-flip');
                        card.style.transformOrigin = '';
                    });
                    settle = null;
                }, PLAY + 60);
            }

            function spend(delta) {
                if (!live()) return;
                spent = Math.min(Math.max(spent + delta, 0), RANGE);
                const p = spent / RANGE;
                if (p >= OUT_AT) setColumns(OUT_COLS);
                else if (p <= IN_AT) setColumns(IN_COLS);
            }

            function reset() {
                spent = 0;
                if (!live()) {
                    grid.style.removeProperty('--shop-cols');
                    grid.style.removeProperty('--shop-zoom');
                    cols = IN_COLS;
                    return;
                }
                setColumns(IN_COLS);
            }

            scroller.addEventListener('wheel', (e) => {
                lastWheel = e.timeStamp;
                const unit = e.deltaMode === 1 ? LINE : e.deltaMode === 2 ? scroller.clientHeight : 1;
                spend(e.deltaY * unit);
            }, { passive: true });

            scroller.addEventListener('scroll', (e) => {
                const top = scroller.scrollTop;
                const height = scroller.scrollHeight;
                // A page that just changed length moved this scrollTop on its
                // own. Adopt the new position, but read no intent into it.
                const moved = height === lastHeight ? top - lastTop : 0;
                lastTop = top;
                lastHeight = height;
                if (e.timeStamp - lastWheel > WHEEL_QUIET) spend(moved);
            }, { passive: true });

            wide.addEventListener('change', reset);
            still.addEventListener('change', reset);
        })();
    </script>
    @endpush
@endsection