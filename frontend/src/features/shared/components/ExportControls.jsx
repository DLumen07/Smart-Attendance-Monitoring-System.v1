function ExportControls({ onExportCsv, onExportXlsx }) {
  return (
    <div className="flex flex-wrap items-center gap-2.5">
      <button type="button" className="btn-secondary pl-3 pr-3.5 py-1.5 text-[12px] bg-white border-gray-200 text-gray-700 hover:bg-gray-50 flex items-center gap-2" onClick={onExportCsv}>
        <svg className="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        Export CSV
      </button>
      <button type="button" className="btn-secondary pl-3 pr-3.5 py-1.5 text-[12px] bg-white border-gray-200 text-gray-700 hover:bg-gray-50 flex items-center gap-2" onClick={onExportXlsx}>
        <svg className="w-4 h-4 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        Export Excel
      </button>
    </div>
  );
}

export default ExportControls;
