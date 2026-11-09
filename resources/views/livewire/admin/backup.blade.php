<div>
    <h1 class="admin-page-title">Backup / Restore</h1>
    @include('admin.partials.flash')

    <section class="admin-card">
        <h2>Baixar backup</h2>
        <p>Gera um arquivo <code>.zip</code> com todo o conteúdo do site (tabelas abaixo, em JSON) e todas as imagens/PDFs enviados.</p>
        <p><small>{{ implode(', ', $tables) }}</small></p>
        <div class="admin-form-actions">
            <button wire:click="download" class="admin-btn admin-btn--primary" wire:loading.attr="disabled" wire:target="download">
                <span wire:loading.remove wire:target="download">Baixar backup</span>
                <span wire:loading wire:target="download">Gerando…</span>
            </button>
        </div>
    </section>

    <form wire:submit="restore" class="admin-card admin-form">
        <h2>Restaurar backup</h2>
        <p><strong>Atenção:</strong> o conteúdo atual das tabelas presentes no backup é <strong>apagado e substituído</strong>.
            Baixe um backup do estado atual antes, por segurança. Só aceita backups gerados por este sistema
            (backups do CMS antigo devem ser trazidos com <code>php artisan legacy:import</code>).</p>

        <div class="admin-field">
            <label>Arquivo .zip (até 64 MB)</label>
            <input type="file" wire:model="backupFile" accept=".zip,application/zip">
            <div wire:loading wire:target="backupFile"><small>Enviando…</small></div>
            @error('backupFile') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="admin-field">
            <label><input type="checkbox" wire:model="includeUsers"> Restaurar também os usuários do painel</label>
            <small>Se marcado, os usuários e senhas atuais serão substituídos pelos do backup — você pode precisar entrar novamente.</small>
        </div>
        <div class="admin-field">
            <label><input type="checkbox" wire:model="confirmed"> Entendo que o conteúdo atual será substituído</label>
            @error('confirmed') <span class="admin-field-error">{{ $message }}</span> @enderror
        </div>
        <div class="admin-form-actions">
            <button type="submit" class="admin-btn admin-btn--danger" wire:loading.attr="disabled">Restaurar</button>
        </div>
    </form>

    @if ($lastRestore)
        <section class="admin-card">
            <h2>Último restore</h2>
            <table class="admin-table">
                <thead><tr><th>Tabela</th><th>Registros</th></tr></thead>
                <tbody>
                    @foreach ($lastRestore['tables'] as $table => $count)
                        <tr><td>{{ $table }}</td><td>{{ $count }}</td></tr>
                    @endforeach
                    <tr><th>Arquivos</th><th>{{ $lastRestore['files'] }}</th></tr>
                </tbody>
            </table>
        </section>
    @endif
</div>
