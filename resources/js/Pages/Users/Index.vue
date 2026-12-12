<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ConfirmModal from '@/Components/Common/ConfirmModal.vue';

const props = defineProps({
    users: {
        type: Array,
        default: () => [],
    },
    roles: {
        type: Array,
        default: () => [],
    },
});

const showCreateModal = ref(false);
const editingUser = ref(null);
const resetTargetUser = ref(null);

const createForm = useForm({
    name: '',
    email: '',
    role: 'IT_STAFF',
    password: '',
});

const editForm = useForm({
    name: '',
    role: '',
});

const resetForm = useForm({
    password: '',
});

const submitCreate = () => {
    createForm.post(route('users.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
};

const openEdit = (u) => {
    editingUser.value = u;
    editForm.name = u.name;
    editForm.role = u.role;
    editForm.clearErrors();
};

const submitEdit = () => {
    if (!editingUser.value) return;
    editForm.put(route('users.update', editingUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingUser.value = null;
        },
    });
};

const openResetPassword = (u) => {
    resetTargetUser.value = u;
    resetForm.reset();
    resetForm.clearErrors();
};

const submitResetPassword = () => {
    if (!resetTargetUser.value) return;
    resetForm.post(route('users.reset-password', resetTargetUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            resetTargetUser.value = null;
            resetForm.reset();
        },
    });
};

const toggleTargetUser = ref(null);

const toggleActive = (u) => {
    toggleTargetUser.value = u;
};

const confirmToggleActive = () => {
    if (!toggleTargetUser.value) return;
    const u = toggleTargetUser.value;
    toggleTargetUser.value = null;
    router.post(route('users.toggle-active', u.id), {}, { preserveScroll: true });
};

const rolePillClass = (role) => {
    switch (role) {
        case 'DPO':
            return 'pill-dpo';
        case 'IT_STAFF':
            return 'pill-it';
        case 'MANAGEMENT':
            return 'pill-mgmt';
        default:
            return '';
    }
};
</script>

