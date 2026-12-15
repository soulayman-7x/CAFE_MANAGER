/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./app/Views/**/*.php",
    "./public/assets/js/**/*.js"
  ],
  theme: {
    extend: {
      colors: {
        surface: {
          bg: "#F7F8FA",
          card: "#FFFFFF"
        },
        brand: {
          primary: "#2563EB",
          hover: "#1D4ED8"
        },
        ink: {
          primary: "#172033",
          muted: "#64748B"
        },
        line: {
          border: "#E5E7EB"
        },
        status: {
          success: "#16A34A",
          warning: "#D97706",
          danger: "#DC2626"
        }
      },
      fontFamily: {
        sans: ["Cairo", "Tajawal", "Segoe UI", "Tahoma", "sans-serif"]
      }
    }
  },
  plugins: []
};
