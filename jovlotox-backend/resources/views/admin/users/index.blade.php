@extends('admin.layouts.app')
@section('title', 'Utilisateurs réels')

@section('content')

{{-- Barre de recherche --}}
<form method="GET" action="{{ route('admin.users.index') }}"
      style="display:flex;gap:12px;margin-bottom:24px;">
    <input type="text" name="search" value="{{ request('search') }}"
           placeholder="Rechercher par numéro ou nom..."
           style="flex:1;max-width:400px;">
    <button type="submit" class="btn btn-primary">🔍 Rechercher</button>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Réinitialiser</a>
    <label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;margin:0;">
        <input type="checkbox" name="banned" value="1" {{ request('banned') ? 'checked' : '' }}
               onchange="this.form.submit()">
        Bannis uniquement
    </label>
</form>

<div class="card">
    <div class="card-header">
        <div class="card-title">👥 Utilisateurs réels ({{ $users->total() }})</div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Joueur</th>
                    <th>Téléphone</th>
                    <th>WhatsApp</th>
                    <th>Wallet</th>
                    <th>Statut</th>
                    <th>Inscrit le</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                <tr>
                    <td style="color:var(--text-sec)">#{{ $user->id }}</td>
                    <td>
                        <div style="font-weight:600">{{ $user->display_name ?? 'Sans nom' }}</div>
                        <div style="font-size:11px;color:var(--text-sec)">Code : {{ $user->referral_code }}</div>
                    </td>
                    <td><code>{{ $user->country_code }} {{ substr($user->phone,0,3) }}****</code></td>
                    <td style="font-size:12px;color:var(--text-sec)">{{ $user->whatsapp_number ?? '—' }}</td>
                    <td>
                        <strong style="color:var(--blue)">
                            {{ number_format(($user->wallet?->balance ?? 0) / 100, 0, ',', ' ') }} FCFA
                        </strong>
                    </td>
                    <td>
                        @if ($user->is_banned)
                            <span class="badge badge-red">🚫 Banni</span>
                        @elseif (!$user->is_active)
                            <span class="badge badge-grey">Inactif</span>
                        @else
                            <span class="badge badge-green">✅ Actif</span>
                        @endif
                    </td>
                    <td style="font-size:12px;color:var(--text-sec)">{{ $user->created_at->format('d/m/Y') }}</td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="{{ route('admin.users.show', $user) }}"
                               class="btn btn-outline btn-sm">👁 Voir</a>
                            @if ($user->wallet)
                                <a href="{{ route('admin.wallets.show', $user->wallet) }}"
                                   class="btn btn-outline btn-sm">💰</a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--text-sec);">Aucun résultat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $users->links() }}</div>
</div>

@endsection
