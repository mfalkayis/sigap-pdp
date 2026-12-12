<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import BrandLogo from '@/Components/Common/BrandLogo.vue';

defineProps({
    title: {
        type: String,
        default: '',
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const flash = computed(() => page.props.flash || {});
const notifications = computed(() => page.props.notifications || { unread_count: 0, items: [] });
const subscription = computed(() => page.props.subscription);

const showNotifDropdown = ref(false);

const openNotification = (notif) => {
    showNotifDropdown.value = false;
    router.post(route('notifications.read', notif.id));
};

const markAllNotificationsRead = () => {
    router.post(route('notifications.read-all'), {}, { preserveScroll: true });
};

const logout = () => {
    router.post(route('logout'));
};

const roleBadgeClass = computed(() => {
    switch (user.value?.role) {
        case 'DPO':
            return 'badge-dpo';
        case 'IT_STAFF':
            return 'badge-it';
        case 'MANAGEMENT':
            return 'badge-mgmt';
        default:
            return '';
    }
});
</script>

<template>
    <Head :title="title ? `${title} - SiGAP-PDP` : 'SiGAP-PDP'" />

    <div class="app-layout">
        <!-- Top Navbar -->
        <header class="navbar">
            <div class="nav-brand">
                <Link :href="route('incidents.index')" class="brand-link">
                    <BrandLogo :size="36" />
                    <div>
                        <div class="brand-title">SiGAP-PDP</div>
                        <div class="brand-desc">Personal Data Breach Notification System</div>
                    </div>
                </Link>

                <nav class="nav-links" v-if="user">
                    <Link :href="route('incidents.index')" prefetch class="nav-item">
                        Incidents
                    </Link>
                    <Link v-if="user.is_dpo" :href="route('users.index')" prefetch class="nav-item">
                        Users
                    </Link>
                    <Link v-if="user.is_dpo" :href="route('audit-logs.index')" prefetch class="nav-item">
                        Audit Logs
                    </Link>
                    <Link v-if="user.is_dpo" :href="route('billing.index')" prefetch class="nav-item">
                        Billing
                    </Link>
                    <Link :href="route('faq.index')" prefetch class="nav-item">
                        FAQ
                    </Link>
                </nav>
            </div>

            <div class="user-nav" v-if="user">
                <!-- Lonceng Notifikasi In-App -->
                <div class="notif-wrapper">
                    <button
                        type="button"
                        class="btn-notif"
                        @click="showNotifDropdown = !showNotifDropdown"
                        title="Regulatory & Subscription Alerts"
                        aria-label="Regulatory and Subscription Alerts"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                            <path d="M13.73 21a2 2 0 0 1-3.46 0" />
                        </svg>
                        <span v-if="notifications.unread_count > 0" class="notif-badge">
                            {{ notifications.unread_count }}
                        </span>
                    </button>

                    <div v-if="showNotifDropdown" class="notif-dropdown">
                        <div class="notif-header">
                            <span>Alerts &amp; Deadlines</span>
                            <button
                                v-if="notifications.unread_count > 0"
                                type="button"
                                class="btn-mark-all"
                                @click="markAllNotificationsRead"
                            >
                                Mark all read
                            </button>
                        </div>

                        <div v-if="!notifications.items || notifications.items.length === 0" class="notif-empty">
                            No regulatory or subscription alerts.
                        </div>

                        <div v-else class="notif-list">
                            <button
                                v-for="item in notifications.items"
                                :key="item.id"
                                type="button"
                                :class="['notif-item', { unread: !item.read_at }]"
                                @click="openNotification(item)"
                            >
                                <div class="notif-title">
                                    <span v-if="item.incident_code" class="notif-code">{{ item.incident_code }}</span>
                                    {{ item.label }}
                                </div>
                                <div v-if="item.incident_title" class="notif-sub">{{ item.incident_title }}</div>
                            </button>
                        </div>
                    </div>
                </div>

                <span class="user-name">{{ user.name }}</span>
                <button type="button" @click="logout" class="btn-logout">
                    Sign Out
                </button>
                <Link
                    v-if="subscription && user.is_dpo"
                    :href="route('billing.index')"
                    :class="['plan-nav-pill', subscription.is_premium ? 'pill-nav-premium' : 'pill-nav-free']"
                    title="Manage subscription plan"
                >
                    {{ subscription.is_premium ? 'Premium' : 'Free' }}
                </Link>
                <span
                    v-else-if="subscription"
                    :class="['plan-nav-pill', subscription.is_premium ? 'pill-nav-premium' : 'pill-nav-free']"
                >
                    {{ subscription.is_premium ? 'Premium' : 'Free' }}
                </span>
            </div>
        </header>

        <!-- Flash Notifications -->
        <div class="flash-container" v-if="flash.success || flash.error">
            <div v-if="flash.success" class="alert-flash alert-success">
                <div>{{ flash.success }}</div>
            </div>
            <div v-if="flash.error" class="alert-flash alert-danger">
                <div>{{ flash.error }}</div>
            </div>
        </div>

        <!-- Main Content Body -->
        <main class="main-container">
            <slot />
        </main>
    </div>
</template>

<style scoped>
.app-layout {
    min-height: 100vh;
    background-color: #F8FAFC;
    color: #0F172A;
}
.navbar {
    background: #FFFFFF;
    border-bottom: 1px solid #E2E8F0;
    padding: 14px 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 50;
}
.nav-brand {
    display: flex;
    align-items: center;
    gap: 28px;
}
.nav-links {
    display: flex;
    align-items: center;
    gap: 8px;
    border-left: 1px solid #E2E8F0;
    padding-left: 20px;
}
.nav-item {
    text-decoration: none;
    color: #475569;
    font-size: 13px;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 6px;
    transition: all 0.15s ease;
}
.nav-item:hover {
    background: #F1F5F9;
    color: #0F172A;
}
.brand-link {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: inherit;
}
.brand-logo-mark {
    width: 32px;
    height: 32px;
    background: #0F172A;
    color: #FFFFFF;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 800;
    letter-spacing: -0.5px;
}
.brand-title {
    font-size: 16px;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.3px;
}
.brand-desc {
    font-size: 11px;
    color: #64748B;
    font-weight: 500;
}
.user-nav {
    display: flex;
    align-items: center;
    gap: 14px;
}
.plan-nav-pill {
    font-size: 11px;
    font-weight: 800;
    padding: 3px 8px;
    border-radius: 4px;
}
.pill-nav-free {
    background: #F1F5F9;
    color: #475569;
}
.pill-nav-premium {
    background: #EFF6FF;
    color: #2563EB;
}
.notif-wrapper {
    position: relative;
}
.btn-notif {
    position: relative;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 5px 10px;
    font-size: 14px;
    cursor: pointer;
}
.notif-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #DC2626;
    color: #FFFFFF;
    font-size: 10px;
    font-weight: 800;
    padding: 1px 5px;
    border-radius: 999px;
}
.notif-dropdown {
    position: absolute;
    right: 0;
    top: calc(100% + 8px);
    width: 340px;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.14);
    z-index: 80;
    overflow: hidden;
}
.notif-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    background: #F8FAFC;
    border-bottom: 1px solid #E2E8F0;
    font-size: 12px;
    font-weight: 700;
    color: #0F172A;
}
.btn-mark-all {
    background: transparent;
    border: none;
    color: #2563EB;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}
.notif-empty {
    padding: 20px 14px;
    font-size: 12px;
    color: #94A3B8;
    text-align: center;
}
.notif-list {
    display: flex;
    flex-direction: column;
    max-height: 300px;
    overflow-y: auto;
}
.notif-item {
    text-align: left;
    background: #FFFFFF;
    border: none;
    border-bottom: 1px solid #F1F5F9;
    padding: 10px 14px;
    cursor: pointer;
}
.notif-item.unread {
    background: #EFF6FF;
}
.notif-item:hover {
    background: #F8FAFC;
}
.notif-title {
    font-size: 12px;
    font-weight: 700;
    color: #0F172A;
}
.notif-code {
    font-family: ui-monospace, SFMono-Regular, monospace;
    color: #2563EB;
    margin-right: 4px;
}
.notif-sub {
    font-size: 11px;
    color: #64748B;
    margin-top: 2px;
}
.user-name {
    font-size: 13px;
    font-weight: 600;
    color: #334155;
}
.role-badge {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.3px;
    text-transform: uppercase;
}
.badge-dpo {
    background: #F8FAFC;
    color: #4338CA;
    border: 1px solid #E0E7FF;
}
.badge-it {
    background: #F8FAFC;
    color: #0369A1;
    border: 1px solid #E0F2FE;
}
.badge-mgmt {
    background: #F8FAFC;
    color: #047857;
    border: 1px solid #D1FAE5;
}
.btn-logout {
    background: transparent;
    border: 1px solid #CBD5E1;
    color: #475569;
    padding: 5px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}
.btn-logout:hover {
    background: #FEE2E2;
    color: #DC2626;
    border-color: #FECACA;
}
.flash-container {
    max-width: 1200px;
    margin: 16px auto 0 auto;
    padding: 0 24px;
}
.alert-flash {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 12px;
}
.alert-success {
    background: #F0FDF4;
    border: 1px solid #DCFCE7;
    color: #166534;
}
.alert-danger {
    background: #FEF2F2;
    border: 1px solid #FEE2E2;
    color: #DC2626;
}
.main-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 32px 24px 64px 24px;
}
</style>
