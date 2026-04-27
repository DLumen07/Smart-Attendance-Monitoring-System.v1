import { useState } from "react";
import { Navigate, useNavigate } from "react-router-dom";
import { useAuth } from "../context/AuthContext";
import { resolveHomePath } from "../../features/shared/utils/roleUtils";

const demoRoleOptions = [
  { key: "admin", label: "Enter as Admin" },
  { key: "instructor", label: "Enter as Instructor" },
  { key: "student", label: "Enter as Student" },
];

function LoginPage() {
  const { isAuthenticated, user, login, loginAsDemoRole } = useAuth();
  const navigate = useNavigate();

  const [formState, setFormState] = useState({
    email: "",
    password: "",
  });
  const [errorMessage, setErrorMessage] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);

  if (isAuthenticated) {
    return <Navigate to={resolveHomePath(user?.roles ?? [])} replace />;
  }

  const onSubmit = async (event) => {
    event.preventDefault();
    setErrorMessage("");
    setIsSubmitting(true);

    try {
      const loggedInUser = await login(formState.email, formState.password);
      navigate(resolveHomePath(loggedInUser?.roles ?? []), { replace: true });
    } catch (error) {
      setErrorMessage(
        error?.message ||
          "Login endpoint is not yet implemented in backend. Use the role entry buttons for now."
      );
    } finally {
      setIsSubmitting(false);
    }
  };

  const onDemoLogin = (role) => {
    loginAsDemoRole(role);
    navigate(resolveHomePath([role]), { replace: true });
  };

  return (
    <main className="flex min-h-screen items-center justify-center p-4">
      <div className="w-full max-w-[900px] overflow-hidden rounded-2xl bg-white shadow-[0_10px_40px_-10px_rgba(0,0,0,0.08)] ring-1 ring-gray-200 lg:grid lg:grid-cols-2">
        <section className="bg-gradient-to-b from-lumina-deep to-lumina-ink p-10 text-white flex flex-col justify-between">
          <div>
            <div className="flex items-center gap-3">
              <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/20">
                <svg className="h-5 w-5 text-lumina-glow" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
              </div>
              <span className="font-heading font-bold tracking-widest text-sm text-white/90">SAMS</span>
            </div>
            <div className="mt-16">
              <h1 className="font-heading text-3xl font-bold leading-[1.2] text-white">
                Attendance monitoring,<br/>
                <span className="text-lumina-glow">reimagined.</span>
              </h1>
              <p className="mt-4 max-w-sm text-[15px] leading-relaxed text-white/70">
                Modern role-based structural templates, precise policy application, and seamless hardware integration inside the SAMS ecosystem.
              </p>
            </div>
          </div>
          
          <div className="mt-16 text-sm text-white/40">
            <p>&copy; {new Date().getFullYear()} SAMS Platform</p>
          </div>
        </section>

        <section className="p-8 sm:p-12 lg:p-14">
          <div className="mb-8">
            <h2 className="font-heading text-2xl font-bold text-gray-900">Welcome back</h2>
            <p className="mt-1.5 text-[14px] text-gray-500">Sign in to access your portal</p>
          </div>

          <form className="space-y-4" onSubmit={onSubmit}>
            <div>
              <label>
                <span className="label">Email address</span>
                <input
                  className="input"
                  type="email"
                  value={formState.email}
                  onChange={(event) =>
                    setFormState((current) => ({ ...current, email: event.target.value }))
                  }
                  placeholder="admin@sams.edu"
                  required
                />
              </label>
            </div>
            <div>
              <label>
                <div className="flex items-center justify-between mb-1.5">
                  <span className="label !mb-0">Password</span>
                  <a href="#" className="text-[13px] font-medium text-lumina-glow hover:text-lumina-deep transition-colors">Forgot password?</a>
                </div>
                <input
                  className="input"
                  type="password"
                  value={formState.password}
                  onChange={(event) =>
                    setFormState((current) => ({ ...current, password: event.target.value }))
                  }
                  placeholder="••••••••"
                  required
                />
              </label>
            </div>

            {errorMessage ? (
              <div className="flex items-center gap-2 rounded-md bg-red-50 p-3 text-[13px] text-red-700 ring-1 ring-inset ring-red-600/20">
                <svg className="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                  <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clipRule="evenodd" />
                </svg>
                <p>{errorMessage}</p>
              </div>
            ) : null}

            <button className="btn-primary w-full py-2.5 mt-2" type="submit" disabled={isSubmitting}>
              {isSubmitting ? "Authenticating..." : "Sign in"}
            </button>
          </form>

          <div className="mt-10">
            <div className="relative mb-6">
              <div className="absolute inset-0 flex items-center" aria-hidden="true">
                <div className="w-full border-t border-gray-200"></div>
              </div>
              <div className="relative flex justify-center">
                <span className="bg-white px-3 text-[12px] font-medium text-gray-500 uppercase tracking-widest">Demo Sandbox</span>
              </div>
            </div>
            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
              {demoRoleOptions.map((roleOption) => (
                <button
                  key={roleOption.key}
                  type="button"
                  className="btn-secondary text-[12px] py-2"
                  onClick={() => onDemoLogin(roleOption.key)}
                >
                  {roleOption.label.replace('Enter as ', '')}
                </button>
              ))}
            </div>
          </div>
        </section>
      </div>
    </main>
  );
}

export default LoginPage;
