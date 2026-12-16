<?php

namespace App\Http\Requests;

use App\Enums\HabitableZoneStatus;
use App\Enums\PlanetClass;
use App\Enums\TemperatureBand;
use App\Services\Catalog\ExoplanetFilters;
use App\Services\Catalog\ExoplanetSort;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Catalogue search parameters (docs/frontend.md, "Catalogue search
 * parameters"). Invalid parameters are ignored rather than rejected: a
 * hand-edited or outdated link still shows the catalogue.
 */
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

    /**
     * Keep only the valid parameters instead of redirecting with errors.
     */
    protected function failedValidation(Validator $validator): void
    {
        $this->validator = $validator;
    }

    /**
     * @return array<string, mixed>
     */
    public function validInput(): array
    {
        return $this->getValidatorInstance()->valid();
    }

    public function filters(): ExoplanetFilters
    {
        return ExoplanetFilters::fromArray($this->validInput());
    }

    /**
     * The valid parameters in a stable shape for the page's filter form.
     *
     * @return array<string, mixed>
     */
    public function normalizedInput(): array
    {
        $input = $this->validInput();
        $filters = $this->filters();

        return [
            'q' => $filters->query ?? '',
            'class' => array_values($input['class'] ?? []),
            'band' => array_values($input['band'] ?? []),
            'hz' => array_values($input['hz'] ?? []),
            'method' => array_values($input['method'] ?? []),
            'year_min' => $filters->yearMin,
            'year_max' => $filters->yearMax,
            'radius_min' => $filters->radiusMin,
            'radius_max' => $filters->radiusMax,
            'mass_min' => $filters->massMin,
            'mass_max' => $filters->massMax,
            'distance_max' => $filters->distanceMax,
            'sort' => $filters->sort->value,
            'dir' => $filters->descending ? 'desc' : 'asc',
        ];
    }
}
