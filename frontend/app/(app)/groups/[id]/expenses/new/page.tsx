'use client';

import { useParams } from 'next/navigation';
import ExpenseForm from '@/components/ExpenseForm';

export default function Page() {
  const { id } = useParams<{ id: string }>();
  return <ExpenseForm groupId={id} />;
}
