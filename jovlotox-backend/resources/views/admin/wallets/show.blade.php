@extends('admin.layouts.app')
@section('title', 'Wallet — ' . ($wallet->user->display_name ?? '#' . $wallet->user_id))

@section('content')

<a href="{{ route('admin.wallets.index') }}" class="btn btn-outline btn-sm" style="margin-bottom:20px;">← Wallets</a>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;">

    {{-- Solde actuel --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title">💰 Solde — {{ $wallet->user->display_name ?? 'Joueur' }}</div>
        </div>
        <div class="card-body">
            <div style="text-align:center;padding:20px 0;">
                <div style="font-size:42px;font-weight:900;color:var(--blue)">
                    {{ number_format($wallet->balance / 100, 0, ',', ' ') }}
                </div>
                <div style="font-size:16px;color:var(--text-sec);margin-top:4px;">FCFA disponibles</div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-top:10px;">
                <div style="text-align:center;background:rgba(46,125,50,0.07);border-radius:8px;padding:10px;">
                    <div style="font-weight:700;color:var(--success)">{{ number_format($wallet->total_deposited/100,0,',','') }}</div>
                    <div style="font-size:10px;color:var(--text-sec)">Déposé</div>
                </div>
                <div style="text-align:center;background:rgba(198,40,40,0.07);border-radius:8px;padding:10px;">
                    <div style="font-weight:700;color:var(--danger)">{{ number_format($wallet->total_withdrawn/100,0,',','') }}</div>
                    <div style="font-size:10px;color:var(--text-sec)">Retiré</div>
                </div>
                <div style="text-align:center;background:rgba(255,215,0,0.15);border-radius:8px;padding:10px;">
                    <div style="font-weight:700;color:#B8860B">{{ number_format($wallet->total_won/100,0,',','') }}</div>
                    <div style="font-size:10px;color:var(--text-sec)">Gagné</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Ajustement manuel --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title">⚙️ Ajustement manuel</div>
            <span class="badge badge-orange">Admin uniquement</span>
        </div>
        <div class="card-body">
            <div class="alert alert-warning">
                ⚠️ Tout ajustement est enregistré dans les logs avec votre identité admin.
            </div>

            {{-- Crédit --}}
            <form method="POST" action="{{ route('admin.wallets.credit', $wallet) }}" style="margin-bottom:20px;">
                @csrf
                <div style="font-size:13px;font-weight:700;color:var(--success);margin-bottom:10px;">
                    ➕ Créditer le wallet
                </div>
                <div style="display:flex;gap:8px;">
                    <input type="number" name="amount_fcfa" placeholder="Montant (FCFA)" min="1"
                           style="flex:1;" required>
                    <input type="text" name="reason" placeholder="Motif (litige, bonus...)"
                           style="flex:2;" required>
                    <button type="submit" class="btn btn-outline btn-sm"
                            style="color:var(--success);border-color:var(--success);flex-shrink:0;"
                            onclick="return confirm('Confirmer ce crédit ?')">+ Créditer</button>
                </div>
            </form>

            {{-- Débit --}}
            <form method="POST" action="{{ route('admin.wallets.debit', $wallet) }}">
                @csrf
                <div style="font-size:13px;font-weight:700;color:var(--danger);margin-bottom:10px;">
                    ➖ Débiter le wallet
                </div>
                <div style="display:flex;gap:8px;">
                    <input type="number" name="amount_fcfa" placeholder="Montant (FCFA)" min="1"
                           style="flex:1;" required>
                    <input type="text" name="reason" placeholder="Motif obligatoire"
                           style="flex:2;" required>
                    <button type="submit" class="btn btn-danger btn-sm"
                            style="flex-shrink:0;"
                            onclick="return confirm('⚠️ Confirmer ce débit ? Cette action est irréversible.')">- Débiter</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Historique transactions --}}
<div class="card">
    <div class="card-header">
        <div class="card-title">📋 Historique des transactions</div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Référence</th>
                    <th>Type</th>
                    <th>Montant</th>
                    <th>Avant</th>
                    <th>Après</th>
                    <th>Statut</th>
                    <th>Date</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $tx)
                <tr>
                    <td><code style="font-size:11px">{{ $tx->reference }}</code></td>
                    <td>
                        <span class="badge {{ match($tx->type) {
                            'deposit'    => 'badge-green',
                            'withdrawal' => 'badge-orange',
                            'win'        => 'badge-gold',
                            'bet'        => 'badge-blue',
                            default      => 'badge-grey'
                        } }}">{{ ucfirst($tx->type) }}</span>
                    </td>
                    <td style="font-weight:700;color:{{ in_array($tx->type,['deposit','win']) ? 'var(--success)' : 'var(--danger)' }}">
                        {{ in_array($tx->type,['deposit','win']) ? '+' : '-' }}{{ number_format($tx->amount/100,0,',','') }}
                    </td>
                    <td style="font-size:12px;color:var(--text-sec)">{{ number_format($tx->balance_before/100,0,',','') }}</td>
                    <td style="font-size:12px;color:var(--text-sec)">{{ number_format($tx->balance_after/100,0,',','') }}</td>
                    <td>
                        <span class="badge {{ $tx->status === 'completed' ? 'badge-green' : 'badge-orange' }}">
                            {{ $tx->status }}
                        </span>
                    </td>
                    <td style="font-size:12px;color:var(--text-sec)">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                    <td style="font-size:12px;color:var(--text-sec)">{{ Str::limit($tx->description, 40) }}</td>
                </tr>
                @empty
                <tr><td colspan="8" style="text-align:center;padding:40px;">Aucune transaction.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $transactions->links() }}</div>
</div>

@endsection
