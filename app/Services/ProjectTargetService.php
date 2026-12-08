<?php

namespace App\Services;

use App\Models\Project;
use Carbon\Carbon;

class ProjectTargetService
{
    /**
     * Satu baris per minggu (M1, M2, ...), mengikuti week_labels proyek.
     *  - target    = gerak Kurva S Rencana minggu itu x target total
     *  - realisasi = gerak progres fisik laporan mingguan minggu itu x target total
     */
    public function build(Project $project): array
    {
        $target = $project->target;
        $O      = (int) ($target->omset ?? 0);
        $P      = (int) ($target->profit ?? 0);
        $total  = ['omset' => $O, 'cost' => $O - $P, 'profit' => $P];

        $rencana = collect($project->getKurvaRencanaData())->keyBy('week');   // kumulatif %, null di minggu Justek
        $fisik   = collect($project->getKurvaSData())->sortBy('week')->keyBy('week'); // kumulatif %

        // minggu laporan terakhir = minggu terakhir yang progresnya naik (aturan yang sama dengan garis biru Kurva S)
        $lastWeek = 0;
        $prev     = 0.0;
        foreach ($fisik as $w => $d) {
            if ($d['progress'] > $prev + 0.0001) $lastWeek = $w;
            $prev = $d['progress'];
        }

        $now      = now()->startOfDay();
        $zero     = ['omset' => 0, 'cost' => 0, 'profit' => 0];
        $prevR    = 0.0;
        $prevF    = 0.0;
        $prevKumT = $zero;
        $prevKumR = $zero;
        $weeks    = [];
        $posisi   = ['minggu' => null, 'rencana_pct' => 0, 'fisik_pct' => 0, 'rencana' => $zero, 'real' => $zero];

        foreach ($project->week_labels as $l) {
            $w     = $l['week_no'];
            $start = Carbon::createFromFormat('d/m/Y', $l['start'])->startOfDay();

            /* ----- TARGET minggu ini (dari Kurva S Rencana) ----- */
            $rCum  = min(100.0, (float) ($rencana[$w]['progress'] ?? $prevR));
            $rWeek = $rCum - $prevR;
            $kumT  = $this->rupiah($O, $P, $rCum);
            $t     = $this->selisih($kumT, $prevKumT);

            /* ----- REALISASI minggu ini (dari laporan mingguan) ----- */
            $real = $realKum = $fCum = $fWeek = null;
            if ($w <= $lastWeek && ! $start->gt($now)) {
                $fCum    = min(100.0, (float) ($fisik[$w]['progress'] ?? $prevF));
                $fWeek   = $fCum - $prevF;
                $realKum = $this->rupiah($O, $P, $fCum);
                $real    = $this->selisih($realKum, $prevKumR);

                $prevF    = $fCum;
                $prevKumR = $realKum;

                if ($w === $lastWeek) {
                    $posisi = ['minggu' => $w, 'rencana_pct' => round($rCum, 2), 'fisik_pct' => round($fCum, 2),
                               'rencana' => $kumT, 'real' => $realKum];
                }
            }

            $weeks[] = [
                'week'          => $w,
                'label'         => 'M' . $w,
                'range'         => $l['label'],
                'justek'        => ! empty($l['is_justek']),
                'rencana_pct'   => round($rWeek, 2),          // gerak rencana minggu ini (%)
                'rencana_kum'   => round($rCum, 2),
                'target'        => $t,
                'target_kum'    => $kumT,
                'fisik_pct'     => $fWeek === null ? null : round($fWeek, 2),  // gerak realisasi minggu ini (%)
                'fisik_kum'     => $fCum === null ? null : round($fCum, 2),
                'real'          => $real,
                'real_kum'      => $realKum,
            ];

            $prevR    = $rCum;
            $prevKumT = $kumT;
        }

        return [
            'target' => $target ? $total : null,
            'weeks'  => $weeks,
            'posisi' => $posisi,
            'nilai_kontrak'   => $project->nilai_kontrak,
            'kontrak_berubah' => $target && (int) $target->omset !== (int) $project->nilai_kontrak,
        ];
    }

    /** Nilai kumulatif omset/cost/profit pada persentase tertentu. Cost = omset - profit. */
    private function rupiah(int $O, int $P, float $pct): array
    {
        $o = (int) round($O * $pct / 100);
        $p = (int) round($P * $pct / 100);

        return ['omset' => $o, 'cost' => $o - $p, 'profit' => $p];
    }

    private function selisih(array $a, array $b): array
    {
        return ['omset' => $a['omset'] - $b['omset'], 'cost' => $a['cost'] - $b['cost'], 'profit' => $a['profit'] - $b['profit']];
    }
}