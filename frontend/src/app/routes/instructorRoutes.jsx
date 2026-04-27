import InstructorDashboardPage from "../../features/instructor/InstructorDashboardPage";
import InstructorSessionsPage from "../../features/instructor/InstructorSessionsPage";
import RolePlaceholderPage from "../pages/RolePlaceholderPage";

export const instructorRoutes = [
  {
    path: "/instructor/dashboard",
    label: "Dashboard",
    showInNav: true,
    element: <InstructorDashboardPage />,
  },
  {
    path: "/instructor/classes",
    label: "Classes",
    showInNav: true,
    element: <RolePlaceholderPage title="My Classes" subtitle="View assigned classes and schedules." />,
  },
  {
    path: "/instructor/sessions",
    label: "Sessions",
    showInNav: true,
    element: <InstructorSessionsPage />,
  },
  {
    path: "/instructor/attendance",
    label: "Attendance",
    showInNav: true,
    element: <RolePlaceholderPage title="Attendance" subtitle="Review student check-ins and status summaries." />,
  },
  {
    path: "/instructor/history",
    label: "History",
    showInNav: true,
    element: <RolePlaceholderPage title="History" subtitle="Inspect past class attendance records." />,
  },
  {
    path: "/instructor/corrections",
    label: "Corrections",
    showInNav: true,
    element: <RolePlaceholderPage title="Corrections" subtitle="Submit and track attendance correction requests." />,
  },
];
