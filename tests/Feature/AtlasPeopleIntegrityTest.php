<?php

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('keeps an active linked seat reachable without publishing an inactive root', function () {
    config(['atlas.enabled'=>true]);
    $root=Person::create(['name'=>'Hidden root','slug'=>'hidden-cms-root','type'=>Person::TYPE_FACULTY,'position'=>'Professor','biography'=>'Unpublished private biography','is_active'=>false]);
    $seat=Person::create(['name'=>'Active seat','slug'=>'active-cms-seat','type'=>Person::TYPE_OFFICER,'position'=>'Officer','same_person_id'=>$root->id,'is_active'=>true]);
    expect($seat->profileUrl())->toEndWith('/officers/active-cms-seat');
    $this->get($seat->profileUrl())->assertOk()->assertSee('Active seat')->assertDontSee('Unpublished private biography');
    $this->get('/faculties/hidden-cms-root')->assertNotFound();
});

it('renders the canonical profile with all active statutory and academic affiliations', function () {
    config(['atlas.enabled'=>true]);
    $person=Person::create(['name'=>'Synthetic academic','slug'=>'cms-academic-person','type'=>Person::TYPE_FACULTY,'position'=>'Professor','is_active'=>true,'whatsapp'=>'01700000000','biography'=>'CMS biography','education'=>[['degree'=>'PhD','institution'=>'Test university']],'publication_list'=>[['title'=>'CMS publication']],'awards_list'=>[['title'=>'CMS award']]]);
    $seat=Person::create(['name'=>'Synthetic academic','slug'=>'cms-council-seat','type'=>Person::TYPE_ACADEMIC_COUNCIL,'position'=>'Member','is_active'=>true,'same_person_id'=>$person->id,'office_room'=>'CMS seat office','biography'=>'Additional seat biography','education'=>[['degree'=>'MSc','institution'=>'Additional institute']]]);
    $faculty=Faculty::create(['name'=>'CMS Faculty','slug'=>'cms-faculty','dean_person_id'=>$person->id,'is_active'=>true,'dean_message'=>'CMS dean message']);
    Department::create(['name'=>'CMS Department','slug'=>'cms-department','faculty_id'=>$faculty->id,'head_person_id'=>$person->id,'head_message'=>'CMS head message','is_active'=>true]);
    $this->get('/faculties/cms-council-seat')->assertRedirect($person->profileUrl());
    $this->get($person->profileUrl())->assertOk()->assertSee('Academic Council')->assertSee('CMS Faculty')->assertSee('CMS Department')->assertSee('CMS dean message')->assertSee('CMS head message')->assertSee('CMS biography')->assertSee('CMS publication')->assertSee('CMS award')->assertSee('Test university')->assertSee('https://wa.me/8801700000000')->assertSee('CMS seat office')->assertSee('Additional seat biography')->assertSee('Additional institute');
});

it('terminates a reciprocal profile redirect', function(){
    config(['atlas.enabled'=>true]);
    $a=Person::create(['name'=>'Cycle test','slug'=>'cms-cycle-a','type'=>Person::TYPE_FACULTY,'position'=>'Professor','is_active'=>true]);
    $b=Person::create(['name'=>'Cycle test','slug'=>'cms-cycle-b','type'=>Person::TYPE_OFFICER,'position'=>'Officer','same_person_id'=>$a->id,'is_active'=>true]);
    $a->update(['same_person_id'=>$b->id]);
    $this->get('/faculties/cms-cycle-a')->assertRedirect('/officers/cms-cycle-b');
    $this->get('/officers/cms-cycle-b')->assertOk();
});
