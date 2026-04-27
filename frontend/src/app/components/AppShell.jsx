import { NavLink, Outlet } from "react-router-dom";
import { useAuth } from "../context/AuthContext";
import { adminRoutes } from "../routes/adminRoutes";
import { instructorRoutes } from "../routes/instructorRoutes";
import { studentRoutes } from "../routes/studentRoutes";
import { resolvePrimaryRole } from "../../features/shared/utils/roleUtils";

const navByRole = {
  admin: adminRoutes,
  instructor: instructorRoutes,
  student: studentRoutes,
};

function AppShell() {
  const { user, logout } = useAuth();
  const primaryRole = resolvePrimaryRole(user?.roles ?? []) || "student";
  const navItems = (navByRole[primaryRole] || []).filter((item) => item.showInNav);

  return (
    <main className="flex h-screen w-full bg-[#f4f7f9] overflow-hidden">
      {/* Sidebar */}
      <aside className="flex flex-col w-64 border-r border-gray-200 bg-white">
        <div className="flex h-16 items-center px-6 border-b border-gray-100">
          <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-lumina-deep text-white shadow-sm mr-3">
            <svg className="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
            </svg>
          </div>
          <span className="font-heading font-bold tracking-widest text-[#0d1b2a]">SAMS</span>
        </div>

        <div className="flex flex-col px-4 py-5 gap-0.5 mt-2 flex-grow overflow-y-auto">
          <p className="px-2 mb-2 text-[11px] font-semibold uppercase tracking-wider text-gray-400">
            {primaryRole} Menu
          </p>
          {navItems.map((item) => (
            <NavLink
              key={item.path}
              to={item.path}
              className={({ isActive }) =>
                `flex items-center rounded-md px-3 py-2 text-[13px] font-medium transition-all ${
                  isActive
                    ? "bg-[#1b263b]/5 text-[#1b263b]"
                    : "text-gray-500 hover:bg-gray-50 hover:text-gray-900"
                }`
              }
            >
              {item.label}
            </NavLink>
          ))}
        </div>

        <div className="p-4 border-t border-gray-100">
          <div className="flex items-center gap-3 px-2 py-3 mb-2 rounded-md bg-gray-50/50">
            <div className="h-8 w-8 rounded-full bg-gradient-to-tr from-lumina-deep to-lumina-glow text-white flex items-center justify-center font-bold text-xs uppercase shadow-inner">
              {user?.email?.[0] || primaryRole[0]}
            </div>
            <div className="flex flex-col overflow-hidden">
              <span className="text-[13px] font-semibold text-gray-900 truncate">{user?.email || "User"}</span>
              <span className="text-[11px] text-gray-500 capitalize">{primaryRole}</span>
            </div>
          </div>
          <button type="button" className="btn-secondary w-full" onClick={logout}>
            Sign out
          </button>
        </div>
      </aside>

      {/* Main Content Area */}
      <section className="flex flex-col flex-1 min-w-0 h-full">
        {/* Top bar */}
        <header className="flex h-16 items-center justify-between border-b border-gray-200 bg-white px-8">
          <h2 className="font-heading text-[15px] font-semibold text-gray-800">
            {primaryRole.charAt(0).toUpperCase() + primaryRole.slice(1)} Dashboard
          </h2>
          <div className="flex items-center gap-4">
            <span className="inline-flex items-center rounded-full bg-green-50 px-2 py-1 text-xs font-medium text-green-700 ring-1 ring-inset ring-green-600/20">
              System Online
            </span>
          </div>
        </header>

        {/* Page Content */}
        <div className="flex-1 overflow-y-auto p-8">
          <div className="mx-auto max-w-[1100px] space-y-6">
            <Outlet />
          </div>
        </div>
      </section>
    </main>
  );
}

export default AppShell;
