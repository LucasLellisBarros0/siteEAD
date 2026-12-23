<div>
    <h1 class="admin-page-title">Dashboard</h1>

    <div class="admin-grid-cards">
        @foreach ($cards as $card)
            @continue(isset($card['can']) && !auth()->user()->can($card['can']))
            <a href="{{ route($card['route']) }}" class="admin-stat-card" style="text-decoration:none;color:inherit">
                <div class="admin-stat-card__icon" style="background:{{ $card['color'] }}1f;color:{{ $card['color'] }}"><i class="bi {{ $card['icon'] }}" style="font-size:1.4rem"></i></div>
                <div class="admin-stat-card__body">
                    <h2>{{ $card['label'] }}</h2>
                    <strong>{{ $card['value'] }}</strong>
                </div>
            </a>
        @endforeach
    </div>
</div>
