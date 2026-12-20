export interface WeatherRow {
  date: string;
  tempMin: number | null;
  tempMax: number | null;
  precipitation: number | null;
}

export interface CityOption {
  id: number;
  name: string;
  region: string;
}

export interface RegionOption {
  name: string;
}
