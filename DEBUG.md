# Guía de Debugging Local

Para asegurar que todo funcione de manera óptima antes de subir a AWS, sigue estos pasos:

## 1. Preparar Datos de Prueba
Para ver si el sistema dispara los correos correctamente, necesitamos usuarios que hayan "nacido" hace más de 9 días (o según tus reglas).

**Opción A: Vía SQL directo** (Pestaña Terminal):
```bash
# Insertar un usuario de prueba que entró hace 10 días
sqlite3 api/data/database.sqlite "INSERT INTO users (email, nombre, segmento, fecha_alta) VALUES ('test@example.com', 'Usuario Prueba', 'RES', date('now', '-10 days'));"
```

**Opción B: Vía CSV**:
1. Crea un CSV con una fecha de alta vieja (ej: 2026-01-01).
2. Súbelo desde `upload.html`.

## 2. Verificar Reglas
1. Entra a `admin.html`.
2. Verifica que exista la regla "Bienvenida Día 9" (creada automáticamente al inicio).
3. (Opcional) Crea una regla para el "Día 0" si quieres ver el efecto inmediato.

## 3. Ejecutar Proceso
1. Ve al Dashboard principal (`index.html`).
2. Pulsa el botón principal de envío (esto dispara `api/endpoints/run_process.php`).
3. El botón mostrará cuántos correos se enviaron.

## 4. Validar Resultados
1. Ve a la pestaña **Base de Datos** (`records.html`).
2. Ahora verás una columna llamada **"Impactos Realizados"**.
3. El usuario de prueba debería mostrar la etiqueta `Bienvenida Día 9`.

## 5. Probar Multimpacto
1. Crea una regla en `admin.html` para el **Día 0**.
2. Pulsa el botón de envío.
3. El usuario debería recibir AMBOS impactos (`Día 9` y `Día 0`) si cumple las condiciones.
