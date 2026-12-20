import type { WeatherRow } from "./types.ts";

interface Column {
  label: string;
  unit: string;
  getValue: (row: WeatherRow) => number | null;
}

type Statistic = [
  label: string,
  calculate: (values: number[]) => number | null,
];

const cellClass = "border border-gray-300 px-4 py-2";

function roundTo2(value: number): number {
  return Math.round(value * 100) / 100;
}

/** Average temperature calculated from the minimum and maximum values. */
function avgTemp(row: WeatherRow): number | null {
  if (row.tempMin === null || row.tempMax === null) return null;
  return roundTo2((row.tempMin + row.tempMax) / 2);
}

function calculateMedian(values: number[]): number | null {
  if (values.length === 0) return null;
  const sorted = [...values].sort((a, b) => a - b);
  const mid = Math.floor(sorted.length / 2);
  const median =
    sorted.length % 2 !== 0 ? sorted[mid] : (sorted[mid - 1] + sorted[mid]) / 2;
  return roundTo2(median);
}

function calculateMode(values: number[]): number | null {
  if (values.length === 0) return null;
  const modeMap = new Map<number, number>();
  values.forEach((v) => modeMap.set(v, (modeMap.get(v) ?? 0) + 1));
  return Array.from(modeMap.entries()).reduce((a, b) =>
    a[1] > b[1] ? a : b,
  )[0];
}

function formatValue(value: number | null, unit: string): string {
  return value !== null ? `${value} ${unit}` : "N/A";
}

function nonNull(values: (number | null)[]): number[] {
  return values.filter((v): v is number => v !== null);
}

const columns: Column[] = [
  { label: "Min temperature", unit: "°C", getValue: (r) => r.tempMin },
  { label: "Max temperature", unit: "°C", getValue: (r) => r.tempMax },
  { label: "Average temperature", unit: "°C", getValue: avgTemp },
  { label: "Precipitation", unit: "mm", getValue: (r) => r.precipitation },
];

const statistics: Statistic[] = [
  ["Median", calculateMedian],
  ["Mode", calculateMode],
];

interface TempDataTableProps {
  title: string;
  data: WeatherRow[];
}

export function TempDataTable({ title, data }: TempDataTableProps) {
  return (
    <div className="py-4 px-8 max-w-4xl mx-auto mt-8 border-2 border-solid border-amber-500 rounded-lg">
      <div className="flex flex-col">
        <h2 className="p-2 font-bold text-center text-lg">{title}</h2>
        <table className="table-auto border-collapse border border-gray-400">
          <thead>
            <tr>
              <th className={cellClass}>Date</th>
              {columns.map((col) => (
                <th key={col.label} className={cellClass}>
                  {col.label}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {data.map((row) => (
              <tr key={row.date}>
                <td className={cellClass}>{row.date}</td>
                {columns.map((col) => (
                  <td key={col.label} className={cellClass}>
                    {formatValue(col.getValue(row), col.unit)}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
          <tfoot>
            {statistics.map(([statLabel, calculate]) => (
              <tr key={statLabel}>
                <td className={`${cellClass} font-bold`}>{statLabel}</td>
                {columns.map((col) => (
                  <td key={col.label} className={`${cellClass} font-bold`}>
                    {formatValue(
                      calculate(nonNull(data.map(col.getValue))),
                      col.unit,
                    )}
                  </td>
                ))}
              </tr>
            ))}
          </tfoot>
        </table>
      </div>
    </div>
  );
}
