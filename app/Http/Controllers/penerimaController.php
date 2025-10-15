<?php

namespace App\Http\Controllers;

use App\Imports\PenerimaImport;
use App\Models\Penerima;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Zxing\QrReader; 

class PenerimaController extends Controller
{
    public function index()
    {
        $data = Penerima::all();
        return view('penerima.index', compact('data'));
    }

    public function create()
    {
        return view('penerima.create');
    }

    public function store(Request $request)
    {
        $request->validate(['nama' => 'required']);

        $kode = strtoupper(Str::random(10));

        $penerima = Penerima::create([
            'nama' => $request->nama,
            'alamat' => $request->alamat,
            'no_hp' => $request->no_hp,
            'kode_unik' => $kode,
        ]);

        $qrPath = 'public/qrcodes/' . $kode . '.svg';
        \Storage::put($qrPath, QrCode::format('svg')->size(200)->generate(url('verify/' . $kode)));


        return redirect()->route('penerima.index')->with('success', 'Penerima berhasil ditambahkan!');
    }

    public function scan()
    {
        return view('penerima.scan');
    }

    public function verify($kode)
    {
        $penerima = Penerima::where('kode_unik', $kode)->first();

        if (!$penerima) return "❌ Kupon tidak valid";
        if ($penerima->status == 'sudah_ambil') return "⚠️ Kupon sudah digunakan";

        $penerima->update(['status' => 'sudah_ambil']);
        return "✅ Kupon valid! Penerima: {$penerima->nama}";
    }

    public function scanUpload(Request $request)
    {
        $request->validate([
            'qr_image' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        // Simpan file sementara
        $path = $request->file('qr_image')->store('temp_qr');

        $qrcode = new QrReader(storage_path('app/' . $path));
        $text = $qrcode->text();

        if (!$text) {
            return back()->with('error', '❌ Gagal membaca QR code.');
        }

        // Ambil kode unik dari teks QR (bisa URL atau kode langsung)
        $kode = basename(trim($text));

        $penerima = Penerima::where('kode_unik', $kode)->first();

        if (!$penerima) {
            return back()->with('error', '❌ QR tidak terdaftar di sistem.');
        }

        if ($penerima->status == 'sudah_ambil') {
            return back()->with('info', "⚠️ Kupon {$penerima->nama} sudah digunakan.");
        }

        // Update status jadi sudah ambil
        $penerima->update(['status' => 'sudah_ambil']);

        return redirect("/scan")->with('success', "✅ Kupon valid! {$penerima->nama} ditandai sudah ambil.");
    }

    public function import(Request $request)
{
    $request->validate([
        'file' => 'required|mimes:xlsx,xls,csv',
    ]);

    // Import file
    Excel::import(new PenerimaImport, $request->file('file'));

    // Generate QR untuk setiap penerima baru
    $penerimas = \App\Models\Penerima::whereNull('qr_generated')->orWhere('qr_generated', false)->get();

    foreach ($penerimas as $penerima) {
        $path = 'public/qrcodes/' . $penerima->kode_unik . '.svg';
        Storage::put($path, QrCode::format('svg')->size(200)->generate(url('verify/'.$penerima->kode_unik)));

        // Tandai sudah dibuat
        $penerima->qr_generated = true;
        $penerima->save();
    }

    return redirect()->route('penerima.index')->with('success', '✅ Data penerima berhasil diimport & QR dibuat otomatis!');
}
}