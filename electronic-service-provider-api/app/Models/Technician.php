<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Technician extends Model
{
    protected $table = 'technicians';

    protected $fillable = [
        'user_id',
        'employee_code',
        'experience_years',
        'specialization',
        'aadhaar_number',
        'is_available',
        'rating',
        'total_jobs_completed',
        'daily_job_limit',
        'current_daily_count',
        'daily_count_date',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'rating' => 'decimal:2',
            'daily_job_limit' => 'integer',
            'current_daily_count' => 'integer',
            'daily_count_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function technicianAssignments(): HasMany
    {
        return $this->hasMany(TechnicianAssignment::class);
    }

    public function technicianDocuments(): HasMany
    {
        return $this->hasMany(TechnicianDocument::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Check if the technician has available capacity for a given date.
     * If no date is provided, checks against today.
     */
    public function hasDailyCapacity(?Carbon $date = null): bool
    {
        $targetDate = $date ? $date->copy()->startOfDay() : Carbon::today();

        // Reset count if date has changed
        if ($this->daily_count_date && $this->daily_count_date->lt($targetDate)) {
            $this->update([
                'current_daily_count' => 0,
                'daily_count_date' => $targetDate,
            ]);
            return true;
        }

        // If no date set yet, initialize
        if (!$this->daily_count_date) {
            $this->update([
                'current_daily_count' => 0,
                'daily_count_date' => $targetDate,
            ]);
            return true;
        }

        // If the target date matches the tracked date, check against active assignments for that date
        // rather than just the counter, to account for cancelled/completed bookings
        if ($this->daily_count_date->isSameDay($targetDate)) {
            $activeCount = $this->activeAssignmentsForDate($targetDate);
            return $activeCount < $this->daily_job_limit;
        }

        return $this->current_daily_count < $this->daily_job_limit;
    }

    /**
     * Increment the daily job count.
     */
    public function incrementDailyCount(): void
    {
        $today = Carbon::today();

        if (!$this->daily_count_date || $this->daily_count_date->lt($today)) {
            $this->update([
                'current_daily_count' => 1,
                'daily_count_date' => $today,
            ]);
        } else {
            $this->increment('current_daily_count');
        }
    }

    /**
     * Get the remaining daily capacity for a given date.
     */
    public function remainingDailyCapacity(?Carbon $date = null): int
    {
        $targetDate = $date ?? Carbon::today();
        $this->hasDailyCapacity($targetDate); // Ensure count is reset if needed
        $activeCount = $this->activeAssignmentsForDate($targetDate);
        return max(0, $this->daily_job_limit - $activeCount);
    }

    /**
     * Get active assignments count for a given date.
     */
    public function activeAssignmentsForDate(Carbon $date): int
    {
        return TechnicianAssignment::where('technician_id', $this->id)
            ->whereHas('booking', function ($q) use ($date) {
                $q->where('booking_date', $date->format('Y-m-d'))
                  ->whereIn('booking_status', ['pending', 'confirmed', 'technician_assigned', 'in_progress']);
            })
            ->count();
    }

    /**
     * Check if technician is available for a specific date and time.
     */
    public function isAvailableForBooking(Carbon $bookingDate): bool
    {
        return $this->is_available && $this->hasDailyCapacity($bookingDate);
    }
}
