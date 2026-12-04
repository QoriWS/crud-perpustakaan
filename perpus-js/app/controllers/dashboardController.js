const dashboardModel = require("../models/dashboardModel");

const index = async (req, res, next) => {
  try {
    const statistik = await dashboardModel.getSummary();
    const transaksiTerbaru = await dashboardModel.getRecentTransactions();

    res.render("dashboard/index", {
      pageTitle: "Dashboard",
      currentPage: "dashboard",
      statistik,
      transaksiTerbaru,
    });
  } catch (error) {
    next(error);
  }
};

module.exports = {
  index,
};
