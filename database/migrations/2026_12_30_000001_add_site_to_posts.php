<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Website of each article (App\Support\Site): one only, so that no text is published twice. */
return new class extends Migration
{
    /** The physiotherapy articles that move to iltuofisio.it ("Biomeccanica del passo della corsa" stays). */
    private const FISIO_SLUGS = [
        'una-storta-non-e-mai-solo-una-storta-come-recuperare-davvero-dalla-distorsione-di-caviglia',
        'collo-bloccato-al-risveglio-cosa-succede-e-come-sbloccarlo',
        'mal-di-schiena-meglio-riposare-o-muoversi',
        'osteoporosi-perche-lesercizio-e-la-tua-miglior-medicina',
        'artrosi-muoversi-fa-bene-anche-se-fa-male',
        'spalla-congelata-cose-quanto-dura-e-come-si-recupera-con-la-fisioterapia',
    ];

    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('site', 10)->default('mml')->index();
        });

        DB::table('posts')->whereIn('slug->it', self::FISIO_SLUGS)->update(['site' => 'fisio']);
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['site']);
            $table->dropColumn('site');
        });
    }
};
