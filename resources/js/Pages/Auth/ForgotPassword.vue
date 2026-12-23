<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import BrandLogo from '@/Components/Common/BrandLogo.vue';

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head title="Forgot Password" />

    <div class="auth-wrapper">
        <div class="auth-stack">
            <Link :href="route('login')" class="back-home">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12" />
                    <polyline points="12 19 5 12 12 5" />
                </svg>
                <span>Back to Sign In</span>
            </Link>

            <div class="auth-card">
                <div class="brand-header">
                    <div class="brand-logo-wrap"><BrandLogo :size="44" /></div>
                    <h1 class="brand-title">Reset Password</h1>
                    <p class="brand-subtitle">Enter your registered email address and we will send you a password reset link.</p>
                </div>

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

                <form @submit.prevent="submit">
                    <div class="form-group">
                        <label class="form-label" for="email">Work Email Address</label>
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

                    <button type="submit" class="btn-submit" :disabled="form.processing">
                        <span v-if="form.processing">Sending reset link...</span>
                        <span v-else>Send Password Reset Link</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>

<style scoped>
.auth-wrapper {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #F8FAFC;
    padding: 24px;
}
.auth-stack {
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
.auth-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 36px 32px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
}
.brand-header {
    text-align: center;
    margin-bottom: 24px;
}
.brand-logo-wrap {
    display: flex;
    justify-content: center;
    margin-bottom: 12px;
}
.brand-title {
    font-size: 20px;
    font-weight: 700;
    color: #0F172A;
    margin: 0 0 6px;
}
.brand-subtitle {
    font-size: 13.5px;
    color: #64748B;
    margin: 0;
    line-height: 1.5;
}
.alert-success {
    background: #ECFDF5;
    border: 1px solid #A7F3D0;
    color: #065F46;
    border-radius: 8px;
    padding: 10px 12px;
    font-size: 13px;
    margin-bottom: 16px;
}
.alert-error {
    background: #FEF2F2;
    border: 1px solid #FECACA;
    color: #991B1B;
    border-radius: 8px;
    padding: 10px 12px;
    font-size: 13px;
    margin-bottom: 16px;
}
.form-group {
    margin-bottom: 16px;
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
    padding: 10px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    font-size: 14px;
    color: #0F172A;
    box-sizing: border-box;
}
.form-input:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}
.btn-submit {
    width: 100%;
    padding: 11px 16px;
    background: #0F172A;
    color: #FFFFFF;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}
.btn-submit:hover:not(:disabled) {
    background: #1E293B;
}
.btn-submit:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
</style>
