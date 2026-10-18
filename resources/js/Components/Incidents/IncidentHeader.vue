<script setup>
import { computed } from 'vue';

const props = defineProps({
    incident: {
        type: Object,
        required: true,
    },
});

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

const deadlineHoursRemaining = computed(() => {
    if (!props.incident.deadline_at) return null;
    const diff = new Date(props.incident.deadline_at) - new Date();
    return Math.round(diff / (1000 * 60 * 60));
});

const isDeadlineOverdue = computed(() => {
    return deadlineHoursRemaining.value !== null && deadlineHoursRemaining.value <= 0;
});

const isDeadlineApproaching = computed(() => {
    return deadlineHoursRemaining.value !== null && deadlineHoursRemaining.value > 0 && deadlineHoursRemaining.value < 24;
});

const statusInfo = computed(() => {
    switch (props.incident.status) {
        case 'NOTIFIABLE':
            return { label: 'Notifiable', wrapperClass: 'status-notifiable', dotClass: 'dot-red' };
        case 'NOT_NOTIFIABLE':
        case 'LOGGED_NO_PERSONAL_DATA':
            return { label: 'Not Notifiable', wrapperClass: 'status-default', dotClass: 'dot-gray' };
        case 'UNDER_ASSESSMENT':
            return { label: 'Under Assessment', wrapperClass: 'status-under_assessment', dotClass: 'dot-blue' };
        case 'AWAITING_MANUAL_DECISION':
            return { label: 'Awaiting Decision', wrapperClass: 'status-under_assessment', dotClass: 'dot-blue' };
        case 'COMPLETED':
            return { label: 'Completed', wrapperClass: 'status-completed', dotClass: 'dot-green' };
        default:
            return { label: props.incident.status, wrapperClass: 'status-default', dotClass: 'dot-gray' };
    }
});
</script>

<template>
    <div class="header-card">
        <div class="header-main">
            <div class="code-row">
                <span class="code-pill">{{ incident.code }}</span>
                <div :class="['status-wrapper', statusInfo.wrapperClass]">
                    <span :class="['dot', statusInfo.dotClass]"></span>
                    <span>{{ statusInfo.label }}</span>
                </div>
            </div>

            <h1 class="header-title">{{ incident.title }}</h1>

            <div class="header-sub">
                <span><strong>System:</strong> {{ incident.affected_system }}</span>
                <span>&bull;</span>
                <span><strong>Discovered:</strong> {{ formatDate(incident.discovered_at) }}</span>
                <span>&bull;</span>
                <span><strong>Reported By:</strong> {{ incident.creator?.name || 'System' }}</span>
            </div>
        </div>

        <!-- Regulatory 72h Deadline Card -->
        <div class="deadline-card">
            <div class="deadline-title">Regulatory Deadline (UU PDP)</div>
            <template v-if="incident.deadline_at">
                <div v-if="isDeadlineOverdue" class="deadline-val text-red">Overdue</div>
                <div v-else :class="['deadline-val', isDeadlineApproaching ? 'text-red' : 'text-amber']">
                    {{ deadlineHoursRemaining }} Hours Left
                </div>
                <div class="deadline-sub">
                    {{ isDeadlineOverdue ? 'Expired on' : 'Must notify regulator by' }} {{ formatDate(incident.deadline_at) }}
                </div>
            </template>
            <template v-else>
                <div class="deadline-val" style="color: #64748B;">Not Applicable</div>
                <div class="deadline-sub">Countdown begins upon confirmed notification duty</div>
            </template>
        </div>
    </div>
</template>

<style scoped>
.header-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 24px 28px;
    margin-bottom: 24px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
}
.header-main {
    flex: 1;
}
.code-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
}
.code-pill {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-weight: 700;
    font-size: 13px;
    color: #0F172A;
    background: #F1F5F9;
    padding: 3px 8px;
    border-radius: 5px;
    border: 1px solid #CBD5E1;
}
.header-title {
    font-size: 22px;
    font-weight: 800;
    color: #0F172A;
    letter-spacing: -0.4px;
    margin-bottom: 6px;
}
.header-sub {
    font-size: 13px;
    color: #64748B;
    display: flex;
    align-items: center;
    gap: 16px;
}
.header-sub span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.deadline-card {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    padding: 16px 20px;
    text-align: right;
    min-width: 250px;
}
.deadline-title {
    font-size: 11px;
    font-weight: 700;
    color: #64748B;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
}
.deadline-val {
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -0.3px;
}
.deadline-sub {
    font-size: 11px;
    color: #64748B;
    margin-top: 4px;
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
.dot-green { background: #16A34A; }
.dot-gray { background: #94A3B8; }
.text-red { color: #DC2626; }
.text-amber { color: #D97706; }
</style>
