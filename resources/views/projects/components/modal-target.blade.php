@php
    $target       = $project->target;
    $nilaiKontrak = (int) $project->nilai_kontrak;
    $savedOm      = (int) ($target->omset  ?? 0);
    $savedPf      = (int) ($target->profit ?? 0);
    $berubah      = $savedOm > 0 && $savedOm !== $nilaiKontrak;
@endphp

<style>
    .pt{--ink:#13211F;--muted:#62726F;--line:#DCE4E2;--head:#F6F9F8;--brand:#000;--brand-soft:#D9EEEA;--good:#544a1e;--bad:#C2410C}
    .pt .modal-content{border-radius:16px;border:1px solid var(--line)}
    .pt-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px}
    .pt-grid label{font-size:13px;font-weight:700;margin-bottom:4px;display:block}
    .pt-input{display:flex;align-items:center;border:1px solid var(--line);border-radius:10px;overflow:hidden;background:#fff}
    .pt-input span{padding:0 10px;color:var(--muted);background:var(--head);align-self:stretch;display:flex;align-items:center;font-size:13px}
    .pt-input input{border:0;outline:0;padding:9px 10px;width:100%;text-align:right;font-variant-numeric:tabular-nums}
    .pt-input input[readonly]{background:var(--head);cursor:default}
    .pt-input:focus-within{border-color:var(--brand);box-shadow:0 0 0 3px var(--brand-soft)}
    .pt-hint{display:block;margin-top:4px;font-size:12px;min-height:16px;color:var(--muted)}
    .pt-sum{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:16px}
    .pt-sum > div{border:1px solid var(--line);border-radius:12px;padding:10px 12px;background:var(--head)}
    .pt-sum small{display:block;color:var(--muted);font-size:12px}
    .pt-sum b{font-size:15px;font-variant-numeric:tabular-nums}
    .pt-sum .sub{font-size:12px;color:var(--muted);font-weight:600}
    .pt-sum.is-ok > div{border-color:var(--good)}
    .pt-err{display:none;margin-top:14px;background:#FDE8E0;color:var(--bad);font-weight:600;padding:10px 14px;border-radius:12px}
    .pt-warn{margin-bottom:14px;background:#FFF8E1;color:#7A5B00;font-weight:600;padding:10px 14px;border-radius:12px;font-size:13px}
    .pt-btn{background:var(--brand);color:#fff;border:0;font-weight:700;padding:8px 18px;border-radius:999px;cursor:pointer}
    .pt-btn:hover{filter:brightness(1.1)}
    .pt-btn.ghost{background:var(--head);color:var(--ink);border:1px solid var(--line)}
    .pt-btn:disabled{opacity:.45;cursor:not-allowed;filter:none}
    @media (max-width:575.98px){.pt-sum{grid-template-columns:1fr}}
</style>

<div class="modal modal-blur fade pt" id="modalAturTarget" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" id="formProjectTarget"
              action="{{ route('projects.target.update', $project->id) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="targets[profit]" id="ptHPf" value="0">

            <div class="modal-header">
                <h3 class="modal-title" style="font-weight:400">Target Proyek</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                <div class="text-muted mb-3" style="font-size:13px">
                    Omset mengikuti nilai kontrak proyek. Isi profit, cost = Omset − Profit.
                    Target per minggu otomatis mengikuti gerak Kurva S.
                </div>

                @if($nilaiKontrak <= 0)
                    <div class="pt-warn" style="background:#FDE8E0;color:var(--bad)">
                        Nilai kontrak proyek belum ada, jadi target belum bisa diatur.
                    </div>
                @elseif($berubah)
                    <div class="pt-warn">
                        Nilai kontrak berubah dari Rp {{ number_format($savedOm, 0, ',', '.') }}
                        menjadi Rp {{ number_format($nilaiKontrak, 0, ',', '.') }}.
                        Periksa target profit lalu simpan ulang.
                    </div>
                @endif

                <div class="pt-grid">
                    <div style="grid-column:1/-1">
                        <label>Omset (nilai kontrak)</label>
                        <div class="pt-input"><span>Rp</span><input type="text" id="ptOm" readonly tabindex="-1"></div>
                        <small class="pt-hint">Diambil dari nilai kontrak proyek</small>
                    </div>
                    <div>
                        <label>Profit (%)</label>
                        <div class="pt-input"><input type="text" inputmode="decimal" id="ptPct" placeholder="0"><span>%</span></div>
                        <small class="pt-hint">Persentase profit dari omset</small>
                    </div>
                    <div>
                        <label>Profit (Rp)</label>
                        <div class="pt-input"><span>Rp</span><input type="text" inputmode="numeric" id="ptNom" placeholder="0"></div>
                        <small class="pt-hint">Isi salah satu, yang lain menyesuaikan</small>
                    </div>
                </div>

                <div class="pt-sum" id="ptSum">
                    <div><small>Omset</small><b id="ptSumOm">Rp 0</b></div>
                    <div><small>Cost</small><b id="ptSumC">Rp 0</b> <span class="sub" id="ptSumCP"></span></div>
                    <div><small>Profit</small><b id="ptSumPf">Rp 0</b> <span class="sub" id="ptSumPfP"></span></div>
                </div>

                <div class="pt-err" id="ptErr"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="pt-btn ghost" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="pt-btn" id="ptSimpan">Simpan Target</button>
            </div>
        </form>
    </div>
</div>

@push('js')
<script>
(() => {
    const $ = id => document.getElementById(id);
    const form = $('formProjectTarget');

    const rp     = n => (n < 0 ? '-' : '') + 'Rp ' + Math.abs(Math.round(n)).toLocaleString('id-ID');
    const fmt    = n => n ? Math.round(n).toLocaleString('id-ID') : '';
    const fmtP   = (p, d = 2) => (Math.round(p * 10 ** d) / 10 ** d).toLocaleString('id-ID', {maximumFractionDigits: d});
    const digits = s => parseInt((s || '').replace(/\D/g, ''), 10) || 0;
    const num    = s => { const v = parseFloat((s || '').replace(/[^0-9,]/g, '').replace(',', '.')); return isNaN(v) ? 0 : v; };

    const O = {{ $nilaiKontrak }};          // omset = nilai kontrak (tetap)
    const S = {pct: 0, pn: 0};

    const validasi = () => {
        if (O <= 0)    return 'Nilai kontrak proyek belum ada.';
        if (S.pn <= 0) return 'Isi profit terlebih dahulu.';
        if (S.pn > O)  return 'Profit tidak boleh lebih besar dari omset.';
        return '';
    };

    const recalc = () => {
        $('ptSumOm').textContent  = rp(O);
        $('ptSumPf').textContent  = rp(S.pn);
        $('ptSumC').textContent   = rp(Math.max(0, O - S.pn));
        $('ptSumPfP').textContent = S.pn > 0 ? `(${fmtP(S.pct, 1)}%)` : '';
        $('ptSumCP').textContent  = S.pn > 0 ? `(${fmtP(100 - S.pct, 1)}%)` : '';
        $('ptHPf').value = S.pn;

        const ok = validasi() === '';
        $('ptSum').classList.toggle('is-ok', ok);
        $('ptSimpan').disabled = !ok;
    };

    // ketik % -> Rp menyesuaikan
    $('ptPct').addEventListener('input', () => {
        $('ptPct').value = $('ptPct').value.replace(/[^0-9,]/g, '');
        S.pct = num($('ptPct').value);
        S.pn  = O > 0 ? Math.round(O * S.pct / 100) : 0;
        $('ptNom').value = fmt(S.pn);
        recalc();
    });

    // ketik Rp -> % menyesuaikan
    $('ptNom').addEventListener('input', () => {
        S.pn = digits($('ptNom').value);
        $('ptNom').value = fmt(S.pn);
        S.pct = O > 0 ? S.pn / O * 100 : 0;
        $('ptPct').value = S.pn > 0 ? fmtP(S.pct) : '';
        recalc();
    });

    form.addEventListener('input', () => { $('ptErr').style.display = 'none'; });
    form.addEventListener('submit', e => {
        const pesan = validasi();
        if (pesan) { e.preventDefault(); $('ptErr').textContent = pesan; $('ptErr').style.display = 'block'; }
    });

    // isi awal
    $('ptOm').value = fmt(O);
    S.pn  = {{ $savedPf }};
    S.pct = O > 0 ? S.pn / O * 100 : 0;
    $('ptPct').value = S.pn > 0 ? fmtP(S.pct) : '';
    $('ptNom').value = fmt(S.pn);
    recalc();
})();
</script>
@endpush