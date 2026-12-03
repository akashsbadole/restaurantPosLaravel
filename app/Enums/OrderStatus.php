<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';

    case Preparing = 'preparing';

    case Ready = 'ready';

    case Served = 'served';

    case Completed = 'completed';

    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Preparing => 'Preparing',
            self::Ready => 'Ready',
            self::Served => 'Served',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-700',
            self::Preparing => 'bg-sky-100 text-sky-700',
            self::Ready => 'bg-violet-100 text-violet-700',
            self::Served => 'bg-emerald-100 text-emerald-700',
            self::Completed => 'bg-slate-200 text-slate-600',
            self::Cancelled => 'bg-red-100 text-red-700',
        };
    }

    /**
     * @return list<self>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Pending => [self::Preparing, self::Cancelled],
            self::Preparing => [self::Ready, self::Cancelled],
            self::Ready => [self::Served, self::Cancelled],
            self::Served => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->transitions(), true);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
