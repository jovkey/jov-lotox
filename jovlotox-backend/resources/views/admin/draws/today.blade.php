@extends('admin.layouts.app')
@section('title', 'Tirage du jour — ' . now()->format('d/m/Y'))

@section('content')

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;">

    {{-- Calcul algorithmique temps réel --}}
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">🧮 Algorithme du tirage</div>
                <small style="color:var(--text-sec)"><span class="live-dot"></span> Mise à jour en temps réel</small>
            </div>
            <span class="badge {{ match($draw->status) {
                'open'      => 'badge-blue',
                'announced' => 'badge-orange',
                'closed'    => 'badge-green',
                default     => 'badge-grey'
            } }}">
                {{ strtoupper($draw->status) }}
            </span>
        </div>
        <div class="card-body">

            {{-- Formule visuelle --}}
            <div style="background:var(--surface);border-radius:12px;padding:20px;font-family:monospace;font-size:13px;line-height:2.2;">

                <div style="display:flex;justify-content:space-between;">
                    <span style="color:var(--text-sec)">Cagnotte totale (CT)</span>
                    <strong id="rt-pool">{{ number_format($stats['total_pool_fcfa'], 0, ',', ' ') }} FCFA</strong>
                </div>

                <div style="border-top:1px dashed var(--border);margin:8px 0;"></div>

                <div style="display:flex;justify-content:space-between;">
                    <span style="color:var(--danger)">Commission 25% = CT × 0.25</span>
                    <strong style="color:var(--danger)" id="rt-commission">{{ number_format($stats['commission_fcfa'], 0, ',', ' ') }} FCFA</strong>
                </div>

                <div style="display:flex;justify-content:space-between;">
                    <span style="color:var(--success)">Cagnotte gagnante = CT × 0.75</span>
                    <strong style="color:var(--success)" id="rt-winning">{{ number_format($stats['winning_pool_fcfa'], 0, ',', ' ') }} FCFA</strong>
                </div>

                <div style="border-top:1px dashed var(--border);margin:8px 0;"></div>

                <div style="display:flex;justify-content:space-between;">
                    <span style="color:var(--orange);font-weight:700;">Gain unitaire = C.Gagnante ÷ 10</span>
                    <strong style="color:var(--orange);font-size:18px;" id="rt-unit">
                        {{ number_format($stats['unit_gain_fcfa'], 0, ',', ' ') }} FCFA
                    </strong>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:16px;">
                <div style="text-align:center;background:rgba(21,101,192,0.06);border-radius:10px;padding:14px;">
                    <div style="font-size:24px;font-weight:900;color:var(--blue)" id="rt-participants">
                        {{ $stats['participants'] }}
                    </div>
                    <div style="font-size:11px;color:var(--text-sec);margin-top:3px;">Participants</div>
                </div>
                <div style="text-align:center;background:rgba(255,109,0,0.06);border-radius:10px;padding:14px;">
                    <div style="font-size:24px;font-weight:900;color:var(--orange)" id="rt-bets">
                        {{ $stats['bets_count'] }}
                    </div>
                    <div style="font-size:11px;color:var(--text-sec);margin-top:3px;">Mises placées</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Actions manuelles --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title">⚙️ Contrôles du tirage</div>
        </div>
        <div class="card-body">
            <div class="alert alert-warning">
                ⚠️ Les tirages sont déclenchés automatiquement à <strong>17h00</strong> (annonce) et <strong>20h00</strong> (tirage). Les déclenchements manuels ci-dessous sont pour les urgences uniquement.
            </div>

            @if ($draw->status === 'open')
                <div style="margin-bottom:16px;">
                    <h4 style="margin-bottom:10px;font-size:14px;">📢 Étape 1 — Annoncer le gain (17h00)</h4>
                    <form method="POST" action="{{ route('admin.draws.announce') }}">
                        @csrf
                        <button type="submit" class="btn btn-orange" style="width:100%"
                                onclick="return confirm('Confirmer l\'annonce du gain unitaire maintenant ?')">
                            Déclencher l'annonce manuellement
                        </button>
                    </form>
                </div>
            @endif

            @if ($draw->status === 'announced')
                <div style="margin-bottom:16px;">
                    <h4 style="margin-bottom:10px;font-size:14px;">🎰 Étape 2 — Exécuter le tirage (20h00)</h4>
                    <form method="POST" action="{{ route('admin.draws.execute') }}" x-data="{ code: '' }">
                        @csrf
                        <input type="text" name="confirm_code" x-model="code"
                               placeholder="Tapez EXECUTE-DRAW pour activer"
                               style="margin-bottom:10px;font-family:monospace;text-transform:uppercase;">
                        <button type="submit" class="btn btn-orange" style="width:100%"
                                :disabled="code !== 'EXECUTE-DRAW'">
                            🎰 Lancer le tirage et verser les gains
                        </button>
                    </form>
                </div>
            @endif

            @if ($draw->status === 'closed')
                <div class="alert alert-success">
                    ✅ Tirage terminé à {{ $draw->drawn_at?->format('H:i') }}
                    <br>Gains versés à {{ $draw->paid_at?->format('H:i') }}
                </div>
                <a href="{{ route('admin.draws.winners', $draw) }}" class="btn btn-primary" style="width:100%">
                    Voir les 20 gagnants (réels + virtuels)
                </a>
            @endif

            {{-- Infos sécurité --}}
            @if ($draw->draw_hash)
                <div style="margin-top:16px;background:var(--surface);border-radius:10px;padding:14px;">
                    <div style="font-size:11px;font-weight:700;color:var(--text-sec);letter-spacing:1px;text-transform:uppercase;margin-bottom:6px;">
                        Hash de vérifiabilité
                    </div>
                    <code style="font-size:11px;word-break:break-all;color:var(--text-sec)">{{ $draw->draw_hash }}</code>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Liste des mises du jour --}}
