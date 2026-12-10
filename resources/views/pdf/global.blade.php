@extends('pdf.layout')

@php($rp = fn ($n) => ($n < 0 ? '-' : '').'Rp'.number_format(abs($n), 0, ',', '.'))
@php($date = fn ($d) => \Illuminate\Support\Carbon::parse($d)->format('d/m/Y'))

@section('content')
    <p><strong>Rekap semua grup</strong></p>
    <p><strong>Periode:</strong> {{ $date($from) }} s.d. {{ $date($to) }}</p>

    <h2>Total per Grup</h2>
    <table>
        <thead><tr><th>No</th><th>Grup</th><th class="num">Jumlah Transaksi</th><th class="num">Total</th></tr></thead>
        <tbody>
            @forelse ($groups as $row)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $row->name }}</td><td class="num">{{ $row->expense_count }}</td><td class="num">{{ $rp($row->total) }}</td></tr>
            @empty
                <tr><td colspan="4" class="muted">Tidak ada pengeluaran pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Total per Kategori</h2>
    <table>
        <thead><tr><th>Kategori</th><th class="num">Total</th></tr></thead>
        <tbody>
            @forelse ($categories as $row)
                <tr><td>{{ $row['name'] }}</td><td class="num">{{ $rp($row['total']) }}</td></tr>
            @empty
                <tr><td colspan="2" class="muted">-</td></tr>
            @endforelse
        </tbody>
    </table>

    <table style="margin-top: 12px;"><tr class="total"><td>Grand Total</td><td class="num">{{ $rp($total) }}</td></tr></table>
@endsection
