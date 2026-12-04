<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Subscription Reminder — SiGAP-PDP</title>
</head>
<body style="margin:0;padding:0;background:#F8FAFC;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#0F172A;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:540px;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:10px;overflow:hidden;">
                    <tr>
                        <td style="background:#0F172A;color:#FFFFFF;padding:18px 28px;">
                            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#93C5FD;">SiGAP-PDP Billing</div>
                            <div style="font-size:18px;font-weight:800;margin-top:4px;">{{ $type->label() }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:26px 28px;">
                            <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;color:#334155;">
                                Hi {{ $dpo->name }},<br>
                                Your workspace Premium Pass is active until <strong>{{ $subscription->ends_at?->format('d M Y, H:i T') }}</strong>. Renew anytime to keep unlimited active investigations, unlimited team accounts, and AI drafting unlocked.
                            </p>
                            <div style="text-align:center;margin:22px 0;">
                                <a href="{{ $billingUrl }}" style="display:inline-block;background:#2563EB;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:700;padding:11px 22px;border-radius:6px;">
                                    Manage Subscription
                                </a>
                            </div>
                            <p style="margin:0;font-size:12px;color:#64748B;">
                                No incident data or reports are ever deleted if a Premium Pass expires.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
