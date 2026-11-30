# SUPUESTOS.md

Supuestos, decisiones y ajustes hechos sobre la aplicación CitasMedicas durante el examen.

## 1. Usuarios de prueba

La contraseña de **todos** es `Prueba2026!`. Se cargan con `db_dump/scripts.sql`.

| Usuario | Rol | `rol_id` |
|---|---|---|
| `admin1` | Administrador | 1 |
| `medico1`, `medico2` | Médico | 2 |
| `paciente1`, `paciente2` | Paciente | 3 |

- El script incluye el hash bcrypt de esa contraseña. No son credenciales reales, solo datos de prueba.
- Las citas de ejemplo usan fechas relativas a `NOW()` para que las citas futuras sigan siendo futuras (RN-01). Incluyen una cita Programada ya pasada, para poder probar que el médico la marque como atendida.

## 2. Puesta en marcha

- Los archivos `Business/.env`, `Data/.env` y `db_password.txt` no se versionan. Se crean a partir de los `.example` (ver `README.md`), porque los Dockerfile de Business y Data copian su `.env` y MySQL lee `db_password.txt` como secreto.
- El front no está en `docker-compose.yml`; se levanta con `pnpm install` y `pnpm start` (puerto 4200).
- `db_dump/scripts.sql` es el script completo y se ejecuta sobre una base vacía. Los archivos de `db_dump/migraciones/` son incrementales para bases ya creadas; Docker no los ejecuta porque están en una subcarpeta.

## 3. Citas (RF-01 y RF-02)

**Códigos HTTP**

| Código | Cuándo |
|---|---|
| `422` | Datos inválidos (formato de fecha, fecha en el pasado, motivo demasiado largo, estado inválido) |
| `409` | Conflictos de agenda o de estado (RN-02, RN-03, RN-04, RN-05, RN-07) |
| `403` | Operación no permitida para el rol, cita ajena, o cancelación con menos horas de anticipación que las exigidas |
| `404` | La cita no existe |

**Decisiones**

- **Zona horaria:** las validaciones de fecha usan `APP_TIMEZONE` (`America/Costa_Rica`).
- **Anticipación para cancelar:** se lee de `CITAS_HORAS_MIN_CANCELACION` (por defecto 24; si está vacía o no existe, usa 24). Una cita a exactamente 24 horas todavía se puede cancelar. Si no se cumple, se responde `403`.
- **RN-05** se valida en Business. En el front el botón de atender aparece deshabilitado para citas futuras.
- **RN-02 y RN-03:** al crear, el conflicto del médico lo detecta el procedimiento almacenado `sp_crear_cita` y el del paciente el controlador de Data; al modificar, ambos los revisa el controlador de Data. Además los garantizan en la base de datos dos índices únicos (`uq_cita_medico_horario` y `uq_cita_paciente_horario`) con una columna generada `slot_activo`. Esa columna vale 1 solo cuando la cita está Programada, así que una cita Cancelada o Completada no bloquea el horario.
- **Estado "Atendido":** en la base de datos y en la API el estado es `Completada`. El front lo muestra como "Atendido".
- **Médico y paciente** no pueden consultar `/api/medicos` ni `/api/pacientes` (son solo Admin). Su perfil se obtiene en Business con `usuario_id` (`sub` del token) mediante un endpoint interno de Data, `usuarios/{id}/perfil`.
- **`GET /api/citas/mis-citas`** acepta los parámetros opcionales `offset` (0 por defecto), `limit` (20 por defecto), `estado`, `desde` y `hasta`. El `medico_id` o `paciente_id` siempre se toma del token.
- **`GET /api/citas/paciente/{id}` y `/medico/{id}`**: el Admin consulta cualquiera; el dueño solo la suya (`403` si cambia el id en la URL). Si el resultado está vacío, Data responde `404`, como ya hacía el código base.
- **`POST /api/citas`** responde `201` con `{ "message": ... }` y no devuelve el id de la cita nueva. Es el comportamiento del código base.
- **Eliminar:** solo citas Canceladas (RN-07). Una cita Completada forma parte del historial y no se elimina.
- **Filtros de listado:** `desde` y `hasta` incluyen el día completo.

## 4. Administrativos (RF-03)

