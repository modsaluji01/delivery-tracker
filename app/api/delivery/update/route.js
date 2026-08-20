// app/api/delivery/update/route.js
import { NextResponse } from 'next/server';
import { prisma } from '@/lib/prisma';

export const dynamic = 'force-dynamic';


export async function POST(request) {
  try {
    const body = await request.json();
    const { wardId, action, value } = body;

    if (!wardId || !action) {
      return NextResponse.json({ success: false, error: 'Missing wardId or action' }, { status: 400 });
    }

    const ward = await prisma.ward.findUnique({
      where: { id: parseInt(wardId, 10) },
      include: { deliveryDay: true }
    });

    if (!ward) {
      return NextResponse.json({ success: false, error: 'Ward record not found' }, { status: 404 });
    }

    let updatedWard = null;
    let logMessage = '';

    if (action === 'update_departed') {
      const isDeparted = Boolean(value);
      const updateData = {
        departed: isDeparted,
        departedAt: isDeparted ? new Date() : null
      };

      if (!isDeparted) {
        // If un-departed, reset completion and delivered count
        updateData.completed = false;
        updateData.completedAt = null;
        updateData.delivered = 0;
      }

      updatedWard = await prisma.ward.update({
        where: { id: ward.id },
        data: updateData
      });

      logMessage = isDeparted
        ? `${ward.wardName}: Departed from Office`
        : `${ward.wardName}: Status reset to Not Departed`;

    } else if (action === 'update_delivered') {
      // Rule: Cannot edit delivered count if not departed
      if (!ward.departed) {
        return NextResponse.json({
          success: false,
          error: 'Ward must be marked as "Departed from Office" before entering delivered count.'
        }, { status: 400 });
      }

      const count = parseInt(value, 10);
      if (isNaN(count) || count < 0) {
        return NextResponse.json({ success: false, error: 'Delivered count cannot be negative' }, { status: 400 });
      }

      if (count > ward.totalCards) {
        return NextResponse.json({
          success: false,
          error: `Delivered count (${count}) cannot exceed total cards (${ward.totalCards})`
        }, { status: 400 });
      }

      updatedWard = await prisma.ward.update({
        where: { id: ward.id },
        data: { delivered: count }
      });

      logMessage = `${ward.wardName}: Delivered count updated to ${count} / ${ward.totalCards}`;

    } else if (action === 'update_completed') {
      // Rule: Cannot mark completed if not departed
      if (!ward.departed) {
        return NextResponse.json({
          success: false,
          error: 'Ward must be marked as "Departed from Office" before marking Delivery Completed.'
        }, { status: 400 });
      }

      const isCompleted = Boolean(value);

      updatedWard = await prisma.ward.update({
        where: { id: ward.id },
        data: {
          completed: isCompleted,
          completedAt: isCompleted ? new Date() : null
        }
      });

      logMessage = isCompleted
        ? `${ward.wardName}: Delivery Completed`
        : `${ward.wardName}: Completion status reverted`;

    } else {
      return NextResponse.json({ success: false, error: 'Invalid update action' }, { status: 400 });
    }

    // Log Activity Entry
    await prisma.activityLog.create({
      data: {
        deliveryDayId: ward.deliveryDayId,
        wardName: ward.wardName,
        action: action,
        details: logMessage
      }
    });

    return NextResponse.json({
      success: true,
      message: logMessage,
      ward: updatedWard
    });

  } catch (error) {
    console.error('Update Delivery API Error:', error);
    return NextResponse.json({ success: false, error: 'Failed to update delivery status' }, { status: 500 });
  }
}
