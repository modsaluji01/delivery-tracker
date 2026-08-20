// app/api/send-report/route.js
import { NextResponse } from 'next/server';
import { prisma } from '@/lib/prisma';
import nodemailer from 'nodemailer';

export const dynamic = 'force-dynamic';


export async function POST(request) {
  try {
    const body = await request.json();
    const { recipientEmail, dayId } = body;

    const emailToUse = recipientEmail || process.env.LEADER_EMAIL || process.env.FOUNDER_EMAIL;

    if (!emailToUse) {
      return NextResponse.json({ success: false, error: 'Recipient email address is required' }, { status: 400 });
    }

    // Fetch delivery day
    let deliveryDay = null;
    if (dayId) {
      deliveryDay = await prisma.deliveryDay.findUnique({
        where: { id: parseInt(dayId, 10) },
        include: { wards: { orderBy: { id: 'asc' } } }
      });
    }

    if (!deliveryDay) {
      deliveryDay = await prisma.deliveryDay.findFirst({
        orderBy: { id: 'desc' },
        include: { wards: { orderBy: { id: 'asc' } } }
      });
    }

    if (!deliveryDay) {
      return NextResponse.json({ success: false, error: 'No delivery run data available' }, { status: 404 });
    }

    const wards = deliveryDay.wards || [];
    const totalWards = wards.length;
    const totalCards = wards.reduce((sum, w) => sum + w.totalCards, 0);

    let departedWards = 0;
    let completedWards = 0;
    let totalDelivered = 0;

    let wardRowsHtml = '';

    wards.forEach((w) => {
      const cards = w.totalCards;
      const delivered = w.delivered;
      const pending = Math.max(0, cards - delivered);
      const progress = cards > 0 ? Number(((delivered / cards) * 100).toFixed(1)) : 0;

      if (w.departed) departedWards++;
      if (w.completed) completedWards++;
      totalDelivered += delivered;

      const depStatus = w.departed ? '☑ Departed' : '☐ Not Departed';
      const compStatus = w.completed ? '☑ Completed' : '☐ Pending';
      const rowBg = w.completed ? '#ecfdf5' : (w.departed ? '#ffffff' : '#f8fafc');

      wardRowsHtml += `
      <tr style="background-color: ${rowBg}; border-bottom: 1px solid #e2e8f0;">
          <td style="padding: 10px; font-weight: bold; color: #0f172a;">${w.wardName}</td>
          <td style="padding: 10px; text-align: center;">${cards}</td>
          <td style="padding: 10px; text-align: center; color: #047857;">${depStatus}</td>
          <td style="padding: 10px; text-align: center; font-weight: bold;">${delivered}</td>
          <td style="padding: 10px; text-align: center; color: #b45309;">${pending}</td>
          <td style="padding: 10px; text-align: center; font-weight: bold;">${progress}%</td>
          <td style="padding: 10px; text-align: center; color: #047857;">${compStatus}</td>
      </tr>`;
    });

    const totalPending = Math.max(0, totalCards - totalDelivered);
    const overallProgress = totalCards > 0 ? Number(((totalDelivered / totalCards) * 100).toFixed(1)) : 0;
    const dateFormatted = new Date(deliveryDay.deliveryDate).toLocaleDateString('en-GB', {
      day: '2-digit', month: 'short', year: 'numeric'
    });

    const htmlBody = `
    <!DOCTYPE html>
    <html>
    <head><meta charset="utf-8"><title>Delivery Operations Report</title></head>
    <body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 20px;">
        <div style="max-width: 800px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 30px;">
            <div style="border-bottom: 2px solid #2563eb; padding-bottom: 15px; margin-bottom: 25px;">
                <h1 style="margin: 0; color: #0f172a; font-size: 24px;">Delivery Operations Summary</h1>
                <div style="font-size: 14px; color: #64748b; margin-top: 5px;">Delivery Run: <strong>${dateFormatted}</strong> &bull; (${deliveryDay.fileName})</div>
            </div>

            <table style="width: 100%; border-collapse: collapse; margin-bottom: 25px; background-color: #f1f5f9; border-radius: 8px;">
                <tr>
                    <td style="padding: 15px; text-align: center; width: 25%;">
                        <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;">Total Wards</div>
                        <div style="font-size: 22px; font-weight: bold; color: #0f172a;">${totalWards}</div>
                    </td>
                    <td style="padding: 15px; text-align: center; width: 25%; border-left: 1px solid #cbd5e1;">
                        <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;">Total Cards</div>
                        <div style="font-size: 22px; font-weight: bold; color: #0f172a;">${totalCards}</div>
                    </td>
                    <td style="padding: 15px; text-align: center; width: 25%; border-left: 1px solid #cbd5e1;">
                        <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;">Departed Wards</div>
                        <div style="font-size: 22px; font-weight: bold; color: #2563eb;">${departedWards}</div>
                    </td>
                    <td style="padding: 15px; text-align: center; width: 25%; border-left: 1px solid #cbd5e1;">
                        <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;">Completed Wards</div>
                        <div style="font-size: 22px; font-weight: bold; color: #10b981;">${completedWards}</div>
                    </td>
                </tr>
                <tr style="border-top: 1px solid #cbd5e1;">
                    <td style="padding: 15px; text-align: center;">
                        <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;">Delivered Cards</div>
                        <div style="font-size: 22px; font-weight: bold; color: #10b981;">${totalDelivered}</div>
                    </td>
                    <td style="padding: 15px; text-align: center; border-left: 1px solid #cbd5e1;">
                        <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;">Pending Cards</div>
                        <div style="font-size: 22px; font-weight: bold; color: #b45309;">${totalPending}</div>
                    </td>
                    <td colspan="2" style="padding: 15px; text-align: center; border-left: 1px solid #cbd5e1;">
                        <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: bold;">Overall Progress</div>
                        <div style="font-size: 24px; font-weight: bold; color: #2563eb;">${overallProgress}%</div>
                    </td>
                </tr>
            </table>

            <h3 style="margin-bottom: 12px; color: #0f172a;">Ward-Wise Breakdown</h3>
            <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                <thead>
                    <tr style="background-color: #0f172a; color: #ffffff;">
                        <th style="padding: 10px; text-align: left;">WARD</th>
                        <th style="padding: 10px; text-align: center;">CARDS</th>
                        <th style="padding: 10px; text-align: center;">DEPARTED</th>
                        <th style="padding: 10px; text-align: center;">DELIVERED</th>
                        <th style="padding: 10px; text-align: center;">PENDING</th>
                        <th style="padding: 10px; text-align: center;">PROGRESS</th>
                        <th style="padding: 10px; text-align: center;">STATUS</th>
                    </tr>
                </thead>
                <tbody>${wardRowsHtml}</tbody>
            </table>
        </div>
    </body>
    </html>`;

    // Configure Nodemailer Transporter
    const host = process.env.SMTP_HOST || 'smtp.gmail.com';
    const port = parseInt(process.env.SMTP_PORT || '465', 10);
    const user = process.env.SMTP_USER || 'salujimohammed90@gmail.com';
    const pass = process.env.SMTP_PASSWORD || process.env.SMTP_PASS || 'yquropjvdvhzqaav';

    const transporter = nodemailer.createTransport({
      host: host,
      port: port,
      secure: port === 465,
      auth: { user, pass }
    });

    const mailOptions = {
      from: `"Delivery Operations Tracker" <${user}>`,
      to: emailToUse,
      subject: `Delivery Operations Report - ${dateFormatted}`,
      html: htmlBody
    };

    await transporter.sendMail(mailOptions);

    // Log Activity
    await prisma.activityLog.create({
      data: {
        deliveryDayId: deliveryDay.id,
        action: 'email_report',
        details: `Operations summary report dispatched to ${emailToUse}`
      }
    });

    return NextResponse.json({
      success: true,
      message: `Operations report successfully sent to ${emailToUse}`
    });

  } catch (error) {
    console.error('Send Report API Error:', error);
    return NextResponse.json({
      success: false,
      error: `Failed to send email report: ${error.message || 'SMTP Authentication / Server error'}`
    }, { status: 500 });
  }
}
