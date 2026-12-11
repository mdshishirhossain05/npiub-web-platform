<?php

use App\Models\Person;
use App\Support\RichText;
use Illuminate\Foundation\Testing\RefreshDatabase;

// An editor that was opened and cleared leaves "<p></p>" or "<p><br></p>"
// behind. The Chairman's profile showed "Role & Responsibilities" over nothing
// because of it.
uses(RefreshDatabase::class);

it('treats leftover editor markup as empty', function () {
    foreach ([null, '', '<p></p>', '<p><br></p>', "<p>&nbsp;</p>\n<p> </p>", '<ul><li></li></ul>'] as $blank) {
        expect(RichText::hasText($blank))->toBeFalse();
    }
    expect(RichText::hasText('<p>Chairs the Board</p>'))->toBeTrue()
        ->and(RichText::hasText('Plain text'))->toBeTrue()
        ->and(RichText::hasText('<p><img src="x.jpg"></p>'))->toBeTrue();
});

it('does not show Role & Responsibilities when the field holds only empty markup', function () {
    $person = Person::create([
        'type' => Person::TYPE_LEADERSHIP,
        'name' => 'A N Other',
        'slug' => 'a-n-other',
        'position' => 'Chairman',
        'is_active' => true,
        'responsibilities' => '<p><br></p>',
    ]);

    $this->get('/offices/'.$person->slug)->assertOk()->assertDontSee('Role &amp; Responsibilities', false);

    $person->update(['responsibilities' => '<p>Chairs the Board of Trustees.</p>']);
    $this->get('/offices/'.$person->slug)->assertOk()->assertSee('Role &amp; Responsibilities', false);
});
