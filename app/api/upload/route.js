// app/api/upload/route.js
import { NextResponse } from 'next/server';
import { prisma } from '@/lib/prisma';
import * as XLSX from 'xlsx';

export const dynamic = 'force-dynamic';


export async function POST(request) {
  try {
    const formData = await request.formData();
    const file = formData.get('file');

    if (!file) {
      return NextResponse.json({ success: false, error: 'No Excel file uploaded' }, { status: 400 });
    }

    const bytes = await file.arrayBuffer();
    const buffer = Buffer.from(bytes);

    // Read workbook with SheetJS
    const workbook = XLSX.read(buffer, { type: 'buffer' });
    const sheetName = workbook.SheetNames[0];
    const sheet = workbook.Sheets[sheetName];
    const rawRows = XLSX.utils.sheet_to_json(sheet, { header: 1 });

    if (!rawRows || rawRows.length < 2) {
      return NextResponse.json({ success: false, error: 'Uploaded Excel file is empty or missing headers' }, { status: 400 });
    }

    // Header index mapping
    const headers = rawRows[0].map((h) => String(h || '').trim().toLowerCase());
    
    let wardColIdx = headers.findIndex((h) => h.includes('ward'));
    let cardColIdx = headers.findIndex((h) => h.includes('card') || h.includes('count') || h.includes('total'));
    let regColIdx  = headers.findIndex((h) => h.includes('reg') || h.includes('registration'));
    let pkgColIdx  = headers.findIndex((h) => h.includes('pkg') || h.includes('package') || h.includes('box'));

    if (wardColIdx === -1) wardColIdx = 0;
    if (cardColIdx === -1) cardColIdx = 1;

    const mergedWardsMap = new Map();
    let totalCardsSum = 0;

    for (let i = 1; i < rawRows.length; i++) {
      const row = rawRows[i];
      if (!row || row.length === 0) continue;

      const rawWardName = row[wardColIdx] ? String(row[wardColIdx]).trim() : '';
      const rawCardCount = row[cardColIdx] ? parseInt(row[cardColIdx], 10) : 0;

      if (!rawWardName) continue;

      const cardCount = isNaN(rawCardCount) ? 0 : Math.max(0, rawCardCount);
      const regInfo = regColIdx !== -1 && row[regColIdx] ? String(row[regColIdx]).trim() : '';
      const pkgInfo = pkgColIdx !== -1 && row[pkgColIdx] ? String(row[pkgColIdx]).trim() : '';

      // Normalize key for merging duplicate ward names
      const wardKey = rawWardName.toLowerCase();

      if (mergedWardsMap.has(wardKey)) {
        const existing = mergedWardsMap.get(wardKey);
        existing.totalCards += cardCount;
        if (regInfo && !existing.regInfo.includes(regInfo)) {
          existing.regInfo += (existing.regInfo ? ' | ' : '') + regInfo;
        }
        if (pkgInfo && !existing.pkgInfo.includes(pkgInfo)) {
          existing.pkgInfo += (existing.pkgInfo ? ' | ' : '') + pkgInfo;
        }
      } else {
        mergedWardsMap.set(wardKey, {
          wardName: rawWardName,
          regInfo: regInfo,
          pkgInfo: pkgInfo,
          totalCards: cardCount
        });
      }

      totalCardsSum += cardCount;
    }

    const aggregatedWards = Array.from(mergedWardsMap.values());

    if (aggregatedWards.length === 0) {
      return NextResponse.json({ success: false, error: 'Could not extract valid ward data from Excel file' }, { status: 400 });
    }

    // Save to Database via Prisma Transaction
    const result = await prisma.$transaction(async (tx) => {
      // Deactivate previous runs
      await tx.deliveryDay.updateMany({
        where: { status: 'active' },
        data: { status: 'archived' }
      });

      // Create new DeliveryDay
      const newDay = await tx.deliveryDay.create({
        data: {
          fileName: file.name,
          totalCards: totalCardsSum,
          status: 'active',
          wards: {
            create: aggregatedWards.map((w) => ({
              wardName: w.wardName,
              regInfo: w.regInfo,
              pkgInfo: w.pkgInfo,
              totalCards: w.totalCards,
              delivered: 0,
              departed: false,
              completed: false
            }))
          },
          logs: {
            create: {
              action: 'excel_upload',
              details: `Uploaded ${file.name} (${aggregatedWards.length} wards, ${totalCardsSum} total cards)`
            }
          }
        },
        include: {
          wards: true
        }
      });

      return newDay;
    });

    return NextResponse.json({
      success: true,
      message: `Successfully processed ${file.name}`,
      deliveryDayId: result.id,
      totalWards: aggregatedWards.length,
      totalCards: totalCardsSum
    });

  } catch (error) {
    console.error('Excel Upload API Error:', error);
    return NextResponse.json({ success: false, error: error.message || 'Failed to process Excel upload' }, { status: 500 });
  }
}
