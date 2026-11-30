<script setup>
defineProps({
    incident: {
        type: Object,
        required: true,
    },
    executiveSummaryHtml: {
        type: String,
        default: null,
    },
});
</script>

<template>
    <div class="exec-card">
        <div class="exec-header">
            <div>
                <h2 class="exec-title">Ringkasan Eksekutif (Executive Summary)</h2>
                <p class="exec-sub">
                    Business impact &amp; regulatory compliance briefing prepared by the Data Protection Officer (UC-14).
                </p>
            </div>
            <span v-if="executiveSummaryHtml" class="badge-final">
                &check; Finalized Briefing (Read-Only)
            </span>
        </div>

        <div class="exec-body">
            <div v-if="!executiveSummaryHtml" class="empty-exec">
                The executive summary is not yet available for this incident
            </div>

            <article v-else class="exec-markdown" v-html="executiveSummaryHtml"></article>
        </div>
    </div>
</template>

<style scoped>
.exec-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    margin-bottom: 24px;
}
.exec-header {
    padding: 18px 24px;
    border-bottom: 1px solid #F1F5F9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}
.exec-title {
    font-size: 16px;
    font-weight: 800;
    color: #0F172A;
    margin: 0 0 3px 0;
}
.exec-sub {
    font-size: 12px;
    color: #64748B;
    margin: 0;
}
.badge-final {
    background: #ECFDF5;
    color: #047857;
    border: 1px solid #A7F3D0;
    font-size: 11px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 4px;
    white-space: nowrap;
}
.exec-body {
    padding: 24px;
}
.empty-exec {
    padding: 36px 20px;
    text-align: center;
    background: #F8FAFC;
    border: 1px dashed #CBD5E1;
    border-radius: 6px;
    color: #475569;
    font-size: 14px;
    font-weight: 600;
}
.exec-markdown :deep(h1) {
    font-size: 18px;
    font-weight: 800;
    color: #0F172A;
    margin: 0 0 12px 0;
    padding-bottom: 8px;
    border-bottom: 1px solid #E2E8F0;
}
.exec-markdown :deep(h2) {
    font-size: 14px;
    font-weight: 700;
    color: #1E293B;
    margin: 20px 0 8px 0;
    border-left: 3px solid #2563EB;
    padding-left: 8px;
}
.exec-markdown :deep(p),
.exec-markdown :deep(li) {
    font-size: 13.5px;
    line-height: 1.65;
    color: #334155;
}
.exec-markdown :deep(ul) {
    padding-left: 20px;
    margin: 8px 0 14px 0;
}
</style>
