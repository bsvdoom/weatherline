import type { CityOption, RegionOption, WeatherRow } from "./types.ts";

const baseUrl = import.meta.env.VITE_API_URL;

async function getJson<T>(
  path: string,
  params: Record<string, string> = {},
): Promise<T> {
  const query = new URLSearchParams(params).toString();
  const res = await fetch(`${baseUrl}${path}${query ? `?${query}` : ""}`);
  if (!res.ok) {
    const err = (await res.json()) as { error: string };
    throw new Error(err.error);
  }
  return (await res.json()) as T;
}

export function getCitiesAndRegions() {
  return getJson<{ cities: CityOption[]; regions: RegionOption[] }>(
    "/cities-and-regions",
  );
}

export function getCityTempData(
  cityId: number,
  startDate: string,
  endDate: string,
) {
  return getJson<WeatherRow[]>("/city-temp-data", {
    cityId: String(cityId),
    startDate,
    endDate,
  });
}

export function getRegionAvgTempData(
  regionName: string,
  startDate: string,
  endDate: string,
) {
  return getJson<WeatherRow[]>("/region-avg-temp-data", {
    regionName,
    startDate,
    endDate,
  });
}
