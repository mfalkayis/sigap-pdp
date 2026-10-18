<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    nextCode: {
        type: String,
        required: true,
    },
});

const nowFormatted = () => {
    const now = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
};

const form = useForm({
    title: '',
    discovered_at: nowFormatted(),
    affected_system: '',
    involves_personal_data: 'UNSURE',
    estimated_affected: null,
    description: '',
});

const submit = () => {
    form.post(route('incidents.store'));
};
</script>

<template>
    <AppLayout title="Report New Incident">
        <div class="form-container">
            <div class="card">
                <div class="card-header">
                    <h1 class="card-title">Report New Incident</h1>
                    <p class="card-desc">Log initial breach or security anomaly details to initiate assessment and compliance workflows</p>
                </div>

                <!-- Error Alert -->
                <div v-if="Object.keys(form.errors).length > 0" class="alert-error">
                    <div v-for="(error, key) in form.errors" :key="key">
                        &bull; {{ error }}
                    </div>
                </div>

                <form @submit.prevent="submit">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="code">Incident Code (Auto)</label>
                            <input
                                class="form-input readonly-input"
                                type="text"
                                id="code"
                                :value="nextCode"
                                readonly
                            />
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="discovered_at">Discovered Date & Time *</label>
                            <input
                                class="form-input"
                                type="datetime-local"
                                id="discovered_at"
                                v-model="form.discovered_at"
                                required
                            />
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="title">Incident Title *</label>
                        <input
                            class="form-input"
                            type="text"
                            id="title"
                            v-model="form.title"
                            placeholder="e.g., Unauthorized Access to Customer Production Database"
                            required
                        />
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="affected_system">Affected System / Application *</label>
                        <input
                            class="form-input"
                            type="text"
                            id="affected_system"
                            v-model="form.affected_system"
                            placeholder="e.g., MySQL Database Cluster / Auth API Gateway"
                            required
                        />
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="involves_personal_data">Personal Data Involvement *</label>
                            <select
                                class="form-select"
                                id="involves_personal_data"
                                v-model="form.involves_personal_data"
                                required
                            >
                                <option value="UNSURE">Unsure (Under Investigation)</option>
                                <option value="YES">Yes, Involves Personal Data</option>
                                <option value="NO">No (Standard Security Event)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="estimated_affected">Estimated Affected Individuals</label>
                            <input
                                class="form-input"
                                type="number"
                                id="estimated_affected"
                                v-model="form.estimated_affected"
                                placeholder="Leave blank if unknown"
                                min="0"
                            />
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="description">Incident Chronology & Initial Details *</label>
                        <textarea
                            class="form-textarea"
                            id="description"
                            v-model="form.description"
                            placeholder="Briefly describe how the breach or anomaly was first discovered..."
                            required
                        ></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-submit" :disabled="form.processing">
                            <span v-if="form.processing">Submitting...</span>
                            <span v-else>Submit Incident</span>
                        </button>
                        <Link :href="route('incidents.index')" class="btn-cancel">Cancel</Link>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.form-container {
    max-width: 760px;
    margin: 0 auto;
}
.card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 32px;
}
.card-header {
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 1px solid #F1F5F9;
}
.card-title {
    font-size: 18px;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.3px;
}
.card-desc {
    font-size: 13px;
    color: #64748B;
    margin-top: 4px;
}
.form-group {
    margin-bottom: 18px;
}
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.form-label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 6px;
}
.form-input, .form-select, .form-textarea {
    width: 100%;
    padding: 9px 12px;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    font-size: 13px;
    color: #0F172A;
    outline: none;
    transition: border-color 0.15s ease;
    box-sizing: border-box;
}
.form-input:focus, .form-select:focus, .form-textarea:focus {
    border-color: #0F172A;
}
.readonly-input {
    background: #F8FAFC;
    color: #64748B;
    font-weight: 600;
    font-family: ui-monospace, SFMono-Regular, monospace;
}
.form-textarea {
    resize: vertical;
    min-height: 100px;
}
.alert-error {
    background: #FEF2F2;
    border: 1px solid #FEE2E2;
    color: #DC2626;
    padding: 10px 14px;
    border-radius: 6px;
    font-size: 13px;
    margin-bottom: 20px;
    line-height: 1.5;
}
.form-actions {
    margin-top: 24px;
    padding-top: 16px;
    border-top: 1px solid #F1F5F9;
    display: flex;
    align-items: center;
}
.btn-submit {
    background: #0F172A;
    color: #FFFFFF;
    border: none;
    padding: 9px 18px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease;
}
.btn-submit:hover:not(:disabled) {
    background: #1E293B;
}
.btn-submit:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}
.btn-cancel {
    background: transparent;
    color: #475569;
    text-decoration: none;
    padding: 9px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 500;
    margin-left: 8px;
    border: 1px solid #CBD5E1;
    transition: all 0.15s ease;
}
.btn-cancel:hover {
    background: #F8FAFC;
    color: #0F172A;
}
</style>
