const express = require('express');
const cors = require('cors');
const path = require('path');
const jsonServer = require('json-server');

const app = express();
const PORT = process.env.PORT || 3000;

// --- Middlewares globales ---
app.use(cors());
app.use(express.json());

// Registro simple de cada solicitud
app.use((req, res, next) => {
  console.log(`${new Date().toISOString()}  ${req.method} ${req.originalUrl}`);
  next();
});

// --- Ruta propia (va ANTES del router de JSON Server) ---
app.get('/api/health', (req, res) => {
  res.json({
    status: 'ok',
    service: 'API Piñera',
    timestamp: new Date().toISOString(),
  });
});

// --- JSON Server montado como módulo bajo /api ---
const router = jsonServer.router(path.join(__dirname, 'db.json'));
app.use('/api', router);

// --- Ruta no encontrada (fuera de /api) ---
app.use((req, res) => {
  res.status(404).json({ message: `Ruta no encontrada: ${req.method} ${req.originalUrl}` });
});

// --- Manejador global de errores ---
app.use((err, req, res, next) => {
  if (err.type === 'entity.parse.failed') {
    return res.status(400).json({ message: 'El cuerpo de la solicitud no es un JSON válido' });
  }
  console.error(err);
  res.status(err.status || 500).json({ message: err.message || 'Error interno del servidor' });
});

// Solo escucha si se ejecuta directamente (así las pruebas pueden importar la app)
if (require.main === module) {
  app.listen(PORT, () => {
    console.log(`API Piñera escuchando en http://localhost:${PORT}/api`);
  });
}

module.exports = app;
