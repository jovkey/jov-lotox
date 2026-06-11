@extends('admin.layouts.app')
@section('title', 'Profils Virtuels')

@section('content')

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <p style="color:var(--text-sec);font-size:13px;margin-top:4px;">
            Ces profils alimentent les 10 faux gagnants affichés lors du tirage. Ils ne reçoivent aucun argent.
        </p>
    </div>
    <div style="display:flex;gap:10px;">
        <button onclick="document.getElementById('import-modal').style.display='flex'"
                class="btn btn-outline">📥 Import en masse</button>
        <a href="{{ route('admin.virtual.create') }}" class="btn btn-primary">+ Ajouter un profil</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title">🤖 Profils virtuels ({{ $users->total() }})</div>
        <span class="badge badge-grey">CONFIDENTIEL — Non visible sur l'app client</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#ID</th>
                    <th>Nom affiché</th>
                    <th>Téléphone</th>
                    <th>Pays</th>
                    <th>Créé le</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                <tr>
                    <td style="color:var(--text-sec)">#{{ $user->id }}</td>
                    <td><strong>{{ $user->display_name }}</strong></td>
                    <td><code>{{ $user->country_code }} {{ $user->phone }}</code></td>
                    <td>
                        <span style="font-size:20px">
                            @php
                                $flags = ['+228'=>'🇹🇬','+225'=>'🇨🇮','+221'=>'🇸🇳','+229'=>'🇧🇯',
                                          '+226'=>'🇧🇫','+233'=>'🇬🇭','+223'=>'🇲🇱','+224'=>'🇬🇳','+222'=>'🇲🇷'];
                            @endphp
                            {{ $flags[$user->country_code] ?? '🌍' }}
                        </span>
                        {{ $user->country_code }}
                    </td>
                    <td style="color:var(--text-sec);font-size:12px">{{ $user->created_at->format('d/m/Y H:i') }}</td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="{{ route('admin.virtual.edit', $user) }}" class="btn btn-outline btn-sm">✏️</a>
                            <form method="POST" action="{{ route('admin.virtual.destroy', $user) }}"
                                  onsubmit="return confirm('Supprimer ce profil virtuel ?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">🗑</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align:center;padding:40px;color:var(--text-sec);">
                        Aucun profil virtuel. <a href="{{ route('admin.virtual.create') }}" style="color:var(--blue)">En créer un →</a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $users->links() }}</div>
</div>

{{-- Modal Import en masse --}}
<div id="import-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:200;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:20px;padding:32px;width:560px;max-width:90vw;max-height:80vh;overflow-y:auto;">
        <h3 style="margin-bottom:16px;">📥 Import en masse de profils virtuels</h3>

        <form method="POST" action="{{ route('admin.virtual.bulk_import') }}" id="bulk-form">
            @csrf

            <div class="form-group">
                <label>Format JSON (tableau de profils)</label>
                <textarea id="bulk-json" rows="10"
                          placeholder='[
  {"display_name": "Kofi A.", "phone": "240001234", "country_code": "+233"},
  {"display_name": "Fatou M.", "phone": "770009876", "country_code": "+221"}
]'
                          style="font-family:monospace;font-size:12px;"></textarea>
            </div>

            <div style="display:flex;gap:10px;">
                <button type="button" onclick="submitBulkImport()" class="btn btn-primary">Importer</button>
                <button type="button" onclick="document.getElementById('import-modal').style.display='none'"
                        class="btn btn-outline">Annuler</button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
    function submitBulkImport() {
        const json = document.getElementById('bulk-json').value;
        let profiles;
        try { profiles = JSON.parse(json); }
        catch(e) { alert('JSON invalide : ' + e.message); return; }

        const form   = document.getElementById('bulk-form');
        const input  = document.createElement('input');
        input.type   = 'hidden';
        input.name   = 'profiles';
        input.value  = JSON.stringify(profiles);
        form.appendChild(input);

        // Reconstruire en champs attendus par Laravel
        profiles.forEach((p, i) => {
            ['display_name','phone','country_code'].forEach(key => {
                const el = document.createElement('input');
                el.type  = 'hidden';
                el.name  = `profiles[${i}][${key}]`;
                el.value = p[key] ?? '';
                form.appendChild(el);
            });
        });

        form.submit();
    }
</script>
@endpush
