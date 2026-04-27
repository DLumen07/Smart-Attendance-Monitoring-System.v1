import { apiClient } from "./apiClient";

const demoUsers = {
  admin: {
    userId: 1,
    email: "admin@sams.local",
    firstName: "System",
    lastName: "Admin",
    roles: ["admin"],
  },
  instructor: {
    userId: 2,
    email: "instructor@sams.local",
    firstName: "Iris",
    lastName: "Instructor",
    roles: ["instructor"],
  },
  student: {
    userId: 3,
    email: "student@sams.local",
    firstName: "Sam",
    lastName: "Student",
    roles: ["student"],
  },
};

export async function login(email, password) {
  const payload = await apiClient.post("/auth/login", { email, password });
  return payload.data;
}

export function getDemoAuth(role) {
  const user = demoUsers[role];
  if (!user) {
    throw new Error("Unknown role selected");
  }

  return {
    user,
    tokens: {
      accessToken: `demo-access-${role}`,
      refreshToken: `demo-refresh-${role}`,
      expiresIn: 900,
    },
  };
}
