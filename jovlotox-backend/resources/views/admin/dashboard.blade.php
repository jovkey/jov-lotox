@extends('admin.layouts.app')
@section('title', 'Dashboard — Temps réel')

@section('content')

{{-- ── Stats Grid (temps réel) ── --}}
<div class="stats-grid" id="stats-grid">

    <div class="stat-card blue">
        <div class="stat-icon blue">💰</div>
        <div class="stat-value" id="stat-pool">
            {{ number_format($stats['today_pool_fcfa'], 0, ',', ' ') }}
        </div>
        <div class="stat-label">Cagnotte du jour (FCFA)</div>
    </div>

    <div class="stat-card orange">
        <div class="stat-icon orange">🏆</div>
        <div class="stat-value" id="stat-unit-gain">
            {{ $stats['today_unit_gain'] > 0 ? number_format($stats['today_unit_gain'], 0, ',', ' ') : '—' }}
        </div>
        <div class="stat-label">Gain unitaire (FCFA/gagnant)</div>
    </div>

    <div class="stat-card green">
        <div class="stat-icon green">👥</div>
        <div class="stat-value" id="stat-participants">
            {{ number_format($stats['today_participants'], 0, ',', ' ') }}
        </div>
        <div class="stat-label">Participants aujourd'hui</div>
    </div>

    <div class="stat-card gold">
        <div class="stat-icon gold">📊</div>
        <div class="stat-value">{{ number_format($stats['total_real_users'], 0, ',', ' ') }}</div>
        <div class="stat-label">Utilisateurs réels inscrits</div>
    </div>

    <div class="stat-card blue">
        <div class="stat-icon blue">⬇️</div>
        <div class="stat-value">{{ number_format($stats['deposits_today'], 0, ',', ' ') }}</div>
        <div class="stat-label">Dépôts du jour (FCFA)</div>
    </div>

    <div class="stat-card orange">
        <div class="stat-icon orange">⬆️</div>
        <div class="stat-value">{{ number_format($stats['withdrawals_today'], 0, ',', ' ') }}</div>
        <div class="stat-label">Retraits du jour (FCFA)</div>
    </div>

</div>

