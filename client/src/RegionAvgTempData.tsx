import { useState } from "react";
import { TempDataForm } from "./TempDataForm.tsx";
import { TempDataTable } from "./TempDataTable.tsx";
import { getRegionAvgTempData } from "./api.ts";
import type { RegionOption, WeatherRow } from "./types.ts";

interface RegionAvgTempDataViewProps {
  regionOptions: RegionOption[];
}

export function RegionAvgTempDataView({
  regionOptions,
}: RegionAvgTempDataViewProps) {
  const [regionName, setRegionName] = useState("");
  const [startDate, setStartDate] = useState("2020-01-24");
  const [endDate, setEndDate] = useState("2020-02-29");
  const [error, setError] = useState<string | null>(null);
  const [regionAvgTempData, setRegionAvgTempData] = useState<
    WeatherRow[] | null
  >(null);
  const [displayedRegionName, setDisplayedRegionName] = useState<string>("");

  const onRegionAvgTempDataRequest = async () => {
    if (
      regionName.trim() === "" ||
      !regionOptions.some((region) => region.name === regionName)
    ) {
      setError("Please select a region.");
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
      const data = await getRegionAvgTempData(regionName, startDate, endDate);

      setDisplayedRegionName(regionName);
      setRegionAvgTempData(data);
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
        onSubmit={onRegionAvgTempDataRequest}
        error={error}
        buttonText="Get average regional temperature data"
      >
        <label htmlFor="regionName" className="p-2 font-bold">
          Region
        </label>
        <select
          id="regionName"
          value={regionName}
          onChange={(e) => setRegionName(e.target.value)}
          className="p-2 border-b-1 bg-gray-100 rounded-t-md focus:border-b-transparent"
        >
          <option value="">Select a region</option>
          {regionOptions.map((region) => (
            <option key={region.name} value={region.name}>
              {region.name}
            </option>
          ))}
        </select>
      </TempDataForm>

      {regionAvgTempData && (
        <TempDataTable
          title={`${displayedRegionName} average temperature data`}
          data={regionAvgTempData}
        />
      )}
    </div>
  );
}
