import { apiClient } from "../../../app/services/apiClient";

function unwrapData(payload) {
  return payload?.data ?? null;
}

export async function createInstructorSession(classId, requestBody) {
  const payload = await apiClient.post(`/instructor/classes/${classId}/sessions`, requestBody);
  return unwrapData(payload);
}

export async function getCurrentSessionQr(sessionId) {
  const payload = await apiClient.get(`/instructor/sessions/${sessionId}/qr/current`);
  return unwrapData(payload);
}

export async function closeInstructorSession(sessionId, body = {}) {
  const payload = await apiClient.post(`/instructor/sessions/${sessionId}/close`, body);
  return unwrapData(payload);
}

export async function getInstructorSessionAttendance(sessionId) {
  const payload = await apiClient.get(`/instructor/sessions/${sessionId}/attendance`);
  return unwrapData(payload);
}

export async function getInstructorVerificationEvents(sessionId) {
  const payload = await apiClient.get(`/instructor/sessions/${sessionId}/verification-events`);
  return unwrapData(payload);
}

export async function submitStudentCheckIn(body) {
  const payload = await apiClient.post("/student/check-in", body);
  return unwrapData(payload);
}

export async function joinRemoteSession(sessionId) {
  const payload = await apiClient.post(`/student/remote-sessions/${sessionId}/join`, {});
  return unwrapData(payload);
}

export async function sendRemoteHeartbeat(sessionId) {
  const payload = await apiClient.post(`/student/remote-sessions/${sessionId}/heartbeat`, {});
  return unwrapData(payload);
}

export async function respondRemotePrompt(sessionId, promptId, answer) {
  const payload = await apiClient.post(
    `/student/remote-sessions/${sessionId}/prompts/${promptId}/response`,
    { answer }
  );
  return unwrapData(payload);
}
