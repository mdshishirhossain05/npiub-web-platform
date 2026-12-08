<nav class="board-related institution-related" aria-label="Explore About NPIUB">
    <h2>Explore About NPIUB</h2>
    <div><a href="/about">About NPIUB <span aria-hidden="true">↗</span></a>
        @foreach($related->where('slug','!=','about') as $item)
            <a href="{{ url('/'.$item->slug) }}">{{ $item->title }} <span aria-hidden="true">↗</span></a>
        @endforeach
    </div>
</nav>
