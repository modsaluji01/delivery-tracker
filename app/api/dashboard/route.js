// app/api/dashboard/route.js
import { NextResponse } from 'next/server';
import { prisma } from '@/lib/prisma';

export const dynamic = 'force-dynamic';


export async function GET(request) {
  try {
    const { searchParams } = new URL(request.url);
    const dayIdParam = searchParams.get('dayId');

    let deliveryDay = null;

    if (dayIdParam) {
      const dayId = parseInt(dayIdParam, 10);
      if (!isNaN(dayId)) {
        deliveryDay = await prisma.deliveryDay.findUnique({
          where: { id: dayId },
          include: {
            wards: { orderBy: { id: 'asc' } },
            logs: { orderBy: { createdAt: 'desc' }, take: 20 }
          }
        });
      }
    }

    if (!deliveryDay) {
      deliveryDay = await prisma.deliveryDay.findFirst({
        orderBy: { id: 'desc' },
        include: {
          wards: { orderBy: { id: 'asc' } },
          logs: { orderBy: { createdAt: 'desc' }, take: 20 }
        }
      });
    }

    // Fetch all available delivery runs for selector
    const availableRuns = await prisma.deliveryDay.findMany({
      select: {
        id: true,
        deliveryDate: true,
        fileName: true,
        status: true
      },
      orderBy: { id: 'desc' }
    });

    if (!deliveryDay) {
      return NextResponse.json({
        success: true,
        hasData: false,
        availableRuns: []
      });
    }

    const wards = deliveryDay.wards || [];
    const totalWards = wards.length;
    const totalCards = wards.reduce((sum, w) => sum + w.totalCards, 0);

    let departedCount = 0;
    let completedCount = 0;
    let totalDelivered = 0;

    wards.forEach((w) => {
      if (w.departed) departedCount++;
      if (w.completed) completedCount++;
      totalDelivered += w.delivered;
    });

    const inProgressCount = Math.max(0, departedCount - completedCount);
    const totalPending = Math.max(0, totalCards - totalDelivered);
    const overallProgress = totalCards > 0 ? Number(((totalDelivered / totalCards) * 100).toFixed(1)) : 0;

    return NextResponse.json({
      success: true,
      hasData: true,
      deliveryDay: {
        id: deliveryDay.id,
        deliveryDate: deliveryDay.deliveryDate,
        fileName: deliveryDay.fileName,
        status: deliveryDay.status
      },
      summary: {
        totalWards,
        totalCards,
        departedWards: departedCount,
        inProgressWards: inProgressCount,
        completedWards: completedCount,
        totalDelivered,
        totalPending,
        overallProgress
      },
      wards,
      logs: deliveryDay.logs,
      availableRuns
    });

  } catch (error) {
    console.error('Dashboard API Error:', error);
    return NextResponse.json({ success: false, error: 'Failed to load dashboard data' }, { status: 500 });
  }
}
