<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2328;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
                    <tr>
                        <td style="background:#104281;padding:18px 24px;">
                            <div style="font-size:11px;letter-spacing:.5px;text-transform:uppercase;color:#c9d6e8;">Universidad Católica Sedes Sapientiae</div>
                            <div style="font-size:17px;font-weight:bold;color:#ffffff;margin-top:2px;">Monitoreo de Aulas Digitales</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;font-size:14px;line-height:1.6;">
                            {!! nl2br(e($bodyText)) !!}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:14px 24px;border-top:1px solid #e5e7eb;font-size:11px;color:#6b7280;">
                            Se adjunta el informe en PDF. Este mensaje fue enviado por {{ $fromName }} desde el Sistema de Monitoreo de Aulas Digitales.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
