<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PmbSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPeriodeController extends Controller
{
    public function index()
    {
        $periods = DB::table('pmb_periods')->orderByDesc('year')->pluck('year');

        return view('admin.periode', ['periods' => $periods, 'activeYear' => PmbSettings::activeYear()]);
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
