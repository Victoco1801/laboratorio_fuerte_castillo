# Sistema de Gestión de Laboratorio Clínico — Fuerte Castillo

Aplicación web para la administración integral de un laboratorio clínico: pacientes, citas, toma de muestras, carga y validación de resultados, inventario de insumos y reportes. Construida para un laboratorio de análisis clínicos pequeño/mediano con tres perfiles de trabajo (administrador, recepcionista y técnico).

---

## Problema y solución

**El problema.** En un laboratorio clínico pequeño, el flujo paciente → cita → muestra → resultado → entrega suele llevarse en papel, hojas de cálculo y mensajes sueltos. Eso provoca resultados difíciles de rastrear, insumos que se agotan sin aviso, nadie sabe quién validó qué y no hay historial confiable por paciente.

**La solución.** Un sistema web que:

- Registra al paciente una sola vez (incluidos **menores sin cédula**, vinculados a un representante) y conserva su **historial clínico**.
- Agenda **citas** (presenciales o a domicilio) y las convierte en **muestras** con un código único correlativo (`FC<fecha>-0001`).
- Lleva cada resultado por un flujo de estados controlado: `pendiente → procesado → validado → entregado` (o `rechazado`).
- Genera el **resultado en PDF** y el **comprobante de entrega**, y puede enviarlos por correo al paciente.
- Descuenta y vigila el **inventario de insumos** según los exámenes realizados, alertando cuando el stock está bajo el mínimo.
- Deja una **auditoría** de las acciones de cada usuario y una bitácora de sesiones (IP, navegador, inicio y cierre).

---

## Arquitectura y stack tecnológico

Aplicación **PHP nativo** (sin framework) con un único punto de entrada (`index.php` → `dashboard.php`) que carga cada módulo según el parámetro `?section=`. La lógica de cada módulo vive en `php/`, y las funciones comunes (conexión, autenticación, estadísticas) en `includes/`.

| Pieza | Tecnología | Para qué se usa |
|---|---|---|
| Backend | **PHP 7.3+** | Lógica de negocio, sesiones, módulos del sistema |
| Base de datos | **MySQL / MariaDB** (acceso con `mysqli` y consultas preparadas) | Persistencia: 19 tablas (pacientes, citas, muestras, resultados, inventario, auditoría…) |
| Frontend | **HTML + CSS propio + JavaScript** | Interfaz responsive con menú lateral colapsable |
| Alertas | **SweetAlert2** | Confirmaciones y mensajes al usuario |
| Iconos y tipografía | **Font Awesome**, **Poppins** (alojados localmente) | Interfaz sin depender de CDN |
| PDF | **Dompdf 2.x** (vía Composer) | Resultados, comprobantes de entrega y reportes |
| Correo | **PHPMailer** (SMTP, p. ej. Gmail) | Envío de resultados y recuperación de contraseña |
| Servidor local | **XAMPP / Apache + MariaDB** | Entorno de desarrollo y despliegue |

**Seguridad implementada**
- Contraseñas con `password_hash` / `password_verify` y regeneración del ID de sesión al iniciar sesión.
- Bloqueo de cuenta tras **3 intentos fallidos**, con recuperación por **preguntas de seguridad** o por correo con token.
- Historial de contraseñas y sesiones con expiración (8 horas).
- Credenciales de correo fuera del código: se leen de variables de entorno o del archivo local `includes/email_config.local.php` (ignorado por git).

---

## Módulos y funcionalidades principales

**Acceso y roles** (Administrador, Recepcionista, Técnico — el menú se adapta a cada rol)
- Inicio de sesión, cierre de sesión y perfil de usuario.
- Gestión de usuarios y roles (solo administrador).
- Recuperación de contraseña por preguntas de seguridad o por correo.

**Pacientes**
- Registro y edición de pacientes: venezolanos, extranjeros y menores sin cédula (con representante).
- Historial de cada paciente con sus citas, muestras y resultados.

**Citas**
- Agendamiento con modalidad presencial o a domicilio, y varios exámenes por cita.
- Estados: pendiente, asistió, no asistió y reprogramada; vista de cronograma.

**Muestras**
- Registro con código autogenerado, tipo y origen de la muestra, vinculadas a una cita.

**Análisis (catálogo)**
- Categorías, exámenes y estudios con unidades y rangos de referencia.
- Generación automática de códigos de examen.

**Resultados**
- Captura por el técnico, validación, rechazo y entrega.
- PDF del resultado, comprobante de entrega y envío por correo.

**Inventario**
- Insumos con lote, fecha de vencimiento, stock mínimo y máximo.
- Categorías y proveedores.
- Relación examen–insumo: el consumo estimado se descuenta al procesar resultados.

**Reportes y auditoría**
- Reportes de citas, muestras, resultados, inventario, análisis, pacientes, usuarios y sesiones, **exportables a Excel y PDF**.
- Respaldo de la base de datos descargable desde la interfaz.
- Panel de inicio con indicadores: pacientes, citas de hoy y pendientes, muestras pendientes, inventario bajo y usuarios.

