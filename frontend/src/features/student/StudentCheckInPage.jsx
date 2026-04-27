import { useState } from "react";
import {
  joinRemoteSession,
  respondRemotePrompt,
  sendRemoteHeartbeat,
  submitStudentCheckIn,
} from "../shared/services/attendanceService";

function normalizeError(error, fallback) {
  if (error?.code) {
    return `${fallback} (${error.code})`;
  }

  return error?.message || fallback;
}

function StudentCheckInPage() {
  const [checkInForm, setCheckInForm] = useState({
    sessionCode: "",
    qrToken: "",
    networkFingerprint: "campus-wifi-fp-01",
  });
  const [remoteForm, setRemoteForm] = useState({
    sessionId: "",
  });

  const [activePrompt, setActivePrompt] = useState(null);
  const [promptAnswer, setPromptAnswer] = useState("");
  const [isSubmittingOnsite, setIsSubmittingOnsite] = useState(false);
  const [isJoiningRemote, setIsJoiningRemote] = useState(false);
  const [isSendingHeartbeat, setIsSendingHeartbeat] = useState(false);
  const [isSubmittingPrompt, setIsSubmittingPrompt] = useState(false);

  const [onsiteResult, setOnsiteResult] = useState(null);
  const [remoteResult, setRemoteResult] = useState(null);
  const [heartbeatResult, setHeartbeatResult] = useState(null);
  const [promptResult, setPromptResult] = useState(null);
  const [errorMessage, setErrorMessage] = useState("");

  const onSubmitOnsite = async (event) => {
    event.preventDefault();
    setErrorMessage("");
    setOnsiteResult(null);
    setIsSubmittingOnsite(true);

    try {
      const result = await submitStudentCheckIn({
        sessionCode: checkInForm.sessionCode,
        qrToken: checkInForm.qrToken,
        checkInMode: "onsite_qr",
        verificationContext: {
          networkFingerprint: checkInForm.networkFingerprint,
        },
      });

      setOnsiteResult(result);
    } catch (error) {
      setErrorMessage(normalizeError(error, "On-site check-in failed"));
    } finally {
      setIsSubmittingOnsite(false);
    }
  };

  const onJoinRemote = async () => {
    setErrorMessage("");
    setRemoteResult(null);
    setHeartbeatResult(null);
    setPromptResult(null);
    setIsJoiningRemote(true);

    try {
      const sessionId = Number(remoteForm.sessionId);
      const result = await joinRemoteSession(sessionId);
      setRemoteResult(result);
      setActivePrompt(result?.prompt || null);
      setPromptAnswer("");
    } catch (error) {
      setErrorMessage(normalizeError(error, "Remote join failed"));
    } finally {
      setIsJoiningRemote(false);
    }
  };

  const onSendHeartbeat = async () => {
    setErrorMessage("");
    setHeartbeatResult(null);
    setIsSendingHeartbeat(true);

    try {
      const sessionId = Number(remoteForm.sessionId);
      const result = await sendRemoteHeartbeat(sessionId);
      setHeartbeatResult(result);
      if (result?.prompt) {
        setActivePrompt(result.prompt);
        setPromptAnswer("");
      }
    } catch (error) {
      setErrorMessage(normalizeError(error, "Heartbeat failed"));
    } finally {
      setIsSendingHeartbeat(false);
    }
  };

  const onSubmitPrompt = async (event) => {
    event.preventDefault();
    if (!activePrompt?.promptId) {
      return;
    }

    setErrorMessage("");
    setPromptResult(null);
    setIsSubmittingPrompt(true);

    try {
      const sessionId = Number(remoteForm.sessionId);
      const result = await respondRemotePrompt(
        sessionId,
        activePrompt.promptId,
        promptAnswer
      );
      setPromptResult(result);
    } catch (error) {
      setErrorMessage(normalizeError(error, "Prompt response failed"));
    } finally {
      setIsSubmittingPrompt(false);
    }
  };

  return (
    <section className="space-y-6">
      <section className="panel">
        <header className="panel-header">
          <h2 className="font-heading text-lg font-bold text-lumina-deep">On-Site QR Check-In</h2>
          <p className="mt-1 text-sm text-lumina-deep/70">
            Submit the active session code and rotating QR token payload from your instructor.
          </p>
        </header>

        <div className="panel-body">
          <form className="grid gap-4 md:grid-cols-2" onSubmit={onSubmitOnsite}>
            <label>
              <span className="label">Session Code</span>
              <input
                className="input"
                value={checkInForm.sessionCode}
                onChange={(event) =>
                  setCheckInForm((current) => ({ ...current, sessionCode: event.target.value }))
                }
                placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"
                required
              />
            </label>
            <label>
              <span className="label">Network Fingerprint</span>
              <input
                className="input"
                value={checkInForm.networkFingerprint}
                onChange={(event) =>
                  setCheckInForm((current) => ({ ...current, networkFingerprint: event.target.value }))
                }
                placeholder="campus-wifi-fp-01"
              />
            </label>
            <label className="md:col-span-2">
              <span className="label">QR Token Payload</span>
              <textarea
                className="input min-h-24"
                value={checkInForm.qrToken}
                onChange={(event) =>
                  setCheckInForm((current) => ({ ...current, qrToken: event.target.value }))
                }
                placeholder="Paste rotating QR payload"
                required
              />
            </label>
            <div className="md:col-span-2">
              <button className="btn-primary" type="submit" disabled={isSubmittingOnsite}>
                {isSubmittingOnsite ? "Submitting..." : "Submit On-Site Check-In"}
              </button>
            </div>
          </form>

          {onsiteResult ? (
            <p className="mt-4 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700">
              Check-in recorded with status: <strong>{onsiteResult.status}</strong>
            </p>
          ) : null}
        </div>
      </section>

      <section className="panel">
        <header className="panel-header">
          <h2 className="font-heading text-lg font-bold text-lumina-deep">Remote Verification</h2>
          <p className="mt-1 text-sm text-lumina-deep/70">
            Join remote session, send heartbeat, and answer prompts for presence validation.
          </p>
        </header>

        <div className="panel-body space-y-4">
          <div className="grid gap-3 md:grid-cols-[220px_auto_auto] md:items-end">
            <label>
              <span className="label">Session ID</span>
              <input
                type="number"
                min="1"
                className="input"
                value={remoteForm.sessionId}
                onChange={(event) =>
                  setRemoteForm((current) => ({ ...current, sessionId: event.target.value }))
                }
                required
              />
            </label>
            <button
              type="button"
              className="btn-primary"
              onClick={onJoinRemote}
              disabled={isJoiningRemote || !remoteForm.sessionId}
            >
              {isJoiningRemote ? "Joining..." : "Join Remote Session"}
            </button>
            <button
              type="button"
              className="btn-secondary"
              onClick={onSendHeartbeat}
              disabled={isSendingHeartbeat || !remoteForm.sessionId}
            >
              {isSendingHeartbeat ? "Sending..." : "Send Heartbeat"}
            </button>
          </div>

          {remoteResult ? (
            <p className="rounded-md border border-blue-200 bg-blue-50 px-3 py-2 text-sm text-blue-700">
              Remote join successful.
            </p>
          ) : null}

          {heartbeatResult ? (
            <p className="rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700">
              Heartbeat accepted. Connected seconds: {heartbeatResult.connectedSeconds},
              missed prompts: {heartbeatResult.missedPrompts}.
            </p>
          ) : null}

          {activePrompt ? (
            <form className="rounded-lg border border-gray-200 p-4" onSubmit={onSubmitPrompt}>
              <p className="text-sm font-semibold text-gray-800">Active Prompt</p>
              <p className="mt-2 text-sm text-gray-700">{activePrompt.question}</p>
              <p className="mt-1 text-xs text-gray-500">Expires at: {activePrompt.expiresAt}</p>

              <div className="mt-3 flex flex-wrap items-center gap-2">
                <input
                  className="input max-w-[180px]"
                  value={promptAnswer}
                  onChange={(event) => setPromptAnswer(event.target.value)}
                  placeholder="Your answer"
                  required
                />
                <button
                  type="submit"
                  className="btn-primary"
                  disabled={isSubmittingPrompt}
                >
                  {isSubmittingPrompt ? "Submitting..." : "Submit Answer"}
                </button>
              </div>
            </form>
          ) : null}

          {promptResult ? (
            <p className="rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700">
              Prompt evaluated. Correct: {String(promptResult.isCorrect)}. Verified: {String(promptResult.isVerified)}.
            </p>
          ) : null}
        </div>
      </section>

      {errorMessage ? (
        <p className="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
          {errorMessage}
        </p>
      ) : null}
    </section>
  );
}

export default StudentCheckInPage;
