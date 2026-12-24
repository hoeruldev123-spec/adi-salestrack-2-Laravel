<?php

namespace App\Http\Resources\Forecast;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ringkasan prediksi untuk halaman Hasil Prediksi. Tidak memuat rincian
 * opportunity karena halaman ini juga dibuka Sales.
 */
class PublishedForecastResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $result = $this->result;

        return [
            'id' => $this->id,
            'name' => $this->forecast_name ?: $this->name,
            'forecast_type' => $this->forecast_type,
            'forecast_start_date' => $this->forecastStart()->toDateString(),
            'forecast_end_date' => $this->forecastEnd()->toDateString(),
            'simulation_count' => (int) $this->simulation_count,
            'use_trend' => (bool) $this->use_trend,
            'p10' => (float) $result->p10,
            'p50' => (float) $result->p50,
            'p90' => (float) $result->p90,
            'mean' => (float) $result->mean,
            'published_at' => $this->published_at?->toISOString(),
            'publisher' => $this->publisher ? ['id' => $this->publisher->id, 'name' => $this->publisher->name] : null,
        ];
    }
}
