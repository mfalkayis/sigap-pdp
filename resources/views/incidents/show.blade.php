<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $incident->code }} - Incident Details - SiGAP-PDP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        body {
            background-color: #F8FAFC;
            color: #0F172A;
            min-height: 100vh;
        }
        .navbar {
            background: #FFFFFF;
            border-bottom: 1px solid #E2E8F0;
            padding: 14px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
        }
        .nav-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }
        .brand-logo-mark {
            width: 32px;
            height: 32px;
            background: #0F172A;
            color: #FFFFFF;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .brand-title {
            font-size: 16px;
            font-weight: 800;
            color: #0F172A;
            letter-spacing: -0.3px;
        }
        .brand-desc {
            font-size: 11px;
            color: #64748B;
            font-weight: 500;
        }
        .user-nav {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .role-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }
        .badge-dpo {
            background: #F8FAFC;
            color: #4338CA;
            border: 1px solid #E0E7FF;
        }
        .badge-it {
            background: #F8FAFC;
            color: #0369A1;
            border: 1px solid #E0F2FE;
        }
        .badge-mgmt {
            background: #F8FAFC;
            color: #047857;
            border: 1px solid #D1FAE5;
        }
        .btn-logout {
            background: transparent;
            border: 1px solid #CBD5E1;
            color: #475569;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-logout:hover {
            background: #FEE2E2;
            color: #DC2626;
            border-color: #FECACA;
        }
        .main-container {
            max-width: 1240px;
            margin: 0 auto;
            padding: 28px 24px 64px 24px;
        }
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
            gap: 5px;
        }
        .status-wrapper {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 6px;
            border: 1px solid transparent;
        }
        .status-notifiable {
            background: #FEF2F2;
            color: #DC2626;
            border-color: #FEE2E2;
        }
        .status-under_assessment {
            background: #EFF6FF;
            color: #2563EB;
            border-color: #DBEAFE;
        }
        .status-completed {
            background: #ECFDF5;
            color: #059669;
            border-color: #D1FAE5;
        }
        .status-default {
            background: #F8FAFC;
            color: #475569;
            border-color: #E2E8F0;
        }
        .dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
        }
        .dot-red { background-color: #EF4444; }
        .dot-blue { background-color: #3B82F6; }
        .dot-green { background-color: #10B981; }
        .dot-gray { background-color: #94A3B8; }

        .deadline-card {
            background: #FAFAFA;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            padding: 14px 20px;
            min-width: 240px;
            text-align: right;
        }
        .deadline-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748B;
            margin-bottom: 4px;
        }
        .deadline-val {
            font-size: 18px;
            font-weight: 800;
            color: #0F172A;
        }
        .deadline-val.text-red {
            color: #DC2626;
        }
        .deadline-val.text-amber {
            color: #D97706;
        }
        .deadline-sub {
            font-size: 11px;
            color: #64748B;
            margin-top: 3px;
        }

        .alert-success {
            background: #F0FDF4;
            border: 1px solid #DCFCE7;
            color: #166534;
            padding: 12px 18px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 24px;
        }
        .alert-error {
            background: #FEF2F2;
            border: 1px solid #FEE2E2;
            color: #991B1B;
            padding: 12px 18px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 24px;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1.25fr 0.95fr;
            gap: 24px;
            align-items: start;
        }

        .panel-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            margin-bottom: 24px;
            overflow: hidden;
        }
        .panel-header {
            padding: 16px 22px;
            border-bottom: 1px solid #E2E8F0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #FFFFFF;
        }
        .panel-title {
            font-size: 14px;
            font-weight: 700;
            color: #0F172A;
            letter-spacing: -0.2px;
        }
        .panel-badge {
            font-size: 11px;
            font-weight: 600;
            color: #64748B;
            background: #F1F5F9;
            padding: 2px 7px;
            border-radius: 4px;
        }
        .panel-body {
            padding: 20px 22px;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px 24px;
            margin-bottom: 20px;
        }
        .meta-item {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .meta-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748B;
        }
        .meta-value {
            font-size: 13px;
            font-weight: 600;
            color: #0F172A;
        }
        .desc-box {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            padding: 14px 16px;
            font-size: 13px;
            line-height: 1.6;
            color: #334155;
            white-space: pre-wrap;
        }

        /* Timeline View */
        .timeline-list {
            position: relative;
            padding-left: 20px;
        }
        .timeline-list::before {
            content: '';
            position: absolute;
            top: 6px;
            bottom: 6px;
            left: 5px;
            width: 2px;
            background: #E2E8F0;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 22px;
        }
        .timeline-item:last-child {
            margin-bottom: 0;
        }
        .timeline-bullet {
            position: absolute;
            left: -20px;
            top: 4px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #FFFFFF;
            border: 2px solid #2563EB;
        }
        .timeline-bullet.ai {
            border-color: #7C3AED;
        }
        .timeline-content {
            background: #FAFAFA;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            padding: 12px 16px;
        }
        .timeline-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
        }
        .timeline-time {
            font-size: 12px;
            font-weight: 700;
            color: #0F172A;
        }
        .timeline-badges {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .tag-badge {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 2px 6px;
            border-radius: 4px;
            letter-spacing: 0.3px;
        }
        .tag-manual {
            background: #F1F5F9;
            color: #475569;
        }
        .tag-ai {
            background: #F5F3FF;
            color: #7C3AED;
            border: 1px solid #EDE9FE;
        }
        .tag-verified {
            background: #ECFDF5;
            color: #059669;
            border: 1px solid #D1FAE5;
        }
        .tag-pending {
            background: #FFFBEB;
            color: #D97706;
            border: 1px solid #FEF3C7;
        }
        .timeline-desc {
            font-size: 13px;
            color: #334155;
            line-height: 1.5;
            margin-bottom: 6px;
        }
        .timeline-footer {
            font-size: 11px;
            color: #64748B;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top: 1px solid #F1F5F9;
            padding-top: 6px;
            margin-top: 6px;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 16px;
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
            padding: 9px 12px;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            font-size: 13px;
            color: #0F172A;
            background: #FFFFFF;
            outline: none;
            transition: border-color 0.15s ease;
        }
        .form-control:focus {
            border-color: #2563EB;
        }
        textarea.form-control {
            resize: vertical;
            min-height: 90px;
            font-family: inherit;
        }
        .type-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 16px;
        }
        .type-btn {
            border: 1px solid #E2E8F0;
            background: #FFFFFF;
            padding: 9px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            cursor: pointer;
            text-align: center;
            transition: all 0.15s ease;
        }
        .type-btn.active {
            background: #0F172A;
            color: #FFFFFF;
            border-color: #0F172A;
        }
        .privacy-notice {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 16px;
            font-size: 11px;
            color: #475569;
            line-height: 1.5;
        }
        .btn-submit {
            width: 100%;
            background: #0F172A;
            color: #FFFFFF;
            border: none;
            padding: 10px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-submit:hover {
            background: #1E293B;
        }

        /* Evidence Cards */
        .evidence-item {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            padding: 14px 16px;
            margin-bottom: 12px;
        }
        .evidence-item:last-child {
            margin-bottom: 0;
        }
        .evidence-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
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
            margin-bottom: 8px;
        }
        .masked-preview {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 4px;
            padding: 8px 10px;
            font-family: ui-monospace, SFMono-Regular, monospace;
            font-size: 11px;
            color: #334155;
            max-height: 100px;
            overflow-y: auto;
            white-space: pre-wrap;
        }
        .empty-placeholder {
            padding: 24px;
            text-align: center;
            color: #94A3B8;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <header class="navbar">
        <a href="{{ route('incidents.index') }}" class="nav-brand">
            <div class="brand-logo-mark">SP</div>
            <div>
                <h1 class="brand-title">SiGAP-PDP</h1>
                <p class="brand-desc">Personal Data Breach Compliance System</p>
            </div>
        </a>

        <div class="user-nav">
            @php
                $user = auth()->user();
                $roleClass = match($user->role->value) {
                    'DPO' => 'badge-dpo',
                    'IT_STAFF' => 'badge-it',
                    default => 'badge-mgmt',
                };
            @endphp
            <span class="role-badge {{ $roleClass }}">{{ $user->role->label() }}</span>
            <span style="font-size: 13px; font-weight: 600; color: #334155;">{{ $user->name }}</span>
            <form action="{{ route('logout') }}" method="POST" style="display: inline;">
                @csrf
                <button type="submit" class="btn-logout">Sign Out</button>
            </form>
        </div>
    </header>

    <main class="main-container">
        <a href="{{ route('incidents.index') }}" class="nav-back">
            &larr; Back to Incident Dashboard
        </a>

        @if (session('success'))
            <div class="alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert-error">
                <ul style="padding-left: 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Incident Master Header -->
        <div class="header-card">
            <div class="header-main">
                <div class="code-row">
                    <span class="code-pill">{{ $incident->code }}</span>
                    @php
                        $statusClass = match($incident->status->value) {
                            'NOTIFIABLE' => 'status-notifiable',
                            'UNDER_ASSESSMENT' => 'status-under_assessment',
                            'COMPLETED' => 'status-completed',
                            default => 'status-default',
                        };
                        $dotClass = match($incident->status->value) {
                            'NOTIFIABLE' => 'dot-red',
                            'UNDER_ASSESSMENT' => 'dot-blue',
                            'COMPLETED' => 'dot-green',
                            default => 'dot-gray',
                        };
                    @endphp
                    <div class="status-wrapper {{ $statusClass }}">
                        <span class="dot {{ $dotClass }}"></span>
                        <span>{{ $incident->status->label() }}</span>
                    </div>
                </div>

                <h2 class="header-title">{{ $incident->title }}</h2>

                <div class="header-sub">
                    <span><strong>System:</strong> {{ $incident->affected_system }}</span>
                    <span>&bull;</span>
                    <span><strong>Discovered:</strong> {{ $incident->discovered_at->format('M d, Y H:i') }}</span>
                    <span>&bull;</span>
                    <span><strong>Reported By:</strong> {{ $incident->creator->name ?? 'System' }}</span>
                </div>
            </div>

            <div class="deadline-card">
                <div class="deadline-title">Regulatory Deadline (UU PDP)</div>
                @if ($incident->deadline_at)
                    @if ($incident->isDeadlineOverdue())
                        <div class="deadline-val text-red">Overdue</div>
                        <div class="deadline-sub">Expired on {{ $incident->deadline_at->format('M d, H:i') }}</div>
                    @else
                        <div class="deadline-val {{ $incident->isDeadlineApproaching() ? 'text-red' : 'text-amber' }}">
                            {{ $incident->remainingHours() }} Hours Left
                        </div>
                        <div class="deadline-sub">Must notify regulator by {{ $incident->deadline_at->format('M d, H:i') }}</div>
                    @endif
                @else
                    <div class="deadline-val" style="color: #64748B;">Not Applicable</div>
                    <div class="deadline-sub">Countdown begins upon confirmed notification duty</div>
                @endif
            </div>
        </div>

        <div class="content-grid">
            <!-- Left Column: Details & Chronology Timeline -->
            <div>
                <!-- Incident Metadata -->
                <div class="panel-card">
                    <div class="panel-header">
                        <h3 class="panel-title">Incident Specifications & Scope</h3>
                        <span class="panel-badge">SRS 2.7 Verification</span>
                    </div>
                    <div class="panel-body">
                        <div class="meta-grid">
                            <div class="meta-item">
                                <span class="meta-label">Personal Data Involvement</span>
                                <span class="meta-value">
                                    @if ($incident->involves_personal_data->value === 'YES')
                                        <span style="color: #DC2626;">Yes, Personal Data Confirmed</span>
                                    @elseif ($incident->involves_personal_data->value === 'NO')
                                        <span style="color: #64748B;">No Personal Data Detected</span>
                                    @else
                                        <span style="color: #D97706;">Under Investigation</span>
                                    @endif
                                </span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Data Subject Impact</span>
                                <span class="meta-value">
                                    {{ number_format($incident->confirmed_affected ?? $incident->estimated_affected ?? 0) }} individuals
                                </span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Logged At</span>
                                <span class="meta-value">{{ $incident->created_at->format('M d, Y H:i:s') }}</span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Assessment Verifier</span>
                                <span class="meta-value">{{ $incident->confirmer->name ?? 'Awaiting DPO Review' }}</span>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="meta-label" style="margin-bottom: 6px; display: block;">Incident Description & Context</label>
                            <div class="desc-box">{{ $incident->description }}</div>
                        </div>
                    </div>
                </div>

                <!-- Incident Chronology Timeline (UC-05) -->
                <div class="panel-card">
                    <div class="panel-header">
                        <h3 class="panel-title">Incident Chronology & Investigation Timeline</h3>
                        <span class="panel-badge">{{ $incident->timelineEntries->count() }} Entries</span>
                    </div>
                    <div class="panel-body">
                        @if ($incident->timelineEntries->isEmpty())
                            <div class="empty-placeholder">
                                No timeline entries recorded. Upload evidence or logs to populate chronological milestones.
                            </div>
                        @else
                            <div class="timeline-list">
                                @foreach ($incident->timelineEntries as $entry)
                                    <div class="timeline-item">
                                        <div class="timeline-bullet {{ $entry->origin->value === 'AI' ? 'ai' : '' }}"></div>
                                        <div class="timeline-content">
                                            <div class="timeline-meta">
                                                <span class="timeline-time">{{ $entry->event_time->format('M d, Y - H:i:s') }}</span>
                                                <div class="timeline-badges">
                                                    @if ($entry->origin->value === 'AI')
                                                        <span class="tag-badge tag-ai">AI Assisted</span>
                                                    @else
                                                        <span class="tag-badge tag-manual">Manual</span>
                                                    @endif

                                                    @if ($entry->verification_status->value === 'VERIFIED')
                                                        <span class="tag-badge tag-verified">Verified</span>
                                                    @elseif ($entry->verification_status->value === 'REJECTED')
                                                        <span class="tag-badge tag-manual" style="color: #DC2626;">Rejected</span>
                                                    @else
                                                        <span class="tag-badge tag-pending">Pending Review</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <p class="timeline-desc">{{ $entry->description }}</p>

                                            <div class="timeline-footer">
                                                <span>Source: <strong>{{ $entry->source ?? 'Direct Report' }}</strong></span>
                                                <span>Recorded by {{ $entry->updater->name ?? 'System' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Right Column: Evidence Upload Form & Repository -->
            <div>
                <!-- Evidence Upload Form (UC-04) -->
                @if ($user->isDpo() || $user->isItStaff())
                    <div class="panel-card">
                        <div class="panel-header">
                            <h3 class="panel-title">Attach Digital Evidence</h3>
                            <span class="panel-badge">UC-04</span>
                        </div>
                        <div class="panel-body">
                            <form action="{{ route('incidents.evidence.store', $incident->id) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="type" id="evidence_type_input" value="LOG">

                                <label class="form-label">Select Evidence Mode</label>
                                <div class="type-selector">
                                    <button type="button" class="type-btn active" id="btn-type-log" onclick="switchEvidenceType('LOG')">
                                        Server Log File
                                    </button>
                                    <button type="button" class="type-btn" id="btn-type-narrative" onclick="switchEvidenceType('NARRATIVE')">
                                        Investigator Narrative
                                    </button>
                                </div>

                                <div id="input-container-log" class="form-group">
                                    <label class="form-label" for="evidence_file">Evidence Log / Dump File</label>
                                    <input type="file" name="evidence_file" id="evidence_file" class="form-control" accept=".log,.txt,.csv,.json,.pdf">
                                    <span style="font-size: 11px; color: #64748B; margin-top: 4px; display: block;">
                                        Supported: .log, .txt, .csv, .json, .pdf (Max: 10MB)
                                    </span>
                                </div>

                                <div id="input-container-narrative" class="form-group" style="display: none;">
                                    <label class="form-label" for="narrative_content">Investigation Observations & Notes</label>
                                    <textarea name="narrative_content" id="narrative_content" class="form-control" placeholder="Enter chronological findings, server anomaly analysis, or forensic observations..."></textarea>
                                </div>

                                <div class="privacy-notice">
                                    <strong>Automated PII Sanitization (NFR-18):</strong> Uploaded text is automatically masked (hiding email addresses and citizen ID numbers) before archival to comply with data privacy protection standards.
                                </div>

                                <button type="submit" class="btn-submit">
                                    Upload & Record Evidence
                                </button>
                            </form>
                        </div>
                    </div>
                @endif

                <!-- Attached Evidences Repository (Chain of Custody) -->
                <div class="panel-card">
                    <div class="panel-header">
                        <h3 class="panel-title">Digital Chain of Custody</h3>
                        <span class="panel-badge">{{ $incident->evidences->count() }} Files</span>
                    </div>
                    <div class="panel-body">
                        @if ($incident->evidences->isEmpty())
                            <div class="empty-placeholder">
                                No evidence files uploaded yet.
                            </div>
                        @else
                            @foreach ($incident->evidences as $evidence)
                                <div class="evidence-item">
                                    <div class="evidence-header">
                                        <span class="evidence-name">{{ $evidence->file_name }}</span>
                                        <span class="tag-badge tag-manual">{{ $evidence->type->label() }}</span>
                                    </div>

                                    <div class="evidence-sub">
                                        {{ number_format($evidence->size_bytes / 1024, 1) }} KB &bull; Uploaded by {{ $evidence->uploader->name ?? 'System' }} on {{ $evidence->uploaded_at->format('M d, H:i') }}
                                    </div>

                                    @if ($evidence->masked_content)
                                        <details>
                                            <summary style="font-size: 11px; font-weight: 600; color: #2563EB; cursor: pointer; margin-bottom: 6px;">
                                                View Sanitized Content (PII Masked)
                                            </summary>
                                            <div class="masked-preview">{{ Str::limit($evidence->masked_content, 500) }}</div>
                                        </details>
                                    @endif
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function switchEvidenceType(type) {
            document.getElementById('evidence_type_input').value = type;
            const logBtn = document.getElementById('btn-type-log');
            const narrativeBtn = document.getElementById('btn-type-narrative');
            const logContainer = document.getElementById('input-container-log');
            const narrativeContainer = document.getElementById('input-container-narrative');

            if (type === 'LOG') {
                logBtn.classList.add('active');
                narrativeBtn.classList.remove('active');
                logContainer.style.display = 'block';
                narrativeContainer.style.display = 'none';
            } else {
                narrativeBtn.classList.add('active');
                logBtn.classList.remove('active');
                narrativeContainer.style.display = 'block';
                logContainer.style.display = 'none';
            }
        }
    </script>
</body>
</html>
