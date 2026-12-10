<x-atlas.layout :title="$person->name" :description="$person->seoDescription()">
@php
        $isOfficer = $person->type === \App\Models\Person::TYPE_OFFICER;
        $isTrustee = $person->type === \App\Models\Person::TYPE_TRUSTEE;
        $isLeadership = $person->type === \App\Models\Person::TYPE_LEADERSHIP;
        $isGov = $isTrustee || $isLeadership;
        // For officers the body leads with responsibilities; flex `order` reorders
        // the same section blocks without duplicating markup.
        $oOrder = fn (int $n) => $isOfficer ? 'order:'.$n.';' : '';
        $accent = $person->department?->accent() ?: '#0f5a34';
        $safeIcons = \App\Support\IconChoices::names();
        $deptIcon = ($person->department && in_array($person->department->icon, $safeIcons, true)) ? $person->department->icon : null;
        $photo = \App\Support\Picture::from($person, 'photo');
        $cv = \App\Support\Picture::from($person, 'cv');
        $initials = \App\Support\Initials::of($person->name);
        // Flattened rather than used raw: both columns came across from the old
        // site holding whatever JSON it stored, and a list of objects reaching
        // {{ }} throws — a 500 on the profile instead of a blank line.
        $interests = \App\Support\TagList::of($person->research_interests);
        $education = is_array($person->education) ? array_filter($person->education, fn ($e) => filled($e['degree'] ?? null)) : [];
        $work = is_array($person->work_experience) ? array_filter($person->work_experience, fn ($e) => filled($e['title'] ?? null)) : [];
        $pubs = is_array($person->publication_list) ? array_filter($person->publication_list, fn ($e) => filled($e['title'] ?? null)) : [];
        $awardsList = is_array($person->awards_list) ? array_filter($person->awards_list, fn ($e) => filled($e['title'] ?? null)) : [];
        $memberships = \App\Support\TagList::of($person->memberships);
        $whatsapp = \App\Support\Dial::whatsapp($person->whatsapp);
        $socials = array_filter([
            'LinkedIn' => $person->linkedin, 'Google Scholar' => $person->google_scholar,
            'ORCID' => $person->orcid, 'ResearchGate' => $person->researchgate,
            'Facebook' => $person->facebook, 'Website' => $person->website, 'WhatsApp' => $whatsapp,
        ]);
        // Board / leadership figures have no academic sidebar facts — show a
        // single, centred column instead of an empty aside.
        $hasSidebar = filled($person->email) || filled($person->contact) || filled($person->office_room)
            || filled($person->office_hours) || $person->joining_date || ! empty($interests);

        // Don't repeat the leadership message as a "Biography" when the two hold
        // the same text (common when one was seeded from the other).
        $norm = fn ($html) => \Illuminate\Support\Str::of(strip_tags((string) $html))->squish()->lower()->toString();
        $showBio = filled($person->biography)
            && ! ($isGov && filled($person->home_message)
                && $norm($person->home_message) === $norm($person->biography));

        // Public memberships and navigation follow the administrator's assignments.
        $posts = $posts ?? $person->posts();
        $deanFaculties = $deanFaculties ?? collect();
        $headDepartments = $headDepartments ?? collect();
        $rosterLinks = [
            \App\Models\Person::TYPE_TRUSTEE => ['Board of Trustees','/board-of-trustees'],
            \App\Models\Person::TYPE_ADVISER => ['Advisory Body','/advisory-body'],
            \App\Models\Person::TYPE_ACADEMIC_COUNCIL => ['Academic Council','/academic-council'],
            \App\Models\Person::TYPE_SYNDICATE => ['Syndicate','/syndicate'],
        ];
        $parent = $rosterLinks[$person->type] ?? ($person->officePage?->is_published
            ? [$person->officePage->title, '/'.$person->officePage->slug]
            : ($person->department?->is_active
                ? [$person->department->name, '/departments/'.$person->department->slug]
                : ($isOfficer || $isLeadership ? ['Officers & Administration','/administration'] : ['Faculty Members','/faculty'])));
        $affiliatedDepartments = $person->departments()->where('is_active',true)->get();
        // "At a glance" metrics, derived from the real record.
        $highestDegree = ! empty($education) ? ($education[array_key_first($education)]['degree'] ?? null) : null;
        $startYear = null;
        foreach ($work as $w) {
            if (! empty($w['from']) && is_numeric($w['from'])) {
                $startYear = min($startYear ?? 9999, (int) $w['from']);
            }
        }
        if (! $startYear && $person->joining_date) {
            $startYear = $person->joining_date->year;
        }
        $expYears = $startYear && $startYear <= now()->year ? now()->year - $startYear : null;
        $metrics = array_values(array_filter([
            $highestDegree ? [$highestDegree, 'Academic qualification'] : null,
            $expYears ? [$expYears.'+', 'Years since recorded start'] : null,
            count($pubs) ? [count($pubs), \Illuminate\Support\Str::plural('Publication', count($pubs))] : null,
            count($interests) ? [count($interests), 'Research areas'] : null,
        ]));
    @endphp
