export interface WeatherData {
    id: number;
    name: string;
    country: string;
    temp: number;
    feels_like: number;
    temp_min: number;
    temp_max: number;
    pressure: number;
    humidity: number;
    visibility: number | null;
    wind_speed: number;
    wind_deg: number;
    clouds: number;
    description: string | null;
    icon: string | null;
    main: string | null;
    sunrise: number | null;
    sunset: number | null;
    timezone: number;
    dt: number | null;
}
