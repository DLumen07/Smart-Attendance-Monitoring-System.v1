function DateRangeFilter({ fromDate, toDate, onChange, onApply }) {
  return (
    <section className="bg-white rounded-xl border border-gray-200 shadow-sm p-4">
      <div className="flex flex-col sm:flex-row sm:items-end gap-3 lg:gap-5 px-1 relative">
        <div className="flex items-center gap-3 w-full sm:w-auto">
          <svg className="w-5 h-5 text-gray-400 hidden lg:block mb-[5px]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
             <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
          </svg>
          <div className="flex-1">
            <label className="block text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Start Date</label>
            <input
              type="date"
              className="input py-1.5 text-[13px] w-full"
              value={fromDate}
              onChange={(event) => onChange("fromDate", event.target.value)}
            />
          </div>
        </div>
        <div className="flex-1 w-full sm:w-auto max-w-[200px]">
          <label className="block text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-1.5">End Date</label>
          <input
            type="date"
            className="input py-1.5 text-[13px] w-full"
            value={toDate}
            onChange={(event) => onChange("toDate", event.target.value)}
          />
        </div>
        <div className="sm:ml-auto w-full sm:w-auto mt-2 sm:mt-0">
          <button type="button" className="btn-primary w-full sm:w-auto py-2 text-[13px] px-5 flex items-center justify-center gap-2" onClick={onApply}>
            <svg className="w-4 h-4 text-white/80" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
            </svg>
            Apply Filter
          </button>
        </div>
      </div>
    </section>
  );
}

export default DateRangeFilter;
