<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Contrat d'acces lu dans la table des routes (depot PUBLIC) : le portfolio est en lecture seule,
 * la seule route d'atelier ouverte est l'emission du jeton, limitee en cadence.
 */
class RouteAccessContractTest extends TestCase
{
    private const PUBLIC = [
        'GET api/pigments',
        'GET api/series/{series}',
        'GET api/works',
        'GET api/works/{work}',
        'POST api/studio/token',
    ];

    private function apiRoutes()
    {
        return collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/'));
    }

    private function middleware($route): array
    {
        return array_filter(Route::gatherRouteMiddleware($route), 'is_string');
    }

    public function test_seules_les_lectures_du_portfolio_et_l_emission_du_jeton_sont_publiques(): void
    {
        $public = $this->apiRoutes()
            ->reject(fn ($r) => collect($this->middleware($r))->contains(fn ($m) => str_contains($m, 'Authenticate')))
            ->flatMap(fn ($r) => array_map(fn ($m) => $m.' '.$r->uri(), array_diff($r->methods(), ['HEAD'])))
            ->sort()->values()->all();

        $this->assertSame(self::PUBLIC, $public);
    }

    public function test_l_emission_du_jeton_est_limitee_en_cadence(): void
    {
        $route = $this->apiRoutes()->first(fn ($r) => $r->uri() === 'api/studio/token' && in_array('POST', $r->methods(), true));

        $this->assertNotNull($route);
        $this->assertTrue(collect($this->middleware($route))->contains(fn ($m) => str_contains($m, 'ThrottleRequests')), 'POST api/studio/token sans throttle');
    }

    /** Constat ouvert du 2026-11-06 (item toDo) : incomplet tant qu'il existe, ECHEC des qu'il est corrige. */
    public function test_les_lectures_publiques_sont_limitees_en_cadence(): void
    {
        $sansThrottle = $this->apiRoutes()
            ->filter(fn ($r) => in_array('GET', $r->methods(), true))
            ->reject(fn ($r) => collect($this->middleware($r))->contains(fn ($m) => str_contains($m, 'Authenticate')))
            ->reject(fn ($r) => collect($this->middleware($r))->contains(fn ($m) => str_contains($m, 'ThrottleRequests')))
            ->map(fn ($r) => $r->uri())->values()->all();

        $this->assertNotSame([], $sansThrottle, 'throttle pose : retirer le marqueur, garder une assertion stricte');
        $this->markTestIncomplete('lectures publiques sans throttle : '.implode(', ', $sansThrottle));
    }
}
