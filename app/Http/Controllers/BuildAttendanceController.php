<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesContractorProject;
use App\Models\BuildAttendance;
use App\Models\Project;
use App\Models\Worker;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Mpdf\Mpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\BuildDailyReport;
use App\Models\BuildDailyWorker;
use Illuminate\Support\Facades\Storage;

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
                ->where('project_id', $project->id)->get()
                ->groupBy(fn ($f) => Carbon::parse($f->tanggal)->toDateString()),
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
                    'upah_jam'    => $row['upah_jam'] / 8, // form mengirim upah harian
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
            'absen.*.jam' => 'nullable|in:4,8',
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
            $jam = (float) ($data['jam'] ?? 0);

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
                $jam = (float) ($data['jam'] ?? 0);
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
        self::syncLaporan($project->id, $tgl);
        return back()->with('success', 'Absensi disimpan dan dikunci.');
    }
    public function update(Request $request, Project $project, BuildAttendance $attendance)
{
    $this->cekAkses($project);
    abort_unless($attendance->project_id == $project->id, 404);

    $data = $request->validate([
        'jam'       => 'required|numeric|in:0,4,8',
        'lembur' => 'required|numeric|min:0|max:8',
    ]);

    $jam = (float) $data['jam'];
    $lembur = (float) $data['lembur'];

    if ($jam + $lembur <= 0) {
        return back()->withErrors('Jam kerja tidak boleh kosong. Pakai tombol Hapus kalau tukang tidak hadir.');
    }

    $attendance->update([
        'jam_kerja'  => $jam + $lembur,
        'porsi'      => $jam / 8,
        'jam_lembur' => $lembur,
    ]);

    return back()->with('success', 'Absensi diperbarui.');
}

public function destroy(Project $project, BuildAttendance $attendance)
{
    $this->cekAkses($project);
    abort_unless($attendance->project_id == $project->id, 404);

    $attendance->delete();
    self::syncLaporan($project->id, Carbon::parse($attendance->tanggal)->toDateString());
    return back()->with('success', 'Absensi dihapus.');
}
public function destroyTanggal(Project $project, string $tanggal)
{
    $this->cekAkses($project);
    $tgl = Carbon::parse($tanggal)->toDateString();

    BuildAttendance::where('project_id', $project->id)->where('tanggal', $tgl)->delete();
    self::syncLaporan($project->id, $tgl);

    return back()->with('success', 'Absensi tanggal tersebut dihapus.');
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
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Absensi Tukang');

            $sheet->fromArray([
                'Tanggal', 'Nama Tukang', 'Kategori', 'Jam', 'Upah/jam',
                'Lembur (jam)', 'Lembur/jam', 'Total',
            ], null, 'A1');

            $r = 2;
            foreach ($absensi as $a) {
                $sheet->setCellValue("A{$r}", Carbon::parse($a->tanggal)->format('d/m/Y'));
                // disimpan sebagai teks, supaya nama tidak pernah dibaca sebagai rumus
                $sheet->setCellValueExplicit("B{$r}", $a->worker->user->fullname, DataType::TYPE_STRING);
                $sheet->setCellValue("C{$r}", ucfirst($a->kategori));
                $sheet->setCellValue("D{$r}", $a->jam_kerja - $a->jam_lembur);
                $sheet->setCellValue("E{$r}", (float) $a->upah_jam);
                $sheet->setCellValue("F{$r}", (float) $a->jam_lembur);
                $sheet->setCellValue("G{$r}", (float) $a->upah_lembur);
                $sheet->setCellValue("H{$r}", "=D{$r}*E{$r}+F{$r}*G{$r}");
                $r++;
            }

            $akhir = $r - 1;
            $sheet->setCellValue("A{$r}", 'Total');
            $sheet->setCellValue("H{$r}", "=SUM(H2:H{$akhir})");

            $sheet->getStyle('A1:H1')->getFont()->setBold(true);
            $sheet->getStyle("A{$r}:H{$r}")->getFont()->setBold(true);
            foreach (['E', 'G', 'H'] as $kolom) {
                $sheet->getStyle("{$kolom}2:{$kolom}{$r}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
            }
            foreach (range('A', 'H') as $kolom) {
                $sheet->getColumnDimension($kolom)->setAutoSize(true);
            }

            return response()->streamDownload(
                fn () => (new Xlsx($spreadsheet))->save('php://output'),
                $nama,
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
            );
        }

        $mpdf = new Mpdf(['format' => 'A4-L', 'tempDir' => storage_path('app/mpdf')]);
        $mpdf->WriteHTML(view('build.absensi', $data + ['excel' => false])->render());

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$nama}\"",
        ]);
    }
    public static function untukLaporan(Project $project): array
{
    $tanggal = fn ($t) => Carbon::parse($t)->toDateString();

    $absensi = BuildAttendance::with('worker.user')
        ->where('project_id', $project->id)->orderBy('id')->get()
        ->groupBy(fn ($a) => $tanggal($a->tanggal))
        ->map(fn ($grup) => $grup->map(fn ($a) => [
            'id'       => $a->worker_id,
            'nama'     => $a->worker->user->fullname,
            'kategori' => ucfirst($a->kategori),
        ])->values());

    $bukti = DB::table('build_attendance_files')
        ->where('project_id', $project->id)->get()
        ->groupBy(fn ($f) => $tanggal($f->tanggal))
        ->map(fn ($grup) => $grup->map(fn ($f) => [
            'nama' => $f->nama_asli,
            'url'  => asset('storage/' . $f->path),
        ])->values());

    return [$absensi, $bukti];
}
public static function syncLaporan($projectId, $tanggal, array $alat = []): void
{
    $report = BuildDailyReport::where('project_id', $projectId)
        ->whereDate('tanggal', $tanggal)->where('is_libur', false)->first();

    if (! $report) return;

    $ids = BuildAttendance::where('project_id', $projectId)
        ->where('tanggal', $tanggal)->pluck('worker_id');

    // tukang yang absensinya sudah dihapus (baris manual lama tidak disentuh)
    BuildDailyWorker::where('daily_report_id', $report->id)
        ->whereNotNull('worker_id')->whereNotIn('worker_id', $ids)->delete();
    // kalau tanggal ini punya absensi, baris manual lama diganti
    if ($ids->isNotEmpty()) {
        BuildDailyWorker::where('daily_report_id', $report->id)
            ->whereNull('worker_id')->delete();
    }
    foreach ($ids as $id) {
        $row = BuildDailyWorker::firstOrNew(['daily_report_id' => $report->id, 'worker_id' => $id]);
        $row->jumlah = 1;
        if (array_key_exists($id, $alat)) $row->alat = $alat[$id];
        $row->save();
    }

    $files = DB::table('build_attendance_files')
        ->where('project_id', $projectId)->where('tanggal', $tanggal)->get();

    foreach ($files as $f) {
        // disalin, supaya hapus foto di laporan tidak menghapus bukti absensi
        $path = "daily/tenaga/{$report->id}-" . basename($f->path);

        if ($report->documentations()->where('file_path', $path)->exists()) continue;
        if (! Storage::disk('public')->exists($f->path)) continue;

        Storage::disk('public')->copy($f->path, $path);

        $report->documentations()->create([
            'category'  => 'tenaga',
            'file_path' => $path,
            'file_name' => $f->nama_asli,
            'file_type' => Storage::disk('public')->mimeType($f->path) ?: 'application/octet-stream',
        ]);
    }
}
}