<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which row of a governing body's page a person sits in, chosen in the panel.
 *
 * The roster used to decide from the words in a post: "chairman" went to the
 * top card, "secretary" to a row under it. That put the Academic Council's
 * and the Syndicate's Member Secretary second when the owner had set him
 * last. The owner asked to say it outright, per person.
 *
 * Nullable, and null means "automatic": the roster's own rules, so every page
 * looks as it did until somebody chooses otherwise. Order within a row is
 * still the panel's Reorder (priority).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->string('roster_row', 16)->nullable()->after('position');
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn('roster_row');
        });
    }
};
