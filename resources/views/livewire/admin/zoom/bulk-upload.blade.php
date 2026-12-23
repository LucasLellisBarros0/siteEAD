<div wire:poll.2s="$refresh">
    <h1 class="admin-page-title">Zoom — Criação em Massa de Reuniões</h1>
    @include('admin.partials.flash')

    <form wire:submit="upload" class="admin-card admin-form">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px">
            <h2 style="margin:0">Enviar planilha</h2>
            <button type="button" wire:click="downloadTemplate" class="admin-btn admin-btn--secondary">
                <i class="bi bi-download"></i> Baixar planilha-modelo
            </button>
        </div>
        <div style="display:flex;align-items:flex-start;gap:12px;flex-wrap:wrap">
            <div class="admin-field" style="flex:1 1 320px;margin-bottom:0">
                <input type="file" wire:model="spreadsheet" aria-label="Planilha de reuniões">
                @error('spreadsheet') <span class="admin-field-error">{{ $message }}</span> @enderror
                @if ($error) <span class="admin-field-error">{{ $error }}</span> @endif
            </div>
            <button type="submit" class="admin-btn admin-btn--primary" wire:loading.attr="disabled" wire:target="upload,spreadsheet">Processar</button>
        </div>
    </form>

    @if ($batchId)
        <div class="admin-card">
            <h2>Progresso</h2>
            @if ($batch)
                <p>{{ $batch->processedJobs() }} / {{ $batch->totalJobs }} processadas</p>
                <progress value="{{ $batch->processedJobs() }}" max="{{ $batch->totalJobs }}" style="width:100%"></progress>
            @endif

            <table class="admin-table">
                <thead><tr><th>E-mail</th><th>Reunião</th><th>Status</th><th>Mensagem</th><th>Link</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>{{ $row['email'] ?? '' }}</td>
                            <td>{{ $row['topico'] ?? '' }}</td>
                            <td>{{ $row['status'] ?? 'pendente' }}</td>
                            <td>{{ $row['mensagem'] ?? '' }}</td>
                            <td>@if (!empty($row['join_url']))<a href="{{ $row['join_url'] }}" target="_blank">Abrir</a>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($resultReady)
                <button wire:click="downloadResult" class="admin-btn admin-btn--primary">Baixar planilha de resultado</button>
            @endif
        </div>
    @endif
</div>