- Crear un administrativo y su usuario (`rol_id = 1`) ocurre en una transacción, con la contraseña guardada con `password_hash`. Eliminar también borra su usuario dentro de una transacción.
- Un administrativo no puede eliminarse a sí mismo: Business compara el usuario del administrativo con el `sub` del token y rechaza la operación.
- Consultar un administrativo inexistente responde `404`.
- Al modificar un administrativo solo se puede cambiar el nombre completo. El usuario y la contraseña no se editan por ese endpoint (la contraseña se resetea con RF-05).
- La contraseña mínima al crear es de 8 caracteres.

## 5. Pacientes (RF-04): errores corregidos en los endpoints existentes

En Business y Data se corrigieron estas omisiones:

1. **Modificar no se validaba.** Se agregó `PacienteValidator::validateUpdate` (nombre completo, fecha de nacimiento y teléfono). El controlador de Business reenvía a Data solo esos tres campos.
2. **La cédula y las credenciales no se modifican** al editar un paciente.
3. **Fecha de nacimiento futura:** se rechaza con `422`.
4. **Teléfono opcional:** se puede dejar vacío o borrarlo al editar (en Data se usa `array_key_exists`).
5. **Eliminar con citas:** se responde `409` en dos casos, con mensajes distintos: si tiene citas **Programadas**, y si tiene **historial** de citas (Completadas o Canceladas). El segundo caso existe porque la llave foránea `citas.paciente_id` no tiene eliminación en cascada y la base de datos rechazaría el borrado.
6. Se eliminó código de depuración (`var_dump` y `die`, comentados) que había en el controlador de Data.
Se agregaron pruebas para estos casos en `PacienteValidatorTest`.

## 6. Contraseñas (RF-05)

- **Rutas:** `PATCH /api/usuarios/password` y `PATCH /api/usuarios/reset-password/{id}`, fuera de `/api/auth` para que pasen por la validación JWT.
- **Cambio propio:** el usuario sale del token (`sub`), nunca del cuerpo. Data verifica la actual con `password_verify` y guarda la nueva con `password_hash`.
- **Contraseña actual incorrecta:** responde `422`, no `401`. El interceptor de refresco del front cierra la sesión ante un `401`, y una contraseña mal escrita no debe sacar al usuario de la aplicación.
- **Reseteo:** solo Admin. Si el Admin intenta resetear su propio usuario recibe `403` y se le indica usar "Cambiar contraseña". Al resetear se vacía el token de refresco del usuario, de modo que debe iniciar sesión de nuevo.
- **Reglas de la nueva contraseña:** entre 8 y 64 caracteres, distinta de la actual. La confirmación se valida en Business y en el front, y no se reenvía a Data.
- La contraseña y su hash nunca se devuelven en las respuestas (el modelo de usuario los oculta).
- Se agregó `usuario_id` a los listados de médicos y pacientes para poder resetear su contraseña desde sus catálogos.
- Las contraseñas al crear médicos y pacientes siguen las reglas de sus propios validadores.

## 7. Seguridad por rol

- **Business:** `RoleMiddleware` reutilizable que lee `rol_id` del token y responde `403`. Se aplica por ruta.
- **Front:** `authGuard` valida `data.roles` de cada ruta (redirige a `/403`), y el menú y los botones se muestran según el rol.
- **Rutas solo Admin:** `/api/medicos`, `/api/pacientes`, `/api/administradores`, y en citas el listado completo, crear, modificar y eliminar.

## 8. Limitaciones conocidas

- Data no tiene autenticación propia; la seguridad se aplica en Business (arquitectura del proyecto base). Su puerto 8080 queda expuesto en el entorno de desarrollo.
- Business tiene `displayErrorDetails` activado (del proyecto base), que puede mostrar detalles de errores internos.
- Los archivos `.spec.ts` existentes de Angular no se actualizaron, y los dos que se generaron para Administrativos son el esqueleto de Angular, sin casos de prueba. Las pruebas pedidas son las de PHPUnit.
- En el módulo de Médicos solo se hicieron dos cambios: el listado de Data devuelve `usuario_id`, y `medico-component` agrega la acción de resetear la contraseña. La lógica de Business de Médicos no se modificó.