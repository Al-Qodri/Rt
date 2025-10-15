@extends('layouts.app')

@section('content')
    <div class="container">
        <h3>Daftar Penerima</h3>
        <a href="{{ route('penerima.create') }}" class="btn btn-success mb-3">+ Tambah Data</a>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <table class="table table-bordered">
            <tr>
                <th>Nama</th>
                <th>Alamat</th>
                <th>No HP</th>
                <th>Status</th>
                <th>QR Code</th>
            </tr>
            @foreach ($data as $p)
                <tr>
                    <td>{{ $p->nama }}</td>
                    <td>{{ $p->alamat }}</td>
                    <td>{{ $p->no_hp }}</td>
                    <td>
                        @if ($p->status == 'belum_ambil')
                            <span class="badge bg-warning text-dark">Belum diterima</span>
                        @else
                            <span class="badge bg-success">Sudah diterima</span>
                        @endif
                    </td>
                    <td>
                        @php
                            $path = 'storage/qrcodes/' . $p->kode_unik . '.png';
                        @endphp
                        @if (file_exists(public_path($path)))
                            <img src="{{ asset($path) }}" width="100">
                        @else
                            {!! QrCode::size(100)->generate(url('/verify/' . $p->kode_unik)) !!}
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    </div>
@endsection