**Documentación**
- Manuales de usuario en PDF por rol (administrador, recepcionista y técnico), descargables desde el sistema.

---

## Capturas de pantalla

> Agrega aquí 2 a 4 capturas nítidas en `docs/screenshots/`. Se sugieren estas pantallas. **Usa datos ficticios o difumina los datos de pacientes.**

| Inicio de sesión | Panel principal |
|---|---|
| ![Login](docs/screenshots/login.png) | ![Dashboard](docs/screenshots/dashboard.png) |

| Registro de resultados | Resultado en PDF |
|---|---|
| ![Resultados](docs/screenshots/resultados.png) | ![PDF](docs/screenshots/resultado-pdf.png) |

---

## Instalación y ejecución local

**Requisitos:** XAMPP (o cualquier stack Apache + PHP 7.3+ + MySQL/MariaDB) con las extensiones `mysqli`, `mbstring`, `gd` y `zip` habilitadas, y [Composer](https://getcomposer.org/).

```bash
# 1. Clonar el repositorio dentro de la carpeta pública del servidor
cd C:/xampp/htdocs          # Linux/macOS: /var/www/html
git clone https://github.com/<tu-usuario>/<tu-repositorio>.git Livenza.app
cd Livenza.app

# 2. Instalar dependencias de PHP (Dompdf)
composer install
```

> La carpeta debe llamarse `Livenza.app`, o bien cambia `BASE_URL` en `includes/config.php` para que coincida con el nombre que uses.

**3. Crear la base de datos e importar el esquema**

```bash
mysql -u root -e "CREATE DATABASE laboratorio_fuerte_castillo CHARACTER SET utf8mb4;"
mysql -u root laboratorio_fuerte_castillo < respaldo_db/laboratorio_fuerte_castillo.sql
```

**4. Configurar la conexión** en `includes/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'laboratorio_fuerte_castillo');
define('DB_USER', 'root');
define('DB_PASS', '');
```

**5. Configurar el correo (opcional, para enviar resultados y recuperar contraseñas)**

```bash
cp includes/email_config.local.example.php includes/email_config.local.php
# Edita el archivo con tu cuenta SMTP y tu contraseña de aplicación
```

También puedes usar variables de entorno: `LAB_EMAIL_HOST`, `LAB_EMAIL_PORT`, `LAB_EMAIL_USERNAME`, `LAB_EMAIL_PASSWORD`, `LAB_EMAIL_FROM` y `LAB_EMAIL_FROM_NAME`.

**6. Iniciar y entrar**

Inicia Apache y MySQL desde XAMPP y abre `http://localhost/Livenza.app/`.

Usuarios incluidos en el respaldo: `Admin`, `recepcionista` y `tecnico`. **Cambia todas las contraseñas antes de usar el sistema con datos reales.**

---

## Estructura de carpetas

```
├── index.php / dashboard.php   # Punto de entrada y plantilla principal (menú por rol)
├── login.php, logout.php, loading.php
├── includes/                   # config, conexión (mysqli), autenticación, estadísticas, correo
├── password/                   # Recuperación de contraseña (preguntas, token, reset)
├── php/
│   ├── gestion_pacientes/      # Pacientes e historial
│   ├── gestion_citas/          # Citas y cronograma
│   ├── gestion_analisis/       # Categorías, exámenes y estudios
│   ├── gestion_inventario/     # Insumos, proveedores, categorías, consumo por examen
│   ├── gestion_resultados/     # Captura, validación, PDF y entrega
│   ├── gestion_reportes/       # Reportes Excel/PDF y auditoría
│   ├── muestras.php, usuarios.php, perfil.php …
│   └── vendor/phpmailer/       # PHPMailer
├── manuales/                   # Manuales de usuario por rol (PDF)
├── respaldo_db/                # Esquema SQL de la base de datos
└── assets/                     # CSS, JS, fuentes, iconos y logos
```

---

## Estado actual y mejoras futuras

**Estado:** funcional y en fase de pruebas. Los flujos principales (pacientes, citas, muestras, resultados, inventario, reportes y recuperación de acceso) están implementados.

**Mejoras planeadas**
- [ ] Migrar a una estructura MVC o a un framework (por ejemplo, Laravel) para separar lógica, consultas y vistas.
- [ ] Añadir pruebas automatizadas y validación del lado del servidor unificada.
- [ ] Control de acceso por rol aplicado en el servidor en cada módulo, no solo en el menú.
- [ ] Protección CSRF en formularios y límite de intentos también por IP.
- [ ] Envío de resultados y recordatorios de citas por WhatsApp.
- [ ] Portal para que el paciente consulte sus resultados con un acceso seguro.
- [ ] Gráficas en el panel principal y resultados históricos comparativos.
- [ ] Configuración mediante archivo `.env` y despliegue con Docker.

---

## Licencia

Proyecto privado de uso interno. Todos los derechos reservados.
