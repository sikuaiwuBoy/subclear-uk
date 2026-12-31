export type BillingCycle = 'monthly' | 'quarterly' | 'annual';

export interface DmccMilestone {
  label: string;
  date: string;
  statute: string;
  note: string;
}

function addDaysUtc(isoDate: string, days: number): string {
  const [y, m, d] = isoDate.split('-').map(Number);
  const dt = new Date(Date.UTC(y || 2027, (m || 1) - 1, d || 1));
  dt.setUTCDate(dt.getUTCDate() + days);
  return dt.toISOString().slice(0, 10);
}

function addMonthsUtc(isoDate: string, months: number): string {
  const [y, m, d] = isoDate.split('-').map(Number);
  const dt = new Date(Date.UTC(y || 2027, (m || 1) - 1 + months, d || 1));
  return dt.toISOString().slice(0, 10);
}

/**
 * Deterministic UK DMCC Act (SI 2026/1365) statutory cooling-off & renewal reminder calculator.
 */
export function calculateDmccMilestones(
  startDateIso: string,
  cycle: BillingCycle,
  trialDays: number
): DmccMilestone[] {
  const safeDate = /^\d{4}-\d{2}-\d{2}$/.test(startDateIso) ? startDateIso : '2027-01-01';
  const safeTrial = Math.max(0, Math.min(365, Math.floor(Number(trialDays) || 0)));
  const rows: DmccMilestone[] = [
    {
      label: 'Initial 14-day cooling-off deadline',
      date: addDaysUtc(safeDate, 14),
      statute: 'DMCC s. 264',
      note: 'Consumer right to cancel within 14 days of entering the subscription contract.',
    },
  ];

  const paidStart = safeTrial > 0 ? addDaysUtc(safeDate, safeTrial) : safeDate;
  if (safeTrial > 0) {
    const preTrialDate = safeTrial >= 3 ? addDaysUtc(paidStart, -3) : safeDate;
    rows.push({
      label: 'Pre-trial-conversion reminder notice',
      date: preTrialDate,
      statute: 'DMCC s. 258',
      note: 'Standalone reminder required before a free or discounted trial moves to full recurring price.',
    });
    rows.push({
      label: 'Post-trial renewal cooling-off deadline',
      date: addDaysUtc(paidStart, 14),
      statute: 'DMCC s. 265',
      note: 'Fresh 14-day statutory cooling-off window starts when the trial converts to paid billing.',
    });
  }

  if (cycle === 'annual') {
    const nextRenewal = addMonthsUtc(paidStart, 12);
    rows.push({
      label: 'Annual pre-renewal reminder notice',
      date: addDaysUtc(nextRenewal, -14),
      statute: 'DMCC s. 258–259',
      note: 'Reminder notice required ahead of a 12-month automatic renewal.',
    });
    rows.push({
      label: 'Annual renewal cooling-off deadline',
      date: addDaysUtc(nextRenewal, 14),
      statute: 'DMCC s. 265',
      note: 'Fresh 14-day cooling-off right triggered on each 12-month renewal.',
    });
  } else if (cycle === 'quarterly') {
    const sixMo = addMonthsUtc(paidStart, 6);
    rows.push({
      label: '6-month statutory periodic reminder',
      date: addDaysUtc(sixMo, -7),
      statute: 'DMCC s. 258',
      note: 'Periodic reminder required at least every 6 months for recurring B2C subscriptions.',
    });
  } else {
    const sixMo = addMonthsUtc(paidStart, 6);
    rows.push({
      label: '6-month statutory periodic reminder',
      date: addDaysUtc(sixMo, -5),
      statute: 'DMCC s. 258',
      note: 'Periodic reminder required every 6 months for monthly recurring contracts.',
    });
  }

  return rows;
}

export function buildDmccScheduleCsv(rows: DmccMilestone[], trader: string, cycle: BillingCycle): string {
  const esc = (v: string) => `"${String(v).replace(/"/g, '""')}"`;
  const lines = [
    'Trader,Cycle,Milestone,TargetDateUTC,Statute,Requirement',
    ...rows.map((r) => [trader, cycle, r.label, r.date, r.statute, r.note].map(esc).join(',')),
  ];
  return '\uFEFF' + lines.join('\r\n') + '\r\n';
}
