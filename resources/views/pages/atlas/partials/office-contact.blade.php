@if(filled($member->office_room) || filled($member->office_hours) || filled($member->email) || filled($member->contact) || filled($member->linkedin))
<div class="office-contact">
    @if(filled($member->office_room) || filled($member->office_hours))<dl>@if(filled($member->office_room))<div><dt>Office</dt><dd>{{ $member->office_room }}</dd></div>@endif @if(filled($member->office_hours))<div><dt>Office hours</dt><dd>{{ $member->office_hours }}</dd></div>@endif</dl>@endif
    <div class="office-contact-links">@if($member->email && \App\Support\Dial::mailto($member->email))<a href="{{ \App\Support\Dial::mailto($member->email) }}">Email</a>@endif @if($member->contact && \App\Support\Dial::tel($member->contact))<a href="{{ \App\Support\Dial::tel($member->contact) }}">Call</a>@endif @if($member->linkedin)<a href="{{ $member->linkedin }}" rel="noopener" target="_blank">LinkedIn ↗</a>@endif</div>
</div>
@endif
