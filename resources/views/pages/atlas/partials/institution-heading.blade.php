<header class="board-heading">
    <div><span class="institution-eyebrow"><i></i>{{ $label }}</span><h1>{{ $page->title }}</h1></div>
    @if(filled($page->excerpt) || ($kind === 'governance' && $roster->isNotEmpty()))
        <div class="board-heading-intro">
            @if(filled($page->excerpt))<p>{{ $page->excerpt }}</p>@endif
            @if($kind === 'governance' && $roster->isNotEmpty())<a href="#board-members">Membership <span aria-hidden="true">↓</span></a>@endif
        </div>
    @endif
</header>
