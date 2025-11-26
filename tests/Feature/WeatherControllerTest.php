<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class WeatherControllerTest extends TestCase
{
    /**
     * Тест отображения формы при пустом запросе
     */
    public function test_empty_city_returns_form_with_error()
    {
        $response = $this->post('/weather', ['city' => '']);

        $response->assertStatus(200);
        $response->assertViewIs('weather_form');
        $response->assertViewHas('error', 'Пожалуйста, введите название города для поиска.');
    }

    /**
     * Тест успешного получения погоды
     */
    public function test_successful_weather_request()
    {
        // Мокируем успешные ответы от API
        Http::fake([
            'api.openweathermap.org/data/2.5/weather*' => Http::response([
                'name' => 'Moscow',
                'main' => ['temp' => 20, 'humidity' => 65, 'pressure' => 1013],
                'weather' => [['description' => 'ясно', 'icon' => '01d']],
                'wind' => ['speed' => 3.2]
            ], 200),
            'api.openweathermap.org/data/2.5/forecast*' => Http::response([
                'list' => [
                    [
                        'dt' => Carbon::now()->timestamp,
                        'main' => ['temp' => 20, 'temp_min' => 18, 'temp_max' => 22, 'humidity' => 65, 'pressure' => 1013],
                        'weather' => [['description' => 'ясно', 'icon' => '01d']],
                        'wind' => ['speed' => 3.2]
                    ]
                ]
            ], 200)
        ]);

        $response = $this->post('/weather', ['city' => 'Moscow']);

        $response->assertStatus(200);
        $response->assertViewIs('weather_result');
        $response->assertViewHas('weather');
        $response->assertViewHas('hourlyForecast');
        $response->assertViewHas('dailyForecast');
    }

    /**
     * Тест обработки ошибки API
     */
    public function test_api_error_handling()
    {
        Http::fake([
            'api.openweathermap.org/data/2.5/*' => Http::response([
                'message' => 'city not found'
            ], 404)
        ]);

        $response = $this->post('/weather', ['city' => 'InvalidCity']);

        $response->assertStatus(200);
        $response->assertViewIs('weather_form');
        $response->assertViewHas('error', 'Ошибка: city not found Попробуйте другое название.');
    }

    /**
     * Тест сетевой ошибки
     */
    public function test_network_error_handling()
    {
        Http::fake(function () {
            throw new \Exception('Network error');
        });

        $response = $this->post('/weather', ['city' => 'Moscow']);

        $response->assertStatus(200);
        $response->assertViewIs('weather_form');
        $response->assertViewHas('error', 'Произошла сетевая ошибка при подключении к OpenWeatherMap.');
    }
}
