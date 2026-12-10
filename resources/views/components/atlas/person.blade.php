{{-- Kept for existing call sites; renders the shared directory card. --}}
@props(['person', 'role' => null, 'quote' => null, 'featured' => false, 'eager' => false])
<x-atlas.profile-card :person="$person" :eyebrow="$role" :meta="$person->specialization" :quote="$quote" :featured="$featured" :eager="$eager" {{ $attributes }} />
