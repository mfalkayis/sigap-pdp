<script setup>
import { ref, computed } from 'vue';

const activeCategory = ref('all');
const openIds = ref(new Set(['gen-1', 'ai-1']));

const categories = [
    { id: 'all', label: 'All topics' },
    { id: 'general', label: 'General & product' },
    { id: 'ai', label: 'AI governance' },
    { id: 'regulation', label: 'PDPA mandate' },
    { id: 'security', label: 'Security & privacy' },
    { id: 'billing', label: 'Plans & billing' },
];

const items = [
    {
        id: 'gen-1',
        category: 'general',
        question: 'What is SiGAP-PDP and who is it built for?',
        answer: 'SiGAP-PDP is a web-based breach response workspace that coordinates Data Protection Officers (DPOs), IT Staff, and Management from initial incident discovery through statutory regulatory reporting and closure.',
    },
    {
        id: 'gen-2',
        category: 'general',
        question: 'Which incident statuses count toward active capacity?',
        answer: 'Only incidents in Under Assessment, Awaiting Manual Decision, or Notifiable status count as active investigations. Incidents marked Logged (No Personal Data), Not Notifiable, or Completed do not consume active quota.',
    },
    {
        id: 'ai-1',
        category: 'ai',
        question: 'Does AI make binding legal decisions on breach notifiability?',
        answer: 'No. AI outputs in SiGAP-PDP are strictly advisory. Extracted timeline entries enter a Pending Review state, and final notifiability decisions—including overrides with written justification—remain exclusively with the human DPO.',
    },
    {
        id: 'ai-2',
        category: 'ai',
        question: 'What happens if the external AI provider times out or fails?',
        answer: 'The workspace remains operational. Evidence is still archived, deterministic threshold rules (such as the 500-individual rule) run in application code, and the DPO can record manual timeline entries and finalize decisions without interruption.',
    },
    {
        id: 'reg-1',
        category: 'regulation',
        question: 'When must a personal data breach be notified to the authority and affected individuals?',
        answer: 'Under PDPA Section 26D (and corresponding 72-hour statutory regimes such as UU PDP Pasal 46), a breach is notifiable once assessed as likely to result in significant harm or affecting 500 or more individuals, within 3 calendar days (72 hours) of that determination.',
    },
    {
        id: 'reg-2',
        category: 'regulation',
        question: 'Do generated drafts constitute formal legal advice?',
        answer: 'No. Generated regulatory drafts, individual notices, and executive summaries are structured compliance templates designed to accelerate DPO review. They do not replace independent legal counsel.',
    },
    {
        id: 'sec-1',
        category: 'security',
        question: 'How is personal data protected before logs are sent to AI?',
        answer: 'Before any log or narrative text leaves the application boundary, the built-in DataMaskingService redacts emails, phone numbers, and national identity numbers, and logs only sanitized summaries in the AI audit register.',
    },
    {
        id: 'sec-2',
        category: 'security',
        question: 'Can audit logs or assigned IT Staff permissions be altered retroactively?',
        answer: 'System audit logs are strictly append-only at both database schema and model layers. IT Staff can view and upload evidence only on incidents assigned to them; revoking an assignment cuts off access immediately while preserving previously uploaded evidence.',
    },
    {
        id: 'bil-1',
        category: 'billing',
        question: 'What changes between Free (IDR 0) and Premium (IDR 199,000 / 30 days)?',
        answer: 'Free supports up to 3 active incidents and 3 active user accounts with full core PDPC reporting. Premium expands capacity to 20 active incidents and 15 active accounts, and unlocks AI-generated individual notifications and AI executive summaries.',
    },
    {
        id: 'bil-2',
        category: 'billing',
        question: 'Is any incident data deleted if a 30-day Premium pass expires?',
        answer: 'Never. When Premium expires without renewal, the workspace reverts to Free and existing incidents, drafts, and accounts remain accessible in full; new additions above Free limits simply pause until usage is within quota or Premium is renewed.',
    },
];

const filteredItems = computed(() => {
    if (activeCategory.value === 'all') return items;
    return items.filter((item) => item.category === activeCategory.value);
});

const toggleItem = (id) => {
    const next = new Set(openIds.value);
    if (next.has(id)) {
        next.delete(id);
    } else {
        next.add(id);
    }
    openIds.value = next;
};
</script>

<template>
    <div class="faq-catalog">
        <div class="category-bar" role="tablist" aria-label="FAQ categories">
            <button
                v-for="cat in categories"
                :key="cat.id"
                type="button"
                role="tab"
                :aria-selected="activeCategory === cat.id"
                :class="['cat-btn', { active: activeCategory === cat.id }]"
                @click="activeCategory = cat.id"
            >
                {{ cat.label }}
            </button>
        </div>

        <div class="accordion-list">
            <div
                v-for="item in filteredItems"
                :key="item.id"
                class="accordion-row"
            >
                <button
                    type="button"
                    class="accordion-trigger"
                    :aria-expanded="openIds.has(item.id)"
                    @click="toggleItem(item.id)"
                >
                    <span class="question-text">{{ item.question }}</span>
                    <svg
                        :class="['chevron-icon', { rotated: openIds.has(item.id) }]"
                        width="18"
                        height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.75"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </button>

                <div v-show="openIds.has(item.id)" class="accordion-panel">
                    <p>{{ item.answer }}</p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Hallmark · v2.0.0 · component: FaqCatalog */
/* critique: hairline-divided accordion without nested card chrome */
.faq-catalog {
    font-family: var(--sigap-font-sans);
    color: var(--sigap-ink);
}

.category-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 24px;
}

.cat-btn {
    background-color: var(--sigap-surface);
    color: var(--sigap-ink-body);
    border: 1px solid var(--sigap-hairline);
    border-radius: 6px;
    padding: 7px 14px;
    font-family: var(--sigap-font-sans);
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.cat-btn:hover {
    background-color: var(--sigap-surface-subtle);
    border-color: var(--sigap-hairline-strong);
    color: var(--sigap-ink);
}

.cat-btn.active {
    background-color: var(--sigap-ink);
    border-color: var(--sigap-ink);
    color: var(--sigap-surface);
}

.cat-btn:focus-visible,
.accordion-trigger:focus-visible {
    outline: 2px solid var(--sigap-blue);
    outline-offset: 2px;
}

.accordion-list {
    border-top: 1px solid var(--sigap-hairline);
}

.accordion-row {
    border-bottom: 1px solid var(--sigap-hairline);
}

.accordion-trigger {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 18px 4px;
    background: transparent;
    border: none;
    text-align: left;
    cursor: pointer;
    font-family: var(--sigap-font-sans);
    color: var(--sigap-ink);
}

.question-text {
    font-size: 15px;
    font-weight: 700;
    line-height: 1.45;
    color: var(--sigap-ink);
}

.chevron-icon {
    flex-shrink: 0;
    color: var(--sigap-ink-muted);
    transition: transform 0.18s ease;
}

.chevron-icon.rotated {
    transform: rotate(180deg);
}

.accordion-panel {
    padding: 0 36px 20px 4px;
}

.accordion-panel p {
    margin: 0;
    max-width: 72ch;
    font-size: 14.5px;
    line-height: 1.65;
    color: var(--sigap-ink-body);
}

@media (prefers-reduced-motion: reduce) {
    .cat-btn,
    .chevron-icon {
        transition: none;
    }
}
</style>
