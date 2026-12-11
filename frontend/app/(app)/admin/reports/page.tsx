'use client';

import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Field, PageHead } from '@/components/kit';
import { monthStart, today } from '@/lib/format';

export default function Reports() {
  return (
    <>
      <PageHead title="Global report" sub="Totals per group, per category, and a grand total across all groups." />
      <Card className="gap-4 px-6">
        <form className="inline-form" method="GET" action="/admin/reports/expenses/pdf">
          <Field label="From date" name="date_from" type="date" required defaultValue={monthStart()} />
          <Field label="To date" name="date_to" type="date" required defaultValue={today()} />
          <Button>Download PDF</Button>
        </form>
      </Card>
    </>
  );
}
