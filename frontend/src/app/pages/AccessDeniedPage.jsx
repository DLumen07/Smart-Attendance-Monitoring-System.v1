import { Link } from "react-router-dom";

function AccessDeniedPage() {
  return (
    <main className="mx-auto flex min-h-screen w-full max-w-4xl items-center justify-center p-6">
      <section className="panel w-full max-w-xl">
        <header className="panel-header">
          <p className="chip bg-lumina-bad/10 text-lumina-bad">403 Access Denied</p>
          <h1 className="mt-3 font-heading text-2xl font-extrabold text-lumina-deep">
            You do not have permission to access this route.
          </h1>
        </header>
        <div className="panel-body space-y-4 text-sm text-lumina-deep/80">
          <p>
            Role-based route protection is active. Sign in with an account that has the
            required role for this page.
          </p>
          <Link to="/login" className="btn-primary">
            Return to Login
          </Link>
        </div>
      </section>
    </main>
  );
}

export default AccessDeniedPage;
