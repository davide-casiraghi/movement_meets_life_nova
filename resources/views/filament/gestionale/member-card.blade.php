{{-- Card at the top of "Modifica Profilo" (Impostazioni > Collaboratori). --}}
<div class="gest-member-card">
    <span class="gest-avatar gest-avatar-lg" style="background: {{ $member->color }}">{{ $member->initials() }}</span>
    <div>
        <div class="gest-member-card-name">{{ $member->displayName() }}</div>
        <div class="gest-member-card-email">{{ $member->user->email }}</div>
    </div>
</div>
