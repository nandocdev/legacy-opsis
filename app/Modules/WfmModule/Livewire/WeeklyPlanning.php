<?php

declare(strict_types=1);

namespace App\Modules\WfmModule\Livewire;

use App\Modules\PersonnelModule\Models\Team;
use App\Modules\WfmModule\Models\WeeklySchedule;
use Illuminate\Support\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

class WeeklyPlanning extends Component
{
    use WithPagination;

    public bool $showCreateModal = false;

    public ?string $nextWeekStart = null;

    public ?string $nextWeekEnd = null;

    public string $search = '';

    public string $yearFilter = '';

    public string $statusFilter = '';

    public ?string $newStartDate = null;

    public function updated($name): void
    {
        if (in_array($name, ['search', 'yearFilter', 'statusFilter'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'yearFilter', 'statusFilter']);
        $this->resetPage();
    }

    public function confirmCreateWeek(): void
    {
        $this->authorize('schedules.manage');

        $lastWeek = WeeklySchedule::orderBy('week_start_date', 'desc')->first();
        $startDate = $lastWeek
            ? Carbon::parse($lastWeek->week_start_date)->addWeek()->startOfWeek()
            : Carbon::now()->startOfWeek();

        $this->newStartDate = $startDate->toDateString();
        $this->nextWeekStart = $startDate->toDateString();
        $this->nextWeekEnd = $startDate->copy()->endOfWeek()->toDateString();
        $this->showCreateModal = true;
    }

    public function updatedNewStartDate(): void
    {
        if ($this->newStartDate) {
            try {
                $start = Carbon::parse($this->newStartDate)->startOfDay();
                $this->nextWeekStart = $start->toDateString();
                $this->nextWeekEnd = $start->copy()->addDays(6)->toDateString();
            } catch (\Throwable $th) {
                $this->nextWeekStart = null;
                $this->nextWeekEnd = null;
            }
        }
    }

    public function previewWeekNumber(): ?int
    {
        if (! $this->nextWeekStart) {
            return null;
        }

        try {
            return Carbon::parse($this->nextWeekStart)->weekOfYear;
        } catch (\Throwable $th) {
            return null;
        }
    }

    public function createNextWeek(): void
    {
        $this->authorize('schedules.manage');

        $this->validate([
            'newStartDate' => 'required|date',
        ], [], ['newStartDate' => 'fecha de inicio']);

        $start = Carbon::parse($this->newStartDate)->startOfDay();

        if ($start->dayOfWeekIso !== 1) {
            $this->addError('newStartDate', 'La semana debe iniciar un lunes (regla de planificación semanal).');

            return;
        }

        if (WeeklySchedule::whereDate('week_start_date', $start->toDateString())->exists()) {
            $this->addError('newStartDate', 'Ya existe una semana con esa fecha de inicio.');

            return;
        }

        $end = $start->copy()->addDays(6);

        WeeklySchedule::create([
            'week_start_date' => $start->toDateString(),
            'week_end_date' => $end->toDateString(),
            'status' => 'draft',
        ]);

        $this->showCreateModal = false;
        $this->reset(['nextWeekStart', 'nextWeekEnd', 'newStartDate']);

        \Flux::toast('Semana creada exitosamente.');
    }

    public function render()
    {
        $query = WeeklySchedule::withCount(['teamAssignments' => function ($query) {
            $query->where('day_of_week', 1);
        }]);

        if (filled($this->search)) {
            $term = trim($this->search);

            if (is_numeric($term)) {
                $query->whereRaw('EXTRACT(WEEK FROM week_start_date)::int = ?', [(int) $term]);
            } else {
                try {
                    $date = Carbon::parse($term)->toDateString();
                    $query->whereDate('week_start_date', '<=', $date)->whereDate('week_end_date', '>=', $date);
                } catch (\Throwable $th) {
                    $query->whereRaw('1 = 0');
                }
            }
        }

        if (filled($this->yearFilter)) {
            $query->whereYear('week_start_date', (int) $this->yearFilter);
        }

        if (filled($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        // Contadores globales (sin filtros) para el resumen
        $totals = [
            'total' => WeeklySchedule::count(),
            'draft' => WeeklySchedule::where('status', 'draft')->count(),
            'published' => WeeklySchedule::where('status', 'published')->count(),
        ];

        $weeks = $query->orderBy('week_start_date', 'desc')->paginate(10);

        $years = WeeklySchedule::selectRaw('DISTINCT EXTRACT(YEAR FROM week_start_date)::int as year')
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->toArray();

        return view('wfm::livewire.weekly-planning', [
            'weeks' => $weeks,
            'totals' => $totals,
            'years' => $years,
            'totalTeams' => Team::active()->count(),
            'today' => Carbon::now()->toDateString(),
        ]);
    }
}
