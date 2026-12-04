<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    incidents: {
        type: Object,
        required: true,
    },
    urgentIncidents: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const canCreate = computed(() => user.value?.is_dpo || user.value?.is_it_staff);

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'NOTIFIABLE':
            return { label: 'Notifiable', wrapperClass: 'status-notifiable', dotClass: 'dot-red' };
        case 'NOT_NOTIFIABLE':
        case 'LOGGED_NO_PERSONAL_DATA':
            return { label: 'Not Notifiable', wrapperClass: 'status-default', dotClass: 'dot-gray' };
        case 'UNDER_ASSESSMENT':
            return { label: 'Under Assessment', wrapperClass: 'status-under_assessment', dotClass: 'dot-blue' };
        case 'AWAITING_MANUAL_DECISION':
            return { label: 'Awaiting Decision', wrapperClass: 'status-amber', dotClass: 'dot-amber' };
        case 'COMPLETED':
            return { label: 'Completed', wrapperClass: 'status-completed', dotClass: 'dot-green' };
        default:
            return { label: status, wrapperClass: 'status-default', dotClass: 'dot-gray' };
    }
};

const getPiiBadge = (involvement) => {
    switch (involvement) {
        case 'YES':
            return { label: 'Confirmed PII', class: 'tag-pii-yes' };
        case 'NO':
            return { label: 'No PII', class: 'tag-pii-no' };
        default:
            return { label: 'Under Investigation', class: 'tag-pii-unsure' };
    }
};
</script>

