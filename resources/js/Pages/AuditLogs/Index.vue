<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    logs: {
        type: Object,
        required: true,
    },
    availableActions: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ action: '' }),
    },
});

const selectedAction = ref(props.filters.action || '');

const applyFilter = () => {
    router.get(
        route('audit-logs.index'),
        selectedAction.value ? { action: selectedAction.value } : {},
        { preserveState: true, preserveScroll: true }
    );
};

const formatAction = (action) => {
    if (!action) return '-';
    return String(action)
        .split('_')
        .filter(Boolean)
        .map((word) => {
            const upper = word.toUpperCase();
            if (['AI', 'DPO', 'PDPC', 'PII', 'IT'].includes(upper)) {
                return upper;
            }
            return word.charAt(0).toUpperCase() + word.slice(1).toLowerCase();
        })
        .join(' ');
};

const formatDateTime = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleString('en-US', {
        month: 'short',
        day: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    });
};
</script>

<template>
    <AppLayout title="Audit Log">
        <div class="page-header">
            <div>
                <h1 class="page-title">Audit Log</h1>
            </div>

            <div class="filter-box">
                <select v-model="selectedAction" @change="applyFilter">
                    <option value="">All Recorded Actions</option>
                    <option v-for="act in availableActions" :key="act" :value="act">
                        {{ formatAction(act) }}
                    </option>
                </select>
            </div>
        </div>

        <div class="table-card">
            <table class="audit-table">
                <thead>
                    <tr>
                        <th>Occurred At</th>
                        <th>Actor</th>
                        <th>Action</th>
                        <th>Target Entity</th>
                        <th>Incident</th>
                        <th>Recorded Detail (Old / New Values)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in logs.data" :key="item.id">
                        <td class="font-mono text-muted">{{ formatDateTime(item.occurred_at) }}</td>
                        <td>
                            <div class="actor-name">{{ item.actor?.name || 'System Scheduler' }}</div>
                            <div class="actor-sub">{{ item.actor?.email || 'automated' }}</div>
                        </td>
                        <td>
                            <span class="action-pill">{{ formatAction(item.action) }}</span>
                        </td>
                        <td class="font-mono">
                            {{ item.entity_type }} <span v-if="item.entity_id">#{{ item.entity_id }}</span>
                        </td>
                        <td>
                            <Link
                                v-if="item.incident"
                                :href="route('incidents.show', item.incident.id)"
                                class="incident-link"
                            >
                                {{ item.incident.code }}
                            </Link>
                            <span v-else class="text-muted">-</span>
                        </td>
                        <td>
                            <pre v-if="item.detail && Object.keys(item.detail).length" class="detail-json">{{ JSON.stringify(item.detail, null, 2) }}</pre>
                            <span v-else class="text-muted">-</span>
                        </td>
                    </tr>
                    <tr v-if="!logs.data || logs.data.length === 0">
                        <td colspan="6" class="empty-cell">No audit log entries recorded yet.</td>
                    </tr>
                </tbody>
            </table>

            <div v-if="logs.links && logs.links.length > 3" class="pagination-bar">
                <template v-for="(link, idx) in logs.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        :class="['page-link', { active: link.active }]"
                        v-html="link.label"
                    />
                    <span v-else class="page-link disabled" v-html="link.label" />
                </template>
            </div>
        </div>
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
.filter-box select {
    padding: 8px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    font-size: 13px;
    background: #FFFFFF;
    font-weight: 600;
    color: #334155;
}
.table-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    overflow-x: auto;
}
.audit-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12.5px;
}
.audit-table th {
    text-align: left;
    padding: 12px 16px;
    background: #F8FAFC;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    border-bottom: 1px solid #E2E8F0;
}
.audit-table td {
    padding: 12px 16px;
    border-bottom: 1px solid #F1F5F9;
    vertical-align: top;
}
.font-mono {
    font-family: ui-monospace, SFMono-Regular, monospace;
    font-size: 11.5px;
}
.text-muted {
    color: #64748B;
}
.actor-name {
    font-weight: 700;
    color: #0F172A;
}
.actor-sub {
    font-size: 11px;
    color: #64748B;
}
.action-pill {
    display: inline-block;
    background: #EEF2FF;
    color: #4338CA;
    font-size: 11.5px;
    font-weight: 700;
    padding: 3px 9px;
    border-radius: 4px;
    white-space: nowrap;
}
.incident-link {
    font-family: ui-monospace, SFMono-Regular, monospace;
    font-weight: 700;
    color: #2563EB;
    text-decoration: none;
}
.incident-link:hover {
    text-decoration: underline;
}
.detail-json {
    margin: 0;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 4px;
    padding: 6px 8px;
    font-size: 11px;
    max-width: 340px;
    overflow-x: auto;
    color: #334155;
}
.empty-cell {
    text-align: center;
    padding: 36px;
    color: #94A3B8;
}
.pagination-bar {
    display: flex;
    gap: 6px;
    padding: 14px 16px;
    justify-content: flex-end;
}
.page-link {
    padding: 5px 10px;
    border: 1px solid #E2E8F0;
    border-radius: 4px;
    font-size: 12px;
    text-decoration: none;
    color: #334155;
}
.page-link.active {
    background: #0F172A;
    color: #FFFFFF;
    border-color: #0F172A;
}
.page-link.disabled {
    opacity: 0.45;
}
</style>
