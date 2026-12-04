<script setup>
import { ref, computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    incident: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isDpo = computed(() => Boolean(user.value?.is_dpo));
const isReadOnly = computed(() =>
    ['COMPLETED', 'NOT_NOTIFIABLE'].includes(props.incident.status)
);
const canEdit = computed(() =>
    !isReadOnly.value && Boolean(user.value?.is_dpo || user.value?.is_it_staff)
);

const isEditing = ref(false);

const editForm = useForm({
    affected_system: props.incident.affected_system || '',
    estimated_affected: props.incident.estimated_affected ?? '',
    involves_personal_data: props.incident.involves_personal_data || 'UNSURE',
    description: props.incident.description || '',
});

const openEdit = () => {
    editForm.affected_system = props.incident.affected_system || '';
    editForm.estimated_affected = props.incident.estimated_affected ?? '';
    editForm.involves_personal_data = props.incident.involves_personal_data || 'UNSURE';
    editForm.description = props.incident.description || '';
    editForm.clearErrors();
    isEditing.value = true;
};

const submitEdit = () => {
    editForm.put(route('incidents.update', props.incident.id), {
        preserveScroll: true,
        onSuccess: () => {
            isEditing.value = false;
        },
    });
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', {
        month: 'short',
        day: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    });
};

const formatNumber = (num) => {
    if (num === null || num === undefined) return '0';
    return Number(num).toLocaleString('en-US');
};
</script>

<template>
    <div class="panel-card">
        <div class="panel-header">
            <h2 class="panel-title">Incident Specifications</h2>
            <button
                v-if="canEdit && !isEditing"
                type="button"
                class="btn-edit-spec"
                @click="openEdit"
            >
                Edit
            </button>
        </div>

        <div class="panel-body">
            <!-- Edit Form (UC-17) -->
            <form v-if="isEditing" class="edit-form" @submit.prevent="submitEdit">
                <div class="edit-grid">
                    <div class="field-box">
                        <label class="meta-label">Affected System</label>
                        <input v-model="editForm.affected_system" type="text" required />
                        <div v-if="editForm.errors.affected_system" class="err-msg">{{ editForm.errors.affected_system }}</div>
                    </div>

                    <div class="field-box">
                        <label class="meta-label">Estimated Affected Individuals</label>
                        <input v-model="editForm.estimated_affected" type="number" min="0" step="1" placeholder="e.g. 500" />
                        <div v-if="editForm.errors.estimated_affected" class="err-msg">{{ editForm.errors.estimated_affected }}</div>
                    </div>

                    <div v-if="isDpo" class="field-box">
                        <label class="meta-label">Personal Data Involvement (DPO)</label>
                        <select v-model="editForm.involves_personal_data">
                            <option value="YES">Yes — Confirmed PII</option>
                            <option value="UNSURE">Unsure — Under Investigation</option>
                            <option value="NO">No Personal Data</option>
                        </select>
                    </div>
                </div>

                <div class="field-box">
                    <label class="meta-label">Incident Description</label>
                    <textarea v-model="editForm.description" rows="4" required></textarea>
                    <div v-if="editForm.errors.description" class="err-msg">{{ editForm.errors.description }}</div>
                </div>

                <div class="edit-actions">
                    <button type="button" class="btn-cancel" @click="isEditing = false">Cancel</button>
                    <button type="submit" class="btn-save" :disabled="editForm.processing">Save Changes</button>
                </div>
            </form>

            <!-- Read Mode -->
            <template v-else>
                <div class="meta-grid">
                    <div class="meta-item">
                        <span class="meta-label">Personal Data Involvement</span>
                        <span class="meta-value">
                            <span v-if="incident.involves_personal_data === 'YES'" class="status-wrapper status-notifiable" style="font-size: 11px; padding: 2px 8px;">
                                <span class="dot dot-red"></span> Confirmed PII Breach
                            </span>
                            <span v-else-if="incident.involves_personal_data === 'NO'" class="status-wrapper status-completed" style="font-size: 11px; padding: 2px 8px;">
                                <span class="dot dot-green"></span> No Personal Data
                            </span>
                            <span v-else class="status-wrapper status-under_assessment" style="font-size: 11px; padding: 2px 8px;">
                                <span class="dot dot-blue"></span> Under Investigation
                            </span>
                        </span>
                    </div>

                    <div class="meta-item">
                        <span class="meta-label">Affected Individuals</span>
                        <span class="meta-value">
                            {{ formatNumber(incident.confirmed_affected ?? incident.estimated_affected ?? 0) }} individuals
                        </span>
                    </div>

                    <div class="meta-item">
                        <span class="meta-label">Reported At</span>
                        <span class="meta-value">{{ formatDate(incident.created_at) }}</span>
                    </div>

                    <div class="meta-item">
                        <span class="meta-label">Assessed By</span>
                        <span class="meta-value">{{ incident.confirmer?.name || 'Pending Review' }}</span>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="meta-label" style="margin-bottom: 6px; display: block;">Description</label>
                    <div class="desc-box">{{ incident.description }}</div>
                </div>
            </template>
        </div>
    </div>
</template>

<style scoped>
.panel-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    margin-bottom: 24px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    overflow: hidden;
}
.panel-header {
    padding: 16px 20px;
    border-bottom: 1px solid #E2E8F0;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.panel-title {
    font-size: 14px;
    font-weight: 700;
    color: #0F172A;
    margin: 0;
}
.btn-edit-spec {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    color: #334155;
    padding: 4px 10px;
    border-radius: 5px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}
.btn-edit-spec:hover {
    background: #F8FAFC;
}
.panel-body {
    padding: 20px;
}
.meta-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
    margin-bottom: 16px;
}
.meta-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.meta-label {
    font-size: 11px;
    font-weight: 600;
    color: #64748B;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}
.meta-value {
    font-size: 13px;
    font-weight: 600;
    color: #0F172A;
}
.desc-box {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    padding: 12px 14px;
    font-size: 13px;
    color: #334155;
    line-height: 1.6;
    white-space: pre-wrap;
}
.edit-form {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.edit-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}
.field-box {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.field-box input,
.field-box select,
.field-box textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 8px 10px;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    font-size: 13px;
    color: #0F172A;
}
.err-msg {
    color: #DC2626;
    font-size: 11px;
}
.edit-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
}
.btn-cancel {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    color: #475569;
    padding: 7px 14px;
    border-radius: 6px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
}
.btn-save {
    background: #0F172A;
    border: none;
    color: #FFFFFF;
    padding: 7px 14px;
    border-radius: 6px;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
}
.status-wrapper {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 20px;
}
.status-notifiable {
    background: #FEF2F2;
    color: #DC2626;
    border: 1px solid #FEE2E2;
}
.status-under_assessment {
    background: #EFF6FF;
    color: #2563EB;
    border: 1px solid #DBEAFE;
}
.status-completed {
    background: #F0FDF4;
    color: #16A34A;
    border: 1px solid #DCFCE7;
}
.dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}
.dot-red { background: #DC2626; }
.dot-blue { background: #2563EB; }
.dot-green { background: #16A34A; }
</style>
