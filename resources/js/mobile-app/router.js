import { createRouter, createWebHistory } from 'vue-router';
import { useSessionStore } from './stores/session';
import HomeView from './views/HomeView.vue';

const routes = [
    {
        path: '/',
        name: 'home',
        component: HomeView,
        meta: { label: 'Home', nav: true },
    },
    {
        path: '/categories',
        name: 'categories',
        component: () => import('./views/CategoriesView.vue'),
        meta: { label: 'Katalog', nav: true, navSection: 'categories' },
    },
    {
        path: '/search',
        name: 'search',
        component: () => import('./views/ProductsView.vue'),
        meta: { label: 'Pencarian', nav: true, navSection: 'categories' },
    },
    {
        path: '/c/:slug',
        name: 'category-products',
        component: () => import('./views/ProductsView.vue'),
        meta: { label: 'Kategori', nav: true, navSection: 'categories' },
    },
    {
        path: '/products/:slug',
        name: 'product',
        component: () => import('./views/ProductDetailView.vue'),
        meta: { label: 'Detail Produk', nav: true, navSection: 'categories' },
    },
    {
        path: '/cart',
        name: 'cart',
        component: () => import('./views/CartView.vue'),
        meta: { label: 'Keranjang', nav: true, requiresAuth: true },
    },
    {
        path: '/orders',
        name: 'orders',
        component: () => import('./views/OrdersView.vue'),
        meta: { label: 'Transaksi', nav: true, requiresAuth: true },
    },
    {
        path: '/orders/:orderId',
        name: 'order-detail',
        component: () => import('./views/OrderDetailView.vue'),
        meta: { label: 'Detail Pesanan', requiresAuth: true, hideNavigation: true },
    },
    {
        path: '/checkout',
        name: 'checkout',
        component: () => import('./views/CheckoutView.vue'),
        // Tamu boleh checkout hanya lewat "Beli Sekarang" (?source=buy_now); keranjang tetap khusus member.
        meta: { label: 'Checkout', allowsGuest: true, hideNavigation: true },
    },
    {
        path: '/orders/:orderId/payment',
        name: 'payment',
        component: () => import('./views/PaymentView.vue'),
        meta: { label: 'Pembayaran', allowsGuest: true, hideNavigation: true },
    },
    {
        path: '/checkout/address/new',
        name: 'checkout-address-new',
        component: () => import('./views/AddressCreateView.vue'),
        meta: { label: 'Tambah Alamat', requiresAuth: true, hideNavigation: true },
    },
    {
        path: '/account',
        name: 'account',
        component: () => import('./views/AccountView.vue'),
        meta: { label: 'Profil', nav: true, requiresAuth: true },
    },
    {
        path: '/account/profile',
        name: 'account-profile',
        component: () => import('./views/AccountProfileView.vue'),
        meta: { label: 'Biodata', requiresAuth: true, navSection: 'account' },
    },
    {
        path: '/account/addresses',
        name: 'account-addresses',
        component: () => import('./views/AccountAddressesView.vue'),
        meta: { label: 'Alamat Tersimpan', requiresAuth: true, navSection: 'account' },
    },
    {
        path: '/account/password',
        name: 'account-password',
        component: () => import('./views/AccountPasswordView.vue'),
        meta: { label: 'Ubah Password', requiresAuth: true, navSection: 'account' },
    },
    {
        path: '/help/faq',
        name: 'help-faq',
        component: () => import('./views/FaqView.vue'),
        meta: { label: 'FAQ', navSection: 'account' },
    },
    {
        path: '/wishlist',
        name: 'wishlist',
        component: () => import('./views/WishlistView.vue'),
        meta: { label: 'Wishlist', nav: true, requiresAuth: true, navSection: 'account' },
    },
    {
        path: '/notifications',
        name: 'notifications',
        component: () => import('./views/NotificationsView.vue'),
        meta: { label: 'Notifikasi', requiresAuth: true, navSection: 'account' },
    },
    {
        path: '/auth/login',
        name: 'login',
        component: () => import('./views/LoginView.vue'),
        meta: { hideNavigation: true },
    },
    {
        path: '/auth/register',
        name: 'register',
        component: () => import('./views/RegisterView.vue'),
        meta: { hideNavigation: true },
    },
    {
        path: '/:pathMatch(.*)*',
        name: 'not-found',
        component: () => import('./views/FoundationView.vue'),
        props: { title: 'Halaman tidak ditemukan', message: 'Periksa kembali tautan yang Anda buka.' },
        meta: { hideNavigation: true },
    },
];

export const createMobileRouter = () => {
    const router = createRouter({
        history: createWebHistory('/app/'),
        routes,
        scrollBehavior(to, from, savedPosition) {
            if (!savedPosition) return { top: 0 };

            return new Promise((resolve) => {
                window.setTimeout(() => resolve(savedPosition), 300);
            });
        },
    });

    router.beforeEach(async (to) => {
        const session = useSessionStore();

        try {
            await session.bootstrap();
        } catch {
            return true;
        }

        const needsLogin = to.meta.requiresAuth || (to.name === 'checkout' && to.query.source !== 'buy_now');
        if (needsLogin && !session.user) {
            return {
                name: 'login',
                query: { return: to.fullPath },
            };
        }

        if (to.name === 'login' && session.user) {
            return { name: 'home' };
        }

        return true;
    });

    router.afterEach((to) => {
        document.title = to.meta.label
            ? `${to.meta.label} · Mobile`
            : 'Mobile Storefront';
    });

    // Setelah deploy, file chunk lama sudah dihapus. Jika halaman masih memakai build lama,
    // muat ulang ke URL tujuan agar mengambil build terbaru.
    router.onError((error, to) => {
        const message = String(error?.message || '');
        if (/dynamically imported module|Importing a module script failed|Failed to fetch|Loading chunk/i.test(message)) {
            window.location.assign(to?.fullPath ? `/app${to.fullPath === '/' ? '' : to.fullPath}` : window.location.href);
        }
    });

    return router;
};
