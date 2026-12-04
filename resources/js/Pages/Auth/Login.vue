<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    googleEnabled: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const form = useForm({
    email: 'dpo@sigap.test',
    password: 'password123',
});

const submit = () => {
    form.post(route('login.post'), {
        onFinish: () => form.reset('password'),
    });
};

const fillAccount = (email) => {
    form.email = email;
    form.password = 'password123';
};
</script>

<template>
    <Head title="Sign In" />

    <div class="login-wrapper">
        <div class="login-stack">
            <Link :href="route('home')" class="back-home">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12" />
                    <polyline points="12 19 5 12 12 5" />
                </svg>
                <span>Back to overview</span>
            </Link>

        <div class="login-card">
            <div class="brand-header">
                <div class="brand-logo-mark">SP</div>
                <h1 class="brand-title">SiGAP-PDP</h1>
                <p class="brand-subtitle">Personal Data Breach Notification & Compliance Platform</p>
            </div>

            <!-- Flash & Error Alerts -->
            <div v-if="flashSuccess" class="alert-success">
                {{ flashSuccess }}
            </div>
            <div v-if="flashError" class="alert-error">
                {{ flashError }}
            </div>
            <div v-if="Object.keys(form.errors).length > 0" class="alert-error">
                <div v-for="(error, key) in form.errors" :key="key">
                    &bull; {{ error }}
                </div>
            </div>

            <a :href="route('auth.google.redirect', { intent: 'login' })" class="btn-google">
                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.745 12.27c0-.79-.07-1.54-.19-2.27h-11.3v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                    <path fill="#34A853" d="M12.255 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96h-3.98v3.09C3.515 21.3 7.615 24 12.255 24z"/>
                    <path fill="#FBBC05" d="M5.525 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62h-3.98a11.86 11.86 0 000 10.76l3.98-3.09z"/>
                    <path fill="#EA4335" d="M12.255 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C18.205 1.19 15.495 0 12.255 0c-4.64 0-8.74 2.7-10.71 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                </svg>
                <span>Sign in with Google</span>
            </a>

            <div class="auth-divider"><span>or sign in with email</span></div>

            <form @submit.prevent="submit">
                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        class="form-input"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="name@company.com"
                    />
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        class="form-input"
                        required
                        autocomplete="current-password"
                    />
                </div>

                <button type="submit" class="btn-submit" :disabled="form.processing">
                    <span v-if="form.processing">Signing in...</span>
                    <span v-else>Sign In</span>
                </button>
            </form>

            <div class="register-prompt">
                New organization?
                <Link :href="route('register')" class="register-link">Create a DPO account</Link>
            </div>

            <div class="quick-accounts">
                <div class="quick-title">Quick Demo Login (RBAC)</div>
                <div class="role-chips">
                    <button type="button" class="chip" @click="fillAccount('dpo@sigap.test')">
                        DPO
                    </button>
                    <button type="button" class="chip" @click="fillAccount('itstaff@sigap.test')">
                        IT Staff
                    </button>
                    <button type="button" class="chip" @click="fillAccount('management@sigap.test')">
                        Management
                    </button>
                </div>
            </div>
        </div>
        </div>
    </div>
</template>

<style scoped>
.login-wrapper {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #F8FAFC;
    padding: 24px;
}
.login-stack {
    width: 100%;
    max-width: 420px;
}
.back-home {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    text-decoration: none;
    margin-bottom: 14px;
}
.back-home:hover {
    color: #0F172A;
}
.login-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 36px 32px;
    width: 100%;
    max-width: 420px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
}
.brand-header {
    text-align: center;
    margin-bottom: 28px;
}
.brand-logo-mark {
    width: 40px;
    height: 40px;
    background: #0F172A;
    color: #FFFFFF;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    font-weight: 800;
    margin-bottom: 12px;
}
.brand-title {
    font-size: 20px;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.4px;
}
.brand-subtitle {
    font-size: 12px;
    color: #64748B;
    margin-top: 4px;
    line-height: 1.4;
}
.form-group {
    margin-bottom: 18px;
}
.form-label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 6px;
}
.form-input {
    width: 100%;
    padding: 10px 14px;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    color: #0F172A;
    font-size: 13px;
    outline: none;
    transition: border-color 0.15s ease;
}
.form-input:focus {
    border-color: #0F172A;
}
.btn-submit {
    width: 100%;
    padding: 10px;
    background: #0F172A;
    border: none;
    border-radius: 6px;
    color: #FFFFFF;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease;
    margin-top: 6px;
}
.btn-submit:hover:not(:disabled) {
    background: #1E293B;
}
.btn-submit:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}
.btn-google {
    width: 100%;
    box-sizing: border-box;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 10px 14px;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    color: #0F172A;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.15s ease, border-color 0.15s ease;
}
.btn-google:hover {
    background: #F8FAFC;
    border-color: #94A3B8;
}
.auth-divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 18px 0;
    font-size: 11.5px;
    color: #94A3B8;
}
.auth-divider::before,
.auth-divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: #E2E8F0;
}
.alert-success {
    background: #ECFDF5;
    border: 1px solid #A7F3D0;
    color: #059669;
    padding: 10px 14px;
    border-radius: 6px;
    font-size: 12px;
    margin-bottom: 18px;
    line-height: 1.5;
}
.alert-error {
    background: #FEF2F2;
    border: 1px solid #FEE2E2;
    color: #DC2626;
    padding: 10px 14px;
    border-radius: 6px;
    font-size: 12px;
    margin-bottom: 18px;
    line-height: 1.5;
}
.quick-accounts {
    margin-top: 18px;
    padding-top: 18px;
    border-top: 1px solid #F1F5F9;
}
.register-prompt {
    margin-top: 16px;
    text-align: center;
    font-size: 12.5px;
    color: #64748B;
}
.register-link {
    color: #2563EB;
    font-weight: 700;
    text-decoration: none;
    margin-left: 4px;
}
.register-link:hover {
    text-decoration: underline;
}
.quick-title {
    font-size: 11px;
    font-weight: 600;
    color: #64748B;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-bottom: 10px;
    text-align: center;
}
.role-chips {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
}
.chip {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    color: #475569;
    padding: 7px 4px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    text-align: center;
    cursor: pointer;
    transition: all 0.15s ease;
}
.chip:hover {
    background: #F1F5F9;
    color: #0F172A;
    border-color: #CBD5E1;
}
</style>
