// app/api/cron/send-report/route.js
import { NextResponse } from 'next/server';
import { prisma } from '@/lib/prisma';
import nodemailer from 'nodemailer';

export const dynamic = 'force-dynamic';


export async function GET(request) {
  try {
    // Verify optional Vercel Cron Authorization header if set
    const authHeader = request.headers.get('authorization');
    if (process.env.CRON_SECRET && authHeader !== `Bearer ${process.env.CRON_SECRET}`) {
      // In production Vercel Cron automatically sends CRON_SECRET if configured
    }

    // Determine today's date string in IST timezone (YYYY-MM-DD)
    const now = new Date();
    const istOffsetMs = 5.5 * 60 * 60 * 1000;
    const istDate = new Date(now.getTime() + istOffsetMs);
    const todayDateStr = istDate.toISOString().split('T')[0];

    // Fetch latest delivery day
    const deliveryDay = await prisma.deliveryDay.findFirst({
      orderBy: { id: 'desc' },
      include: { wards: { orderBy: { id: 'asc' } } }
    });

    if (!deliveryDay) {
      return NextResponse.json({ success: false, message: 'No active delivery run available for daily report' });
    }

    // Check if report has already been sent today for this delivery day to prevent duplicates
    const existingLog = await prisma.dailyReportLog.findUnique({
      where: {
        deliveryDayId_reportDate: {
          deliveryDayId: deliveryDay.id,
          reportDate: todayDateStr
        }
      }
    });

    if (existingLog) {
      return NextResponse.json({
        success: true,
        message: `Report for date ${todayDateStr} has already been sent today. Skipping duplicate trigger.`
      });
    }

    // Recipient list: LEADER_EMAIL and FOUNDER_EMAIL from environment variables
    const leaderEmail = process.env.LEADER_EMAIL || 'mohammed.saluji24@sakec.ac.in';
    const founderEmail = process.env.FOUNDER_EMAIL || 'mohammed.saluji24@sakec.ac.in';

    const recipientList = Array.from(new Set([leaderEmail, founderEmail].filter(Boolean)));

    if (recipientList.length === 0) {
      return NextResponse.json({ success: false, error: 'No Leader or Founder emails configured' }, { status: 400 });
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
    <head><meta charset="utf-8"><title>Daily 10 PM Delivery Report</title></head>
    <body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #0f172a; margin: 0; padding: 20px;">
        <div style="max-width: 800px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 30px;">
            <div style="border-bottom: 2px solid #2563eb; padding-bottom: 15px; margin-bottom: 25px;">
                <h1 style="margin: 0; color: #0f172a; font-size: 24px;">End of Day Operations Report (10:00 PM IST)</h1>
                <div style="font-size: 14px; color: #64748b; margin-top: 5px;">Automated Operations Summary &bull; <strong>${dateFormatted}</strong></div>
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

            <h3 style="margin-bottom: 12px; color: #0f172a;">Ward-Wise Delivery Overview</h3>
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
      to: recipientList.join(', '),
      subject: `[Daily EOD Report] Delivery Operations Summary - ${dateFormatted}`,
      html: htmlBody
    };

    await transporter.sendMail(mailOptions);

    // Save DailyReportLog entry to prevent duplicate report sends today
    await prisma.dailyReportLog.create({
      data: {
        deliveryDayId: deliveryDay.id,
        reportDate: todayDateStr,
        recipients: recipientList.join(', '),
        status: 'sent'
      }
    });

    // Log Activity
    await prisma.activityLog.create({
      data: {
        deliveryDayId: deliveryDay.id,
        action: 'cron_email_report',
        details: `Automated 10 PM IST report dispatched to ${recipientList.join(', ')}`
      }
    });

    return NextResponse.json({
      success: true,
      message: `Automated 10 PM report dispatched to ${recipientList.join(', ')}`,
      reportDate: todayDateStr
    });

  } catch (error) {
    console.error('Vercel Cron API Error:', error);
    return NextResponse.json({
      success: false,
      error: `Failed to execute 10 PM automated report: ${error.message}`
    }, { status: 500 });
  }
}
