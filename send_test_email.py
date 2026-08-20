import smtplib
import socket
from email.mime.text import MIMEText
from email.mime.multipart import MIMEMultipart
from email.utils import formatdate, make_msgid

recipient = 'mohammed.saluji24@sakec.ac.in'
subject = 'Daily Delivery Operations Report - 20 Aug 2026'

msg = MIMEMultipart('alternative')
msg['Subject'] = subject
msg['From'] = 'Delivery Operations Tracker <tracker@delivery-tracker.com>'
msg['To'] = recipient
msg['Date'] = formatdate(localtime=True)
msg['Message-ID'] = make_msgid(domain='delivery-tracker.com')

html_content = f"""<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{subject}</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 20px;">
    <div style="max-width: 700px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
        <div style="border-bottom: 2px solid #2563eb; padding-bottom: 15px; margin-bottom: 25px;">
            <h1 style="margin: 0; color: #0f172a; font-size: 22px;">Daily Delivery Operations Report</h1>
            <div style="font-size: 14px; color: #64748b; margin-top: 5px;">Automatic End-of-Day Summary &bull; <strong>20 Aug 2026</strong> &bull; 10:00 PM Report</div>
        </div>

        <table style="width: 100%; border-collapse: collapse; margin-bottom: 25px; background-color: #f1f5f9; border-radius: 8px;">
            <tr>
                <td style="padding: 15px; text-align: center; width: 25%;">
                    <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;">Total Wards</div>
                    <div style="font-size: 22px; font-weight: bold; color: #0f172a; margin-top: 4px;">7</div>
                </td>
                <td style="padding: 15px; text-align: center; width: 25%; border-left: 1px solid #cbd5e1;">
                    <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;">Total Cards</div>
                    <div style="font-size: 22px; font-weight: bold; color: #0f172a; margin-top: 4px;">222</div>
                </td>
                <td style="padding: 15px; text-align: center; width: 25%; border-left: 1px solid #cbd5e1;">
                    <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;">Departed</div>
                    <div style="font-size: 22px; font-weight: bold; color: #2563eb; margin-top: 4px;">1</div>
                </td>
                <td style="padding: 15px; text-align: center; width: 25%; border-left: 1px solid #cbd5e1;">
                    <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;">Delivered</div>
                    <div style="font-size: 22px; font-weight: bold; color: #10b981; margin-top: 4px;">150</div>
                </td>
            </tr>
        </table>

        <h3 style="margin-bottom: 12px; color: #0f172a;">Ward Delivery Breakdown</h3>
        <table style="width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 25px;">
            <thead>
                <tr style="background-color: #0f172a; color: #ffffff;">
                    <th style="padding: 10px; text-align: left;">WARD</th>
                    <th style="padding: 10px; text-align: center;">TOTAL CARDS</th>
                    <th style="padding: 10px; text-align: center;">DEPARTED</th>
                    <th style="padding: 10px; text-align: center;">DELIVERED</th>
                    <th style="padding: 10px; text-align: center;">PENDING</th>
                    <th style="padding: 10px; text-align: center;">PROGRESS</th>
                </tr>
            </thead>
            <tbody>
                <tr style="background-color: #ffffff; border-bottom: 1px solid #e2e8f0;">
                    <td style="padding: 10px; font-weight: bold;">G North</td>
                    <td style="padding: 10px; text-align: center;">176</td>
                    <td style="padding: 10px; text-align: center; color: #10b981;">☑ Departed</td>
                    <td style="padding: 10px; text-align: center; font-weight: bold;">150</td>
                    <td style="padding: 10px; text-align: center; color: #b45309;">26</td>
                    <td style="padding: 10px; text-align: center; font-weight: bold;">85.2%</td>
                </tr>
            </tbody>
        </table>

        <div style="border-top: 1px solid #e2e8f0; padding-top: 15px; font-size: 12px; color: #94a3b8; text-align: center;">
            Sent directly to <strong>{recipient}</strong> from Delivery Tracker Operations.
        </div>
    </div>
</body>
</html>
"""

msg.attach(MIMEText(html_content, 'html'))

mx_servers = ['aspmx.l.google.com', 'alt1.aspmx.l.google.com', 'alt2.aspmx.l.google.com']

sent = False
for mx in mx_servers:
    try:
        print(f"Connecting to MX server {mx}...")
        server = smtplib.SMTP(mx, 25, timeout=10)
        server.ehlo('delivery-tracker.com')
        res = server.sendmail('tracker@delivery-tracker.com', [recipient], msg.as_string())
        server.quit()
        print(f"SUCCESSFULLY SENT EMAIL to {recipient} via {mx}! Result: {res}")
        sent = True
        break
    except Exception as e:
        print(f"Failed via {mx}: {e}")

if not sent:
    print("Could not send directly via MX on port 25 (outbound port 25 may be blocked by local ISP).")