<div class="card">
    <div class="card-header">
        <div class="card-title">🎫 Mises du jour ({{ $draw->bets->count() }})</div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Ticket</th>
                    <th>Joueur</th>
                    <th>Montant</th>
                    <th>Heure</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($draw->bets->take(20) as $bet)
                <tr>
                    <td><code style="font-size:12px">{{ $bet->ticket_number }}</code></td>
                    <td style="color:var(--text-sec)">
                        Joueur #{{ $bet->user_id }}
                    </td>
                    <td style="font-weight:700">{{ number_format($bet->amount / 100, 0, ',', ' ') }} FCFA</td>
                    <td style="color:var(--text-sec);font-size:12px">{{ $bet->created_at->format('H:i:s') }}</td>
                    <td>
                        <span class="badge {{ match($bet->status) {
                            'pending' => 'badge-blue',
                            'won'     => 'badge-gold',
                            'lost'    => 'badge-grey',
                            default   => 'badge-grey'
                        } }}">{{ ucfirst($bet->status) }}</span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" style="text-align:center;color:var(--text-sec);padding:32px;">Aucune mise pour le moment.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection

@push('scripts')
<script>
    async function refreshTodayStats() {
        const res  = await fetch('{{ route('admin.stats.realtime') }}');
        const data = await res.json();

        document.getElementById('rt-pool').textContent        = fmt(data.total_pool_fcfa)   + ' FCFA';
        document.getElementById('rt-commission').textContent  = fmt(data.commission_fcfa)   + ' FCFA';
        document.getElementById('rt-winning').textContent     = fmt(data.winning_pool_fcfa) + ' FCFA';
        document.getElementById('rt-unit').textContent        = fmt(data.unit_gain_fcfa)    + ' FCFA';
        document.getElementById('rt-participants').textContent= fmt(data.participants);
        document.getElementById('rt-bets').textContent        = fmt(data.bets_count);
    }

    function fmt(n) {
        return new Intl.NumberFormat('fr-FR').format(n);
    }

    setInterval(refreshTodayStats, 15_000); // refresh toutes les 15s
</script>
@endpush
