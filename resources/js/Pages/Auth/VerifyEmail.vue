<script setup>
import { computed } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import BrandLogo from '@/Components/Common/BrandLogo.vue';

defineProps({
    email: {
        type: String,
        required: true,
    },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const codeForm = useForm({
    code: '',
});

const resendForm = useForm({});

const submitCode = () => {
    codeForm.post(route('verification.verify.code'));
};

const resend = () => {
    resendForm.post(route('verification.resend'), {
        preserveScroll: true,
    });
};

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <Head title="Verify Email Address" />

    <div class="verify-wrapper">
        <div class="verify-card">
            <div class="brand-header">
                <div class="brand-logo-wrap"><BrandLogo :size="44" /></div>
                <h1 class="brand-title">Verify Your Email</h1>
                <p class="brand-subtitle">
                    We sent a 6-digit verification code and direct verification link to
                    <strong>{{ email }}</strong>.
                </p>
            </div>

            <div v-if="flashSuccess" class="alert-success">
                {{ flashSuccess }}
            </div>

            <div v-if="flashError" class="alert-error">
                {{ flashError }}
            </div>

            <div v-if="codeForm.errors.code" class="alert-error">
                {{ codeForm.errors.code }}
            </div>

            <form @submit.prevent="submitCode">
                <div class="form-group">
                    <label class="form-label" for="code">6-Digit Verification Code</label>
                    <input
                        id="code"
                        v-model="codeForm.code"
                        type="text"
                        inputmode="numeric"
                        maxlength="6"
                        class="code-input"
                        placeholder="000000"
                        required
                        autofocus
                    />
                </div>

                <button type="submit" class="btn-submit" :disabled="codeForm.processing">
                    {{ codeForm.processing ? 'Verifying...' : 'Verify Email' }}
                </button>
            </form>

            <div class="verify-actions">
                <button
                    type="button"
                    class="btn-link"
                    :disabled="resendForm.processing"
                    @click="resend"
                >
                    {{ resendForm.processing ? 'Sending...' : 'Resend code & link' }}
                </button>
                <button type="button" class="btn-link muted" @click="logout">
                    Sign out
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.verify-wrapper {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: var(--sigap-surface-subtle);
    padding: 24px;
}
.verify-card {
    background: var(--sigap-surface);
    border: 1px solid var(--sigap-hairline);
    border-radius: 12px;
    padding: 36px 32px;
    width: 100%;
    max-width: 420px;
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
    font-size: 13px;
    color: var(--sigap-ink-muted);
    margin: 8px 0 0 0;
    line-height: 1.5;
}
.form-group {
    margin-bottom: 16px;
}
.form-label {
    display: block;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--sigap-ink-body);
    margin-bottom: 6px;
}
.code-input {
    width: 100%;
    box-sizing: border-box;
    padding: 12px 14px;
    text-align: center;
    font-family: var(--sigap-font-mono);
    font-size: 24px;
    font-weight: 800;
    letter-spacing: 8px;
    border: 1px solid var(--sigap-hairline-strong);
    border-radius: 6px;
    color: var(--sigap-ink);
    background: var(--sigap-surface);
}
.code-input:focus {
    outline: 2px solid var(--sigap-blue);
    outline-offset: 1px;
}
.btn-submit {
    width: 100%;
    padding: 11px;
    background: var(--sigap-ink);
    border: none;
    border-radius: 6px;
    color: var(--sigap-surface);
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
}
.btn-submit:hover:not(:disabled) {
    background: var(--sigap-blue);
}
.alert-success {
    background: var(--sigap-emerald-wash);
    border: 1px solid #A7F3D0;
    color: var(--sigap-emerald);
    padding: 10px 14px;
    border-radius: 6px;
    font-size: 12.5px;
    margin-bottom: 16px;
    line-height: 1.45;
}
.alert-error {
    background: var(--sigap-crimson-wash);
    border: 1px solid #FECACA;
    color: var(--sigap-crimson);
    padding: 10px 14px;
    border-radius: 6px;
    font-size: 12.5px;
    margin-bottom: 16px;
    line-height: 1.45;
}
.verify-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid var(--sigap-surface-tint);
}
.btn-link {
    background: transparent;
    border: none;
    color: var(--sigap-blue);
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    padding: 0;
}
.btn-link:hover {
    text-decoration: underline;
}
.btn-link.muted {
    color: var(--sigap-ink-muted);
    font-weight: 600;
}
</style>
