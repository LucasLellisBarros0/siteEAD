<div wire:poll.2s="$refresh">
    <h1 class="admin-page-title">Zoom — Criação em Massa de Reuniões</h1>
    @include('admin.partials.flash')

    <div class="admin-card">
        <button wire:click="downloadTemplate" class="admin-btn">Baixar planilha-modelo</button>
    </div>

    <form wire:submit="upload" class="admin-card admin-form">
        <h2>Enviar planilha</h2>
        <div class="admin-field">
            <input type="file" wire:model="spreadsheet">
            @error('spreadsheet') <span class="admin-field-error">{{ $message }}</span> @enderror
            @if ($error) <span class="admin-field-error">{{ $error }}</span> @endif
        </div>
        <button type="submit" class="admin-btn admin-btn--primary">Processar</button>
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
