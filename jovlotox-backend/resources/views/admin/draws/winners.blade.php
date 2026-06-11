@extends('admin.layouts.app')
@section('title', 'Gagnants — ' . $draw->draw_date->format('d/m/Y'))

@section('content')

<a href="{{ route('admin.draws.index') }}" class="btn btn-outline btn-sm" style="margin-bottom:20px;">← Historique</a>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

    {{-- Vrais gagnants (PAYÉS) --}}
    <div class="card">
        <div class="card-header" style="background:rgba(46,125,50,0.06);">
            <div>
                <div class="card-title" style="color:var(--success)">✅ 10 VRAIS Gagnants (Payés)</div>
                <small>Gain versé : {{ number_format($draw->unit_gain / 100, 0, ',', ' ') }} FCFA chacun</small>
            </div>
            <span class="badge badge-green">CONFIDENTIEL INTERNE</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Pos.</th>
                        <th>Profil</th>
                        <th>Gain</th>
                        <th>Paiement</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($realWinners as $winner)
                    <tr>
                        <td><strong>#{{ $winner->display_position }}</strong></td>
                        <td>
                            <div style="font-weight:600">{{ $winner->display_name }} {{ $winner->country_flag }}</div>
                            <div style="font-size:11px;color:var(--text-sec)">{{ $winner->display_phone }}</div>
                            <div style="font-size:10px;color:var(--text-sec)">User #{{ $winner->user_id }}</div>
                        </td>
                        <td style="font-weight:800;color:var(--success)">
                            +{{ number_format($winner->amount_won / 100, 0, ',', ' ') }} FCFA
                        </td>
                        <td>
                            <span class="badge {{ $winner->payment_status === 'paid' ? 'badge-green' : 'badge-orange' }}">
                                {{ $winner->payment_status === 'paid' ? '✅ Versé' : '⏳ En attente' }}
                            </span>
                            @if ($winner->paid_at)
                                <div style="font-size:10px;color:var(--text-sec)">{{ $winner->paid_at->format('H:i:s') }}</div>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Profils virtuels (0 versement) --}}
    <div class="card">
        <div class="card-header" style="background:rgba(97,97,97,0.05);">
            <div>
                <div class="card-title" style="color:var(--text-sec)">🤖 10 Profils Virtuels (0 FCFA versé)</div>
                <small style="color:var(--text-sec)">Affichés sur l'app mais non payés</small>
            </div>
            <span class="badge badge-grey">INTERNE UNIQUEMENT</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Pos.</th>
                        <th>Profil fictif affiché</th>
                        <th>Versement</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($virtualWinners as $winner)
                    <tr>
                        <td><strong>#{{ $winner->display_position }}</strong></td>
                        <td>
                            <div style="font-weight:600">{{ $winner->display_name }} {{ $winner->country_flag }}</div>
                            <div style="font-size:11px;color:var(--text-sec)">{{ $winner->display_phone }}</div>
                        </td>
                        <td>
                            <span class="badge badge-grey">⛔ 0 FCFA (virtuel)</span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Vue publique (ce que les clients voient) --}}
<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <div class="card-title">👁 Vue publique (ce que les clients voient)</div>
        <span class="badge badge-orange">Les 20 profils mélangés sans distinction</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Position</th>
                    <th>Profil affiché</th>
                    <th>Gain affiché</th>
                    <th>Type réel (interne)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($winners->sortBy('display_position') as $w)
                <tr style="{{ $w->winner_type === 'real' ? 'background:rgba(46,125,50,0.04)' : '' }}">
                    <td><strong>#{{ $w->display_position }}</strong></td>
                    <td>
                        {{ $w->country_flag }} <strong>{{ $w->display_name }}</strong>
                        <span style="color:var(--text-sec);font-size:12px"> · {{ $w->display_phone }}</span>
                    </td>
                    <td style="font-weight:700">
                        {{ number_format($draw->unit_gain / 100, 0, ',', ' ') }} FCFA
                    </td>
                    <td>
                        <span class="badge {{ $w->winner_type === 'real' ? 'badge-green' : 'badge-grey' }}">
                            {{ $w->winner_type === 'real' ? '✅ RÉEL (payé)' : '🤖 VIRTUEL (non payé)' }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@endsection
