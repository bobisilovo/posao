<?php

namespace App\Filament\Resources\WorkSessions\Pages;

use App\Enums\WorkSessionStatus;
use App\Filament\Resources\WorkSessions\WorkSessionResource;
use App\Models\User;
use App\Models\WorkSession;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;

class ListWorkSessions extends ListRecords
{
    protected static string $resource = WorkSessionResource::class;

    #[Url(as: 'status')]
    public ?string $status = null;

    public function mount(): void
    {
        $this->status = WorkSessionStatus::tryFrom((string) $this->status)?->value;

        parent::mount();
    }

    public function selectStatus(string $status): void
    {
        $this->status = WorkSessionStatus::tryFrom($status)?->value;

        $this->resetPage();
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getHeader(): ?View
    {
        return view('filament.work-sessions.status-cards', [
            'statuses' => $this->getStatusCards(),
            'activeStatus' => $this->status,
        ]);
    }

    /**
     * @return list<array{value: ?string, label: string, count: int, tone: string}>
     */
    public function getStatusCards(): array
    {
        $actor = auth()->user();
        $query = WorkSession::query();

        if ($actor instanceof User) {
            $query->visibleTo($actor);
        } else {
            $query->whereRaw('1 = 0');
        }

        $counts = $query
            ->selectRaw('approval_status, COUNT(*) as aggregate')
            ->groupBy('approval_status')
            ->pluck('aggregate', 'approval_status');

        return [
            [
                'value' => null,
                'label' => __('admin.work_sessions.cards.all'),
                'count' => (int) $counts->sum(),
                'tone' => 'slate',
            ],
            [
                'value' => WorkSessionStatus::Pending->value,
                'label' => WorkSessionStatus::Pending->getLabel(),
                'count' => (int) ($counts[WorkSessionStatus::Pending->value] ?? 0),
                'tone' => 'warning',
            ],
            [
                'value' => WorkSessionStatus::Approved->value,
                'label' => WorkSessionStatus::Approved->getLabel(),
                'count' => (int) ($counts[WorkSessionStatus::Approved->value] ?? 0),
                'tone' => 'success',
            ],
            [
                'value' => WorkSessionStatus::Rejected->value,
                'label' => WorkSessionStatus::Rejected->getLabel(),
                'count' => (int) ($counts[WorkSessionStatus::Rejected->value] ?? 0),
                'tone' => 'danger',
            ],
        ];
    }
}
