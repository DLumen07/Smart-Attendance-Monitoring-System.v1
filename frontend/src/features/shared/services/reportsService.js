import { apiClient } from "../../../app/services/apiClient";

function toQuery(params) {
  const searchParams = new URLSearchParams();

  Object.entries(params).forEach(([key, value]) => {
    if (value === null || value === undefined || value === "") {
      return;
    }

    searchParams.set(key, String(value));
  });

  const encoded = searchParams.toString();
  return encoded ? `?${encoded}` : "";
}

function unwrapData(payload) {
  return payload?.data ?? null;
}

export async function getReportsOverview({ startDate, endDate }) {
  const query = toQuery({ startDate, endDate });
  const payload = await apiClient.get(`/reports/overview${query}`);
  return unwrapData(payload);
}

export async function getAttendanceReport({ startDate, endDate, classId = null }) {
  const query = toQuery({ startDate, endDate, classId });
  const payload = await apiClient.get(`/reports/attendance${query}`);
  return unwrapData(payload);
}
