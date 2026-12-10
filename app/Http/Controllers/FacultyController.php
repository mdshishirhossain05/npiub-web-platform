<?php

namespace App\Http\Controllers;

use App\Models\Faculty;
use App\Models\Department;
use App\Models\Page;
use App\Models\Person;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FacultyController extends Controller
{
    /** Faculty members — the default people page. */
    public function index(): View
    {
        return view(config('atlas.enabled') ? 'pages.atlas.faculty.index' : 'pages.faculty.index', [
            'role' => 'faculty',
            'section' => 'faculty',
            'heading' => 'Faculty Members',
            'eyebrow' => 'Our People',
            'intro' => 'Experienced educators and researchers dedicated to student success.',
        ]);
    }

    /** Deans of Faculty — the academic leadership of each faculty. */
    public function deans(): View
    {
        // The heading still comes from the page row, so the university can
        // change it without a deployment.
        //
        // The adviser does not. This page is the deans now, at the owner's
        // request: the Advisory Body has a page of its own with the Chief
        // Advisor at the head of it, and one adviser standing above the deans
        // here made this page's own subject the smaller half of it. The
        // page's feature_person column is left alone rather than cleared —
        // it is the university's data, nothing else reads it on this page,
        // and emptying a column to tidy up a view is how a choice somebody
        // made in the panel disappears without being asked about.
        $page = Page::where('slug', 'faculty-deans')->first();

        return view(config('atlas.enabled') ? 'pages.atlas.faculty.index' : 'pages.faculty.index', [
            'role' => 'deans',
            'section' => 'faculty-deans',
            'heading' => $page?->title ?: 'Deans of Faculty',
            'eyebrow' => 'Academic Leadership',
            'intro' => 'The academic leaders who guide each faculty at NPI University of Bangladesh.',
        ]);
    }

    /** The administration, arranged by office rather than as one flat list. */
    public function staff(): View
    {
        return view(config('atlas.enabled') ? 'pages.atlas.faculty.index' : 'pages.faculty.index', [
            'role' => 'staff',
            'section' => 'administration',
            'heading' => 'Officers & Administration',
            'eyebrow' => 'Our People',
            'intro' => 'The administrative offices of the university and the officers who serve in them.',
        ]);
    }

    public function show(Person $person): View|RedirectResponse
    {
        abort_unless($person->is_active, 404);

        // A person holding two posts has two records, or they vanish from one
        // of the two lists they belong on. That gave them two profile pages
        // saying different things — the lecturer who also directs the IQAC had
        // his degrees and publications on one and an office on the other. One
        // of the records is now named as the person's page, and the other
        // address goes there rather than telling half the story.
        $canonical = $person->publicCanonical();

        if ($canonical->getKey() !== $person->getKey() && $canonical->is_active) {
            return redirect($canonical->profileUrl(), 301);
        }

        // If this person leads a faculty, surface the dean role and full message.
        $posts = $person->posts();
        $personIds = $posts->pluck('id')->push($person->id)->unique()->values();
        $deanFaculties = Faculty::query()->whereIn('dean_person_id', $personIds)
            ->where('is_active', true)->orderBy('priority')->orderBy('name')->get();
        $headDepartments = Department::query()->whereIn('head_person_id', $personIds)
            ->where('is_active', true)->orderBy('priority')->orderBy('name')->get();
        $deanOf = $deanFaculties->first();

        return view(config('atlas.enabled') ? 'pages.atlas.faculty.show' : 'pages.faculty.show', compact('person', 'deanOf', 'posts', 'deanFaculties', 'headDepartments'));
    }
}
