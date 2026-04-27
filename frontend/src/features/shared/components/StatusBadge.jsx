const statusClassMap = {
  present: "bg-green-50 text-green-700 ring-green-600/20",
  late: "bg-yellow-50 text-yellow-800 ring-yellow-600/20",
  absent: "bg-red-50 text-red-700 ring-red-600/10",
  excused: "bg-blue-50 text-blue-700 ring-blue-700/10",
  open: "bg-emerald-50 text-emerald-700 ring-emerald-600/20",
  closed: "bg-gray-100 text-gray-600 ring-gray-500/10",
  cancelled: "bg-red-50 text-red-700 ring-red-600/10",
};

function StatusBadge({ status }) {
  const key = String(status || "").toLowerCase();
  const className = statusClassMap[key] || "bg-gray-50 text-gray-600 ring-gray-500/10";
  const text = key ? key[0].toUpperCase() + key.slice(1) : "Unknown";

  return <span className={`chip ${className}`}>{text}</span>;
}

export default StatusBadge;
