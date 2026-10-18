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

        /* Assessment & Scoring Styles */
        .assessment-section {
            border-bottom: 1px solid #F1F5F9;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .assessment-section:last-child {
            border-bottom: none;
            padding-bottom: 0;
            margin-bottom: 0;
        }
        .section-subhead {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #475569;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .category-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-bottom: 16px;
        }
        .category-label-card {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            padding: 10px 12px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .category-label-card:hover {
            border-color: #CBD5E1;
            background: #F1F5F9;
        }
        .category-tier-high {
            font-size: 9px;
            font-weight: 700;
            color: #DC2626;
            background: #FEE2E2;
            border: 1px solid #FECACA;
            padding: 2px 6px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            display: inline-block;
            white-space: nowrap;
            flex-shrink: 0;
            line-height: 1.2;
        }
        .category-tier-medium,
        .category-tier-med {
            font-size: 9px;
            font-weight: 700;
            color: #D97706;
            background: #FEF3C7;
            border: 1px solid #FDE68A;
            padding: 2px 6px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            display: inline-block;
            white-space: nowrap;
            flex-shrink: 0;
            line-height: 1.2;
        }
        .category-tier-low {
            font-size: 9px;
            font-weight: 700;
            color: #475569;
            background: #F1F5F9;
            border: 1px solid #E2E8F0;
            padding: 2px 6px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            display: inline-block;
            white-space: nowrap;
            flex-shrink: 0;
            line-height: 1.2;
        }
        .score-result-grid {
            display: grid;
            grid-template-columns: 1fr 1.6fr;
            gap: 16px;
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 6px;
            padding: 16px;
            margin-bottom: 16px;
        }
        .score-display {
            text-align: center;
            border-right: 1px solid #E2E8F0;
            padding-right: 16px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .score-num {
            font-size: 32px;
            font-weight: 800;
            color: #0F172A;
            line-height: 1;
            margin-bottom: 6px;
        }
        .score-category-badge {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 3px 8px;
            border-radius: 4px;
            letter-spacing: 0.4px;
        }
        .badge-high {
            background: #FEE2E2;
            color: #DC2626;
            border: 1px solid #FECACA;
        }
        .badge-med {
            background: #FEF3C7;
            color: #D97706;
            border: 1px solid #FDE68A;
        }
        .badge-low {
            background: #F1F5F9;
            color: #475569;
            border: 1px solid #E2E8F0;
        }
        .decision-actions {
            display: flex;
            gap: 12px;
            margin-top: 14px;
        }
        .btn-approve {
            background: #059669;
            color: #FFFFFF;
            border: none;
            padding: 9px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-approve:hover {
            background: #047857;
        }
        .btn-override-toggle {
            background: #FFFFFF;
            color: #475569;
            border: 1px solid #CBD5E1;
            padding: 9px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-override-toggle:hover {
            background: #F8FAFC;
            color: #0F172A;
        }
        .override-box {
            background: #FFFBEB;
            border: 1px solid #FEF3C7;
            border-radius: 6px;
            padding: 16px;
            margin-top: 14px;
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
                        <h3 class="panel-title">Incident Details</h3>
                    </div>
                    <div class="panel-body">
                        <div class="meta-grid">
                            <div class="meta-item">
                                <span class="meta-label">Personal Data</span>
                                <span class="meta-value">
                                    @if ($incident->involves_personal_data->value === 'YES')
                                        <span style="color: #DC2626;">Yes, Confirmed</span>
                                    @elseif ($incident->involves_personal_data->value === 'NO')
                                        <span style="color: #64748B;">No Personal Data</span>
                                    @else
                                        <span style="color: #D97706;">Under Investigation</span>
                                    @endif
                                </span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Affected Individuals</span>
                                <span class="meta-value">
                                    {{ number_format($incident->confirmed_affected ?? $incident->estimated_affected ?? 0) }} individuals
                                </span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Reported At</span>
                                <span class="meta-value">{{ $incident->created_at->format('M d, Y H:i') }}</span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Assessed By</span>
                                <span class="meta-value">{{ $incident->confirmer->name ?? 'Pending Review' }}</span>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="meta-label" style="margin-bottom: 6px; display: block;">Description</label>
                            <div class="desc-box">{{ $incident->description }}</div>
                        </div>
                    </div>
                </div>

                <!-- Compliance Assessment Panel -->
                <div class="panel-card">
                    <div class="panel-header">
                        <h3 class="panel-title">Compliance Assessment</h3>
                    </div>
                    <div class="panel-body">
                        <!-- Step 1: Confirmed Affected Individuals -->
                        <div class="assessment-section">
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 14px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px;">
                                <div>
                                    <div style="font-size: 11px; font-weight: 600; color: #64748B; text-transform: uppercase;">Affected Individuals</div>
                                    <div style="font-size: 13px; font-weight: 700; color: #0F172A; margin-top: 2px;">
                                        @if (is_null($incident->confirmed_affected))
                                            <span style="color: #D97706;">Pending Confirmation (Est. {{ number_format($incident->estimated_affected ?? 0) }})</span>
                                        @else
                                            <span>{{ number_format($incident->confirmed_affected) }} individuals</span>
                                            @if ($incident->confirmed_affected >= 500)
                                                <span style="color: #DC2626; font-size: 11px; font-weight: 700; background: #FEE2E2; padding: 2px 6px; border-radius: 4px; margin-left: 6px;">&ge; 500 Threshold Met</span>
                                            @endif
                                        @endif
                                    </div>
                                </div>

                                @if ($user->isDpo())
                                    <button type="button" class="btn-override-toggle" onclick="toggleConfirmForm()" style="padding: 6px 12px; font-size: 11px;">
                                        {{ is_null($incident->confirmed_affected) ? 'Set Count' : 'Edit' }}
                                    </button>
                                @endif
                            </div>

                            @if ($user->isDpo())
                                <form id="form-confirm-affected" action="{{ route('incidents.confirm-affected', $incident->id) }}" method="POST" style="margin-top: 12px; display: {{ is_null($incident->confirmed_affected) ? 'block' : 'none' }}; border-top: 1px solid #E2E8F0; padding-top: 12px;">
                                    @csrf
                                    <div style="display: grid; grid-template-columns: 1fr 1.3fr auto; gap: 10px; align-items: flex-end;">
                                        <div>
                                            <label class="form-label" for="confirmed_affected" style="margin-bottom: 4px;">Verified Count</label>
                                            <input type="number" name="confirmed_affected" id="confirmed_affected" class="form-control" min="0" value="{{ $incident->confirmed_affected ?? $incident->estimated_affected ?? 0 }}" required>
                                        </div>
                                        <div>
                                            <label class="form-label" for="involves_personal_data" style="margin-bottom: 4px;">Personal Data Status</label>
                                            <select name="involves_personal_data" id="involves_personal_data" class="form-control">
                                                <option value="YES" {{ ($incident->involves_personal_data->value === 'YES' || ($incident->confirmed_affected ?? 0) > 0) ? 'selected' : '' }}>Yes, Confirmed</option>
                                                <option value="NO" {{ $incident->involves_personal_data->value === 'NO' ? 'selected' : '' }}>No Personal Data</option>
                                                <option value="UNSURE" {{ $incident->involves_personal_data->value === 'UNSURE' ? 'selected' : '' }}>Under Investigation</option>
                                            </select>
                                        </div>
                                        <div>
                                            <button type="submit" class="btn-submit" style="width: auto; padding: 9px 16px; white-space: nowrap;">Save</button>
                                        </div>
                                    </div>
                                </form>
                            @endif
                        </div>

                        <!-- Step 2: Sensitive Data Categories & Assessment Execution -->
                        <div class="assessment-section">
                            <div class="section-subhead">
                                <span>Compromised Data Categories</span>
                            </div>

                            @if (is_null($incident->confirmed_affected))
                                <div style="font-size: 12px; color: #64748B; background: #FFFBEB; border: 1px solid #FEF3C7; padding: 10px 14px; border-radius: 6px;">
                                    Please set the number of affected individuals above to run the assessment.
                                </div>
                            @elseif ($user->isDpo())
                                <form action="{{ route('incidents.assessments.store', $incident->id) }}" method="POST">
                                    @csrf
                                    <div class="category-grid">
                                        @foreach ($dataCategories as $key => $category)
                                            <label class="category-label-card">
                                                <input type="checkbox" name="data_categories[]" value="{{ $key }}" style="margin-top: 2px; flex-shrink: 0;"
                                                    {{ ($incident->latestAssessment && in_array($category['name'], $incident->latestAssessment->data_considered ?? [])) ? 'checked' : '' }}>
                                                <div style="flex: 1; display: flex; align-items: flex-start; justify-content: space-between; gap: 10px;">
                                                    <span style="font-size: 12px; font-weight: 600; color: #0F172A; line-height: 1.4;">{{ $category['name'] }}</span>
                                                    <span class="category-tier-{{ strtolower($category['tier']) }}">{{ $category['tier'] }}</span>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>

                                    <button type="submit" class="btn-submit" style="background: #2563EB;">
                                        {{ $incident->latestAssessment ? 'Re-run Assessment' : 'Run Assessment' }}
                                    </button>
                                </form>
                            @else
                                <div style="font-size: 12px; color: #64748B;">
                                    Assessment execution is restricted to the Data Protection Officer (DPO).
                                </div>
                            @endif
                        </div>

                        <!-- Step 3: Assessment Results & DPO Decision -->
                        @if ($incident->latestAssessment)
                            @php
                                $assessment = $incident->latestAssessment;
                                $scoreBadgeClass = match($assessment->harm_category?->value) {
                                    'HIGH' => 'badge-high',
                                    'MEDIUM' => 'badge-med',
                                    default => 'badge-low',
                                };
                            @endphp
                            <div class="assessment-section">
                                <div class="section-subhead">
                                    <span>Assessment Result</span>
                                </div>

                                <div class="score-result-grid">
                                    <div class="score-display">
                                        <div class="score-num">{{ number_format($assessment->harm_score, 2) }}</div>
                                        <span class="score-category-badge {{ $scoreBadgeClass }}">
                                            {{ $assessment->harm_category?->label() ?? 'Low Risk' }}
                                        </span>
                                    </div>

                                    <div>
                                        <div style="font-size: 11px; font-weight: 600; color: #64748B; text-transform: uppercase; margin-bottom: 4px;">
                                            Recommendation
                                        </div>
                                        <div style="margin-bottom: 8px;">
                                            @if ($assessment->notifiable_status === 'NOTIFIABLE')
                                                <span class="status-wrapper status-notifiable" style="font-size: 12px;">
                                                    <span class="dot dot-red"></span>
                                                    Notifiable (Mandatory Reporting)
                                                </span>
                                            @else
                                                <span class="status-wrapper status-completed" style="font-size: 12px;">
                                                    <span class="dot dot-green"></span>
                                                    Not Notifiable (Internal Containment)
                                                </span>
                                            @endif
                                        </div>

                                        <div style="font-size: 11px; color: #64748B;">
                                            Significant Harm: <strong>{{ $assessment->recommended_significant_harm ? 'Indicated' : 'Not Indicated' }}</strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Evaluation Rationale</label>
                                    <div class="desc-box" style="font-family: ui-monospace, SFMono-Regular, monospace; font-size: 11px; line-height: 1.5;">{{ $assessment->ai_reasoning }}</div>
                                </div>

                                <!-- Decision Status or Action Form -->
                                @if ($assessment->isDecided())
                                    <div style="background: #F0FDF4; border: 1px solid #DCFCE7; border-radius: 6px; padding: 12px 14px; margin-top: 12px;">
                                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px;">
                                            <span style="font-size: 12px; font-weight: 700; color: #166534;">
                                                Final Decision: {{ $incident->status->label() }}
                                            </span>
                                            <span class="tag-badge tag-verified">
                                                {{ $assessment->decision?->label() ?? 'Approved' }}
                                            </span>
                                        </div>
                                        <div style="font-size: 11px; color: #166534;">
                                            Decided by {{ $assessment->decidedBy->name ?? 'DPO' }} on {{ $assessment->decided_at?->format('M d, Y H:i') }}.
                                        </div>
                                        @if ($assessment->isOverridden())
                                            <div style="margin-top: 6px; font-size: 11px; color: #9A3412; background: #FFEDD5; padding: 6px 8px; border-radius: 4px;">
                                                <strong>Override Reason:</strong> {{ $assessment->override_reason }}
                                            </div>
                                        @endif
                                    </div>
                                @elseif ($user->isDpo())
                                    <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 6px; padding: 14px; margin-top: 12px;">
                                        <div class="decision-actions" style="margin-top: 0;">
                                            <!-- Approve Button Form -->
                                            <form action="{{ route('incidents.assessments.decide', ['id' => $incident->id, 'assessmentId' => $assessment->id]) }}" method="POST" onsubmit="return confirm('Confirm approval of system recommendation as {{ $assessment->notifiable_status }}?');">
                                                @csrf
                                                <input type="hidden" name="decision" value="APPROVED">
                                                <button type="submit" class="btn-approve">
                                                    &check; Approve Recommendation
                                                </button>
                                            </form>

                                            <!-- Override Toggle Button -->
                                            <button type="button" class="btn-override-toggle" onclick="toggleOverrideBox()">
                                                &plusmn; Override
                                            </button>
                                        </div>

                                        <!-- Override Form Box -->
                                        <form id="override-form" action="{{ route('incidents.assessments.decide', ['id' => $incident->id, 'assessmentId' => $assessment->id]) }}" method="POST" class="override-box" style="display: none;">
                                            @csrf
                                            <input type="hidden" name="decision" value="OVERRIDDEN">

                                            <div class="form-group">
                                                <label class="form-label" for="final_notifiable_status">Select Final Status</label>
                                                <select name="final_notifiable_status" id="final_notifiable_status" class="form-control" required>
                                                    <option value="NOTIFIABLE" {{ $assessment->notifiable_status === 'NOT_NOTIFIABLE' ? 'selected' : '' }}>
                                                        NOTIFIABLE (Trigger 72h Notification Deadline)
                                                    </option>
                                                    <option value="NOT_NOTIFIABLE" {{ $assessment->notifiable_status === 'NOTIFIABLE' ? 'selected' : '' }}>
                                                        NOT NOTIFIABLE (Internal Containment)
                                                    </option>
                                                </select>
                                            </div>

                                            <div class="form-group">
                                                <label style="display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 600; color: #334155; cursor: pointer;">
                                                    <input type="checkbox" name="final_significant_harm" value="1" {{ $assessment->recommended_significant_harm ? 'checked' : '' }}>
                                                    Affirm Significant Harm to Individuals
                                                </label>
                                            </div>

                                            <div class="form-group">
                                                <label class="form-label" for="override_reason">Justification for Override</label>
                                                <textarea name="override_reason" id="override_reason" class="form-control" placeholder="Provide reason for overriding recommendation..." required></textarea>
                                            </div>

                                            <button type="submit" class="btn-submit" style="background: #D97706;">
                                                Submit Override
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Incident Chronology Timeline -->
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
                <!-- Evidence Upload Form -->
                @if ($user->isDpo() || $user->isItStaff())
                    <div class="panel-card">
                        <div class="panel-header">
                            <h3 class="panel-title">Attach Evidence</h3>
                        </div>
                        <div class="panel-body">
                            <form action="{{ route('incidents.evidence.store', $incident->id) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="type" id="evidence_type_input" value="LOG">

                                <label class="form-label">Evidence Type</label>
                                <div class="type-selector">
                                    <button type="button" class="type-btn active" id="btn-type-log" onclick="switchEvidenceType('LOG')">
                                        Server Log File
                                    </button>
                                    <button type="button" class="type-btn" id="btn-type-narrative" onclick="switchEvidenceType('NARRATIVE')">
                                        Investigator Notes
                                    </button>
                                </div>

                                <div id="input-container-log" class="form-group">
                                    <label class="form-label" for="evidence_file">Evidence File</label>
                                    <input type="file" name="evidence_file" id="evidence_file" class="form-control" accept=".log,.txt,.csv,.json,.pdf">
                                    <span style="font-size: 11px; color: #64748B; margin-top: 4px; display: block;">
                                        Supported: .log, .txt, .csv, .json, .pdf (Max: 10MB)
                                    </span>
                                </div>

                                <div id="input-container-narrative" class="form-group" style="display: none;">
                                    <label class="form-label" for="narrative_content">Investigation Notes</label>
                                    <textarea name="narrative_content" id="narrative_content" class="form-control" placeholder="Enter findings, server anomaly analysis, or observations..."></textarea>
                                </div>

                                <div class="privacy-notice">
                                    <strong>Privacy Protection:</strong> Sensitive identifiers (emails, phone numbers, citizen IDs) are masked automatically before saving.
                                </div>

                                <button type="submit" class="btn-submit">
                                    Upload & Record Evidence
                                </button>
                            </form>
                        </div>
                    </div>
                @endif

                <!-- Attached Evidences Repository -->
                <div class="panel-card">
                    <div class="panel-header">
                        <h3 class="panel-title">Attached Evidence</h3>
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

        function toggleConfirmForm() {
            const form = document.getElementById('form-confirm-affected');
            if (form) {
                form.style.display = form.style.display === 'none' ? 'block' : 'none';
            }
        }

        function toggleOverrideBox() {
            const box = document.getElementById('override-form');
            if (box) {
                box.style.display = box.style.display === 'none' ? 'block' : 'none';
            }
        }
    </script>
</body>
</html>
