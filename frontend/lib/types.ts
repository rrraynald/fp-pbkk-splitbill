/** Bentuk respons API (lihat app/Http/Resources di backend). */

export type Paged<T> = { data: T[]; meta: { current_page: number; last_page: number; total: number }; total_amount?: number };

export type MemberRef = { id: number; name: string };

export type Member = MemberRef & {
  role: 'owner' | 'member';
  user_id: number | null;
  email?: string | null;
  is_guest?: boolean;
};

export type Group = {
  id: number;
  name: string;
  description: string | null;
  my_role: 'owner' | 'member';
  my_member_id: number | null;
  members: Member[];
};

export type Category = { id: number; name: string };

export type Settlement = {
  id: number;
  amount: number;
  paid_at: string;
  note: string | null;
  from: MemberRef;
  to: MemberRef;
  can: { update: boolean; delete: boolean };
};

export type Suggestion = { from: MemberRef; to: MemberRef; amount: number };

export type BalanceRow = MemberRef & { paid: number; share: number; sent: number; received: number; net: number };

export type Balances = { members: BalanceRow[]; suggestions: Suggestion[] };
