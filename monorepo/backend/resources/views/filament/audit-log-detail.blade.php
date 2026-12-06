<div class="space-y-3">
    <div>
        <strong>{{ $log->action_label }}</strong><br>
        <span class="text-sm text-gray-500">
            {{ class_basename($log->auditable_type ?? '') }} #{{ $log->auditable_id }} ·
            {{ $log->user?->name ?? 'Sistema' }} · IP {{ $log->ip }} ·
            {{ $log->created_at->format('d/m/Y H:i:s') }}
        </span>
    </div>

    @if ($log->old_values)
        <div>
            <h4 class="font-semibold text-sm">Valores anteriores</h4>
            <pre class="text-xs bg-gray-50 dark:bg-gray-800 rounded p-2 overflow-x-auto">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
    @endif

    @if ($log->new_values)
        <div>
            <h4 class="font-semibold text-sm">Valores novos</h4>
            <pre class="text-xs bg-gray-50 dark:bg-gray-800 rounded p-2 overflow-x-auto">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
    @endif
</div>
