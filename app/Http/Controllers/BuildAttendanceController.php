<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesContractorProject;
use App\Models\BuildAttendance;
use App\Models\Project;
use App\Models\Worker;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Facades\Excel;
use Mpdf\Mpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BuildAttendanceController extends Controller
{
    use AuthorizesContractorProject;

    public static function viewData(Project $project): array
    {
        $tgl = Carbon::parse(request('tgl') ?: today())->toDateString();
        [$dari, $sampai] = self::periode();

        // customer: hanya foto, nama, kehadiran. Data upah tidak dikirim sama sekali.
        if (! app(self::class)->bolehKelola()) {
            $kehadiran = self::riwayat($project, $dari, $sampai)->map(fn ($a) => [
                'tanggal' => Carbon::parse($a->tanggal)->format('d/m/Y'),
                'nama'    => $a->worker->user->fullname,
                'foto'    => $a->worker->user->photo, // sesuaikan nama kolom foto
                'hadir'   => $a->porsi < 1 ? 'Hadir (tidak penuh)' : 'Hadir',
            ]);

            return ['bolehKelola' => false] + compact('dari', 'sampai', 'kehadiran');
        }

        $allWorkers = Worker::with('user')->get();

        $settings = DB::table('project_workers')
            ->where('project_id', $project->id)->whereNull('tgl_selesai')
            ->get(['worker_id', 'kategori', 'upah_jam', 'upah_lembur'])
            ->keyBy('worker_id');

        return [
            'bolehKelola' => true,
            'tgl'        => $tgl,
            'dari'       => $dari,
            'sampai'     => $sampai,
            'riwayat'    => self::riwayat($project, $dari, $sampai),
            'allWorkers' => $allWorkers,
            'settings'   => $settings,
            'buktiFiles' => DB::table('build_attendance_files')
                ->where('project_id', $project->id)->where('tanggal', $tgl)->get(),
            'diProyekLain' => BuildAttendance::where('tanggal', $tgl)
                ->where('project_id', '!=', $project->id)->pluck('worker_id')->all(),
            'workers'    => $allWorkers->whereIn('id', $settings->keys())->values(),
            'absensi'    => BuildAttendance::with('worker.user')
                ->where('project_id', $project->id)->where('tanggal', $tgl)->get(),
        ];
    }

    // default 7 hari terakhir
    private static function periode(): array
    {
        $dari = Carbon::parse(request('dari') ?: today()->subDays(6))->toDateString();
        $sampai = Carbon::parse(request('sampai') ?: today())->toDateString();

        return $dari <= $sampai ? [$dari, $sampai] : [$sampai, $dari];
    }

    private static function riwayat(Project $project, string $dari, string $sampai)
    {
        return BuildAttendance::with('worker.user')
            ->where('project_id', $project->id)
            ->whereBetween('tanggal', [$dari, $sampai])
            ->orderBy('tanggal')->orderBy('id')->get();
    }

    private static function assignedIds(Project $project): array
    {
        return DB::table('project_workers')
            ->where('project_id', $project->id)
            ->whereNull('tgl_selesai')
            ->pluck('worker_id')->all();
    }

    // customer tidak punya permission 'lihat daftar proyek'
    private function bolehKelola(): bool
    {
        return $this->isContractor() || auth()->user()->can('lihat daftar proyek');
    }

    private function cekAkses(Project $project): void
    {
        $this->assertProjectAccess($project->id);
        abort_unless($this->bolehKelola(), 403);
    }

    public function assign(Request $request, Project $project)
    {
        $this->cekAkses($project);

        $aktif = fn () => DB::table('project_workers')
            ->where('project_id', $project->id)->whereNull('tgl_selesai');

        if ($request->filled('keluarkan')) {
            $request->validate(['keluarkan' => 'uuid']);
            $aktif()->where('worker_id', $request->keluarkan)
                ->update(['tgl_selesai' => today(), 'updated_at' => now()]);

            return back()->with('success', 'Tukang dikeluarkan dari proyek.');
        }

        $request->validate([
            'setting'               => 'required|array',
            'setting.*.worker_id'   => 'required|distinct|exists:workers,id',
            'setting.*.kategori'    => 'required|in:tukang,peladen',
            'setting.*.upah_jam'    => 'required|numeric|min:0',
            'setting.*.upah_lembur' => 'required|numeric|min:0',
        ], ['setting.*.worker_id.distinct' => 'Ada tukang yang dipilih dua kali.']);

        DB::transaction(function () use ($request, $project, $aktif) {
            foreach ($request->input('setting') as $row) {
                $lama = $aktif()->where('worker_id', $row['worker_id'])->lockForUpdate()->first();

                // setting yang sudah tersimpan tidak boleh diubah
                if ($lama && $lama->upah_jam !== null) continue;

                $data = [
                    'kategori'    => $row['kategori'],
                    'upah_jam'    => $row['upah_jam'],
                    'upah_lembur' => $row['upah_lembur'],
                    'updated_at'  => now(),
                ];

                if ($lama) {
                    $aktif()->where('worker_id', $row['worker_id'])->update($data);
                } else {
                    DB::table('project_workers')->insert($data + [
                        'project_id' => $project->id,
                        'worker_id'  => $row['worker_id'],
                        'tgl_mulai'  => today(),
                        'created_at' => now(),
                    ]);
                }
            }
        });

        return back()->with('success', 'Setting tukang disimpan.');
    }

    public function store(Request $request, Project $project)
    {
        $this->cekAkses($project);

        $request->validate([
            'tanggal'        => 'required|date|before_or_equal:today',
            'absen.*.jam'    => 'nullable|numeric|min:0|max:8',
            'absen.*.lembur' => 'nullable|numeric|min:0|max:8',
            'bukti'          => 'nullable|array|max:10',
            'bukti.*'        => 'file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $tgl = Carbon::parse($request->tanggal)->toDateString();

        // kategori dan upah diambil dari setting, bukan dari form
        $settings = DB::table('project_workers')
            ->where('project_id', $project->id)->whereNull('tgl_selesai')
            ->get()->keyBy('worker_id');

        $hadir = collect($request->input('absen', []))
            ->filter(fn ($d) => !empty($d['hadir']))
            ->only($settings->keys());

        if ($hadir->isEmpty()) {
            return back()->withInput()->withErrors('Centang minimal satu tukang.');
        }

        abort_if(
            BuildAttendance::where('project_id', $project->id)->where('tanggal', $tgl)->exists(),
            403, 'Absensi tanggal ini sudah dikunci.'
        );

        // satu tukang hanya bisa di satu proyek per tanggal
        $diProyekLain = BuildAttendance::where('tanggal', $tgl)
            ->where('project_id', '!=', $project->id)
            ->whereIn('worker_id', $hadir->keys())
            ->pluck('worker_id')->all();

        foreach ($hadir as $workerId => $data) {
            $nama = Worker::findOrFail($workerId)->user->fullname;
            $jam = (float) ($data['jam'] ?? 8);

            if (in_array($workerId, $diProyekLain)) {
                return back()->withInput()->withErrors("{$nama} sudah diabsen di proyek lain pada tanggal ini.");
            }
            if ($settings[$workerId]->upah_jam === null) {
                return back()->withInput()->withErrors("Lengkapi Setting Tukang untuk {$nama}.");
            }
            if ($jam + (float) ($data['lembur'] ?? 0) <= 0) {
                return back()->withInput()->withErrors("Jam kerja {$nama} masih kosong.");
            }
        }

        DB::transaction(function () use ($request, $hadir, $settings, $project, $tgl) {
            foreach ($hadir as $workerId => $data) {
                $s = $settings[$workerId];
                $jam = (float) ($data['jam'] ?? 8);
                $lembur = (float) ($data['lembur'] ?? 0);

                BuildAttendance::create([
                    'project_id'  => $project->id,
                    'worker_id'   => $workerId,
                    'tanggal'     => $tgl,
                    'kategori'    => $s->kategori,
                    'jam_kerja'   => $jam + $lembur,
                    'porsi'       => $jam / 8,
                    'jam_lembur'  => $lembur,
                    'upah_jam'    => $s->upah_jam,
                    'upah_lembur' => $s->upah_lembur,
                ]);
            }

            foreach ($request->file('bukti', []) as $file) {
                DB::table('build_attendance_files')->insert([
                    'project_id' => $project->id,
                    'tanggal'    => $tgl,
                    'path'       => $file->store("absensi/{$project->id}/{$tgl}", 'public'),
                    'nama_asli'  => $file->getClientOriginalName(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'Absensi disimpan dan dikunci.');
    }

    public function export(Request $request, Project $project)
    {
        $this->cekAkses($project);
        $request->validate([
            'dari'   => 'required|date',
            'sampai' => 'required|date',
            'format' => 'required|in:pdf,xlsx',
        ]);

        [$dari, $sampai] = self::periode();
        $absensi = self::riwayat($project, $dari, $sampai);
        abort_if($absensi->isEmpty(), 404, 'Belum ada absensi pada periode ini.');

        $data = compact('project', 'dari', 'sampai', 'absensi');
        $nama = "absensi-tukang-{$dari}_{$sampai}.{$request->format}";

        if ($request->format === 'xlsx') {
            return Excel::download(new class($data) implements FromView, ShouldAutoSize {
                public function __construct(private array $data) {}

                public function view(): View
                {
                    return view('build.absensi', $this->data + ['excel' => true]);
                }
            }, $nama);
        }

        $mpdf = new Mpdf(['format' => 'A4-L', 'tempDir' => storage_path('app/mpdf')]);
        $mpdf->WriteHTML(view('build.absensi', $data + ['excel' => false])->render());

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$nama}\"",
        ]);
    }
}