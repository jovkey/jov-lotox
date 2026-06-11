@extends('admin.layouts.app')
@section('title', 'Historique des tirages')

@section('content')

<div class="card">
    <div class="card-header">
        <div class="card-title">🕐 Historique complet des tirages</div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Cagnotte totale</th>
                    <th>Commission (25%)</th>
                    <th>C. Gagnante (75%)</th>
                    <th>Gain unitaire</th>
                    <th>Participants</th>
                    <th>Statut</th>
                    <th>Tiré à</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($draws as $draw)
                <tr>
                    <td><strong>{{ $draw->draw_date->format('d/m/Y') }}</strong></td>
                    <td style="font-weight:700">{{ number_format($draw->total_pool/100,0,',','') }} FCFA</td>
                    <td style="color:var(--danger)">{{ number_format($draw->commission_amount/100,0,',','') }} FCFA</td>
                    <td style="color:var(--success)">{{ number_format($draw->winning_pool/100,0,',','') }} FCFA</td>
                    <td style="font-weight:800;color:var(--orange)">{{ number_format($draw->unit_gain/100,0,',','') }} FCFA</td>
                    <td style="text-align:center">{{ $draw->participants_count }}</td>
                    <td>
                        <span class="badge {{ match($draw->status) {
                            'open'      => 'badge-blue',
                            'announced' => 'badge-orange',
                            'closed'    => 'badge-green',
                            default     => 'badge-grey'
                        } }}">{{ strtoupper($draw->status) }}</span>
                    </td>
                    <td style="font-size:12px;color:var(--text-sec)">
                        {{ $draw->drawn_at?->format('H:i') ?? '—' }}
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="{{ route('admin.draws.show', $draw) }}" class="btn btn-outline btn-sm">👁 Détails</a>
                            @if ($draw->status === 'closed')
                                <a href="{{ route('admin.draws.winners', $draw) }}" class="btn btn-outline btn-sm">🏆</a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" style="text-align:center;padding:40px;">Aucun tirage dans l'historique.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $draws->links() }}</div>
</div>

@endsection
