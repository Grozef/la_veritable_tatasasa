<?php

namespace Tests\Feature\Security;

use App\Http\Requests\StoreWorkMediaRequest;
use App\Models\User;
use App\Models\Work;
use App\Models\WorkMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Bombe de decompression : WorkMediaController::store decode l'image entiere (Image::fromPath()).
 * La regle `dimensions:` lit l'en-tete (getimagesize) et refuse avant tout decodage : le test peut
 * donc envoyer un en-tete geant sans risque pour le processus PHPUnit.
 */
class UploadDimensionsTest extends TestCase
{
    use RefreshDatabase;

    /** PNG minimal (signature, IHDR, IEND) qui declare ces dimensions sans contenir de pixels. */
    private function enTetePng(int $largeur, int $hauteur): string
    {
        $ihdr = 'IHDR'.pack('NNCCCCC', $largeur, $hauteur, 8, 2, 0, 0, 0);
        $iend = 'IEND';

        return "\x89PNG\r\n\x1a\n"
            .pack('N', 13).$ihdr.pack('N', crc32($ihdr))
            .pack('N', 0).$iend.pack('N', crc32($iend));
    }

    /** @return array<string, array{int, int}> */
    public static function tropGrandes(): array
    {
        return [
            'bombe 20000x20000' => [20000, 20000],
            'largeur 6001' => [6001, 10],
            'hauteur 6001' => [10, 6001],
        ];
    }

    #[DataProvider('tropGrandes')]
    public function test_une_image_trop_grande_est_refusee_avant_decodage(int $largeur, int $hauteur): void
    {
        Storage::fake('public');
        Storage::fake('originaux');
        $work = Work::factory()->create();

        $this->actingAs(User::factory()->create())
            ->postJson("/api/studio/works/{$work->ulid}/media", [
                'file' => UploadedFile::fake()->createWithContent('bombe.png', $this->enTetePng($largeur, $hauteur)),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertSame(0, WorkMedia::count());
        $this->assertSame([], Storage::disk('originaux')->allFiles());
    }

    /** Controle positif, au niveau de la regle : sans decodage, la limite exacte passe. */
    public function test_la_limite_de_6000_px_est_acceptee(): void
    {
        $fichier = UploadedFile::fake()->createWithContent('limite.png', $this->enTetePng(6000, 6000));

        $validateur = Validator::make(['file' => $fichier], (new StoreWorkMediaRequest)->rules());

        $this->assertFalse($validateur->fails(), implode(', ', $validateur->errors()->all()));
    }
}
