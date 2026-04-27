import { Link } from "react-router-dom";

function NotFoundPage() {
  return (
    <main className="mx-auto flex min-h-screen w-full max-w-4xl items-center justify-center p-6">
      <section className="panel w-full max-w-xl">
        <header className="panel-header">
          <p className="chip bg-lumina-deep/10 text-lumina-deep">404 Not Found</p>
          <h1 className="mt-3 font-heading text-2xl font-extrabold text-lumina-deep">
            The page you requested is unavailable.
          </h1>
        </header>
        <div className="panel-body space-y-4 text-sm text-lumina-deep/80">
          <p>The route does not exist or has not been added to this role group yet.</p>
          <Link to="/" className="btn-primary">
            Go to Home
          </Link>
        </div>
      </section>
    </main>
  );
}

export default NotFoundPage;
