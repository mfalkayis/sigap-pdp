<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register.post'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Create DPO Account" />

    <div class="auth-wrapper">
        <div class="auth-stack">
            <Link :href="route('home')" class="back-home">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12" />
                    <polyline points="12 19 5 12 12 5" />
                </svg>
                <span>Back to overview</span>
            </Link>

            <div class="auth-card">
                <div class="brand-header">
                    <div class="brand-logo-mark">SP</div>
                    <h1 class="brand-title">Create DPO Account</h1>
                    <p class="brand-subtitle">Register with your official email to receive deadline alerts</p>
                </div>

                <div v-if="Object.keys(form.errors).length > 0" class="alert-error">
                    <div v-for="(error, key) in form.errors" :key="key">
                        &bull; {{ error }}
                    </div>
                </div>

                <form @submit.prevent="submit">
                    <div class="form-group">
                        <label class="form-label" for="name">Full Name</label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            class="form-input"
                            required
                            autofocus
                            placeholder="e.g. Muhammad Farel Alkayis"
                        />
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="email">Work Email Address</label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            class="form-input"
                            required
                            autocomplete="username"
                            placeholder="name@company.com"
                        />
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">Password (min. 8 characters)</label>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            class="form-input"
                            required
                            minlength="8"
                            autocomplete="new-password"
                        />
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password_confirmation">Confirm Password</label>
                        <input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            class="form-input"
                            required
                            minlength="8"
                            autocomplete="new-password"
                        />
                    </div>

                    <button type="submit" class="btn-submit" :disabled="form.processing">
                        <span v-if="form.processing">Creating account...</span>
                        <span v-else>Create Account</span>
                    </button>
                </form>

                <div class="auth-footer">
                    Already have an account?
                    <Link :href="route('login')" class="auth-link">Sign in</Link>
                </div>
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
    background-color: var(--sigap-surface-subtle);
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
    color: var(--sigap-ink-muted);
    text-decoration: none;
    margin-bottom: 14px;
}
.back-home:hover {
    color: var(--sigap-ink);
}
.auth-card {
    background: var(--sigap-surface);
    border: 1px solid var(--sigap-hairline);
    border-radius: 12px;
    padding: 36px 32px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}
.brand-header {
    text-align: center;
    margin-bottom: 24px;
}
.brand-logo-mark {
    width: 40px;
    height: 40px;
    background: var(--sigap-ink);
    color: var(--sigap-surface);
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
    color: var(--sigap-ink);
    margin: 0;
}
.brand-subtitle {
    font-size: 12.5px;
    color: var(--sigap-ink-muted);
    margin: 6px 0 0 0;
}
.form-group {
    margin-bottom: 16px;
}
.form-label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: var(--sigap-ink-body);
    margin-bottom: 6px;
}
.form-input {
    width: 100%;
    box-sizing: border-box;
    padding: 10px 14px;
    background: var(--sigap-surface);
    border: 1px solid var(--sigap-hairline-strong);
    border-radius: 6px;
    color: var(--sigap-ink);
    font-size: 13.5px;
}
.form-input:focus {
    outline: 2px solid var(--sigap-blue);
    outline-offset: 1px;
}
.btn-submit {
    width: 100%;
    padding: 10px;
    background: var(--sigap-ink);
    border: none;
    border-radius: 6px;
    color: var(--sigap-surface);
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    margin-top: 4px;
}
.btn-submit:hover:not(:disabled) {
    background: var(--sigap-blue);
}
.alert-error {
    background: var(--sigap-crimson-wash);
    border: 1px solid #FECACA;
    color: var(--sigap-crimson);
    padding: 10px 14px;
    border-radius: 6px;
    font-size: 12px;
    margin-bottom: 16px;
}
.auth-footer {
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid var(--sigap-surface-tint);
    text-align: center;
    font-size: 13px;
    color: var(--sigap-ink-muted);
}
.auth-link {
    color: var(--sigap-blue);
    font-weight: 700;
    text-decoration: none;
    margin-left: 4px;
}
.auth-link:hover {
    text-decoration: underline;
}
</style>