<x-atlas.cover :title="$person->name" :label="$deanOf?'Dean · '.$deanOf->name:($person->department?->name ?: $person->office_type ?: $parent[0])" :intro="$person->designation ?: $person->position" :image="$photo" :portrait="true" :parent="$parent[0]" :parent-url="url($parent[1])">@if(filled($person->specialization))<p>{{ $person->specialization }}</p>@endif<div class="atlas-profile-actions">@if($cv)<a class="hero-cta" href="{{ $cv }}" target="_blank" rel="noopener">Download CV ↗</a>@endif @foreach($socials as $label=>$url)<a class="text-link" href="{{ $url }}" target="_blank" rel="noopener">{{ $label }} ↗</a>@endforeach</div></x-atlas.cover>
@php $hasSidebar = $hasSidebar || $posts->skip(1)->isNotEmpty() || $deanFaculties->isNotEmpty() || $headDepartments->isNotEmpty() || $affiliatedDepartments->isNotEmpty() || isset($rosterLinks[$person->type]) || filled($whatsapp); @endphp
<section class="atlas-pad atlas-profile-page {{ $hasSidebar?'atlas-reading-grid':'atlas-cms-solo' }}">@if($hasSidebar)<aside class="atlas-inpage atlas-profile-facts"><h3>Contact & affiliations</h3>
@foreach(['Email'=>$person->email,'Phone'=>$person->contact,'Office'=>$person->office_room,'Consultation hours'=>$person->office_hours,'At the university since'=>$person->joining_date?->format('F Y')] as $label=>$value)@if(filled($value))<div><span class="small-tag">{{ $label }}</span>@if($label==='Email')<a href="{{ \App\Support\Dial::mailto($value) }}">{{ $value }}</a>@elseif($label==='Phone')<a href="{{ \App\Support\Dial::tel($value) }}">{{ $value }}</a>@else<p>{{ $value }}</p>@endif</div>@endif @endforeach
@if($whatsapp)<div><span class="small-tag">WhatsApp</span><a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">Send a message ↗</a></div>@endif
@foreach($deanFaculties as $faculty)<div><strong>Dean</strong><a href="{{ route('faculty.show',$faculty->slug) }}">{{ $faculty->name }}</a></div>@endforeach
@foreach($headDepartments as $department)<div><strong>Department Head</strong><a href="{{ route('departments.show',$department->slug) }}">{{ $department->name }}</a></div>@endforeach
@foreach($affiliatedDepartments as $department)<div><span class="small-tag">Department affiliation</span><a href="{{ route('departments.show',$department->slug) }}">{{ $department->name }}</a></div>@endforeach
@foreach($posts as $post)
@if(isset($rosterLinks[$post->type]) || $post->id !== $person->id || $post->officePage?->is_published)
<div><strong>{{ $post->position ?: $post->designation }}</strong>
@if(isset($rosterLinks[$post->type]))<a href="{{ url($rosterLinks[$post->type][1]) }}">{{ $rosterLinks[$post->type][0] }}</a>
@elseif($post->officePage?->is_published)<a href="{{ url('/'.$post->officePage->slug) }}">{{ $post->officePage->title }}</a>
@elseif($post->department?->is_active)<a href="{{ route('departments.show',$post->department->slug) }}">{{ $post->department->name }}</a>@endif</div>
@endif
@endforeach
@if(!empty($interests))<h3>Research interests</h3><div class="atlas-tags">@foreach($interests as $interest)<span>{{ $interest }}</span>@endforeach</div>@endif
</aside>@endif<div class="atlas-reading">@if(!$isOfficer&&count($metrics)>=2)<div class="atlas-dept-stats">@foreach($metrics as $metric)<div><strong>{{ $metric[0] }}</strong><span>{{ $metric[1] }}</span></div>@endforeach</div>@endif
@if($isGov&&filled($person->home_message))<section><h2>Message from the {{ $person->position ?: 'Chairman' }}</h2><div class="atlas-rich">{!! $person->home_message !!}</div></section>@endif
@foreach($deanFaculties as $faculty)@if(filled($faculty->dean_message)||filled($faculty->dean_quote))<section><h2>Message from the Dean</h2><p class="small-tag">{{ $faculty->name }}</p>@if(filled($faculty->dean_message))<div class="atlas-rich">{!! $faculty->dean_message !!}</div>@endif @if(filled($faculty->dean_quote))<blockquote>{{ $faculty->dean_quote }}</blockquote>@endif</section>@endif @endforeach
@foreach($headDepartments as $department)@if(filled($department->head_message))<section><h2>Message from the Head</h2><p class="small-tag">{{ $department->name }}</p><div class="atlas-rich">{!! $department->head_message !!}</div></section>@endif @endforeach
@if(filled($person->home_quote))<section><h2>Highlighted quote</h2><blockquote>{{ $person->home_quote }}</blockquote></section>@endif
@if(filled($person->responsibilities))<section><h2>Role & responsibilities</h2><div class="atlas-rich">{!! $person->responsibilities !!}</div></section>@endif
@if(!empty($education))<section><h2>Academic background</h2><div class="atlas-profile-list">@foreach($education as $e)<article><h3>{{ $e['degree'] }} @if(!empty($e['field'])) in {{ $e['field'] }} @endif</h3><p>{{ collect([$e['institution']??null,$e['year']??null])->filter()->implode(' · ') }}</p></article>@endforeach</div></section>@endif
@if(!empty($work))<section><h2>Experience</h2><div class="atlas-profile-list">@foreach($work as $w)<article><span class="small-tag">{{ collect([$w['from']??null,$w['to']??null])->filter()->implode(' – ') }}</span><h3>{{ $w['title'] }} {{ $w['organisation']??'' }}</h3>@if(!empty($w['description']))<div class="atlas-rich">{!! $w['description'] !!}</div>@endif</article>@endforeach</div></section>@endif
@if(!empty($pubs))<section><h2>Publications</h2><div class="atlas-profile-list">@foreach($pubs as $pub)<article><span class="small-tag">{{ str_pad((string)$loop->iteration,2,'0',STR_PAD_LEFT) }}</span><h3>{{ $pub['title'] }}</h3><p>{{ collect([$pub['authors']??null,$pub['venue']??null,$pub['year']??null])->filter()->implode(' · ') }}</p>@if(!empty($pub['url']))<a class="text-link" href="{{ $pub['url'] }}" target="_blank" rel="noopener">View publication ↗</a>@endif</article>@endforeach</div></section>@endif
@if(!empty($awardsList))<section><h2>Awards & honours</h2><div class="atlas-profile-list">@foreach($awardsList as $award)<article><h3>{{ $award['title'] }}</h3><p>{{ collect([$award['issuer']??null,$award['year']??null])->filter()->implode(' · ') }}</p></article>@endforeach</div></section>@endif
@if(!empty($memberships))<section><h2>Professional memberships</h2><div class="atlas-tags">@foreach($memberships as $membership)<span>{{ $membership }}</span>@endforeach</div></section>@endif
@if($showBio)<section><h2>Biography</h2><div class="atlas-rich">{!! $person->biography !!}</div></section>@endif
@foreach($posts->reject(fn($post)=>$post->id===$person->id) as $post)
@if(filled($post->responsibilities)||filled($post->home_message)||filled($post->home_quote))
<section><h2>{{ $post->designation ?: $post->position }}</h2>
@if(filled($post->responsibilities))<div class="atlas-rich">{!! $post->responsibilities !!}</div>@endif
@if(filled($post->home_message))<div class="atlas-rich">{!! $post->home_message !!}</div>@endif
@if(filled($post->home_quote))<blockquote>{{ $post->home_quote }}</blockquote>@endif
</section>
@endif
@endforeach
</div></section></x-atlas.layout>