<div align="center">

# 🏥 Citas Médicas

**Sistema web para administrar las citas de un centro médico**

![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Slim](https://img.shields.io/badge/Slim-4-719E40)
![Angular](https://img.shields.io/badge/Angular-Material-DD0031?logo=angular&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-9.7-4479A1?logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)

Examen práctico · Desarrollo de Aplicaciones IV · Universidad de Costa Rica · II ciclo 2026

</div>

---

##  Contenido

- [Arquitectura](#arquitectura)
- [Funcionalidades](#funcionalidades)
- [Puesta en marcha](#puesta-en-marcha)
- [Usuarios de prueba](#usuarios-de-prueba)
- [Reglas de negocio de las citas](#reglas-de-negocio-de-las-citas)
- [Pruebas unitarias](#pruebas-unitarias)
- [Estructura del repositorio](#estructura-del-repositorio)
- [Problemas frecuentes](#problemas-frecuentes)
- [Documentación adicional](#documentación-adicional)

##  Arquitectura

La aplicación tiene tres capas independientes. El front solo habla con **Business**, y Business es quien se comunica con **Data**.

```mermaid
flowchart LR
    U([Navegador]) --> P["Presentation<br/>Angular + Material"]
    P -->|"HTTP + JWT"| B["Business<br/>Slim 4 · validaciones · roles"]
    B -->|"DataService (Guzzle)"| D["Data<br/>Slim 4 · Eloquent"]
    D --> M[("MySQL")]
```

| Capa | Tecnología | Responsabilidad |
|---|---|---|
| **Presentation** | Angular (standalone), Angular Material, signals | Interfaz, `authGuard` por rol e interceptores JWT |
| **Business** | PHP, Slim 4, Respect\Validation, Guzzle, JWT | Reglas de negocio, validaciones, autenticación y control de roles |
| **Data** | PHP, Slim 4, Eloquent | Acceso a la base de datos |
| **Base de datos** | MySQL | Tablas, índices y procedimientos almacenados (`db_dump/scripts.sql`) |

##  Funcionalidades

| Módulo | Qué permite | Quién |
|---|---|---|
| **Citas** | Crear, modificar, listar con filtros y paginación, cambiar estado, cancelar y eliminar | Admin |
| **Mis citas** | Ver las citas propias, y marcar como atendida (médico) o cancelar (paciente) | Médico, Paciente |
| **Médicos** | Catálogo con CRUD, filtros y paginación | Admin |
| **Pacientes** | Catálogo con CRUD, filtros, detalle y paginación | Admin |
| **Administrativos** | Catálogo con CRUD, filtro y paginación | Admin |
| **Contraseñas** | Cambiar la contraseña propia (`/changePassw`) y resetear la de otro usuario | Todos / Admin |

La seguridad por rol se aplica en el front (`authGuard`, menú y botones) y en Business (`RoleMiddleware`, que responde `403` y verifica que cada usuario solo acceda a sus propias citas).

##  Puesta en marcha

### Requisitos

- [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- [Node.js](https://nodejs.org/) (versión LTS reciente) y [pnpm](https://pnpm.io/)
- Git

### 1. Clonar el repositorio

```bash
git clone https://github.com/Angely-Guido/CitasMedicasAYPG.git
cd CitasMedicasAYPG
```

### 2. Crear los archivos de configuración

Estos tres archivos no se suben al repositorio. Se crean a partir de los ejemplos.

**PowerShell**
```powershell
Copy-Item Business/.env.example Business/.env
Copy-Item Data/.env.example Data/.env
Copy-Item db_password.example.txt db_password.txt
```

**Linux o macOS**
```bash
cp Business/.env.example Business/.env
cp Data/.env.example Data/.env
cp db_password.example.txt db_password.txt
```

>  El valor de `DB_PASSW` en `Data/.env` debe ser igual al contenido de `db_password.txt`. En los archivos de ejemplo ya coinciden.

Variables de `Business/.env`:

| Variable | Para qué sirve |
|---|---|
| `KEY` / `KEY_REF` | Llaves para firmar el token de acceso y el de refresco |
| `JWT_TTL` / `JWT_REF_TTL` | Duración de ambos tokens en segundos |
| `CITAS_HORAS_MIN_CANCELACION` | Horas de anticipación para que un paciente cancele (por defecto `24`) |
| `APP_TIMEZONE` | Zona horaria para validar fechas (`America/Costa_Rica`) |
| `API_DATA` / `API_TIMEOUT` | Dirección y tiempo máximo de espera del servicio Data |

### 3. Levantar Business, Data y MySQL

```bash
docker compose up -d --build
```

La primera vez, MySQL ejecuta `db_dump/scripts.sql`, que crea las tablas y los datos de prueba. Espera un momento a que termine antes de entrar a la aplicación.

| Servicio | Contenedor | Puerto |
|---|---|---|
| Business (API que consume el front) | `web_negocio` | `9090` |
| Data | `web_datos` | `8080` |
| MySQL | `base_datos` | `3307` |

### 4. Levantar el front

```bash
cd Presentation
pnpm install
pnpm start
```

Abre **http://localhost:4200** e inicia sesión con alguno de los usuarios de prueba.

##  Usuarios de prueba

La contraseña de todos es **`Prueba2026!`**

| Usuario | Rol |
|---|---|
| `admin1` | Administrador |
| `medico1`, `medico2` | Médico |
| `paciente1`, `paciente2` | Paciente |

La base de datos incluye citas de ejemplo en los tres estados: Programada, Completada y Cancelada.

##  Reglas de negocio de las citas

| Regla | Descripción | Respuesta |
|---|---|---|
| RN-01 | No se crea ni reprograma una cita en el pasado | `422` |
| RN-02 | Un médico no tiene dos citas programadas a la misma hora | `409` |
| RN-03 | Un paciente no tiene dos citas programadas a la misma hora | `409` |
| RN-04 | Solo las citas Programadas se modifican, cancelan o atienden | `409` |
| RN-05 | No se marca como atendida una cita antes de su fecha y hora | `409` |
| RN-06 | El motivo es opcional y de máximo 500 caracteres | `422` |
| RN-07 | Solo se eliminan citas Canceladas | `409` |
| RN-08 | La fecha y hora usan el formato `Y-m-d H:i:s` | `422` |

Además, un paciente solo cancela con al menos 24 horas de anticipación (configurable), y recibe `403` si intenta cancelar la cita de otro paciente.

##  Pruebas unitarias

Las pruebas de los validadores de Business se ejecutan con PHPUnit:

```bash
docker exec -w /var/www/html web_negocio vendor/bin/phpunit
```

##  Estructura del repositorio

```text
CitasMedicasAYPG/
├── Business/        # Reglas de negocio, validadores, JWT y pruebas PHPUnit
├── Data/            # Acceso a datos con Eloquent
├── Presentation/    # Aplicación Angular
├── db_dump/         # Script SQL (scripts.sql) y migraciones
├── docker-compose.yml
├── SUPUESTOS.md     # Supuestos, ajustes y usuarios de prueba
└── README.md
```

##  Problemas frecuentes

<details>
<summary><b>El comando <code>docker compose up</code> falla por un archivo que no existe</b></summary>

Falta alguno de los tres archivos de configuración del paso 2 (`Business/.env`, `Data/.env` o `db_password.txt`). Créalos a partir de los ejemplos y vuelve a ejecutar el comando.
</details>

<details>
<summary><b>El inicio de sesión no responde o da error de conexión</b></summary>

MySQL tarda un poco en inicializarse la primera vez. Espera uno o dos minutos y revisa los registros con `docker compose logs db`.
</details>

<details>
<summary><b>Quiero volver a cargar los datos de prueba desde cero</b></summary>

El script solo se ejecuta cuando la carpeta `mysql/` está vacía:

```bash
docker compose down
```

Elimina la carpeta `mysql/` y vuelve a ejecutar `docker compose up -d --build`.
</details>

##  Documentación adicional

Las decisiones, supuestos y ajustes de la implementación están en [`SUPUESTOS.md`](SUPUESTOS.md).