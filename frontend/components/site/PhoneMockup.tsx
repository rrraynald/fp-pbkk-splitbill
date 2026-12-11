import { BatteryFull, ChevronLeft, Signal, Wifi } from 'lucide-react';
import { ReceiptIcon } from './Brand';

/*
  Mockup ponsel gaya shots.so: bingkai titanium tipis, Dynamic Island, miring 3D,
  dan bayangan lembut. Semua dibuat dengan CSS; ukurannya mengikuti lebar wadah (satuan cqw).
*/

/* Tebal sisi bingkai: bayangan bertumpuk yang bergeser ke kanan. */
const EDGE = Array.from({ length: 9 }, (_, i) => `${i + 1}px ${(i + 1) / 3}px 0 ${i > 6 ? '#16181d' : i % 2 ? '#4a4e57' : '#585d67'}`).join(', ');

const BUTTONS = [
  'left-[-1.1cqw] top-[34cqw] h-[8cqw]',
  'left-[-1.1cqw] top-[48cqw] h-[15cqw]',
  'left-[-1.1cqw] top-[66cqw] h-[15cqw]',
  'right-[-3.6cqw] top-[54cqw] h-[23cqw]',
];

export default function PhoneMockup() {
  return (
    <div role="img" aria-label="A phone showing who owes whom in SplitBill" className="w-full text-left [container-type:inline-size] [perspective:1600px]">
      <div className="relative [transform:rotateX(6deg)_rotateY(-18deg)_rotateZ(4deg)] [transform-style:preserve-3d]">
        {BUTTONS.map((position) => <span key={position} className={`absolute w-[1.6cqw] rounded-full bg-gradient-to-b from-[#8a909c] to-[#3a3e46] ${position}`} />)}

        {/* Bingkai logam */}
        <div className="relative rounded-[16cqw] bg-gradient-to-br from-[#aab0bc] via-[#41454e] to-[#7d838f] p-[0.9cqw]"
          style={{ boxShadow: `${EDGE}, 40px 50px 80px -20px rgb(0 0 0 / .85), -30px 20px 90px -30px rgb(255 130 40 / .45), 40px -10px 90px -30px rgb(91 155 245 / .55)` }}>
          {/* Bezel hitam */}
          <div className="rounded-[15.2cqw] bg-black p-[2.4cqw]">
            {/* Layar */}
            <div className="relative aspect-[9/19.3] overflow-hidden rounded-[13cqw] bg-[#080b14]">
              <div className="absolute inset-x-0 top-0 h-[70cqw] bg-[radial-gradient(70%_70%_at_50%_0%,rgb(91_155_245/.28),transparent_70%)]" />
              <div className="relative flex items-center justify-between px-[8cqw] pt-[5.2cqw] text-[4.2cqw] font-semibold">
                <span>9:41</span>
                <span className="flex items-center gap-[1.5cqw]"><Signal className="size-[4cqw]" /><Wifi className="size-[4cqw]" /><BatteryFull className="size-[5.5cqw]" /></span>
              </div>
              <div className="absolute top-[3.2cqw] left-1/2 h-[8cqw] w-[28cqw] -translate-x-1/2 rounded-full bg-black" />

              <div className="relative px-[5.5cqw] pt-[8cqw]">
                <div className="flex items-center justify-between">
                  <span className="grid size-[9cqw] place-items-center rounded-full bg-white/10"><ChevronLeft className="size-[5cqw]" /></span>
                  <span className="text-[5cqw] font-semibold">Bali trip</span>
                  <span className="grid size-[9cqw] place-items-center rounded-full bg-warm text-[#1a0d03]"><ReceiptIcon className="size-[4.8cqw]" /></span>
                </div>

                <div className="mt-[6cqw] rounded-[7cqw] bg-gradient-to-br from-[#6aa8ff] to-[#1d4ea8] p-[6cqw] text-white">
                  <p className="text-[4.2cqw] text-white/80">Andi gets back</p>
                  <p className="text-[11.5cqw] leading-tight font-semibold tracking-tight tabular-nums">Rp516.666</p>
                  <div className="mt-[3cqw] flex">
                    {['A', 'B', 'C'].map((initial) => <span key={initial} className="-mr-[2cqw] grid size-[8cqw] place-items-center rounded-full border-[0.6cqw] border-[#3f7bd6] bg-white text-[3.4cqw] font-bold text-[#1d4ea8]">{initial}</span>)}
                  </div>
                </div>

                <p className="mt-[6cqw] text-[3.8cqw] text-muted-foreground">Who pays whom</p>
                <ul className="mt-[2.5cqw] grid gap-[2.5cqw] text-[4.2cqw]">
                  {[['Budi pays Andi', 'Rp333.333'], ['Citra pays Andi', 'Rp183.333']].map(([who, value]) => (
                    <li key={who} className="flex justify-between rounded-[4.5cqw] border border-white/10 bg-white/5 px-[4cqw] py-[3.8cqw]"><span>{who}</span><span className="font-semibold text-warm tabular-nums">{value}</span></li>
                  ))}
                </ul>

                <p className="mt-[5cqw] text-[3.8cqw] text-muted-foreground">Expenses</p>
                <ul className="mt-[1cqw] text-[4.2cqw]">
                  {[['Villa', 'Rp900.000'], ['Transport', 'Rp150.000']].map(([name, value]) => (
                    <li key={name} className="flex justify-between border-b border-white/10 py-[3cqw]"><span>{name}</span><span className="tabular-nums">{value}</span></li>
                  ))}
                </ul>

                </div>

              <div className="absolute inset-x-[5.5cqw] bottom-[9cqw] rounded-full bg-warm py-[4cqw] text-center text-[4.6cqw] font-bold text-[#1a0d03]">Mark as paid</div>
              <div className="absolute bottom-[2.5cqw] left-1/2 h-[1.3cqw] w-[34cqw] -translate-x-1/2 rounded-full bg-white/60" />

              {/* Pantulan kaca */}
              <div className="absolute inset-0 bg-[linear-gradient(118deg,rgb(255_255_255/.09),rgb(255_255_255/.02)_32%,transparent_33%)]" />
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
