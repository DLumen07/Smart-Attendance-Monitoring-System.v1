export const ROLE_PRIORITY = ["admin", "instructor", "student"];

export const ROLE_HOME_PATH = {
  admin: "/admin/dashboard",
  instructor: "/instructor/dashboard",
  student: "/student/dashboard",
};

export function resolvePrimaryRole(roles = []) {
  return ROLE_PRIORITY.find((role) => roles.includes(role)) || null;
}

export function resolveHomePath(roles = []) {
  const primaryRole = resolvePrimaryRole(roles);
  return primaryRole ? ROLE_HOME_PATH[primaryRole] : "/login";
}
