@extends('admin.layouts.app')
@section('title', 'Retraits en attente')

@section('content')

@if ($withdrawals->isEmpty())
    <div class="card">
        <div class="card-body" style="text-align:center;padding:60px;">
            <div style="font-size:48px;margin-bottom:12px;">✅</div>
            <div style="font-size:18px;font-weight:700;">Aucun retrait en attente</div>
            <div style="color:var(--text-sec);margin-top:6px;">Tous les retraits ont été traités.</div>
        </div>
    </div>
@else

<div class="alert alert-warning">
    ⚠️ {{ $withdrawals->count() }} retrait(s) en attente de traitement FedaPay.
    Vérifiez le tableau de bord FedaPay pour confirmer les paiements.
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">⏳ Retraits en attente ({{ $withdrawals->count() }})</div>
        <div style="font-size:13px;color:var(--text-sec)">
            Total : <strong>{{ number_format($withdrawals->sum('amount') / 100, 0, ',', ' ') }} FCFA</strong>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Référence</th>
                    <th>Utilisateur</th>
                    <th>Montant</th>
                    <th>Numéro destinataire</th>
                    <th>Demandé le</th>
                    <th>FedaPay ID</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($withdrawals as $tx)
                <tr>
                    <td><code style="font-size:12px">{{ $tx->reference }}</code></td>
                    <td>
                        <div style="font-weight:600">{{ $tx->user->display_name ?? '#' . $tx->user_id }}</div>
                        <div style="font-size:11px;color:var(--text-sec)">
                            {{ $tx->user->country_code }} {{ substr($tx->user->phone,0,3) }}****
                        </div>
                    </td>
                    <td style="font-weight:800;color:var(--orange);font-size:15px;">
                        {{ number_format($tx->amount / 100, 0, ',', ' ') }} FCFA
                    </td>
                    <td>
                        @php $meta = is_array($tx->meta) ? $tx->meta : json_decode($tx->meta ?? '{}', true); @endphp
                        <code>{{ ($meta['country_code'] ?? '') . ' ' . ($meta['phone'] ?? '—') }}</code>
                    </td>
                    <td style="font-size:12px;color:var(--text-sec)">
                        {{ $tx->created_at->format('d/m/Y H:i') }}
                        <br><span style="color:var(--orange)">{{ $tx->created_at->diffForHumans() }}</span>
                    </td>
                    <td style="font-size:12px;color:var(--text-sec)">
                        {{ $tx->fedapay_id ?? '—' }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@endsection
