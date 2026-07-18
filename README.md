# Sistema de Gestión de Marcas

Aplicación web para registrar, controlar y supervisar las marcas horarias del personal. El sistema administra entradas, salidas y descansos, ofrece validación por supervisores y mantiene un registro de auditoría de las operaciones realizadas.

El proyecto fue desarrollado con PHP y MySQL siguiendo una organización basada en controladores, modelos y vistas.

## Funcionalidades

- Inicio de sesión y acceso según el rol del usuario.
- Registro automático de entrada al iniciar la jornada.
- Registro de inicio y finalización de descansos.
- Registro de salida al cerrar la sesión del funcionario.
- Consulta de marcas y cálculo de horas trabajadas.
- Filtrado de marcas por fechas y empleados.
- Validación de marcas por parte de supervisores.
- Administración de usuarios, roles, equipos y horarios.
- Altas, bajas lógicas, búsqueda y modificación de usuarios.
- Edición y consulta de marcas validadas y pendientes.
- Registro de auditoría para cambios realizados en el sistema.
- Exportación de usuarios, marcas y auditorías a Excel.
- Interfaz adaptable con modo claro y oscuro.

## Roles

### Administrador

Gestiona usuarios y marcas, consulta la auditoría y exporta información a Excel.

### Supervisor

Consulta las marcas del personal, aplica filtros y valida los registros pendientes.

### Funcionario

Registra su jornada laboral, administra sus descansos y consulta sus marcas y horas trabajadas.

## Tecnologías utilizadas

- PHP 8
- MySQL
- MySQLi
- HTML5
- CSS3
- JavaScript
- SheetJS para exportaciones a Excel
- phpMyAdmin para la administración y exportación de la base de datos

## Estructura del proyecto

```text
BD/
└── BDProyecto.sql              Exportación de la base de datos

Sistema/
├── assets/                     Estilos y scripts del frontend
├── controllers/                Lógica de las solicitudes y roles
├── models/                     Acceso a datos y lógica de dominio
├── views/                      Interfaces de cada perfil
├── conexion.example.php        Plantilla de conexión a MySQL
└── index.php                   Punto de entrada de la aplicación
```

## Base de datos

La base incluye las tablas principales de usuarios, personas, horarios, marcas y auditoría. También incorpora procedimientos almacenados, triggers de auditoría y una vista destinada a la supervisión de empleados.

El archivo para importarla se encuentra en:

```text
BD/BDProyecto.sql
```

## Instalación local

### Requisitos

- WampServer, XAMPP o un entorno equivalente con PHP 8 y MySQL.
- Extensión `mysqli` habilitada.
- Navegador web moderno.

### Pasos

1. Clonar o descargar el repositorio dentro del directorio público del servidor web.
2. Importar `BD/BDProyecto.sql` desde phpMyAdmin o un cliente compatible con MySQL.
3. Copiar `Sistema/conexion.example.php` como `Sistema/conexion.php`.
4. Completar en `conexion.php` el host, usuario, contraseña y nombre de la base de datos.
5. Iniciar Apache y MySQL.
6. Abrir la carpeta `Sistema` desde `localhost`.

Ejemplo si el repositorio está directamente dentro de `www`:

```text
http://localhost/sistema-gestion-marcas/Sistema/
```

## Seguridad

El archivo real `Sistema/conexion.php` está excluido mediante `.gitignore` para evitar la publicación de credenciales. El repositorio contiene únicamente `conexion.example.php` como plantilla de configuración.

Las contraseñas almacenadas en la base de datos utilizan hashes en lugar de texto plano.

## Contexto

Proyecto académico enfocado en la gestión de asistencia, control horario, separación de responsabilidades por roles y trazabilidad mediante auditoría.
