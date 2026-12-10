@props(['post','primary'])
@php
    $distinct = fn ($field) => filled($post->{$field}) && $post->{$field} !== $primary->{$field};
    $contactFacts = collect(['Designation'=>'designation','Area of expertise'=>'specialization','Office / room'=>'office_room','Consultation hours'=>'office_hours','Email'=>'email','Phone'=>'contact','WhatsApp'=>'whatsapp'])->filter(fn($field)=>$distinct($field));
    $socials = collect(['Website'=>'website','LinkedIn'=>'linkedin','Google Scholar'=>'google_scholar','ORCID'=>'orcid','ResearchGate'=>'researchgate','Facebook'=>'facebook'])->filter(fn($field)=>$distinct($field));
    $richFields = collect(['Biography'=>'biography','Role & responsibilities'=>'responsibilities','Message'=>'home_message'])->filter(fn($field)=>$distinct($field));
    $entries = function($field,$key) use ($post,$primary) {
        $original = collect($primary->{$field} ?? []);
        return collect($post->{$field} ?? [])->filter(fn($item)=>is_array($item)&&filled($item[$key]??null)&&!$original->contains(fn($existing)=>$existing==$item))->values();
    };
    $education = $entries('education','degree');
    $work = $entries('work_experience','title');
    $publications = $entries('publication_list','title');
    $awards = $entries('awards_list','title');
    $tags = collect(\App\Support\TagList::of($post->research_interests))->diff(\App\Support\TagList::of($primary->research_interests));
    $memberships = collect(\App\Support\TagList::of($post->memberships))->diff(\App\Support\TagList::of($primary->memberships));
    $cv = $post->getFirstMediaUrl('cv');
    $hasCv = filled($cv) && $cv !== $primary->getFirstMediaUrl('cv');
@endphp
@if($contactFacts->isNotEmpty()||$socials->isNotEmpty()||$richFields->isNotEmpty()||$education->isNotEmpty()||$work->isNotEmpty()||$publications->isNotEmpty()||$awards->isNotEmpty()||$tags->isNotEmpty()||$memberships->isNotEmpty()||$hasCv||$distinct('home_quote')||$distinct('joining_date'))
<section class="atlas-profile-seat">
    <h2>{{ $post->position ?: $post->designation }}</h2>
    @if($post->officePage?->is_published)<p class="small-tag">{{ $post->officePage->title }}</p>@endif
    @if($contactFacts->isNotEmpty()||$distinct('joining_date'))
    <dl class="atlas-seat-facts">@foreach($contactFacts as $label=>$field)
        @php $value=$post->{$field}; $href=match($field){'email'=>\App\Support\Dial::mailto($value),'contact'=>\App\Support\Dial::tel($value),'whatsapp'=>\App\Support\Dial::whatsapp($value),default=>null}; @endphp
        <div><dt>{{ $label }}</dt><dd>@if($href)<a href="{{ $href }}">{{ $value }}</a>@else{{ $value }}@endif</dd></div>
    @endforeach @if($distinct('joining_date'))<div><dt>Joining date</dt><dd>{{ $post->joining_date?->format('F Y') }}</dd></div>@endif</dl>
    @endif
    @foreach($richFields as $heading=>$field)<div class="atlas-seat-block"><h3>{{ $heading }}</h3><div class="atlas-rich"><x-ui.rich-text :value="$post->{$field}"/></div></div>@endforeach
    @if($distinct('home_quote'))<blockquote>{{ $post->home_quote }}</blockquote>@endif
    @if($education->isNotEmpty())<div class="atlas-seat-block"><h3>Additional qualifications</h3><ul>@foreach($education as $e)<li>{{ collect([$e['degree'],$e['field']??null,$e['institution']??null,$e['year']??null])->filter()->implode(' · ') }}</li>@endforeach</ul></div>@endif
    @if($work->isNotEmpty())<div class="atlas-seat-block"><h3>Additional experience</h3>@foreach($work as $w)<article><h4>{{ $w['title'] }}</h4><p>{{ collect([$w['organisation']??null,$w['from']??null,$w['to']??null])->filter()->implode(' · ') }}</p>@if(filled($w['description']??null))<div class="atlas-rich"><x-ui.rich-text :value="$w['description']"/></div>@endif</article>@endforeach</div>@endif
    @if($publications->isNotEmpty())<div class="atlas-seat-block"><h3>Additional publications</h3>@foreach($publications as $pub)<article><h4>{{ $pub['title'] }}</h4><p>{{ collect([$pub['authors']??null,$pub['venue']??null,$pub['year']??null])->filter()->implode(' · ') }}</p>@if(filled($pub['url']??null))<a href="{{ $pub['url'] }}" target="_blank" rel="noopener noreferrer">View publication ↗</a>@endif</article>@endforeach</div>@endif
    @if($awards->isNotEmpty())<div class="atlas-seat-block"><h3>Additional awards</h3><ul>@foreach($awards as $award)<li>{{ collect([$award['title'],$award['issuer']??null,$award['year']??null])->filter()->implode(' · ') }}</li>@endforeach</ul></div>@endif
    @foreach(['Research interests'=>$tags,'Professional memberships'=>$memberships] as $heading=>$items)@if($items->isNotEmpty())<div class="atlas-seat-block"><h3>{{ $heading }}</h3><div class="atlas-tags">@foreach($items as $item)<span>{{ $item }}</span>@endforeach</div></div>@endif @endforeach
    @if($socials->isNotEmpty()||$hasCv)<div class="atlas-profile-actions">@foreach($socials as $label=>$field)<a class="text-link" href="{{ $post->{$field} }}" target="_blank" rel="noopener noreferrer">{{ $label }} ↗</a>@endforeach @if($hasCv)<a class="text-link" href="{{ $cv }}" target="_blank" rel="noopener noreferrer">Additional CV ↗</a>@endif</div>@endif
</section>
@endif
