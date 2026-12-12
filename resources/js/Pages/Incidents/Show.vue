<script setup>
import { computed, watch, onUnmounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import IncidentHeader from '@/Components/Incidents/IncidentHeader.vue';
import IncidentSpecs from '@/Components/Incidents/IncidentSpecs.vue';
import StaffAssignment from '@/Components/Incidents/StaffAssignment.vue';
import ComplianceAssessment from '@/Components/Incidents/ComplianceAssessment.vue';
import ChronologyTimeline from '@/Components/Incidents/ChronologyTimeline.vue';
import EvidenceSection from '@/Components/Incidents/EvidenceSection.vue';
import ReportSection from '@/Components/Incidents/ReportSection.vue';
import ExecutiveSummaryView from '@/Components/Incidents/ExecutiveSummaryView.vue';

const props = defineProps({
    incident: {
        type: Object,
        required: true,
    },
    dataCategories: {
        type: Object,
        required: true,
    },
    availableItStaff: {
        type: Array,
        default: () => [],
    },
    executiveSummaryHtml: {
        type: String,
        default: null,
    },
});

const page = usePage();
const isManagement = computed(() => page.props.auth?.user?.is_management);

const hasPendingAiAnalysis = computed(() =>
    (props.incident.evidences || []).some((e) => e.ai_status === 'PENDING')
);

let pollTimer = null;
let pollAttempts = 0;

const stopPolling = () => {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
    pollAttempts = 0;
};

watch(
    hasPendingAiAnalysis,
    (pending) => {
        if (pending && !pollTimer) {
            pollAttempts = 0;
            pollTimer = setInterval(() => {
                pollAttempts += 1;
                if (pollAttempts > 24) {
                    stopPolling();
                    return;
                }
                router.reload({
                    only: ['incident'],
                    preserveScroll: true,
                    preserveState: true,
                });
            }, 2500);
        } else if (!pending) {
            stopPolling();
        }
    },
    { immediate: true }
);

onUnmounted(stopPolling);
</script>

<template>
    <AppLayout :title="`${incident.code} - ${incident.title}`">
        <!-- Back Navigation -->
        <Link :href="route('incidents.index')" class="nav-back">
            &larr; Back to Incidents Overview
        </Link>

        <!-- Incident Master Header Card & 72h Regulatory Deadline -->
        <IncidentHeader :incident="incident" />

        <!-- UC-14: Dedicated Clean Executive Summary Mode for Management -->
        <div v-if="isManagement" class="content-grid">
            <div class="left-col">
                <ExecutiveSummaryView
                    :incident="incident"
                    :executive-summary-html="executiveSummaryHtml"
                />
            </div>
            <div class="right-col">
                <IncidentSpecs :incident="incident" />
            </div>
        </div>

        <!-- Operational 2-Column Layout for DPO & Assigned IT Staff -->
        <div v-else class="content-grid">
            <!-- Left Column: Specs, Staff Assignment, Compliance Assessment, Chronological Timeline -->
            <div class="left-col">
                <IncidentSpecs :incident="incident" />
                <StaffAssignment
                    :incident="incident"
                    :available-it-staff="availableItStaff"
                />
                <ComplianceAssessment :incident="incident" :data-categories="dataCategories" />
                <ChronologyTimeline
                    :incident-id="incident.id"
                    :incident-status="incident.status"
                    :timeline-entries="incident.timeline_entries || []"
                    :ai-processing="hasPendingAiAnalysis"
                />
            </div>

            <!-- Right Column: Compliance Reports, Evidence Upload Form & Repository -->
            <div class="right-col">
                <ReportSection :incident="incident" />
                <EvidenceSection :incident="incident" />
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.nav-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 600;
    color: #64748B;
    text-decoration: none;
    margin-bottom: 20px;
    transition: color 0.15s ease;
}
.nav-back:hover {
    color: #0F172A;
}

.content-grid {
    display: grid;
    grid-template-columns: 1.25fr 0.95fr;
    gap: 24px;
    align-items: start;
}

.left-col,
.right-col {
    display: flex;
    flex-direction: column;
}

@media (max-width: 1024px) {
    .content-grid {
        grid-template-columns: 1fr;
    }
}
</style>
