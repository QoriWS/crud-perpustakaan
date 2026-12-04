const express = require("express");
const router = express.Router();

const bukuController = require("../controllers/bukuController");
const { verifyCsrf } = require("../middlewares/csrf");

router.get("/", bukuController.index);

router.get("/tambah", bukuController.createForm);
router.post("/tambah", verifyCsrf, bukuController.store);

router.get("/edit/:id", bukuController.editForm);
router.post("/edit/:id", verifyCsrf, bukuController.update);

router.post("/hapus", verifyCsrf, bukuController.destroy);

module.exports = router;
