import { useMemo } from "react";
import StatusBadge from "./StatusBadge";

function minutesRemaining(closesAtIso) {
  const closeTime = new Date(closesAtIso).getTime();
  const now = Date.now();
  return Math.ceil((closeTime - now) / 60000);
}

function QRSessionCard({ sessionCode, status, opensAt, closesAt }) {
  const remaining = useMemo(() => minutesRemaining(closesAt), [closesAt]);
  const remainingLabel =
    remaining > 0 ? `${remaining} minute${remaining > 1 ? "s" : ""} left` : "Session window closed";

  return (
    <article className="panel overflow-hidden">
      <div className="bg-lumina-ink px-5 py-4 text-white">
        <p className="text-xs uppercase tracking-[0.2em] text-white/70">Active Session</p>
        <div className="mt-3 flex flex-wrap items-center gap-3">
          <p className="font-mono text-sm">Code: {sessionCode}</p>
          <StatusBadge status={status} />
        </div>
      </div>
      <div className="panel-body space-y-2 text-sm text-lumina-deep/80">
        <p>
          <span className="font-semibold text-lumina-deep">Opens:</span> {opensAt}
        </p>
        <p>
          <span className="font-semibold text-lumina-deep">Closes:</span> {closesAt}
        </p>
        <p className="chip bg-lumina-warn/20 text-lumina-ink">Check-in deadline: {remainingLabel}</p>
      </div>
    </article>
  );
}

export default QRSessionCard;
