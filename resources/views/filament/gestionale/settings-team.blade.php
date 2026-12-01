{{-- Impostazioni > Collaboratori (App\Filament\Pages\Concerns\ManagesCollaborators). --}}
<div class="gest-settings-body">
    <section class="gest-settings-card gest-team">
        <div class="gest-team-head">
            <div>
                <h2 class="gest-settings-card-title">Collaboratori</h2>
                <p class="gest-team-sub">Gestisci i tuoi collaboratori dando permessi di accesso al gestionale.</p>
            </div>
            {{ $this->inviteCollaboratorAction }}
        </div>

        <nav class="gest-team-tabs" role="tablist">
            @foreach (\App\Filament\Pages\Impostazioni::TEAM_TABS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $teamTab === $key ? 'true' : 'false' }}" wire:click="$set('teamTab', '{{ $key }}')" @class(['gest-team-tab', 'gest-team-tab-active' => $teamTab === $key])>{{ $label }}</button>
            @endforeach
        </nav>

        @if ($teamTab === 'list')
            @php($members = $this->members($teamStatus === 'active'))
            @php($logins = $this->lastLogins($members))
            <div class="gest-team-bar">
                <strong>Elenco collaboratori</strong>
                <div class="gest-seg">
                    <button type="button" wire:click="$set('teamStatus', 'active')" @class(['gest-seg-btn', 'gest-seg-btn-active' => $teamStatus === 'active'])>Attivi</button>
                    <button type="button" wire:click="$set('teamStatus', 'inactive')" @class(['gest-seg-btn', 'gest-seg-btn-active' => $teamStatus === 'inactive'])>Inattivi</button>
                </div>
            </div>
            <table class="gest-team-table">
                <thead><tr><th>Collaboratore</th><th>Ruolo</th><th>Ultimo accesso</th><th></th></tr></thead>
                <tbody>
                    @forelse ($members as $member)
                        <tr wire:key="member-{{ $member->id }}">
                            <td>
                                <div class="gest-team-person">
                                    <span class="gest-avatar" style="background: {{ $member->color }}">{{ $member->initials() }}</span>
                                    <div>
                                        <div class="gest-team-name">{{ $member->displayName() }} @if ($member->isOwner())<span title="Proprietario">👑</span>@endif</div>
                                        @if ($member->fullName())<div class="gest-team-email">{{ $member->user->email }}</div>@endif
                                    </div>
                                </div>
                            </td>
                            <td class="gest-team-role">{{ $member->roleLabel() }}</td>
                            <td>
                                @if ($member->isPending())
                                    <span class="gest-team-pending">Invito inviato il {{ $member->invited_at?->setTimezone(config('gestionale.timezone'))->format('d/m/Y') }}</span>
                                    @if ($member->invite_expires_at?->isPast())<span class="gest-team-expired">· scaduto</span>@endif
                                @else
                                    {{ $logins[$member->user_id] ?? '—' }}
                                @endif
                            </td>
                            <td class="gest-team-actions">
                                @if (! $member->isOwner() || auth()->user()->hasRole(\App\Models\User::PHYSIOTHERAPIST_ROLE))
                                    <button type="button" title="Modifica" wire:click="mountAction('editMember', { id: {{ $member->id }} })">
                                        <x-filament::icon icon="heroicon-s-pencil" class="gest-icon" />
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="gest-team-empty">{{ $teamStatus === 'active' ? 'Nessun collaboratore attivo.' : 'Nessun collaboratore inattivo.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        @elseif ($teamTab === 'fees')
            <div class="gest-team-bar"><strong>Accordi compensi</strong></div>
            <div class="gest-wip-box">
                <x-filament::icon icon="heroicon-o-wrench-screwdriver" class="gest-wip-icon" />
                <div class="gest-wip-title">In arrivo</div>
                <div class="gest-wip-text">Gli accordi sui compensi dei collaboratori saranno disponibili a breve.</div>
            </div>
        @else
            @include('filament.gestionale.settings-hours')
        @endif
    </section>
</div>
