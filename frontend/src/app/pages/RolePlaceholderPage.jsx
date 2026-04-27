function RolePlaceholderPage({ title, subtitle }) {
  return (
    <section className="panel">
      <header className="panel-header">
        <h2 className="font-heading text-xl font-extrabold text-lumina-deep">{title}</h2>
        <p className="mt-1 text-sm text-lumina-deep/70">{subtitle}</p>
      </header>
      <div className="panel-body space-y-3 text-sm text-lumina-deep/80">
        <p>This route is scaffolded for Phase 3 and intentionally lightweight.</p>
        <p>
          Full feature logic and API integration for this section will be implemented in
          later phases.
        </p>
      </div>
    </section>
  );
}

export default RolePlaceholderPage;
