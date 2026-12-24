# Attendio · Control de asistencia en la nube

SaaS multi-empresa para controlar la asistencia con relojes **ZKTeco por ADMS** (protocolo PUSH `/iclock/`).
PHP 8.1+ puro (MVC propio), MySQL/MariaDB y Tabler 1.4 servido localmente.

## Instalación local (XAMPP)

```bash
php database/install.php            # base attendio + tablas + admin / admin123
php database/install.php --demo     # + empresa demo (espiga / espiga123) con 3 semanas de checadas
php database/install.php --fresh    # BORRA attendio y empieza de cero (solo desarrollo)
```

Entra a `http://localhost/attendio/`.

| Usuario | Contraseña | Rol |
|---|---|---|
| admin | admin123 | Administrador de la plataforma (alta de empresas, relojes, planes, cobranza) |
| espiga | espiga123 | Propietario de «Panadería La Espiga» (demo) |
| tallerruiz | ruiz1234 | Propietario de una empresa en prueba (demo) |

Cambia la contraseña de `admin` antes de cualquier uso real.

## Flujo del negocio

1. **Alta de empresa** (Plataforma › Empresas › Nueva): datos fiscales, plan, zona horaria y usuario propietario.
   Se crean solos una sucursal, un departamento y un horario 8:00–17:00.
2. **Instalación**: el técnico configura el reloj en *Comunicación › Servidor en la nube/ADMS* con la dirección
   y el puerto del servidor (vienen en la ficha de instalación de la empresa).
3. **Asociación**: si el SN ya estaba registrado, el reloj entra directo a la empresa. Si no, aparece en
   *Relojes › Sin asignar* y se asocia con un clic. Mientras no esté asociado, o si la empresa está suspendida, sus checadas
   se rechazan y **el reloj las guarda** y las reenvía cuando se le acepten.
4. **Empleados**: al dar de alta, cambiar o dar de baja a un empleado, Attendio pone la orden en cola y el reloj la recibe
   en su siguiente conexión. Los números que ya existían en el reloj se importan desde *Empleados › En el reloj sin alta*.
5. **Asistencia**: tablero en vivo, asistencia del día, checadas, incidencias y reportes (CSV, JSON, PDF).

## Producción

- El reloj siempre llama a `http://SERVIDOR:PUERTO/iclock/...`, en la **raíz** del dominio. Publica Attendio como
  DocumentRoot de su propio dominio o subdominio (p. ej. `adms.attendio.mx`), no en una subcarpeta.
  Para probar con un reloj real en XAMPP, crea un VirtualHost en otro puerto con `DocumentRoot "C:/xampp/htdocs/attendio"`.
- Pon `config/config.local.php` con `debug => false`, credenciales de BD y `adms_host`.
- Muchos relojes no hablan HTTPS: deja el endpoint `/iclock/` disponible por HTTP (el panel sí con HTTPS).

## Cumplimiento (registro electrónico de la jornada, LFT art. 132 fr. XXXIV y disposiciones STPS)

- Datos del patrón (razón social, RFC, registro patronal) y del trabajador (nombre, CURP, puesto, modalidad).
- Registro original inalterable: las checadas nunca se borran; se agregan manuales o se descartan **con motivo**
  y queda historial en `punch_audit`.
- Registro alternativo ante fallas: checada manual + el propio reloj guarda y reenvía lo que no pudo enviar.
- Horas ordinarias y extra, incidencias y descansos por día; alerta de semanas por encima de 46 h (vigente 2027).
- Exportación del registro de jornada en CSV, JSON y PDF (impresión).
- Biométricos opcionales: aviso de privacidad por empresa y consentimiento por empleado.
- Pendiente: portal del trabajador para consultar sus registros y pedir aclaraciones (15 días).
