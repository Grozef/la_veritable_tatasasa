<?php

namespace Tests\Feature\Performance;

use App\Enums\MediaRole;
use App\Models\Pigment;
use App\Models\Series;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Lectures publiques du portfolio : nombre de requetes independant du nombre d'oeuvres
 * (1 puis 10 ajoutees, chacune publiee, dans une serie, avec un media public et un pigment).
 */
class PublicQueryCountTest extends TestCase
{
    use RefreshDatabase;

    private Series $series;

    protected function setUp(): void
    {
        parent::setUp();
        $this->series = Series::factory()->create();
    }

    private function addWorks(int $n): void
    {
        for ($i = 0; $i < $n; $i++) {
            $work = Work::factory()->published()->create(['series_id' => $this->series->id]);
            $work->media()->create([
                'role' => MediaRole::Principal, 'disk' => 'public', 'path_original' => "works/{$work->id}.jpg",
                'path_web' => "works/{$work->id}", 'width' => 800, 'height' => 600, 'mime' => 'image/jpeg',
                'lqip_hex' => '#c1c0c9', 'position' => 0,
            ]);
            $work->pigments()->attach(Pigment::factory()->create(), ['weight' => 1.0, 'is_dominant' => true]);
        }
    }

    private function countQueries(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($url)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_le_nombre_de_requetes_ne_depend_pas_du_nombre_d_oeuvres(): void
    {
        $urls = fn () => ['/api/works', '/api/pigments', '/api/series/'.$this->series->getRouteKey()];

        $this->addWorks(1);
        $small = array_map(fn ($u) => $this->countQueries($u), $urls());
        $this->addWorks(9);
        $large = array_map(fn ($u) => $this->countQueries($u), $urls());

        $this->assertSame(array_combine($urls(), $small), array_combine($urls(), $large), 'N+1 : requetes avec 1 oeuvre, puis 10');
    }
}
