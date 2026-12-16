<?php

namespace App\Http\Requests;

use App\Enums\HabitableZoneStatus;
use App\Enums\PlanetClass;
use App\Enums\TemperatureBand;
use App\Services\Catalog\ExoplanetFilters;
use App\Services\Catalog\ExoplanetSort;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExoplanetSearchRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'class' => ['nullable', 'array'],
            'class.*' => [Rule::enum(PlanetClass::class)],
            'band' => ['nullable', 'array'],
            'band.*' => [Rule::enum(TemperatureBand::class)],
            'hz' => ['nullable', 'array'],
            'hz.*' => [Rule::enum(HabitableZoneStatus::class)],
            'method' => ['nullable', 'array'],
            'method.*' => ['string', 'max:100'],
            'year_min' => ['nullable', 'integer', 'between:1900,2100'],
            'year_max' => ['nullable', 'integer', 'between:1900,2100'],
            'radius_min' => ['nullable', 'numeric', 'min:0'],
            'radius_max' => ['nullable', 'numeric', 'min:0'],
            'mass_min' => ['nullable', 'numeric', 'min:0'],
            'mass_max' => ['nullable', 'numeric', 'min:0'],
            'distance_max' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', Rule::enum(ExoplanetSort::class)],
            'dir' => ['nullable', 'in:asc,desc'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function filters(): ExoplanetFilters
    {
        return ExoplanetFilters::fromArray($this->validated());
    }
}
