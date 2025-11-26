<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class WeatherController extends Controller
{
    public function getWeather(Request $request)
    {
        $validated = $request->validate([
            'city' => 'required|string|min:2|max:50|regex:/^[a-zA-Zа-яА-ЯёЁ\s\-]+$/u'
        ]);
        $city = $validated['city'];

        if (empty($city)) {
            // Если город не указан, возвращаем форму
            return view('weather_form', [
                'error' => 'Пожалуйста, введите название города для поиска.'
            ]);
        }

        $apiKey = env('OPENWEATHER_API_KEY');

        try {
            // Отправляем запрос к OpenWeather
            $response = Http::withoutVerifying()->get('https://api.openweathermap.org/data/2.5/weather', [
                'q' => $city,
                'appid' => $apiKey,
                'units' => 'metric',
                'lang' => 'ru',
            ]);

            $secondresponse = Http::withoutVerifying()->get('https://api.openweathermap.org/data/2.5/forecast', [
                'q' => $city,
                'appid' => $apiKey,
                'units' => 'metric',
                'lang' => 'ru',
            ]);
            // Если запрос вернул ответ
            if ($response->successful() && $secondresponse->successful()) {
                $weatherData = $response->json(); // Получаем данные
                $forecastData = $secondresponse->json();
                $hourlyForecast = array_slice($forecastData['list'], 0, 4);
                $dailyForecast = $this->processDailyForecast($forecastData['list']);
                // возвращаем форму с результатом
                return view('weather_result', [
                    'weather' => $weatherData,
                    'hourlyForecast' => $hourlyForecast,
                    'dailyForecast' => $dailyForecast,
                ]);

            } else {
                // Если API вернуло ошибку
                $errorMessage = $response->json()['message'] ?? 'Город не найден.';
                return view('weather_form', [
                    'error' => "Ошибка: {$errorMessage} Попробуйте другое название."
                ]);
            }

        } catch (\Throwable $e) {
            // Обработка сетевых ошибок
            return view('weather_form', [
                'error' => 'Произошла сетевая ошибка при подключении к OpenWeatherMap.'
            ]);
        }
    }

    // Функция для обработки почасовых данных для получения данных по дням
    public function processDailyForecast($forecastList)
    {
        $dailyData = [];

        foreach ($forecastList as $forecast) {
            $date = Carbon::createFromTimestamp($forecast['dt'])->format('Y-m-d');
            $time = Carbon::createFromTimestamp($forecast['dt'])->format('H:i');

            // Если это первый прогноз на этот день или прогноз на 12:00
            if (!isset($dailyData[$date]) || $time === '12:00') {
                $dailyData[$date] = [
                    'date' => Carbon::createFromTimestamp($forecast['dt'])->format('d.m.Y'),
                    'day_name' => Carbon::createFromTimestamp($forecast['dt'])->locale('ru')->dayName,
                    'temp' => round($forecast['main']['temp']),
                    'temp_min' => round($forecast['main']['temp_min']),
                    'temp_max' => round($forecast['main']['temp_max']),
                    'description' => $forecast['weather'][0]['description'],
                    'icon' => $forecast['weather'][0]['icon'],
                    'humidity' => $forecast['main']['humidity'],
                    'wind_speed' => $forecast['wind']['speed'],
                    'pressure' => round($forecast['main']['pressure'] * 0.75006),
                ];
            } else {
                // Обновляем мин/макс температуру
                $dailyData[$date]['temp_min'] = min($dailyData[$date]['temp_min'], round($forecast['main']['temp_min']));
                $dailyData[$date]['temp_max'] = max($dailyData[$date]['temp_max'], round($forecast['main']['temp_max']));
            }
        }

        // Берем только первые 5 дней
        return array_slice(array_values($dailyData), 0, 5);
    }


}
