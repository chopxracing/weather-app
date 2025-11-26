<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Погода: {{ $weather['name'] ?? 'Город' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f0f2f5; }
        .weather-card { max-width: 1200px; margin: 30px auto; border-radius: 15px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); background: #fff; }
        .main-temp { font-size: 4rem; font-weight: 300; line-height: 1; color: #28a745; }
        .detail-item { padding: 8px 0; border-bottom: 1px solid #eee; }
        .hourly-box { border: 1px solid #ddd; border-radius: 10px; padding: 10px; margin: 0 5px; background: #fafafa; }
        .hourly-icon { font-size: 2rem; }
        .daily-card { border: 1px solid #e9ecef; border-radius: 10px; padding: 15px; margin-bottom: 10px; background: #f8f9fa; }
        .daily-card:hover { background: #e9ecef; transition: background 0.3s ease; }
    </style>
</head>
<body>

<div class="container">
    <div class="card weather-card border-0">
        <div class="card-body p-4">
            <div class="row">
                <!-- Левая колонка - основная информация -->
                <div class="col-lg-8">
                    <h1 class="card-title text-center text-primary mb-2">
                        <i class="bi bi-geo-alt"></i> {{ $weather['name'] ?? 'Город не найден' }}
                    </h1>
                    <p class="text-center text-muted mb-4">
                        @php
                            $timezone = $weather['timezone'] ?? 0;
                            $currentTime = time() + $timezone;
                        @endphp
                        Местное время: {{ date('H:i, d.m.Y', $currentTime) }}
                    </p>

                    <div class="d-flex justify-content-center align-items-center mb-4">
                        <div class="main-temp me-4">
                            {{ round($weather['main']['temp'] ?? 0) }}°C
                        </div>
                        <div class="text-start">
                            <p class="fs-4 fw-bold mb-0">
                                {{ ucfirst($weather['weather'][0]['description'] ?? 'Нет данных') }}
                            </p>
                            <p class="text-secondary mb-0">Ощущается как: {{ round($weather['main']['feels_like'] ?? 0) }}°C</p>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h5 class="text-secondary mb-3 text-center">Прогноз на ближайшие часы</h5>

                    <div class="d-flex justify-content-between text-center">
                        @foreach ($hourlyForecast as $f)
                            @php
                                $time = date('H:00', $f['dt'] + $timezone);
                                $weatherMain = $f['weather'][0]['main'] ?? 'Clear';
                                $icon = 'bi-cloud';

                                switch($weatherMain) {
                                    case 'Clear': $icon = 'bi-sun'; break;
                                    case 'Rain': $icon = 'bi-cloud-rain'; break;
                                    case 'Snow': $icon = 'bi-snow'; break;
                                    case 'Clouds': $icon = 'bi-cloud'; break;
                                    case 'Thunderstorm': $icon = 'bi-cloud-lightning-rain'; break;
                                    case 'Drizzle': $icon = 'bi-cloud-drizzle'; break;
                                    case 'Mist': case 'Fog': $icon = 'bi-cloud-fog'; break;
                                }
                            @endphp
                            <div class="hourly-box flex-fill">
                                <div class="fw-bold mb-2 text-primary">{{ $time }}</div>
                                <i class="bi {{ $icon }} hourly-icon text-info mb-2"></i>
                                <div class="fw-bold fs-5 text-success">{{ round($f['main']['temp']) }}°C</div>
                                <div class="small text-muted">{{ round($f['wind']['speed']) }} м/с</div>
                            </div>
                        @endforeach
                    </div>

                    <hr class="my-4">

                    <h5 class="text-secondary mb-3">Детали текущих условий</h5>
                    <ul class="list-unstyled">
                        <li class="d-flex justify-content-between detail-item">
                            <span class="text-muted"><i class="bi bi-thermometer-high"></i> Макс. / Мин. температура:</span>
                            <span class="fw-bold">{{ round($weather['main']['temp_max'] ?? 0) }}°C / {{ round($weather['main']['temp_min'] ?? 0) }}°C</span>
                        </li>
                        <li class="d-flex justify-content-between detail-item">
                            <span class="text-muted"><i class="bi bi-wind"></i> Скорость ветра:</span>
                            <span class="fw-bold">{{ $weather['wind']['speed'] ?? '0' }} м/с</span>
                        </li>
                        <li class="d-flex justify-content-between detail-item">
                            <span class="text-muted"><i class="bi bi-droplet"></i> Влажность:</span>
                            <span class="fw-bold">{{ $weather['main']['humidity'] ?? '0' }}%</span>
                        </li>
                        <li class="d-flex justify-content-between detail-item">
                            <span class="text-muted"><i class="bi bi-speedometer2"></i> Давление:</span>
                            <span class="fw-bold">{{ round(($weather['main']['pressure'] ?? 0) * 0.75006) }} мм рт. ст.</span>
                        </li>
                        <li class="d-flex justify-content-between detail-item">
                            <span class="text-muted"><i class="bi bi-eye"></i> Видимость:</span>
                            <span class="fw-bold">{{ round(($weather['visibility'] ?? 0) / 1000, 1) }} км</span>
                        </li>
                    </ul>

                    <div class="text-center mt-4">
                        <a href="{{ route('weather.form') }}" class="btn btn-outline-primary">Новый поиск</a>
                    </div>
                </div>

                <!-- Правая колонка - прогноз по дням -->
                <div class="col-lg-4">
                    <div class="sticky-top" style="top: 20px;">
                        <h5 class="text-secondary mb-3 text-center">Прогноз на 5 дней</h5>

                        @foreach ($dailyForecast as $day)
                            @php
                                $weatherIcon = $day['icon'] ?? '01d';
                                $iconClass = 'bi-sun';

                                $iconMap = [
                                    '01d' => 'bi-sun', '01n' => 'bi-moon',
                                    '02d' => 'bi-cloud-sun', '02n' => 'bi-cloud-moon',
                                    '03d' => 'bi-cloud', '03n' => 'bi-cloud',
                                    '04d' => 'bi-clouds', '04n' => 'bi-clouds',
                                    '09d' => 'bi-cloud-rain', '09n' => 'bi-cloud-rain',
                                    '10d' => 'bi-cloud-drizzle', '10n' => 'bi-cloud-drizzle',
                                    '11d' => 'bi-cloud-lightning', '11n' => 'bi-cloud-lightning',
                                    '13d' => 'bi-snow', '13n' => 'bi-snow',
                                    '50d' => 'bi-cloud-fog', '50n' => 'bi-cloud-fog',
                                ];
                                $iconClass = $iconMap[$weatherIcon] ?? 'bi-cloud';
                            @endphp

                            <div class="daily-card">
                                <div class="row align-items-center">
                                    <div class="col-4">
                                        <div class="text-center">
                                            <i class="bi {{ $iconClass }} fs-3 text-warning mb-2"></i>
                                            <div class="fw-bold text-success fs-5">{{ $day['temp'] }}°C</div>
                                        </div>
                                    </div>
                                    <div class="col-8">
                                        <div class="fw-bold text-primary">{{ $day['day_name'] }}</div>
                                        <div class="small text-muted mb-1">{{ $day['date'] }}</div>
                                        <div class="small mb-1">
                                            <span class="badge bg-light text-dark">{{ $day['description'] }}</span>
                                        </div>
                                        <div class="small text-muted">
                                            <i class="bi bi-thermometer-high"></i> {{ $day['temp_max'] }}° / {{ $day['temp_min'] }}°
                                        </div>
                                        <div class="small text-muted">
                                            <i class="bi bi-droplet"></i> {{ $day['humidity'] }}%
                                            <i class="bi bi-wind ms-2"></i> {{ $day['wind_speed'] }} м/с
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
