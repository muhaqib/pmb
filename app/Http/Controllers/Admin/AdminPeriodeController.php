<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PmbSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminPeriodeController extends Controller
{
    public function index()
    {
        $periods = DB::table('pmb_periods')->orderByDesc('year')->pluck('year');

        return view('admin.periode', [
            'periods' => $periods,
            'activeYear' => PmbSettings::activeYear(),
            'wavesByYear' => DB::table('pmb_waves')->orderBy('number')->get()->groupBy('year'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
        ], [], ['year' => 'tahun periode']);
        $year = (int) $data['year'];

        $created = DB::transaction(function () use ($year) {
            PmbSettings::activeYear(lock: true);
            if (DB::table('pmb_periods')->where('year', $year)->exists()) {
                return false;
            }

            DB::table('pmb_periods')->insert(['year' => $year]);
            DB::table('pmb_settings')->where('name', 'periode_aktif')->update(['value' => $year]);

            return true;
        }, 3);

        if (!$created) {
            return back()->withInput()->withErrors(['year' => 'Tahun ini sudah ada. Pilih Buka Arsip untuk melihat datanya.']);
        }

        $request->session()->forget('admin_period_year');

        return to_route('admin.periode.index')->with('success', "Periode {$year} sudah aktif.");
    }

    public function activate(Request $request, int $year)
    {
        abort_unless(DB::table('pmb_periods')->where('year', $year)->exists(), 404);
        DB::table('pmb_settings')->where('name', 'periode_aktif')->update(['value' => $year]);
        $request->session()->forget('admin_period_year');

        return to_route('admin.periode.index')->with('success', "Periode {$year} sudah aktif.");
    }

    public function saveWave(Request $request, int $year)
    {
        abort_unless(DB::table('pmb_periods')->where('year', $year)->exists(), 404);
        $data = $request->validate([
            'number' => ['required', 'integer', 'between:1,99'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'fee' => ['required', 'integer', 'between:0,1000000000'],
            'test_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'results_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:test_on'],
            'reenroll_starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:results_on'],
            'reenroll_ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:reenroll_starts_on'],
        ], [], [
            'number' => 'nomor gelombang',
            'starts_on' => 'awal pendaftaran',
            'ends_on' => 'akhir pendaftaran',
            'fee' => 'biaya pendaftaran',
            'test_on' => 'tes masuk',
            'results_on' => 'pengumuman hasil',
            'reenroll_starts_on' => 'awal daftar ulang',
            'reenroll_ends_on' => 'akhir daftar ulang',
        ]);

        DB::transaction(function () use ($year, $data) {
            PmbSettings::activeYear(lock: true);
            $overlaps = DB::table('pmb_waves')->where('year', $year)
                ->where('number', '!=', $data['number'])
                ->where('starts_on', '<=', $data['ends_on'])
                ->where('ends_on', '>=', $data['starts_on'])->exists();

            if ($overlaps) {
                throw ValidationException::withMessages([
                    'starts_on' => 'Rentang pendaftaran bertumpang tindih dengan gelombang lain.',
                ]);
            }

            DB::table('pmb_waves')->upsert([['year' => $year, ...$data]], ['year', 'number']);
        }, 3);

        return to_route('admin.periode.index')->with('success', "Gelombang periode {$year} disimpan.");
    }

    public function viewPeriod(Request $request, int $year)
    {
        abort_unless(DB::table('pmb_periods')->where('year', $year)->exists(), 404);
        $request->session()->put('admin_period_year', $year);

        return to_route('admin.dashboard');
    }

    public function viewActive(Request $request)
    {
        $request->session()->forget('admin_period_year');

        return to_route('admin.dashboard');
    }
}
