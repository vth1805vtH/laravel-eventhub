<?php

namespace App\Models;

use Database\Factories\TicketTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['event_id', 'name', 'description', 'price_cents', 'quantity', 'sold', 'sales_start', 'sales_end'])]
class TicketType extends Model
{
    /** @use HasFactory<TicketTypeFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['price_cents' => 'integer', 'quantity' => 'integer', 'sold' => 'integer', 'sales_start' => 'datetime', 'sales_end' => 'datetime'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function getAvailableAttribute(): int
    {
        return max(0, $this->quantity - $this->sold);
    }
}
