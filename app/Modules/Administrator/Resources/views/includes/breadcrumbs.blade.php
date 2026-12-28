<h4 class="fw-bold py-3 mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="{{ route('admin.dashboard') }}">Dashboard</a>
            </li>
            @foreach (request()->segments() as $segment)
                @if ($loop->last)
                    <li class="breadcrumb-item active" aria-current="page">
                        {{ ucwords(str_replace('-', ' ', $segment)) }}
                    </li>
                @else
                    <li class="breadcrumb-item">
                        <a href="{{ route('admin.dashboard') }}">
                            {{ ucwords(str_replace('-', ' ', $segment)) }}
                        </a>
                    </li>
                @endif
            @endforeach
        </ol>
    </nav>
</h4>
