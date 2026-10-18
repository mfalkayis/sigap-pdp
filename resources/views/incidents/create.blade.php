<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report New Incident - SiGAP-PDP</title>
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
        }
        .nav-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: inherit;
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
        }
        .brand-title { font-size: 16px; font-weight: 800; }
        .container {
            max-width: 760px;
            margin: 32px auto 64px auto;
            padding: 0 24px;
        }
        .card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 32px;
        }
        .card-header {
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid #F1F5F9;
        }
        .card-title {
            font-size: 18px;
            font-weight: 800;
            color: #0F172A;
            letter-spacing: -0.3px;
        }
        .card-desc {
            font-size: 13px;
            color: #64748B;
            margin-top: 4px;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }
        .form-input, .form-select, .form-textarea {
            width: 100%;
            padding: 9px 12px;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            font-size: 13px;
            color: #0F172A;
            outline: none;
            transition: border-color 0.15s ease;
        }
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            border-color: #0F172A;
        }
        .form-textarea {
            resize: vertical;
            min-height: 90px;
        }
        .btn-submit {
            background: #0F172A;
            color: #FFFFFF;
            border: none;
            padding: 9px 18px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-submit:hover {
            background: #1E293B;
        }
        .btn-cancel {
            background: transparent;
            color: #475569;
            text-decoration: none;
            padding: 9px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            margin-left: 8px;
            border: 1px solid #CBD5E1;
            transition: all 0.15s ease;
        }
        .btn-cancel:hover {
            background: #F8FAFC;
            color: #0F172A;
        }
        .alert-error {
            background: #FEF2F2;
            border: 1px solid #FEE2E2;
            color: #DC2626;
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <header class="navbar">
        <a href="{{ route('incidents.index') }}" class="nav-brand">
            <div class="brand-logo-mark">SP</div>
            <div>
                <span class="brand-title">SiGAP-PDP</span>
            </div>
        </a>
        <a href="{{ route('incidents.index') }}" class="btn-cancel" style="margin-left: 0; font-size: 12px;">Back to Overview</a>
    </header>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Report New Incident (UC-03)</h2>
                <p class="card-desc">Log initial breach or security anomaly details to initiate assessment and compliance workflows</p>
            </div>

            @if ($errors->any())
                <div class="alert-error">
                    @foreach ($errors->all() as $error)
                        <div>- {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('incidents.store') }}">
                @csrf
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="code">Incident Code (Auto)</label>
                        <input class="form-input" type="text" id="code" value="{{ $nextCode }}" readonly style="background: #F8FAFC; color: #64748B; font-weight: 600;">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="discovered_at">Discovered Date & Time *</label>
                        <input class="form-input" type="datetime-local" id="discovered_at" name="discovered_at" value="{{ old('discovered_at', now()->format('Y-m-d\TH:i')) }}" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="title">Incident Title *</label>
                    <input class="form-input" type="text" id="title" name="title" value="{{ old('title') }}" placeholder="e.g., Unauthorized Access to Customer Production Database" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="affected_system">Affected System / Application *</label>
                    <input class="form-input" type="text" id="affected_system" name="affected_system" value="{{ old('affected_system') }}" placeholder="e.g., MySQL Database Cluster / Auth API Gateway" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="involves_personal_data">Personal Data Involvement *</label>
                        <select class="form-select" id="involves_personal_data" name="involves_personal_data" required>
                            <option value="UNSURE" {{ old('involves_personal_data') === 'UNSURE' ? 'selected' : '' }}>Unsure (Under Investigation)</option>
                            <option value="YES" {{ old('involves_personal_data') === 'YES' ? 'selected' : '' }}>Yes, Involves Personal Data</option>
                            <option value="NO" {{ old('involves_personal_data') === 'NO' ? 'selected' : '' }}>No (Standard Security Event)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="estimated_affected">Estimated Affected Individuals</label>
                        <input class="form-input" type="number" id="estimated_affected" name="estimated_affected" value="{{ old('estimated_affected') }}" placeholder="Leave blank if unknown" min="0">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="description">Incident Chronology & Initial Details *</label>
                    <textarea class="form-textarea" id="description" name="description" placeholder="Briefly describe how the breach or anomaly was first discovered..." required>{{ old('description') }}</textarea>
                </div>

                <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid #F1F5F9;">
                    <button type="submit" class="btn-submit">Submit Incident</button>
                    <a href="{{ route('incidents.index') }}" class="btn-cancel">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
