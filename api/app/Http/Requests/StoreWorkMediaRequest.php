<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\MediaRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkMediaRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // 40 Mo : une photo d'aquarelle redressee en pleine resolution depuis un
            // telephone recent depasse largement le defaut de 2 Mo de PHP.
            // Dimensions lues dans l'en-tete (getimagesize) AVANT que le controleur ne decode
            // l'image (~13 octets par pixel) : borne la bombe de decompression (petit fichier,
            // en-tete geant) a ~470 Mo de decodage. 6000 px couvre une photo de 24 Mpx ; une
            // brute de capteur 48 Mpx et plus est refusee (choix du 2026-12-03).
            'file' => ['required', 'image', 'max:40960', 'dimensions:max_width=6000,max_height=6000'],

            'role' => ['nullable', Rule::enum(MediaRole::class)],
            'position' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
