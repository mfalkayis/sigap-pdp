<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Receipt — SiGAP-PDP</title>
</head>
<body style="margin:0;padding:0;background:#F8FAFC;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#0F172A;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:10px;overflow:hidden;">
                    <tr>
                        <td style="background:#0F172A;color:#FFFFFF;padding:20px 28px;">
                            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:#86EFAC;">Payment Confirmed</div>
                            <div style="font-size:18px;font-weight:800;margin-top:4px;">SiGAP-PDP Premium Pass Receipt</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:26px 28px;">
                            <p style="margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#334155;">
                                Hi {{ $dpo->name }},<br>
                                Thank you! Your payment has been verified and your workspace now has <strong>Premium (Unlimited)</strong> access active.
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0" style="background:#F8FAFC;border:1px solid #E2E8F0;border-radius:8px;margin-bottom:22px;">
                                <tr>
                                    <td style="padding:16px 18px;font-size:13px;line-height:1.8;color:#1E293B;">
                                        <div><strong>Order ID:</strong> <span style="font-family:ui-monospace,monospace;">{{ $transaction->order_id }}</span></div>
                                        <div><strong>Amount Paid:</strong> IDR {{ number_format($transaction->amount, 0, '.', ',') }}</div>
                                        <div><strong>Payment Method:</strong> {{ strtoupper(str_replace('_', ' ', $transaction->payment_type ?: 'Midtrans')) }}</div>
                                        <div><strong>Paid At:</strong> {{ $transaction->paid_at?->format('d M Y, H:i T') }}</div>
                                        <div><strong>Premium Active Until:</strong> {{ $subscription->ends_at?->format('d M Y, H:i T') }}</div>
                                    </td>
                                </tr>
                            </table>

                            <div style="text-align:center;margin-bottom:16px;">
                                <a href="{{ $billingUrl }}" style="display:inline-block;background:#2563EB;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:700;padding:11px 22px;border-radius:6px;">
                                    View Billing &amp; Invoices
                                </a>
                            </div>

                            <p style="margin:0;font-size:12px;color:#64748B;">
                                This is an automated receipt from SiGAP-PDP. No recurring auto-charge is attached to this 30-day pass.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
