# ✈ Aerolíneas Cuatro Vientos — Sistema de Vuelos Nacionales

Portal web para la búsqueda, reservación múltiple, pago simulado y Check-in digital de vuelos exclusivamente dentro de la República Mexicana (sin requerimiento de pasaporte ni identificación oficial, operando mediante correo electrónico).

## 🛠 Stack Tecnológico
* **Frontend:** HTML5, CSS3 (`estilo.css`), JavaScript Vanilla.
* **Backend / API REST:** PHP 8 (`api.php`).
* **Base de Datos:** MySQL / MariaDB (`cuatro_vientos_db`) administrado con HeidiSQL.

## 🚀 Instalación y Ejecución
1. Clonar o descargar este repositorio dentro de `C:\xampp\htdocs\cuatro_vientos`.
2. Iniciar los servicios **Apache** y **MySQL** en XAMPP.
3. Crear la base de datos `cuatro_vientos_db` en HeidiSQL con las tablas `vuelos` y `reservaciones`.
4. Abrir en el navegador: `http://localhost/cuatro_vientos/index.html`.
5. **Acceso Operativo:** Contraseña `admin123`.

## 📡 Endpoints de la API (`api.php`)
* `GET ?accion=vuelos`: Obtiene vuelos ordenados cronológicamente y asientos ocupados.
* `POST ?accion=comprar_multiple`: Registra pasajeros múltiples y genera claves PNR.
* `POST ?accion=buscar_correo`: Consulta reservaciones activas por correo electrónico.
* `POST ?accion=checkin`: Emite el pase de abordar digital.
* `POST ?accion=cancelar_reserva`: Elimina la reservación y libera el asiento.
