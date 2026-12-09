@props(['person'])
@if($person->email||$person->contact||$person->linkedin)
            <div class="cse-card-contact" data-cse-contact data-person-name="{{ $person->name }}">
                @if($person->email)<a href="{{ \App\Support\Dial::mailto($person->email) }}" data-contact-kind="email">Email</a>@endif
                @if($person->contact)<a href="{{ \App\Support\Dial::tel($person->contact) }}" data-contact-kind="call">Call</a>@endif
                @if($person->linkedin)<a href="{{ $person->linkedin }}" data-contact-kind="linkedin" target="_blank" rel="noopener noreferrer">LinkedIn</a>@endif
            </div>
            @endif