<template>
    <AppLayout title="User Access Management">
        <div class="page-header">
            <div>
                <h1 class="page-title">User Access &amp; Role Management</h1>
            </div>
            <button type="button" class="btn-primary" @click="showCreateModal = true">
                + Add User Account
            </button>
        </div>

        <!-- Users Table Card -->
        <div class="table-card">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Account Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="u in users" :key="u.id" :class="{ 'row-inactive': !u.is_active }">
                        <td class="font-semibold">{{ u.name }}</td>
                        <td class="text-muted font-mono">{{ u.email }}</td>
                        <td>
                            <span :class="['role-pill', rolePillClass(u.role)]">
                                {{ u.role_label }}
                            </span>
                        </td>
                        <td>
                            <span v-if="!u.is_active" class="status-badge status-inactive">
                                Deactivated
                            </span>
                            <span v-else-if="u.is_locked" class="status-badge status-locked">
                                Locked (5x Failed)
                            </span>
                            <span v-else class="status-badge status-active">
                                Active
                            </span>
                        </td>
                        <td class="actions-cell">
                            <button type="button" class="btn-sm" @click="openEdit(u)">
                                Edit
                            </button>
                            <button type="button" class="btn-sm" @click="openResetPassword(u)">
                                Reset Password
                            </button>
                            <button
                                type="button"
                                :class="['btn-sm', u.is_active ? 'btn-danger-outline' : 'btn-success-outline']"
                                @click="toggleActive(u)"
                            >
                                {{ u.is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Modal: Create User -->
        <div v-if="showCreateModal" class="modal-backdrop" @click.self="showCreateModal = false">
            <div class="modal-box">
                <h2 class="modal-title">Create New User Account</h2>
                <form @submit.prevent="submitCreate">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input v-model="createForm.name" type="text" required placeholder="e.g. Budi Santoso" />
                        <div v-if="createForm.errors.name" class="field-error">{{ createForm.errors.name }}</div>
                    </div>
                    <div class="form-group">
                        <label>Official Email</label>
                        <input v-model="createForm.email" type="email" required placeholder="staff@sigap-pdp.local" />
                        <div v-if="createForm.errors.email" class="field-error">{{ createForm.errors.email }}</div>
                    </div>
                    <div class="form-group">
                        <label>Assigned Role</label>
                        <select v-model="createForm.role" required>
                            <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
                        </select>
                        <div v-if="createForm.errors.role" class="field-error">{{ createForm.errors.role }}</div>
                    </div>
                    <div class="form-group">
                        <label>Initial Password (min. 8 characters)</label>
                        <input v-model="createForm.password" type="password" required minlength="8" />
                        <div v-if="createForm.errors.password" class="field-error">{{ createForm.errors.password }}</div>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn-cancel" @click="showCreateModal = false">Cancel</button>
                        <button type="submit" class="btn-primary" :disabled="createForm.processing">Create Account</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Edit User -->
        <div v-if="editingUser" class="modal-backdrop" @click.self="editingUser = null">
            <div class="modal-box">
                <h2 class="modal-title">Edit User: {{ editingUser.name }}</h2>
                <form @submit.prevent="submitEdit">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input v-model="editForm.name" type="text" required />
                        <div v-if="editForm.errors.name" class="field-error">{{ editForm.errors.name }}</div>
                    </div>
                    <div class="form-group">
                        <label>Official Email</label>
                        <input :value="editingUser.email" type="email" disabled class="input-readonly" />
                    </div>
                    <div class="form-group">
                        <label>Assigned Role</label>
                        <select v-model="editForm.role" required>
                            <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
                        </select>
                        <div v-if="editForm.errors.role" class="field-error">{{ editForm.errors.role }}</div>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn-cancel" @click="editingUser = null">Cancel</button>
                        <button type="submit" class="btn-primary" :disabled="editForm.processing">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Reset Password -->
        <div v-if="resetTargetUser" class="modal-backdrop" @click.self="resetTargetUser = null">
            <div class="modal-box">
                <h2 class="modal-title">Reset Password: {{ resetTargetUser.name }}</h2>
                <p class="modal-desc">Resetting the password will also unlock this account if it was locked out.</p>
                <form @submit.prevent="submitResetPassword">
                    <div class="form-group">
                        <label>New Password (min. 8 characters)</label>
                        <input v-model="resetForm.password" type="password" required minlength="8" />
                        <div v-if="resetForm.errors.password" class="field-error">{{ resetForm.errors.password }}</div>
                    </div>
                    <div class="modal-actions">
                        <button type="button" class="btn-cancel" @click="resetTargetUser = null">Cancel</button>
                        <button type="submit" class="btn-primary" :disabled="resetForm.processing">Update Password</button>
                    </div>
                </form>
            </div>
        </div>
        <ConfirmModal
            :show="Boolean(toggleTargetUser)"
            :title="toggleTargetUser?.is_active ? 'Deactivate User Account' : 'Activate User Account'"
            :message="toggleTargetUser ? `Are you sure you want to ${toggleTargetUser.is_active ? 'deactivate' : 'activate'} account &quot;${toggleTargetUser.name}&quot;?` : ''"
            :confirm-label="toggleTargetUser?.is_active ? 'Deactivate' : 'Activate'"
            :variant="toggleTargetUser?.is_active ? 'danger' : 'primary'"
            @confirm="confirmToggleActive"
            @cancel="toggleTargetUser = null"
        />
    </AppLayout>
</template>

<style scoped>
.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
    gap: 16px;
}
.page-title {
    font-size: 22px;
    font-weight: 800;
    color: #0F172A;
    margin: 0 0 4px 0;
}
.page-subtitle {
    font-size: 13px;
    color: #64748B;
    margin: 0;
}
.table-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    overflow-x: auto;
}
.users-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.users-table th {
    text-align: left;
    padding: 12px 18px;
    background: #F8FAFC;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    border-bottom: 1px solid #E2E8F0;
}
.users-table td {
    padding: 14px 18px;
    border-bottom: 1px solid #F1F5F9;
    vertical-align: middle;
}
.row-inactive {
    opacity: 0.65;
    background: #FAFAFA;
}
.font-semibold {
    font-weight: 600;
    color: #0F172A;
}
.text-muted {
    color: #64748B;
}
.font-mono {
    font-family: ui-monospace, SFMono-Regular, monospace;
    font-size: 12px;
}
.text-right {
    text-align: right;
}
.role-pill {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 700;
}
.pill-dpo {
    background: #EEF2FF;
    color: #4338CA;
}
.pill-it {
    background: #E0F2FE;
    color: #0369A1;
}
.pill-mgmt {
    background: #ECFDF5;
    color: #047857;
}
.status-badge {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 700;
}
.status-active {
    background: #DCFCE7;
    color: #166534;
}
.status-inactive {
    background: #F1F5F9;
    color: #64748B;
}
.status-locked {
    background: #FEE2E2;
    color: #991B1B;
}
.actions-cell {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
}
.btn-primary {
    background: #0F172A;
    color: #FFFFFF;
    border: none;
    padding: 9px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}
.btn-primary:hover {
    background: #1E293B;
}
.btn-sm {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    color: #334155;
    padding: 5px 10px;
    border-radius: 5px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}
.btn-sm:hover {
    background: #F8FAFC;
}
.btn-danger-outline {
    color: #DC2626;
    border-color: #FECACA;
}
.btn-danger-outline:hover {
    background: #FEF2F2;
}
.btn-success-outline {
    color: #059669;
    border-color: #A7F3D0;
}
.btn-success-outline:hover {
    background: #ECFDF5;
}
.modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 100;
    padding: 16px;
}
.modal-box {
    background: #FFFFFF;
    border-radius: 8px;
    padding: 24px;
    width: 100%;
    max-width: 440px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
}
.modal-title {
    margin: 0 0 12px 0;
    font-size: 16px;
    font-weight: 800;
    color: #0F172A;
}
.modal-desc {
    font-size: 12px;
    color: #64748B;
    margin: 0 0 16px 0;
}
.form-group {
    margin-bottom: 14px;
}
.form-group label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #334155;
    margin-bottom: 5px;
}
.form-group input,
.form-group select {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    font-size: 13px;
    box-sizing: border-box;
}
.form-group input.input-readonly {
    background: #F8FAFC;
    color: #64748B;
    cursor: not-allowed;
}
.field-error {
    color: #DC2626;
    font-size: 11px;
    margin-top: 4px;
}
.modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 20px;
}
.btn-cancel {
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    color: #475569;
    padding: 8px 14px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}
</style>
