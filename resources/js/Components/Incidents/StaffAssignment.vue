<script setup>
import { ref, computed } from 'vue';
import { useForm, router, usePage } from '@inertiajs/vue3';
import ConfirmModal from '@/Components/Common/ConfirmModal.vue';

const props = defineProps({
    incident: {
        type: Object,
        required: true,
    },
    availableItStaff: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isDpo = computed(() => user.value?.is_dpo);

const activeAssignments = computed(() => props.incident.active_assignments || []);

const unassignedStaff = computed(() => {
    const assignedUserIds = new Set(activeAssignments.value.map((a) => a.user_id));
    return props.availableItStaff.filter((s) => !assignedUserIds.has(s.id));
});

const assignForm = useForm({
    user_id: '',
});

const submitAssign = () => {
    if (!assignForm.user_id) return;
    assignForm.post(route('incidents.assignments.store', props.incident.id), {
        preserveScroll: true,
        onSuccess: () => {
            assignForm.reset();
        },
    });
};

const pendingRevoke = ref(null);

const revokeAssignment = (assignment) => {
    pendingRevoke.value = assignment;
};

const confirmRevoke = () => {
    if (!pendingRevoke.value) return;
    const assignment = pendingRevoke.value;
    pendingRevoke.value = null;

    router.post(
        route('incidents.assignments.revoke', {
            id: props.incident.id,
            assignmentId: assignment.id,
        }),
        {},
        { preserveScroll: true }
    );
};
</script>

<template>
    <div class="assign-card">
        <div class="card-header">
            <h2 class="card-title">Assigned Investigation Personnel (IT Staff)</h2>
            <span class="count-badge">{{ activeAssignments.length }} Assigned</span>
        </div>

        <div class="card-body">
            <!-- Assigned List -->
            <div v-if="activeAssignments.length === 0" class="empty-box">
                No IT Staff members are currently assigned to investigate this incident.
            </div>

            <div v-else class="staff-list">
                <div v-for="item in activeAssignments" :key="item.id" class="staff-row">
                    <div>
                        <div class="staff-name">{{ item.assignee?.name }}</div>
                        <div class="staff-email">{{ item.assignee?.email }}</div>
                    </div>
                    <button
                        v-if="isDpo"
                        type="button"
                        class="btn-revoke"
                        @click="revokeAssignment(item)"
                    >
                        Revoke
                    </button>
                </div>
            </div>

            <!-- DPO Assign Form (UC-16) -->
            <form v-if="isDpo" class="assign-form" @submit.prevent="submitAssign">
                <select v-model="assignForm.user_id" :disabled="unassignedStaff.length === 0">
                    <option value="">
                        {{ unassignedStaff.length === 0 ? 'All active IT Staff assigned' : 'Select active IT Staff to assign...' }}
                    </option>
                    <option v-for="staff in unassignedStaff" :key="staff.id" :value="staff.id">
                        {{ staff.name }} ({{ staff.email }})
                    </option>
                </select>
                <button
                    type="submit"
                    class="btn-assign"
                    :disabled="!assignForm.user_id || assignForm.processing"
                >
                    Assign
                </button>
            </form>
            <div v-if="assignForm.errors.user_id" class="field-error">
                {{ assignForm.errors.user_id }}
            </div>
        </div>
        <ConfirmModal
            :show="Boolean(pendingRevoke)"
            title="Revoke Incident Access"
            :message="pendingRevoke ? `Revoke incident access for ${pendingRevoke.assignee?.name || 'this IT Staff'}? Previously uploaded evidence will remain intact.` : ''"
            confirm-label="Revoke Access"
            variant="danger"
            @confirm="confirmRevoke"
            @cancel="pendingRevoke = null"
        />
    </div>
</template>

<style scoped>
.assign-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    margin-bottom: 24px;
}
.card-header {
    padding: 16px 20px;
    border-bottom: 1px solid #F1F5F9;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.card-title {
    font-size: 14px;
    font-weight: 700;
    color: #0F172A;
    margin: 0;
}
.count-badge {
    font-size: 11px;
    font-weight: 700;
    background: #F1F5F9;
    color: #475569;
    padding: 3px 8px;
    border-radius: 999px;
}
.card-body {
    padding: 18px 20px;
}
.empty-box {
    font-size: 13px;
    color: #94A3B8;
    text-align: center;
    padding: 12px;
    background: #F8FAFC;
    border: 1px dashed #E2E8F0;
    border-radius: 6px;
}
.staff-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.staff-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 12px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
}
.staff-name {
    font-size: 13px;
    font-weight: 700;
    color: #0F172A;
}
.staff-email {
    font-size: 11px;
    color: #64748B;
    font-family: ui-monospace, SFMono-Regular, monospace;
}
.btn-revoke {
    background: #FFFFFF;
    border: 1px solid #FECACA;
    color: #DC2626;
    font-size: 11px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 4px;
    cursor: pointer;
}
.btn-revoke:hover {
    background: #FEF2F2;
}
.assign-form {
    display: flex;
    gap: 8px;
    margin-top: 14px;
}
.assign-form select {
    flex: 1;
    padding: 8px 10px;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    font-size: 13px;
    background: #FFFFFF;
}
.btn-assign {
    background: #0F172A;
    color: #FFFFFF;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}
.btn-assign:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.field-error {
    color: #DC2626;
    font-size: 11px;
    margin-top: 6px;
}
</style>
