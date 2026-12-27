<style>
    .work-status-cards {
        display: grid;
        grid-template-columns: repeat(1, minmax(0, 1fr));
        gap: 0.75rem;
        margin-bottom: 1rem;
    }
    @media (min-width: 640px) {
        .work-status-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1280px) {
        .work-status-cards { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
    .work-status-card {
        --work-status-accent: #475569;
        --work-status-soft: #f8fafc;
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.4rem;
        min-height: 5.25rem;
        padding: 0.95rem 1rem 0.95rem 1.25rem;
        border: 1px solid #e2e8f0;
        border-radius: 0.875rem;
        background: #ffffff;
        color: #0f172a;
        text-align: left;
        cursor: pointer;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: border-color 150ms, background-color 150ms, box-shadow 150ms, transform 150ms;
    }
    .work-status-card::before {
        content: '';
        position: absolute;
        inset-inline-start: 0.55rem;
        top: 1rem;
        bottom: 1rem;
        width: 3px;
        border-radius: 999px;
        background: var(--work-status-accent);
        opacity: 0.55;
    }
    .work-status-card:hover {
        border-color: var(--work-status-accent);
        transform: translateY(-1px);
    }
    .work-status-card:focus-visible {
        outline: 2px solid var(--work-status-accent);
        outline-offset: 2px;
    }
    .work-status-card.is-active {
        border-color: var(--work-status-accent);
        background: var(--work-status-soft);
        box-shadow: 0 0 0 1px var(--work-status-accent);
    }
    .work-status-card.is-active::before { opacity: 1; }
    .work-status-card--slate { --work-status-accent: #475569; --work-status-soft: #f1f5f9; }
    .work-status-card--warning { --work-status-accent: #d97706; --work-status-soft: #fffbeb; }
    .work-status-card--success { --work-status-accent: #059669; --work-status-soft: #ecfdf5; }
    .work-status-card--danger { --work-status-accent: #e11d48; --work-status-soft: #fff1f2; }
    .work-status-card__label {
        font-size: 0.8125rem;
        font-weight: 600;
        color: #475569;
    }
    .work-status-card.is-active .work-status-card__label { color: var(--work-status-accent); }
    .work-status-card__count {
        font-size: 1.75rem;
        font-weight: 700;
        line-height: 1;
        color: var(--work-status-accent);
    }
</style>

<div class="work-status-cards" role="group" aria-label="{{ __('admin.work_sessions.cards.aria_label') }}">
    @foreach ($statuses as $card)
        @php
            $isActive = $card['value'] === $activeStatus;
        @endphp

        <button type="button"
                wire:click="selectStatus('{{ $card['value'] ?? 'all' }}')"
                class="work-status-card work-status-card--{{ $card['tone'] }} {{ $isActive ? 'is-active' : '' }}"
                data-work-status-card="{{ $card['value'] ?? 'all' }}"
                aria-pressed="{{ $isActive ? 'true' : 'false' }}">
            <span class="work-status-card__label">{{ $card['label'] }}</span>
            <span class="work-status-card__count">{{ $card['count'] }}</span>
        </button>
    @endforeach
</div>
