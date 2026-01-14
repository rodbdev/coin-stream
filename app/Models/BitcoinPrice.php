<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BitcoinPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'price',
        'currency',
        'source',
    ];

    protected $casts = [
        'price' => 'decimal:8',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Formatear precio para display
     */
    public function getFormattedPriceAttribute()
    {
        return number_format($this->price, 2) . ' ' . $this->currency;
    }

    /**
     * Scope para últimas 24 horas
     */
    public function scopeLast24Hours($query)
    {
        return $query->where('created_at', '>=', now()->subDay());
    }
}