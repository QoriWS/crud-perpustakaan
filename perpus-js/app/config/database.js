const mysql = require("mysql2/promise");
require("dotenv").config();

const pool = mysql.createPool({
  host: process.env.DB_HOST || "localhost",
  port: Number(process.env.DB_PORT) || 3306,
  user: process.env.DB_USER || "root",
  password: process.env.DB_PASSWORD || "",
  database: process.env.DB_NAME || "db_perpustakaan_crud",

  waitForConnections: true,
  connectionLimit: 10,
  queueLimit: 0,

  // Izinkan pengambilan RSA public key dari server
  // Cocok untuk lingkungan development lokal
  ssl: undefined,
  authPlugins: {
    mysql_clear_password: undefined,
  },
  enableKeepAlive: true,
  allowPublicKeyRetrieval: true,
});

module.exports = pool;
