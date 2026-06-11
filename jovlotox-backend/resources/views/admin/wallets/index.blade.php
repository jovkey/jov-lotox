@extends('admin.layouts.app')
@section('title', 'Gestion des Wallets')

@section('content')

<div class="card">
    <div class="card-header">
        <div class="card-title">💰 Portefeuilles utilisateurs ({{ $wallets->total() }})</div>
        <a href="{{ route('admin.wallets.withdrawals') }}" class="btn btn-orange btn-sm">
            ⚠️ Retraits en attente
        </a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Utilisateur</th>
                    <th>Solde actuel</th>
                    <th>Total déposé</th>
                    <th>Total retiré</th>
                    <th>Total gagné</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($wallets as $wallet)
                <tr>
                    <td>
                        <div style="font-weight:600">{{ $wallet->user->display_name ?? '#' . $wallet->user_id }}</div>
                        <div style="font-size:11px;color:var(--text-sec)">
                            {{ $wallet->user->country_code }} {{ substr($wallet->user->phone,0,3) }}****
                        </div>
                    </td>
                    <td>
                        <strong style="font-size:16px;color:{{ $wallet->balance > 0 ? 'var(--blue)' : 'var(--text-sec)' }}">
                            {{ number_format($wallet->balance / 100, 0, ',', ' ') }}
                        </strong>
                        <span style="font-size:11px;color:var(--text-sec)"> FCFA</span>
                    </td>
                    <td style="color:var(--success)">{{ number_format($wallet->total_deposited / 100, 0, ',', ' ') }} FCFA</td>
                    <td style="color:var(--danger)">{{ number_format($wallet->total_withdrawn / 100, 0, ',', ' ') }} FCFA</td>
                    <td style="color:var(--gold);font-weight:700">{{ number_format($wallet->total_won / 100, 0, ',', ' ') }} FCFA</td>
                    <td>
                        <a href="{{ route('admin.wallets.show', $wallet) }}" class="btn btn-outline btn-sm">
                            ⚙️ Gérer
                        </a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align:center;padding:40px;">Aucun wallet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $wallets->links() }}</div>
</div>

@endsection
