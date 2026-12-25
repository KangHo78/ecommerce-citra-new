@extends('layouts.user')

@section('title', __('checkout.cart_title') . ' - ' . ($appStoreName ?? config('app.name')))

@section('style')
    <style>
        .cart-mobile-actions { display: none; }

        @media (max-width: 767px) {
            .cart-page { padding-bottom: 7rem; }
            .cart-desktop-summary { display: none; }
            .cart-mobile-actions {
                position: fixed;
                z-index: 145;
                right: 0;
                bottom: 0;
                left: 0;
                display: grid;
                grid-template-columns: minmax(0, 1fr) minmax(10rem, 1.25fr);
                align-items: center;
                gap: .75rem;
                border-top: 1px solid #dbe3ed;
                background: rgb(255 255 255 / .96);
                padding: .7rem 1rem max(.7rem, env(safe-area-inset-bottom));
                box-shadow: 0 -8px 26px rgb(15 23 42 / .12);
                backdrop-filter: blur(12px);
            }
        }
    </style>
@endsection
@section('content')
    @include('partials.navbar-user')

    <div id="toast" class="fixed bottom-6 right-6 z-50 hidden">
        <div
            class="flex items-center gap-3 bg-slate-800 text-white px-5 py-3 rounded-xl shadow-xl text-sm font-semibold">
            <i class="fi fi-rr-badge-check text-sm leading-none"></i>
            <span id="toast-msg">{{ __('checkout.success') }}</span>
        </div>
    </div>

    <div class="cart-page max-w-7xl mx-auto px-4 sm:px-6 py-5">
        <div class="grid lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                    <div
                        class="px-6 py-4 border-b border-slate-100 flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <h2 class="font-bold text-slate-800 flex items-center gap-2">
                            <i class="fi fi-rr-shopping-cart text-base text-blue-500 leading-none"></i>
                            {{ __('checkout.shopping_cart') }}
                        </h2>
                        <span class="text-sm text-slate-500" id="itemCountText">0 item</span>
                    </div>
                    <div class="px-6 py-3 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" id="selectAllCart" class="accent-blue-500" onchange="toggleSelectAll(this.checked)" />
                            <span class="text-sm text-slate-600">{{ __('checkout.select_all') }}</span>
                        </label>
                    </div>
                    <div id="cartItems" class="divide-y divide-slate-100 p-4 space-y-0"></div>
                </div>
            </div>
            <aside class="cart-desktop-summary">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 sticky top-20">
                    <h3 class="font-bold text-slate-800 mb-4">{{ __('checkout.shopping_summary') }}</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between text-slate-600">
                            <span>{{ __('checkout.total_items') }}</span>
                            <span id="sumItems">0 item</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal</span>
                            <span id="subtotalAmt">Rp 0</span>
                        </div>
                    </div>
                    <div class="border-t border-slate-100 mt-4 pt-4 flex items-center justify-between">
                        <span class="font-semibold text-slate-700">{{ __('checkout.total') }}</span>
                        <span id="grandTotal" class="font-extrabold text-blue-600">Rp 0</span>
                    </div>
                    @if (($cartTaxNote = \App\Support\TaxNote::forCatalog()) !== '')
                        <p class="mt-2 text-xs text-slate-600">{{ __('checkout.cart_tax_note', ['note' => $cartTaxNote]) }}</p>
                    @endif
                    <a href="{{ route('frontend.checkout') }}" id="checkoutBtn" data-cart-checkout
                        class="ec-btn ec-btn-primary ec-btn-lg mt-4 w-full">
                        {{ __('checkout.checkout') }}
                    </a>
                </div>
            </aside>
        </div>
    </div>
    <div class="cart-mobile-actions" aria-label="{{ __('checkout.checkout_actions') }}">
        <div class="min-w-0" aria-live="polite">
            <span class="block text-[.68rem] font-semibold text-slate-500">{{ __('checkout.shopping_total') }}</span>
            <strong data-cart-total class="mt-0.5 block truncate text-base font-extrabold text-[#0a3268]">Rp 0</strong>
        </div>
        <a href="{{ route('frontend.checkout') }}" id="mobileCheckoutBtn" data-cart-checkout
            class="ec-btn ec-btn-primary min-h-12">
            {{ __('checkout.checkout') }}
        </a>
    </div>
