const crypto = require("crypto");

const setCsrfToken = (req, res, next) => {
  if (!req.session.csrfToken) {
    req.session.csrfToken = crypto.randomBytes(32).toString("hex");
  }

  res.locals.csrfToken = req.session.csrfToken;
  next();
};

const verifyCsrf = (req, res, next) => {
  const sessionToken = req.session.csrfToken;
  const submittedToken = req.body.csrf_token;

  if (typeof sessionToken !== "string" || typeof submittedToken !== "string") {
    return res.status(403).send("Permintaan tidak valid.");
  }

  const sessionBuffer = Buffer.from(sessionToken);
  const submittedBuffer = Buffer.from(submittedToken);

  if (
    sessionBuffer.length !== submittedBuffer.length ||
    !crypto.timingSafeEqual(sessionBuffer, submittedBuffer)
  ) {
    return res.status(403).send("CSRF token tidak valid.");
  }

  next();
};

module.exports = {
  setCsrfToken,
  verifyCsrf,
};
