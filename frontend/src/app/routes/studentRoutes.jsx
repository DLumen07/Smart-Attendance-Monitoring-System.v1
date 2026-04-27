import StudentDashboardPage from "../../features/student/StudentDashboardPage";
import RolePlaceholderPage from "../pages/RolePlaceholderPage";

export const studentRoutes = [
  {
    path: "/student/dashboard",
    label: "Dashboard",
    showInNav: true,
    element: <StudentDashboardPage />,
  },
  {
    path: "/student/check-in",
    label: "Check-In",
    showInNav: true,
    element: <RolePlaceholderPage title="Check-In" subtitle="Submit QR-based attendance in active windows." />,
  },
  {
    path: "/student/history",
    label: "History",
    showInNav: true,
    element: <RolePlaceholderPage title="History" subtitle="View personal attendance records and trends." />,
  },
  {
    path: "/student/classes",
    label: "Classes",
    showInNav: true,
    element: <RolePlaceholderPage title="Enrolled Classes" subtitle="Inspect class membership and schedules." />,
  },
  {
    path: "/student/profile",
    label: "Profile",
    showInNav: true,
    element: <RolePlaceholderPage title="Profile" subtitle="Review and update personal profile details." />,
  },
];
