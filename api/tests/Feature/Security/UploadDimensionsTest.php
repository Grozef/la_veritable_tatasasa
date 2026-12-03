<?php

namespace Tests\Feature\Security;

use App\Http\Requests\StoreWorkMediaRequest;
use Tests\TestCase;

/**
 * Bombe de decompression : WorkMediaController::store decode l'image entiere dans la requete
 * (Image::fromPath()->orient()) et la regle ne borne que le POIDS (max:40960). Mesure du 2026-11-06,
 * processus PHP a part (512 Mo) : PNG de 2 022 octets declare 4000x4000 = 210 Mo et 6,1 s ;
 * 20000x20000 = memoire epuisee (400 Mo demandes par le decodeur GD). Pas de test HTTP : il
 * tuerait le processus PHPUnit. Route reservee a l'atelier authentifie (une seule artiste).
 * Constat ouvert (item toDo) : incomplet tant qu'il existe, ECHEC des que la borne arrive.
 */
class UploadDimensionsTest extends TestCase
{
    public function test_les_dimensions_de_l_image_sont_bornees_avant_decodage(): void
    {
        $rules = collect((new StoreWorkMediaRequest)->rules()['file'])
            ->map(fn ($r) => is_string($r) ? $r : (string) $r);
        $bounded = $rules->contains(fn ($r) => str_starts_with($r, 'dimensions:') && str_contains($r, 'max_width') && str_contains($r, 'max_height'));

        $this->assertFalse($bounded, 'borne posee : retirer le marqueur et ajouter un refus 422 sur un PNG 20000x20000');
        $this->markTestIncomplete('regle file sans dimensions:max_width,max_height : '.$rules->implode(', '));
    }
}
