<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\App;

class EntityTypeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $lang = $request->header('lang', config('app.locale'));
        App::setLocale($lang);

        return [
            "id" => $this->id,
            "name" => $this->translate($lang)->name ?? $this->name,
        ];
    }
}
