<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    use HasUuid;

    protected $table = 'offers';
    protected $keyType = 'string';
    public $incrementing = false;
    public $timestamps = false;

    protected $casts = [
        'approved_at' => 'datetime',
        'contract_date' => 'date', // sekalian rapihin
    ];

    protected $fillable = [
        'project_id',
        'design_package_id',
        'rab_package_id',
        'rab_process_id',
        'offer_number',
        'offer_type',
        'offer_date',
        'contact_name',
        'volume',
        'subtotal',
        'subtotal_after_discount',
        'satuan',
        'price_meter',
        'total_price',
        'discount',
        'extra_discount',
        'tax_rate',
        'total_tax',
        'shipping',
        'grand_total',
        'notes',
        'created_by',
        'contract_number',
        'contract_date',
        'approved_at',
        'approved_by'
    ];

    public function items()
    {
        return $this->hasMany(OfferItem::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function package()
    {
        return $this->belongsTo(DesignPackage::class, 'design_package_id');
    }

        public function rabpackage()
    {
        return $this->belongsTo(RabPackage::class, 'rab_package_id');
    }

    public function rab()
{
    return $this->belongsTo(RabProcess::class, 'rab_process_id');
}

    public function groupedItems()
{
    return $this->items
        ->groupBy('category')
        ->map(function ($items) {
            return $items;
        });
}
/**
 * Total akhir penawaran (= nilai kontrak), rumus sama dengan blade buildoffer
 * (baris "TOTAL AKHIR").
 */
public function getTotalAkhirAttribute(): int
{
    $rab = $this->rab;

    if (! $rab) {
        return (int) round((float) ($this->grand_total ?? 0));
    }

    $subtotal = $rab->items->reduce(
        fn ($carry, $item) => bcadd($carry, (string) ($item->total ?? '0'), 3),
        '0.000'
    );

    $discount      = (string) ($this->discount ?? '0.000');
    $taxRate       = (string) ($this->tax_rate ?? '0.000');
    $shipping      = (string) ($this->shipping ?? '0.000');
    $extraDiscount = (string) ($this->extra_discount ?? '0.000');

    $afterDiscount = bcsub($subtotal, $discount, 3);
    $totalTax      = bcmul($afterDiscount, bcdiv($taxRate, '100', 6), 3);
    $grand         = bcadd(bcadd($afterDiscount, $totalTax, 3), $shipping, 3);

    // pembulatan ke bawah per Rp 100.000, lalu dikurangi extra discount
    $rounded = bcmul(bcdiv(bcdiv($grand, '1', 0), '1000000', 0), '1000000', 3);
    $akhir   = bcsub($rounded, $extraDiscount, 3);

    return bccomp($akhir, '0.000', 3) < 0 ? 0 : (int) bcdiv($akhir, '1', 0);
}
}
