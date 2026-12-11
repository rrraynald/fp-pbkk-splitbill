import type { Metadata } from 'next';
import { Geist, Instrument_Serif } from 'next/font/google';
import { FeedbackProvider } from '@/components/kit';
import './globals.css';

const text = Geist({ subsets: ['latin'], variable: '--font-geist' });
const serif = Instrument_Serif({ subsets: ['latin'], weight: '400', style: ['normal', 'italic'], variable: '--font-instrument' });

export const metadata: Metadata = { title: 'SplitBill', icons: { icon: '/favicon.svg' }, description: 'Track shared expenses and see who owes whom.' };

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en" className={`dark ${text.variable} ${serif.variable}`}>
      <body><FeedbackProvider>{children}</FeedbackProvider></body>
    </html>
  );
}
