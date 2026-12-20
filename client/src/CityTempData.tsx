import { useState } from "react";
import { TempDataForm } from "./TempDataForm.tsx";
import { TempDataTable } from "./TempDataTable.tsx";
import { getCityTempData } from "./api.ts";
import type { CityOption, WeatherRow } from "./types.ts";

interface CityTempDataViewProps {
  cityOptions: CityOption[];
}

export function CityTempDataView({ cityOptions }: CityTempDataViewProps) {
  const [cityId, setCityId] = useState(0);
  const [startDate, setStartDate] = useState("2020-01-24");
  const [endDate, setEndDate] = useState("2020-02-29");
  const [error, setError] = useState<string | null>(null);
  const [cityTempData, setCityTempData] = useState<WeatherRow[] | null>(null);
  const [displayedCityName, setDisplayedCityName] = useState<string>("");

  const onCityTempDataRequest = async () => {
    if (!cityId || cityId <= 0 || isNaN(cityId)) {
      setError("Please select a city.");
      return;
    }

    if (startDate.trim() === "" || isNaN(Date.parse(startDate))) {
      setError("Please enter a valid start date.");
      return;
    }

    if (endDate.trim() === "" || isNaN(Date.parse(endDate))) {
      setError("Please enter a valid end date.");
      return;
    }

    if (new Date(startDate) > new Date(endDate)) {
      setError("The start date must not be after the end date.");
      return;
    }

    if (new Date(startDate) > new Date()) {
      setError("The start date must not be in the future.");
      return;
    }

    setError(null);

    try {
      const data = await getCityTempData(cityId, startDate, endDate);
      const city = cityOptions.find((c) => c.id === cityId);

      setDisplayedCityName(city ? `${city.name} (${city.region})` : "");
      setCityTempData(data);
    } catch (e) {
      setError(`API error: ${e instanceof Error ? e.message : String(e)}`);
    }
  };

  return (
    <div className="flex flex-col items-center gap-4 overflow-x-auto">
      <TempDataForm
        startDate={startDate}
        endDate={endDate}
        onStartDateChange={setStartDate}
        onEndDateChange={setEndDate}
        onSubmit={onCityTempDataRequest}
        error={error}
        buttonText="Get city temperature data"
      >
        <label htmlFor="cityId" className="p-2 font-bold">
          City
        </label>
        <select
          id="cityId"
          value={cityId}
          onChange={(e) => setCityId(Number(e.target.value))}
          className="p-2 border-b-1 bg-gray-100 rounded-t-md focus:border-b-transparent"
        >
          <option value="">Select a city</option>
          {cityOptions.map((city) => (
            <option key={city.id} value={city.id}>
              {city.name} ({city.region})
            </option>
          ))}
        </select>
      </TempDataForm>

      {cityTempData && (
        <TempDataTable
          title={`${displayedCityName} temperature data`}
          data={cityTempData}
        />
      )}
    </div>
  );
}
