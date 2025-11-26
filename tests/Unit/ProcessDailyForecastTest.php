<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Http\Controllers\WeatherController;
use Carbon\Carbon;

class ProcessDailyForecastTest extends TestCase
{
    private WeatherController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new WeatherController();
    }

    /**
     * Тест обработки прогноза погоды
     */
    public function test_process_daily_forecast()
    {
        $forecastList = [
            [
                'dt' => Carbon::now()->startOfDay()->addHours(12)->timestamp,
                'main' => [
                    'temp' => 20.5,
                    'temp_min' => 18.0,
                    'temp_max' => 22.0,
                    'humidity' => 65,
                    'pressure' => 1013
                ],
                'weather' => [[
                    'description' => 'ясно',
                    'icon' => '01d'
                ]],
                'wind' => ['speed' => 3.2]
            ],
            [
                'dt' => Carbon::now()->startOfDay()->addHours(15)->timestamp,
                'main' => [
                    'temp' => 22.0,
                    'temp_min' => 17.0, // Новый минимум
                    'temp_max' => 25.0, // Новый максимум
                    'humidity' => 60,
                    'pressure' => 1012
                ],
                'weather' => [[
                    'description' => 'облачно',
                    'icon' => '02d'
                ]],
                'wind' => ['speed' => 2.8]
            ]
        ];

        $result = $this->controller->processDailyForecast($forecastList);

        $this->assertCount(1, $result);
        $this->assertEquals(17, $result[0]['temp_min']); // Должен взять минимальную температуру
        $this->assertEquals(25, $result[0]['temp_max']); // Должен взять максимальную температуру
        $this->assertEquals(759, $result[0]['pressure']); // Проверка конвертации давления
    }

    /**
     * Тест ограничения по 5 дням
     */
    public function test_forecast_limited_to_5_days()
    {
        $forecastList = [];

        // Создаем данные для 7 дней
        for ($i = 0; $i < 7; $i++) {
            $forecastList[] = [
                'dt' => Carbon::now()->addDays($i)->startOfDay()->addHours(12)->timestamp,
                'main' => [
                    'temp' => 20 + $i,
                    'temp_min' => 18 + $i,
                    'temp_max' => 22 + $i,
                    'humidity' => 65,
                    'pressure' => 1013
                ],
                'weather' => [[
                    'description' => 'ясно',
                    'icon' => '01d'
                ]],
                'wind' => ['speed' => 3.2]
            ];
        }

        $result = $this->controller->processDailyForecast($forecastList);

        $this->assertCount(5, $result); // Должен вернуть только 5 дней
    }
}
