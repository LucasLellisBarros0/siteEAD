@if (session('flash'))
    <div class="admin-flash admin-flash--{{ session('flash')['type'] ?? 'success' }}" wire:key="flash-{{ md5(json_encode(session('flash'))) }}">
        {{ session('flash')['message'] }}
    </div>
@endif
