<script setup>
import { ref, computed } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import ConfirmModal from '@/Components/Common/ConfirmModal.vue';

const props = defineProps({
    incident: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const isReadOnly = computed(() => ['COMPLETED', 'NOT_NOTIFIABLE'].includes(props.incident.status));
const canUpload = computed(() => !isReadOnly.value && (user.value?.is_dpo || user.value?.is_it_staff));

const canDeleteEvidence = (evidence) => {
    if (isReadOnly.value) return false;
    return Boolean(user.value?.is_dpo || evidence.uploaded_by === user.value?.id);
};

const pendingDeleteEvidence = ref(null);

const deleteEvidence = (evidence) => {
    pendingDeleteEvidence.value = evidence;
};

const confirmDeleteEvidence = () => {
    if (!pendingDeleteEvidence.value) return;
    const target = pendingDeleteEvidence.value;
    pendingDeleteEvidence.value = null;
    router.delete(
        route('incidents.evidence.destroy', {
            id: props.incident.id,
            evidenceId: target.id,
        }),
        { preserveScroll: true }
    );
};

const evidenceMode = ref('LOG');

const evidenceForm = useForm({
    type: 'LOG',
    evidence_file: null,
    caption: '',
    narrative_content: '',
});

const selectedIsImage = computed(() => {
    const name = evidenceForm.evidence_file?.name || '';
    return /\.(png|jpe?g|webp)$/i.test(name);
});

const isImageFile = (fileName) => {
    return /\.(png|jpe?g|webp)$/i.test(fileName || '');
};

const evidenceTypeLabel = (evidence) => {
    if (evidence.type !== 'LOG') return 'Investigator Notes';
    const ext = (evidence.file_name || '').split('.').pop()?.toLowerCase();
    if (['png', 'jpg', 'jpeg', 'webp'].includes(ext)) return 'Screenshot / Image';
    if (ext === 'pdf') return 'PDF Document';
    if (ext === 'docx') return 'Word Document';
    return 'Log / Text File';
};

const switchEvidenceType = (type) => {
    evidenceMode.value = type;
    evidenceForm.type = type;
};

const handleFileUpload = (e) => {
    evidenceForm.evidence_file = e.target.files[0];
};

const submitEvidence = () => {
    evidenceForm.post(route('incidents.evidence.store', props.incident.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            evidenceForm.reset('evidence_file', 'caption', 'narrative_content');
            const fileInput = document.getElementById('evidence_file_input');
            if (fileInput) fileInput.value = '';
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
</script>

<template>
    <div>
        <!-- Panel: Attach Evidence Form -->
        <div v-if="canUpload" class="panel-card">
            <div class="panel-header">
                <h2 class="panel-title">Attach Evidence</h2>
            </div>
            <div class="panel-body">
                <form @submit.prevent="submitEvidence">
                    <label class="form-label">Evidence Type</label>
                    <div class="type-selector">
                        <button
                            type="button"
                            :class="['type-btn', { active: evidenceMode === 'LOG' }]"
                            @click="switchEvidenceType('LOG')"
                        >
                            File / Screenshot
                        </button>
                        <button
                            type="button"
                            :class="['type-btn', { active: evidenceMode === 'NARRATIVE' }]"
                            @click="switchEvidenceType('NARRATIVE')"
                        >
                            Investigator Notes
                        </button>
                    </div>

                    <div v-if="evidenceMode === 'LOG'">
                        <div class="form-group">
                            <label class="form-label" for="evidence_file_input">Evidence File</label>
                            <input
                                id="evidence_file_input"
                                type="file"
                                class="form-control file-input-control"
                                accept=".log,.txt,.csv,.json,.pdf,.docx,.png,.jpg,.jpeg,.webp"
                                @change="handleFileUpload"
                                required
                            />
                            <span style="font-size: 11px; color: #64748B; margin-top: 4px; display: block;">
                                Supported: .log, .txt, .csv, .json, .pdf, .docx, .png, .jpg, .webp (Max: 10MB)
                            </span>
                            <div v-if="evidenceForm.errors.evidence_file" class="field-error">
                                {{ evidenceForm.errors.evidence_file }}
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="evidence_caption">
                                {{ selectedIsImage ? 'Image Description / Caption (Analyzed for Timeline)' : 'Optional Context / Caption' }}
                            </label>
                            <textarea
                                id="evidence_caption"
                                v-model="evidenceForm.caption"
                                class="form-control"
                                :placeholder="selectedIsImage
                                    ? 'Describe what is shown in this screenshot (e.g. timestamps, affected dashboard, anomaly observed)...'
                                    : 'Add optional context or notes for this document...'"
                                :required="selectedIsImage"
                            ></textarea>
                            <div v-if="evidenceForm.errors.caption" class="field-error">
                                {{ evidenceForm.errors.caption }}
                            </div>
                        </div>
                    </div>

                    <div v-else class="form-group">
                        <label class="form-label" for="narrative_content">Investigation Notes</label>
                        <textarea
                            id="narrative_content"
                            v-model="evidenceForm.narrative_content"
                            class="form-control"
                            placeholder="Enter findings, server anomaly analysis, or observations..."
                            required
                        ></textarea>
                    </div>

                    <button type="submit" class="btn-submit" :disabled="evidenceForm.processing">
                        <span v-if="evidenceForm.processing">Uploading...</span>
                        <span v-else>Upload & Record Evidence</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Panel: Attached Evidence Repository -->
        <div class="panel-card">
            <div class="panel-header">
                <h2 class="panel-title">Attached Evidence</h2>
                <span class="panel-badge">{{ incident.evidences?.length || 0 }} Files</span>
            </div>
            <div class="panel-body">
                <div v-if="!incident.evidences || incident.evidences.length === 0" class="empty-placeholder">
                    No evidence files uploaded yet.
                </div>
                <div v-else>
                    <div v-for="evidence in incident.evidences" :key="evidence.id" class="evidence-item">
                        <div class="evidence-header">
                            <span class="evidence-name">{{ evidence.file_name }}</span>
                            <div class="evidence-header-actions">
                                <span v-if="evidence.ai_status === 'PENDING'" class="tag-badge tag-analyzing">
                                    Analyzing...
                                </span>
                                <span class="tag-badge tag-manual">{{ evidenceTypeLabel(evidence) }}</span>
                                <button
                                    v-if="canDeleteEvidence(evidence)"
                                    type="button"
                                    class="btn-delete-evidence"
                                    @click="deleteEvidence(evidence)"
                                >
                                    Delete
                                </button>
                            </div>
                        </div>

                        <div class="evidence-sub">
                            {{ (evidence.size_bytes / 1024).toFixed(1) }} KB &bull; Uploaded by {{ evidence.uploader?.name || 'System' }} on {{ formatDate(evidence.uploaded_at) }}
                        </div>

                        <div v-if="isImageFile(evidence.file_name)" class="image-evidence-wrap">
                            <a
                                :href="route('incidents.evidence.preview', { id: incident.id, evidenceId: evidence.id })"
                                target="_blank"
                                title="Open full-size image"
                            >
                                <img
                                    :src="route('incidents.evidence.preview', { id: incident.id, evidenceId: evidence.id })"
                                    :alt="evidence.file_name"
                                    class="evidence-img-preview"
                                    loading="lazy"
                                />
                            </a>
                        </div>

                        <details v-if="evidence.masked_content">
                            <summary style="font-size: 11px; font-weight: 600; color: #2563EB; cursor: pointer; margin-bottom: 6px;">
                                {{ isImageFile(evidence.file_name) ? 'Description' : 'Preview' }}
                            </summary>
                            <div class="masked-preview">{{ evidence.masked_content }}</div>
                        </details>
                    </div>
                </div>
            </div>
        </div>
        <ConfirmModal
            :show="Boolean(pendingDeleteEvidence)"
            title="Delete Evidence"
            :message="pendingDeleteEvidence ? `Delete evidence &quot;${pendingDeleteEvidence.file_name}&quot;? This action cannot be undone.` : ''"
            confirm-label="Delete"
            variant="danger"
            @confirm="confirmDeleteEvidence"
            @cancel="pendingDeleteEvidence = null"
        />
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
}
.panel-badge {
    font-size: 11px;
    font-weight: 600;
    color: #64748B;
    background: #F1F5F9;
    padding: 2px 8px;
    border-radius: 4px;
}
.panel-body {
    padding: 20px;
}
.empty-placeholder {
    padding: 30px;
    text-align: center;
    color: #94A3B8;
    font-size: 13px;
    background: #F8FAFC;
    border: 1px dashed #E2E8F0;
    border-radius: 6px;
}
.type-selector {
    display: flex;
    gap: 8px;
    margin-bottom: 14px;
}
.type-btn {
    flex: 1;
    padding: 8px 12px;
    background: #F8FAFC;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
    transition: all 0.15s ease;
}
.type-btn.active {
    background: #0F172A;
    color: #FFFFFF;
    border-color: #0F172A;
}
.form-group {
    margin-bottom: 14px;
}
.form-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 6px;
}
.form-control {
    width: 100%;
    box-sizing: border-box;
    padding: 8px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    font-size: 13px;
    background: #FFFFFF;
    color: #0F172A;
}
.form-control:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.1);
}
.file-input-control {
    padding: 6px 10px;
}
.file-input-control::file-selector-button,
.file-input-control::-webkit-file-upload-button {
    background: #0F172A;
    color: #FFFFFF;
    border: none;
    border-radius: 5px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    margin-right: 10px;
    transition: background 0.15s ease;
}
.file-input-control::file-selector-button:hover,
.file-input-control::-webkit-file-upload-button:hover {
    background: #1E293B;
}
textarea.form-control {
    min-height: 80px;
    resize: vertical;
}
.btn-submit {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #0F172A;
    color: #FFFFFF;
    padding: 9px 18px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    width: 100%;
    transition: background 0.15s ease;
}
.btn-submit:hover:not(:disabled) {
    background: #1E293B;
}
.btn-submit:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
.evidence-item {
    padding: 12px 14px;
    border: 1px solid #E2E8F0;
    border-radius: 6px;
    margin-bottom: 10px;
    background: #F8FAFC;
}
.evidence-item:last-child {
    margin-bottom: 0;
}
.evidence-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 4px;
}
.evidence-header-actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
}
.btn-delete-evidence {
    background: #FFFFFF;
    color: #DC2626;
    border: 1px solid #FECACA;
    border-radius: 4px;
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}
.btn-delete-evidence:hover {
    background: #FEF2F2;
    border-color: #DC2626;
}
.evidence-name {
    font-size: 13px;
    font-weight: 700;
    color: #0F172A;
    word-break: break-all;
}
.evidence-sub {
    font-size: 11px;
    color: #64748B;
    margin-bottom: 6px;
}
.image-evidence-wrap {
    margin: 8px 0;
}
.evidence-img-preview {
    max-width: 100%;
    max-height: 220px;
    border-radius: 6px;
    border: 1px solid #E2E8F0;
    object-fit: contain;
    background: #FFFFFF;
    display: block;
}
.field-error {
    color: #DC2626;
    font-size: 11px;
    margin-top: 4px;
}
.masked-preview {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 4px;
    padding: 8px 10px;
    font-family: ui-monospace, SFMono-Regular, monospace;
    font-size: 11px;
    color: #334155;
    white-space: pre-wrap;
    word-break: break-all;
    max-height: 150px;
    overflow-y: auto;
}
.tag-badge {
    font-size: 11px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 4px;
    letter-spacing: 0.3px;
}
.tag-manual {
    background: #F1F5F9;
    color: #475569;
}
.tag-analyzing {
    background: #EFF6FF;
    color: #1D4ED8;
    border: 1px solid #BFDBFE;
}
</style>