<template>
    <AppLayout title="Incident Compliance Overview">
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">Incident Compliance Overview</h1>
                <p class="page-subtitle">Tracking personal data breach investigations and 72-hour regulatory notification deadlines</p>
            </div>
            <div v-if="canCreate">
                <Link :href="route('incidents.create')" class="btn-primary">
                    + Report Incident
                </Link>
            </div>
        </div>

        <!-- 72-Hour Regulatory Deadline Warning Banner -->
        <div v-if="urgentIncidents.length > 0" class="deadline-banner">
            <div class="banner-title">
                Regulatory Notification Deadline Alert
            </div>
            <div class="banner-list">
                <div v-for="item in urgentIncidents" :key="item.id" class="banner-row">
                    <div class="banner-info">
                        <span class="banner-code">{{ item.code }}</span>
                        <span v-if="item.is_overdue" class="banner-time banner-overdue">Overdue</span>
                        <span v-else class="banner-time">{{ item.remaining_hours }}h remaining</span>
                    </div>
                    <Link :href="route('incidents.show', item.id)" class="banner-btn">
                        Open Incident
                    </Link>
                </div>
            </div>
        </div>

        <!-- 4 Metric Stat Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Notifiable (72h Deadline)</div>
                <div class="stat-number text-red">{{ stats.notifiable }}</div>
                <div class="stat-sub">Mandatory reporting to regulator</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Under Assessment</div>
                <div class="stat-number text-blue">{{ stats.under_assessment }}</div>
                <div class="stat-sub">Evidence collection & risk evaluation</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Awaiting DPO Decision</div>
                <div class="stat-number text-amber">{{ stats.awaiting_decision }}</div>
                <div class="stat-sub">AI recommendation ready for review</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Completed</div>
                <div class="stat-number text-green">{{ stats.completed }}</div>
                <div class="stat-sub">Official notification report finalized</div>
            </div>
        </div>

        <!-- Incident Table Card -->
        <div class="table-card">
            <div class="table-header">
                <h2 class="table-title">Active Incident Registry</h2>
                <span class="table-badge">{{ incidents.total || incidents.data?.length || 0 }} Logged Incidents</span>
            </div>

            <div class="table-responsive">
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>Incident Code & Title</th>
                            <th>Impacted System</th>
                            <th>Discovered At</th>
                            <th>Personal Data Scope</th>
                            <th>Compliance Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="incident in incidents.data" :key="incident.id">
                            <td>
                                <div class="incident-code">{{ incident.code }}</div>
                                <div class="incident-title">{{ incident.title }}</div>
                            </td>
                            <td>
                                <span class="system-tag">{{ incident.affected_system }}</span>
                            </td>
                            <td class="cell-date">
                                {{ formatDate(incident.discovered_at) }}
                            </td>
                            <td>
                                <span :class="['tag-badge', getPiiBadge(incident.involves_personal_data).class]">
                                    {{ getPiiBadge(incident.involves_personal_data).label }}
                                </span>
                            </td>
                            <td>
                                <span :class="['status-wrapper', getStatusBadge(incident.status).wrapperClass]">
                                    <span :class="['dot', getStatusBadge(incident.status).dotClass]"></span>
                                    {{ getStatusBadge(incident.status).label }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <Link :href="route('incidents.show', incident.id)" class="btn-action">
                                     View Details
                                 </Link>
                            </td>
                        </tr>

                        <tr v-if="!incidents.data || incidents.data.length === 0">
                            <td colspan="6" class="cell-empty">
                                {{ user?.is_it_staff ? 'No incidents are assigned to you.' : 'No breach incidents logged in the compliance registry.' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="incidents.links && incidents.links.length > 3" class="pagination-container">
                <template v-for="(link, idx) in incidents.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        :class="['page-link', { 'active': link.active }]"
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
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 24px;
}
.page-title {
    font-size: 22px;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.4px;
}
.page-subtitle {
    font-size: 13px;
    color: #64748B;
    margin-top: 4px;
}
.btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #0F172A;
    color: #FFFFFF;
    padding: 9px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.15s ease;
}
.btn-primary:hover {
    background: #1E293B;
}

/* 4 Metric Stat Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 28px;
}
.stat-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 18px 20px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
}
.stat-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #64748B;
    margin-bottom: 6px;
}
.stat-number {
    font-size: 28px;
    font-weight: 800;
    color: #0F172A;
    line-height: 1;
    margin-bottom: 6px;
}
.stat-sub {
    font-size: 12px;
    color: #64748B;
}
.text-red { color: #DC2626; }
.text-blue { color: #2563EB; }
.text-amber { color: #D97706; }
.text-green { color: #059669; }

.table-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    overflow: hidden;
}
.table-header {
    padding: 16px 20px;
    border-bottom: 1px solid #E2E8F0;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.table-title {
    font-size: 14px;
    font-weight: 700;
    color: #0F172A;
}
.table-badge {
    font-size: 12px;
    font-weight: 500;
    color: #64748B;
    background: #F1F5F9;
    padding: 2px 8px;
    border-radius: 12px;
}
.table-responsive {
    overflow-x: auto;
}
.table-custom {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.table-custom th {
    background: #F8FAFC;
    color: #475569;
    font-weight: 600;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    padding: 12px 18px;
    text-align: left;
    border-bottom: 1px solid #E2E8F0;
}
.table-custom td {
    padding: 14px 18px;
    border-bottom: 1px solid #F1F5F9;
    vertical-align: middle;
}
.table-custom tr:hover td {
    background: #F8FAFC;
}
.incident-code {
    font-family: ui-monospace, SFMono-Regular, monospace;
    font-size: 12px;
    font-weight: 700;
    color: #2563EB;
}
.incident-title {
    font-weight: 600;
    color: #0F172A;
    margin-top: 2px;
}
.system-tag {
    background: #F1F5F9;
    color: #334155;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
    border: 1px solid #E2E8F0;
}
.cell-date {
    color: #475569;
    font-size: 12px;
}
.tag-badge {
    display: inline-block;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
}
.tag-pii-yes {
    background: #FEF2F2;
    color: #DC2626;
    border: 1px solid #FECACA;
}
.tag-pii-no {
    background: #F0FDF4;
    color: #166534;
    border: 1px solid #DCFCE7;
}
.tag-pii-unsure {
    background: #FFFBEB;
    color: #B45309;
    border: 1px solid #FDE68A;
}

.status-wrapper {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 700;
}
.status-notifiable {
    background: #FEF2F2;
    color: #DC2626;
    border: 1px solid #FECACA;
}
.status-under_assessment {
    background: #EFF6FF;
    color: #2563EB;
    border: 1px solid #DBEAFE;
}
.status-amber {
    background: #FFFBEB;
    color: #B45309;
    border: 1px solid #FDE68A;
}
.status-completed {
    background: #ECFDF5;
    color: #059669;
    border: 1px solid #D1FAE5;
}
.status-default {
    background: #F8FAFC;
    color: #475569;
    border: 1px solid #E2E8F0;
}
.dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}
.dot-red { background: #DC2626; }
.dot-blue { background: #2563EB; }
.dot-amber { background: #D97706; }
.dot-green { background: #16A34A; }
.dot-gray { background: #94A3B8; }

.btn-action {
    display: inline-block;
    font-size: 12px;
    font-weight: 600;
    color: #2563EB;
    text-decoration: none;
    padding: 4px 8px;
    border-radius: 4px;
    transition: background 0.15s ease;
}
.btn-action:hover {
    background: #EFF6FF;
}
.cell-empty {
    text-align: center;
    padding: 36px 18px;
    color: #94A3B8;
}
.pagination-container {
    padding: 12px 20px;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
    border-top: 1px solid #E2E8F0;
}
.page-link {
    padding: 5px 10px;
    border-radius: 4px;
    border: 1px solid #E2E8F0;
    font-size: 12px;
    color: #475569;
    text-decoration: none;
    transition: all 0.15s ease;
}
.page-link:hover:not(.disabled) {
    background: #F1F5F9;
    color: #0F172A;
}
.page-link.active {
    background: #0F172A;
    color: #FFFFFF;
    border-color: #0F172A;
}
.page-link.disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.deadline-banner {
    background: #FEF2F2;
    border: 1px solid #FECACA;
    border-radius: 8px;
    padding: 16px 20px;
    margin-bottom: 24px;
}
.banner-title {
    font-size: 13px;
    font-weight: 800;
    color: #991B1B;
    margin-bottom: 12px;
}
.banner-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.banner-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 8px 12px;
    background: #FFFFFF;
    border: 1px solid #FEE2E2;
    border-radius: 6px;
}
.banner-info {
    display: flex;
    align-items: center;
    gap: 12px;
}
.banner-code {
    font-family: ui-monospace, SFMono-Regular, monospace;
    font-size: 13px;
    font-weight: 700;
    color: #0F172A;
}
.banner-time {
    font-size: 12.5px;
    font-weight: 600;
    color: #991B1B;
}
.banner-overdue {
    color: #DC2626;
    font-weight: 700;
}
.banner-btn {
    display: inline-block;
    background: #FFFFFF;
    border: 1px solid #DC2626;
    color: #DC2626;
    padding: 5px 12px;
    border-radius: 5px;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.banner-btn:hover {
    background: #DC2626;
    color: #FFFFFF;
}
</style>
