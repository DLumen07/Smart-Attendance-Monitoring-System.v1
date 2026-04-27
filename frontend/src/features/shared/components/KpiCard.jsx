function KpiCard({ label, value, detail, tone = "default" }) {
  const toneClass =
    tone === "good"
      ? "bg-green-50 text-green-700 ring-green-600/20"
      : tone === "warn"
      ? "bg-yellow-50 text-yellow-800 ring-yellow-600/20"
      : "bg-blue-50 text-blue-700 ring-blue-700/10";

  return (
    <article className="panel flex flex-col justify-between h-full hover:-translate-y-0.5 hover:shadow-md transition-transform duration-300">
      <div className="p-5 flex items-center justify-between">
        <div>
          <p className="text-[12px] font-semibold uppercase tracking-wider text-gray-500">{label}</p>
          <p className="mt-2 text-3xl font-bold tracking-tight text-gray-900">{value}</p>
        </div>
        <div className={`mt-3 inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${toneClass}`}>
          {detail}
        </div>
      </div>
    </article>
  );
}

export default KpiCard;
