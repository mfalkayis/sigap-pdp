<script setup>
import { onMounted, onUnmounted } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: 'Confirm Action',
    },
    message: {
        type: String,
        default: 'Are you sure you want to proceed?',
    },
    confirmLabel: {
        type: String,
        default: 'Confirm',
    },
    cancelLabel: {
        type: String,
        default: 'Cancel',
    },
    variant: {
        type: String,
        default: 'primary', // 'primary' | 'danger'
    },
});

const emit = defineEmits(['confirm', 'cancel']);

const handleKeydown = (e) => {
    if (e.key === 'Escape' && props.show) {
        emit('cancel');
    }
};

onMounted(() => window.addEventListener('keydown', handleKeydown));
onUnmounted(() => window.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="confirm-backdrop"
            role="dialog"
            aria-modal="true"
            :aria-label="title"
            @click.self="emit('cancel')"
        >
            <div class="confirm-dialog">
                <h3 class="confirm-title">{{ title }}</h3>
                <p class="confirm-message">{{ message }}</p>

                <div class="confirm-actions">
                    <button type="button" class="btn-modal-cancel" @click="emit('cancel')">
                        {{ cancelLabel }}
                    </button>
                    <button
                        type="button"
                        :class="['btn-modal-confirm', variant === 'danger' ? 'is-danger' : 'is-primary']"
                        @click="emit('confirm')"
                    >
                        {{ confirmLabel }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.confirm-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.48);
    backdrop-filter: blur(2px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 200;
    padding: 16px;
}

.confirm-dialog {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    padding: 24px;
    width: 100%;
    max-width: 420px;
    box-shadow: 0 20px 40px -10px rgba(15, 23, 42, 0.22);
    animation: modal-in 0.14s ease-out;
}

@keyframes modal-in {
    from {
        opacity: 0;
        transform: translateY(6px) scale(0.98);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.confirm-title {
    margin: 0 0 8px 0;
    font-size: 16px;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.01em;
}

.confirm-message {
    margin: 0 0 22px 0;
    font-size: 13.5px;
    line-height: 1.55;
    color: #475569;
}

.confirm-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.btn-modal-cancel {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    color: #334155;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease;
}

.btn-modal-cancel:hover {
    background: #F8FAFC;
    color: #0F172A;
}

.btn-modal-confirm {
    border: none;
    color: #FFFFFF;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s ease;
}

.btn-modal-confirm.is-primary {
    background: #0F172A;
}

.btn-modal-confirm.is-primary:hover {
    background: #1E293B;
}

.btn-modal-confirm.is-danger {
    background: #DC2626;
}

.btn-modal-confirm.is-danger:hover {
    background: #B91C1C;
}
</style>
