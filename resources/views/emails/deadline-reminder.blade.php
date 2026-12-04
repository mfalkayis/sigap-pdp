<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>72-Hour Deadline Alert — SiGAP-PDP</title>
</head>
<body style="margin:0;padding:0;background:#F8FAFC;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#0F172A;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:10px;overflow:hidden;">
                    <tr>
                        <td style="background:#991B1B;color:#FFFFFF;padding:18px 28px;">
                            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;opacity:0.9;">SiGAP-PDP Compliance Reminder</div>
                            <div style="font-size:18px;font-weight:800;margin-top:4px;">{{ $type->label() }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:26px 28px;">
                            <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;color:#334155;">
                                Hi {{ $dpo->name }},<br>
                                This is an automated statutory notification reminder for an active Notifiable data breach incident in your workspace.
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0" style="background:#FEF2F2;border:1px solid #FECACA;border-radius:8px;margin-bottom:22px;">
                                <tr>
                                    <td style="padding:16px 18px;font-size:13px;line-height:1.7;color:#7F1D1D;">
                                        <div><strong>Incident Code:</strong> {{ $incident->code }}</div>
                                        <div><strong>Title:</strong> {{ $incident->title }}</div>
                                        <div><strong>72-Hour Statutory Deadline:</strong> {{ $incident->deadline_at?->format('d M Y, H:i T') }}</div>
                                    </td>
                                </tr>
                            </table>

                            <div style="text-align:center;margin-bottom:18px;">
                                <a href="{{ $incidentUrl }}" style="display:inline-block;background:#0F172A;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:700;padding:11px 22px;border-radius:6px;">
                                    Open Incident Workspace
                                </a>
                            </div>

                            <p style="margin:0;font-size:12px;color:#64748B;">
                                Finalize your PDPC notification report and record the external submission reference to close this incident.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
