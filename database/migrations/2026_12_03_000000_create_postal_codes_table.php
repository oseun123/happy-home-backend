<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePostalCodesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('postal_codes', function (Blueprint $table) {
            $table->id();
            // Indexed columns are kept short so the composite
            // (country, state, lga) key stays under MySQL's key-length limit
            // (767 bytes on older InnoDB / 1000 bytes on MyISAM).
            $table->string('country', 32)->default('Nigeria');
            $table->string('state', 48);
            $table->string('lga', 96);
            $table->string('area', 191)->nullable();
            $table->string('ward', 191)->nullable();
            $table->string('postal_code', 16);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('source', 64)->default('unknown');
            $table->string('confidence', 16)->default('low');
            $table->timestamps();

            $table->index(['country', 'state', 'lga']);
            $table->index(['state', 'postal_code']);
            $table->index('source');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('postal_codes');
    }
}
