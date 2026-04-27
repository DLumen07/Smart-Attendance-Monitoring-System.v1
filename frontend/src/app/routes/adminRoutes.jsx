import AdminDashboardPage from "../../features/admin/AdminDashboardPage";
import RolePlaceholderPage from "../pages/RolePlaceholderPage";

export const adminRoutes = [
  {
    path: "/admin/dashboard",
    label: "Dashboard",
    showInNav: true,
    element: <AdminDashboardPage />,
  },
  {
    path: "/admin/users",
    label: "Users",
    showInNav: true,
    element: <RolePlaceholderPage title="Users" subtitle="Manage user accounts and profile status." />,
  },
  {
    path: "/admin/roles",
    label: "Roles",
    showInNav: true,
    element: <RolePlaceholderPage title="Roles" subtitle="Assign and audit role mappings." />,
  },
  {
    path: "/admin/courses",
    label: "Courses",
    showInNav: true,
    element: <RolePlaceholderPage title="Courses" subtitle="Configure departments and course catalog entries." />,
  },
  {
    path: "/admin/classes",
    label: "Classes",
    showInNav: true,
    element: <RolePlaceholderPage title="Classes" subtitle="Manage class offerings, schedules, and instructors." />,
  },
  {
    path: "/admin/enrollments",
    label: "Enrollments",
    showInNav: true,
    element: <RolePlaceholderPage title="Enrollments" subtitle="Map students to classes with term context." />,
  },
  {
    path: "/admin/reports",
    label: "Reports",
    showInNav: true,
    element: <RolePlaceholderPage title="Reports" subtitle="Generate class and student attendance summaries." />,
  },
  {
    path: "/admin/audit-log",
    label: "Audit Log",
    showInNav: true,
    element: <RolePlaceholderPage title="Audit Log" subtitle="Review append-only sensitive action history." />,
  },
  {
    path: "/admin/settings",
    label: "Settings",
    showInNav: true,
    element: <RolePlaceholderPage title="Settings" subtitle="Configure policy defaults and feature flags." />,
  },
];
