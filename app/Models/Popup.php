<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PopupFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * News/offer popup on the homepage (admin: /admin/popups). One at a time:
 * the newest live popup is shown.
 *
 * @property ?CarbonImmutable $starts_on
 * @property ?CarbonImmutable $ends_on
 */
class Popup extends Model
{
    /** @use HasFactory<PopupFactory> */
    use HasFactory;

    protected $fillable = ['title', 'body', 'image_path', 'button_label', 'button_url', 'starts_on', 'ends_on', 'active'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'active' => 'boolean',
        ];
    }

    /** Active and today (shop timezone) lies within starts_on..ends_on (inclusive). */
    public function scopeLive(Builder $query): void
    {
        $today = self::today();

        $query->where('active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_on')->orWhereDate('starts_on', '<=', $today))
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today));
    }

    /** The popup the homepage shows: newest live one, or null. */
    public static function current(): ?self
    {
        return static::query()->live()->latest('id')->first();
    }

    /** "live" | "scheduled" | "expired" | "off" (for the admin list). */
    public function state(): string
    {
        $today = self::today();

        return match (true) {
            ! $this->active => 'off',
            $this->starts_on !== null && $this->starts_on->toDateString() > $today => 'scheduled',
            $this->ends_on !== null && $this->ends_on->toDateString() < $today => 'expired',
            default => 'live',
        };
    }

    private static function today(): string
    {
        return CarbonImmutable::now(config('shop.timezone'))->toDateString();
    }
}
