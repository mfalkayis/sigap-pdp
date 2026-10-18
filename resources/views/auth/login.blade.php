<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - SiGAP-PDP</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .login-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 36px 32px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
        }
        .brand-header {
            text-align: center;
            margin-bottom: 28px;
        }
        .brand-logo-mark {
            width: 40px;
            height: 40px;
            background: #0F172A;
            color: #FFFFFF;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            font-weight: 800;
            margin-bottom: 12px;
        }
        .brand-title {
            font-size: 20px;
            font-weight: 800;
            color: #0F172A;
            letter-spacing: -0.4px;
        }
        .brand-subtitle {
            font-size: 12px;
            color: #64748B;
            margin-top: 4px;
            line-height: 1.4;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }
        .form-input {
            width: 100%;
            padding: 10px 14px;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            color: #0F172A;
            font-size: 13px;
            outline: none;
            transition: border-color 0.15s ease;
        }
        .form-input:focus {
            border-color: #0F172A;
        }
        .btn-submit {
            width: 100%;
            padding: 10px;
            background: #0F172A;
            border: none;
            border-radius: 6px;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease;
            margin-top: 6px;
        }
        .btn-submit:hover {
            background: #1E293B;
        }
        .alert-error {
            background: #FEF2F2;
            border: 1px solid #FEE2E2;
            color: #DC2626;
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 12px;
            margin-bottom: 18px;
        }
        .quick-accounts {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #F1F5F9;
        }
        .quick-title {
            font-size: 11px;
            font-weight: 600;
            color: #64748B;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 10px;
            text-align: center;
        }
        .role-chips {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
        }
        .chip {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            color: #475569;
            padding: 7px 4px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-align: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .chip:hover {
            background: #F1F5F9;
            color: #0F172A;
            border-color: #CBD5E1;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="brand-header">
            <div class="brand-logo-mark">SP</div>
            <h1 class="brand-title">SiGAP-PDP</h1>
            <p class="brand-subtitle">Personal Data Breach Notification & Compliance Platform</p>
        </div>

        @if ($errors->any())
            <div class="alert-error">
                @foreach ($errors->all() as $error)
                    <div>- {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input class="form-input" type="email" id="email" name="email" value="{{ old('email', 'dpo@sigap.test') }}" required autofocus autocomplete="username">
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input class="form-input" type="password" id="password" name="password" value="password123" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn-submit">
                Sign In
            </button>
        </form>

        <div class="quick-accounts">
            <div class="quick-title">Quick Demo Login (RBAC)</div>
            <div class="role-chips">
                <button type="button" class="chip" onclick="fillAccount('dpo@sigap.test')">
                    DPO
                </button>
                <button type="button" class="chip" onclick="fillAccount('itstaff@sigap.test')">
                    IT Staff
                </button>
                <button type="button" class="chip" onclick="fillAccount('management@sigap.test')">
                    Management
                </button>
            </div>
        </div>
    </div>

    <script>
        function fillAccount(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password123';
        }
    </script>
</body>
</html>