@endsection

@section('script')
    <script>
        const initialCartItems = @json($cartItems ?? []);
        const csrfToken = @json(csrf_token());
        const cartUpdateUrlTemplate = @json(route('frontend.cart.update', ['cart' => '__ID__']));
        const cartDeleteUrlTemplate = @json(route('frontend.cart.destroy', ['cart' => '__ID__']));
        const prepareCheckoutUrl = @json(route('frontend.cart.prepare-checkout'));
        const cartText = @json(__('checkout.js'));
        const cartT = (key, replacements = {}) => Object.entries(replacements).reduce(
            (text, [name, value]) => text.replaceAll(`:${name}`, String(value)),
            String(cartText[key] || key),
        );
        const detailProductBaseUrl = @json(url('/detail-produk'));
        const cartIndexUrl = @json(route('frontend.index'));

        let cartItems = Array.isArray(initialCartItems) ? [...initialCartItems] : [];
        const selectedCartIds = new Set(cartItems.map((item) => Number(item.cartId)));
        const pendingCartIds = new Set();
        let isCheckoutLoading = false;

        function showToast(msg) {
            const toast = document.getElementById('toast');
            const text = document.getElementById('toast-msg');
            if (!toast || !text) return;
            text.textContent = msg;
            toast.classList.remove('hidden');
            setTimeout(() => toast.classList.add('hidden'), 3000);
        }

        function getErrorMessage(error, fallbackMessage) {
            if (error && typeof error === 'object' && 'message' in error && error.message) {
                return String(error.message);
            }

            return fallbackMessage;
        }

        async function parseJsonSafe(res) {
            try {
                return await res.json();
            } catch (error) {
                return null;
            }
        }

        function formatCurrency(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
        }

        function setCheckoutLoadingState(isLoading) {
            isCheckoutLoading = isLoading;
            document.querySelectorAll('[data-cart-checkout]').forEach((checkoutBtn) => {
                checkoutBtn.classList.toggle('pointer-events-none', isLoading);
                checkoutBtn.classList.toggle('opacity-60', isLoading);
                checkoutBtn.setAttribute('aria-disabled', isLoading ? 'true' : 'false');
                checkoutBtn.textContent = isLoading ? cartT('preparing') : cartT('checkout');
            });
        }

        function updateSummary() {
            const selectedItems = cartItems.filter((item) => selectedCartIds.has(Number(item.cartId)));
            const totalItems = selectedItems.reduce((sum, item) => sum + Number(item.qty || 0), 0);
            const subtotal = selectedItems.reduce((sum, item) => sum + Number(item.price || 0) * Number(item.qty || 0), 0);
            document.getElementById('itemCountText').textContent = cartItems.length ? cartT('selected_items', { count: totalItems }) : cartT('cart_empty');
            document.getElementById('sumItems').textContent = cartT('items', { count: totalItems });
            document.getElementById('subtotalAmt').textContent = formatCurrency(subtotal);
            document.getElementById('grandTotal').textContent = formatCurrency(subtotal);
            document.querySelectorAll('[data-cart-total]').forEach((total) => {
                total.textContent = formatCurrency(subtotal);
            });
            const shouldDisableCheckout = totalItems <= 0 || isCheckoutLoading;
            document.querySelectorAll('[data-cart-checkout]').forEach((checkoutBtn) => {
                checkoutBtn.classList.toggle('pointer-events-none', shouldDisableCheckout);
                checkoutBtn.classList.toggle('opacity-60', shouldDisableCheckout);
                checkoutBtn.setAttribute('aria-disabled', shouldDisableCheckout ? 'true' : 'false');
            });
            const selectAll = document.getElementById('selectAllCart');
            if (selectAll) {
                const activeTotal = cartItems.length;
                const selectedTotal = cartItems.filter((item) => selectedCartIds.has(Number(item.cartId))).length;
                selectAll.checked = activeTotal > 0 && activeTotal === selectedTotal;
                selectAll.indeterminate = selectedTotal > 0 && selectedTotal < activeTotal;
            }
        }

        function normalizeCartQty(value, item = null) {
            const parsed = parseInt(value, 10);
            if (!Number.isFinite(parsed)) return 1;
            const stock = Number(item?.stock || 0);
            const maxQty = stock > 0 ? stock : parsed;

            return Math.max(1, Math.min(maxQty, parsed));
        }

        async function persistCartQty(idx, nextQty, options = {}) {
            const item = cartItems[idx];
            if (!item || pendingCartIds.has(Number(item.cartId))) return;
            const previousQuantity = Number(item.qty || 1);
            nextQty = normalizeCartQty(nextQty, item);
            if (!options.force && nextQty === previousQuantity) {
                renderCart();
                return;
            }
            const url = cartUpdateUrlTemplate.replace('__ID__', String(item.cartId));
            pendingCartIds.add(Number(item.cartId));
            renderCart();

            try {
                const res = await fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        quantity: nextQty
                    }),
                });
                const data = await parseJsonSafe(res);
                if (!res.ok) {
                    throw new Error(data?.message || cartT('update_failed'));
                }

                cartItems[idx].qty = nextQty;
                renderCart();
                if (!options.silent) {
                    showToast(data?.message || cartT('update_success'));
                }
                window.dispatchEvent(new Event('cart:updated'));
            } catch (error) {
                cartItems[idx].qty = previousQuantity;
                showToast(getErrorMessage(error, cartT('update_failed')));
            } finally {
                pendingCartIds.delete(Number(item.cartId));
                renderCart();
            }
        }

        async function changeQty(idx, delta) {
            const item = cartItems[idx];
            if (!item) return;
            await persistCartQty(idx, Number(item.qty || 1) + delta);
        }

        function handleCartQtyInput(idx, input) {
            const item = cartItems[idx];
            if (!item || !input.value) return;
            input.value = String(normalizeCartQty(input.value, item));
        }

        async function commitCartQtyInput(idx, input) {
            const item = cartItems[idx];
            if (!item) return;
            const nextQty = normalizeCartQty(input.value, item);
            input.value = String(nextQty);
            await persistCartQty(idx, nextQty, { silent: true, force: true });
        }

        async function removeItem(idx) {
            const item = cartItems[idx];
            if (!item || pendingCartIds.has(Number(item.cartId))) return;
            const url = cartDeleteUrlTemplate.replace('__ID__', String(item.cartId));
            pendingCartIds.add(Number(item.cartId));
            renderCart();

            try {
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await parseJsonSafe(res);
                if (!res.ok) {
                    throw new Error(data?.message || cartT('delete_failed'));
                }

                selectedCartIds.delete(Number(item.cartId));
                cartItems.splice(idx, 1);
                renderCart();
                showToast(data?.message || cartT('delete_success'));
                window.dispatchEvent(new Event('cart:updated'));
            } catch (error) {
                showToast(getErrorMessage(error, cartT('delete_failed')));
            } finally {
                pendingCartIds.delete(Number(item.cartId));
                renderCart();
            }
        }

        function toggleSelectAll(checked) {
            if (checked) {
                cartItems.forEach((item) => selectedCartIds.add(Number(item.cartId)));
            } else {
                selectedCartIds.clear();
            }
            renderCart();
        }

        function toggleItemSelection(cartId, checked) {
            const id = Number(cartId);
            if (checked) selectedCartIds.add(id);
            else selectedCartIds.delete(id);
            updateSummary();
        }

        async function proceedCheckout(e) {
            if (e) e.preventDefault();
            if (isCheckoutLoading) return;
            const ids = Array.from(selectedCartIds.values());
            if (!ids.length) {
                showToast(cartT('choose_product'));
                return;
            }

            setCheckoutLoadingState(true);
            updateSummary();

            try {
                const res = await fetch(prepareCheckoutUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        cart_ids: ids
                    }),
                });
                const data = await parseJsonSafe(res);
                if (!res.ok) {
                    throw new Error(data?.message || cartT('prepare_failed'));
                }

                window.location.href = data?.redirect || "{{ route('frontend.checkout') }}";
            } catch (error) {
                showToast(getErrorMessage(error, cartT('prepare_failed')));
                setCheckoutLoadingState(false);
                updateSummary();
            }
        }

        function createCartItemElement(item, idx) {
            const row = document.createElement('div');
            row.className = 'relative flex gap-3 py-4 pr-7';
            if (idx > 0) {
                row.classList.add('border-t', 'border-slate-100');
            }
            if (pendingCartIds.has(Number(item.cartId))) {
                row.classList.add('opacity-60');
            }

            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.className = 'mt-5 accent-blue-500 flex-shrink-0';
            checkbox.checked = selectedCartIds.has(Number(item.cartId));
            checkbox.disabled = pendingCartIds.has(Number(item.cartId));
            checkbox.setAttribute('aria-label', cartT('select_product', { name: item.name }));
            checkbox.addEventListener('change', function() {
                toggleItemSelection(Number(item.cartId), this.checked);
            });

            const productLink = document.createElement('a');
            productLink.href = `${detailProductBaseUrl}/${encodeURIComponent(item.slug || '')}`;
            productLink.className = 'flex-shrink-0';

            const image = document.createElement('img');
            image.src = item.image || '';
            image.alt = item.name || cartT('product');
            image.className = 'w-16 h-16 rounded-xl object-cover';
            productLink.appendChild(image);

            const content = document.createElement('div');
            content.className = 'flex-1 min-w-0';

            const title = document.createElement('a');
            title.href = productLink.href;
            title.className = 'font-semibold text-slate-800 text-sm line-clamp-2 mb-0.5 hover:text-blue-600 transition-colors block';
            title.textContent = item.name || cartT('product');

            const variant = document.createElement('p');
            variant.className = 'text-xs text-slate-500 mb-2';
            variant.textContent = item.variant || '-';
            variant.hidden = /^(varian: standar|-)$/i.test(variant.textContent);

            const meta = document.createElement('div');
            meta.className = 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2';

            const priceWrap = document.createElement('div');

            const price = document.createElement('span');
            price.className = 'font-bold text-slate-900 text-sm';
            price.textContent = formatCurrency(item.price);
            priceWrap.appendChild(price);

            if (Number(item.origPrice || 0) > Number(item.price || 0)) {
                const origPrice = document.createElement('span');
                origPrice.className = 'text-xs text-slate-400 line-through ml-1';
                origPrice.textContent = formatCurrency(item.origPrice);
                priceWrap.appendChild(origPrice);
            }

            const qtyControl = document.createElement('div');
            qtyControl.className = 'inline-flex items-center border border-slate-200 rounded-lg overflow-hidden self-start sm:self-auto';

            const decreaseBtn = document.createElement('button');
            decreaseBtn.type = 'button';
            decreaseBtn.className = 'px-2.5 py-1 text-slate-500 hover:bg-slate-50 transition-colors text-sm disabled:opacity-50 disabled:cursor-not-allowed';
            decreaseBtn.textContent = '-';
            decreaseBtn.disabled = pendingCartIds.has(Number(item.cartId)) || Number(item.qty || 1) <= 1;
            decreaseBtn.setAttribute('aria-label', cartT('decrease_qty', { name: item.name }));
            decreaseBtn.addEventListener('click', () => changeQty(idx, -1));

            const qtyInput = document.createElement('input');
            qtyInput.type = 'number';
            qtyInput.min = '1';
            if (Number(item.stock || 0) > 0) {
                qtyInput.max = String(Number(item.stock || 0));
            }
            qtyInput.inputMode = 'numeric';
            qtyInput.value = String(item.qty || 1);
            qtyInput.disabled = pendingCartIds.has(Number(item.cartId));
            qtyInput.className = 'w-20 px-2 py-1 text-sm font-semibold text-center border-x border-slate-200 focus:outline-none focus:bg-blue-50 disabled:bg-slate-50 disabled:text-slate-400';
            qtyInput.setAttribute('aria-label', cartT('quantity', { name: item.name }));
            qtyInput.addEventListener('input', () => handleCartQtyInput(idx, qtyInput));
            qtyInput.addEventListener('blur', () => commitCartQtyInput(idx, qtyInput));
            qtyInput.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    qtyInput.blur();
                }
            });

            const increaseBtn = document.createElement('button');
            increaseBtn.type = 'button';
            increaseBtn.className = 'px-2.5 py-1 text-slate-500 hover:bg-slate-50 transition-colors text-sm disabled:opacity-50 disabled:cursor-not-allowed';
            increaseBtn.textContent = '+';
            increaseBtn.disabled = pendingCartIds.has(Number(item.cartId)) || Number(item.qty || 0) >= Number(item.stock || 0);
            increaseBtn.setAttribute('aria-label', cartT('increase_qty', { name: item.name }));
            increaseBtn.addEventListener('click', () => changeQty(idx, 1));

            qtyControl.append(decreaseBtn, qtyInput, increaseBtn);

            meta.append(priceWrap, qtyControl);
            content.append(title, variant, meta);

            if (Number(item.stock || 0) > 0) {
                const stockNote = document.createElement('p');
                stockNote.className = 'mt-2 text-[11px] text-slate-400';
                stockNote.setAttribute('data-stock-info', '');
                stockNote.textContent = cartT('stock_available', { count: Number(item.stock || 0) });
                content.appendChild(stockNote);
            }

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'absolute top-4 right-0 sm:static text-slate-300 hover:text-red-400 transition-colors flex-shrink-0 self-start disabled:opacity-50 disabled:cursor-not-allowed';
            removeBtn.disabled = pendingCartIds.has(Number(item.cartId));
            removeBtn.setAttribute('aria-label', cartT('remove_product', { name: item.name }));
            removeBtn.innerHTML =
                '<i class="fi fi-rr-cross-small text-sm leading-none"></i>';
            removeBtn.addEventListener('click', () => removeItem(idx));

            row.append(checkbox, productLink, content, removeBtn);

            return row;
        }

        function renderCart() {
            const container = document.getElementById('cartItems');
            if (!cartItems.length) {
                container.innerHTML = '';

                const emptyState = document.createElement('div');
                emptyState.className = 'py-10 text-center';

                const text = document.createElement('p');
                text.className = 'text-slate-500 text-sm mb-3';
                text.textContent = cartT('cart_still_empty');

                const link = document.createElement('a');
                link.href = cartIndexUrl;
                link.className = 'inline-flex items-center gap-2 text-blue-600 text-sm font-semibold hover:text-blue-700';
                link.textContent = cartT('shop_now');

                emptyState.append(text, link);
                container.appendChild(emptyState);
                updateSummary();
                return;
            }

            container.innerHTML = '';
            cartItems.forEach((item, i) => {
                container.appendChild(createCartItemElement(item, i));
            });

            updateSummary();
        }

        document.querySelectorAll('[data-cart-checkout]').forEach((checkoutBtn) => {
            checkoutBtn.addEventListener('click', proceedCheckout);
        });
        renderCart();
    </script>
@endsection