{{-- ── Ligne 2 : Tirage + Récent ── --}}
<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:24px;">

    {{-- Tirage en cours --}}
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">🎰 Tirage du jour</div>
                <div style="font-size:12px;color:var(--text-sec);margin-top:2px">
                    {{ now()->format('d/m/Y') }}
                </div>
            </div>
            <span class="badge {{ match($stats['today_status']) {
                'open'      => 'badge-blue',
                'announced' => 'badge-orange',
                'closed'    => 'badge-green',
                default     => 'badge-grey'
            } }}">
                {{ match($stats['today_status']) {
                    'open'      => '🟢 Ouvert',
                    'announced' => '📢 Annoncé',
                    'closed'    => '✅ Terminé',
                    default     => $stats['today_status']
                } }}
            </span>
        </div>
        <div class="card-body">
            {{-- Décomposition des fonds --}}
            <div style="margin-bottom:16px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                    <span style="font-size:13px;color:var(--text-sec)">Cagnotte totale</span>
                    <strong id="calc-pool">{{ number_format($stats['today_pool_fcfa'], 0, ',', ' ') }} FCFA</strong>
                </div>
                <div style="height:6px;background:#E8ECF0;border-radius:3px;margin-bottom:12px;overflow:hidden;">
                    <div style="height:100%;background:var(--blue);border-radius:3px;width:100%;"></div>
                </div>

                <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
                    <span style="font-size:13px;color:var(--danger)">⬅ Commission (25%)</span>
                    <strong style="color:var(--danger)" id="calc-commission">
                        {{ number_format($stats['today_commission_fcfa'], 0, ',', ' ') }} FCFA
                    </strong>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:16px;">
                    <span style="font-size:13px;color:var(--success)">✅ Cagnotte gagnante (75%)</span>
                    <strong style="color:var(--success)" id="calc-winning">
                        {{ number_format($stats['today_winning_pool'], 0, ',', ' ') }} FCFA
                    </strong>
                </div>

                <div style="background:rgba(255,109,0,0.08);border:1px solid rgba(255,109,0,0.2);border-radius:10px;padding:14px;text-align:center;">
                    <div style="font-size:11px;font-weight:700;color:var(--orange);letter-spacing:1px;text-transform:uppercase;margin-bottom:4px;">
                        Gain unitaire (÷ 10)
                    </div>
                    <div style="font-size:28px;font-weight:900;color:var(--orange)" id="calc-unit">
                        {{ number_format($stats['today_unit_gain'], 0, ',', ' ') }} FCFA
                    </div>
                </div>
            </div>

            {{-- Actions manuelles --}}
            @if($stats['today_status'] === 'open')
                <form method="POST" action="{{ route('admin.draws.announce') }}"
                      onsubmit="return confirm('Confirmer l\'annonce du gain unitaire ?')">
                    @csrf
                    <button type="submit" class="btn btn-orange" style="width:100%">
                        📢 Annoncer le gain manuellement (17h00)
                    </button>
                </form>
            @elseif($stats['today_status'] === 'announced')
                <form method="POST" action="{{ route('admin.draws.execute') }}"
                      x-data="{ code: '' }">
                    @csrf
                    <div style="margin-bottom:10px;">
                        <input type="text" name="confirm_code" x-model="code"
                               placeholder="Tapez EXECUTE-DRAW pour confirmer"
                               style="text-transform:uppercase;font-family:monospace;">
                    </div>
                    <button type="submit" class="btn btn-orange" style="width:100%"
                            :disabled="code !== 'EXECUTE-DRAW'">
                        🎰 Lancer le tirage manuellement (20h00)
                    </button>
                </form>
            @else
                <div class="alert alert-success">✅ Tirage terminé. <a href="{{ route('admin.draws.today') }}" style="color:var(--blue)">Voir les résultats →</a></div>
            @endif
        </div>
    </div>

    {{-- Graphique 7 jours --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title">📈 Cagnotte — 7 derniers jours</div>
        </div>
        <div class="card-body">
            <canvas id="chartPool" height="200"></canvas>
        </div>
    </div>
</div>

{{-- ── Transactions récentes ── --}}
<div class="card">
    <div class="card-header">
        <div class="card-title">💳 Transactions récentes</div>
        <a href="{{ route('admin.wallets.transactions') }}" class="btn btn-outline btn-sm">Voir tout →</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Référence</th>
                    <th>Utilisateur</th>
                    <th>Type</th>
                    <th>Montant</th>
                    <th>Statut</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($recentTransactions as $tx)
                <tr>
                    <td><code style="font-size:12px;color:var(--text-sec)">{{ $tx->reference }}</code></td>
                    <td>
                        <div style="font-weight:600">{{ $tx->user->display_name ?? 'Inconnu' }}</div>
                        <div style="font-size:11px;color:var(--text-sec)">{{ $tx->user->country_code }} {{ substr($tx->user->phone,0,2) }}****</div>
                    </td>
                    <td>
                        <span class="badge {{ match($tx->type) {
                            'deposit'    => 'badge-green',
                            'withdrawal' => 'badge-orange',
                            'win'        => 'badge-gold',
                            'bet'        => 'badge-blue',
                            default      => 'badge-grey'
                        } }}">
                            {{ match($tx->type) {
                                'deposit'    => '⬇ Dépôt',
                                'withdrawal' => '⬆ Retrait',
                                'win'        => '🏆 Gain',
                                'bet'        => '🎰 Mise',
                                default      => $tx->type
                            } }}
                        </span>
                    </td>
                    <td style="font-weight:700;color:{{ in_array($tx->type,['deposit','win']) ? 'var(--success)' : 'var(--text)' }}">
                        {{ in_array($tx->type,['deposit','win']) ? '+' : '-' }}
                        {{ number_format($tx->amount / 100, 0, ',', ' ') }} FCFA
                    </td>
                    <td>
                        <span class="badge {{ $tx->status === 'completed' ? 'badge-green' : ($tx->status === 'pending' ? 'badge-orange' : 'badge-red') }}">
                            {{ ucfirst($tx->status) }}
                        </span>
                    </td>
                    <td style="color:var(--text-sec);font-size:12px">{{ $tx->created_at->format('d/m · H:i') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // ── Graphique cagnotte 7 jours ──
    const ctx = document.getElementById('chartPool').getContext('2d');
    const recentDraws = @json($stats['recent_draws']);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: recentDraws.map(d => d.date).reverse(),
            datasets: [
                {
                    label: 'Cagnotte totale',
                    data: recentDraws.map(d => d.pool).reverse(),
                    backgroundColor: 'rgba(21,101,192,0.15)',
                    borderColor: 'rgba(21,101,192,0.8)',
                    borderWidth: 2,
                    borderRadius: 6,
                },
                {
                    label: 'Gain unitaire',
                    data: recentDraws.map(d => d.unit_gain).reverse(),
                    backgroundColor: 'rgba(255,109,0,0.15)',
                    borderColor: 'rgba(255,109,0,0.8)',
                    borderWidth: 2,
                    borderRadius: 6,
                },
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom', labels: { font: { family: 'Inter' } } }
            },
            scales: {
                y: { ticks: { callback: v => v.toLocaleString('fr-FR') + ' F' } }
            }
        }
    });

    // ── Mise à jour temps réel toutes les 30 secondes ──
    async function refreshStats() {
        try {
            const res  = await fetch('{{ route('admin.stats.realtime') }}');
            const data = await res.json();

            document.getElementById('stat-pool').textContent =
                new Intl.NumberFormat('fr-FR').format(data.total_pool_fcfa);
            document.getElementById('stat-unit-gain').textContent =
                data.unit_gain_fcfa > 0
                    ? new Intl.NumberFormat('fr-FR').format(data.unit_gain_fcfa)
                    : '—';
            document.getElementById('stat-participants').textContent =
                new Intl.NumberFormat('fr-FR').format(data.participants);
            document.getElementById('calc-pool').textContent =
                new Intl.NumberFormat('fr-FR').format(data.total_pool_fcfa) + ' FCFA';
            document.getElementById('calc-commission').textContent =
                new Intl.NumberFormat('fr-FR').format(data.commission_fcfa) + ' FCFA';
            document.getElementById('calc-winning').textContent =
                new Intl.NumberFormat('fr-FR').format(data.winning_pool_fcfa) + ' FCFA';
            document.getElementById('calc-unit').textContent =
                new Intl.NumberFormat('fr-FR').format(data.unit_gain_fcfa) + ' FCFA';
        } catch (e) {
            console.warn('Refresh stats failed', e);
        }
    }

    setInterval(refreshStats, 30_000);
</script>
@endpush
