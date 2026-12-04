require("dotenv").config();

const express = require("express");
const session = require("express-session");
const flash = require("connect-flash");
const path = require("path");

const { setCsrfToken } = require("./app/middlewares/csrf");

const dashboardRoutes = require("./app/routes/dashboardRoutes");
const bukuRoutes = require("./app/routes/bukuRoutes");
const peminjamanRoutes = require("./app/routes/peminjamanRoutes");

const app = express();

// View engine
app.set("view engine", "ejs");
app.set("views", path.join(__dirname, "app", "views"));

// Middleware untuk membaca request
app.use(express.urlencoded({ extended: false }));
app.use(express.json());

// Static files
app.use(express.static(path.join(__dirname, "app", "public")));

// Session
app.use(
  session({
    secret: process.env.SESSION_SECRET,
    resave: false,
    saveUninitialized: false,
    cookie: {
      httpOnly: true,
      sameSite: "lax",
      secure: false,
      maxAge: 1000 * 60 * 60,
    },
  }),
);

// Flash messages
app.use(flash());

// CSRF
app.use(setCsrfToken);

// Global flash messages
app.use((req, res, next) => {
  res.locals.success = req.flash("success");
  res.locals.error = req.flash("error");
  res.locals.warning = req.flash("warning");

  next();
});

// Routes
app.use("/", dashboardRoutes);
app.use("/buku", bukuRoutes);
app.use("/peminjaman", peminjamanRoutes);

// Error handler
app.use((err, req, res, next) => {
  console.error(err);
  res.status(500).send("Terjadi kesalahan pada server.");
});

// Menjalankan server
const PORT = process.env.PORT || 3000;

app.listen(PORT, () => {
  console.log(`Server berjalan di http://localhost:${PORT}`);
});
