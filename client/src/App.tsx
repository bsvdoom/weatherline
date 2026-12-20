import { useEffect, useState } from "react";
import { CityTempDataView } from "./CityTempData.tsx";
import { RegionAvgTempDataView } from "./RegionAvgTempData.tsx";
import { getCitiesAndRegions } from "./api.ts";
import type { CityOption, RegionOption } from "./types.ts";

/**
 * Fetch the city and region lists once and pass them to both views as props,
 * so neither view needs to fetch them separately.
 */
export function App() {
  const [cityOptions, setCityOptions] = useState<CityOption[]>([]);
  const [regionOptions, setRegionOptions] = useState<RegionOption[]>([]);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    getCitiesAndRegions()
      .then((data) => {
        setCityOptions(data.cities);
        setRegionOptions(data.regions);
      })
      .catch((err: Error) => {
        setError(`Failed to load cities and regions: ${err.message}`);
      });
  }, []);

  return (
    <>
      {error && <p className="mt-4 text-center text-red-500">{error}</p>}
      <CityTempDataView cityOptions={cityOptions} />
      <RegionAvgTempDataView regionOptions={regionOptions} />
    </>
  );
}
