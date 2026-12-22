<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesContractorProject;
use App\Models\BuildAttendance;
use App\Models\Project;
use App\Models\Worker;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BuildAttendanceController extends Controller
{
    use AuthorizesContractorProject;

    private function cekAkses(Project $project): void
    {
        $this->assertProjectAccess($project->id);
        abort_unless(
            $this->isContractor() || auth()->user()->can('lihat daftar proyek'),
            403
        );
    }

    public static function viewData(Project $project): array
    {
        $tgl = Carbon::parse(request('tgl') ?: today())->toDateString();
        $allWorkers = Worker::with('user')->get();
        $absen = fn () => BuildAttendance::where('project_id', $project->id);
        $lastDate = $absen()->where('tanggal', '<', $tgl)->max('tanggal');

        return [
            'tgl'        => $tgl,
            'allWorkers' => $allWorkers,
            'workers'    => $allWorkers->whereIn('id', self::assignedIds($project))->values(),
            'absensi'    => $absen()->with('worker.user')->where('tanggal', $tgl)->get(),
            'terakhir'   => $absen()->where('tanggal', $lastDate)->get()->keyBy('worker_id'),
        ];
    }

    private static function assignedIds(Project $project): array
    {
        return DB::table('project_workers')
            ->where('project_id', $project->id)
            ->whereNull('tgl_selesai')
            ->pluck('worker_id')->all();
    }

    public function assign(Request $request, Project $project)
    {
        $request->validate(['workers' => 'array', 'workers.*' => 'exists:workers,id']);
        $ids = $request->input('workers', []);

        DB::transaction(function () use ($project, $ids) {
            $lama = self::assignedIds($project);

            DB::table('project_workers')
                ->where('project_id', $project->id)
                ->whereNull('tgl_selesai')
                ->whereNotIn('worker_id', $ids)
                ->update(['tgl_selesai' => today(), 'updated_at' => now()]);

            foreach (array_diff($ids, $lama) as $id) {
                DB::table('project_workers')->insert([
                    'project_id' => $project->id,
                    'worker_id'  => $id,
                    'tgl_mulai'  => today(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'Daftar tukang disimpan.');
    }

    public function store(Request $request, Project $project)
    {
        $request->validate([
            'tanggal'          => 'required|date|before_or_equal:today',
            'absen.*.kategori' => 'required|in:tukang,peladen',
            'absen.*.jam'    => 'nullable|numeric|min:0.5|max:8',
            'absen.*.lembur' => 'nullable|numeric|min:0|max:8',
        ]);

        $tgl = $request->tanggal;
        $hadir = collect($request->input('absen', []))
            ->filter(fn ($d) => !empty($d['hadir']))
            ->only(self::assignedIds($project));

        if ($hadir->isEmpty()) {
            return back()->withInput()->withErrors('Centang minimal satu tukang.');
        }

        abort_if(
            BuildAttendance::where('project_id', $project->id)->where('tanggal', $tgl)->exists(),
            403, 'Absensi tanggal ini sudah dikunci.'
        );

        // satu tukang hanya satu peran per hari, termasuk di proyek lain
        $lain = BuildAttendance::with('worker.user')->where('tanggal', $tgl)
            ->whereIn('worker_id', $hadir->keys())->get();

        foreach ($lain as $a) {
            if ($a->kategori !== $hadir[$a->worker_id]['kategori']) {
                return back()->withInput()->withErrors(
                    "{$a->worker->user->fullname} sudah tercatat sebagai {$a->kategori} di proyek lain."
                );
            }
        }

        DB::transaction(function () use ($hadir, $project, $tgl) {
            foreach ($hadir as $workerId => $data) {
                $worker = Worker::findOrFail($workerId);
                $jam = (float) ($data['jam'] ?? 8);
                $lembur = (float) ($data['lembur'] ?? 0);
                $upah = $data['kategori'] === 'peladen' ? $worker->salary_peladen : $worker->salary;

                if ($upah === null) {
                    throw ValidationException::withMessages([
                        'absen' => "Upah {$data['kategori']} untuk {$worker->user->fullname} belum diisi.",
                    ]);
                }
                BuildAttendance::create([
                    'project_id'  => $project->id,
                    'worker_id'   => $workerId,
                    'tanggal'     => $tgl,
                    'kategori'    => $data['kategori'],
                    'jam_kerja'  => $jam + $lembur,
                    'porsi'      => $jam / 8,
                    'jam_lembur' => $lembur,
                    'upah_harian' => $upah,
                    'upah_lembur' => $worker->overtime_rate ?? 0,
                ]);
            }
        });

        return back()->with('success', 'Absensi disimpan dan dikunci.');
    }
}