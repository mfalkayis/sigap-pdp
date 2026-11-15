<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import IncidentHeader from '@/Components/Incidents/IncidentHeader.vue';
import IncidentSpecs from '@/Components/Incidents/IncidentSpecs.vue';
import ComplianceAssessment from '@/Components/Incidents/ComplianceAssessment.vue';
import ChronologyTimeline from '@/Components/Incidents/ChronologyTimeline.vue';
import EvidenceSection from '@/Components/Incidents/EvidenceSection.vue';
import ReportSection from '@/Components/Incidents/ReportSection.vue';

const props = defineProps({
    incident: {
        type: Object,
        required: true,
    },
    dataCategories: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <AppLayout :title="`${incident.code} - ${incident.title}`">
        <!-- Back Navigation -->
        <Link :href="route('incidents.index')" class="nav-back">
            &larr; Back to Incidents Overview
        </Link>

        <!-- Incident Master Header Card & 72h Regulatory Deadline -->
        <IncidentHeader :incident="incident" />

        <!-- 2-Column Content Layout -->
        <div class="content-grid">
            <!-- Left Column: Specs, Compliance Assessment, Chronological Timeline -->
            <div class="left-col">
                <IncidentSpecs :incident="incident" />
                <ComplianceAssessment :incident="incident" :data-categories="dataCategories" />
                <ChronologyTimeline :incident-id="incident.id" :timeline-entries="incident.timeline_entries || []" />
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
