'use client';

import { useParams } from 'next/navigation';
import ExpenseForm from '@/components/ExpenseForm';

export default function Page() {
  const { id, expenseId } = useParams<{ id: string; expenseId: string }>();
  return <ExpenseForm groupId={id} expenseId={expenseId} />;
}
