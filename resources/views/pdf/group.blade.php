@extends('pdf.layout')

@php($rp = fn ($n) => ($n < 0 ? '-' : '').'Rp'.number_format(abs($n), 0, ',', '.'))
@php($date = fn ($d) => \Illuminate\Support\Carbon::parse($d)->format('d/m/Y'))

@section('content')
    <p><strong>Grup:</strong> {{ $group->name }}</p>
    <p><strong>Periode:</strong> {{ $date($from) }} s.d. {{ $date($to) }}</p>

    <h2>Daftar Pengeluaran</h2>
    <table>
        <thead>
            <tr><th>No</th><th>Tanggal</th><th>Keterangan</th><th>Kategori</th><th>Pembayar</th><th class="num">Jumlah</th></tr>
        </thead>
        <tbody>
            @forelse ($expenses as $expense)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $expense->expense_date->format('d/m/Y') }}</td>
                    <td>{{ $expense->title }}</td>
                    <td>{{ $expense->category->name }}</td>
                    <td>{{ $expense->payer->name }}</td>
                    <td class="num">{{ $rp($expense->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">Tidak ada pengeluaran pada periode ini.</td></tr>
            @endforelse
            <tr class="total"><td colspan="5">Total Pengeluaran</td><td class="num">{{ $rp($total) }}</td></tr>
        </tbody>
    </table>

    <h2>Rekap per Anggota (periode ini)</h2>
    <table>
        <thead><tr><th>Anggota</th><th class="num">Dibayar</th><th class="num">Bagian</th></tr></thead>
        <tbody>
            @foreach ($recap as $row)
                <tr><td>{{ $row['name'] }}</td><td class="num">{{ $rp($row['paid']) }}</td><td class="num">{{ $rp($row['share']) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2>Saldo Terkini (seluruh transaksi)</h2>
    <table>
        <thead><tr><th>Anggota</th><th class="num">Saldo</th><th>Keterangan</th></tr></thead>
        <tbody>
            @foreach ($balance['members'] as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td class="num">{{ $rp($row['net']) }}</td>
                    <td>{{ $row['net'] > 0 ? 'Menerima' : ($row['net'] < 0 ? 'Berutang' : 'Lunas') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Saran Pelunasan Terkini</h2>
    @forelse ($balance['suggestions'] as $s)
        <p>{{ $s['from']['name'] }} bayar {{ $s['to']['name'] }} {{ $rp($s['amount']) }}</p>
    @empty
        <p class="muted">Semua saldo sudah lunas.</p>
    @endforelse
@endsection
