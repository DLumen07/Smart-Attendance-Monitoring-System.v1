/** @type {import('tailwindcss').Config} */
export default {
  content: ["./index.html", "./src/**/*.{js,jsx,ts,tsx}"],
  theme: {
    extend: {
      colors: {
        lumina: {
          ink: "#0d1b2a",
          deep: "#1b263b",
          glow: "#2b9eb3",
          mist: "#edf6f9",
          line: "#bcccdc",
          warn: "#ffb703",
          ok: "#2a9d8f",
          bad: "#e63946",
        },
      },
      boxShadow: {
        panel: "0 20px 50px -30px rgba(13, 27, 42, 0.35)",
      },
      fontFamily: {
        heading: ["Manrope", "Segoe UI", "Tahoma", "sans-serif"],
        body: ["Manrope", "Segoe UI", "Tahoma", "sans-serif"],
        mono: ["IBM Plex Mono", "Consolas", "monospace"],
      },
    },
  },
  plugins: [],
};
