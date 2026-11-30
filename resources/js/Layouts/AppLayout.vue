<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

defineProps({
    title: {
        type: String,
        default: '',
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const flash = computed(() => page.props.flash || {});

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
                    <div class="brand-logo-mark">SP</div>
                    <div>
                        <div class="brand-title">SiGAP-PDP</div>
                        <div class="brand-desc">Personal Data Breach Notification System</div>
                    </div>
                </Link>

                <nav class="nav-links" v-if="user">
                    <Link :href="route('incidents.index')" class="nav-item">
                        Incidents
                    </Link>
                    <Link v-if="user.is_dpo" :href="route('users.index')" class="nav-item">
                        Users
                    </Link>
                </nav>
            </div>

            <div class="user-nav" v-if="user">
                <span class="user-name">{{ user.name }}</span>
                <span :class="['role-badge', roleBadgeClass]">{{ user.role_label || user.role }}</span>
                <button type="button" @click="logout" class="btn-logout">
                    Sign Out
                </button>
            </div>
        </header>

        <!-- Flash Notifications -->
        <div class="flash-container" v-if="flash.success || flash.error">
            <div v-if="flash.success" class="alert-flash alert-success">
                <span>&check;</span>
                <div>{{ flash.success }}</div>
            </div>
            <div v-if="flash.error" class="alert-flash alert-danger">
                <span>&excl;</span>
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
