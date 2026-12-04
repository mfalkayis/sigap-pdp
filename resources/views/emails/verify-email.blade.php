<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Verify Your Email — SiGAP-PDP</title>
</head>
<body style="margin:0;padding:0;background:#F8FAFC;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#0F172A;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:540px;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:10px;overflow:hidden;">
                    <tr>
                        <td style="background:#0F172A;color:#FFFFFF;padding:20px 28px;">
                            <div style="font-size:18px;font-weight:800;letter-spacing:-0.02em;">SiGAP-PDP</div>
                            <div style="font-size:12px;color:#CBD5E1;margin-top:2px;">Data Breach Compliance Workspace</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 12px 0;font-size:20px;font-weight:700;color:#0F172A;">Verify your email address</h1>
                            <p style="margin:0 0 20px 0;font-size:14px;line-height:1.6;color:#475569;">
                                Hi {{ $user->name }},<br>
                                Enter the 6-digit verification code below on the verification screen, or click the button to activate your DPO workspace immediately.
                            </p>

                            <div style="background:#F1F5F9;border:1px solid #CBD5E1;border-radius:8px;padding:18px;text-align:center;margin-bottom:22px;">
                                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#64748B;margin-bottom:6px;">Verification Code (Valid 15 Minutes)</div>
                                <div style="font-size:32px;font-weight:800;letter-spacing:8px;font-family:ui-monospace,SFMono-Regular,monospace;color:#0F172A;">{{ $code }}</div>
                            </div>

                            <div style="text-align:center;margin-bottom:22px;">
                                <a href="{{ $verificationUrl }}" style="display:inline-block;background:#2563EB;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:700;padding:12px 24px;border-radius:6px;">
                                    Verify Email Address
                                </a>
                            </div>

                            <p style="margin:0;font-size:12px;line-height:1.5;color:#64748B;">
                                If you did not create a SiGAP-PDP account, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
