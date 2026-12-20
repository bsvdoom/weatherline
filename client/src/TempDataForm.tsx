import { useId, type ReactNode } from "react";
interface TempDataFormProps {
  startDate: string;
  endDate: string;
  onStartDateChange: (value: string) => void;
  onEndDateChange: (value: string) => void;
  onSubmit: () => void;
  error: string | null;
  buttonText: string;
  /** View-specific fields (city or region selector). */
  children: ReactNode;
}
export function TempDataForm({
  startDate,
  endDate,
  onStartDateChange,
  onEndDateChange,
  onSubmit,
  error,
  buttonText,
  children,
}: TempDataFormProps) {
  const idPrefix = useId();
  return (
    <div className="py-4 px-8 max-w-md mx-auto mt-8 border-2 border-solid border-amber-500 rounded-lg">
      <div className="flex flex-col">
        {children}
        <label htmlFor={`${idPrefix}-startDate`} className="p-2 font-bold">
          Start date
        </label>
        <input
          id={`${idPrefix}-startDate`}
          type="date"
          value={startDate}
          onChange={(e) => onStartDateChange(e.target.value)}
          className="p-2 border-b-1 bg-gray-100 rounded-t-md focus:border-b-transparent"
        />
        <label htmlFor={`${idPrefix}-endDate`} className="p-2 font-bold">
          End date
        </label>
        <input
          id={`${idPrefix}-endDate`}
          type="date"
          value={endDate}
          onChange={(e) => onEndDateChange(e.target.value)}
          className="p-2 border-b-1 bg-gray-100 rounded-t-md focus:border-b-transparent"
        />
        {error && <span className="text-red-500 text-sm mt-2">{error}</span>}
        <button
          onClick={(e) => {
            e.preventDefault();
            onSubmit();
          }}
          className="mt-8 py-2 px-4 font-bold bg-amber-300 hover:bg-amber-400 active:bg-amber-500 rounded-lg cursor-pointer transition"
        >
          {buttonText}
        </button>
      </div>
    </div>
  );
}
