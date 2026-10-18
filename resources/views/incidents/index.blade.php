<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incident Compliance Dashboard - SiGAP-PDP</title>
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 32px 24px 64px 24px;
        }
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
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 16px 20px;
        }
        .stat-label {
            font-size: 12px;
            font-weight: 600;
            color: #64748B;
        }
        .stat-number {
            font-size: 28px;
            font-weight: 800;
            color: #0F172A;
            margin-top: 6px;
            letter-spacing: -0.5px;
        }
        .stat-sub {
            font-size: 11px;
            color: #94A3B8;
            margin-top: 2px;
        }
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
            color: #64748B;
            font-weight: 500;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13px;
        }
        th {
            background: #F8FAFC;
            padding: 10px 20px;
            font-weight: 600;
            color: #64748B;
            border-bottom: 1px solid #E2E8F0;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        td {
            padding: 14px 20px;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: middle;
        }
        tr:last-child td {
            border-bottom: none;
        }
        tr:hover td {
            background: #FAFAFA;
        }
        .code-pill {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 600;
            font-size: 12px;
            color: #334155;
            background: #F1F5F9;
            padding: 2px 6px;
            border-radius: 4px;
            border: 1px solid #E2E8F0;
            text-decoration: none;
            display: inline-block;
            transition: all 0.15s ease;
        }
        .code-pill:hover {
            background: #E2E8F0;
            color: #0F172A;
            border-color: #CBD5E1;
        }
        .action-link {
            font-size: 12px;
            font-weight: 600;
            color: #2563EB;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .action-link:hover {
            color: #1D4ED8;
            text-decoration: underline;
        }
        .incident-title {
            font-weight: 600;
            color: #0F172A;
            font-size: 13px;
        }
        .incident-system {
            font-size: 12px;
            color: #64748B;
            margin-top: 2px;
        }
        .status-wrapper {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 600;
        }
        .dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
        }
        .dot-red { background-color: #EF4444; }
        .dot-amber { background-color: #F59E0B; }
        .dot-blue { background-color: #3B82F6; }
        .dot-green { background-color: #10B981; }
        .dot-gray { background-color: #94A3B8; }

        .text-red { color: #DC2626; }
        .text-amber { color: #D97706; }
        .text-blue { color: #2563EB; }
        .text-green { color: #059669; }
        .text-gray { color: #475569; }

        .alert-success {
            background: #F0FDF4;
            border: 1px solid #BBF7D0;
            color: #166534;
            padding: 10px 16px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        .empty-state {
            padding: 40px;
            text-align: center;
            color: #94A3B8;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <!-- Top Navigation -->
    <header class="navbar">
        <div class="nav-brand">
            <div class="brand-logo-mark">SP</div>
            <div>
                <h1 class="brand-title">SiGAP-PDP</h1>
                <p class="brand-desc">Personal Data Breach Notification & Compliance System</p>
            </div>
        </div>

        <div class="user-nav">
            <div>
                <span style="font-weight: 600; font-size: 13px; color: #0F172A; margin-right: 8px;">{{ $user->name }}</span>
                @if ($user->isDpo())
                    <span class="role-badge badge-dpo">DPO</span>
                @elseif ($user->isItStaff())
                    <span class="role-badge badge-it">IT Staff</span>
                @else
                    <span class="role-badge badge-mgmt">Management</span>
                @endif
            </div>
            <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                @csrf
                <button type="submit" class="btn-logout">Sign Out</button>
            </form>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-container">
        @if (session('success'))
            <div class="alert-success">
                {{ session('success') }}
            </div>
        @endif

        <div class="page-header">
            <div>
                <h2 class="page-title">Incident Compliance Overview</h2>
                <p class="page-subtitle">Tracking personal data breach investigations and 72-hour regulatory notification deadlines</p>
            </div>

            @if ($user->isDpo() || $user->isItStaff())
                <a href="{{ route('incidents.create') }}" class="btn-primary">
                    + Report Incident
                </a>
            @endif
        </div>

        <!-- Metric Stat Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Notifiable (72h Deadline)</div>
                <div class="stat-number text-red">{{ $stats['notifiable'] }}</div>
                <div class="stat-sub">Mandatory reporting to regulator</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Under Assessment</div>
                <div class="stat-number text-blue">{{ $stats['under_assessment'] }}</div>
                <div class="stat-sub">Evidence collection & risk evaluation</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Awaiting DPO Decision</div>
                <div class="stat-number text-amber">{{ $stats['awaiting_decision'] }}</div>
                <div class="stat-sub">AI recommendation ready for review</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Completed</div>
                <div class="stat-number text-green">{{ $stats['completed'] }}</div>
                <div class="stat-sub">Official notification report finalized</div>
            </div>
        </div>

        <!-- Incident Table -->
        <div class="table-card">
            <div class="table-header">
                <h3 class="table-title">Active Incident Registry</h3>
                <span class="table-badge">{{ $incidents->total() }} Logged Incidents</span>
            </div>

            @if ($incidents->isEmpty())
                <div class="empty-state">
                    No incidents recorded yet. Click "Report Incident" to log the initial record.
                </div>
            @else
                <table>
                    <thead>
                        <tr>
                            <th>Incident Code</th>
                            <th>Title & Affected System</th>
                            <th>Personal Data</th>
                            <th>Compliance Status</th>
                            <th>Notification Deadline</th>
                            <th>Reported By</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($incidents as $incident)
                            <tr>
                                <td>
                                    <a href="{{ route('incidents.show', $incident->id) }}" class="code-pill">
                                        {{ $incident->code }}
                                    </a>
                                </td>
                                <td>
                                    <a href="{{ route('incidents.show', $incident->id) }}" style="text-decoration: none; display: block;">
                                        <div class="incident-title">{{ $incident->title }}</div>
                                        <div class="incident-system">{{ $incident->affected_system }}</div>
                                    </a>
                                </td>
                                <td>
                                    @if ($incident->involves_personal_data->value === 'YES')
                                        <span class="text-red" style="font-weight: 600;">
                                             Yes ({{ number_format($incident->confirmed_affected ?? $incident->estimated_affected ?? 0) }} individuals)
                                        </span>
                                    @elseif ($incident->involves_personal_data->value === 'NO')
                                        <span class="text-gray">No Personal Data</span>
                                    @else
                                        <span class="text-amber" style="font-weight: 500;">Under Investigation</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($incident->status->value === 'NOTIFIABLE')
                                        <div class="status-wrapper text-red">
                                            <span class="dot dot-red"></span>
                                            <span>Notifiable</span>
                                        </div>
                                    @elseif ($incident->status->value === 'UNDER_ASSESSMENT')
                                        <div class="status-wrapper text-blue">
                                            <span class="dot dot-blue"></span>
                                            <span>Under Assessment</span>
                                        </div>
                                    @elseif ($incident->status->value === 'COMPLETED')
                                        <div class="status-wrapper text-green">
                                            <span class="dot dot-green"></span>
                                            <span>Completed</span>
                                        </div>
                                    @else
                                        <div class="status-wrapper text-gray">
                                            <span class="dot dot-gray"></span>
                                            <span>{{ $incident->status->label() }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if ($incident->deadline_at)
                                        @if ($incident->isDeadlineOverdue())
                                            <span class="text-red" style="font-weight: 600;">Overdue</span>
                                        @else
                                            <span class="{{ $incident->isDeadlineApproaching() ? 'text-red' : 'text-amber' }}" style="font-weight: 600;">
                                                {{ $incident->remainingHours() }}h Remaining
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-gray">-</span>
                                    @endif
                                </td>
                                <td>
                                    <span style="color: #475569; font-weight: 500;">{{ $incident->creator->name ?? 'System' }}</span>
                                </td>
                                <td style="text-align: right;">
                                    <a href="{{ route('incidents.show', $incident->id) }}" class="action-link">
                                        Details &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </main>
</body>
</html>
