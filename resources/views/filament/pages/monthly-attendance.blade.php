<x-filament-panels::page>
    @php
        $matrix = $this->getAttendanceMatrix();
    @endphp

    <style>
        .attendance-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 1rem;
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 0.875rem;
            background: #ffffff;
        }
        .attendance-toolbar__group {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 0.5rem;
        }
        .attendance-toolbar label {
            display: block;
            margin-bottom: 0.25rem;
            font-size: 0.75rem;
            font-weight: 600;
            color: #475569;
        }
        .attendance-toolbar input[type="month"] {
            height: 2.25rem;
            padding: 0 0.75rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            background: #ffffff;
            font-size: 0.875rem;
            color: #0f172a;
        }
        .attendance-btn {
            height: 2.25rem;
            padding: 0 0.85rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            background: #ffffff;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            transition: background-color 150ms, border-color 150ms;
        }
        .attendance-btn:hover {
            border-color: #6366f1;
            background: #eef2ff;
            color: #3730a3;
        }
        .attendance-legend {
            margin: 0;
            font-size: 0.8125rem;
            color: #64748b;
        }
        .attendance-table-wrap {
            overflow-x: auto;
            border: 1px solid #e2e8f0;
            border-radius: 0.875rem;
            background: #ffffff;
        }
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8125rem;
            color: #0f172a;
        }
        .attendance-table th,
        .attendance-table td {
            min-width: 2.25rem;
            padding: 0.5rem 0.4rem;
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #eef2f7;
            text-align: center;
            white-space: nowrap;
        }
        .attendance-table thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: #f8fafc;
            font-size: 0.75rem;
            font-weight: 700;
            color: #475569;
        }
        .attendance-table tbody tr:last-child td {
            border-bottom: 0;
        }
        .attendance-table tbody tr:hover td {
            background: #f8fafc;
        }
        .attendance-table th.attendance-name,
        .attendance-table td.attendance-name {
            min-width: 8.5rem;
            padding-left: 0.85rem;
            padding-right: 0.85rem;
            text-align: left;
        }
        .attendance-table th.attendance-rb,
        .attendance-table td.attendance-rb {
            min-width: 3rem;
        }
        .attendance-cell {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.65rem;
            height: 1.65rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 700;
        }
        .attendance-cell--worked {
            background: #dcfce7;
            color: #166534;
        }
        .attendance-cell--overtime {
            background: #fee2e2;
            color: #991b1b;
            box-shadow: inset 0 0 0 1px #fca5a5;
        }
        .attendance-cell--not-worked {
            background: #f1f5f9;
            color: #94a3b8;
        }
        .attendance-cell--hours {
            width: auto;
            min-width: 2rem;
            padding: 0 0.35rem;
            border-radius: 0.5rem;
        }
        .attendance-total {
            font-weight: 800;
            color: #0f172a;
            background: #f8fafc;
        }
        .attendance-empty {
            padding: 2rem 1rem;
            text-align: center;
            color: #64748b;
        }
    </style>

    <div class="attendance-toolbar">
        <div class="attendance-toolbar__group">
            <button type="button" class="attendance-btn" wire:click="previousMonth" aria-label="{{ __('admin.attendance.previous') }}">
                &larr; {{ __('admin.attendance.previous') }}
            </button>
            <div>
                <label for="attendance-month">{{ __('admin.attendance.month') }}</label>
                <input id="attendance-month" type="month" wire:model.live="month" value="{{ $matrix['month'] }}">
            </div>
            <button type="button" class="attendance-btn" wire:click="nextMonth" aria-label="{{ __('admin.attendance.next') }}">
                {{ __('admin.attendance.next') }} &rarr;
            </button>
            <button type="button" class="attendance-btn" wire:click="currentMonth">
                {{ __('admin.attendance.current') }}
            </button>
        </div>

        <p class="attendance-legend">{{ __('admin.attendance.legend_hours') }}</p>
    </div>

    <div class="attendance-table-wrap">
        <table class="attendance-table" data-attendance-table data-attendance-month="{{ $matrix['month'] }}">
            <thead>
                <tr>
                    <th class="attendance-rb">{{ __('admin.attendance.rb') }}</th>
                    <th class="attendance-name">{{ __('admin.attendance.first_name') }}</th>
                    <th class="attendance-name">{{ __('admin.attendance.last_name') }}</th>
                    @foreach ($matrix['days'] as $day)
                        <th title="{{ __('admin.attendance.day', ['day' => $day]) }}">{{ $day }}</th>
                    @endforeach
                    <th class="attendance-total" title="{{ __('admin.attendance.total_hours') }}">{{ __('admin.attendance.total_short') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($matrix['rows'] as $row)
                    <tr data-attendance-row="{{ $row['rb'] }}">
                        <td class="attendance-rb">{{ $row['rb'] }}</td>
                        <td class="attendance-name">{{ $row['first_name'] }}</td>
                        <td class="attendance-name">{{ $row['last_name'] }}</td>
                        @foreach ($matrix['days'] as $day)
                            @php($cell = $row['days'][$day])
                            <td>
                                @if ($cell['worked'])
                                    <span @class([
                                        'attendance-cell',
                                        'attendance-cell--hours',
                                        'attendance-cell--worked' => ! $cell['overtime'],
                                        'attendance-cell--overtime' => $cell['overtime'],
                                    ]) title="{{ __('admin.attendance.cell_hours', ['hours' => $cell['label']]) }}">
                                        {{ $cell['label'] }}
                                    </span>
                                @else
                                    <span class="attendance-cell attendance-cell--not-worked" title="{{ __('admin.attendance.not_worked') }}">0</span>
                                @endif
                            </td>
                        @endforeach
                        <td class="attendance-total">{{ $row['total_label'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 4 + count($matrix['days']) }}" class="attendance-empty">
                            {{ __('admin.attendance.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
